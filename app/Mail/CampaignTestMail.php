<?php

namespace App\Mail;

use App\Models\EmailCampaign;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CampaignTestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public EmailCampaign $campaign,
        public string $renderedContent,
    ) {
    }

    public function build(): self
    {
        $renderedSubject = $this->campaign->customEmailPresentation() !== null
            ? app(\App\Services\Email\CampaignPersonalizationService::class)->render(
                (string) $this->campaign->subject,
                $this->campaign
            )
            : $this->campaign->subject;

        return $this
            ->subject('[TEST] '.$renderedSubject)
            ->view('emails.campaigns.custom')
            ->with([
                'campaign' => $this->campaign,
                'recipient' => null,
                'subscriber' => null,
                'renderedContent' => $this->renderedContent,
                'renderedSubject' => $renderedSubject,
                'isTestEmail' => true,
            ]);
    }
}
