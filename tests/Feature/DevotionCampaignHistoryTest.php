<?php

namespace Tests\Feature;

use App\Filament\Resources\DevotionResource\Pages\ListDevotions;
use App\Models\Devotion;
use App\Models\EmailCampaign;
use App\Models\User;
use App\Services\Email\DevotionCampaignHistory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DevotionCampaignHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_is_scoped_and_aggregates_repeat_campaigns_without_recipient_addresses(): void
    {
        $user = User::factory()->create(['role' => 'instructor']);
        $user->staff_permissions = ['devotions.manage'];
        $user->save();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('devotions'));

        $devotion = $this->devotion('history-example');
        $other = $this->devotion('other-example');
        $original = $this->campaign($devotion, 'Original distribution', 1500, 1480, 20);
        $retry = $this->campaign($devotion, 'Retry distribution', 20, 18, 2);
        $retry->update(['parent_campaign_id' => $original->id]);
        $retry->recipients()->create([
            'name' => 'Private subscriber',
            'email' => 'private@example.com',
            'status' => 'sent',
            'first_opened_at' => now(),
            'first_clicked_at' => now(),
        ]);
        $this->campaign($other, 'Other devotion distribution', 500, 500, 0);
        $custom = $this->campaign($devotion, 'Excluded custom distribution', 100, 100, 0);
        $custom->update(['type' => EmailCampaign::TYPE_CUSTOM]);

        $report = app(DevotionCampaignHistory::class)->report($devotion);
        $this->assertSame(2, (int) $report['totals']->campaigns);
        $this->assertSame(1520, (int) $report['totals']->recipients);
        $this->assertSame(1498, (int) $report['totals']->sent);
        $this->assertSame(22, (int) $report['totals']->failed);
        $this->assertSame([$retry->id, $original->id], $report['campaigns']->modelKeys());
        $this->assertSame(1, (int) $report['campaigns']->first()->opened_count);
        $this->assertSame(1, (int) $report['campaigns']->first()->clicked_count);

        Livewire::test(ListDevotions::class)
            ->mountTableAction('campaignHistory', $devotion)
            ->assertSee('Email Campaign History')
            ->assertSee('Original distribution')
            ->assertSee('Retry distribution')
            ->assertSee('1,498')
            ->assertDontSee('Excluded custom distribution')
            ->assertDontSee('Other devotion distribution')
            ->assertDontSee('private@example.com');
    }

    public function test_empty_history_returns_zero_counts(): void
    {
        $report = app(DevotionCampaignHistory::class)->report($this->devotion('empty-history'));
        $this->assertSame(0, (int) $report['totals']->campaigns);
        $this->assertSame(0, (int) $report['totals']->sent);
        $this->assertCount(0, $report['campaigns']);
    }

    private function devotion(string $slug): Devotion
    {
        return Devotion::query()->create([
            'title' => $slug,
            'slug' => $slug,
            'content' => '<p>Test</p>',
            'published_at' => today(),
        ]);
    }

    private function campaign(Devotion $devotion, string $name, int $total, int $sent, int $failed): EmailCampaign
    {
        return $devotion->emailCampaigns()->create([
            'name' => $name,
            'subject' => $name,
            'type' => EmailCampaign::TYPE_DEVOTION,
            'recipient_scope' => EmailCampaign::RECIPIENT_SCOPE_SUBSCRIBED,
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total_recipients' => $total,
            'sent_count' => $sent,
            'failed_count' => $failed,
        ]);
    }
}
