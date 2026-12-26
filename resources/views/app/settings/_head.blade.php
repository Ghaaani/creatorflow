{{-- Shared header for the settings screens: title, demo notice and section navigation. --}}
@php
    $tabs = [
        ['app.settings', 'bi-person-circle', 'account'],
        ['app.settings.language', 'bi-translate', 'language'],
        ['app.settings.security', 'bi-shield-lock', 'security'],
    ];
@endphp
<div class="cf-page-head">
    <div>
        <h1>{{ $title }}</h1>
        <p>{{ $lead }}</p>
    </div>
    <span class="cf-chip chip-warning flex-none"><i class="bi bi-person-badge"></i> {{ __('settings.demo_badge') }}</span>
</div>
<nav class="cf-set-tabs mb-4" aria-label="{{ __('settings.nav.label') }}">
    @foreach($tabs as [$route, $icon, $key])
        @php $active = request()->routeIs($route); @endphp
        <a href="{{ route($route) }}" class="cf-set-tab {{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
            <i class="bi {{ $icon }}"></i><span>{{ __('settings.nav.'.$key) }}</span>
        </a>
    @endforeach
</nav>
