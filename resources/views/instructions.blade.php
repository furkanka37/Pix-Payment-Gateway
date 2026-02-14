<div class="mb-3">
    <div class="alert alert-info" role="alert" style="margin-bottom: 10px;">
        <strong>Pix</strong> {{ trans('plugins/pix::pix.instructions_intro') }}
    </div>

    <div class="card" style="border: 1px solid rgba(0,0,0,.08);">
        <div class="card-body">
            <h6 class="mb-2">{{ trans('plugins/pix::pix.webhook_urls') }}</h6>
            <div class="text-muted" style="font-size: 13px; line-height: 1.6;">
                <div><strong>OpenPix / Woovi</strong>:</div>
                <code style="display:inline-block; padding: 4px 6px; border-radius: 6px;">{{ route('payments.pix.webhook.openpix') }}</code>
            </div>

            <hr>

            <h6 class="mb-2">{{ trans('plugins/pix::pix.stability_title') }}</h6>
            <div class="text-muted" style="font-size: 13px; line-height: 1.6;">
                <ul class="mb-0">
                    <li>{{ trans('plugins/pix::pix.stability_webhook') }}</li>
                    <li>{{ trans('plugins/pix::pix.stability_polling') }}</li>
                    <li>{{ trans('plugins/pix::pix.stability_cron') }}</li>
                </ul>

                <div class="mt-2">
                    <strong>{{ trans('plugins/pix::pix.cron_example') }}</strong>
                    <pre style="margin: 8px 0 0; padding: 10px; background: #f7f7f7; border: 1px dashed rgba(0,0,0,.1); border-radius: 8px; color: #111; font-size: 12px; white-space: pre-wrap;">*/5 * * * * php artisan pix:sync --limit=200</pre>
                    <div class="mt-2" style="font-size: 12px; color: #6c757d;">
                        <span>{{ trans('plugins/pix::pix.cron_hint') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
