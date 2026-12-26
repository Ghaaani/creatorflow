@extends('layouts.public')
@section('title', __('marketing.nav.home'))
@php
    use App\Support\Demo\DesignPost;
    $heroPost = DesignPost::make('perfume', 0);
    $heroPost2 = DesignPost::make('cafe', 2);
    $showcase = [
        ['perfume', 1], ['cafe', 1], ['fashion', 1], ['realestate', 0],
        ['tech', 0], ['education', 0], ['services', 1], ['fashion', 2],
    ];
    $catIcons = ['perfume' => 'bi-droplet', 'fashion' => 'bi-bag', 'restaurant' => 'bi-cup-hot', 'realestate' => 'bi-house', 'services' => 'bi-briefcase', 'education' => 'bi-mortarboard', 'electronics' => 'bi-headphones', 'beauty' => 'bi-scissors', 'crafts' => 'bi-flower1', 'home' => 'bi-lamp'];
    $setCategory = ['perfume' => 'perfume', 'cafe' => 'restaurant', 'fashion' => 'fashion', 'realestate' => 'realestate', 'tech' => 'electronics', 'education' => 'education', 'services' => 'services'];
@endphp

@section('content')
<div class="container pt-3"><div class="cf-public-notice mb-0" role="note"><i class="bi bi-info-circle" aria-hidden="true"></i><span>{{ __('public_pages.notice') }}</span></div></div>
{{-- HERO --}}
<section class="cf-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="cf-eyebrow"><i class="bi bi-stars"></i> {{ __('marketing.hero.eyebrow') }}</span>
                <h1 class="display-hero text-navy mt-3 mb-3">{{ __('marketing.hero.title') }}</h1>
                <p class="cf-hero-lead mb-4">{{ __('marketing.hero.lead') }}</p>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="{{ asset('studio/index.html') }}?lang={{ app()->getLocale() }}" class="btn btn-primary btn-xl"><i class="bi bi-palette me-1"></i> {{ ['ar'=>'استوديو التصميم','fr'=>'Ouvrir le studio','en'=>'Open studio'][app()->getLocale()] ?? 'Studio' }}</a>
                    <a href="{{ route('how') }}" class="btn btn-ghost btn-xl"><i class="bi bi-play-circle me-1"></i> {{ __('marketing.hero.cta_secondary') }}</a>
                </div>
                <div class="cf-hero-proof flex-wrap">
                    <span class="d-inline-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i> {{ __('marketing.hero.proof') }}</span>
                    <span class="cf-chip chip-outline"><i class="bi bi-translate text-blue"></i> {{ __('marketing.hero.langs') }}</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="cf-hero-stage" aria-hidden="true">
                    <div class="cf-stage-photo">
                        <img src="{{ asset('demo/perfume-amber.jpg') }}" alt="">
                        <span class="cf-stage-caption"><i class="bi bi-camera"></i> {{ __('marketing.hero.stage_photo') }}</span>
                    </div>
                    <div class="cf-stage-arrow"><i class="bi bi-stars"></i></div>
                    <div class="cf-stage-post"><div class="cf-post-frame"><x-design :post="$heroPost" /></div></div>
                    <div class="cf-stage-post-2 d-none d-sm-block"><div class="cf-post-frame"><x-design :post="$heroPost2" /></div></div>
                    <div class="cf-stage-badge"><i class="bi bi-check2-all"></i> {{ __('marketing.hero.stage_badge') }}</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- CATEGORIES --}}
<section class="cf-section-sm border-bottom">
    <div class="container text-center">
        <p class="small-caps text-muted-2 mb-3">{{ __('marketing.categories_title') }}</p>
        <div class="cf-cat-strip">
            @foreach(['perfume', 'fashion', 'restaurant', 'realestate', 'services', 'education', 'electronics', 'beauty', 'crafts', 'home'] as $c)
                <span class="cf-chip"><i class="bi {{ $catIcons[$c] }}"></i> {{ __("options.categories.$c") }}</span>
            @endforeach
        </div>
    </div>
</section>

{{-- HOW IT WORKS --}}
<section class="cf-section" id="how">
    <div class="container">
        <div class="cf-section-title">
            <span class="cf-eyebrow">{{ __('marketing.how.eyebrow') }}</span>
            <h2 class="text-navy">{{ __('marketing.how.title') }}</h2>
            <p>{{ __('marketing.how.lead') }}</p>
        </div>
        <div class="row g-4">
            @foreach(__('marketing.how.steps') as $i => $step)
                <div class="col-md-4">
                    <div class="cf-step-card">
                        <div class="cf-step-num">{{ $i + 1 }}</div>
                        <h3>{{ $step['t'] }}</h3>
                        <p>{{ $step['d'] }}</p>
                        <div class="cf-step-visual">
                            @if($i === 0)
                                <div class="d-flex align-items-center gap-3">
                                    <div class="cf-thumb" style="width:64px"><img src="{{ asset('demo/cosmetics-natural-oils.jpg') }}" alt=""></div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-navy small">{{ cf_t(\App\Support\Demo\DemoData::products()[2]['name']) }}</div>
                                        <div class="small text-muted"><span class="ltr-iso">320</span> {{ __('common.currency') }}</div>
                                    </div>
                                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                </div>
                            @elseif($i === 1)
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="cf-chip chip-navy">{{ __('options.content_types.offer.t') }}</span>
                                    <span class="cf-chip chip-blue">{{ __('options.audiences.women') }}</span>
                                    <span class="cf-chip chip-blue">Instagram</span>
                                    <span class="cf-chip chip-blue">{{ __('options.languages.ary') }}</span>
                                </div>
                            @else
                                <div class="row g-2">
                                    @foreach([0, 1, 2] as $k)
                                        <div class="col-4"><div class="cf-post-frame" style="border-radius:8px"><x-design :post="DesignPost::make('fashion', $k)" /></div></div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- SHOWCASE --}}
