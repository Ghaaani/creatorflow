@if(config('creatorflow.prototype'))
<div class="cf-proto-bar">
    <div class="container-fluid px-3 d-flex justify-content-between gap-3">
        <span class="text-truncate" style="min-width:0;flex:1"><i class="bi bi-info-circle"></i> {{ __('common.prototype_notice') }}</span>
        <a href="{{ route('prototype.index') }}">Index →</a>
    </div>
</div>
@endif
