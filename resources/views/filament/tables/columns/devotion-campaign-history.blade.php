<div class="space-y-4" style="min-width:0;overflow-wrap:anywhere">
    <div>
        <h3 class="font-semibold">{{ $devotion->title }}</h3>
        <p class="text-sm text-gray-500">All devotion campaigns · aggregate sending records</p>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(120px,100%),1fr));gap:12px">
        @foreach (['Campaigns' => $totals->campaigns, 'Recipient entries' => $totals->recipients, 'Sent' => $totals->sent, 'Failed' => $totals->failed] as $label => $value)
            <div class="rounded-lg border p-3">
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div class="text-xl font-semibold">{{ number_format($value) }}</div>
            </div>
        @endforeach
    </div>
    <div style="max-width:100%;overflow-x:auto" tabindex="0" role="region" aria-label="Campaign history table, scroll horizontally">
        <table class="w-full text-sm text-left" style="min-width:700px">
            <thead class="border-b">
                <tr>
                    @foreach (['Campaign', 'Status', 'Recipients', 'Sent', 'Failed', 'Pending', 'Suppressed', 'Opens', 'Clicks'] as $heading)
                        <th scope="col" class="p-2">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($campaigns as $campaign)
                    <tr class="border-b align-top">
                        <td class="p-2">
                            <div class="font-medium">{{ $campaign->name }}</div>
                            <div class="text-xs text-gray-500">#{{ $campaign->id }} · {{ $campaign->created_at?->format('d M Y, H:i') }}</div>
                            @if ($campaign->parent_campaign_id)
                                <div class="text-xs text-gray-500">Follow-up to #{{ $campaign->parent_campaign_id }}</div>
                            @endif
                            @if ($campaign->audience_filter_type)
                                <div class="text-xs text-gray-500">{{ ucfirst(str_replace('_', ' ', $campaign->audience_filter_type)) }}</div>
                            @endif
                            <div class="text-xs text-gray-500">{{ ucfirst($campaign->recipient_scope) }} audience</div>
                        </td>
                        <td class="p-2">{{ ucfirst($campaign->status) }}</td>
                        @foreach (['total_recipients', 'sent_count', 'failed_count', 'pending_count', 'suppressed_count', 'opened_count', 'clicked_count'] as $field)
                            <td class="p-2">{{ number_format($campaign->$field) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="9" class="p-3 text-gray-500">No campaigns recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-gray-500">Showing {{ $campaigns->count() }} of {{ $totals->campaigns }} campaigns, newest first. Summary totals cover all campaigns.</p>
    <p class="text-xs text-gray-500">Totals sum campaign counters, not unique subscribers or every transport retry. Counters may lag during active sending. Sent does not confirm inbox delivery. Opens and clicks are tracked recipient counts and may be incomplete or automated.</p>
</div>
