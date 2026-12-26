@extends('layouts.app')
@section('title', __('help.title'))
@section('page_title', __('help.title'))
@section('content')
@php
    $categories = ['all','basics','products','creations','account','billing'];
    $quickGuides = [
        ['g1','bi-shop','app.business'],
        ['g2','bi-box-seam','app.products.create'],
        ['g3','bi-stars','app.create'],
        ['g4','bi-images','app.creations'],
    ];
@endphp
<div class="cf-help mx-auto" data-help-center data-copied="{{ __('help.copy_ok') }}" data-failed="{{ __('help.copy_failed') }}" data-required="{{ __('help.required') }}">
    <div class="cf-page-head">
        <div><h1>{{ __('help.title') }}</h1><p>{{ __('help.lead') }}</p></div>
        <span class="cf-bill-demo-tag"><i class="bi bi-info-circle"></i> {{ __('help.status') }}</span>
    </div>
    <div class="cf-prod-demo mb-4" role="note"><i class="bi bi-info-circle-fill"></i><span>{{ __('help.demo') }}</span></div>
    <section aria-labelledby="cf-help-guides-title">
        <h2 class="h4 mb-3" id="cf-help-guides-title">{{ __('help.guides') }}</h2>
        <div class="cf-help-guides">
            @foreach ($quickGuides as [$key,$icon,$route])
                <a class="cf-card cf-help-guide" href="{{ route($route) }}">
                    <span class="cf-help-guide-icon"><i class="bi {{ $icon }}"></i></span>
                    <strong>{{ __('help.'.$key) }}</strong>
                    <span class="text-secondary small">{{ __('help.'.$key.'_desc') }}</span>
                    <span class="cf-help-guide-link">{{ __('help.open') }} <i class="bi bi-arrow-right bi-flip"></i></span>
                </a>
            @endforeach
        </div>
    </section>
    <section class="cf-card cf-card-body mt-4" aria-labelledby="cf-help-faq-title">
        <div class="cf-help-section-head"><div><h2 class="h4 mb-1" id="cf-help-faq-title">{{ __('help.faq_title') }}</h2><p class="text-secondary mb-0">{{ __('help.faq_desc') }}</p></div></div>
        <label class="form-label visually-hidden" for="cf-help-search">{{ __('help.search_label') }}</label>
        <div class="cf-help-search"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" id="cf-help-search" type="search" data-help-search placeholder="{{ __('help.search') }}" autocomplete="off"></div>
        <div class="cf-help-categories" role="group" aria-label="{{ __('help.faq_title') }}">
            @foreach ($categories as $cat)
                <button type="button" class="cf-help-filter {{ $cat==='all' ? 'is-active' : '' }}" data-help-category="{{ $cat }}" aria-pressed="{{ $cat==='all' ? 'true':'false' }}">{{ __('help.'.$cat) }}</button>
            @endforeach
        </div>
        <p class="small text-secondary mt-3 mb-2" role="status" aria-live="polite"><span data-help-count>{{ count(__('help.faqs')) }}</span> {{ __('help.results') }}</p>
        <div class="cf-help-questions" data-help-questions>
            @foreach(__('help.faqs') as $index => [$cat,$question,$answer])
                <details class="cf-help-question" data-help-item data-category="{{ $cat }}">
                    <summary><span>{{ $question }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                    <div class="cf-help-answer">{{ $answer }}</div>
                </details>
            @endforeach
        </div>
        <div class="cf-help-empty" data-help-empty hidden><i class="bi bi-search"></i><p>{{ __('help.no_results') }}</p><button type="button" class="btn btn-outline-primary" data-help-clear>{{ __('help.clear') }}</button></div>
    </section>
    <section class="cf-card cf-card-body mt-4" aria-labelledby="cf-help-contact-title">
        <div class="cf-help-section-head"><div><h2 class="h4 mb-1" id="cf-help-contact-title">{{ __('help.support_title') }}</h2><p class="text-secondary mb-0">{{ __('help.support_desc') }}</p></div><i class="bi bi-chat-dots cf-help-heading-icon" aria-hidden="true"></i></div>
        <div class="cf-help-privacy" role="note"><i class="bi bi-shield-lock"></i><span>{{ __('help.privacy') }}</span></div>
        <form data-help-form novalidate>
            <div class="row g-3">
                <div class="col-12 col-lg-5"><label class="form-label" for="cf-help-topic">{{ __('help.topic') }}</label><select class="form-select" id="cf-help-topic" name="topic">@foreach(__('help.topic_options') as $option)<option value="{{ $loop->index }}">{{ $option }}</option>@endforeach</select></div>
                <div class="col-12 col-lg-7"><label class="form-label" for="cf-help-subject">{{ __('help.subject') }} *</label><input class="form-control" id="cf-help-subject" name="subject" required maxlength="120" placeholder="{{ __('help.subject_placeholder') }}"></div>
                <div class="col-12"><label class="form-label" for="cf-help-message">{{ __('help.message') }} *</label><textarea class="form-control" id="cf-help-message" name="message" required minlength="10" maxlength="2000" rows="5" placeholder="{{ __('help.message_placeholder') }}"></textarea></div>
            </div>
            <div class="cf-help-form-bottom"><span class="small text-secondary"><i class="bi bi-info-circle"></i> {{ __('help.not_sent') }}</span><button class="btn btn-primary" type="submit"><i class="bi bi-clipboard"></i> {{ __('help.copy') }}</button></div>
        </form>
        <div class="cf-help-copy-state mt-3" data-help-copy-state role="status" aria-live="polite" hidden></div>
        <div data-help-fallback hidden class="mt-3"><label class="form-label" for="cf-help-fallback-text">{{ __('help.preview_title') }}</label><textarea id="cf-help-fallback-text" class="form-control" rows="7" readonly data-help-draft></textarea></div>
    </section>
</div>
@endsection
