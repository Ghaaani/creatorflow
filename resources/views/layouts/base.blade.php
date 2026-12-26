@php
    $locale = app()->getLocale();
    $dir = config("creatorflow.ui_locales.$locale.dir", 'rtl');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#102A43">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <meta name="description" content="{{ __('marketing.meta_description') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/scss/designs.scss', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body_class')">
    <a href="#main" class="skip-link">{{ __('common.skip_to_content') }}</a>
    @yield('body')
    @stack('scripts')
</body>
</html>
