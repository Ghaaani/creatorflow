@props(['post', 'format' => 'portrait'])
@php
    $pal = $post['palette'];
    // Deterministic text fitting: scale headline and price by length so the
    // same template stays balanced for short and long content (all languages).
    $len = mb_strlen(strip_tags($post['headline']));
    $hs = match (true) { $len <= 16 => 1, $len <= 24 => .9, $len <= 32 => .78, $len <= 44 => .68, default => .58 };
    $plen = mb_strlen($post['price_amount']);
    $ps = match (true) { $plen <= 4 => 1, $plen <= 7 => .82, default => .62 };
    $style = "--c-primary:{$pal['primary']};--c-accent:{$pal['accent']};--c-bg:{$pal['bg']};--c-ink:{$pal['ink']};--hs:$hs;--ps:$ps;";
    // Headline may contain <b> for emphasis; nothing else is allowed through.
    $headline = strip_tags($post['headline'], '<b>');
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
@endphp
<div {{ $attributes->merge(['class' => 'cfd-wrap']) }} data-format="{{ $format }}">
    <article class="cfd cfd--{{ $post['direction'] }} cfd-l-{{ $post['layout'] }}" data-layout="{{ $post['layout'] }}" data-direction="{{ $post['direction'] }}"
             lang="{{ $post['html_lang'] }}" dir="{{ $post['dir'] }}" style="{{ $style }}"
             aria-label="{{ strip_tags($post['headline']) }}">
        @include('designs.'.$post['layout'], ['p' => $post, 'headline' => $headline, 'arrow' => $arrow])
    </article>
</div>
