<?php

namespace Botble\PIX\Providers;

use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\PIX\Console\Commands\SyncPixPaymentsCommand;
use Illuminate\Support\ServiceProvider;

class PixServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        $this->commands([
            SyncPixPaymentsCommand::class,
        ]);
    }

    public function boot(): void
    {
        if (! is_plugin_active('payment')) {
            return;
        }

        $this->setNamespace('plugins/pix')
            ->loadHelpers()
            ->loadRoutes()
            ->loadAndPublishTranslations()
            ->loadAndPublishViews()
            ->publishAssets();

        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        $this->app->register(HookServiceProvider::class);
    }
}
