<?php

namespace App\Services\Email;

use App\Models\Devotion;
use App\Models\EmailCampaign;

class DevotionCampaignHistory
{
    public function report(Devotion $devotion): array
    {
        $query = $devotion->emailCampaigns()
            ->where('type', EmailCampaign::TYPE_DEVOTION);

        // Aggregate in the database; never load subscriber addresses into the report.
        $totals = (clone $query)->selectRaw(
            'COUNT(*) as campaigns, COALESCE(SUM(total_recipients), 0) as recipients, COALESCE(SUM(sent_count), 0) as sent, COALESCE(SUM(failed_count), 0) as failed'
        )->toBase()->first();

        $campaigns = (clone $query)
            ->select(['id', 'name', 'status', 'recipient_scope', 'parent_campaign_id', 'audience_filter_type', 'total_recipients', 'sent_count', 'failed_count', 'created_at', 'scheduled_at'])
            ->withCount([
                'recipients as pending_count' => fn ($q) => $q->where('status', 'pending'),
                'recipients as suppressed_count' => fn ($q) => $q->where('status', 'suppressed'),
                'recipients as opened_count' => fn ($q) => $q->where('status', 'sent')->whereNotNull('first_opened_at'),
                'recipients as clicked_count' => fn ($q) => $q->where('status', 'sent')->whereNotNull('first_clicked_at'),
            ])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return ['totals' => $totals, 'campaigns' => $campaigns];
    }
}
