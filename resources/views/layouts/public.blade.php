@extends('layouts.base')
@section('body_class', 'cf-public')
@section('body')
@include('partials.proto-bar')
<header class="cf-navbar">
    <nav class="navbar navbar-expand-xxl">
        <div class="container">
            <x-logo />
            <div class="d-flex align-items-center gap-2 order-lg-last">
                <div class="d-none d-xxl-block">@include('partials.lang-switcher')</div>
                <a href="{{ route('login') }}" class="btn btn-ghost d-none d-md-inline-flex">{{ __('common.login') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary">{{ __('common.start_free') }}</a>
                <button class="navbar-toggler border-0 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#cfNav" aria-controls="cfNav" aria-expanded="false" aria-label="{{ __('common.menu') }}">
                    <i class="bi bi-list fs-2 text-navy"></i>
                </button>
            </div>
            <div class="collapse navbar-collapse" id="cfNav">
                <ul class="navbar-nav mx-auto">
                    @foreach(['features' => 'features', 'how' => 'how', 'pricing' => 'pricing', 'faq' => 'faq', 'about' => 'about', 'contact' => 'contact'] as $route => $key)
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}">{{ __("marketing.nav.$key") }}</a></li>
                    @endforeach
                </ul>
                <div class="d-xxl-none py-3 d-flex gap-2">
                    @include('partials.lang-switcher', ['align' => 'start'])
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm d-md-none">{{ __('common.login') }}</a>
                </div>
            </div>
        </div>
    </nav>
</header>

<main id="main">@yield('content')</main>

<footer class="cf-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <x-logo :light="true" />
                <p class="mt-3 mb-0" style="max-width:320px">{{ __('marketing.footer.tagline') }}</p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h6>{{ __('marketing.footer.product') }}</h6>
                <ul>
                    <li><a href="{{ route('features') }}">{{ __('marketing.nav.features') }}</a></li>
                    <li><a href="{{ route('how') }}">{{ __('marketing.nav.how') }}</a></li>
                    <li><a href="{{ route('pricing') }}">{{ __('marketing.nav.pricing') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6>{{ __('marketing.footer.company') }}</h6>
                <ul>
                    <li><a href="{{ route('about') }}">{{ __('marketing.nav.about') }}</a></li>
                    <li><a href="{{ route('contact') }}">{{ __('marketing.nav.contact') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>{{ __('marketing.footer.help') }}</h6>
                <ul>
                    <li><a href="{{ route('faq') }}">{{ __('marketing.nav.faq') }}</a></li>
                    <li><span>{{ __('marketing.footer.legal') }} — {{ __('public_pages.legal_pending') }}</span></li>
                </ul>
            </div>
        </div>
        <div class="cf-footer-bottom d-flex flex-wrap justify-content-between gap-3 align-items-center">
            <span>© {{ date('Y') }} CreatorFlow. {{ __('common.all_rights') }} · {{ __('common.made_in') }}</span>
            @include('partials.lang-switcher', ['dark' => true, 'align' => 'end'])
        </div>
    </div>
</footer>
@endsection
