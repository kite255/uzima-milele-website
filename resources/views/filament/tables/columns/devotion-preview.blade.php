<article class="space-y-4">
    <p class="text-sm text-gray-500">{{ $devotion->publicationStatus() }} · {{ $devotion->published_at?->format('d M, Y') ?? 'No publication date' }}</p>
    @if ($devotion->image_url)
        <img src="{{ $devotion->image_url }}" alt="{{ $devotion->title }}" style="width:100%;max-height:300px;object-fit:cover;border-radius:8px" />
    @endif
    @foreach ([
        'Ujumbe wa Leo' => $devotion->feature_text ?: $devotion->content,
        'Aya ya Biblia' => $devotion->scripture_text,
        'Funzo la Leo' => $devotion->lesson,
        'Ellen G. White' => $devotion->ellen_white_quote,
    ] as $heading => $content)
        @if (filled($content))
            <section class="space-y-2">
                <h3 class="font-semibold">{{ $heading }}</h3>
                @if ($heading === 'Aya ya Biblia' && $devotion->scripture_reference)
                    <p class="text-sm font-medium">{{ $devotion->scripture_reference }}</p>
                @endif
                <div style="white-space:pre-wrap;overflow-wrap:anywhere">{{ html_entity_decode(strip_tags(preg_replace('/<\\/(p|div|li)>|<br\\s*\\/?\\s*>/i', "\n", $content))) }}</div>
                @if ($heading === 'Ellen G. White' && $devotion->ellen_white_reference)
                    <p class="text-sm text-gray-500">{{ $devotion->ellen_white_reference }}</p>
                @endif
            </section>
        @endif
    @endforeach
</article>
