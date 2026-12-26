<div class="modal fade" id="cf-delete-modal" tabindex="-1" aria-hidden="true" aria-labelledby="cf-delete-title">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body text-center">
                <div class="mx-auto mb-3 d-grid" style="width:60px;height:60px;border-radius:18px;background:var(--cf-danger-soft);color:var(--cf-danger);place-items:center;font-size:1.6rem"><i class="bi bi-trash3"></i></div>
                <h2 class="h5" id="cf-delete-title">{{ __('products.delete_title') }}</h2>
                <p class="text-secondary" data-delete-text data-template="{{ __('products.delete_text', ['name' => '__NAME__']) }}"></p>
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="button" class="btn btn-danger" data-action="confirm-delete">{{ __('products.delete_confirm') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
