@extends('layouts.app')
@section('title', __('history.title'))
@section('page_title', __('history.title'))

@section('content')
@php
    $historyLabels = [
        'today' => __('history.today'), 'yesterday' => __('history.yesterday'), 'open' => __('history.open'),
        'removed' => __('history.removed'), 'count' => __('history.count'), 'cleared' => __('history.cleared'),
        'letters' => ['A', 'B', 'C'],
    ];
@endphp
<div class="cf-history mx-auto" data-history data-labels="{{ json_encode($historyLabels, JSON_UNESCAPED_UNICODE) }}">
    <div class="cf-page-head">
        <div>
            <h1>{{ __('history.title') }}</h1>
            <p>{{ __('history.lead') }}</p>
        </div>
        <button type="button" class="btn btn-ghost" data-action="clear-history"><i class="bi bi-eraser"></i> {{ __('history.clear_history') }}</button>
    </div>

    <div class="cf-prod-demo" role="note"><i class="bi bi-info-circle-fill"></i><span><strong>{{ __('creations.demo_title') }}.</strong> {{ __('history.demo_text') }}</span></div>

    <div class="cf-hist-toolbar" role="search" data-toolbar>
        <div>
            <label class="form-label small mb-1" for="hist-type">{{ __('history.type_label') }}</label>
            <select class="form-select" id="hist-type" data-filter="type">
                <option value="">{{ __('history.type_all') }}</option>
                @foreach(__('history.groups') as $g => $label)<option value="group:{{ $g }}">{{ $label }}</option>@endforeach
                <optgroup label="—">
                    @foreach(__('history.types') as $k => $t)<option value="{{ $k }}">{{ $t['t'] }}</option>@endforeach
                </optgroup>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1" for="hist-date">{{ __('history.date_label') }}</label>
            <select class="form-select" id="hist-date" data-filter="date">
                @foreach(__('history.date') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <p class="cf-prod-count m-0 align-self-end pb-2" data-count aria-live="polite"></p>
    </div>

    <div data-timeline></div>

    <div class="cf-card cf-empty" data-empty="none" hidden>
        <div class="cf-empty-ico"><i class="bi bi-clock-history"></i></div>
        <h2 class="h5">{{ __('history.empty_title') }}</h2>
        <p class="text-secondary mx-auto" style="max-width:420px">{{ __('history.empty_text') }}</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('app.products.create') }}" class="btn btn-ghost"><i class="bi bi-plus-lg"></i> {{ __('products.add') }}</a>
            <a href="{{ route('app.create') }}" class="btn btn-primary"><i class="bi bi-magic"></i> {{ __('creations.new') }}</a>
        </div>
    </div>
    <div class="cf-card cf-empty" data-empty="results" hidden>
        <div class="cf-empty-ico"><i class="bi bi-funnel"></i></div>
        <h2 class="h5">{{ __('history.noresults_title') }}</h2>
        <button type="button" class="btn btn-soft" data-action="clear-filters"><i class="bi bi-x-circle"></i> {{ __('history.clear_filters') }}</button>
    </div>
</div>
@include('app.partials.confirm-modal', ['id' => 'cf-history-clear', 'title' => __('history.clear_title'), 'text' => __('history.clear_text'), 'confirm' => __('history.clear_confirm'), 'icon' => 'bi-eraser'])
@endsection
