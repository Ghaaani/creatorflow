<div class="cfd-border"></div>
<div class="cfd-brand"><span data-cfd="business">{{ $p['business'] }}</span></div>
<div class="cfd-arch-outline"></div>
<div class="cfd-photo"><img src="{{ $p['image'] }}" alt="" data-cfd="image"></div>
<div class="cfd-text">
    <h2 class="cfd-h" data-cfd="headline">{!! $headline !!}</h2>
    <div class="cfd-ornament"><i></i></div>
    <p class="cfd-sub" data-cfd="sub" @unless($p['sub']) hidden @endunless>{{ $p['sub'] }}</p>
    <div class="cfd-meta">
        @include('designs._price')
        <span class="cfd-cta" data-cfd="cta">{{ $p['cta'] }}</span>
    </div>
</div>
