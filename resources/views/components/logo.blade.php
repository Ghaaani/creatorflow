@props(['light' => false])
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'cf-logo'.($light ? ' cf-logo-light' : '')]) }} aria-label="CreatorFlow">
    <svg class="cf-logo-mark" viewBox="0 0 64 64" aria-hidden="true">
        <defs><linearGradient id="cfg{{ $light ? 'l' : 'd' }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1769AA"/><stop offset="1" stop-color="#102A43"/></linearGradient></defs>
        <rect width="64" height="64" rx="16" fill="{{ $light ? '#ffffff' : 'url(#cfgd)' }}"/>
        <path d="M17 40c6 0 8.5-16 15-16s9 16 15 16" fill="none" stroke="{{ $light ? '#102A43' : '#ffffff' }}" stroke-width="6" stroke-linecap="round"/>
        <circle cx="46.5" cy="21.5" r="5" fill="{{ $light ? '#1769AA' : '#8EC3EE' }}"/>
    </svg>
    <span dir="ltr">Creator<em>Flow</em></span>
</a>
