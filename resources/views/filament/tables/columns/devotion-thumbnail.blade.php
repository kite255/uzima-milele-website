@php
    $record = $getRecord();
    $url = $record->image_url;
@endphp
<div class="flex items-start gap-3 px-3 py-2" style="min-width:0;white-space:normal">
    <div style="position:relative;width:44px;height:44px;flex:none;border-radius:8px;overflow:hidden;background:#f3f4f6">
        <svg viewBox="0 0 44 44" width="44" height="44" aria-hidden="true" style="position:absolute;inset:0">
            <rect width="44" height="44" fill="#eef2f7"/>
            <path d="M22 15c-4-3-8-3-12-2v17c4-1 8-1 12 2 4-3 8-3 12-2V13c-4-1-8-1-12 2v17" fill="none" stroke="#7890a6" stroke-width="1.5" stroke-linejoin="round"/>
        </svg>
        @if ($url)
            <img src="{{ $url }}" alt="" width="44" height="44" loading="lazy" decoding="async"
                style="position:absolute;inset:0;width:44px;height:44px;object-fit:cover;visibility:hidden"
                x-data
                x-init="if ($el.complete && $el.naturalWidth > 0) $el.style.visibility = 'visible'"
                x-on:load="$el.style.visibility = 'visible'"
                x-on:error.once="$el.style.visibility = 'hidden'"
            />
        @endif
    </div>
    <div class="min-w-0 flex-1" style="overflow-wrap:anywhere">
        <div class="font-semibold text-sm">{{ $record->title }}</div>
        @if ($record->scripture_reference)
            <div class="text-xs text-gray-500">{{ $getRecord()->scripture_reference }}</div>
        @endif
        <div class="xl:hidden" style="margin-top:6px">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <x-filament::badge :color="match ($record->publicationStatus()) { 'Published' => 'success', 'Scheduled' => 'info', default => 'gray' }">
                    {{ $record->publicationStatus() }}
                </x-filament::badge>
                <span class="text-gray-500">{{ $record->published_at?->format('d M Y') ?? 'No publication date' }}</span>
            </div>
            <div style="margin-top:6px">
                @include('filament.tables.columns.devotion-email-summary', ['compact' => true])
            </div>
        </div>
    </div>
</div>
