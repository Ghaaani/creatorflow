{{-- Accessible confirmation dialog. $text may contain __NAME__ (filled by JS). --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true" aria-labelledby="{{ $id }}-title">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body text-center">
                <div class="mx-auto mb-3 d-grid" style="width:60px;height:60px;border-radius:18px;place-items:center;font-size:1.6rem;background:var({{ $danger ?? true ? '--cf-danger-soft' : '--cf-warning-soft' }});color:var({{ $danger ?? true ? '--cf-danger' : '--cf-warning' }})"><i class="bi {{ $icon ?? 'bi-trash3' }}"></i></div>
                <h2 class="h5" id="{{ $id }}-title">{{ $title }}</h2>
                <p class="text-secondary" data-confirm-text data-template="{{ $text }}">{{ str_replace('__NAME__', '', $text) }}</p>
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="button" class="btn {{ ($danger ?? true) ? 'btn-danger' : 'btn-primary' }}" data-confirm-ok>{{ $confirm }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
