<div class="cfd-text">
    <div class="cfd-kicker" data-cfd="kicker" @unless($p['kicker']) hidden @endunless>{{ $p['kicker'] }}</div>
    <h2 class="cfd-h" data-cfd="headline">{!! $headline !!}</h2>
    <div class="cfd-line"></div>
    <p class="cfd-sub" data-cfd="sub" @unless($p['sub']) hidden @endunless>{{ $p['sub'] }}</p>
</div>
<div class="cfd-photo"><img src="{{ $p['image'] }}" alt="" data-cfd="image"></div>
<div class="cfd-foot">
    @include('designs._price')
    <span class="cfd-cta"><span data-cfd="cta">{{ $p['cta'] }}</span> {!! $arrow !!}</span>
    @include('designs._brand')
</div>
