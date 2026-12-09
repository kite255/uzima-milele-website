@php
    $campaign = $getRecord()->latestDevotionCampaign;
    $compact = $compact ?? false;
    $total = (int) ($campaign?->total_recipients ?? 0);
    $sent = (int) ($campaign?->sent_count ?? 0);
    $failed = (int) ($campaign?->failed_count ?? 0);
    $progress = $total > 0 ? min(100, max(0, 100 * $sent / $total)) : 0;
    $status = $campaign?->status;
    $tone = $failed > 0 || $status === 'failed' ? 'text-danger-600' : (in_array($status, ['completed', 'sent'], true) ? 'text-success-600' : 'text-gray-700 dark:text-gray-200');
    $label = match ($status) {
        null => 'Not scheduled',
        'draft' => 'Campaign Draft',
        'completed', 'sent' => $failed > 0 ? 'Completed with failures' : 'Completed',
        default => ucfirst($status),
    };
@endphp
<div @class(['px-3 py-1' => ! $compact]) style="min-width:0;white-space:normal;overflow-wrap:anywhere">
    @if ($compact)
        <span class="text-xs text-gray-500">Email campaign</span>
    @endif
    <div class="{{ $compact ? 'text-xs' : 'text-sm' }} font-medium {{ $tone }}">{{ $label }}</div>
    @if ($total > 0)
        <div class="text-xs text-gray-500">{{ number_format($sent) }} / {{ number_format($total) }} sent</div>
        <div style="height:4px;background:#e5e7eb;border-radius:4px;overflow:hidden;margin-top:5px">
            <div style="height:4px;background:{{ $failed > 0 ? '#d97706' : '#0083CB' }};width:{{ $progress }}%"></div>
        </div>
    @elseif ($campaign?->scheduled_at)
        <div class="text-xs text-gray-500">{{ $campaign->scheduled_at->format('d M, H:i') }}</div>
    @endif
    @if ($failed > 0)
        <div class="text-xs text-danger-600">{{ number_format($failed) }} failed</div>
    @endif
</div>
