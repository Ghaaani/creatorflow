@extends('layouts.app')
@php
    use App\Support\Demo\DemoData;
    use App\Support\Demo\DesignPost;
    $setKey = in_array(request('demo'), DemoData::setKeys(), true) ? request('demo') : 'perfume';
    $set = DemoData::proposalSets()[$setKey];
    $project = $set['project'];
    $posts = DesignPost::set($setKey);
    $selected = request()->has('selected') ? (int) request('selected') : -1;
    $contentDir = config('creatorflow.content_languages.'.$project['lang'].'.dir');
    $contentLang = config('creatorflow.content_languages.'.$project['lang'].'.html_lang');
    // Phase 2: ?format= (from the wizard) and ?source=wizard (fill templates with the browser-side draft)
    $format = array_key_exists((string) request('format'), config('creatorflow.formats')) ? request('format') : $project['format'];
    $fromWizard = request('source') === 'wizard';
    $demoLabels = ['perfume' => 'perfume', 'cafe' => 'restaurant', 'fashion' => 'fashion', 'realestate' => 'realestate', 'services' => 'services', 'education' => 'education', 'tech' => 'electronics'];
@endphp
@section('title', __('app.results.title'))
@section('page_title', __('app.results.title'))
@section('back', route('app.create', ['step' => 4]))
@section('content_class', 'cf-content-wide')

