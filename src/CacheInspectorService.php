<?php

namespace LaveroAdmin\Admin\CacheManager;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

class CacheInspectorService
{
    protected const SENSITIVE_KEY_FRAGMENTS = [
        'password',
        'passwd',
        'pwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'cvv',
        'cvc',
        'credit_card',
        'card_number',
        'private_key',
        'salt',
        'app_key',
    ];

    /**
     * Collect full cache and system diagnostics.
     */
    public function getDiagnostics(?string $activeStore = null): array
    {
        $defaultStore = (string) config('cache.default', 'file');
        $store = $activeStore && $this->storeExists($activeStore) ? $activeStore : $defaultStore;

        return [
            'active_store'   => $store,
            'default_store'  => $defaultStore,
            'cache_driver'   => (string) config("cache.stores.{$store}.driver", $store),
            'cache_prefix'   => (string) config('cache.prefix', ''),
            'session_driver' => (string) config('session.driver', 'file'),
            'queue_driver'   => (string) config('queue.default', 'sync'),
            'opcache'        => $this->getOpcacheStats(),
            'artifacts'      => $this->getArtifacts(),
            'stores'         => $this->getStores($defaultStore),
            'views_stats'    => $this->getCompiledViewsStats(),
            'storage_link'   => $this->getStorageLinkStatus(),
        ];
    }

    /**
     * Check whether a store name is configured.
     */
    public function storeExists(string $store): bool
    {
        $stores = config('cache.stores', []);

        return is_array($stores) && array_key_exists($store, $stores);
    }

    /**
     * Get configured cache stores summary.
     */
    public function getStores(string $defaultStore): array
    {
        $stores = (array) config('cache.stores', []);
        $result = [];

        foreach ($stores as $name => $cfg) {
            $driver = (string) ($cfg['driver'] ?? 'unknown');
            $details = match ($driver) {
                'file'     => (string) ($cfg['path'] ?? storage_path('framework/cache/data')),
                'database' => trim(((string) ($cfg['connection'] ?? config('database.default'))).'.'.((string) ($cfg['table'] ?? 'cache')), '.'),
                'redis'    => 'connection: '.((string) ($cfg['connection'] ?? 'default')),
                default    => $driver,
            };

            $result[] = [
                'name'       => (string) $name,
                'driver'     => $driver,
                'is_default' => $name === $defaultStore,
                'browsable'  => in_array($driver, ['file', 'database', 'redis'], true),
                'details'    => $details,
            ];
        }

        return $result;
    }

    /**
     * Inspect PHP OPcache statistics and configuration.
     */
    public function getOpcacheStats(): array
    {
        if (!function_exists('opcache_get_status')) {
            return ['available' => false, 'enabled' => false];
        }

        $status = @opcache_get_status(false);
        if (!is_array($status) || empty($status['opcache_enabled'])) {
            return ['available' => true, 'enabled' => false];
        }

        $mem = $status['memory_usage'] ?? [];
        $stats = $status['opcache_statistics'] ?? [];
        $cfg = function_exists('opcache_get_configuration') ? (@opcache_get_configuration() ?: []) : [];
        $directives = $cfg['directives'] ?? [];

        $used = (int) ($mem['used_memory'] ?? 0);
        $free = (int) ($mem['free_memory'] ?? 0);
        $wasted = (int) ($mem['wasted_memory'] ?? 0);
        $total = max(1, $used + $free + $wasted);

        $hits = (int) ($stats['hits'] ?? 0);
        $misses = (int) ($stats['misses'] ?? 0);
        $hitRate = ($hits + $misses) > 0 ? round(($hits / ($hits + $misses)) * 100, 1) : 100.0;

        $jit = $status['jit'] ?? [];

        return [
            'available'           => true,
            'enabled'             => true,
            'used_mb'             => round($used / 1048576, 2),
            'free_mb'             => round($free / 1048576, 2),
            'wasted_mb'           => round($wasted / 1048576, 2),
            'total_mb'            => round($total / 1048576, 2),
            'memory_percent'      => round(($used / $total) * 100, 1),
            'hits'                => $hits,
            'misses'              => $misses,
            'hit_rate'            => $hitRate,
            'cached_scripts'      => (int) ($stats['num_cached_scripts'] ?? 0),
            'max_scripts'         => (int) ($stats['max_accelerated_files'] ?? 0),
            'validate_timestamps' => (bool) ($directives['opcache.validate_timestamps'] ?? false),
            'revalidate_freq'     => (int) ($directives['opcache.revalidate_freq'] ?? 0),
            'jit_enabled'         => !empty($jit['enabled']),
        ];
    }

