@extends('layouts.app')
@php
    $stepKeys = ['business', 'product', 'preferences', 'review'];
    $objectiveIcons = ['promotion' => 'bi-tag', 'launch' => 'bi-stars', 'awareness' => 'bi-shop', 'announcement' => 'bi-megaphone', 'engagement' => 'bi-chat-heart'];
    $nativeLang = ['ar' => 'العربية', 'ary' => 'الدارجة', 'fr' => 'Français', 'en' => 'English'];
    $styleKeys = ['elegant', 'modern', 'minimal', 'bold', 'warm', 'fresh'];
    $sample = app()->getLocale() === 'ar' ? 'أب' : 'Aa';
    $accountBiz = $categories[$accountCategory]['business'][app()->getLocale() === 'ar' ? 'ar' : 'latin'];
@endphp
@section('title', __('wizard.title'))
@section('page_title', __('wizard.title'))
@section('back', route('app.dashboard'))
@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="cf-wiz mx-auto" data-wizard>
    {{-- Progress --}}
    <div class="cf-wiz-head">
        <div>
            <div class="cf-wiz-stepof" aria-live="polite"><span data-step-of>{{ __('wizard.step_of', ['n' => 1]) }}</span><span data-step-name> · {{ __('wizard.steps.business') }}</span></div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="cf-wiz-saved" data-saved-indicator hidden><i class="bi bi-cloud-check"></i> {{ __('wizard.nav.saved') }}</span>
            <button type="button" class="btn btn-ghost btn-sm" data-action="start-over"><i class="bi bi-arrow-counterclockwise"></i> {{ __('wizard.nav.start_over') }}</button>
        </div>
    </div>
    <div class="cf-tip tip-warning mb-3" role="alert" data-product-notice hidden>
        <i class="bi bi-exclamation-triangle"></i>
        <div class="flex-grow-1"><span data-product-notice-text></span> <a href="{{ route('app.products') }}" class="fw-semibold">{{ __('wizard.saved.go_products') }}</a></div>
    </div>
    <div class="cf-tip mb-3" data-editing-note hidden><i class="bi bi-pencil-square"></i><span></span></div>
    <nav class="cf-wiz-progress" aria-label="{{ __('wizard.title') }}">
        <ol class="cf-stepper" data-stepper>
            @foreach($stepKeys as $i => $key)
                <li class="{{ $i === 0 ? 'is-current' : '' }}" data-stepper-item="{{ $i + 1 }}">
                    <button type="button" class="cf-step-btn" data-goto="{{ $i + 1 }}" {{ $i > 0 ? 'disabled' : '' }} @if($i === 0) aria-current="step" @endif>
                        <span class="cf-step-bar"></span>
                        <span class="cf-step-label"><span class="cf-step-num">{{ $i + 1 }}</span>{{ __('wizard.steps.'.$key) }}</span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <form class="cf-wizard-card" id="cf-wizard-form" novalidate autocomplete="off">
                <div class="cf-wizard-body">
                    <div class="cf-wiz-alert" role="alert" data-error-summary hidden><i class="bi bi-exclamation-circle-fill"></i><span></span></div>

                    {{-- STEP 1 — BUSINESS --}}
                    <section class="cf-wiz-step" data-step="1" tabindex="-1" aria-labelledby="wiz-q1">
                        <h2 class="cf-wizard-q" id="wiz-q1">{{ __('wizard.step1.q') }}</h2>
                        <p class="text-secondary mb-3">{{ __('wizard.step1.lead') }}</p>
                        <p class="small mb-3" data-preselected-note hidden><span class="cf-chip chip-blue"><i class="bi bi-person-check"></i> {{ __('wizard.step1.preselected', ['name' => $accountBiz]) }}</span></p>
                        <fieldset>
                            <legend class="visually-hidden">{{ __('wizard.step1.q') }}</legend>
                            <div class="cf-cat-grid" data-field="category">
                                @foreach($categories as $key => $cat)
                                    <label class="cf-cat-card">
                                        <input type="radio" name="category" value="{{ $key }}" {{ $key === $accountCategory ? 'checked' : '' }}>
                                        <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                        <span class="cf-cat-body">
                                            <span class="cf-cat-img"><img src="{{ $cat['image'] }}" alt="" loading="lazy"><span class="cf-cat-ico"><i class="bi {{ $cat['icon'] }}"></i></span></span>
                                            <span class="cf-cat-text">
                                                <span class="cf-cat-title">{{ __('options.categories.'.$key) }}</span>
                                                <span class="cf-cat-desc">{{ __('wizard.step1.cat_desc.'.$key) }}</span>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="invalid-feedback d-block" data-error-for="category"></div>
                        </fieldset>

                        <div class="cf-adapt mt-4">
                            <div>
                                <div class="fw-bold text-navy"><i class="bi bi-magic text-blue"></i> {{ __('wizard.step1.adapt_title') }}</div>
                                <ul>@foreach(__('wizard.step1.adapt_points') as $pt)<li><i class="bi bi-check2-circle"></i> {{ $pt }}</li>@endforeach</ul>
                                <p class="small text-muted mt-2 mb-0" data-example-business></p>
                            </div>
                            <div class="cf-adapt-fan" aria-hidden="true">
                                @foreach(\App\Support\Demo\WizardConfig::CATEGORY_SETS as $catKey => $setKey)
                                    <div data-cat-fan="{{ $catKey }}" {{ $catKey === $accountCategory ? '' : 'hidden' }}>
                                        @foreach($previews[$catKey] as $post)
                                            <div class="cf-post-frame"><x-design :post="$post" /></div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    {{-- STEP 2 — PRODUCT --}}
                    <section class="cf-wiz-step" data-step="2" tabindex="-1" aria-labelledby="wiz-q2" hidden>
                        <h2 class="cf-wizard-q" id="wiz-q2">{{ __('wizard.step2.q') }}</h2>
                        <p class="text-secondary mb-3">{{ __('wizard.step2.lead') }}</p>

                        <div class="cf-tip mb-3" data-prefilled-note hidden><i class="bi bi-link-45deg"></i><span></span></div>
                        <div data-saved-block hidden>
                            <div class="cf-wiz-label">{{ __('wizard.step2.saved_title') }}</div>
                            {{-- Rendered from the demo product store (same source as My Products) --}}
                            <div class="cf-saved-strip" role="list" data-saved-strip></div>
                            <div class="cf-or">{{ __('wizard.step2.saved_or') }}</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label d-flex align-items-center gap-2" for="wiz-name">{{ __('wizard.step2.name') }} <span class="cf-req">{{ __('wizard.step2.required') }}</span><span class="cf-counter" data-counter-for="wiz-name" aria-hidden="true"></span></label>
                                <input type="text" class="form-control form-control-lg" id="wiz-name" name="product.name" maxlength="60" required aria-required="true" aria-describedby="err-product-name" placeholder="{{ __('wizard.step2.name_ph') }}" dir="auto">
                                <div class="invalid-feedback" id="err-product-name" data-error-for="product.name"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label d-flex align-items-center gap-2" for="wiz-desc">{{ __('wizard.step2.description') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="wiz-desc" aria-hidden="true"></span></label>
                                <textarea class="form-control" id="wiz-desc" name="product.description" rows="2" maxlength="160" aria-describedby="hint-desc err-product-description" placeholder="{{ __('wizard.step2.description_ph') }}" dir="auto"></textarea>
                                <div class="form-text" id="hint-desc">{{ __('wizard.step2.description_hint') }}</div>
                                <div class="invalid-feedback" id="err-product-description" data-error-for="product.description"></div>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="wiz-price">{{ __('wizard.step2.price') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                                <input type="text" inputmode="decimal" class="form-control" id="wiz-price" name="product.price" aria-describedby="err-product-price" placeholder="0" dir="ltr">
                                <div class="invalid-feedback" id="err-product-price" data-error-for="product.price"></div>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="wiz-promo">{{ __('wizard.step2.promo_price') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                                <input type="text" inputmode="decimal" class="form-control" id="wiz-promo" name="product.promo_price" aria-describedby="hint-promo err-product-promo_price" placeholder="—" dir="ltr">
                                <div class="form-text" id="hint-promo">{{ __('wizard.step2.promo_hint') }}</div>
                                <div class="invalid-feedback" id="err-product-promo_price" data-error-for="product.promo_price"></div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="wiz-currency">{{ __('wizard.step2.currency') }}</label>
                                <select class="form-select" id="wiz-currency" name="product.currency">
                                    <option value="MAD">MAD — {{ __('common.mad') }}</option>
                                    <option value="EUR">EUR — €</option>
                                    <option value="USD">USD — $</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-flex align-items-center gap-2" for="wiz-offer">{{ __('wizard.step2.offer') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="wiz-offer" aria-hidden="true"></span></label>
                                <input type="text" class="form-control" id="wiz-offer" name="product.offer" maxlength="40" aria-describedby="err-product-offer" placeholder="{{ __('wizard.step2.offer_ph') }}" dir="auto">
                                <div class="invalid-feedback" id="err-product-offer" data-error-for="product.offer"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-flex align-items-center gap-2" for="wiz-cta">{{ __('wizard.step2.cta') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="wiz-cta" aria-hidden="true"></span></label>
                                <input type="text" class="form-control" id="wiz-cta" name="product.cta" maxlength="30" aria-describedby="hint-cta err-product-cta" placeholder="{{ __('wizard.step2.cta_ph') }}" dir="auto">
                                <div class="form-text" id="hint-cta">{{ __('wizard.step2.cta_hint') }}</div>
                                <div class="invalid-feedback" id="err-product-cta" data-error-for="product.cta"></div>
                            </div>
                            <div class="col-12">
                                <div class="cf-wiz-label mb-2" id="lbl-photos">{{ __('wizard.step2.photos') }} <span class="cf-optional fw-normal small text-muted">{{ __('common.optional') }}</span></div>
                                <label class="cf-wiz-drop" data-dropzone>
                                    <input type="file" class="visually-hidden" id="wiz-photos" accept="image/jpeg,image/png,image/webp" multiple aria-labelledby="lbl-photos" aria-describedby="hint-photos">
                                    <span class="cf-dropzone-ico"><i class="bi bi-images"></i></span>
                                    <span><strong>{{ __('wizard.step2.add_photo') }}</strong><small id="hint-photos">{{ __('wizard.step2.photos_hint') }}</small></span>
                                </label>
                                <div class="cf-photo-grid" data-photo-grid aria-live="polite"></div>
                                <div class="invalid-feedback d-block cf-photo-errors" data-photo-errors role="alert"></div>
                                <p class="small text-muted mt-2 mb-0" data-no-photo><i class="bi bi-image"></i> {{ __('wizard.step2.no_photo') }}</p>
                            </div>
                        </div>
                    </section>

                    {{-- STEP 3 — PREFERENCES --}}
                    <section class="cf-wiz-step" data-step="3" tabindex="-1" aria-labelledby="wiz-q3" hidden>
                        <h2 class="cf-wizard-q" id="wiz-q3">{{ __('wizard.step3.q') }}</h2>
                        <p class="text-secondary mb-3">{{ __('wizard.step3.lead') }}</p>

                        <fieldset class="cf-wiz-section">
                            <legend class="cf-wiz-label fs-6">{{ __('wizard.step3.language') }} <span class="small text-muted fw-normal">· {{ __('wizard.step3.language_hint') }}</span></legend>
                            <div class="cf-opt-grid cols-4">
                                @foreach(['ar', 'ary', 'fr', 'en'] as $lng)
                                    <label class="cf-choice">
                                        <input type="radio" name="prefs.language" value="{{ $lng }}">
                                        <span class="cf-choice-body cf-compact">
                                            <span class="cf-lang-native" lang="{{ $lng === 'ary' ? 'ar-MA' : $lng }}" dir="{{ in_array($lng, ['ar', 'ary']) ? 'rtl' : 'ltr' }}">{{ $nativeLang[$lng] }}</span>
                                            <span class="cf-choice-desc">{{ __('options.languages.'.$lng) }}</span>
                                        </span>
                                        <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="cf-wiz-section">
                            <legend class="cf-wiz-label fs-6">{{ __('wizard.step3.objective') }}</legend>
                            <div class="cf-opt-grid cols-5">
                                @foreach(__('wizard.step3.objectives') as $key => $obj)
                                    <label class="cf-choice">
                                        <input type="radio" name="prefs.objective" value="{{ $key }}">
                                        <span class="cf-choice-body cf-compact">
                                            <i class="bi {{ $objectiveIcons[$key] }} text-blue fs-5"></i>
                                            <span class="cf-choice-title">{{ $obj['t'] }}</span>
                                            <span class="cf-choice-desc">{{ $obj['d'] }}</span>
                                            <span class="cf-badge-suggest" data-suggest="{{ $key }}" hidden>{{ __('wizard.step3.objective_suggested') }}</span>
                                        </span>
                                        <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="cf-wiz-section">
                            <legend class="cf-wiz-label fs-6">{{ __('wizard.step3.format') }}</legend>
                            <div class="cf-opt-grid cols-3">
                                @foreach(['portrait', 'square', 'story'] as $fmt)
                                    <label class="cf-choice">
                                        <input type="radio" name="prefs.format" value="{{ $fmt }}">
                                        <span class="cf-choice-body cf-compact">
                                            <span class="cf-format-shape f-{{ $fmt }}" aria-hidden="true"></span>
                                            <span class="cf-choice-title">{{ __('options.formats.'.$fmt) }}</span>
                                            <span class="cf-choice-desc">{{ __('wizard.step3.formats.'.$fmt) }}</span>
                                        </span>
                                        <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="cf-wiz-section">
                            <legend class="cf-wiz-label fs-6 mb-1">{{ __('wizard.step3.style') }} <span class="cf-optional small text-muted fw-normal">{{ __('common.optional') }}</span></legend>
                            <p class="small text-muted mb-2">{{ __('wizard.step3.style_hint') }}</p>
                            <div class="cf-pills cf-style-pills">
                                <label class="cf-pill"><input type="radio" name="prefs.style" value="auto"><span><i class="bi bi-magic"></i> {{ __('wizard.step3.styles.auto') }} <small class="opacity-75">· {{ __('wizard.step3.styles.auto_d') }}</small></span></label>
                                @foreach($styleKeys as $st)
                                    <label class="cf-pill"><input type="radio" name="prefs.style" value="{{ $st }}"><span><span class="cf-style-sample s-{{ $st }}" aria-hidden="true">{{ $sample }}</span> {{ __('designs.directions.'.$st) }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="cf-wiz-section">
                            <legend class="cf-wiz-label fs-6">{{ __('business.shared.tone_label') }}</legend>
                            <div class="cf-pills">
                                @foreach(__('business.tones') as $tk => $tl)
                                    <label class="cf-pill"><input type="radio" name="prefs.tone" value="{{ $tk }}"><span>{{ $tl }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>

                        {{-- Branding used for this post (business profile, with per-post overrides) --}}
                        <section class="cf-wiz-section cf-wiz-brand" aria-labelledby="wiz-brand-title" data-brand-panel>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h3 class="cf-wiz-label fs-6 m-0" id="wiz-brand-title">{{ __('business.shared.branding_title') }}</h3>
                                <a href="{{ route('app.business') }}" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none" data-brand-edit>{{ __('business.shared.edit') }}</a>
                            </div>
                            <div class="cf-wiz-brand-card">
                                <span class="cf-wiz-brand-mark" data-brand-mark aria-hidden="true"></span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-bold text-navy text-truncate" data-brand-name dir="auto"></div>
                                    <div class="small text-muted" data-brand-source></div>
                                    <div class="small text-muted" data-brand-logo-note hidden>{{ __('business.shared.logo_none') }}</div>
                                </div>
                                <span class="cf-wiz-brand-swatches" data-brand-swatches aria-hidden="true"></span>
                            </div>
                            <div class="row g-2 mt-1" data-brand-overrides>
                                <div class="col-sm-6" data-brand-colors-field>
                                    <label class="form-label small mb-1" for="wiz-brand-colors">{{ __('business.shared.colors_label') }}</label>
                                    <select class="form-select form-select-sm" id="wiz-brand-colors" name="prefs.brand_colors">
                                        <option value="profile">{{ __('business.shared.colors_profile') }}</option>
                                        <option value="category">{{ __('business.shared.colors_category') }}</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small mb-1" for="wiz-brand-contact">{{ __('business.shared.contact_label') }}</label>
                                    <select class="form-select form-select-sm" id="wiz-brand-contact" name="prefs.contact">
                                        @foreach(__('business.ad_contacts') as $ck => $cl)<option value="{{ $ck }}">{{ $cl }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-12"><p class="small text-muted m-0"><i class="bi bi-info-circle"></i> {{ __('business.shared.override_note') }}</p></div>
                            </div>
                            <div class="cf-tip mt-2" data-brand-empty hidden>
                                <i class="bi bi-shop"></i>
                                <div><span>{{ __('business.shared.no_profile') }}</span> <a href="{{ route('app.business') }}" class="fw-semibold">{{ __('business.shared.setup') }}</a></div>
                            </div>
                        </section>

                        <div class="cf-wiz-section">
                            <label class="form-label d-flex align-items-center gap-2" for="wiz-instr">{{ __('wizard.step3.instructions') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="wiz-instr" aria-hidden="true"></span></label>
                            <textarea class="form-control" id="wiz-instr" name="prefs.instructions" rows="2" maxlength="300" aria-describedby="err-prefs-instructions" placeholder="{{ __('wizard.step3.instructions_ph') }}" dir="auto"></textarea>
                            <div class="invalid-feedback" id="err-prefs-instructions" data-error-for="prefs.instructions"></div>
                        </div>
                    </section>

                    {{-- STEP 4 — REVIEW --}}
                    <section class="cf-wiz-step" data-step="4" tabindex="-1" aria-labelledby="wiz-q4" hidden>
                        <h2 class="cf-wizard-q" id="wiz-q4">{{ __('wizard.step4.q') }}</h2>
                        <p class="text-secondary mb-3">{{ __('wizard.step4.lead') }}</p>

                        <div class="d-lg-none mb-3"><div class="cf-live-inline" data-live-inline></div></div>

                        @foreach([[1, 'business', 'bi-shop'], [2, 'product', 'bi-box-seam'], [3, 'prefs', 'bi-sliders']] as [$n, $sec, $ico])
                            <section class="cf-review" aria-labelledby="rev-{{ $sec }}">
                                <header class="cf-review-head">
                                    <h3 id="rev-{{ $sec }}"><i class="bi {{ $ico }}"></i> {{ __('wizard.step4.section_'.$sec) }}</h3>
                                    <button type="button" class="btn btn-link btn-sm fw-semibold text-decoration-none" data-goto="{{ $n }}"><i class="bi bi-pencil"></i> {{ __('wizard.step4.edit') }}<span class="visually-hidden"> — {{ __('wizard.step4.section_'.$sec) }}</span></button>
                                </header>
                                <dl class="cf-review-body m-0" data-review="{{ $sec }}"></dl>
                            </section>
                        @endforeach

                        <div class="cf-adapt d-block mt-4">
                            <div class="fw-bold text-navy"><i class="bi bi-grid-1x2 text-blue"></i> {{ __('wizard.step4.three_title') }}</div>
                            <div class="cf-three">
                                @foreach(__('wizard.step4.three_points') as $k => $pt)
                                    <div class="cf-three-item">
                                        <span class="cf-three-ico" aria-hidden="true">
                                            @if($k === 0)<i style="inset:0 50% 0 0"></i>@elseif($k === 1)<i style="left:25%;right:25%;top:22%;bottom:30%;border-radius:50%"></i>@else<i style="left:12%;right:12%;top:12%;height:22%"></i><i style="left:12%;right:40%;top:42%;height:10%"></i>@endif
                                        </span>{{ $pt }}
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="cf-demo-note mt-3"><i class="bi bi-info-circle-fill"></i><span>{{ __('wizard.step4.demo_note') }}</span></div>
                    </section>
                </div>

                <div class="cf-wizard-foot">
                    <button type="button" class="btn btn-ghost" data-action="back" aria-label="{{ __('wizard.nav.back') }}"><i class="bi bi-arrow-left bi-flip"></i> <span class="cf-back-label">{{ __('wizard.nav.back') }}</span></button>
                    <button type="button" class="btn btn-primary" data-action="next">{{ __('wizard.nav.continue') }} <i class="bi bi-arrow-right bi-flip"></i></button>
                    <button type="button" class="btn btn-primary btn-lg" data-action="generate" hidden><i class="bi bi-magic"></i> {{ __('wizard.step4.generate') }} <span class="cf-demo-badge">{{ __('wizard.step4.demo_badge') }}</span></button>
                </div>
            </form>
        </div>

        {{-- Live preview --}}
        <aside class="col-lg-4 d-none d-lg-block" aria-label="{{ __('wizard.preview.title') }}">
            <div class="cf-live">
                <div class="cf-live-card" data-live-card>
                    <div class="cf-live-head">
                        <h2><span class="cf-live-dot" aria-hidden="true"></span> {{ __('wizard.preview.title') }}</h2>
                        <span class="cf-chip chip-outline" data-live-style></span>
                    </div>
                    <div data-live-slot>
                        @foreach(\App\Support\Demo\WizardConfig::CATEGORY_SETS as $catKey => $setKey)
                            <div data-live-cat="{{ $catKey }}" {{ $catKey === $accountCategory ? '' : 'hidden' }}>
                                <div class="cf-post-frame"><x-design :post="$previews[$catKey][0]" /></div>
                            </div>
                        @endforeach
                    </div>
                    <p class="cf-live-note"><i class="bi bi-info-circle"></i> {{ __('wizard.preview.note') }}</p>
                </div>
            </div>
        </aside>
    </div>
</div>

{{-- Discard draft confirmation --}}
<div class="modal fade" id="cf-discard-modal" tabindex="-1" aria-hidden="true" aria-labelledby="cf-discard-title">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body text-center">
                <div class="mx-auto mb-3 d-grid" style="width:60px;height:60px;border-radius:18px;background:var(--cf-danger-soft);color:var(--cf-danger);place-items:center;font-size:1.6rem"><i class="bi bi-trash3"></i></div>
                <h2 class="h5" id="cf-discard-title">{{ __('wizard.draft.discard_title') }}</h2>
                <p class="text-secondary">{{ __('wizard.draft.discard_text') }}</p>
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('wizard.draft.keep') }}</button>
                    <button type="button" class="btn btn-danger" data-action="confirm-discard">{{ __('wizard.draft.discard_confirm') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Demo "generating" overlay (no AI call happens in Phase 2) --}}
<div class="cf-generating" data-generating hidden role="status" aria-live="polite">
    <div class="cf-generating-card">
        <div class="cf-generating-skel" aria-hidden="true"><span></span><span></span><span></span></div>
        <div class="fw-bold text-navy mb-1">{{ __('wizard.generating.title') }} <span class="cf-demo-badge">{{ __('wizard.step4.demo_badge') }}</span></div>
        <div class="small text-muted">{{ __('wizard.generating.text') }}</div>
    </div>
</div>

<script type="application/json" id="cf-wizard-config">@json($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)</script>
@endsection
