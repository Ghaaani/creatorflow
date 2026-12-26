@extends('layouts.app')
@section('title', __('creations.show.details'))
@section('page_title', __('creations.show.details'))
@section('back', route('app.creations'))

@section('content')
<div class="cf-crea-show mx-auto" data-creation-show data-creation-id="{{ $creationId }}" data-damaged-template="{{ __('creations.errors.damaged') }}"
     data-example-label="{{ __('creations.example') }}" data-created-label="{{ __('creations.show.created') }}" data-updated-label="{{ __('creations.show.updated') }}"
     data-category-label="{{ __('creations.show.category') }}" data-name-label="{{ __('wizard.step2.name') }}" data-description-label="{{ __('wizard.step2.description') }}"
     data-price-label="{{ __('creations.show.price') }}" data-offer-label="{{ __('wizard.step2.offer') }}" data-objective-label="{{ __('creations.show.objective') }}"
     data-language-label="{{ __('creations.show.language') }}" data-format-label="{{ __('creations.show.format') }}" data-style-label="{{ __('creations.show.style') }}"
     data-instructions-label="{{ __('wizard.step3.instructions') }}" data-proposal-label="{{ __('creations.show.design') }}" data-proposal-template="{{ __('creations.show.proposal', ['letter' => ':letter']) }}"
     data-layout-label="{{ __('creations.show.layout') }}" data-product-open-label="{{ __('creations.show.product_open') }}" data-product-removed-label="{{ __('creations.show.product_removed') }}">
    <div class="cf-card cf-empty" data-not-found hidden>
        <div class="cf-empty-ico" style="background:var(--cf-warning-soft);color:var(--cf-warning)"><i class="bi bi-question-diamond"></i></div>
        <h2 class="h5">{{ __('creations.errors.not_found_title') }}</h2>
        <p class="text-secondary mx-auto" style="max-width:420px">{{ __('creations.errors.not_found_text') }}</p>
        <a href="{{ route('app.creations') }}" class="btn btn-primary"><i class="bi bi-arrow-left bi-flip"></i> {{ __('creations.errors.back') }}</a>
    </div>

    <div class="row g-4" data-show-body hidden>
        <div class="col-lg-5">
            <div class="cf-crea-show-preview">
                <div data-design-slot></div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="button" class="btn btn-ghost flex-grow-1" data-action="preview"><i class="bi bi-arrows-angle-expand"></i> {{ __('creations.actions.preview') }}</button>
                    <button type="button" class="btn btn-ghost flex-grow-1" data-proto-toast="{{ __('creations.show.download_demo') }}" title="{{ __('creations.show.download_demo') }}"><i class="bi bi-download"></i> {{ __('creations.actions.download') }} <span class="cf-demo-badge">{{ __('wizard.step4.demo_badge') }}</span></button>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="d-flex flex-wrap gap-2 mb-2" data-chips></div>
            <h1 class="cf-prod-title" data-title dir="auto"></h1>
            <p class="text-muted small mb-3" data-dates></p>

            <div class="cf-crea-status mb-3">
                <label class="form-label mb-1" for="crea-status-select">{{ __('creations.show.status') }}</label>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select class="form-select w-auto" id="crea-status-select" data-status-select aria-describedby="crea-status-help">
                        @foreach(__('creations.statuses') as $k => $label)<option value="{{ $k }}">{{ $label }} — {{ __('creations.status_help.'.$k) }}</option>@endforeach
                    </select>
                    <span class="small text-muted" id="crea-status-help">{{ __('creations.status_note') }}</span>
                </div>
            </div>

            <div class="cf-crea-actions mb-4">
                <button type="button" class="btn btn-primary" data-action="edit"><i class="bi bi-pencil-square"></i> {{ __('creations.actions.edit') }}</button>
                <button type="button" class="btn btn-ghost" data-action="reuse"><i class="bi bi-arrow-repeat"></i> {{ __('creations.actions.reuse') }}</button>
                <button type="button" class="btn btn-ghost" data-action="duplicate"><i class="bi bi-copy"></i> {{ __('creations.actions.duplicate') }}</button>
                <button type="button" class="btn btn-ghost text-danger" data-action="delete"><i class="bi bi-trash3"></i> {{ __('creations.actions.delete') }}</button>
            </div>
            <p class="small text-muted mb-4"><i class="bi bi-info-circle"></i> {{ __('creations.edit_hint') }} {{ __('creations.reuse_hint') }}</p>

            <section class="cf-review mb-3" aria-labelledby="crea-brief">
                <header class="cf-review-head"><h3 id="crea-brief"><i class="bi bi-card-text"></i> {{ __('creations.show.brief') }}</h3></header>
                <dl class="cf-review-body m-0" data-brief></dl>
            </section>
            <section class="cf-review mb-3" aria-labelledby="crea-design">
                <header class="cf-review-head"><h3 id="crea-design"><i class="bi bi-palette"></i> {{ __('creations.show.design') }}</h3></header>
                <dl class="cf-review-body m-0" data-design-meta></dl>
            </section>
            <section class="cf-review mb-3" aria-labelledby="crea-product">
                <header class="cf-review-head"><h3 id="crea-product"><i class="bi bi-box-seam"></i> {{ __('creations.show.product') }}</h3></header>
                <div class="cf-review-body" data-product-link></div>
            </section>
            <section class="cf-caption-box mb-3" aria-labelledby="crea-caption">
                <div class="d-flex justify-content-between align-items-center px-3 pt-3 gap-2">
                    <h3 class="h6 m-0" id="crea-caption"><i class="bi bi-chat-square-text text-blue"></i> {{ __('creations.show.caption') }}</h3>
                    <button type="button" class="btn btn-ghost btn-sm" data-copy-target="#crea-caption-text" data-copied-label="{{ __('creations.toasts.copied') }}"><i class="bi bi-copy"></i> {{ __('creations.show.copy_caption') }}</button>
                </div>
                <div class="cf-caption-body pt-2" id="crea-caption-text" data-caption></div>
            </section>
            <div class="cf-tip"><i class="bi bi-camera"></i><span>{{ __('creations.show.snapshot_note') }}</span></div>
            <div class="mt-3">@include('app.creations._demo-note')</div>
        </div>
    </div>
</div>
@include('app.creations._modals')
@endsection
