<?php

namespace LaveroAdmin\Admin\CacheManager;

use Illuminate\Support\ServiceProvider;

class CacheManagerServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the Cache Manager extension services.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'lavero-admin-cache');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'lavero-admin-cache');

        $this->registerPublishing();

        CacheManager::boot();
    }

    /**
     * Register publishable resources for safe customization.
     *
     * @return void
     */
    protected function registerPublishing(): void
    {
        $langPath = function_exists('lang_path')
            ? lang_path('vendor/lavero-admin-cache')
            : resource_path('lang/vendor/lavero-admin-cache');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/lavero-admin-cache'),
        ], 'lavero-admin-cache-manager-views');

        $this->publishes([
            __DIR__ . '/../resources/lang' => $langPath,
        ], 'lavero-admin-cache-manager-lang');
    }
}
