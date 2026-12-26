@extends('layouts.app')
@section('title', __('products.show.details'))
@section('page_title', __('products.show.details'))
@section('back', route('app.products'))

@section('content')
<div class="cf-prod-show mx-auto" data-product-show data-product-id="{{ $productId }}">
    @include('app.products._not-found')

    <div class="row g-4" data-show-body hidden>
        <div class="col-lg-6">
            <div class="cf-prod-gallery">
                <div class="cf-prod-gallery-main"><img src="" alt="" data-main-photo></div>
                <div class="cf-prod-thumbs" data-thumbs role="list"></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="d-flex flex-wrap gap-2 mb-2" data-chips></div>
            <h1 class="cf-prod-title" data-name dir="auto"></h1>
            <div class="cf-prod-show-price" data-price></div>
            <p class="cf-prod-desc" data-description dir="auto"></p>

            <div class="cf-review mb-3">
                <header class="cf-review-head"><h3><i class="bi bi-megaphone"></i> {{ __('products.show.marketing') }}</h3></header>
                <dl class="cf-review-body m-0">
                    <div class="cf-review-row"><dt>{{ __('products.form.offer') }}</dt><dd data-offer dir="auto"></dd></div>
                    <div class="cf-review-row"><dt>{{ __('wizard.step2.cta') }}</dt><dd data-cta dir="auto"></dd></div>
                    <div class="cf-review-row"><dt>{{ __('products.show.created') }}</dt><dd data-created></dd></div>
                    <div class="cf-review-row"><dt>{{ __('products.show.updated') }}</dt><dd data-updated></dd></div>
                </dl>
            </div>

            <div class="cf-prod-show-cta">
                <a href="#" class="btn btn-primary btn-lg w-100" data-action="create-post"><i class="bi bi-magic"></i> {{ __('products.actions.create_post') }}</a>
                <p class="small text-muted mt-2 mb-0" data-create-hint><i class="bi bi-info-circle"></i> {{ __('products.show.create_post_hint') }}</p>
                <div class="cf-tip tip-warning mt-2" data-archived-note hidden><i class="bi bi-archive"></i><span>{{ __('products.show.archived_note') }}</span></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="#" class="btn btn-ghost" data-action="edit"><i class="bi bi-pencil"></i> {{ __('products.actions.edit') }}</a>
                <button type="button" class="btn btn-ghost" data-action="duplicate"><i class="bi bi-copy"></i> {{ __('products.actions.duplicate') }}</button>
                <button type="button" class="btn btn-ghost text-danger" data-action="delete"><i class="bi bi-trash3"></i> {{ __('products.actions.delete') }}</button>
            </div>
            <div class="mt-4">@include('app.products._demo-note')</div>
        </div>
    </div>
</div>
@include('app.products._delete-modal')
@include('app.products._config')
@endsection
