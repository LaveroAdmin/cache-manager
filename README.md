# Cache & System Optimizer for LaveroAdmin

Clear and warm Laravel caches, flush OPcache, and create `storage:link` from the admin panel without SSH access.

## Requirements

- PHP >= 8.1
- `laveroadmin/laveroadmin`: `^1.0`

## Installation

```bash
composer require laveroadmin/cache-manager
php artisan admin:import cache-manager
```

## Features

- Clear application, config, route, and view caches (`optimize:clear`, `cache:clear`, `config:clear`, `route:clear`, `view:clear`)
- Warm config, route, and view caches (`config:cache`, `route:cache`, `view:cache`)
- Create `public/storage` symlink (`storage:link`) without SSH
- Inspect and reset PHP OPcache (`opcache_reset()`)
- Full English and Russian localization

## License

The MIT License (MIT). See [LICENSE](LICENSE).