    /**
     * Inspect Laravel bootstrap cache files and compiled artifacts.
     */
    public function getArtifacts(): array
    {
        $items = [
            ['key' => 'config', 'label' => 'Config Cache', 'path' => app()->getCachedConfigPath()],
            ['key' => 'routes', 'label' => 'Routes Cache', 'path' => app()->getCachedRoutesPath()],
            ['key' => 'events', 'label' => 'Events Cache', 'path' => app()->getCachedEventsPath()],
            ['key' => 'packages', 'label' => 'Packages Manifest', 'path' => app()->getCachedPackagesPath()],
            ['key' => 'services', 'label' => 'Services Manifest', 'path' => app()->getCachedServicesPath()],
        ];

        $result = [];
        foreach ($items as $item) {
            $exists = is_file($item['path']);
            $result[] = [
                'key'      => $item['key'],
                'label'    => $item['label'],
                'path'     => str_replace(base_path().DIRECTORY_SEPARATOR, '', $item['path']),
                'exists'   => $exists,
                'size'     => $exists ? $this->formatBytes((int) filesize($item['path'])) : '—',
                'modified' => $exists ? date('Y-m-d H:i:s', (int) filemtime($item['path'])) : '—',
            ];
        }

        return $result;
    }

    /**
     * Count compiled Blade view files and size.
     */
    public function getCompiledViewsStats(): array
    {
        $path = config('view.compiled', storage_path('framework/views'));
        if (!is_string($path) || !is_dir($path)) {
            return ['count' => 0, 'size' => '0 B', 'path' => (string) $path];
        }

        $count = 0;
        $bytes = 0;
        foreach (glob($path.DIRECTORY_SEPARATOR.'*.php') ?: [] as $file) {
            if (is_file($file)) {
                $count++;
                $bytes += (int) filesize($file);
            }
        }

        return [
            'count' => $count,
            'size'  => $this->formatBytes($bytes),
            'path'  => str_replace(base_path().DIRECTORY_SEPARATOR, '', $path),
        ];
    }

    /**
     * Check public/storage symlink status.
     */
    public function getStorageLinkStatus(): array
    {
        $link = public_path('storage');
        $isLink = is_link($link);
        $isDir = is_dir($link);

        return [
            'exists' => $isLink || $isDir,
            'is_link' => $isLink,
            'target' => $isLink ? (@readlink($link) ?: '') : '',
        ];
    }

    /**
     * Browse cached entries for supported drivers (file, database, redis).
     */
    public function browseKeys(?string $store = null, string $search = '', string $statusFilter = 'all', int $limit = 100): array
    {
        $store = $store ?: (string) config('cache.default', 'file');
        if (!$this->storeExists($store)) {
            return ['supported' => false, 'driver' => 'unknown', 'items' => [], 'stats' => ['total' => 0, 'expired' => 0, 'size' => '0 B']];
        }

        $driver = (string) config("cache.stores.{$store}.driver");
        $limit = max(1, min(250, $limit));

        return match ($driver) {
            'file'     => $this->browseFileStore($store, $search, $statusFilter, $limit),
            'database' => $this->browseDatabaseStore($store, $search, $statusFilter, $limit),
            'redis'    => $this->browseRedisStore($store, $search, $limit),
            default    => [
                'supported' => false,
                'driver'    => $driver,
                'items'     => [],
                'stats'     => ['total' => 0, 'expired' => 0, 'size' => '0 B'],
            ],
        };
    }

