<div class="cfd-blob"></div>
@include('designs._brand')
<div class="cfd-card">
    <div class="cfd-photo"><img src="{{ $p['image'] }}" alt="" data-cfd="image"></div>
    <div class="cfd-card-label" data-cfd="product">{{ $p['product'] }}</div>
</div>
<div class="cfd-sticker" data-cfd-price-box>@include('designs._price')</div>
<div class="cfd-content">
    <h2 class="cfd-h" data-cfd="headline">{!! $headline !!}</h2>
    <p class="cfd-sub" data-cfd="sub" @unless($p['sub']) hidden @endunless>{{ $p['sub'] }}</p>
    <span class="cfd-cta"><span data-cfd="cta">{{ $p['cta'] }}</span> {!! $arrow !!}</span>
</div>
