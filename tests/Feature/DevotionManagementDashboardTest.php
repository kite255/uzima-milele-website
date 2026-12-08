<?php

namespace Tests\Feature;

use App\Filament\Resources\DevotionResource\Pages\ListDevotions;
use App\Filament\Resources\DevotionResource\Widgets\DevotionStats;
use App\Models\Devotion;
use App\Models\EmailCampaign;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DevotionManagementDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_publication_status_matches_existing_date_rules(): void
    {
        foreach ([
            [null, 'Draft'],
            [today()->addDay(), 'Scheduled'],
            [today(), 'Published'],
            [today()->subDay(), 'Published'],
        ] as [$date, $expected]) {
            $this->assertSame($expected, (new Devotion(['published_at' => $date]))->publicationStatus());
        }
    }

    public function test_authorized_instructor_can_render_list_with_actual_campaign_summary(): void
    {
        $user = User::factory()->create(['role' => 'instructor']);
        $user->staff_permissions = ['devotions.manage'];
        $user->save();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('devotions'));

        $devotion = Devotion::query()->create([
            'title' => 'Dashboard example',
            'slug' => 'dashboard-example',
            'content' => '<p>Test content</p>',
            'published_at' => today(),
        ]);
        $campaign = EmailCampaign::query()->create([
            'name' => 'Dashboard test campaign',
            'subject' => 'Dashboard example',
            'type' => EmailCampaign::TYPE_DEVOTION,
            'devotion_id' => $devotion->id,
            'recipient_scope' => EmailCampaign::RECIPIENT_SCOPE_SUBSCRIBED,
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total_recipients' => 1500,
            'sent_count' => 1480,
            'failed_count' => 20,
        ]);
        EmailCampaign::query()->create([
            'name' => 'Unrelated custom campaign',
            'subject' => 'Custom',
            'type' => EmailCampaign::TYPE_CUSTOM,
            'devotion_id' => $devotion->id,
            'recipient_scope' => EmailCampaign::RECIPIENT_SCOPE_SUBSCRIBED,
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);
        $this->assertSame($campaign->id, $devotion->fresh()->latestDevotionCampaign->id);
        Livewire::test(ListDevotions::class)
            ->assertSuccessful()
            ->assertSee('Dashboard example')
            ->assertSee('Completed with failures')
            ->assertSee('1,480 / 1,500 sent')
            ->assertSee('20 failed')
            ->assertDontSee('Unrelated custom campaign');
        $this->assertTrue(DevotionStats::canView());
    }

    public function test_unprivileged_instructor_cannot_view_statistics(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'instructor']));
        Filament::setCurrentPanel(Filament::getPanel('devotions'));
        $this->assertFalse(DevotionStats::canView());
    }
}
