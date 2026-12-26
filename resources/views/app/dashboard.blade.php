@extends('layouts.app')
@php
    use App\Support\Demo\DemoData;
    use App\Support\Demo\DesignPost;
    $user = DemoData::user();
    $firstName = app()->getLocale() === 'ar' ? 'سلمى' : 'Salma';
    $recent = [DesignPost::make('perfume', 0), DesignPost::make('perfume', 1), DesignPost::make('perfume', 2)];
    $recent[] = DesignPost::make('perfume', 0, ['image' => 'cosmetics-natural-oils.jpg', 'price' => 320, 'fields' => ['headline' => 'صندوق الأركان والورد', 'sub' => 'هدية طبيعية لكل مناسبة', 'layout' => 'hero_center', 'direction' => 'warm']]);
@endphp
@section('title', __('app.dashboard.title'))
@section('page_title'){!! __('app.dashboard.greeting', ['name' => '<span data-account-first dir="auto">'.e($firstName).'</span>']) !!}@endsection

@section('content')
<div data-dashboard data-meta-template="{{ __('business.shared.completion') }}"
     data-quick-meta="{{ __('app.dashboard.quick_meta') }}" data-currency="{{ json_encode(['MAD' => __('common.currency'), 'EUR' => '€', 'USD' => '$'], JSON_UNESCAPED_UNICODE) }}">
{{-- PRIMARY ACTION --}}
<section class="cf-create-hero mb-4" aria-labelledby="create-title">
    <div class="position-relative" style="z-index:1; max-width: 600px">
        <h2 id="create-title">{{ __('app.dashboard.hero_title') }}</h2>
        <p class="mb-4">{{ __('app.dashboard.hero_lead') }}</p>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="{{ route('app.create') }}" class="btn btn-white btn-xl"><i class="bi bi-plus-circle-fill text-blue me-1"></i> {{ __('app.dashboard.hero_cta') }}</a>
            <span class="small" style="color:rgba(255,255,255,.75)"><i class="bi bi-lightning-charge-fill" style="color:var(--cf-amber)"></i> {{ __('app.dashboard.hero_cost', ['count' => $user['credits']]) }}</span>
        </div>
        <div class="cf-create-hero-steps">
            @foreach(__('app.dashboard.hero_steps') as $i => $s)<span><b>{{ $i + 1 }}</b> {{ $s }}</span>@endforeach
        </div>
    </div>
    <div class="cf-create-hero-visual" aria-hidden="true">
        <div class="cf-mini-post"><x-design :post="$recent[2]" /></div>
        <div class="cf-mini-post"><x-design :post="$recent[1]" /></div>
    </div>
</section>

<div class="row g-4">
    <div class="col-xl-8">
        {{-- QUICK START FROM A PRODUCT --}}
        <section class="cf-card cf-card-body mb-4">
            <div class="cf-section-head">
                <h2>{{ __('app.dashboard.quick_title') }}</h2>
                <a href="{{ route('app.products') }}">{{ __('common.view_all') }}</a>
            </div>
            {{-- Rendered from the shared demo product store (same data as My Products and the wizard) --}}
            <div class="row g-2" data-dash-products></div>
            <div class="text-center text-secondary py-3" data-dash-products-empty hidden>
                <i class="bi bi-box-seam fs-3 text-blue d-block mb-2"></i>{{ __('products.empty_text') }}
            </div>
            <a href="{{ route('app.products.create') }}" class="btn btn-soft btn-sm mt-3"><i class="bi bi-plus-lg"></i> {{ __('app.dashboard.add_product') }}</a>
        </section>

        {{-- RECENT CREATIONS --}}
        <section>
            <div class="cf-section-head">
                <h2>{{ __('app.dashboard.recent_title') }}</h2>
                <a href="{{ route('app.creations') }}">{{ __('common.view_all') }}</a>
            </div>
            {{-- Rendered from the demo creations store (each card re-renders its saved design) --}}
            <div class="row g-3" data-dash-creations></div>
            <div class="cf-card cf-empty py-4" data-dash-creations-empty hidden>
                <div class="cf-empty-ico"><i class="bi bi-images"></i></div>
                <p class="text-secondary mb-3">{{ __('creations.empty_text') }}</p>
                <a href="{{ route('app.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> {{ __('creations.new') }}</a>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        {{-- YOUR BUSINESS (from the demo business profile store) --}}
        <section class="cf-card cf-card-body mb-4" data-dash-business aria-labelledby="dash-biz-title">
            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                <h2 class="cf-card-title" id="dash-biz-title">{{ __('business.shared.card_title') }}</h2>
                <a href="{{ route('app.business') }}" class="btn btn-ghost btn-sm" data-dash-business-edit>{{ __('business.shared.edit') }}</a>
            </div>
            <div class="d-flex align-items-center gap-3" data-dash-business-filled hidden>
                <span class="cf-wiz-brand-mark" data-dash-business-mark aria-hidden="true"></span>
                <div class="min-w-0">
                    <div class="fw-bold text-navy text-truncate" data-dash-business-name dir="auto"></div>
                    <div class="small text-muted" data-dash-business-meta></div>
                    <span class="cf-chip chip-warning mt-1" data-dash-business-demo hidden>{{ __('business.shared.example_tag') }}</span>
                </div>
            </div>
            <div data-dash-business-none hidden>
                <p class="small text-muted mb-2">{{ __('business.shared.no_profile') }}</p>
                <a href="{{ route('app.business') }}" class="btn btn-soft btn-sm"><i class="bi bi-shop"></i> {{ __('business.shared.setup') }}</a>
            </div>
        </section>

        {{-- SETUP CHECKLIST (computed from the demo stores) --}}
        <section class="cf-card cf-card-body mb-4" data-dash-setup>
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h2 class="cf-card-title">{{ __('app.dashboard.setup_title') }}</h2>
                <span class="cf-chip chip-blue ltr-iso" data-setup-count>0/5</span>
            </div>
            <p class="small text-muted mb-3">{{ __('app.dashboard.setup_lead') }}</p>
            <div class="progress mb-3" style="height:6px" role="progressbar" aria-valuemin="0" aria-valuemax="5" data-setup-progress>
                <div class="progress-bar" style="width:0%"></div>
            </div>
            <ul class="cf-checklist">
                @foreach(['business' => route('app.business'), 'logo' => route('app.business'), 'colors' => route('app.business'), 'product' => route('app.products.create'), 'post' => route('app.create')] as $key => $href)
                    <li data-setup="{{ $key }}">
                        <a href="{{ $href }}">
                            <span class="cf-check"><i class="bi bi-check-lg"></i></span>
                            {{ __('app.dashboard.setup.'.$key) }}
                            <i class="bi bi-chevron-right bi-flip ms-auto text-muted-2 small" data-setup-arrow></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- TIP --}}
        <section class="cf-tip">
            <i class="bi bi-lightbulb"></i>
            <div><strong class="d-block mb-1">{{ __('app.dashboard.tip_title') }}</strong>{{ __('app.dashboard.tip') }}</div>
        </section>
    </div>
</div>
</div>
@include('app.partials.design-bank')
@endsection
