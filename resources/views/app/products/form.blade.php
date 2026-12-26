@extends('layouts.app')
@php $isEdit = $productId !== null; @endphp
@section('title', $isEdit ? __('products.form.edit_title') : __('products.form.create_title'))
@section('page_title', $isEdit ? __('products.form.edit_title') : __('products.form.create_title'))
@section('back', $isEdit ? route('app.products.show', ['product' => $productId]) : route('app.products'))
@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="cf-prod-form-wrap mx-auto" data-product-form data-product-id="{{ $productId }}">
    @include('app.products._not-found')

    <form id="cf-product-form" novalidate autocomplete="off" data-form-body @if($isEdit) hidden @endif>
        <div class="cf-page-head">
            <div>
                <h1>{{ $isEdit ? __('products.form.edit_title') : __('products.form.create_title') }}</h1>
                <p>{{ $isEdit ? __('products.form.edit_lead') : __('products.form.create_lead') }}</p>
            </div>
        </div>

        @include('app.products._demo-note')

        <div class="cf-wiz-alert" role="alert" data-error-summary hidden><i class="bi bi-exclamation-circle-fill"></i><span></span></div>

        <div class="row g-4">
            <div class="col-lg-7">
                {{-- Details --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-info">
                    <h2 class="cf-card-title mb-3" id="sec-info">{{ __('products.form.section_info') }}</h2>
                    <div class="mb-3">
                        <label class="form-label d-flex align-items-center gap-2" for="pf-name">{{ __('wizard.step2.name') }} <span class="cf-req">{{ __('wizard.step2.required') }}</span><span class="cf-counter" data-counter-for="pf-name" aria-hidden="true" hidden></span></label>
                        <input type="text" class="form-control form-control-lg" id="pf-name" name="name" maxlength="60" required aria-required="true" aria-describedby="err-name" placeholder="{{ __('wizard.step2.name_ph') }}" dir="auto">
                        <div class="invalid-feedback" id="err-name" data-error-for="name"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-flex align-items-center gap-2" for="pf-desc">{{ __('wizard.step2.description') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="pf-desc" aria-hidden="true" hidden></span></label>
                        <textarea class="form-control" id="pf-desc" name="description" rows="3" maxlength="160" aria-describedby="hint-pdesc err-description" placeholder="{{ __('wizard.step2.description_ph') }}" dir="auto"></textarea>
                        <div class="form-text" id="hint-pdesc">{{ __('wizard.step2.description_hint') }}</div>
                        <div class="invalid-feedback" id="err-description" data-error-for="description"></div>
                    </div>
                    <div>
                        <label class="form-label" for="pf-category">{{ __('products.form.category') }}</label>
                        <select class="form-select" id="pf-category" name="category" aria-describedby="err-category">
                            @foreach($config['categories'] as $key => $cat)<option value="{{ $key }}">{{ $cat['label'] }}</option>@endforeach
                        </select>
                        <div class="invalid-feedback" id="err-category" data-error-for="category"></div>
                    </div>
                </section>

                {{-- Price --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-price">
                    <h2 class="cf-card-title mb-3" id="sec-price">{{ __('products.form.section_pricing') }}</h2>
                    <div class="row g-3">
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="pf-price">{{ __('wizard.step2.price') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" inputmode="decimal" class="form-control" id="pf-price" name="price" aria-describedby="err-price" placeholder="0" dir="ltr">
                            <div class="invalid-feedback" id="err-price" data-error-for="price"></div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="pf-promo">{{ __('wizard.step2.promo_price') }} <span class="cf-optional">{{ __('common.optional') }}</span></label>
                            <input type="text" inputmode="decimal" class="form-control" id="pf-promo" name="promo_price" aria-describedby="hint-ppromo err-promo_price" placeholder="—" dir="ltr">
                            <div class="invalid-feedback" id="err-promo_price" data-error-for="promo_price"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="pf-currency">{{ __('wizard.step2.currency') }}</label>
                            <select class="form-select" id="pf-currency" name="currency">
                                <option value="MAD">MAD — {{ __('common.mad') }}</option>
                                <option value="EUR">EUR — €</option>
                                <option value="USD">USD — $</option>
                            </select>
                        </div>
                        <div class="col-12"><div class="form-text mt-0" id="hint-ppromo">{{ __('wizard.step2.promo_hint') }}</div></div>
                    </div>
                </section>

                {{-- Marketing --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-mkt">
                    <h2 class="cf-card-title mb-3" id="sec-mkt">{{ __('products.form.section_marketing') }}</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label d-flex align-items-center gap-2" for="pf-offer">{{ __('products.form.offer') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="pf-offer" aria-hidden="true" hidden></span></label>
                            <input type="text" class="form-control" id="pf-offer" name="offer" maxlength="40" aria-describedby="hint-poffer err-offer" placeholder="{{ __('wizard.step2.offer_ph') }}" dir="auto">
                            <div class="form-text" id="hint-poffer">{{ __('products.form.offer_hint') }}</div>
                            <div class="invalid-feedback" id="err-offer" data-error-for="offer"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-flex align-items-center gap-2" for="pf-cta">{{ __('wizard.step2.cta') }} <span class="cf-optional">{{ __('common.optional') }}</span><span class="cf-counter" data-counter-for="pf-cta" aria-hidden="true" hidden></span></label>
                            <input type="text" class="form-control" id="pf-cta" name="cta" maxlength="30" aria-describedby="err-cta" placeholder="{{ __('wizard.step2.cta_ph') }}" dir="auto">
                            <div class="invalid-feedback" id="err-cta" data-error-for="cta"></div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                {{-- Photos --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-photos">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                        <h2 class="cf-card-title" id="sec-photos">{{ __('products.form.section_photos') }} <span class="cf-optional small fw-normal">{{ __('common.optional') }}</span></h2>
                        <span class="cf-chip" data-photo-count></span>
                    </div>
                    <label class="cf-wiz-drop" data-dropzone>
                        <input type="file" class="visually-hidden" id="pf-photos" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="hint-pphotos">
                        <span class="cf-dropzone-ico"><i class="bi bi-images"></i></span>
                        <span><strong>{{ __('wizard.step2.add_photo') }}</strong><small id="hint-pphotos">{{ __('products.form.photos_hint') }}</small></span>
                    </label>
                    <div class="cf-photo-grid cf-prod-photos" data-photo-grid aria-live="polite"></div>
                    <p class="small text-muted mt-2 mb-0" data-reorder-hint hidden><i class="bi bi-arrow-left-right"></i> {{ __('products.form.reorder_hint') }}</p>
                    <div class="invalid-feedback d-block cf-photo-errors" data-photo-errors role="alert"></div>
                </section>

                {{-- Status --}}
                <section class="cf-card cf-card-body mb-4" aria-labelledby="sec-status">
                    <fieldset>
                        <legend class="cf-card-title mb-3" id="sec-status">{{ __('products.form.section_status') }}</legend>
                        <div class="d-grid gap-2">
                            @foreach(['active' => 'bi-check-circle', 'draft' => 'bi-pencil-square', 'archived' => 'bi-archive'] as $st => $ico)
                                <label class="cf-choice cf-choice-sm">
                                    <input type="radio" name="status" value="{{ $st }}">
                                    <span class="cf-choice-body">
                                        <span class="cf-choice-ico cf-status-ico-{{ $st }}"><i class="bi {{ $ico }}"></i></span>
                                        <span><span class="cf-choice-title d-block">{{ __('products.statuses.'.$st) }}</span><span class="cf-choice-desc">{{ __('products.form.status_hints.'.$st) }}</span></span>
                                    </span>
                                    <span class="cf-choice-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                </label>
                            @endforeach
                        </div>
                        <div class="invalid-feedback d-block" data-error-for="status"></div>
                    </fieldset>
                </section>
            </div>
        </div>

        <div class="cf-prod-savebar">
            <span class="small text-muted d-none d-md-inline"><i class="bi bi-info-circle"></i> {{ __('products.form.demo_save_note') }}</span>
            <div class="d-flex gap-2 ms-auto">
                <a href="{{ $isEdit ? route('app.products.show', ['product' => $productId]) : route('app.products') }}" class="btn btn-ghost" data-action="cancel">{{ __('common.cancel') }}</a>
                <button type="submit" class="btn btn-primary" data-action="save"><i class="bi bi-check2"></i> {{ $isEdit ? __('products.form.save_edit') : __('products.form.save_create') }}</button>
            </div>
        </div>
    </form>
</div>
@include('app.products._config')
@endsection
