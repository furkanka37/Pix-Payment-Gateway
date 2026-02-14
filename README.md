# Pix Payment Gateway (Botble)

Pix payment plugin for the Botble `payment` infrastructure.

This version uses **OpenPix / Woovi** as the active provider.

## Features

- Pix checkout with QR code + Copy/Paste code
- Automatic payment confirmation via webhook
- Automatic status polling on checkout page
- Safety-net sync command (`pix:sync`) for pending transactions
- Pix transaction details on payment/order detail screen
- `BRL` currency only

## Requirements

- Botble CMS (minimum core: `7.3.0`)
- `botble/payment` plugin must be active
- OpenPix / Woovi account with AppID

## Installation

1. Place the plugin under `platform/plugins/pix`.
2. Activate the plugin from Admin panel.
3. Run migrations if needed:

```bash
php artisan migrate
```

4. Clear cache:

```bash
php artisan optimize:clear
```

## Admin Settings

Path: `Admin -> Payments -> Payment methods -> Pix`

Available fields:

- `OpenPix / Woovi AppID`
- `OpenPix Sandbox` (`Yes/No`)
- `OpenPix Webhook Authorization` (optional)
- `Charge expiration (minutes)` (default: `30`)
- `Checkout page image` (optional)
- `Available countries`

Notes:

- Method name/description fields come from Payment core settings.
- At least `OpenPix AppID` is required to enable checkout usage.

## Webhook

OpenPix webhook URL:

```text
/payment/pix/webhook/openpix
```

Example:

```text
https://your-domain.com/payment/pix/webhook/openpix
```

If `OpenPix Webhook Authorization` is set, incoming webhook requests must match the `Authorization` header value (both plain value and `Bearer <token>` are accepted).

## Cron (Recommended)

To re-check pending transactions safely:

```bash
php artisan pix:sync --limit=200
```

Crontab example:

```cron
*/5 * * * * php /path/to/artisan pix:sync --limit=200
```

## Technical Flow

1. Customer selects Pix at checkout.
2. Plugin creates a charge on OpenPix.
3. A record is created in `pix_transactions`.
4. Customer is redirected to `payment/pix/checkout/{token}`.
5. Status becomes `completed` via webhook and/or polling.
6. Payment is finalized in Botble through `PAYMENT_ACTION_PAYMENT_PROCESSED`.

## Important Routes

- `GET /payment/pix/checkout/{token}`
- `GET /payment/pix/status/{token}`
- `POST /payment/pix/webhook/openpix`

Note: Legacy EFI routes may still exist in code for backward compatibility, but they are not used by the active settings/form flow.

## Database

Main table:

- `pix_transactions`

Core columns:

- `token`, `provider`, `provider_reference`
- `amount`, `currency`
- `order_ids`, `checkout_token`
- `status`, `brcode`, `qr_image`
- `expires_at`, `paid_at`, `metadata`

## Troubleshooting

- Pix method does not appear at checkout:
  - Is Pix enabled?
  - Is `OpenPix AppID` configured?
  - Is order currency `BRL`?

- Payment completed but status does not update:
  - Is webhook URL configured correctly?
  - If Authorization is enabled, is the token correct?
  - Is `pix:sync` cron running?

- Logo/image changes not visible:
  - Run `php artisan optimize:clear`
  - Hard refresh browser (`Ctrl+F5`)

## Development Notes

- PHP syntax checks:

```bash
php -l platform/plugins/pix/src/Forms/PixPaymentMethodForm.php
php -l platform/plugins/pix/src/Services/Gateways/PixPaymentService.php
php -l platform/plugins/pix/src/Http/Controllers/PixController.php
```

- Translation files:
  - `platform/plugins/pix/resources/lang/en/pix.php`
  - `platform/plugins/pix/resources/lang/tr/pix.php`
  - `platform/plugins/pix/resources/lang/pt_BR/pix.php`

