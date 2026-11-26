<?php

namespace LaveroAdmin\Admin\CacheManager;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;

class CacheController extends Controller
{
    public function index(): Content
    {
        return Admin::content(function (Content $content) {
            $content->header(trans('lavero-admin-cache::cache.title'));
            $content->description(trans('lavero-admin-cache::cache.description'));

            $opcacheEnabled = function_exists('opcache_get_status') && @opcache_get_status(false) !== false;
            $opcacheStatus = $opcacheEnabled ? @opcache_get_status(false) : null;

            $info = [
                'cache_driver'    => config('cache.default'),
                'session_driver'  => config('session.driver'),
                'queue_driver'    => config('queue.default'),
                'opcache_enabled' => $opcacheEnabled,
                'opcache_hits'    => $opcacheStatus['opcache_statistics']['hits'] ?? 0,
                'opcache_memory'  => isset($opcacheStatus['memory_usage']['used_memory'])
                    ? round($opcacheStatus['memory_usage']['used_memory'] / 1048576, 2) . ' MB'
                    : '—',
                'config_cached'   => file_exists(app()->getCachedConfigPath()),
                'routes_cached'   => file_exists(app()->getCachedRoutesPath()),
            ];

            $content->body(view('lavero-admin-cache::index', compact('info'))->render());
        });
    }

    public function run(Request $request): JsonResponse
    {
        $action = (string) $request->input('action');
        $allowed = [
            'optimize_clear' => 'optimize:clear',
            'cache_clear'    => 'cache:clear',
            'config_cache'   => 'config:cache',
            'config_clear'   => 'config:clear',
            'route_cache'    => 'route:cache',
            'route_clear'    => 'route:clear',
            'view_cache'     => 'view:cache',
            'view_clear'     => 'view:clear',
            'storage_link'   => 'storage:link',
        ];

        try {
            if ($action === 'opcache_reset') {
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                    return response()->json(['status' => true, 'message' => 'OPcache reset successfully.', 'output' => 'opcache_reset() => true']);
                }
                return response()->json(['status' => false, 'message' => 'OPcache is not available.', 'output' => '']);
            }

            if ($action === 'flush_store') {
                Cache::flush();
                return response()->json(['status' => true, 'message' => 'Application cache flushed.', 'output' => 'Cache::flush() => true']);
            }

            if (!isset($allowed[$action])) {
                return response()->json(['status' => false, 'message' => 'Unknown action.', 'output' => ''], 422);
            }

            Artisan::call($allowed[$action]);
            $output = trim(Artisan::output());

            return response()->json([
                'status'  => true,
                'message' => trans('lavero-admin-cache::cache.action_done', ['cmd' => $allowed[$action]]),
                'output'  => $output ?: 'Done.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
                'output'  => $e->getMessage(),
            ], 500);
        }
    }
}
