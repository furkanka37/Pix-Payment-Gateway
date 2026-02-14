<?php

use Botble\PIX\Http\Controllers\PixController;
use Botble\Theme\Facades\Theme;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// Webhooks (no theme needed)
Route::prefix('payment/pix')
    ->name('payments.pix.')
    ->group(function (): void {
        Route::post('webhook/openpix', [PixController::class, 'openpixWebhook'])
            ->withoutMiddleware([VerifyCsrfToken::class])
            ->name('webhook.openpix');

        // Efí may append /pix automatically; accept both.
        Route::post('webhook/efi', [PixController::class, 'efiWebhook'])
            ->withoutMiddleware([VerifyCsrfToken::class])
            ->name('webhook.efi');

        Route::post('webhook/efi/pix', [PixController::class, 'efiWebhook'])
            ->withoutMiddleware([VerifyCsrfToken::class]);

        // Backward-compat: single webhook endpoint
        Route::post('webhook', [PixController::class, 'openpixWebhook'])
            ->withoutMiddleware([VerifyCsrfToken::class]);
    });

// Customer pages
Theme::registerRoutes(function (): void {
    Route::prefix('payment/pix')
        ->name('payments.pix.')
        ->group(function (): void {
            Route::get('checkout/{token}', [PixController::class, 'checkout'])->name('checkout');
            Route::get('status/{token}', [PixController::class, 'status'])->name('status');
        });
});
