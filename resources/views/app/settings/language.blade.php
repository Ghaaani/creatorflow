@extends('layouts.app')
@section('title', __('settings.language.title'))
@section('page_title', __('settings.language.title'))
@php
    $locale = app()->getLocale();
    $samples = [
        'ar' => 'مرحبًا! أنشئ منشورك الأول.',
        'fr' => 'Bonjour ! Créez votre première publication.',
        'en' => 'Hello! Create your first post.',
    ];
    $postSamples = [
        'ar' => ['ar', 'rtl', 'عطر العود الملكي — عرض خاص لهذا الأسبوع'],
        'ary' => ['ar-MA', 'rtl', 'عطر العود الملكي — عرض خاص غير هاد السيمانة'],
        'fr' => ['fr', 'ltr', 'Parfum Oud Royal — offre spéciale cette semaine'],
        'en' => ['en', 'ltr', 'Royal Oud perfume — special offer this week'],
    ];
    $labels = ['languages' => __('options.languages'), 'fromProfile' => __('settings.language.post_from_profile'), 'default' => __('settings.language.post_default')];
@endphp

@section('content')
<div class="cf-settings mx-auto" data-language-settings data-labels="{{ json_encode($labels, JSON_UNESCAPED_UNICODE) }}">
    @include('app.settings._head', ['title' => __('settings.language.title'), 'lead' => __('settings.language.lead')])

    @if(session('status') === 'language_saved')
        <div class="cf-tip tip-success mb-3" role="status" data-language-saved><i class="bi bi-check-circle-fill"></i><span>{{ __('settings.language.saved') }}</span></div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            {{-- Interface language (server session) --}}
            <section class="cf-card cf-card-body" aria-labelledby="lang-ui">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <span class="cf-set-ico"><i class="bi bi-window"></i></span>
                    <div>
                        <h2 class="h5 mb-1" id="lang-ui">{{ __('settings.language.ui_title') }}</h2>
                        <p class="small text-muted mb-0">{{ __('settings.language.ui_lead') }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('app.settings.language.update') }}" data-language-form>
                    @csrf
                    @error('ui_locale')<div class="cf-wiz-alert mb-3" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span>{{ $message }}</span></div>@enderror
                    <fieldset>
                        <legend class="visually-hidden">{{ __('settings.language.ui_title') }}</legend>
                        <div class="d-grid gap-2">
                            @foreach(['auto' => null] + config('creatorflow.ui_locales') as $code => $l)
                                <label class="cf-choice cf-choice-sm cf-lang-choice">
                                    <input type="radio" name="ui_locale" value="{{ $code }}" {{ $preference === $code ? 'checked' : '' }}>
                                    <span class="cf-choice-body">
                                        @if($code === 'auto')
                                            <span class="cf-choice-ico"><i class="bi bi-globe2"></i></span>
                                            <span class="min-w-0">
                                                <span class="cf-choice-title d-block">{{ __('settings.language.auto.t') }}</span>
                                                <span class="cf-choice-desc">{{ __('settings.language.auto.d') }}</span>
                                            </span>
                                        @else
                                            <span class="cf-choice-ico cf-lang-code-ico" aria-hidden="true">{{ $l['code'] }}</span>
                                            <span class="min-w-0">
                                                <span class="cf-choice-title d-flex flex-wrap align-items-center gap-2">
                                                    <span lang="{{ $code }}" dir="{{ $l['dir'] }}">{{ $l['name'] }}</span>
                                                    <span class="cf-chip cf-chip-xs"><i class="bi {{ $l['dir'] === 'rtl' ? 'bi-text-right' : 'bi-text-left' }}"></i> {{ __('settings.language.'.$l['dir']) }}</span>
                                                    @if($code === $locale)<span class="cf-chip cf-chip-xs chip-blue">{{ __('settings.language.current') }}</span>@endif
                                                </span>
                                                <span class="cf-choice-desc d-block" lang="{{ $code }}" dir="{{ $l['dir'] }}">{{ $samples[$code] }}</span>
                                            </span>
                                        @endif
                                    </span>
                                    <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                        <button type="submit" class="btn btn-primary" data-action="apply-language"><i class="bi bi-check2"></i> {{ __('settings.language.save') }}</button>
                        <span class="small text-muted"><i class="bi bi-info-circle"></i> {{ __('settings.language.menu_note') }}</span>
                    </div>
                    <p class="small text-muted mt-3 mb-0">{{ __('settings.language.session_note') }}</p>
                </form>
            </section>
        </div>

        <div class="col-lg-5">
            {{-- Post language (content, separate) --}}
            <section class="cf-card cf-card-body mb-4" aria-labelledby="lang-post">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <span class="cf-set-ico cf-set-ico-amber"><i class="bi bi-megaphone"></i></span>
                    <div>
                        <h2 class="h5 mb-1" id="lang-post">{{ __('settings.language.post_title') }}</h2>
                        <p class="small text-muted mb-0">{{ __('settings.language.post_lead') }}</p>
                    </div>
                </div>
                <dl class="cf-set-dl mb-2">
                    <dt>{{ __('settings.language.post_current') }}</dt>
                    <dd><span data-post-language>{{ __('settings.language.post_default') }}</span> <span class="small text-muted d-block" data-post-language-source></span></dd>
                </dl>
                <p class="small text-secondary">{{ __('settings.language.post_per_post') }}</p>
                <div class="fw-semibold small text-navy mb-2">{{ __('settings.language.available') }}</div>
                <ul class="cf-set-langs mb-3">
                    @foreach($postSamples as $code => [$htmlLang, $dir, $text])
                        <li><span class="cf-chip cf-chip-xs">{{ __("options.languages.$code") }}</span> <span class="text-secondary small text-break" lang="{{ $htmlLang }}" dir="{{ $dir }}">{{ $text }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('app.business') }}" class="btn btn-ghost btn-sm w-100"><i class="bi bi-shop"></i> {{ __('settings.language.post_edit') }}</a>
            </section>

            <section class="cf-biz-used cf-set-compare" aria-labelledby="lang-compare">
                <div class="fw-bold text-navy mb-3" id="lang-compare"><i class="bi bi-arrow-left-right text-blue"></i> {{ __('settings.language.compare_title') }}</div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <div class="cf-set-compare-box"><i class="bi bi-window"></i><strong>{{ __('settings.language.compare_ui') }}</strong><span>{{ __('settings.language.compare_ui_d') }}</span></div>
                    </div>
                    <div class="col-6">
                        <div class="cf-set-compare-box"><i class="bi bi-megaphone"></i><strong>{{ __('settings.language.compare_post') }}</strong><span>{{ __('settings.language.compare_post_d') }}</span></div>
                    </div>
                </div>
                <p class="small text-muted mb-0">{{ __('settings.language.compare_example') }}</p>
            </section>
        </div>
    </div>
</div>
@endsection
