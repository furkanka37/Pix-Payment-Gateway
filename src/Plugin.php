<?php

namespace Botble\PIX;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;
use Botble\Setting\Facades\Setting;

class Plugin extends PluginOperationAbstract
{
    public static function remove(): void
    {
        Setting::delete([
            'payment_pix_name',
            'payment_pix_description',

            'payment_pix_provider',

            'payment_pix_openpix_app_id',
            'payment_pix_openpix_sandbox',
            'payment_pix_openpix_webhook_authorization',
            'payment_pix_checkout_image',
            'payment_pix_checkout_promo_image',
            'payment_pix_show_checkout_logo',
            'payment_pix_show_checkout_provider_token',
            'payment_pix_show_checkout_expires_at',
            'payment_pix_show_checkout_promo_image',

            'payment_pix_efi_client_id',
            'payment_pix_efi_client_secret',
            'payment_pix_efi_pix_key',
            'payment_pix_efi_sandbox',
            'payment_pix_efi_certificate_path',
            'payment_pix_efi_certificate_password',
            'payment_pix_efi_private_key_path',
            'payment_pix_efi_private_key_passphrase',
            'payment_pix_efi_webhook_hmac',
            'payment_pix_efi_webhook_allowed_ips',

            'payment_pix_expiration_minutes',

            'payment_pix_status',
            'payment_pix_fee',
            'payment_pix_countries',
        ]);
    }
}
