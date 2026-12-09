<x-filament-widgets::widget>
    <div wire:poll.30s>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(155px,100%),1fr));gap:12px">
            @foreach ($stats as $stat)
                <div class="rounded-xl bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" style="padding:12px 16px">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</div>
                            <div class="text-2xl font-semibold">{{ number_format($stat['count']) }}</div>
                        </div>
                        <x-filament::icon :icon="$stat['icon']" class="h-5 w-5 text-gray-400" />
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
            <div class="flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5 text-gray-500" />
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
