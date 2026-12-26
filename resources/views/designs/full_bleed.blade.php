<div class="cfd-photo"><img src="{{ $p['image'] }}" alt="" data-cfd="image"></div>
<div class="cfd-shade"></div>
@include('designs._brand')
<div class="cfd-content">
    <span class="cfd-tag" data-cfd="tag" @unless($p['tag']) hidden @endunless>{{ $p['tag'] }}</span>
    <h2 class="cfd-h" data-cfd="headline">{!! $headline !!}</h2>
    <p class="cfd-sub" data-cfd="sub" @unless($p['sub']) hidden @endunless>{{ $p['sub'] }}</p>
    <div class="cfd-row">
        @include('designs._price')
        <span class="cfd-cta"><span data-cfd="cta">{{ $p['cta'] }}</span> {!! $arrow !!}</span>
    </div>
</div>
