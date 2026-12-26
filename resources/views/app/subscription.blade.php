@extends('layouts.app')
@section('title', __('subscription.title'))
@section('page_title', __('subscription.title'))
@php
    $demoUser = \App\Support\Demo\DemoData::user();
    $available = (int) $demoUser['credits'];
    $total = (int) $demoUser['credits_total'];
    $used = $total - $available;
    $plans = [
        ['key'=>'free','icon'=>'bi-compass','featured'=>false],
        ['key'=>'starter','icon'=>'bi-lightning-charge','featured'=>true],
        ['key'=>'pro','icon'=>'bi-stars','featured'=>false],
    ];
    $sampleMovements = [
        ['type'=>'credit','delta'=>10,'balance'=>10,'label'=>0],
        ['type'=>'debit','delta'=>-2,'balance'=>8,'label'=>1],
        ['type'=>'debit','delta'=>-1,'balance'=>7,'label'=>2],
        ['type'=>'neutral','delta'=>0,'balance'=>7,'label'=>3],
    ];
@endphp
@section('content')
<div class="cf-billing mx-auto" data-subscription>
    <div class="cf-page-head">
        <div><h1>{{ __('subscription.title') }}</h1><p>{{ __('subscription.lead') }}</p></div>
        <span class="cf-bill-demo-tag"><i class="bi bi-shield-check"></i> {{ __('subscription.demo_tag') }}</span>
    </div>
    <div class="cf-prod-demo mb-4" role="note"><i class="bi bi-info-circle-fill"></i><span>{{ __('subscription.demo') }}</span></div>
    <section class="cf-bill-overview cf-card" aria-labelledby="bill-overview-title">
        <div class="cf-bill-overview-top">
            <div><div class="text-secondary small">{{ __('subscription.current') }}</div><h2 id="bill-overview-title" class="h4 mb-1">{{ __('subscription.free') }}</h2><span class="small opacity-75">{{ __('subscription.no_charge') }}</span></div>
            <span class="cf-bill-bolt"><i class="bi bi-lightning-charge-fill"></i></span>
        </div>
        <div class="cf-bill-metrics">
            <div><div class="cf-bill-value" data-credits-current>{{ $available }} <span>/ {{ $total }}</span></div><div>{{ __('subscription.balance') }}</div></div>
            <div><div class="cf-bill-value">{{ $used }}</div><div>{{ __('subscription.used') }}</div></div>
        </div>
        <div class="progress" role="progressbar" aria-label="{{ __('subscription.remaining') }}" aria-valuenow="{{ $available }}" aria-valuemin="0" aria-valuemax="{{ $total }}"><div class="progress-bar" style="width:{{ $total ? $available / $total * 100 : 0 }}%"></div></div>
        <p class="small mb-0 mt-3 opacity-75">{{ __('subscription.credits_note') }}</p>
    </section>

    <section class="mt-5" aria-labelledby="bill-plans-title">
        <div class="cf-bill-section-head"><div><h2 id="bill-plans-title" class="h4">{{ __('subscription.plans') }}</h2><p class="text-secondary mb-0">{{ __('subscription.plans_lead') }}</p></div></div>
        <div class="cf-bill-plans">
            @foreach($plans as $plan)
                <article class="cf-card cf-bill-plan {{ $plan['key']==='free' ? 'is-current' : '' }}" data-plan-card="{{ $plan['key'] }}">
                    <div class="cf-bill-plan-icon"><i class="bi {{ $plan['icon'] }}"></i></div>
                    <h3 class="h5">{{ __('subscription.plan_'.$plan['key']) }}</h3>
                    <p class="text-secondary">{{ __('subscription.p_'.$plan['key']) }}</p>
                    <div class="cf-bill-price">{{ __('subscription.price_pending') }}</div>
                    <div class="cf-bill-plan-features">
                        @foreach(['feature1','feature2','feature3','feature4'] as $feature)
                        <div><i class="bi bi-check-circle-fill"></i> <span>{{ __('subscription.'.$feature) }}</span></div>
                        @endforeach
                        <div><i class="bi bi-info-circle"></i> <span>{{ __('subscription.quota') }}: {{ __('subscription.quota_pending') }}</span></div>
                    </div>
                    @if($plan['key']==='free')
                        <div class="cf-bill-plan-current"><i class="bi bi-check-circle"></i> {{ __('subscription.current_badge') }}</div>
                    @else
                        <button type="button" class="btn btn-outline-primary w-100" data-plan-preview="{{ $plan['key'] }}" aria-controls="cf-bill-plan-feedback" aria-expanded="false">{{ __('subscription.details') }} <i class="bi bi-arrow-right bi-flip"></i></button>
                    @endif
                </article>
            @endforeach
        </div>
        <div id="cf-bill-plan-feedback" class="cf-bill-feedback" role="status" aria-live="polite" hidden>
            <i class="bi bi-info-circle-fill"></i> <div><strong data-plan-name></strong><p class="mb-0">{{ __('subscription.no_purchase') }}</p></div>
            <button type="button" class="btn-close" aria-label="{{ __('common.close') }}" data-close-preview></button>
        </div>
    </section>

    <div class="cf-bill-bottom">
        <section class="cf-card cf-card-body" aria-labelledby="bill-credits-title">
            <h2 id="bill-credits-title" class="h5 mb-2">{{ __('subscription.how') }}</h2>
            <p class="text-secondary">{{ __('subscription.how_intro') }}</p>
            <ol class="cf-bill-rules">
                @foreach(['rule1','rule2','rule3'] as $rule)<li>{{ __('subscription.'.$rule) }}</li>@endforeach
            </ol>
            <div class="cf-bill-note"><i class="bi bi-info-circle"></i><span>{{ __('subscription.rule_notice') }}</span></div>
        </section>
        <section class="cf-card cf-card-body" aria-labelledby="bill-history-title">
            <h2 id="bill-history-title" class="h5 mb-1">{{ __('subscription.history') }}</h2>
            <p class="text-secondary small">{{ __('subscription.history_lead') }}</p>
            <div class="cf-bill-filter"><label for="bill-filter" class="form-label small mb-1">{{ __('subscription.filter') }}</label><select id="bill-filter" class="form-select" data-movement-filter><option value="all">{{ __('subscription.all') }}</option><option value="credit">{{ __('subscription.credit') }}</option><option value="debit">{{ __('subscription.debit') }}</option></select></div>
            <div class="cf-bill-ledger" data-ledger>
                @foreach($sampleMovements as $movement)
                <div class="cf-bill-entry" data-movement="{{ $movement['type'] }}">
                    <span class="cf-bill-movement-icon {{ $movement['type'] }}"><i class="bi {{ $movement['delta'] > 0 ? 'bi-plus-lg' : ($movement['delta'] < 0 ? 'bi-dash-lg' : 'bi-check-lg') }}"></i></span>
                    <div class="cf-bill-entry-label"><strong>{{ __('subscription.demo_events')[$movement['label']] }}</strong><small>{{ __('subscription.demo_tag') }} · {{ __('subscription.balance_after') }}: {{ $movement['balance'] }}</small></div>
                    <strong class="cf-bill-amount {{ $movement['type'] }}" dir="ltr">{{ $movement['delta'] > 0 ? '+' : '' }}{{ $movement['delta'] }}</strong>
                </div>
                @endforeach
                <p class="text-secondary small mt-3" data-ledger-empty hidden>{{ __('subscription.none') }}</p>
            </div>
        </section>
    </div>
    <section class="cf-card cf-card-body mt-4" aria-labelledby="bill-faq-title"><h2 id="bill-faq-title" class="h5 mb-3">{{ __('subscription.faq') }}</h2>
        <div class="accordion accordion-flush" id="cf-bill-faq">
            @foreach([1,2,3] as $n)
            <div class="accordion-item"><h3 class="accordion-header" id="bill-q-{{ $n }}"><button class="accordion-button {{ $n===1 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#bill-a-{{ $n }}" aria-expanded="{{ $n===1 ? 'true' : 'false' }}" aria-controls="bill-a-{{ $n }}">{{ __('subscription.faq'.$n) }}</button></h3><div id="bill-a-{{ $n }}" class="accordion-collapse collapse {{ $n===1 ? 'show' : '' }}" data-bs-parent="#cf-bill-faq" aria-labelledby="bill-q-{{ $n }}"><div class="accordion-body text-secondary">{{ __('subscription.answer'.$n) }}</div></div></div>
            @endforeach
        </div>
    </section>
    <div class="cf-bill-footer"><span><i class="bi bi-question-circle"></i> {{ __('subscription.help_text') }}</span><a class="btn btn-ghost" href="{{ route('app.dashboard') }}">{{ __('subscription.dashboard') }} <i class="bi bi-arrow-right bi-flip"></i></a></div>
</div>
@endsection
