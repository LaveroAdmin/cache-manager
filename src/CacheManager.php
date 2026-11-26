<?php

namespace LaveroAdmin\Admin\CacheManager;

use Illuminate\Routing\Router;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Extension;

class CacheManager extends Extension
{
    public static function boot(): void
    {
        parent::routes(function (Router $router) {
            $router->get('cache-manager', 'LaveroAdmin\Admin\CacheManager\CacheController@index')->name('cache-manager.index');
            $router->post('cache-manager/run', 'LaveroAdmin\Admin\CacheManager\CacheController@run')->name('cache-manager.run');
        });

        Admin::extend('cache-manager', __CLASS__);
    }

    public static function import(): void
    {
        parent::createMenu('Cache Manager', 'cache-manager', 'icon-bolt');
        parent::createPermission('Cache Manager', 'ext.cache-manager', 'cache-manager*');
    }
}