@section('content')
@if($fromWizard)
    <div class="cf-wiz-banner" data-wizard-banner="demo" hidden role="status">
        <i class="bi bi-info-circle-fill"></i>
        <div class="flex-grow-1 min-w-0"><strong>{{ __('wizard.results.demo_title') }} <span class="cf-demo-badge">{{ __('wizard.step4.demo_badge') }}</span></strong>{{ __('wizard.results.demo_text') }}</div>
        <a href="{{ route('app.create', ['step' => 4]) }}" class="btn btn-ghost btn-sm flex-none"><i class="bi bi-pencil"></i> {{ __('wizard.results.edit') }}</a>
    </div>
    <div class="cf-wiz-banner" data-wizard-banner="empty" hidden role="status">
        <i class="bi bi-exclamation-circle"></i>
        <div class="flex-grow-1 min-w-0">{{ __('wizard.results.no_data') }}</div>
        <a href="{{ route('app.create') }}" class="btn btn-primary btn-sm flex-none"><i class="bi bi-plus-lg"></i> {{ __('app.nav.create') }}</a>
    </div>
    <script type="application/json" id="cf-wizard-config">@json(\App\Support\Demo\WizardConfig::build(request()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)</script>
@endif
<div class="cf-results-head" @if($fromWizard) data-wizard-results @endif>
    <div>
        <p class="text-secondary mb-2 d-none d-md-block">{{ __('app.results.lead') }}</p>
        <div class="cf-brief-chips" data-brief-chips>
            <span class="cf-chip chip-navy"><i class="bi bi-box-seam"></i> {{ cf_t($project['product']) }}</span>
            <span class="cf-chip">{{ __('options.content_types.'.$project['content_type'].'.t') }}</span>
            <span class="cf-chip">{{ __('options.audiences.'.$project['audience']) }}</span>
            <span class="cf-chip"><i class="bi bi-{{ $project['platform'] }}"></i> {{ __('options.platforms.'.$project['platform']) }} · {{ __('options.formats.'.$project['format']) }}</span>
            <span class="cf-chip chip-blue"><i class="bi bi-translate"></i> {{ __('options.languages.'.$project['lang']) }}</span>
            <span class="cf-chip">{{ __('options.tones.'.$project['tone']) }}</span>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap cf-results-actions">
        <a href="{{ route('app.create', ['step' => 4]) }}" class="btn btn-ghost btn-sm"><i class="bi bi-sliders"></i> {{ __('app.results.back_to_brief') }}</a>
        <button class="btn btn-soft btn-sm" data-proto-toast="{{ __('app.results.regen_toast') }}"><i class="bi bi-arrow-repeat"></i> {{ __('app.results.new_set') }} <span class="opacity-75">· 1 <i class="bi bi-lightning-charge-fill"></i></span></button>
    </div>
</div>

<div class="cf-proposals" role="list">
    @foreach($posts as $i => $post)
        @php $letter = $post['letter']; $name = __('app.results.proposal', ['letter' => $letter]).' · '.__('designs.directions.'.$post['direction']); @endphp
        <article class="cf-proposal {{ $i === $selected ? 'is-selected' : '' }}" role="listitem"
                 data-index="{{ $i }}" data-name="{{ $name }}" data-selected-label="{{ __('app.results.selected_toast') }}"
                 data-text='@json(DesignPost::editable($post), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'>
            <header class="cf-proposal-head">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="cf-proposal-letter">{{ $letter }}</span>
                    <div class="min-w-0">
                        <div class="cf-proposal-name">{{ __('designs.directions.'.$post['direction']) }}</div>
                        <div class="cf-proposal-desc">{{ __('designs.layouts.'.$post['layout']) }}</div>
                    </div>
                </div>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#cf-preview-modal" aria-label="{{ __('app.results.preview') }}"><i class="bi bi-arrows-angle-expand"></i></button>
            </header>

            <div class="position-relative">
                <span class="cf-chip chip-success cf-selected-flag"><i class="bi bi-check-circle-fill"></i> {{ __('app.results.selected_flag') }}</span>
                <div class="cf-post-frame" data-bs-toggle="modal" data-bs-target="#cf-preview-modal" role="button" tabindex="0" aria-label="{{ __('app.results.preview') }} — {{ $name }}">
                    <x-design :post="$post" :format="$format" />
                </div>
            </div>

            <button type="button" class="btn btn-primary w-100 cf-select-btn" aria-pressed="{{ $i === $selected ? 'true' : 'false' }}">
                <span class="when-idle"><i class="bi bi-hand-thumbs-up me-1"></i> {{ __('app.results.select') }}</span>
                <span class="when-selected"><i class="bi bi-check-circle-fill me-1"></i> {{ __('app.results.selected') }}</span>
            </button>

            <div class="cf-proposal-tools">
                <button type="button" class="cf-tool-btn" data-bs-toggle="modal" data-bs-target="#cf-edit-modal"><i class="bi bi-pencil-square"></i>{{ __('app.results.edit_text') }}<small>{{ __('common.free') }}</small></button>
                <button type="button" class="cf-tool-btn" data-bs-toggle="modal" data-bs-target="#cf-regen-modal" data-letter="{{ $letter }}"><i class="bi bi-arrow-repeat"></i>{{ __('app.results.regenerate') }}<small>1 <i class="bi bi-lightning-charge-fill" style="font-size:.65rem;color:var(--cf-amber)"></i></small></button>
                <button type="button" class="cf-tool-btn" data-proto-toast="{{ __('app.results.download_toast') }}"><i class="bi bi-download"></i>{{ __('app.results.download') }}<small>PNG</small></button>
            </div>

            <details class="cf-caption-box" {{ $i === $selected ? 'open' : '' }}>
                <summary><span><i class="bi bi-chat-square-text me-1 text-blue"></i> {{ __('app.results.caption') }}</span><i class="bi bi-chevron-down"></i></summary>
                <div class="cf-caption-content">
                    <div class="cf-caption-body" id="caption-{{ $i }}" lang="{{ $contentLang }}" dir="{{ $contentDir }}">{{ $post['caption'] }}
<span class="cf-hashtags d-block">{{ implode(' ', $post['hashtags']) }}</span></div>
                </div>
                <div class="px-3 pb-3 d-flex justify-content-between align-items-center gap-2">
                    <span class="cf-caption-cta"><i class="bi bi-megaphone"></i> {{ __('app.results.cta_label') }}: <span lang="{{ $contentLang }}" dir="{{ $contentDir }}">{{ $post['cta'] }}</span></span>
                    <button type="button" class="btn btn-ghost btn-sm flex-none" data-copy-target="#caption-{{ $i }}" data-copied-label="{{ __('common.copied') }}"><i class="bi bi-copy"></i> {{ __('app.results.copy_caption') }}</button>
                </div>
            </details>
        </article>
    @endforeach
</div>
<div class="cf-results-dots" aria-hidden="true">@foreach($posts as $i => $p)<button type="button" class="{{ $i === 0 ? 'active' : '' }}"></button>@endforeach</div>

<div class="cf-results-bar" id="cf-results-bar" hidden>
    <div class="d-flex align-items-center gap-2 min-w-0">
        <i class="bi bi-check-circle-fill flex-none" style="color:#7EE2B0"></i>
        <div class="min-w-0">
            <div class="text-truncate"><span class="opacity-75 d-none d-sm-inline">{{ __('app.results.bar_selected') }}</span> <strong data-bar-name></strong></div>
            <div class="small opacity-75 text-truncate" data-save-demo><i class="bi bi-info-circle"></i> {{ __('creations.save.demo') }}</div>
        </div>
    </div>
    <div class="d-flex gap-2 flex-none align-items-center cf-results-bar-actions">
        <button type="button" class="btn btn-bar-ghost" data-bar-download data-proto-toast="{{ __('app.results.download_toast') }}" title="{{ __('creations.save.download_soon') }}"><i class="bi bi-download"></i><span class="d-none d-lg-inline ms-1">{{ __('common.download') }}</span> <span class="cf-demo-badge">{{ __('wizard.step4.demo_badge') }}</span></button>
        <button type="button" class="btn btn-bar-ghost" data-action="save-new" hidden><i class="bi bi-plus-square"></i> <span class="d-none d-md-inline">{{ __('creations.save.save_new') }}</span></button>
        <button type="button" class="btn btn-white" data-action="save-creation"><i class="bi bi-bookmark-plus"></i> <span data-save-label>{{ __('creations.save.save') }}</span></button>
        <a class="btn btn-white" href="#" data-saved-link hidden><i class="bi bi-bookmark-check-fill text-success"></i> <span>{{ __('creations.save.saved') }}</span><span class="d-none d-md-inline"> · {{ __('creations.save.view') }}</span></a>
    </div>
</div>
<script type="application/json" id="cf-results-records">@json(\App\Support\Demo\DemoCreations::resultRecords($setKey, $format), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)</script>

<div class="row g-3 mt-2">
    <div class="col-lg-6">
        <div class="cf-tip h-100"><i class="bi bi-shield-check"></i><div>{{ __('app.results.price_note') }}</div></div>
    </div>
    <div class="col-lg-6">
        <div class="cf-card cf-card-body py-3 h-100">
            <div class="small fw-bold text-navy mb-2"><i class="bi bi-collection text-blue"></i> {{ __('app.results.demo_switch') }}</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach($demoLabels as $k => $cat)
                    <a href="{{ route('app.results', ['demo' => $k]) }}" class="cf-chip {{ $k === $setKey ? 'chip-navy' : 'chip-outline' }} text-decoration-none">{{ __('options.categories.'.$cat) }}</a>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- PREVIEW MODAL --}}
