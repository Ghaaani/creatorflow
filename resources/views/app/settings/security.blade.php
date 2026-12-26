@extends('layouts.app')
@section('title', __('settings.security.title'))
@section('page_title', __('settings.security.title'))
@php $user = \App\Support\Demo\DemoData::user(); @endphp

@section('content')
<div class="cf-settings mx-auto" data-security-settings data-reset-done="{{ __('settings.security.reset_demo_done') }}">
    @include('app.settings._head', ['title' => __('settings.security.title'), 'lead' => __('settings.security.lead')])

    <div class="cf-tip tip-warning mb-4" role="note" data-preview-banner>
        <i class="bi bi-eye"></i>
        <span><strong>{{ __('settings.security.preview_title') }}.</strong> {{ __('settings.security.preview_text') }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            {{-- Password: visual prototype only. Inputs are disabled and have no name, so nothing can be submitted or stored. --}}
            <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-pass">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                    <div class="d-flex align-items-start gap-3 min-w-0">
                        <span class="cf-set-ico"><i class="bi bi-key"></i></span>
                        <div>
                            <h2 class="h5 mb-1" id="sec-pass">{{ __('settings.security.password_title') }}</h2>
                            <p class="small text-muted mb-0">{{ __('settings.security.password_lead') }}</p>
                        </div>
                    </div>
                    <span class="cf-chip cf-chip-xs flex-none">{{ __('settings.security.soon') }}</span>
                </div>
                <fieldset disabled aria-describedby="sec-pass-rules" data-password-preview>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="sec-current">{{ __('settings.security.current_password') }}</label>
                            <input type="password" class="form-control" id="sec-current" autocomplete="off" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sec-new">{{ __('settings.security.new_password') }}</label>
                            <input type="password" class="form-control" id="sec-new" autocomplete="off" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sec-confirm">{{ __('settings.security.confirm_password') }}</label>
                            <input type="password" class="form-control" id="sec-confirm" autocomplete="off" disabled>
                        </div>
                    </div>
                    <div class="cf-set-rules mt-3" id="sec-pass-rules">
                        <div class="small fw-semibold text-navy mb-1">{{ __('settings.security.rules_title') }}</div>
                        <ul>@foreach(__('settings.security.rules') as $r)<li><i class="bi bi-circle"></i> {{ $r }}</li>@endforeach</ul>
                    </div>
                    <button type="button" class="btn btn-primary mt-2" disabled><i class="bi bi-key"></i> {{ __('settings.security.change_password') }}</button>
                </fieldset>
            </section>

            <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-login">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <span class="cf-set-ico"><i class="bi bi-box-arrow-in-right"></i></span>
                    <h2 class="h5 mb-0 align-self-center" id="sec-login">{{ __('settings.security.login_title') }}</h2>
                </div>
                <dl class="cf-set-dl mb-3">
                    <dt>{{ __('settings.security.login_email') }}</dt>
                    <dd class="ltr-iso text-break" dir="ltr">{{ $user['email'] }}</dd>
                </dl>
                <div class="cf-set-row">
                    <div class="min-w-0">
                        <div class="fw-semibold text-navy" id="sec-2fa">{{ __('settings.security.two_factor.t') }}</div>
                        <div class="small text-muted" id="sec-2fa-d">{{ __('settings.security.two_factor.d') }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-none">
                        <span class="cf-chip cf-chip-xs">{{ __('settings.security.soon') }}</span>
                        <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" disabled aria-labelledby="sec-2fa" aria-describedby="sec-2fa-d"></div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-devices">
                <h2 class="h6 fw-bold text-navy mb-3" id="sec-devices"><i class="bi bi-laptop text-blue"></i> {{ __('settings.security.sessions_title') }}</h2>
                <div class="cf-set-row">
                    <span class="cf-set-ico cf-set-ico-sm"><i class="bi bi-browser-chrome"></i></span>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold text-navy">{{ __('settings.security.this_browser') }}</div>
                        <div class="small text-muted">{{ __('settings.security.this_browser_d') }}</div>
                    </div>
                    <span class="cf-dot-live" aria-hidden="true"></span>
                </div>
                <button type="button" class="btn btn-ghost btn-sm w-100 mt-3" disabled>{{ __('settings.security.signout_all') }} · {{ __('settings.security.soon') }}</button>
            </section>

            {{-- Demo data: the only active action on this page (explicit, confirmed). --}}
            <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-data">
                <h2 class="h6 fw-bold text-navy mb-1" id="sec-data"><i class="bi bi-hdd text-blue"></i> {{ __('settings.security.data_title') }}</h2>
                <p class="small text-muted">{{ __('settings.security.data_lead') }}</p>
                <ul class="cf-set-list mb-3">@foreach(__('settings.security.data_items') as $it)<li>{{ $it }}</li>@endforeach</ul>
                <button type="button" class="btn btn-outline-danger btn-sm w-100" data-action="reset-demo"><i class="bi bi-eraser"></i> {{ __('settings.security.reset_demo') }}</button>
            </section>

            <section class="cf-card cf-card-body cf-set-danger" aria-labelledby="sec-delete">
                <div class="cf-set-row">
                    <div class="min-w-0">
                        <h2 class="h6 fw-bold text-danger mb-1" id="sec-delete">{{ __('settings.security.delete_title') }}</h2>
                        <div class="small text-muted">{{ __('settings.security.delete_d') }}</div>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm text-danger flex-none" disabled aria-describedby="sec-delete">{{ __('settings.security.soon') }}</button>
                </div>
            </section>
        </div>
    </div>
</div>
@include('app.partials.confirm-modal', ['id' => 'cf-demo-reset', 'title' => __('settings.security.reset_demo_title'), 'text' => __('settings.security.reset_demo_text'), 'confirm' => __('settings.security.reset_demo_confirm'), 'icon' => 'bi-eraser'])
@endsection
