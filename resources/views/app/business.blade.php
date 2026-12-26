@extends('layouts.app')
@section('title', __('business.title'))
@section('page_title', __('business.title'))
@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
@php
    $bizLabels = [
        'errors' => __('business.errors'),
        'contrast' => __('business.fields.contrast'),
        'contrastChecks' => __('business.contrast_checks'),
        'completion' => __('business.completion'),
        'saved' => __('business.saved'),
        'resetDone' => __('business.reset_done'),
        'demoLoaded' => __('business.demo_loaded'),
        'sample' => __('business.preview_sample'),
        'logoAdd' => __('business.fields.logo_add'),
        'logoReplace' => __('business.fields.logo_replace'),
    ];
@endphp

@section('content')
<div class="cf-biz mx-auto" data-business data-labels="{{ json_encode($bizLabels, JSON_UNESCAPED_UNICODE) }}">
    <div class="cf-page-head">
        <div>
            <h1>{{ __('business.title') }}</h1>
            <p>{{ __('business.lead') }}</p>
        </div>
        <div class="cf-biz-progress" data-completion hidden>
            <div class="cf-biz-ring" data-completion-ring style="--p:0"><span data-completion-value>0%</span></div>
            <div class="small fw-semibold text-navy" data-completion-text></div>
        </div>
    </div>

    <div class="cf-prod-demo" role="note"><i class="bi bi-info-circle-fill"></i><span>{{ __('business.store_note') }}</span></div>
    <div class="cf-tip tip-warning mb-3" role="status" data-example-note hidden><i class="bi bi-person-badge"></i><span><strong>{{ __('business.example_badge') }}.</strong> {{ __('business.example_note') }}</span></div>
    <div class="cf-tip tip-warning mb-3" role="status" data-damaged-note hidden><i class="bi bi-exclamation-triangle"></i><span></span></div>

    {{-- First time: no profile yet --}}
    <section class="cf-card cf-biz-empty" data-business-empty hidden aria-labelledby="biz-empty-title">
        <div class="cf-empty-ico"><i class="bi bi-shop"></i></div>
        <h2 class="h4" id="biz-empty-title">{{ __('business.empty_title') }}</h2>
        <p class="text-secondary mx-auto" style="max-width:520px">{{ __('business.empty_text') }}</p>
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <button type="button" class="btn btn-primary btn-lg" data-action="start"><i class="bi bi-pencil-square"></i> {{ __('business.start') }}</button>
            <button type="button" class="btn btn-ghost btn-lg" data-action="load-demo"><i class="bi bi-eye"></i> {{ __('business.try_example') }}</button>
        </div>
        <div class="cf-biz-used text-start mx-auto">
            <div class="fw-bold text-navy mb-2"><i class="bi bi-megaphone text-blue"></i> {{ __('business.used_title') }}</div>
            <ul>@foreach(__('business.used_items') as $it)<li><i class="bi bi-check2-circle"></i> {{ $it }}</li>@endforeach</ul>
            <p class="small text-muted mb-0">{{ __('business.not_used') }}</p>
        </div>
    </section>

    <form id="cf-business-form" novalidate autocomplete="off" data-business-form hidden>
        <div class="cf-wiz-alert" role="alert" data-error-summary hidden tabindex="-1"><i class="bi bi-exclamation-circle-fill"></i><span></span></div>
        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Essentials --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="biz-s1">
                    <h2 class="cf-card-title mb-3" id="biz-s1">{{ __('business.sections.essentials') }}</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label d-flex gap-2 align-items-center" for="bz-name">{{ __('business.fields.name') }} <span class="cf-req">{{ __('wizard.step2.required') }}</span></label>
                            <input type="text" class="form-control form-control-lg" id="bz-name" name="name" maxlength="60" required aria-required="true" aria-describedby="err-name" placeholder="{{ __('business.fields.name_ph') }}" dir="auto">
                            <div class="invalid-feedback" id="err-name" data-error-for="name"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-flex gap-2 align-items-center" for="bz-category">{{ __('business.fields.category') }} <span class="cf-req">{{ __('wizard.step2.required') }}</span></label>
                            <select class="form-select form-select-lg" id="bz-category" name="category" required aria-required="true" aria-describedby="err-category">
                                @foreach(\App\Http\Requests\CreatePostDraftRequest::CATEGORIES as $c)<option value="{{ $c }}">{{ __("options.categories.$c") }}</option>@endforeach
                            </select>
                            <div class="invalid-feedback" id="err-category" data-error-for="category"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="bz-tagline">{{ __('business.fields.tagline') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" class="form-control" id="bz-tagline" name="tagline" maxlength="80" aria-describedby="err-tagline" placeholder="{{ __('business.fields.tagline_ph') }}" dir="auto">
                            <div class="invalid-feedback" id="err-tagline" data-error-for="tagline"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="bz-description">{{ __('business.fields.description') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <textarea class="form-control" id="bz-description" name="description" rows="2" maxlength="300" aria-describedby="err-description" placeholder="{{ __('business.fields.description_ph') }}" dir="auto"></textarea>
                            <div class="invalid-feedback" id="err-description" data-error-for="description"></div>
                        </div>
                    </div>
                </section>

                {{-- Brand identity --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="biz-s2">
                    <h2 class="cf-card-title mb-3" id="biz-s2">{{ __('business.sections.brand') }}</h2>

                    <div class="cf-biz-logo-row mb-4">
                        <span class="cf-biz-logo-preview" data-logo-preview aria-hidden="true"></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-navy mb-1" id="lbl-logo">{{ __('business.fields.logo') }} <span class="cf-optional small fw-normal">{{ __('common.optional') }}</span></div>
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                <label class="btn btn-soft btn-sm mb-0" for="bz-logo"><i class="bi bi-upload"></i> <span data-logo-add-label>{{ __('business.fields.logo_add') }}</span></label>
                                <input type="file" class="visually-hidden" id="bz-logo" accept="image/png,image/jpeg,image/webp" aria-labelledby="lbl-logo" aria-describedby="hint-logo err-logo">
                                <button type="button" class="btn btn-ghost btn-sm text-danger" data-action="remove-logo" hidden><i class="bi bi-x-lg"></i> {{ __('business.fields.logo_remove') }}</button>
                            </div>
                            <div class="form-text mt-0" id="hint-logo">{{ __('business.fields.logo_hint') }}</div>
                            <div class="invalid-feedback d-block" id="err-logo" data-error-for="logo" role="alert"></div>
                        </div>
                    </div>

                    <fieldset>
                        <legend class="form-label fs-6">{{ __('business.shared.colors_label') }}</legend>
                        <div class="row g-2 mb-3">
                            @foreach(['auto', 'custom'] as $mode)
                                <div class="col-sm-6">
                                    <label class="cf-choice cf-choice-sm">
                                        <input type="radio" name="brand.mode" value="{{ $mode }}">
                                        <span class="cf-choice-body">
                                            <span class="cf-choice-ico"><i class="bi {{ $mode === 'auto' ? 'bi-magic' : 'bi-palette' }}"></i></span>
                                            <span><span class="cf-choice-title d-block">{{ __('business.fields.brand_'.$mode.'.t') }}</span><span class="cf-choice-desc">{{ __('business.fields.brand_'.$mode.'.d') }}</span></span>
                                        </span>
                                        <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    <div data-colors>
                        <div class="row g-3">
                            @foreach(['primary', 'secondary', 'accent'] as $k)
                                <div class="col-sm-4">
                                    <label class="form-label cf-color-label" for="bz-{{ $k }}-hex">{{ __('business.fields.'.$k) }} @if($k !== 'primary')<span class="cf-optional">{{ __('common.optional') }}</span>@endif</label>
                                    <div class="cf-color-field">
                                        <input type="color" class="form-control form-control-color" data-color-picker="{{ $k }}" aria-label="{{ __('business.fields.'.$k) }}">
                                        <input type="text" class="form-control" id="bz-{{ $k }}-hex" name="brand.{{ $k }}" maxlength="7" placeholder="#1769AA" dir="ltr" spellcheck="false" aria-describedby="err-brand-{{ $k }}">
                                    </div>
                                    @if($k === 'accent')<div class="form-text">{{ __('business.fields.accent_hint') }}</div>@endif
                                    <div class="invalid-feedback" id="err-brand-{{ $k }}" data-error-for="brand.{{ $k }}"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="cf-biz-contrast mt-3" aria-live="polite">
                            <div class="fw-semibold small text-navy mb-2">{{ __('business.fields.contrast_title') }}</div>
                            <div class="d-flex flex-wrap gap-2" data-contrast></div>
                            <p class="small text-muted mt-2 mb-0">{{ __('business.fields.contrast_note') }} <span data-contrast-tip hidden>{{ __('business.fields.contrast_low_tip') }}</span></p>
                        </div>
                        <button type="button" class="btn btn-ghost btn-sm mt-3" data-action="reset-colors"><i class="bi bi-arrow-counterclockwise"></i> {{ __('business.fields.reset_colors') }}</button>
                    </div>
                </section>

                {{-- Contacts --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="biz-s3">
                    <h2 class="cf-card-title mb-3" id="biz-s3">{{ __('business.sections.contact') }}</h2>
                    <div class="row g-3">
                        @foreach([['contact.phone', 'phone', 'tel', 'bz-phone'], ['contact.whatsapp', 'whatsapp', 'tel', 'bz-whatsapp'], ['contact.email', 'email', 'email', 'bz-email'], ['contact.website', 'website', 'url', 'bz-website']] as [$name, $key, $type, $id])
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $id }}">{{ __('business.fields.'.$key) }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                                <input type="{{ $type === 'url' ? 'text' : $type }}" @if($type === 'tel') inputmode="tel" @endif class="form-control" id="{{ $id }}" name="{{ $name }}" maxlength="{{ $type === 'url' ? 200 : ($type === 'email' ? 120 : 25) }}" dir="ltr" aria-describedby="{{ $key === 'whatsapp' ? 'hint-wa ' : '' }}err-{{ str_replace('.', '-', $name) }}" placeholder="{{ in_array($key, ['phone', 'whatsapp', 'website']) ? __('business.fields.'.$key.'_ph') : '' }}">
                                @if($key === 'whatsapp')<div class="form-text" id="hint-wa">{{ __('business.fields.whatsapp_hint') }}</div>@endif
                                <div class="invalid-feedback" id="err-{{ str_replace('.', '-', $name) }}" data-error-for="{{ $name }}"></div>
                            </div>
                        @endforeach
                        <div class="col-md-8">
                            <label class="form-label" for="bz-address">{{ __('business.fields.address') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" class="form-control" id="bz-address" name="address" maxlength="120" dir="auto">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bz-city">{{ __('business.fields.city') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" class="form-control" id="bz-city" name="city" maxlength="60" dir="auto">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="bz-adcontact">{{ __('business.fields.ad_contact') }}</label>
                            <select class="form-select" id="bz-adcontact" name="ad_contact" aria-describedby="hint-adc err-ad_contact">
                                @foreach(__('business.ad_contacts') as $ck => $cl)<option value="{{ $ck }}">{{ $cl }}</option>@endforeach
                            </select>
                            <div class="form-text" id="hint-adc">{{ __('business.fields.ad_contact_hint') }}</div>
                            <div class="invalid-feedback" id="err-ad_contact" data-error-for="ad_contact"></div>
                        </div>
                    </div>
                </section>

                {{-- Social --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="biz-s4">
                    <h2 class="cf-card-title mb-1" id="biz-s4">{{ __('business.sections.social') }}</h2>
                    <p class="small text-muted mb-3">{{ __('business.fields.social_hint') }}</p>
                    <div class="row g-3">
                        @foreach(['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'tiktok' => 'bi-tiktok', 'other' => 'bi-link-45deg'] as $net => $ico)
                            <div class="col-md-6">
                                <label class="form-label" for="bz-{{ $net }}"><i class="bi {{ $ico }} text-blue"></i> {{ __('business.fields.'.$net) }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                                <input type="text" class="form-control" id="bz-{{ $net }}" name="social.{{ $net }}" maxlength="200" dir="ltr" spellcheck="false" aria-describedby="err-social-{{ $net }}">
                                <div class="invalid-feedback" id="err-social-{{ $net }}" data-error-for="social.{{ $net }}"></div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Preferences --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="biz-s5">
                    <h2 class="cf-card-title mb-3" id="biz-s5">{{ __('business.sections.preferences') }}</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="bz-language">{{ __('business.fields.language') }}</label>
                            <select class="form-select" id="bz-language" name="language">
                                <option value="">{{ __('business.fields.language_auto') }}</option>
                                @foreach(__('options.languages') as $lk => $ll)<option value="{{ $lk }}">{{ $ll }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <fieldset>
                                <legend class="form-label fs-6">{{ __('business.fields.tone') }}</legend>
                                <div class="cf-pills">
                                    @foreach(__('business.tones') as $tk => $tl)<label class="cf-pill"><input type="radio" name="tone" value="{{ $tk }}"><span>{{ $tl }}</span></label>@endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="bz-audience">{{ __('business.fields.audience') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" class="form-control" id="bz-audience" name="audience" maxlength="200" placeholder="{{ __('business.fields.audience_ph') }}" dir="auto">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="bz-instructions">{{ __('business.fields.instructions') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <textarea class="form-control" id="bz-instructions" name="instructions" rows="2" maxlength="300" placeholder="{{ __('business.fields.instructions_ph') }}" dir="auto"></textarea>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="col-lg-4">
                <div class="cf-biz-aside">
                    <section class="cf-card cf-card-body mb-3" aria-labelledby="biz-prev">
                        <h2 class="cf-card-title mb-1" id="biz-prev">{{ __('business.fields.preview_title') }}</h2>
                        <p class="small text-muted mb-3">{{ __('business.fields.preview_note') }}</p>
                        <div class="cf-biz-previews" data-brand-preview></div>
                    </section>
                    <section class="cf-card cf-card-body mb-3" aria-labelledby="biz-checklist">
                        <h2 class="cf-card-title mb-2" id="biz-checklist">{{ __('app.dashboard.setup_title') }}</h2>
                        <ul class="cf-checklist" data-completion-list>
                            @foreach(__('business.completion_items') as $ck => $cl)
                                <li data-item="{{ $ck }}"><span class="cf-check-row"><span class="cf-check"><i class="bi bi-check-lg"></i></span> {{ $cl }}</span></li>
                            @endforeach
                        </ul>
                    </section>
                    <section class="cf-biz-used" aria-labelledby="biz-used">
                        <div class="fw-bold text-navy mb-2" id="biz-used"><i class="bi bi-megaphone text-blue"></i> {{ __('business.used_title') }}</div>
                        <ul>@foreach(__('business.used_items') as $it)<li><i class="bi bi-check2-circle"></i> {{ $it }}</li>@endforeach</ul>
                        <p class="small text-muted mb-0">{{ __('business.not_used') }}</p>
                    </section>
                </div>
            </aside>
        </div>

        <div class="cf-prod-savebar">
            <span class="small text-muted d-none d-md-inline"><i class="bi bi-info-circle"></i> {{ __('products.form.demo_save_note') }}</span>
            <div class="d-flex gap-2 ms-auto flex-wrap justify-content-end">
                <button type="button" class="btn btn-ghost text-danger" data-action="reset-profile" hidden><i class="bi bi-trash3"></i> <span class="d-none d-sm-inline">{{ __('business.reset') }}</span></button>
                <button type="submit" class="btn btn-primary" data-action="save"><i class="bi bi-check2"></i> {{ __('business.save') }}</button>
            </div>
        </div>
    </form>
</div>
@include('app.partials.confirm-modal', ['id' => 'cf-business-reset', 'title' => __('business.reset_title'), 'text' => __('business.reset_text'), 'confirm' => __('business.reset_confirm')])
@include('app.partials.design-bank')
@endsection
