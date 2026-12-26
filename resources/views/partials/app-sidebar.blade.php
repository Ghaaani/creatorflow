@php
    $user = \App\Support\Demo\DemoData::user();
    $nav = [
        ['group' => 'workspace', 'items' => [
            ['app.dashboard', 'bi-house-door', 'dashboard'],
            ['app.creations', 'bi-images', 'creations'],
            ['app.products', 'bi-box-seam', 'products'],
            ['app.business', 'bi-shop', 'business'],
            ['app.history', 'bi-clock-history', 'history'],
        ]],
        ['group' => 'account', 'items' => [
            ['app.subscription', 'bi-stars', 'subscription'],
            ['app.settings', 'bi-gear', 'settings'],
            ['app.help', 'bi-life-preserver', 'help'],
        ]],
    ];
@endphp
<div class="cf-sidebar-head d-flex align-items-center justify-content-between">
    <x-logo :light="true" />
    @isset($offcanvas)<button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="{{ __('common.close') }}"></button>@endisset
</div>
<a href="{{ route('app.create') }}" class="cf-create-btn"><i class="bi bi-plus-circle-fill"></i> {{ __('app.nav.create') }}</a>
<nav aria-label="{{ __('app.nav.workspace') }}">
    @foreach($nav as $g)
        <div class="cf-nav-group">
            <div class="cf-nav-label">{{ __('app.nav.'.$g['group']) }}</div>
            @foreach($g['items'] as [$route, $icon, $key])
                <a href="{{ route($route) }}" class="cf-nav-link {{ request()->routeIs($route.'*') ? 'active' : '' }}" @if(request()->routeIs($route.'*')) aria-current="page" @endif>
                    <i class="bi {{ $icon }}"></i> {{ __('app.nav.'.$key) }}
                </a>
            @endforeach
        </div>
    @endforeach
</nav>
<div class="cf-sidebar-foot">
    <div class="cf-plan-card">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong style="font-size:.9rem">{{ __('app.plan.free') }}</strong>
            <i class="bi bi-stars" style="color:var(--cf-amber)"></i>
        </div>
        <div class="progress mb-2" role="progressbar" aria-valuenow="{{ $user['credits'] }}" aria-valuemin="0" aria-valuemax="{{ $user['credits_total'] }}">
            <div class="progress-bar" style="width: {{ $user['credits'] / $user['credits_total'] * 100 }}%"></div>
        </div>
        <small class="d-block mb-2">{{ __('app.plan.credits_of', ['left' => $user['credits'], 'total' => $user['credits_total']]) }}</small>
        <a href="{{ route('app.subscription') }}">{{ __('app.plan.upgrade') }} <i class="bi bi-arrow-right bi-flip"></i></a>
    </div>
</div>
