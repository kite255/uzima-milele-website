<?php

namespace Tests\Feature;

use App\Mail\CampaignTestMail;
use App\Mail\CustomCampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\EmailCampaignTemplate;
use App\Models\EmailSubscriber;
use App\Services\Email\CampaignPreviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandedCustomCampaignEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_requested_campaign_categories_render_the_branded_design(): void
    {
        $presentations = [
            'general' => ['Taarifa', '#F7F9FA'],
            'announcement' => ['Taarifa', '#F7F9FA'],
            'newsletter' => ['Jarida la Uzima Milele', '#EEF7FB'],
            'special_event' => ['Ujumbe Maalumu', '#FFF8E8'],
        ];

        foreach ($presentations as $type => [$label, $color]) {
            $campaign = $this->campaign($type);
            $html = app(CampaignPreviewService::class)->render($campaign);

            $this->assertStringContainsString('class="campaign-title"', $html);
            $this->assertStringContainsString($label, $html);
            $this->assertStringContainsString($color, $html);
            $this->assertStringContainsString(asset('logo.png'), $html);
            $this->assertStringContainsString('bgcolor="#0083CB"', $html);
            $this->assertStringContainsString('bgcolor="#F4B122"', $html);
            $this->assertStringContainsString('font-family:Lato,Arial,Helvetica,sans-serif', $html);
            $this->assertStringContainsString('https://fonts.googleapis.com/css2?family=Lato:', $html);
            $this->assertStringContainsString('Heri ya Mwaka Mpya', $html);
            $this->assertStringContainsString('Maudhui ya kampeni', $html);
            $this->assertStringContainsString(route('privacy-policy'), $html);
            $this->assertStringContainsString('campaign-footer', $html);
            $this->assertStringContainsString('&copy; '.now()->year.' Uzima Milele', $html);
            $this->assertStringContainsString('Umeipokea barua pepe hii kwa sababu umejiandikisha', $html);
            $this->assertStringNotContainsString('/email/open/', $html);
            $this->assertStringNotContainsString('/email/unsubscribe/', $html);
        }
    }

    public function test_unclassified_custom_campaigns_use_general_design_and_other_templates_keep_legacy_design(): void
    {
        $preview = app(CampaignPreviewService::class);

        $unclassifiedHtml = $preview->render($this->campaign());
        $this->assertStringContainsString('class="campaign-title"', $unclassifiedHtml);
        $this->assertStringContainsString('Ujumbe Maalumu', $unclassifiedHtml);

        foreach (['children_devotion', 'lesson_reminder'] as $type) {
            $campaign = $this->campaign($type);

            $this->assertNull($campaign->customEmailPresentation());
            $this->assertStringNotContainsString('class="campaign-title"', $preview->render($campaign));
        }

        $devotion = new EmailCampaign(['type' => EmailCampaign::TYPE_DEVOTION]);
        $this->assertNull($devotion->customEmailPresentation());
    }

    public function test_live_email_preserves_personalization_tracking_and_subscription_links(): void
    {
        $campaign = $this->campaign('newsletter', [
            'subject' => 'Habari {{first_name}}',
            'content' => '<p>Maudhui ya kampeni <a href="https://uzimamilele.or.tz/lessons">Soma somo</a></p>',
        ]);
        $subscriber = EmailSubscriber::query()->create([
            'name' => 'Neema Mushi',
            'first_name' => 'Neema',
            'email' => 'neema@example.com',
            'language' => 'sw',
            'status' => 'subscribed',
        ]);
        $recipient = EmailCampaignRecipient::query()->create([
            'email_campaign_id' => $campaign->id,
            'email_subscriber_id' => $subscriber->id,
            'name' => $subscriber->name,
            'email' => $subscriber->email,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $html = (new CustomCampaignMail($campaign, $recipient))->render();

        $this->assertStringContainsString('Habari Neema</h1>', $html);
        $this->assertStringNotContainsString('{{first_name}}', $html);
        $this->assertStringContainsString('Habari Neema,', $html);
        $this->assertStringContainsString('/email/click/', $html);
        $this->assertStringContainsString(route('email-campaigns.open', $recipient->tracking_token), $html);
        $this->assertStringContainsString(route('email-subscribers.unsubscribe', $subscriber->unsubscribe_token), $html);
        $this->assertStringContainsString(route('email-subscribers.preferences', $subscriber->unsubscribe_token), $html);
    }

    public function test_authored_greeting_is_not_repeated_and_unsaved_test_recipient_has_no_tracking(): void
    {
        $campaign = $this->campaign('special_event', [
            'content' => '<p>Wapendwa katika Bwana,</p><p><a href="https://uzimamilele.or.tz/lessons">Maudhui ya kampeni</a></p>',
        ]);
        $recipient = new EmailCampaignRecipient([
            'name' => 'Mjaribio',
            'email' => 'test@example.com',
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $html = (new CustomCampaignMail($campaign, $recipient))->render();

        $this->assertStringContainsString('Wapendwa katika Bwana,', $html);
        $this->assertStringNotContainsString('Habari Mjaribio,', $html);
        $this->assertStringContainsString('TEST EMAIL', $html);
        $this->assertStringContainsString('href="https://uzimamilele.or.tz/lessons"', $html);
        $this->assertStringNotContainsString('/email/click/', $html);
        $this->assertStringNotContainsString('/email/open/', $html);
        $this->assertStringNotContainsString('/email/unsubscribe/', $html);
    }

    public function test_test_mail_uses_branded_design_without_tracking_or_recipient_links(): void
    {
        $campaign = $this->campaign('special_event');
        $html = (new CampaignTestMail($campaign, '<p>Maudhui ya majaribio</p>'))->render();

        $this->assertStringContainsString('class="campaign-title"', $html);
        $this->assertStringContainsString('TEST EMAIL', $html);
        $this->assertStringContainsString('Maudhui ya majaribio', $html);
        $this->assertStringNotContainsString('/email/open/', $html);
        $this->assertStringNotContainsString('/email/unsubscribe/', $html);
        $this->assertSame(0, $campaign->recipients()->count());
    }

    public function test_explicit_design_overrides_template_and_is_used_in_preview_and_both_mail_paths(): void
    {
        $campaign = $this->campaign('children_devotion');
        $subscriber = EmailSubscriber::query()->create([
            'name' => 'Neema Mushi',
            'email' => 'design@example.com',
            'status' => 'subscribed',
        ]);
        $recipient = EmailCampaignRecipient::query()->create([
            'email_campaign_id' => $campaign->id,
            'email_subscriber_id' => $subscriber->id,
            'name' => $subscriber->name,
            'email' => $subscriber->email,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        foreach ([
            'announcement' => ['Taarifa', '#F7F9FA'],
            'newsletter' => ['Jarida la Uzima Milele', '#EEF7FB'],
            'special_event' => ['Ujumbe Maalumu', '#FFF8E8'],
        ] as $design => [$label, $color]) {
            $campaign->update(['email_design' => $design]);
            $campaign = $campaign->fresh();

            $this->assertSame($design, $campaign->customEmailPresentation());

            foreach ([
                app(CampaignPreviewService::class)->render($campaign),
                (new CampaignTestMail($campaign, '<p>Test</p>'))->render(),
                (new CustomCampaignMail($campaign, $recipient))->render(),
            ] as $html) {
                $this->assertStringContainsString('class="campaign-title"', $html);
                $this->assertStringContainsString($label, $html);
                $this->assertStringContainsString($color, $html);
            }
        }

        $campaign->update(['email_design' => null]);
        $this->assertNull($campaign->fresh()->customEmailPresentation());

        $campaign->update(['email_design' => 'newsletter']);
        $campaign->update(['type' => EmailCampaign::TYPE_DEVOTION]);
        $this->assertNull($campaign->fresh()->email_design);
        $this->assertNull($campaign->fresh()->customEmailPresentation());
    }

    private function campaign(?string $templateType = null, array $overrides = []): EmailCampaign
    {
        $template = $templateType === null ? null : EmailCampaignTemplate::query()->create([
            'name' => 'Template '.$templateType,
            'slug' => 'template-'.$templateType,
            'type' => $templateType,
            'subject' => 'Heri ya Mwaka Mpya',
            'content' => '<p>Maudhui ya kampeni</p>',
            'is_active' => true,
        ]);

        return EmailCampaign::query()->create(array_merge([
            'name' => 'Campaign',
            'type' => EmailCampaign::TYPE_CUSTOM,
            'template_id' => $template?->id,
            'subject' => 'Heri ya Mwaka Mpya',
            'content' => '<p>Maudhui ya kampeni</p>',
            'recipient_scope' => EmailCampaign::RECIPIENT_SCOPE_SUBSCRIBED,
            'status' => EmailCampaign::STATUS_DRAFT,
        ], $overrides));
    }
}