<section class="cf-section bg-sky">
    <div class="container">
        <div class="cf-section-title">
            <span class="cf-eyebrow bg-white">{{ __('marketing.showcase.eyebrow') }}</span>
            <h2 class="text-navy">{{ __('marketing.showcase.title') }}</h2>
            <p>{{ __('marketing.showcase.lead') }}</p>
        </div>
        <div class="cf-showcase">
            @foreach($showcase as [$set, $i])
                @php $post = DesignPost::make($set, $i); @endphp
                <figure class="cf-showcase-item m-0">
                    <div class="cf-post-frame"><x-design :post="$post" /></div>
                    <figcaption>
                        <span><i class="bi {{ $catIcons[$setCategory[$set]] }} text-blue"></i> {{ __('options.categories.'.$setCategory[$set]) }}</span>
                        <span class="cf-chip chip-outline d-none d-md-inline-flex">{{ __('options.languages.'.$post['lang']) }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- FEATURES --}}
<section class="cf-section">
    <div class="container">
        <div class="cf-section-title">
            <span class="cf-eyebrow">{{ __('marketing.features.eyebrow') }}</span>
            <h2 class="text-navy">{{ __('marketing.features.title') }}</h2>
        </div>
        <div class="row g-4">
            @foreach(__('marketing.features.items') as $f)
                <div class="col-md-6 col-lg-4">
                    <div class="cf-feature">
                        <div class="cf-feature-ico"><i class="bi {{ $f['i'] }}"></i></div>
                        <h3>{{ $f['t'] }}</h3>
                        <p>{{ $f['d'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- NOT A DESIGN TOOL --}}
<section class="cf-section pt-0">
    <div class="container">
        <div class="cf-card overflow-hidden">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-5 p-4 p-lg-5 d-flex flex-column justify-content-center">
                    <h2 class="fw-800 text-navy mb-3" style="font-size:clamp(1.5rem,1.1rem + 1.4vw,2.1rem)">{{ __('marketing.not_canva.title') }}</h2>
                    <p class="text-secondary mb-0 fs-6">{{ __('marketing.not_canva.lead') }}</p>
                </div>
                <div class="col-lg-7 bg-sky p-4 p-lg-5">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="bg-white rounded-4 p-4 h-100 border">
                                <div class="d-flex align-items-center gap-2 mb-3"><span class="cf-avatar" style="width:32px;height:32px;font-size:.8rem;background:var(--cf-gray-200);color:var(--cf-navy)"><i class="bi bi-person"></i></span><strong class="text-navy">{{ __('marketing.not_canva.you') }}</strong></div>
                                <ul class="list-unstyled d-grid gap-2 m-0">
                                    @foreach(__('marketing.not_canva.you_items') as $it)<li class="d-flex gap-2"><i class="bi bi-hand-index text-muted-2"></i> {{ $it }}</li>@endforeach
                                </ul>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="rounded-4 p-4 h-100 text-white" style="background:var(--cf-navy)">
                                <div class="d-flex align-items-center gap-2 mb-3"><span class="cf-avatar" style="width:32px;height:32px;font-size:.8rem;background:#fff;color:var(--cf-blue)"><i class="bi bi-stars"></i></span><strong>{{ __('marketing.not_canva.us') }}</strong></div>
                                <ul class="list-unstyled d-grid gap-2 m-0" style="color:rgba(255,255,255,.85)">
                                    @foreach(__('marketing.not_canva.us_items') as $it)<li class="d-flex gap-2"><i class="bi bi-check2-circle" style="color:#8EC3EE"></i> {{ $it }}</li>@endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="cf-section pt-0">
    <div class="container">
        <div class="cf-cta-band d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
            <div>
                <h2 class="mb-2">{{ __('marketing.cta_band.title') }}</h2>
                <p class="mb-0">{{ __('marketing.cta_band.lead') }}</p>
            </div>
            <a href="{{ route('register') }}" class="btn btn-white btn-xl flex-none">{{ __('marketing.cta_band.cta') }} <i class="bi bi-arrow-right bi-flip ms-1"></i></a>
        </div>
    </div>
</section>
@endsection
