@props(['dark' => false, 'align' => 'end'])
@php $current = app()->getLocale(); @endphp
<div class="dropdown cf-lang">
    <button class="btn {{ $dark ? 'btn-navy' : 'btn-ghost' }} btn-sm d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('common.interface_language') }}">
        <i class="bi bi-globe2"></i>
        <span class="d-none d-sm-inline">{{ config("creatorflow.ui_locales.$current.name") }}</span>
        <span class="d-sm-none">{{ config("creatorflow.ui_locales.$current.code") }}</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-{{ $align }}">
        @foreach(config('creatorflow.ui_locales') as $code => $l)
            <li><a class="dropdown-item d-flex align-items-center gap-2 {{ $code === $current ? 'active' : '' }}"
                   href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" lang="{{ $code }}" dir="{{ $l['dir'] }}" hreflang="{{ $code }}">
                <span class="cf-lang-code">{{ $l['code'] }}</span> {{ $l['name'] }}
                @if($code === $current)<i class="bi bi-check2 ms-auto text-blue"></i>@endif
            </a></li>
        @endforeach
    </ul>
</div>