<div class="modal fade cf-preview-modal" id="cf-preview-modal" tabindex="-1" aria-hidden="true" aria-labelledby="cf-preview-title">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="cf-preview-wrap">
                <div class="cf-preview-canvas" data-preview-canvas></div>
                <div class="cf-preview-side">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="h5 m-0" id="cf-preview-title" data-preview-name></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                    </div>
                    <div class="cf-ig-head">
                        <span class="cf-avatar" style="width:32px;height:32px;font-size:.75rem;background:{{ DemoData::businesses()[$setKey]['palette']['primary'] }}">{{ DemoData::businesses()[$setKey]['initials']['latin'] }}</span>
                        <span class="ltr-iso">{{ ltrim(DemoData::businesses()[$setKey]['instagram'], '@') }}</span>
                    </div>
                    <div class="cf-caption-box p-0" style="background:transparent;border:0"><div data-preview-caption></div></div>
                    <div class="mt-auto d-grid gap-2">
                        <button class="btn btn-primary" data-preview-select><i class="bi bi-hand-thumbs-up me-1"></i> {{ __('app.results.select') }}</button>
                        <button class="btn btn-ghost" data-proto-toast="{{ __('app.results.download_toast') }}"><i class="bi bi-download me-1"></i> {{ __('app.results.download') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- EDIT TEXT MODAL --}}
<div class="modal fade" id="cf-edit-modal" tabindex="-1" aria-hidden="true" aria-labelledby="cf-edit-title">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <form class="modal-content" onsubmit="return false">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="modal-title h5" id="cf-edit-title">{{ __('app.results.edit_text') }} — <span data-edit-name></span></h2>
                    <p class="small text-muted m-0">{{ __('app.results.edit_lead') }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7"><label class="form-label" for="ed-headline">{{ __('app.results.headline') }}</label><input class="form-control" id="ed-headline" data-field="headline" maxlength="60"></div>
                    <div class="col-md-5"><label class="form-label" for="ed-cta">{{ __('app.results.cta_label') }}</label><input class="form-control" id="ed-cta" data-field="cta" maxlength="30"></div>
                    <div class="col-12"><label class="form-label" for="ed-sub">{{ __('app.results.short_text') }}</label><input class="form-control" id="ed-sub" data-field="sub" maxlength="70"></div>
                    <div class="col-12"><label class="form-label" for="ed-caption">{{ __('app.results.caption') }}</label><textarea class="form-control" id="ed-caption" rows="5" data-field="caption"></textarea></div>
                    <div class="col-12"><label class="form-label" for="ed-tags">{{ __('app.results.hashtags') }}</label><input class="form-control" id="ed-tags" data-field="hashtags"></div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-primary" data-proto-toast="{{ __('app.results.edit_toast') }}"><i class="bi bi-check2 me-1"></i> {{ __('app.results.edit_save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- REGENERATE MODAL --}}
<div class="modal fade" id="cf-regen-modal" tabindex="-1" aria-hidden="true" aria-labelledby="cf-regen-title">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body text-center">
                <div class="cf-empty-ico mx-auto mb-3" style="width:64px;height:64px;border-radius:18px;background:var(--cf-sky);color:var(--cf-blue);display:grid;place-items:center;font-size:1.7rem"><i class="bi bi-arrow-repeat"></i></div>
                <h2 class="h5" id="cf-regen-title" data-title-template="{{ __('app.results.regen_title', ['letter' => '__LETTER__']) }}">{{ __('app.results.regenerate') }}</h2>
                <p class="text-secondary">{{ __('app.results.regen_lead') }}</p>
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="button" class="btn btn-primary" data-proto-toast="{{ __('app.results.regen_toast') }}"><i class="bi bi-lightning-charge-fill me-1" style="color:var(--cf-amber)"></i> {{ __('app.results.regen_confirm') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
