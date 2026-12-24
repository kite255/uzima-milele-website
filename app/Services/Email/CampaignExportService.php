<?php

namespace App\Services\Email;

use App\Models\EmailCampaign;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignExportService
{
    public function csv(EmailCampaign $campaign): StreamedResponse
    {
        $filename = 'email-campaign-'.$campaign->id.'-recipients.csv';

        return response()->streamDownload(function () use ($campaign): void {
            $handle = fopen('php://output', 'wb');

            fputcsv($handle, [
                'email',
                'name',
                'status',
                'sent_at',
                'failed_at',
                'first_opened_at',
                'last_opened_at',
                'open_count',
                'first_clicked_at',
                'last_clicked_at',
                'click_count',
                'unsubscribed_at',
            ]);

            $campaign->recipients()
                ->orderBy('id')
                ->chunkById(500, function ($recipients) use ($handle): void {
                    foreach ($recipients as $recipient) {
                        fputcsv($handle, [
                            $recipient->email,
                            $recipient->name,
                            $recipient->status,
                            \App\Support\EatDisplay::local($recipient->sent_at)?->format(\DATE_ATOM),
                            \App\Support\EatDisplay::local($recipient->failed_at)?->format(\DATE_ATOM),
                            \App\Support\EatDisplay::local($recipient->first_opened_at)?->format(\DATE_ATOM),
                            \App\Support\EatDisplay::local($recipient->last_opened_at)?->format(\DATE_ATOM),
                            $recipient->open_count,
                            \App\Support\EatDisplay::local($recipient->first_clicked_at)?->format(\DATE_ATOM),
                            \App\Support\EatDisplay::local($recipient->last_clicked_at)?->format(\DATE_ATOM),
                            $recipient->click_count,
                            \App\Support\EatDisplay::local($recipient->unsubscribed_at)?->format(\DATE_ATOM),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