    /**
     * Scan Laravel file cache directory safely.
     */
    protected function browseFileStore(string $store, string $search, string $statusFilter, int $limit): array
    {
        $basePath = (string) config("cache.stores.{$store}.path", storage_path('framework/cache/data'));
        if (!is_dir($basePath)) {
            return ['supported' => true, 'driver' => 'file', 'items' => [], 'stats' => ['total' => 0, 'expired' => 0, 'size' => '0 B']];
        }

        $now = time();
        $total = 0;
        $expiredCount = 0;
        $totalBytes = 0;
        $items = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $filePath = $file->getPathname();
            $relative = ltrim(str_replace($basePath, '', $filePath), DIRECTORY_SEPARATOR.'\\/');
            $relative = str_replace('\\', '/', $relative);
            $size = (int) $file->getSize();
            $total++;
            $totalBytes += $size;

            $handle = @fopen($filePath, 'rb');
            $header = $handle ? (string) @fread($handle, 10) : '';
            if ($handle) {
                @fclose($handle);
            }

            $exp = ctype_digit($header) ? (int) $header : 0;
            $isForever = $exp >= 9999999999;
            $isExpired = !$isForever && $exp > 0 && $exp <= $now;

            if ($isExpired) {
                $expiredCount++;
            }

            if ($statusFilter === 'active' && $isExpired) {
                continue;
            }
            if ($statusFilter === 'expired' && !$isExpired) {
                continue;
            }
            if ($search !== '' && !str_contains(strtolower($relative), strtolower($search))) {
                continue;
            }

            if (count($items) < $limit) {
                $rawContent = $size <= 65536 ? (@file_get_contents($filePath) ?: '') : '';
                $payload = strlen($rawContent) > 10 ? substr($rawContent, 10) : '';
                $preview = $payload !== '' ? $this->buildPreview($this->safeUnserialize($payload)) : '(large payload: '.$this->formatBytes($size).')';

                $items[] = [
                    'id'         => $relative,
                    'key'        => $relative,
                    'is_hashed'  => true,
                    'type'       => 'file',
                    'size'       => $this->formatBytes($size),
                    'size_bytes' => $size,
                    'expires_at' => $isForever ? 'Forever' : ($exp > 0 ? date('Y-m-d H:i:s', $exp) : '—'),
                    'ttl'        => $isForever ? -1 : max(0, $exp - $now),
                    'expired'    => $isExpired,
                    'preview'    => $preview,
                ];
            }
        }

