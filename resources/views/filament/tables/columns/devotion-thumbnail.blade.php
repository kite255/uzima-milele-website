@php
    $url = $getRecord()->image_url;
    $placeholder = asset('images/devotion-placeholder.svg');
@endphp
<div class="flex items-center px-3 py-2">
    <img
        src="{{ $url ?: $placeholder }}"
        alt="{{ $getRecord()->title }}"
        width="60"
        height="60"
        loading="lazy"
        decoding="async"
        style="width:60px;height:60px;object-fit:cover;border-radius:8px;background:#f3f4f6;"
        x-data
        x-on:error.once="$el.src = @js($placeholder)"
    />
</div>
