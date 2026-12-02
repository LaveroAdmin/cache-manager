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
            $router->get('cache-manager/keys', 'LaveroAdmin\Admin\CacheManager\CacheController@keys')->name('cache-manager.keys');
            $router->get('cache-manager/inspect', 'LaveroAdmin\Admin\CacheManager\CacheController@inspect')->name('cache-manager.inspect');
            $router->post('cache-manager/put', 'LaveroAdmin\Admin\CacheManager\CacheController@put')->name('cache-manager.put');
            $router->post('cache-manager/forget', 'LaveroAdmin\Admin\CacheManager\CacheController@forget')->name('cache-manager.forget');
            $router->post('cache-manager/test', 'LaveroAdmin\Admin\CacheManager\CacheController@test')->name('cache-manager.test');
        });

        Admin::extend('cache-manager', __CLASS__);
    }

    public static function import(): void
    {
        parent::createMenu('Cache Manager', 'cache-manager', 'icon-bolt');
        parent::createPermission('Cache Manager', 'ext.cache-manager', 'cache-manager*');
    }
}
