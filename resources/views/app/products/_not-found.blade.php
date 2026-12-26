<div class="cf-card cf-empty" data-not-found hidden>
    <div class="cf-empty-ico" style="background:var(--cf-warning-soft);color:var(--cf-warning)"><i class="bi bi-question-diamond"></i></div>
    <h2 class="h5">{{ __('products.errors.not_found_title') }}</h2>
    <p class="text-secondary mx-auto" style="max-width:420px">{{ __('products.errors.not_found_text') }}</p>
    <a href="{{ route('app.products') }}" class="btn btn-primary"><i class="bi bi-arrow-left bi-flip"></i> {{ __('products.errors.back_to_list') }}</a>
</div>
