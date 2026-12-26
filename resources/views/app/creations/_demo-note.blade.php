<div class="cf-prod-demo" role="note">
    <i class="bi bi-info-circle-fill"></i>
    <span><strong>{{ __('creations.demo_title') }}.</strong> {{ __('creations.demo_text') }}</span>
    @isset($withRestore)
        <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none flex-none" data-action="restore-examples">{{ __('creations.restore_examples') }}</button>
    @endisset
</div>
<div class="cf-tip tip-warning mb-3" role="status" data-damaged-note hidden><i class="bi bi-exclamation-triangle"></i><span></span></div>
