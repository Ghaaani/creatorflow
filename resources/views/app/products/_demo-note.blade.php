<div class="cf-prod-demo" role="note">
    <i class="bi bi-info-circle-fill"></i>
    <span><strong>{{ __('products.demo_title') }}.</strong> {{ __('products.demo_text') }}</span>
    @isset($withRestore)
        <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none flex-none" data-action="restore-demo">{{ __('products.restore_demo') }}</button>
    @endisset
</div>
