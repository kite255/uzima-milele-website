@php
    $url = $getRecord()->image_url;
    $placeholder = asset('images/devotion-placeholder.svg');
@endphp
<div class="flex items-center gap-3 px-3 py-2">
    <img
        src="{{ $url ?: $placeholder }}"
        alt="{{ $getRecord()->title }}"
        width="44"
        height="44"
        loading="lazy"
        decoding="async"
        style="width:44px;height:44px;object-fit:cover;border-radius:8px;background:#f3f4f6;"
        x-data
        x-on:error.once="$el.src = @js($placeholder)"
    />
    <div class="min-w-0">
        <div class="font-semibold text-sm">{{ $getRecord()->title }}</div>
        @if ($getRecord()->scripture_reference)
            <div class="text-xs text-gray-500">{{ $getRecord()->scripture_reference }}</div>
        @endif
        <div class="text-xs text-gray-500">{{ $getRecord()->published_at?->format('d M, Y') ?? 'No publication date' }}</div>
    </div>
</div>
