@extends('layouts.app')
@section('title', __('creations.title'))
@section('page_title', __('creations.title'))
@section('content_class', 'cf-content-wide')

@section('content')
<div data-creations-index data-damaged-template="{{ __('creations.errors.damaged') }}"
     data-count-label="{{ __('creations.count') }}" data-example-label="{{ __('creations.example') }}"
     data-view-label="{{ __('creations.actions.view') }}" data-more-label="{{ __('creations.actions.more') }}"
     data-preview-label="{{ __('creations.actions.preview') }}" data-edit-label="{{ __('creations.actions.edit') }}"
     data-reuse-label="{{ __('creations.actions.reuse') }}" data-duplicate-label="{{ __('creations.actions.duplicate') }}"
     data-delete-label="{{ __('creations.actions.delete') }}">
    <div class="cf-page-head">
        <div>
            <h1>{{ __('creations.title') }}</h1>
            <p>{{ __('creations.lead') }}</p>
        </div>
        <a href="{{ route('app.create') }}" class="btn btn-primary btn-lg"><i class="bi bi-plus-lg"></i> {{ __('creations.new') }}</a>
    </div>

    @include('app.creations._demo-note', ['withRestore' => true])

    <div class="cf-prod-toolbar cf-crea-toolbar" role="search">
        <div class="cf-input-icon cf-prod-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <label class="visually-hidden" for="crea-q">{{ __('creations.search_label') }}</label>
            <input type="search" class="form-control" id="crea-q" data-filter="q" placeholder="{{ __('creations.search_ph') }}" autocomplete="off" dir="auto">
        </div>
        <div>
            <label class="visually-hidden" for="crea-status">{{ __('creations.show.status') }}</label>
            <select class="form-select" id="crea-status" data-filter="status">
                <option value="">{{ __('creations.status_all') }}</option>
                @foreach(__('creations.statuses') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="crea-cat">{{ __('creations.show.category') }}</label>
            <select class="form-select" id="crea-cat" data-filter="category">
                <option value="">{{ __('creations.category_all') }}</option>
                @foreach(\App\Http\Requests\CreatePostDraftRequest::CATEGORIES as $c)<option value="{{ $c }}">{{ __("options.categories.$c") }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="crea-format">{{ __('creations.show.format') }}</label>
            <select class="form-select" id="crea-format" data-filter="format">
                <option value="">{{ __('creations.format_all') }}</option>
                @foreach(__('options.formats') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="crea-sort">{{ __('products.sort_label') }}</label>
            <select class="form-select" id="crea-sort" data-filter="sort">
                @foreach(__('creations.sort') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <p class="cf-prod-count m-0" data-count aria-live="polite"></p>
        <p class="small text-muted m-0"><i class="bi bi-info-circle"></i> {{ __('creations.status_note') }}</p>
    </div>

    <div class="cf-crea-grid" data-creations role="list"></div>

    <div class="cf-card cf-empty" data-empty="none" hidden>
        <div class="cf-empty-ico"><i class="bi bi-images"></i></div>
        <h2 class="h5">{{ __('creations.empty_title') }}</h2>
        <p class="text-secondary mx-auto" style="max-width:440px">{{ __('creations.empty_text') }}</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('app.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('creations.new') }}</a>
            <button type="button" class="btn btn-ghost" data-action="restore-examples">{{ __('creations.restore_examples') }}</button>
        </div>
    </div>
    <div class="cf-card cf-empty" data-empty="results" hidden>
        <div class="cf-empty-ico"><i class="bi bi-search"></i></div>
        <h2 class="h5">{{ __('creations.noresults_title') }}</h2>
        <p class="text-secondary">{{ __('creations.noresults_text') }}</p>
        <button type="button" class="btn btn-soft" data-action="clear-filters"><i class="bi bi-x-circle"></i> {{ __('creations.clear_filters') }}</button>
    </div>
</div>
@include('app.creations._modals')
@endsection
