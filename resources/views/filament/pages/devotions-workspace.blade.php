<x-filament-panels::page>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-gray-600">Create, plan and manage daily spiritual reflections.</p>
        <div class="flex flex-wrap gap-2">
            <x-filament::button :href="$listUrl" tag="a" color="gray">All Devotions</x-filament::button>
            <x-filament::button :href="$createUrl" tag="a" icon="heroicon-o-plus">New Devotion</x-filament::button>
        </div>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (['Total Devotions' => $total, 'Undated' => $undated, 'Scheduled' => $scheduled, 'Published by date' => $published] as $label => $count)
            <x-filament::section>
                <p class="text-sm text-gray-600">{{ $label }}</p>
                <p class="mt-2 text-3xl font-semibold">{{ number_format($count) }}</p>
            </x-filament::section>
        @endforeach
    </div>
    <x-filament::section heading="Upcoming publications">
        <div class="divide-y divide-gray-200">
            @forelse ($upcoming as $devotion)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <a class="font-medium text-primary-600" href="{{ \App\Filament\Resources\DevotionResource::getUrl('edit', ['record' => $devotion]) }}">{{ $devotion->title }}</a>
                        <p class="text-sm text-gray-600">{{ $devotion->published_at?->format('d M Y') }}</p>
                    </div>
                    <span class="text-sm text-gray-600">Scheduled</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No future publications scheduled.</p>
            @endforelse
        </div>
    </x-filament::section>
    <x-filament::section heading="Recently created devotions">
        <div class="divide-y divide-gray-200">
            @forelse ($recent as $devotion)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <p class="font-medium">{{ $devotion->title }}</p>
                        <p class="text-sm text-gray-600">{{ $devotion->scripture_reference ?: '—' }} · {{ $devotion->published_at?->format('d M Y') ?? 'Undated' }}</p>
                    </div>
                    <x-filament::button tag="a" color="gray" size="sm" :href="\App\Filament\Resources\DevotionResource::getUrl('edit', ['record' => $devotion])">Edit</x-filament::button>
                </div>
            @empty
                <p class="text-sm text-gray-500">No devotions yet.</p>
            @endforelse
        </div>
    </x-filament::section>
    <p class="text-xs text-gray-500">Publication counts reflect the existing publication-date rules, not email delivery confirmation.</p>
</x-filament-panels::page>
