<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trans('plugins/pix::pix.checkout_title') }}</title>
    @if ($favicon = theme_option('favicon'))
        {{ Html::favicon(RvMedia::getImageUrl($favicon), ['type' => theme_option('favicon_type', 'image/x-icon')]) }}
    @endif
    <style>
        :root {
            --bg: #0b1220;
            --card: #0f172a;
            --muted: #94a3b8;
            --text: #e2e8f0;
            --accent: #00C389;
            --border: rgba(148, 163, 184, .2);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, "Apple Color Emoji", "Segoe UI Emoji";
            background: radial-gradient(1200px 600px at 20% 0%, rgba(0, 195, 137, .18), transparent 60%),
                        radial-gradient(1200px 600px at 80% 20%, rgba(0, 195, 137, .12), transparent 60%),
                        var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .wrap { width: 100%; max-width: 980px; }
        .top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: min(230px, 47vw); max-height: 50px; height: auto; object-fit: contain; object-position: left center; display: block; }
        .pill {
            font-size: 12px;
            color: var(--muted);
            border: 1px solid var(--border);
            padding: 8px 10px;
            border-radius: 999px;
        }
        .grid {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 16px;
        }
        @media (max-width: 860px) {
            body { padding: 16px; }
            .grid { grid-template-columns: 1fr; }
            .top { flex-direction: column; align-items: flex-start; gap: 10px; }
            .brand img { width: min(188px, 66vw); max-height: 40px; }
            .brand { gap: 16px; }
            .pill { width: 100%; text-align: left; }
            .kvs { grid-template-columns: 1fr; }
            .row { flex-direction: column; }
            .row .btn, .row .link { width: 100%; text-align: center; }
            textarea { min-height: 120px; font-size: 13px; }
            .qr img { max-width: 100%; }
            .side-promo { min-height: 220px; }
        }
        @media (max-width: 420px) {
            .card { padding: 14px; }
            .brand img { width: min(164px, 70vw); max-height: 34px; }
            .pill { font-size: 11px; padding: 6px 8px; }
            .kv .v { font-size: 15px; }
            .status { font-size: 12px; }
        }
        .card {
            background: rgba(15, 23, 42, .92);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px;
            box-shadow: 0 20px 60px rgba(0,0,0,.35);
        }
        .kvs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
        .kv { padding: 12px; border: 1px solid var(--border); border-radius: 12px; }
        .kv .k { font-size: 12px; color: var(--muted); margin-bottom: 6px; }
        .kv .v { font-size: 16px; font-weight: 650; }
        .qr {
            display: grid;
            place-items: center;
            padding: 16px;
            border: 1px dashed rgba(0, 195, 137, .45);
            border-radius: 16px;
            background: rgba(0, 195, 137, .06);
        }
        .qr img { max-width: 320px; width: 100%; height: auto; border-radius: 12px; background: white; padding: 10px; }
        textarea {
            width: 100%;
            min-height: 92px;
            resize: vertical;
            background: rgba(2, 6, 23, .7);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 12px;
            line-height: 1.4;
            margin-top: 10px;
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, .45) rgba(15, 23, 42, .65);
        }
        textarea::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        textarea::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, .65);
            border-radius: 10px;
        }
        textarea::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, rgba(148, 163, 184, .5), rgba(148, 163, 184, .35));
            border-radius: 10px;
            border: 1px solid rgba(15, 23, 42, .85);
        }
        textarea::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, rgba(148, 163, 184, .62), rgba(148, 163, 184, .45));
        }
        .row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
        .btn {
            appearance: none;
            border: 1px solid var(--border);
            background: rgba(148, 163, 184, .08);
            color: var(--text);
            border-radius: 12px;
            padding: 10px 14px;
            cursor: pointer;
            font-weight: 600;
            transition: transform .04s ease, background .15s ease;
        }
        .btn:hover { background: rgba(148, 163, 184, .12); }
        .btn:active { transform: translateY(1px); }
        .btn-primary {
            border-color: rgba(0, 195, 137, .55);
            background: rgba(0, 195, 137, .15);
        }
        .btn-primary:hover { background: rgba(0, 195, 137, .22); }
        .link { color: var(--muted); text-decoration: none; padding: 10px 6px; }
        .link:hover { color: var(--text); }
        .status {
            margin-top: 12px;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: rgba(2, 6, 23, .55);
            color: var(--muted);
            font-size: 13px;
            line-height: 1.45;
        }
        .status strong { color: var(--text); }
        .ok { color: #34d399; }
        .warn { color: #fbbf24; }
        .bad { color: #fb7185; }
        .side-promo {
            margin-top: 14px;
            min-height: 320px;
            border: 1px dashed rgba(0, 195, 137, .22);
            border-radius: 14px;
            background: rgba(2, 6, 23, .3);
            display: grid;
            place-items: center;
            padding: 10px;
            overflow: hidden;
        }
        .side-promo img {
            width: 100%;
            height: 100%;
            max-height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
            border-radius: 10px;
        }
    </style>
</head>
<body>
@php
    $showCheckoutLogo = get_payment_setting('show_checkout_logo', PIX_PAYMENT_METHOD_NAME, '1') === '1';
    $showCheckoutProviderToken = get_payment_setting('show_checkout_provider_token', PIX_PAYMENT_METHOD_NAME, '1') === '1';
    $showCheckoutExpiresAt = get_payment_setting('show_checkout_expires_at', PIX_PAYMENT_METHOD_NAME, '1') === '1';
    $showCheckoutPromoImage = get_payment_setting('show_checkout_promo_image', PIX_PAYMENT_METHOD_NAME, '1') === '1';

    $checkoutHeaderImage = get_payment_setting('checkout_image', PIX_PAYMENT_METHOD_NAME);
    $checkoutPromoImage = get_payment_setting('checkout_promo_image', PIX_PAYMENT_METHOD_NAME);
    if (! $checkoutHeaderImage) {
        $checkoutHeaderImage = get_payment_setting('logo', PIX_PAYMENT_METHOD_NAME);
    }
    if (! $checkoutHeaderImage) {
        $checkoutHeaderImage = url('vendor/core/plugins/pix/images/pix-wordmark.png') . '?v=20260213b';
    } else {
        $checkoutHeaderImage = RvMedia::getImageUrl($checkoutHeaderImage);
    }
    if ($checkoutPromoImage) {
        $checkoutPromoImage = RvMedia::getImageUrl($checkoutPromoImage);
    }
@endphp
<div
    class="wrap"
    id="pixCheckoutApp"
    data-status-url="{{ route('payments.pix.status', ['token' => $tx->token]) }}"
    data-label-copy="{{ trans('plugins/pix::pix.copy') }}"
    data-label-copied="{{ trans('plugins/pix::pix.copied') }}"
    data-label-checking="{{ trans('plugins/pix::pix.checking') }}"
    data-label-i-paid="{{ trans('plugins/pix::pix.i_paid') }}"
    data-text-still-waiting="{{ trans('plugins/pix::pix.still_waiting') }}"
    data-text-paid-redirecting="{{ trans('plugins/pix::pix.paid_redirecting') }}"
    data-text-expired-redirecting="{{ trans('plugins/pix::pix.expired_redirecting') }}"
>
    @if ($showCheckoutLogo || $showCheckoutProviderToken || $showCheckoutExpiresAt)
        <div class="top">
            @if ($showCheckoutLogo)
                <div class="brand">
                    <img src="{{ $checkoutHeaderImage }}" alt="PIX">
                </div>
            @endif

            @if ($showCheckoutProviderToken || $showCheckoutExpiresAt)
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; justify-content:flex-end;">
                    @if ($showCheckoutProviderToken)
                        <div class="pill">{{ strtoupper($tx->provider) }} · {{ $tx->token }}</div>
                    @endif
                    @if ($showCheckoutExpiresAt)
                        <div class="pill">{{ trans('plugins/pix::pix.expires_at') }}: <span id="expiresAt">{{ optional($tx->expires_at)->toDateTimeString() }}</span></div>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="grid"> 
        <div class="card">
            <div class="kvs">
                <div class="kv">
                    <div class="k">{{ trans('plugins/pix::pix.amount') }}</div>
                    <div class="v">{{ format_price($tx->amount) }}</div>
                </div>
                <div class="kv">
                    <div class="k">{{ trans('plugins/pix::pix.status') }}</div>
                    <div class="v" id="txStatus">{{ strtoupper($tx->status) }}</div>
                </div>
            </div>

            <div class="qr">
                @if ($tx->qr_image)
                    <img src="{{ $tx->qr_image }}" alt="{{ trans('plugins/pix::pix.qr_alt') }}">
                @else
                    <div style="text-align:center;">
                        <div style="font-weight:700; margin-bottom:6px;">{{ trans('plugins/pix::pix.qr_not_available') }}</div>
                        <div style="color: var(--muted); font-size: 12px;">{{ trans('plugins/pix::pix.use_copy_paste') }}</div>
                    </div>
                @endif
            </div>

            <div style="margin-top: 12px; font-weight: 700; display:flex; justify-content:space-between; align-items:center; gap:10px;">
                <span>{{ trans('plugins/pix::pix.copy_paste_title') }}</span>
                <button class="btn" id="copyBtn" type="button">{{ trans('plugins/pix::pix.copy') }}</button>
            </div>

            <textarea id="brcode" readonly>{{ $tx->brcode }}</textarea>

            <div class="row">
                <button class="btn btn-primary" id="checkBtn" type="button">{{ trans('plugins/pix::pix.i_paid') }}</button>
                <a class="link" href="{{ $cancelUrl }}">{{ trans('plugins/pix::pix.cancel') }}</a>
            </div>

            <div class="status" id="statusBox">
                <strong>{{ trans('plugins/pix::pix.waiting') }}</strong><br>
                <span id="statusText">{{ trans('plugins/pix::pix.waiting_desc') }}</span>
            </div>
        </div>

        <div class="card">
            <div style="font-size: 14px; font-weight: 800; margin-bottom: 10px;">{{ trans('plugins/pix::pix.how_to_pay') }}</div>
            <ol style="margin: 0; padding-left: 18px; color: var(--muted); line-height: 1.65;">
                <li>{{ trans('plugins/pix::pix.step_open_bank') }}</li>
                <li>{{ trans('plugins/pix::pix.step_scan_or_copy') }}</li>
                <li>{{ trans('plugins/pix::pix.step_confirm') }}</li>
                <li>{{ trans('plugins/pix::pix.step_wait') }}</li>
            </ol>

            <div style="margin-top: 14px; padding: 12px; border: 1px solid var(--border); border-radius: 12px; background: rgba(2,6,23,.45);">
                <div style="font-size: 12px; color: var(--muted); margin-bottom: 6px;">{{ trans('plugins/pix::pix.troubleshoot_title') }}</div>
                <div style="font-size: 13px; color: var(--muted); line-height: 1.6;">
                    {{ trans('plugins/pix::pix.troubleshoot_desc') }}
                </div>
            </div>

            @if ($showCheckoutPromoImage && $checkoutPromoImage)
                <div class="side-promo">
                    <img src="{{ $checkoutPromoImage }}" alt="PIX promo">
                </div>
            @endif

        </div>
    </div>
</div>

<script src="{{ asset('vendor/core/plugins/pix/js/checkout.js') }}" defer></script>
</body>
</html>





