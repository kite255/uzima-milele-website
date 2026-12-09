<x-filament-widgets::widget>
    <style>
        .fi-page:has(.uzima-devotion-stats) .fi-tabs {
            margin-inline: 0;
            max-width: 100%;
            overflow-x: auto;
        }
        @media (max-width: 767px) {
            .fi-page:has(.uzima-devotion-stats) .fi-tabs {
                width: 100%;
                justify-content: flex-start;
            }
            .fi-page:has(.uzima-devotion-stats) .fi-tabs-item {
                flex-shrink: 0;
                min-height: 44px;
            }
        }
    </style>
    <div wire:poll.30s class="uzima-devotion-stats" style="min-width:0">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(135px,100%),1fr));gap:10px">
            @foreach ($stats as $stat)
                <div class="rounded-xl bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding:10px 12px;min-width:0">
                    <div class="flex items-center justify-between gap-2">
                        <div style="min-width:0;overflow-wrap:anywhere">
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</div>
                            <div class="text-2xl font-semibold">{{ number_format($stat['count']) }}</div>
                        </div>
                        <x-filament::icon :icon="$stat['icon']" class="h-5 w-5 shrink-0 text-gray-400" />
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
            <div class="flex flex-wrap items-center gap-2" style="min-width:0;overflow-wrap:anywhere">
                <x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5 shrink-0 text-gray-500" />
                <span class="font-medium">Next publication:</span>
                @if ($upcoming)
                    <a class="text-primary-600 dark:text-primary-400 hover:underline" href="{{ \App\Filament\Resources\DevotionResource::getUrl('edit', ['record' => $upcoming]) }}">{{ $upcoming->title }}</a>
                    <span class="text-gray-500 dark:text-gray-400">{{ $upcoming->published_at->format('d M Y') }}</span>
                @else
                    <span class="text-gray-500 dark:text-gray-400">No upcoming publications</span>
                    <a class="text-primary-600 dark:text-primary-400 hover:underline" href="{{ \App\Filament\Resources\DevotionResource::getUrl('create') }}">Plan next devotion</a>
                @endif
            </div>
            <span class="text-xs text-gray-500 dark:text-gray-400">Publication status is separate from email delivery.</span>
        </div>
    </div>
</x-filament-widgets::widget>
