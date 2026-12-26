@extends('layouts.public')
@php
    $page = request()->route()->getName();
    $valid = ['features', 'how', 'pricing', 'about', 'contact', 'faq'];
    abort_unless(in_array($page, $valid, true), 404);
    $prefix = 'public_pages.';
    $titles = ['features' => 'features_title', 'how' => 'how_title', 'pricing' => 'pricing_title', 'about' => 'about_title', 'contact' => 'contact_title', 'faq' => 'faq_title'];
    $subtitles = ['features' => 'features_sub', 'how' => 'how_sub', 'pricing' => 'pricing_sub', 'about' => 'about_sub', 'contact' => 'contact_sub', 'faq' => 'faq_sub'];
@endphp
@section('title', __($prefix.$titles[$page]))
@section('content')
<section class="cf-page-hero cf-public-inner-hero">
  <div class="container">
    <span class="cf-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> {{ __('public_pages.eyebrow') }}</span>
    <h1>{{ __($prefix.$titles[$page]) }}</h1>
    <p>{{ __($prefix.$subtitles[$page]) }}</p>
  </div>
</section>
<div class="container cf-public-page">
  <div class="cf-public-notice" role="note"><i class="bi bi-info-circle" aria-hidden="true"></i><span>{{ __('public_pages.notice') }}</span></div>

  @if($page === 'features')
  <div class="row g-4">
    @foreach(__('marketing.features.items') as $item)
    <div class="col-md-6 col-xl-4"><article class="cf-feature-card h-100"><div class="cf-feature-ico"><i class="bi {{ $item['i'] }}" aria-hidden="true"></i></div><h2 class="h5">{{ $item['t'] }}</h2><p>{{ $item['d'] }}</p></article></div>
    @endforeach
  </div>
  <p class="text-muted mt-4">{{ __('public_pages.features_explain') }}</p>

  @elseif($page === 'how')
  <div class="row g-4">
    @foreach(__('public_pages.how_steps') as $step)
    <div class="col-md-6"><article class="cf-step-card h-100"><div class="cf-step-num">{{ $loop->iteration }}</div><h2 class="h5">{{ $step[0] }}</h2><p>{{ $step[1] }}</p></article></div>
    @endforeach
  </div>
  <div class="cf-public-action text-center mt-5"><a href="{{ route('app.create') }}" class="btn btn-primary btn-lg"><i class="bi bi-magic" aria-hidden="true"></i> {{ __('public_pages.demo') }}</a></div>

  @elseif($page === 'pricing')
  <div class="row g-4 align-items-stretch">
    @foreach(__('public_pages.pricing_cards') as $card)
    <div class="col-lg-4"><article class="cf-price-card cf-public-plan h-100"><h2 class="h4">{{ $card[0] }}</h2><p class="text-muted">{{ $card[1] }}</p><div class="cf-public-price-label">{{ __('public_pages.price_pending') }}</div><ul>@foreach($card[2] as $line)<li><i class="bi bi-check-circle" aria-hidden="true"></i><span>{{ $line }}</span></li>@endforeach</ul><a class="btn btn-outline-primary mt-auto" href="{{ route('app.subscription') }}">{{ __('public_pages.compare') }}</a></article></div>
    @endforeach
  </div>
  <p class="cf-public-price-note mt-4"><i class="bi bi-shield-check" aria-hidden="true"></i> {{ __('public_pages.price_note') }}</p>

  @elseif($page === 'about')
  <div class="cf-public-story"><div><h2 class="h4">{{ __('public_pages.about_title') }}</h2><p>{{ __('public_pages.about_p1') }}</p><p>{{ __('public_pages.about_p2') }}</p></div><div class="cf-public-story-art"><img src="{{ asset('demo/perfume-amber.jpg') }}" alt="" loading="lazy"></div></div>
  <div class="row g-4 mt-3">@foreach(__('public_pages.about_values') as $value)<div class="col-md-4"><article class="cf-feature-card h-100"><div class="cf-feature-ico"><i class="bi {{ ['bi-lightning-charge','bi-shield-check','bi-translate'][$loop->index] }}" aria-hidden="true"></i></div><h3>{{ $value[0] }}</h3><p>{{ $value[1] }}</p></article></div>@endforeach</div>

  @elseif($page === 'contact')
  <div class="cf-public-contact"><div class="cf-public-contact-aside"><i class="bi bi-chat-dots" aria-hidden="true"></i><h2 class="h4">{{ __('public_pages.contact_us') }}</h2><p>{{ __('public_pages.contact_sub') }}</p><a class="btn btn-outline-primary" href="{{ route('faq') }}">{{ __('public_pages.see_faq') }}</a></div>
  <form id="cf-public-contact-form" class="cf-public-contact-form" data-required="{{ __('public_pages.contact_required') }}" data-success="{{ __('public_pages.contact_success') }}" data-fail="{{ __('public_pages.contact_fail') }}" novalidate>
    @foreach(__('public_pages.contact_fields') as $field)
    <div class="mb-3"><label class="form-label" for="contact-field-{{ $loop->index }}">{{ $field }}</label>
    @if($loop->last)<textarea class="form-control" id="contact-field-{{ $loop->index }}" name="message" rows="5" maxlength="2000" placeholder="{{ __('public_pages.contact_ph')[$loop->index] }}" required></textarea>
    @else<input class="form-control" id="contact-field-{{ $loop->index }}" name="{{ ['name','email','subject'][$loop->index] }}" type="{{ $loop->index === 1 ? 'email' : 'text' }}" maxlength="{{ $loop->index === 1 ? 180 : 120 }}" placeholder="{{ __('public_pages.contact_ph')[$loop->index] }}" @if($loop->index !== 1) required @endif>@endif
    </div>@endforeach
    <p class="small text-muted">{{ __('public_pages.contact_private') }}</p><div class="cf-public-form-status" role="status" aria-live="polite" hidden></div>
    <button type="submit" class="btn btn-primary"><i class="bi bi-clipboard" aria-hidden="true"></i> {{ __('public_pages.contact_copy') }}</button>
  </form></div>

  @elseif($page === 'faq')
  <div class="cf-public-faq-layout"><div class="cf-faq accordion" id="cf-public-faq">
  @foreach(__('public_pages.faqs') as $item)<div class="accordion-item"><h2 class="accordion-header" id="faq-heading-{{ $loop->index }}"><button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq-answer-{{ $loop->index }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="faq-answer-{{ $loop->index }}">{{ $item[0] }}</button></h2><div class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" id="faq-answer-{{ $loop->index }}" aria-labelledby="faq-heading-{{ $loop->index }}" data-bs-parent="#cf-public-faq"><div class="accordion-body">{{ $item[1] }}</div></div></div>@endforeach
  </div><aside class="cf-public-faq-aside"><i class="bi bi-question-circle" aria-hidden="true"></i><h2 class="h4">{{ __('public_pages.faq_more') }}</h2><p>{{ __('public_pages.contact_sub') }}</p><a class="btn btn-primary" href="{{ route('contact') }}">{{ __('public_pages.contact_us') }}</a></aside></div>
  @endif
  @if(in_array($page, ['features','about'], true))
  <div class="cf-public-cta"><div><h2>{{ __('marketing.cta_band.title') }}</h2><p>{{ __('public_pages.notice') }}</p></div><a class="btn btn-light" href="{{ route('app.create') }}">{{ __('public_pages.cta') }}</a></div>
  @endif
</div>
@endsection
@if($page === 'contact')
@push('scripts')<script type="module" src="{{ asset('js/public-contact.js') }}"></script>@endpush
@endif
