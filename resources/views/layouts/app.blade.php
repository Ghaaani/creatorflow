@extends('layouts.base')
@section('body_class', 'cf-app')
@push('head')
    {{-- Apply saved display preferences before first paint (whitelisted values only; see account-store.js). --}}
    <script>try{var a=JSON.parse(sessionStorage.getItem('cf.account.v1')||'null'),p=a&&a.v===1&&Array.isArray(a.items)&&a.items[0]&&a.items[0].prefs,d=document.documentElement;if(p){if(p.text_size==='large')d.setAttribute('data-text-size','large');if(p.density==='compact')d.setAttribute('data-density','compact');if(p.motion==='reduce')d.setAttribute('data-motion','reduce');}}catch(e){}</script>
@endpush
@section('body')
@php $user = \App\Support\Demo\DemoData::user(); @endphp
<aside class="cf-sidebar d-none d-lg-flex">@include('partials.app-sidebar')</aside>
<div class="offcanvas offcanvas-start cf-sidebar" tabindex="-1" id="cfSidebar" aria-label="{{ __('common.menu') }}">
    @include('partials.app-sidebar', ['offcanvas' => true])
</div>

<div class="cf-main">
    @include('partials.proto-bar')
    <header class="cf-topbar">
        <button class="btn btn-ghost btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#cfSidebar" aria-controls="cfSidebar" aria-label="{{ __('common.menu') }}"><i class="bi bi-list fs-5"></i></button>
        <div class="min-w-0 flex-grow-1 d-flex align-items-center gap-2" style="min-width:0">
            @hasSection('back')<a href="@yield('back')" class="btn btn-ghost btn-icon btn-sm flex-none" aria-label="{{ __('common.back') }}"><i class="bi bi-arrow-left bi-flip"></i></a>@endif
            <h1 class="cf-topbar-title">@yield('page_title')</h1>
        </div>
        <a href="{{ route('app.subscription') }}" class="cf-credits text-decoration-none" title="{{ __('common.credits_left') }}">
            <span class="cf-credits-ico"><i class="bi bi-lightning-charge-fill"></i></span>
            <span>{{ $user['credits'] }}</span>
        </a>
        <div class="d-none d-md-block">@include('partials.lang-switcher')</div>
        <div class="dropdown">
            <button class="btn p-0 border-0" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('app.nav.profile') }}">
                <span class="cf-avatar" data-account-initials>{{ $user['initials'] }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2"><div class="fw-bold text-navy text-break" data-account-name dir="auto">{{ app()->getLocale() === 'ar' ? $user['name'] : $user['name_latin'] }}</div><div class="small text-muted ltr-iso">{{ $user['email'] }}</div></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('app.settings') }}"><i class="bi bi-person me-2"></i>{{ __('app.nav.profile') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('app.business') }}"><i class="bi bi-shop me-2"></i>{{ __('app.nav.business') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('app.settings.language') }}"><i class="bi bi-translate me-2"></i>{{ __('app.nav.language') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="{{ route('home') }}"><i class="bi bi-box-arrow-right me-2"></i>{{ __('common.logout') }}</a></li>
            </ul>
        </div>
    </header>

    <main id="main" class="cf-content @yield('content_class')">
        @yield('content')
    </main>
</div>

{{-- Phase 2 demo stores (products, creations, activity): shared configuration, no secrets --}}
<script type="application/json" id="cf-workspace-config">@json(\App\Support\Demo\DemoCreations::workspaceConfig(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)</script>

<nav class="cf-tabbar d-lg-none" aria-label="{{ __('common.menu') }}">
    <a href="{{ route('app.dashboard') }}" class="cf-tab {{ request()->routeIs('app.dashboard') ? 'active' : '' }}"><i class="bi bi-house-door{{ request()->routeIs('app.dashboard') ? '-fill' : '' }}"></i>{{ __('app.nav.dashboard') }}</a>
    <a href="{{ route('app.creations') }}" class="cf-tab {{ request()->routeIs('app.creations*', 'app.results') ? 'active' : '' }}"><i class="bi bi-images"></i>{{ __('app.nav.tab_creations') }}</a>
    <a href="{{ route('app.create') }}" class="cf-tab cf-tab-create"><span class="cf-tab-create-btn"><i class="bi bi-plus-lg"></i></span>{{ __('app.nav.create_short') }}</a>
    <a href="{{ route('app.products') }}" class="cf-tab {{ request()->routeIs('app.products*') ? 'active' : '' }}"><i class="bi bi-box-seam"></i>{{ __('app.nav.tab_products') }}</a>
    <a href="#" class="cf-tab" data-bs-toggle="offcanvas" data-bs-target="#cfSidebar"><i class="bi bi-grid"></i>{{ __('app.nav.more') }}</a>
</nav>
@endsection
