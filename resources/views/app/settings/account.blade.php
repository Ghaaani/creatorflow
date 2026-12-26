@extends('layouts.app')
@section('title', __('settings.account.title'))
@section('page_title', __('settings.account.title'))
@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
@php
    $user = \App\Support\Demo\DemoData::user();
    $locale = app()->getLocale();
    $labels = [
        'errors' => __('settings.errors'),
        'saved' => __('settings.account.saved'),
        'resetDone' => __('settings.account.reset_done'),
        'postDefault' => __('settings.account.post_language_default'),
        'languages' => __('options.languages'),
    ];
@endphp

@section('content')
<div class="cf-settings mx-auto" data-account-settings data-labels="{{ json_encode($labels, JSON_UNESCAPED_UNICODE) }}">
    @include('app.settings._head', ['title' => __('settings.account.title'), 'lead' => __('settings.account.lead')])

    <div class="cf-prod-demo" role="note"><i class="bi bi-info-circle-fill"></i><span>{{ __('settings.demo_note') }}</span></div>
    <div class="cf-tip mb-3" role="status" data-defaults-note><i class="bi bi-person-badge"></i><span>{{ __('settings.account.defaults_note') }}</span></div>
    <div class="cf-tip tip-warning mb-3" role="status" data-damaged-note hidden><i class="bi bi-exclamation-triangle"></i><span>{{ __('settings.errors.damaged') }}</span></div>

    <form id="cf-account-form" novalidate autocomplete="off" data-account-form>
        <div class="cf-wiz-alert" role="alert" data-error-summary hidden tabindex="-1"><i class="bi bi-exclamation-circle-fill"></i><span>{{ __('settings.errors.summary') }}</span></div>
        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Profile --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="set-profile">
                    <h2 class="h5 mb-1" id="set-profile">{{ __('settings.account.profile_title') }}</h2>
                    <p class="small text-muted mb-4">{{ __('settings.account.profile_lead') }}</p>

                    <div class="cf-set-identity mb-4" aria-live="polite">
                        <span class="cf-set-avatar" data-preview-avatar style="background: {{ \App\Support\Demo\DemoAccount::AVATAR_COLORS[0] }}" aria-hidden="true">{{ $user['initials'] }}</span>
                        <div class="min-w-0">
                            <div class="small text-muted">{{ __('settings.account.preview') }}</div>
                            <div class="fw-bold text-navy text-break" data-preview-name dir="auto"></div>
                            <div class="small text-secondary text-break" data-preview-role dir="auto"></div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label d-flex gap-2 align-items-center" for="set-name">{{ __('settings.account.display_name') }} <span class="cf-req">{{ __('wizard.step2.required') }}</span></label>
                            <input type="text" class="form-control form-control-lg" id="set-name" name="display_name" maxlength="60" required aria-required="true" aria-describedby="err-display_name" placeholder="{{ __('settings.account.display_name_ph') }}" dir="auto" autocomplete="name">
                            <div class="invalid-feedback" id="err-display_name" data-error-for="display_name"></div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="set-role">{{ __('settings.account.role') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" class="form-control form-control-lg" id="set-role" name="role" maxlength="40" aria-describedby="err-role" placeholder="{{ __('settings.account.role_ph') }}" dir="auto" autocomplete="organization-title">
                            <div class="invalid-feedback" id="err-role" data-error-for="role"></div>
                        </div>
                        <div class="col-12">
                            <fieldset aria-describedby="hint-avatar">
                                <legend class="form-label fs-6 mb-1">{{ __('settings.account.avatar_color') }}</legend>
                                <p class="form-text mt-0 mb-2" id="hint-avatar">{{ __('settings.account.avatar_hint') }}</p>
                                <div class="cf-set-swatches">
                                    @foreach(\App\Support\Demo\DemoAccount::AVATAR_COLORS as $i => $c)
                                        <label class="cf-set-swatch" title="{{ __('settings.account.colors')[$i] }}">
                                            <input type="radio" name="avatar_color" value="{{ $c }}" class="visually-hidden">
                                            <span style="background: {{ $c }}" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                            <span class="visually-hidden">{{ __('settings.account.colors')[$i] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="set-email">{{ __('settings.account.email') }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="email" class="form-control ltr-iso" id="set-email" value="{{ $user['email'] }}" readonly aria-describedby="hint-email" dir="ltr">
                            </div>
                            <div class="form-text" id="hint-email">{{ __('settings.account.email_locked') }}</div>
                        </div>
                    </div>
                </section>

                {{-- Display --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="set-display">
                    <h2 class="h5 mb-1" id="set-display">{{ __('settings.account.display_title') }}</h2>
                    <p class="small text-muted mb-4">{{ __('settings.account.display_lead') }}</p>
                    @foreach([
                        ['text_size', 'text_sizes', ['normal' => 'bi-fonts', 'large' => 'bi-type']],
                        ['density', 'densities', ['comfortable' => 'bi-distribute-vertical', 'compact' => 'bi-list-ul']],
                        ['motion', 'motions', ['system' => 'bi-display', 'reduce' => 'bi-pause-circle']],
                    ] as [$pref, $group, $icons])
                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">{{ __('settings.account.'.$pref) }}</legend>
                            <div class="row g-2">
                                @foreach(__('settings.account.'.$group) as $val => $opt)
                                    <div class="col-sm-6">
                                        <label class="cf-choice cf-choice-sm">
                                            <input type="radio" name="prefs.{{ $pref }}" value="{{ $val }}">
                                            <span class="cf-choice-body">
                                                <span class="cf-choice-ico"><i class="bi {{ $icons[$val] }}"></i></span>
                                                <span><span class="cf-choice-title d-block">{{ $opt['t'] }}</span><span class="cf-choice-desc">{{ $opt['d'] }}</span></span>
                                            </span>
                                            <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </section>
            </div>

            <aside class="col-lg-4">
                <div class="cf-biz-aside">
                    {{-- Languages summary --}}
                    <section class="cf-card cf-card-body mb-4" aria-labelledby="set-langs">
                        <h2 class="h6 fw-bold text-navy mb-3" id="set-langs"><i class="bi bi-translate text-blue"></i> {{ __('settings.account.languages_title') }}</h2>
                        <dl class="cf-set-dl mb-3">
                            <dt>{{ __('settings.account.interface_language') }}</dt>
                            <dd data-ui-language>{{ config("creatorflow.ui_locales.$locale.name") }}</dd>
                            <dt>{{ __('settings.account.post_language') }}</dt>
                            <dd data-post-language>{{ __('settings.account.post_language_default') }}</dd>
                        </dl>
                        <a href="{{ route('app.settings.language') }}" class="btn btn-ghost btn-sm w-100"><i class="bi bi-translate"></i> {{ __('settings.account.manage_languages') }}</a>
                    </section>

                    {{-- Demo account --}}
                    <section class="cf-card cf-card-body mb-4" aria-labelledby="set-demo">
                        <h2 class="h6 fw-bold text-navy mb-3" id="set-demo"><i class="bi bi-person-badge text-blue"></i> {{ __('settings.account.demo_title') }}</h2>
                        <dl class="cf-set-dl mb-3">
                            <dt>{{ __('settings.account.demo_plan') }}</dt>
                            <dd>{{ __('app.plan.free') }}</dd>
                            <dt>{{ __('settings.account.demo_credits') }}</dt>
                            <dd>{{ __('settings.account.demo_credits_value', ['left' => $user['credits'], 'total' => $user['credits_total']]) }}</dd>
                        </dl>
                        <p class="small text-muted mb-0">{{ __('settings.account.demo_fictional') }}</p>
                    </section>

                    <section class="cf-biz-used" aria-labelledby="set-stored">
                        <div class="fw-bold text-navy mb-2" id="set-stored"><i class="bi bi-hdd text-blue"></i> {{ __('settings.account.stored_title') }}</div>
                        <ul>@foreach(__('settings.account.stored_items') as $it)<li><i class="bi bi-check2-circle"></i> {{ $it }}</li>@endforeach</ul>
                        <p class="small text-muted mb-0">{{ __('settings.account.not_stored') }}</p>
                    </section>
                </div>
            </aside>
        </div>

        <div class="cf-prod-savebar">
            <span class="small text-muted d-none d-md-inline"><i class="bi bi-info-circle"></i> {{ __('products.form.demo_save_note') }}</span>
            <div class="d-flex gap-2 ms-auto flex-wrap justify-content-end">
                <button type="button" class="btn btn-ghost" data-action="reset-account" hidden><i class="bi bi-arrow-counterclockwise"></i> <span>{{ __('settings.account.reset') }}</span></button>
                <button type="submit" class="btn btn-primary" data-action="save"><i class="bi bi-check2"></i> {{ __('settings.account.save') }}</button>
            </div>
        </div>
    </form>
</div>
@include('app.partials.confirm-modal', ['id' => 'cf-account-reset', 'title' => __('settings.account.reset_title'), 'text' => __('settings.account.reset_text'), 'confirm' => __('settings.account.reset_confirm'), 'danger' => false, 'icon' => 'bi-arrow-counterclockwise'])
@endsection
