<x-filament-widgets::widget>
    <div wire:poll.30s style="display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:12px">
        @foreach ($stats as $stat)
            <x-filament::section>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-medium text-gray-500">{{ $stat['label'] }}</div>
                        <div class="text-2xl font-semibold">{{ number_format($stat['count']) }}</div>
                    </div>
                    <x-filament::icon :icon="$stat['icon']" class="h-5 w-5 text-gray-400" />
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-widgets::widget>
