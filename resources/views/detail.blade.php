<div class="border rounded p-3" style="border-color: rgba(0,0,0,.08) !important;">
    <h6 class="mb-3">{{ trans('plugins/pix::pix.detail_title') }}</h6>

    @if ($tx)
        <div class="row g-2">
            <div class="col-md-6">
                <div class="text-muted">{{ trans('plugins/pix::pix.detail_token') }}</div>
                <div class="fw-semibold">{{ $tx->token }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">{{ trans('plugins/pix::pix.detail_provider') }}</div>
                <div class="fw-semibold">{{ strtoupper($tx->provider) }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">{{ trans('plugins/pix::pix.detail_status') }}</div>
                <div class="fw-semibold">{{ strtoupper($tx->status) }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">{{ trans('plugins/pix::pix.detail_expires') }}</div>
                <div class="fw-semibold">{{ $tx->expires_at?->toDateTimeString() }}</div>
            </div>

            @if ($tx->paid_at)
                <div class="col-md-6">
                    <div class="text-muted">{{ trans('plugins/pix::pix.detail_paid_at') }}</div>
                    <div class="fw-semibold">{{ $tx->paid_at?->toDateTimeString() }}</div>
                </div>
            @endif

            @if ($tx->brcode)
                <div class="col-12">
                    <div class="text-muted">{{ trans('plugins/pix::pix.copy_paste_title') }}</div>
                    <code style="word-break: break-all">{{ $tx->brcode }}</code>
                </div>
            @endif
        </div>
    @else
        <div class="text-muted">{{ trans('plugins/pix::pix.detail_not_found', ['charge_id' => $paymentModel->charge_id]) }}</div>
    @endif
</div>
