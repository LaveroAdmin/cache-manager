# Cache & System Optimizer for LaveroAdmin

Explore and edit Laravel cache keys, inspect OPcache and compiled artifacts, prune expired cache entries, run store self-tests, and execute Artisan optimization commands without SSH access.

## Requirements

- PHP >= 8.1
- `laveroadmin/laveroadmin`: `^1.0`

## Installation

```bash
composer require laveroadmin/cache-manager
php artisan admin:import cache-manager
```

## Features

- **Cache Explorer & Key Manager**:
  - Browse, search, and filter active vs. expired entries in `file`, `database`, and `redis` (cursor `SCAN`) stores
  - Inspect, create, update (raw string or JSON with custom TTL), and delete keys on any configured Laravel cache store
  - Automatic redaction of sensitive keys (`password`, `token`, `secret`, `api_key`, etc.) and safe `allowed_classes => false` deserialization
  - Prune only expired entries on `file` and `database` stores without flushing active cache
- **Diagnostics & Multi-Store View**:
  - Live self-test (`put` / `get` / `forget` roundtrip with latency measurement in ms)
  - Inspect `bootstrap/cache/*` files (config, routes, events, packages, services), compiled Blade views count/size, and `public/storage` symlink status
  - Deep PHP OPcache metrics (memory progress bar, hit rate, cached scripts, `validate_timestamps`, `revalidate_freq`, JIT)
  - View all configured cache stores (`config('cache.stores')`) and switch between them
- **Optimization & Maintenance Commands**:
  - One-click `optimize` / `optimize:clear`, `config`, `route`, `view`, `event` cache/clear, `storage:link`, `opcache_reset()`, `cache:clear`, and per-store `flush()` (with confirmation prompts)
- **Shared-Hosting Friendly**: Runs natively in PHP without `proc_open` or `exec`
- **Full Localization**: English and Russian (`en` / `ru`)

## License

The MIT License (MIT). See [LICENSE](LICENSE).
