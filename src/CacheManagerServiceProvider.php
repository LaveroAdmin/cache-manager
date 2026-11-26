<?php

namespace LaveroAdmin\Admin\CacheManager;

use Illuminate\Support\ServiceProvider;

class CacheManagerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'lavero-admin-cache');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'lavero-admin-cache');
        CacheManager::boot();
    }
}
