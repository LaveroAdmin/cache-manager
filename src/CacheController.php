<?php

namespace LaveroAdmin\Admin\CacheManager;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;
use Throwable;

class CacheController extends Controller
{
    public function __construct(protected CacheInspectorService $inspector)
    {
    }

    public function index(Request $request): Content
    {
        return Admin::content(function (Content $content) use ($request) {
            $content->header(trans('lavero-admin-cache::cache.title'));
            $content->description(trans('lavero-admin-cache::cache.description'));

            $store = $request->input('store');
            $diagnostics = $this->inspector->getDiagnostics(is_string($store) ? $store : null);
            $browse = $this->inspector->browseKeys($diagnostics['active_store']);

            $content->body(view('lavero-admin-cache::index', compact('diagnostics', 'browse'))->render());
        });
    }

    public function run(Request $request): JsonResponse
    {
        $action = (string) $request->input('action');
        $store = $request->input('store');
        $storeName = is_string($store) && $this->inspector->storeExists($store)
            ? $store
            : (string) config('cache.default', 'file');

        $allowed = [
            'optimize'       => 'optimize',
            'optimize_clear' => 'optimize:clear',
            'cache_clear'    => 'cache:clear',
            'config_cache'   => 'config:cache',
            'config_clear'   => 'config:clear',
            'route_cache'    => 'route:cache',
            'route_clear'    => 'route:clear',
            'view_cache'     => 'view:cache',
            'view_clear'     => 'view:clear',
            'event_cache'    => 'event:cache',
            'event_clear'    => 'event:clear',
            'storage_link'   => 'storage:link',
        ];

        try {
            if ($action === 'opcache_reset') {
                if (function_exists('opcache_reset')) {
                    @opcache_reset();

                    return response()->json([
                        'status'      => true,
                        'message'     => trans('lavero-admin-cache::cache.opcache_reset_ok'),
                        'output'      => 'opcache_reset() => true',
                        'diagnostics' => $this->inspector->getDiagnostics($storeName),
                    ]);
                }

                return response()->json([
                    'status'  => false,
                    'message' => trans('lavero-admin-cache::cache.opcache_unavailable'),
                    'output'  => '',
                ]);
            }

            if ($action === 'flush_store') {
                Cache::store($storeName)->flush();

                return response()->json([
                    'status'      => true,
                    'message'     => trans('lavero-admin-cache::cache.store_flushed', ['store' => $storeName]),
                    'output'      => "Cache::store('{$storeName}')->flush() => true",
                    'diagnostics' => $this->inspector->getDiagnostics($storeName),
                ]);
            }

            if ($action === 'prune_expired') {
                $res = $this->inspector->pruneExpired($storeName);

                return response()->json([
                    'status'      => true,
                    'message'     => trans('lavero-admin-cache::cache.pruned_ok', ['count' => $res['deleted']]),
                    'output'      => json_encode($res, JSON_UNESCAPED_UNICODE),
                    'diagnostics' => $this->inspector->getDiagnostics($storeName),
                ]);
            }

            if (!isset($allowed[$action])) {
                return response()->json(['status' => false, 'message' => 'Unknown action.', 'output' => ''], 422);
            }

            $params = $action === 'cache_clear' && $storeName !== '' ? ['store' => $storeName] : [];
            Artisan::call($allowed[$action], $params);
            $output = trim(Artisan::output());

            return response()->json([
                'status'      => true,
                'message'     => trans('lavero-admin-cache::cache.action_done', ['cmd' => $allowed[$action]]),
                'output'      => $output ?: 'Done.',
                'diagnostics' => $this->inspector->getDiagnostics($storeName),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
                'output'  => $e->getMessage(),
            ], 500);
        }
    }

    public function keys(Request $request): JsonResponse
    {
        $store = $request->input('store');
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        $limit = (int) $request->input('limit', 100);

        $data = $this->inspector->browseKeys(
            is_string($store) ? $store : null,
            $search,
            $status,
            $limit
        );

        return response()->json(['status' => true, 'data' => $data]);
    }

    public function inspect(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('key', ''));
        if ($key === '') {
            return response()->json(['status' => false, 'message' => trans('lavero-admin-cache::cache.key_required')], 422);
        }

        $store = $request->input('store');
        $isHashed = filter_var($request->input('hashed', false), FILTER_VALIDATE_BOOLEAN);

        $entry = $this->inspector->inspectEntry($key, is_string($store) ? $store : null, $isHashed);

        return response()->json(['status' => $entry['found'], 'data' => $entry]);
    }

    public function put(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('key', ''));
        if ($key === '') {
            return response()->json(['status' => false, 'message' => trans('lavero-admin-cache::cache.key_required')], 422);
        }

        $value = (string) $request->input('value', '');
        $ttl = $request->input('ttl');
        $ttlSeconds = is_numeric($ttl) && (int) $ttl > 0 ? (int) $ttl : null;
        $store = $request->input('store');
        $asJson = filter_var($request->input('as_json', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $this->inspector->putEntry($key, $value, $ttlSeconds, is_string($store) ? $store : null, $asJson);

            return response()->json([
                'status'  => true,
                'message' => trans('lavero-admin-cache::cache.key_saved', ['key' => $key]),
            ]);
        } catch (Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function forget(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('key', ''));
        if ($key === '') {
            return response()->json(['status' => false, 'message' => trans('lavero-admin-cache::cache.key_required')], 422);
        }

        $store = $request->input('store');
        $isHashed = filter_var($request->input('hashed', false), FILTER_VALIDATE_BOOLEAN);

        $deleted = $this->inspector->forgetEntry($key, is_string($store) ? $store : null, $isHashed);

        return response()->json([
            'status'  => $deleted,
            'message' => $deleted
                ? trans('lavero-admin-cache::cache.key_deleted', ['key' => $key])
                : trans('lavero-admin-cache::cache.key_not_found'),
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $store = $request->input('store');

        try {
            $result = $this->inspector->runSelfTest(is_string($store) ? $store : null);

            return response()->json([
                'status'  => $result['passed'],
                'message' => $result['passed']
                    ? trans('lavero-admin-cache::cache.test_passed', ['ms' => $result['latency_ms']])
                    : trans('lavero-admin-cache::cache.test_failed'),
                'data'    => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
