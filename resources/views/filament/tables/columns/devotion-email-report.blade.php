<div class="space-y-4" style="min-width:0;overflow-wrap:anywhere">
    <div>
        <div class="font-semibold">{{ $campaign->name }}</div>
        <div class="text-sm text-gray-500">Latest devotion campaign · {{ ucfirst($campaign->status) }}</div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(130px,100%),1fr));gap:12px">
        @foreach ([
            'Total recipients' => $campaign->total_recipients,
            'Sent' => $counts['sent'] ?? 0,
            'Failed' => $counts['failed'] ?? 0,
            'Pending' => $counts['pending'] ?? 0,
            'Suppressed' => $counts['suppressed'] ?? 0,
            'Tracked opens' => $opened,
            'Tracked clicks' => $clicked,
        ] as $label => $count)
            <div class="rounded-lg border p-3">
                <div class="text-sm text-gray-500">{{ $label }}</div>
                <div class="text-xl font-semibold">{{ number_format($count) }}</div>
            </div>
        @endforeach
    </div>
    <p class="text-xs text-gray-500">Sent means accepted by the configured sending transport, not confirmed inbox delivery. Open and click tracking may be incomplete or automated.</p>
</div>
