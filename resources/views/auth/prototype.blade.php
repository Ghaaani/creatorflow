@extends('layouts.public')
@section('title', __('auth_ui.'.$screen.'.title'))
@section('content')
@php
    $safeScreen = in_array($screen, ['login', 'register', 'forgot', 'reset'], true) ? $screen : 'login';
    $fields = __('auth_ui.'.$safeScreen.'.fields');
    $icons = ['login' => 'bi-box-arrow-in-right', 'register' => 'bi-person-plus', 'forgot' => 'bi-envelope-open', 'reset' => 'bi-shield-lock'];
@endphp
<section class="cf-auth-hero" aria-labelledby="cf-auth-heading">
    <div class="container cf-auth-grid">
        <div class="cf-auth-intro">
            <span class="cf-auth-kicker"><i class="bi bi-stars" aria-hidden="true"></i> {{ __('auth_ui.eyebrow') }}</span>
            <h1 id="cf-auth-heading">{{ __('auth_ui.'.$safeScreen.'.title') }}</h1>
            <p>{{ __('auth_ui.'.$safeScreen.'.intro') }}</p>
            <ul class="cf-auth-benefits">
                @foreach(__('auth_ui.benefits') as $index => $benefit)
                    <li><i class="bi {{ ['bi-palette', 'bi-translate', 'bi-images'][$index] }}" aria-hidden="true"></i> {{ $benefit }}</li>
                @endforeach
            </ul>
            <div class="cf-auth-proof" role="note"><i class="bi bi-shield-check" aria-hidden="true"></i><span>{{ __('auth_ui.safe_note') }}</span></div>
        </div>
        <div class="cf-auth-card">
            <div class="cf-auth-card-header">
                <span class="cf-auth-card-icon"><i class="bi {{ $icons[$safeScreen] }}" aria-hidden="true"></i></span>
                <span class="cf-auth-demo-pill">{{ __('auth_ui.demo_badge') }}</span>
            </div>
            <h2>{{ __('auth_ui.'.$safeScreen.'.card_title') }}</h2>
            <p class="cf-auth-card-lead">{{ __('auth_ui.'.$safeScreen.'.card_intro') }}</p>
            <div class="cf-auth-warning" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i><span>{{ __('auth_ui.disabled_notice') }}</span></div>
            <fieldset class="cf-auth-fieldset" disabled aria-describedby="cf-auth-disabled-hint">
                <legend class="visually-hidden">{{ __('auth_ui.'.$safeScreen.'.card_title') }}</legend>
                @foreach($fields as $field)
                    <div class="mb-3">
                        <label class="form-label" for="auth-{{ $safeScreen }}-{{ $loop->index }}">{{ $field['label'] }}</label>
                        <input class="form-control" id="auth-{{ $safeScreen }}-{{ $loop->index }}" type="{{ $field['type'] }}" placeholder="{{ $field['placeholder'] }}" autocomplete="off" disabled>
                    </div>
                @endforeach
            </fieldset>
            <p id="cf-auth-disabled-hint" class="cf-auth-disabled-hint">{{ __('auth_ui.'.$safeScreen.'.disabled_hint') }}</p>
            <button type="button" class="btn btn-primary w-100" disabled aria-disabled="true">{{ __('auth_ui.'.$safeScreen.'.action') }}</button>
            <div class="cf-auth-divider"><span>{{ __('auth_ui.or') }}</span></div>
            <a href="{{ route('app.dashboard') }}" class="btn btn-outline-primary w-100"><i class="bi bi-window-sidebar" aria-hidden="true"></i> {{ __('auth_ui.demo_action') }}</a>
            <p class="cf-auth-demo-hint">{{ __('auth_ui.demo_explanation') }}</p>
            <nav class="cf-auth-links" aria-label="{{ __('auth_ui.navigation') }}">
                @if($safeScreen !== 'login')<a href="{{ route('login') }}">{{ __('auth_ui.links.login') }}</a>@endif
                @if($safeScreen !== 'register')<a href="{{ route('register') }}">{{ __('auth_ui.links.register') }}</a>@endif
                @if($safeScreen !== 'forgot')<a href="{{ route('password.request') }}">{{ __('auth_ui.links.forgot') }}</a>@endif
                @if($safeScreen === 'forgot' || $safeScreen === 'reset')<a href="{{ route('password.reset') }}">{{ __('auth_ui.links.reset') }}</a>@endif
            </nav>
        </div>
    </div>
</section>
@endsection
