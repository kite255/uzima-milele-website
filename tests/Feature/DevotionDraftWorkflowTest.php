<?php

namespace Tests\Feature;

use App\Filament\Resources\DevotionResource\Pages\CreateDevotion;
use App\Models\Devotion;
use App\Models\EmailCampaign;
use App\Models\EmailSetting;
use App\Models\User;
use App\Services\DevotionEmailAutomationService;
use App\Services\EmailCampaignService;
use App\Services\Email\CampaignSendingService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class DevotionDraftWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_save_a_private_draft_without_an_email_campaign(): void
    {
        Queue::fake();
        Mail::fake();
        EmailSetting::current()->update(['auto_schedule_devotions' => true]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateDevotion::class)
            ->fillForm([
                'title' => 'Private draft example',
                'slug' => 'private-draft-example',
                'feature_text' => '<p>Private test content</p>',
                'published_at' => null,
                'email_send_time' => '06:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $draft = Devotion::query()->where('slug', 'private-draft-example')->firstOrFail();
        $this->assertNull($draft->published_at);
        $this->assertSame('Draft', $draft->publicationStatus());
        $this->assertSame(0, $draft->emailCampaigns()->count());
        $this->assertNull(app(DevotionEmailAutomationService::class)->sync($draft));
        $this->get(route('devotions.show', $draft->slug))->assertNotFound();
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_draft_campaign_cannot_be_queued_or_scheduled_manually(): void
    {
        Queue::fake();
        $campaign = $this->draftCampaign();
        $service = app(EmailCampaignService::class);

        foreach (['queue', 'schedule'] as $operation) {
            try {
                if ($operation === 'queue') {
                    $service->queueCampaign($campaign);
                } else {
                    $service->scheduleCampaign($campaign, now()->addDay());
                }
                $this->fail('Draft devotion campaign was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('devotion_id', $exception->errors());
            }
        }

        $this->assertSame(EmailCampaign::STATUS_DRAFT, $campaign->fresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_due_campaign_and_queued_worker_refuse_an_unpublished_draft(): void
    {
        Queue::fake();
        Mail::fake();
        $campaign = $this->draftCampaign();
        $campaign->update([
            'status' => EmailCampaign::STATUS_SCHEDULED,
            'scheduled_at' => now()->subMinute(),
        ]);
        $this->assertSame(0, app(EmailCampaignService::class)->releaseDueCampaigns());
        $this->assertSame(EmailCampaign::STATUS_CANCELLED, $campaign->fresh()->status);

        $campaign->update(['status' => EmailCampaign::STATUS_QUEUED]);
        app(CampaignSendingService::class)->processBatch($campaign->id);
        $this->assertSame(EmailCampaign::STATUS_CANCELLED, $campaign->fresh()->status);
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
    }

    private function draftCampaign(): EmailCampaign
    {
        $devotion = Devotion::query()->create([
            'title' => 'Private campaign test',
            'slug' => 'private-campaign-test',
            'content' => '<p>Private</p>',
            'published_at' => null,
        ]);

        return EmailCampaign::query()->create([
            'name' => 'Private campaign test',
            'subject' => 'Private campaign test',
            'type' => EmailCampaign::TYPE_DEVOTION,
            'devotion_id' => $devotion->id,
            'recipient_scope' => EmailCampaign::RECIPIENT_SCOPE_SUBSCRIBED,
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);
    }
}