        return [
            'supported' => true,
            'driver'    => 'file',
            'items'     => $items,
            'stats'     => [
                'total'   => $total,
                'expired' => $expiredCount,
                'size'    => $this->formatBytes($totalBytes),
            ],
        ];
    }

    /**
     * Browse Laravel database cache table.
     */
    protected function browseDatabaseStore(string $store, string $search, string $statusFilter, int $limit): array
    {
        $table = (string) config("cache.stores.{$store}.table", 'cache');
        $connection = config("cache.stores.{$store}.connection");

        if (!Schema::connection($connection)->hasTable($table)) {
            return ['supported' => false, 'driver' => 'database', 'items' => [], 'stats' => ['total' => 0, 'expired' => 0, 'size' => '0 B']];
        }

        $now = time();
        $baseQuery = DB::connection($connection)->table($table);
        $total = (clone $baseQuery)->count();
        $expiredCount = (clone $baseQuery)->where('expiration', '<=', $now)->count();

        $query = clone $baseQuery;
        if ($search !== '') {
            $query->where('key', 'like', '%'.$search.'%');
        }
        if ($statusFilter === 'active') {
            $query->where('expiration', '>', $now);
        } elseif ($statusFilter === 'expired') {
            $query->where('expiration', '<=', $now);
        }

        $rows = $query->orderByDesc('expiration')->limit($limit)->get();
        $items = [];
        $totalBytes = 0;

        foreach ($rows as $row) {
            $rawVal = (string) ($row->value ?? '');
            $size = strlen($rawVal);
            $totalBytes += $size;
            $exp = (int) ($row->expiration ?? 0);
            $isForever = $exp >= 9999999999;
            $isExpired = !$isForever && $exp <= $now;

            $decoded = $this->safeUnserialize($rawVal);
            if ($decoded === $rawVal && base64_decode($rawVal, true) !== false) {
                $decoded = $this->safeUnserialize((string) base64_decode($rawVal, true));
            }

            $items[] = [
                'id'         => (string) $row->key,
                'key'        => (string) $row->key,
                'is_hashed'  => false,
                'type'       => get_debug_type($decoded),
                'size'       => $this->formatBytes($size),
                'size_bytes' => $size,
                'expires_at' => $isForever ? 'Forever' : date('Y-m-d H:i:s', $exp),
                'ttl'        => $isForever ? -1 : max(0, $exp - $now),
                'expired'    => $isExpired,
                'preview'    => $this->buildPreview($decoded),
            ];
        }

        return [
            'supported' => true,
            'driver'    => 'database',
            'items'     => $items,
            'stats'     => [
                'total'   => $total,
                'expired' => $expiredCount,
                'size'    => $this->formatBytes($totalBytes),
            ],
        ];
    }

    /**
     * Browse Redis cache store safely using cursor SCAN.
     */
    protected function browseRedisStore(string $store, string $search, int $limit): array
    {
        $connectionName = (string) config("cache.stores.{$store}.connection", 'default');

        try {
            $redis = Redis::connection($connectionName);
            $prefix = (string) config('database.redis.options.prefix', '');
            $cachePrefix = (string) config('cache.prefix', '');
            $pattern = $search !== '' ? '*'.$search.'*' : ($cachePrefix !== '' ? $cachePrefix.'*' : '*');

            $keys = [];
            $cursor = null;
            $iterations = 0;

            do {
                $scanResult = $redis->scan($cursor, ['match' => $pattern, 'count' => 100]);
                if ($scanResult === false) {
                    break;
                }
                if (is_array($scanResult) && count($scanResult) === 2 && is_array($scanResult[1])) {
                    $cursor = $scanResult[0];
                    $batch = $scanResult[1];
                } else {
                    $batch = is_array($scanResult) ? $scanResult : [];
                }

                foreach ($batch as $key) {
                    $keys[] = (string) $key;
                    if (count($keys) >= $limit) {
                        break 2;
                    }
                }
                $iterations++;
            } while ($cursor && $cursor !== '0' && $iterations < 20);

            $items = [];
            $totalBytes = 0;

            foreach ($keys as $fullKey) {
                $unprefixed = $prefix !== '' && str_starts_with($fullKey, $prefix)
                    ? substr($fullKey, strlen($prefix))
                    : $fullKey;

                $ttl = (int) $redis->ttl($unprefixed);
                $raw = $redis->get($unprefixed);
                $size = is_string($raw) ? strlen($raw) : 0;
                $totalBytes += $size;
                $decoded = is_string($raw) ? $this->safeUnserialize($raw) : $raw;

                $items[] = [
                    'id'         => $unprefixed,
                    'key'        => $unprefixed,
                    'is_hashed'  => false,
                    'type'       => get_debug_type($decoded),
                    'size'       => $this->formatBytes($size),
                    'size_bytes' => $size,
                    'expires_at' => $ttl < 0 ? 'Forever' : date('Y-m-d H:i:s', time() + $ttl),
                    'ttl'        => $ttl,
                    'expired'    => false,
                    'preview'    => $this->buildPreview($decoded),
                ];
            }

            return [
                'supported' => true,
                'driver'    => 'redis',
                'items'     => $items,
                'stats'     => [
                    'total'   => count($items),
                    'expired' => 0,
                    'size'    => $this->formatBytes($totalBytes),
                ],
            ];
        } catch (Throwable $e) {
            return [
                'supported' => false,
                'driver'    => 'redis',
                'error'     => $e->getMessage(),
                'items'     => [],
                'stats'     => ['total' => 0, 'expired' => 0, 'size' => '0 B'],
            ];
        }
    }

    /**
     * Inspect a cache entry by key (works on any driver) or file hash (file driver).
     */
    public function inspectEntry(string $key, ?string $store = null, bool $isHashed = false): array
    {
        $store = $store && $this->storeExists($store) ? $store : (string) config('cache.default', 'file');
        $driver = (string) config("cache.stores.{$store}.driver");

        if ($isHashed && $driver === 'file') {
            return $this->inspectFileByRelativePath($store, $key);
        }

        // For database/redis browser rows, key may include cache prefix — strip prefix if using Cache::store()
        $prefix = (string) config('cache.prefix', '');
        $lookupKey = $key;
        $repo = Cache::store($store);
        $exists = $repo->has($lookupKey);

        if (!$exists && $prefix !== '' && str_starts_with($key, $prefix)) {
            $stripped = ltrim(substr($key, strlen($prefix)), ':');
            if ($stripped !== '' && $repo->has($stripped)) {
                $lookupKey = $stripped;
                $exists = true;
            }
        }

        if (!$exists) {
            return ['found' => false, 'key' => $key, 'store' => $store];
        }

        $value = $repo->get($lookupKey);
        $sanitized = $this->sanitizeValue($lookupKey, $value);
        $json = $this->encodeDisplayValue($sanitized);

        return [
            'found'     => true,
            'key'       => $lookupKey,
            'store'     => $store,
            'type'      => get_debug_type($value),
            'size'      => $this->formatBytes(strlen($json)),
            'value'     => $json,
            'editable'  => !$this->isSensitiveKey($lookupKey) && !is_object($value),
        ];
    }

    /**
     * Inspect a file-cache entry by relative path inside the file store root.
     */
    protected function inspectFileByRelativePath(string $store, string $relativePath): array
    {
        $baseDir = realpath((string) config("cache.stores.{$store}.path", storage_path('framework/cache/data')));
        $target = $baseDir ? realpath($baseDir.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath)) : false;

        if (!$baseDir || !$target || !str_starts_with($target, $baseDir.DIRECTORY_SEPARATOR) || !is_file($target)) {
            return ['found' => false, 'key' => $relativePath, 'store' => $store];
        }

        $raw = @file_get_contents($target) ?: '';
        $exp = strlen($raw) >= 10 && ctype_digit(substr($raw, 0, 10)) ? (int) substr($raw, 0, 10) : 0;
        $payload = strlen($raw) > 10 ? substr($raw, 10) : '';
        $decoded = $this->safeUnserialize($payload);
        $sanitized = $this->sanitizeValue($relativePath, $decoded);

        return [
            'found'      => true,
            'key'        => $relativePath,
            'store'      => $store,
            'type'       => get_debug_type($decoded),
            'size'       => $this->formatBytes(strlen($raw)),
            'expires_at' => $exp >= 9999999999 ? 'Forever' : ($exp > 0 ? date('Y-m-d H:i:s', $exp) : '—'),
            'value'      => $this->encodeDisplayValue($sanitized),
            'editable'   => false,
        ];
    }

    /**
     * Store or update a cache key.
     */
    public function putEntry(string $key, string $rawValue, ?int $ttlSeconds = null, ?string $store = null, bool $asJson = false): void
    {
        $store = $store && $this->storeExists($store) ? $store : (string) config('cache.default', 'file');
        $value = $rawValue;

        if ($asJson) {
            $value = json_decode($rawValue, true, 512, JSON_THROW_ON_ERROR);
        }

        $repo = Cache::store($store);
        if ($ttlSeconds === null || $ttlSeconds <= 0) {
            $repo->forever($key, $value);
        } else {
            $repo->put($key, $value, $ttlSeconds);
        }
    }

    /**
     * Delete a single cache key or hashed file entry.
     */
    public function forgetEntry(string $key, ?string $store = null, bool $isHashed = false): bool
    {
        $store = $store && $this->storeExists($store) ? $store : (string) config('cache.default', 'file');
        $driver = (string) config("cache.stores.{$store}.driver");

        if ($isHashed && $driver === 'file') {
            $baseDir = realpath((string) config("cache.stores.{$store}.path", storage_path('framework/cache/data')));
            $target = $baseDir ? realpath($baseDir.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $key)) : false;

            if ($baseDir && $target && str_starts_with($target, $baseDir.DIRECTORY_SEPARATOR) && is_file($target)) {
                return @unlink($target);
            }

            return false;
        }

        $prefix = (string) config('cache.prefix', '');
        $repo = Cache::store($store);
        if ($repo->forget($key)) {
            return true;
        }

        if ($prefix !== '' && str_starts_with($key, $prefix)) {
            $stripped = ltrim(substr($key, strlen($prefix)), ':');
            if ($stripped !== '' && $repo->forget($stripped)) {
                return true;
            }
        }

        if ($driver === 'database') {
            $table = (string) config("cache.stores.{$store}.table", 'cache');
            $connection = config("cache.stores.{$store}.connection");
            return DB::connection($connection)->table($table)->where('key', $key)->delete() > 0;
        }

        return false;
    }

    /**
     * Prune only expired entries on file/database stores without flushing active cache.
     */
    public function pruneExpired(?string $store = null): array
    {
        $store = $store && $this->storeExists($store) ? $store : (string) config('cache.default', 'file');
        $driver = (string) config("cache.stores.{$store}.driver");
        $now = time();
        $deleted = 0;

        if ($driver === 'database') {
            $table = (string) config("cache.stores.{$store}.table", 'cache');
            $connection = config("cache.stores.{$store}.connection");
            if (Schema::connection($connection)->hasTable($table)) {
                $deleted = DB::connection($connection)->table($table)->where('expiration', '<=', $now)->delete();
            }

            return ['driver' => 'database', 'deleted' => $deleted];
        }

        if ($driver === 'file') {
            $basePath = (string) config("cache.stores.{$store}.path", storage_path('framework/cache/data'));
            if (is_dir($basePath)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($basePath, RecursiveDirectoryIterator::SKIP_DOTS)
                );

                foreach ($iterator as $file) {
                    if (!$file->isFile()) {
                        continue;
                    }
                    $path = $file->getPathname();
                    $handle = @fopen($path, 'rb');
                    $header = $handle ? (string) @fread($handle, 10) : '';
                    if ($handle) {
                        @fclose($handle);
                    }
                    $exp = ctype_digit($header) ? (int) $header : 0;
                    if ($exp > 0 && $exp < 9999999999 && $exp <= $now && @unlink($path)) {
                        $deleted++;
                    }
                }
            }

            return ['driver' => 'file', 'deleted' => $deleted];
        }

        return ['driver' => $driver, 'deleted' => 0, 'note' => 'Automatic TTL expiration handled by driver.'];
    }

    /**
     * Run a write-read-delete roundtrip health check on a cache store.
     */
    public function runSelfTest(?string $store = null): array
    {
        $store = $store && $this->storeExists($store) ? $store : (string) config('cache.default', 'file');
        $repo = Cache::store($store);
        $testKey = 'lavero_cache_selftest_'.bin2hex(random_bytes(6));
        $expected = ['ok' => true, 'ts' => microtime(true)];

        $start = microtime(true);
        $repo->put($testKey, $expected, 60);
        $actual = $repo->get($testKey);
        $forgotten = $repo->forget($testKey);
        $elapsedMs = round((microtime(true) - $start) * 1000, 2);

        $passed = is_array($actual) && ($actual['ok'] ?? false) === true && $forgotten;

        return [
            'passed'     => $passed,
            'store'      => $store,
            'driver'     => (string) config("cache.stores.{$store}.driver"),
            'latency_ms' => $elapsedMs,
        ];
    }

    protected function safeUnserialize(string $raw): mixed
    {
        if ($raw === '') {
            return '';
        }

        if (is_numeric($raw)) {
            return str_contains($raw, '.') ? (float) $raw : (int) $raw;
        }

        $unserialized = @unserialize($raw, ['allowed_classes' => false]);
        if ($unserialized !== false || $raw === 'b:0;') {
            return $unserialized;
        }

        return $raw;
    }

    protected function isSensitiveKey(string $key): bool
    {
        $lower = strtolower($key);
        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                return true;
            }
        }

        return false;
    }

    protected function sanitizeValue(string $key, mixed $value): mixed
    {
        if ($this->isSensitiveKey($key)) {
            return '[REDACTED]';
        }

        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $this->sanitizeValue((string) $k, $v);
            }

            return $out;
        }

        if (is_object($value)) {
            $vars = get_object_vars($value);
            return [
                '__class' => get_class($value),
                'data'    => $this->sanitizeValue('', $vars),
            ];
        }

        return $value;
    }

    protected function buildPreview(mixed $value): string
    {
        $sanitized = $this->sanitizeValue('', $value);
        $text = is_scalar($sanitized) || $sanitized === null
            ? (is_bool($sanitized) ? ($sanitized ? 'true' : 'false') : (string) ($sanitized ?? 'null'))
            : (json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_strlen($text) > 90 ? mb_substr($text, 0, 87).'...' : $text;
    }

    protected function encodeDisplayValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return 'null';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / 1048576, 2).' MB';
    }
}
