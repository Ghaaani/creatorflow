<div class="cfd-ring"></div>
<div class="cfd-top">
    @include('designs._brand')
    <h2 class="cfd-h" data-cfd="headline">{!! $headline !!}</h2>
</div>
<div class="cfd-photo"><img src="{{ $p['image'] }}" alt="" data-cfd="image"></div>
<div class="cfd-badge" data-cfd-price-box>@include('designs._price')</div>
<div class="cfd-bottom">
    <p class="cfd-sub" data-cfd="sub" @unless($p['sub']) hidden @endunless>{{ $p['sub'] }}</p>
    <span class="cfd-cta"><span data-cfd="cta">{{ $p['cta'] }}</span> {!! $arrow !!}</span>
</div>
