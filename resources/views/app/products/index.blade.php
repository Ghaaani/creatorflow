@extends('layouts.app')
@section('title', __('products.title'))
@section('page_title', __('products.title'))
@section('content_class', 'cf-content-wide')

@section('content')
<div data-products-index>
    <div class="cf-page-head">
        <div>
            <h1>{{ __('products.title') }}</h1>
            <p>{{ __('products.lead') }}</p>
        </div>
        <a href="{{ route('app.products.create') }}" class="btn btn-primary btn-lg" data-testid="add-product"><i class="bi bi-plus-lg"></i> {{ __('products.add') }}</a>
    </div>

    @include('app.products._demo-note', ['withRestore' => true])

    <div class="cf-prod-toolbar" role="search">
        <div class="cf-input-icon cf-prod-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <label class="visually-hidden" for="prod-q">{{ __('products.search_label') }}</label>
            <input type="search" class="form-control" id="prod-q" data-filter="q" placeholder="{{ __('products.search_ph') }}" autocomplete="off" dir="auto">
        </div>
        <div>
            <label class="visually-hidden" for="prod-cat">{{ __('products.category_label') }}</label>
            <select class="form-select" id="prod-cat" data-filter="category">
                <option value="">{{ __('products.category_all') }}</option>
                @foreach($config['categories'] as $key => $cat)<option value="{{ $key }}">{{ $cat['label'] }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="prod-status">{{ __('products.status_label') }}</label>
            <select class="form-select" id="prod-status" data-filter="status">
                <option value="">{{ __('products.status_all') }}</option>
                @foreach(__('products.statuses') as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="prod-sort">{{ __('products.sort_label') }}</label>
            <select class="form-select" id="prod-sort" data-filter="sort">
                @foreach(__('products.sort') as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="btn-group cf-view-toggle" role="group" aria-label="{{ __('products.view_grid') }} / {{ __('products.view_list') }}">
            <button type="button" class="btn btn-ghost" data-view="grid" aria-pressed="true" title="{{ __('products.view_grid') }}"><i class="bi bi-grid-3x2-gap"></i><span class="visually-hidden">{{ __('products.view_grid') }}</span></button>
            <button type="button" class="btn btn-ghost" data-view="list" aria-pressed="false" title="{{ __('products.view_list') }}"><i class="bi bi-list-ul"></i><span class="visually-hidden">{{ __('products.view_list') }}</span></button>
        </div>
    </div>

    <p class="cf-prod-count" data-count aria-live="polite"></p>

    <div class="cf-prod-grid" data-products role="list"></div>

    <div class="text-center mt-4"><button type="button" class="btn btn-ghost" data-action="show-more" hidden>{{ __('products.show_more') }}</button></div>

    <div class="cf-card cf-empty" data-empty="none" hidden>
        <div class="cf-empty-ico"><i class="bi bi-box-seam"></i></div>
        <h2 class="h5">{{ __('products.empty_title') }}</h2>
        <p class="text-secondary mx-auto" style="max-width:420px">{{ __('products.empty_text') }}</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('app.products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('products.add') }}</a>
            <button type="button" class="btn btn-ghost" data-action="restore-demo">{{ __('products.restore_demo') }}</button>
        </div>
    </div>
    <div class="cf-card cf-empty" data-empty="results" hidden>
        <div class="cf-empty-ico"><i class="bi bi-search"></i></div>
        <h2 class="h5">{{ __('products.noresults_title') }}</h2>
        <p class="text-secondary">{{ __('products.noresults_text') }}</p>
        <button type="button" class="btn btn-soft" data-action="clear-filters"><i class="bi bi-x-circle"></i> {{ __('products.clear_filters') }}</button>
    </div>
</div>

@include('app.products._delete-modal')
@include('app.products._config')
@endsection
