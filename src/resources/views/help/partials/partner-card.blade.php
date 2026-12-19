{{-- EVE Partner --}}
@php
    $partnerCode = 'MATTFALAHE';
@endphp

@push('head')
<style>
    /* The badge is white and orange on transparent, so it sits on its own
       dark strip rather than on whatever the card behind it is. */
    .blueprint-manager-wrapper .partner-card { border-color: rgba(245, 128, 18, 0.45); }
    .blueprint-manager-wrapper .partner-strip { background: #0b0f16; border-radius: 8px; padding: 14px 18px; margin-bottom: 16px; }
    .blueprint-manager-wrapper .partner-strip img { display: block; max-width: 100%; height: auto; }
    .blueprint-manager-wrapper .partner-card h3 i,
    .blueprint-manager-wrapper .partner-card p a { color: #f58012; }
    .blueprint-manager-wrapper .partner-code { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .blueprint-manager-wrapper .partner-card .partner-code code { font-size: 1.1rem; letter-spacing: 0.06em; padding: 5px 12px; color: #f58012 !important; user-select: all; }
    .blueprint-manager-wrapper .partner-code small { color: #9ca3af; }
</style>
@endpush

<div class="help-card partner-card">
    <div class="partner-strip">
        <img src="{{ asset('vendor/blueprint-manager/img/eve-partner.png') }}" alt="EVE Online Partner" width="330" height="48">
    </div>
    <h3><i class="fas fa-heart"></i> {{ trans('blueprint-manager::help.partner_title') }}</h3>
    <p>{!! trans('blueprint-manager::help.partner_desc') !!}</p>
    <div class="partner-code">
        <code>{{ $partnerCode }}</code>
        <button type="button" class="btn btn-sm btn-bp-secondary" data-copy="{{ $partnerCode }}">
            <i class="fas fa-copy"></i> {{ trans('blueprint-manager::help.partner_copy') }}
        </button>
        <small>{{ trans('blueprint-manager::help.partner_case') }}</small>
    </div>
</div>

@push('javascript')
<script>
$(function() {
    // The clipboard API needs a secure context, so over plain http the code
    // is selected instead and the reader copies it themselves.
    $('.partner-code').on('click', 'button[data-copy]', function() {
        const $btn = $(this);
        const code = String($btn.data('copy'));
        const selectCode = function() {
            const range = document.createRange();
            range.selectNodeContents($btn.siblings('code')[0]);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        };
        if (!navigator.clipboard || !window.isSecureContext) {
            selectCode();
            return;
        }
        navigator.clipboard.writeText(code).then(function() {
            $btn.html('<i class="fas fa-check"></i> ' + @json(trans('blueprint-manager::help.partner_copied')));
        }, selectCode);
    });
});
</script>
@endpush
