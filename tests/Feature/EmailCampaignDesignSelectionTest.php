<?php

namespace Tests\Feature;

use App\Filament\Resources\EmailCampaignResource\Pages\CreateEmailCampaign;
use App\Filament\Resources\EmailCampaignResource\Pages\EditEmailCampaign;
use App\Models\EmailCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmailCampaignDesignSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_select_and_change_custom_campaign_design(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateEmailCampaign::class)
            ->assertFormFieldIsHidden('email_design')
            ->fillForm(['type' => EmailCampaign::TYPE_CUSTOM])
            ->assertFormFieldIsVisible('email_design')
            ->fillForm([
                'name' => 'Design selection',
                'subject' => 'Habari',
                'content' => '<p>Maudhui</p>',
                'email_design' => 'newsletter',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $campaign = EmailCampaign::query()->where('name', 'Design selection')->sole();
        $this->assertSame('newsletter', $campaign->email_design);

        Livewire::test(EditEmailCampaign::class, ['record' => $campaign->getRouteKey()])
            ->assertFormSet(['email_design' => 'newsletter'])
            ->fillForm(['email_design' => 'special_event'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('special_event', $campaign->fresh()->email_design);
    }

    public function test_invalid_design_cannot_be_saved(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateEmailCampaign::class)
            ->fillForm(['type' => EmailCampaign::TYPE_CUSTOM])
            ->fillForm([
                'name' => 'Invalid design',
                'subject' => 'Habari',
                'content' => '<p>Maudhui</p>',
                'email_design' => 'unsupported',
            ])
            ->call('create')
            ->assertHasFormErrors(['email_design']);

        $this->assertDatabaseMissing('email_campaigns', ['name' => 'Invalid design']);
    }
}
