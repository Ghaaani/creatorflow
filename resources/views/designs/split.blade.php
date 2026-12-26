<div class="cfd-photo"><img src="{{ $p['image'] }}" alt="" data-cfd="image"></div>
<div class="cfd-panel">
    @include('designs._brand')
    <span class="cfd-tag" data-cfd="tag" @unless($p['tag']) hidden @endunless>{{ $p['tag'] }}</span>
    <h2 class="cfd-h" data-cfd="headline" @unless($p['tag']) style="margin-top:auto" @endunless>{!! $headline !!}</h2>
    <div class="cfd-rule"></div>
    <p class="cfd-sub" data-cfd="sub" @unless($p['sub']) hidden @endunless>{{ $p['sub'] }}</p>
    @include('designs._price')
    <span class="cfd-cta"><span data-cfd="cta">{{ $p['cta'] }}</span> {!! $arrow !!}</span>
    <div class="cfd-contact" data-cfd="contact">{{ $p['contact'] }}</div>
</div>
