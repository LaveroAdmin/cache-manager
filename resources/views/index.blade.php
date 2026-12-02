<style>
    .cm-stat-card {
        border-radius: 10px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .cm-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    }
    .cm-preview-cell {
        max-width: 280px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-family: Consolas, Monaco, "Courier New", monospace;
        font-size: 12px;
    }
    .cm-key-cell {
        max-width: 260px;
        word-break: break-all;
        font-family: Consolas, Monaco, "Courier New", monospace;
        font-size: 12.5px;
    }
    @media (max-width: 767.98px) {
        .cm-toolbar-controls {
            flex-direction: column;
            align-items: stretch !important;
        }
        .cm-toolbar-controls .form-control,
        .cm-toolbar-controls .form-select,
        .cm-toolbar-controls .btn {
            width: 100% !important;
        }
    }
</style>

@php
    $opcache = $diagnostics['opcache'];
    $viewsStats = $diagnostics['views_stats'];
    $storageLink = $diagnostics['storage_link'];
    $activeStore = $diagnostics['active_store'];
@endphp

<!-- Top Toolbar: Active Store + Self-Test -->
<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 cm-toolbar-controls">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-muted">{{ trans('lavero-admin-cache::cache.active_store') }}:</span>
            <select id="cm-store-select" class="form-select form-select-sm" style="width: auto; min-width: 170px;">
                @foreach($diagnostics['stores'] as $s)
                    <option value="{{ $s['name'] }}" @if($s['name'] === $activeStore) selected @endif>
                        {{ $s['name'] }} ({{ $s['driver'] }})@if($s['is_default']) — default @endif
                    </option>
                @endforeach
            </select>
            @if($diagnostics['cache_prefix'] !== '')
                <span class="badge bg-light text-dark border font-monospace">prefix: {{ $diagnostics['cache_prefix'] }}</span>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" id="cm-btn-selftest">
                <i class="icon-check-circle me-1"></i> {{ trans('lavero-admin-cache::cache.self_test') }}
            </button>
            <button type="button" class="btn btn-sm btn-primary" id="cm-btn-new-key">
                <i class="icon-plus me-1"></i> {{ trans('lavero-admin-cache::cache.set_key') }}
            </button>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card cm-stat-card h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">{{ trans('lavero-admin-cache::cache.driver') }}</div>
                <div class="fs-5 fw-bold font-monospace">{{ $diagnostics['cache_driver'] }}</div>
                <div class="small text-muted mt-1">
                    Session: <span class="font-monospace">{{ $diagnostics['session_driver'] }}</span> ·
                    Queue: <span class="font-monospace">{{ $diagnostics['queue_driver'] }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card cm-stat-card h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">{{ trans('lavero-admin-cache::cache.compiled_caches') }}</div>
                <div class="d-flex flex-wrap gap-1 mt-1">
                    @php
                        $configCached = collect($diagnostics['artifacts'])->firstWhere('key', 'config')['exists'] ?? false;
                        $routesCached = collect($diagnostics['artifacts'])->firstWhere('key', 'routes')['exists'] ?? false;
                        $eventsCached = collect($diagnostics['artifacts'])->firstWhere('key', 'events')['exists'] ?? false;
                    @endphp
                    <span class="badge {{ $configCached ? 'bg-success' : 'bg-secondary' }}">Config: {{ $configCached ? 'ON' : 'OFF' }}</span>
                    <span class="badge {{ $routesCached ? 'bg-success' : 'bg-secondary' }}">Routes: {{ $routesCached ? 'ON' : 'OFF' }}</span>
                    <span class="badge {{ $eventsCached ? 'bg-success' : 'bg-secondary' }}">Events: {{ $eventsCached ? 'ON' : 'OFF' }}</span>
                </div>
                <div class="small text-muted mt-2">
                    Views: <strong>{{ $viewsStats['count'] }}</strong> ({{ $viewsStats['size'] }})
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card cm-stat-card h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">OPcache</div>
                @if(!empty($opcache['enabled']))
                    <div class="fs-5 fw-bold">{{ $opcache['used_mb'] }} / {{ $opcache['total_mb'] }} MB</div>
                    <div class="progress mt-2" style="height: 5px;">
                        <div class="progress-bar bg-primary" style="width: {{ min(100, $opcache['memory_percent']) }}%"></div>
                    </div>
                    <div class="small text-muted mt-1">
                        Hit rate: <strong>{{ $opcache['hit_rate'] }}%</strong> · {{ $opcache['cached_scripts'] }} scripts
                    </div>
                @else
                    <div class="fs-5 fw-bold text-muted">OFF</div>
                    <div class="small text-muted mt-1">{{ trans('lavero-admin-cache::cache.opcache_unavailable') }}</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card cm-stat-card h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">{{ trans('lavero-admin-cache::cache.stored_entries') }}</div>
                <div class="fs-5 fw-bold" id="cm-stat-entries">{{ $browse['stats']['total'] ?? 0 }}</div>
                <div class="small text-muted mt-1">
                    <span id="cm-stat-size">{{ $browse['stats']['size'] ?? '0 B' }}</span> ·
                    Storage link:
                    @if($storageLink['exists'])
                        <span class="text-success fw-semibold">OK</span>
                    @else
                        <span class="text-warning fw-semibold">Missing</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Tabs -->
<div class="card">
    <div class="card-header pb-0 border-bottom-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#cm-tab-explorer" type="button" role="tab">
                    <i class="icon-search me-1"></i> {{ trans('lavero-admin-cache::cache.tab_explorer') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#cm-tab-actions" type="button" role="tab">
                    <i class="icon-bolt me-1"></i> {{ trans('lavero-admin-cache::cache.tab_actions') }}
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#cm-tab-diagnostics" type="button" role="tab">
                    <i class="icon-server me-1"></i> {{ trans('lavero-admin-cache::cache.tab_diagnostics') }}
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body tab-content pt-3">
        <!-- TAB 1: Cache Explorer & Key Lookup -->
        <div class="tab-pane fade show active" id="cm-tab-explorer" role="tabpanel">
            <!-- Direct Key Lookup -->
            <div class="row g-2 align-items-center mb-3 p-3 bg-light rounded border cm-toolbar-controls">
                <div class="col-md-5">
                    <input type="text" id="cm-lookup-key" class="form-control form-control-sm font-monospace" placeholder="{{ trans('lavero-admin-cache::cache.lookup_placeholder') }}">
                </div>
                <div class="col-md-auto d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="cm-btn-lookup">
                        <i class="icon-eye me-1"></i> {{ trans('lavero-admin-cache::cache.inspect_key') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="cm-btn-lookup-forget">
                        <i class="icon-trash me-1"></i> {{ trans('lavero-admin-cache::cache.forget_key') }}
                    </button>
                </div>
                <div class="col-md text-md-end small text-muted">
                    {{ trans('lavero-admin-cache::cache.lookup_hint') }}
                </div>
            </div>

            <!-- Browser Filter Bar -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 cm-toolbar-controls">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input type="text" id="cm-browse-search" class="form-control form-control-sm" style="width: 220px;" placeholder="{{ trans('lavero-admin-cache::cache.search_keys') }}">
                    <select id="cm-browse-status" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">{{ trans('lavero-admin-cache::cache.status_all') }}</option>
                        <option value="active">{{ trans('lavero-admin-cache::cache.status_active') }}</option>
                        <option value="expired">{{ trans('lavero-admin-cache::cache.status_expired') }}</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="cm-btn-refresh-keys">
                        <i class="icon-sync me-1"></i> {{ trans('lavero-admin-cache::cache.refresh') }}
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-warning text-dark" id="cm-expired-badge">
                        {{ trans('lavero-admin-cache::cache.expired_count') }}: {{ $browse['stats']['expired'] ?? 0 }}
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-warning btn-cache-action" data-action="prune_expired">
                        <i class="icon-broom me-1"></i> {{ trans('lavero-admin-cache::cache.prune_expired') }}
                    </button>
                </div>
            </div>

            <div id="cm-browse-notice" class="alert alert-info mb-3 @if($browse['supported']) d-none @endif">
                {{ trans('lavero-admin-cache::cache.browse_unsupported', ['driver' => $browse['driver']]) }}
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="cm-keys-table">
                    <thead class="table-light">
                        <tr>
                            <th>{{ trans('lavero-admin-cache::cache.col_key') }}</th>
                            <th style="width: 90px;">{{ trans('lavero-admin-cache::cache.col_type') }}</th>
                            <th style="width: 90px;">{{ trans('lavero-admin-cache::cache.col_size') }}</th>
                            <th style="width: 170px;">{{ trans('lavero-admin-cache::cache.col_expires') }}</th>
                            <th>{{ trans('lavero-admin-cache::cache.col_preview') }}</th>
                            <th style="width: 140px;" class="text-end">{{ trans('lavero-admin-cache::cache.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="cm-keys-tbody">
                        @forelse($browse['items'] as $item)
                            <tr>
                                <td class="cm-key-cell">{{ $item['key'] }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $item['type'] }}</span></td>
                                <td class="small text-muted">{{ $item['size'] }}</td>
                                <td class="small">
                                    {{ $item['expires_at'] }}
                                    @if($item['expired'])
                                        <span class="badge bg-danger ms-1">{{ trans('lavero-admin-cache::cache.expired') }}</span>
                                    @endif
                                </td>
                                <td class="cm-preview-cell text-muted">{{ $item['preview'] }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-info cm-row-inspect"
                                        data-key="{{ $item['key'] }}"
                                        data-hashed="{{ $item['is_hashed'] ? '1' : '0' }}">
                                        <i class="icon-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger cm-row-forget"
                                        data-key="{{ $item['key'] }}"
                                        data-hashed="{{ $item['is_hashed'] ? '1' : '0' }}">
                                        <i class="icon-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">{{ trans('lavero-admin-cache::cache.empty_keys') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: Optimization & Commands -->
        <div class="tab-pane fade" id="cm-tab-actions" role="tabpanel">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="fw-bold mb-2">{{ trans('lavero-admin-cache::cache.group_optimize') }}</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-success btn-cache-action" data-action="optimize">
                                <i class="icon-rocket me-1"></i> optimize
                            </button>
                            <button type="button" class="btn btn-sm btn-primary btn-cache-action" data-action="optimize_clear">
                                <i class="icon-broom me-1"></i> optimize:clear
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="config_cache">config:cache</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="config_clear">config:clear</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="route_cache">route:cache</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="route_clear">route:clear</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="view_cache">view:cache</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="view_clear">view:clear</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="event_cache">event:cache</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-cache-action" data-action="event_clear">event:clear</button>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="fw-bold mb-2">{{ trans('lavero-admin-cache::cache.group_maintenance') }}</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-info btn-cache-action" data-action="opcache_reset">
                                <i class="icon-sync me-1"></i> OPcache Reset
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success btn-cache-action" data-action="storage_link">
                                <i class="icon-link me-1"></i> storage:link
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning btn-cache-action" data-action="prune_expired">
                                <i class="icon-broom me-1"></i> {{ trans('lavero-admin-cache::cache.prune_expired') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-cache-action" data-action="cache_clear" data-confirm="1">
                                <i class="icon-trash me-1"></i> cache:clear
                            </button>
                            <button type="button" class="btn btn-sm btn-danger btn-cache-action" data-action="flush_store" data-confirm="1">
                                <i class="icon-exclamation-triangle me-1"></i> {{ trans('lavero-admin-cache::cache.flush_store') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-dark text-light rounded p-3">
                <div class="small text-secondary mb-1">{{ trans('lavero-admin-cache::cache.console_output') }}</div>
                <pre id="cache-action-output" class="mb-0 small font-monospace text-light" style="white-space: pre-wrap;">Ready.</pre>
            </div>
        </div>

        <!-- TAB 3: Diagnostics & Stores -->
        <div class="tab-pane fade" id="cm-tab-diagnostics" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-6">
                    <h6 class="fw-bold mb-2">{{ trans('lavero-admin-cache::cache.artifacts_title') }}</h6>
                    <div class="table-responsive border rounded mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ trans('lavero-admin-cache::cache.artifact') }}</th>
                                    <th>{{ trans('lavero-admin-cache::cache.status') }}</th>
                                    <th>{{ trans('lavero-admin-cache::cache.col_size') }}</th>
                                    <th>{{ trans('lavero-admin-cache::cache.modified') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($diagnostics['artifacts'] as $art)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $art['label'] }}</div>
                                            <div class="small text-muted font-monospace">{{ $art['path'] }}</div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $art['exists'] ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $art['exists'] ? 'Cached' : 'Not cached' }}
                                            </span>
                                        </td>
                                        <td class="small">{{ $art['size'] }}</td>
                                        <td class="small text-muted">{{ $art['modified'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold mb-2">OPcache</h6>
                    <div class="border rounded p-3">
                        @if(!empty($opcache['enabled']))
                            <div class="row g-2 small">
                                <div class="col-6">Used / Free: <strong>{{ $opcache['used_mb'] }} / {{ $opcache['free_mb'] }} MB</strong></div>
                                <div class="col-6">Wasted: <strong>{{ $opcache['wasted_mb'] }} MB</strong></div>
                                <div class="col-6">Hits / Misses: <strong>{{ number_format($opcache['hits']) }} / {{ number_format($opcache['misses']) }}</strong></div>
                                <div class="col-6">Hit Rate: <strong>{{ $opcache['hit_rate'] }}%</strong></div>
                                <div class="col-6">Cached Scripts: <strong>{{ $opcache['cached_scripts'] }} / {{ $opcache['max_scripts'] }}</strong></div>
                                <div class="col-6">
                                    validate_timestamps: <strong>{{ $opcache['validate_timestamps'] ? 'On' : 'Off' }}</strong>
                                    ({{ $opcache['revalidate_freq'] }}s) · JIT: <strong>{{ $opcache['jit_enabled'] ? 'On' : 'Off' }}</strong>
                                </div>
                            </div>
                        @else
                            <div class="small text-muted">{{ trans('lavero-admin-cache::cache.opcache_unavailable') }}</div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-6">
                    <h6 class="fw-bold mb-2">{{ trans('lavero-admin-cache::cache.stores_title') }}</h6>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ trans('lavero-admin-cache::cache.store') }}</th>
                                    <th>{{ trans('lavero-admin-cache::cache.driver') }}</th>
                                    <th>{{ trans('lavero-admin-cache::cache.details') }}</th>
                                    <th class="text-end">{{ trans('lavero-admin-cache::cache.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($diagnostics['stores'] as $s)
                                    <tr>
                                        <td class="fw-semibold">
                                            {{ $s['name'] }}
                                            @if($s['is_default'])<span class="badge bg-primary ms-1">default</span>@endif
                                        </td>
                                        <td><span class="badge bg-light text-dark border font-monospace">{{ $s['driver'] }}</span></td>
                                        <td class="small text-muted text-break">{{ $s['details'] }}</td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-xs btn-outline-primary cm-switch-store" data-store="{{ $s['name'] }}">
                                                {{ trans('lavero-admin-cache::cache.open') }}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Inspect Key -->
<div class="modal fade" id="cm-modal-inspect" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-monospace" id="cm-inspect-title">Cache Key</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-3" id="cm-inspect-meta"></div>
                <pre class="bg-dark text-light p-3 rounded mb-0 small font-monospace" id="cm-inspect-value" style="max-height: 420px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary d-none" id="cm-inspect-edit">{{ trans('lavero-admin-cache::cache.edit_key') }}</button>
                <button type="button" class="btn btn-outline-danger" id="cm-inspect-delete">{{ trans('lavero-admin-cache::cache.forget_key') }}</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ admin_trans('admin.close') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Put / Edit Key -->
<div class="modal fade" id="cm-modal-put" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ trans('lavero-admin-cache::cache.set_key') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ trans('lavero-admin-cache::cache.col_key') }}</label>
                    <input type="text" id="cm-put-key" class="form-control font-monospace" placeholder="app.settings.custom">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">{{ trans('lavero-admin-cache::cache.value') }}</label>
                    <textarea id="cm-put-value" class="form-control font-monospace" rows="6"></textarea>
                </div>
                <div class="row g-3 align-items-center">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">{{ trans('lavero-admin-cache::cache.ttl_seconds') }}</label>
                        <input type="number" id="cm-put-ttl" class="form-control" min="0" placeholder="0 = Forever">
                    </div>
                    <div class="col-md-6 pt-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cm-put-json">
                            <label class="form-check-label" for="cm-put-json">{{ trans('lavero-admin-cache::cache.parse_json') }}</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ admin_trans('admin.close') }}</button>
                <button type="button" class="btn btn-primary" id="cm-put-save">{{ trans('lavero-admin-cache::cache.save_key') }}</button>
            </div>
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    const routes = {
        index: '{{ route("cache-manager.index") }}',
        run: '{{ route("cache-manager.run") }}',
        keys: '{{ route("cache-manager.keys") }}',
        inspect: '{{ route("cache-manager.inspect") }}',
        put: '{{ route("cache-manager.put") }}',
        forget: '{{ route("cache-manager.forget") }}',
        test: '{{ route("cache-manager.test") }}'
    };
    const csrf = '{{ csrf_token() }}';
    const labels = {
        confirmAction: @json(trans('lavero-admin-cache::cache.confirm_flush')),
        confirmDelete: @json(trans('lavero-admin-cache::cache.confirm_forget')),
        emptyKeys: @json(trans('lavero-admin-cache::cache.empty_keys')),
        expired: @json(trans('lavero-admin-cache::cache.expired')),
        expiredCount: @json(trans('lavero-admin-cache::cache.expired_count')),
        keyNotFound: @json(trans('lavero-admin-cache::cache.key_not_found')),
        yes: @json(trans('lavero-admin-cache::cache.confirm_yes')),
        cancel: @json(admin_trans('admin.cancel'))
    };

    const storeSelect = document.getElementById('cm-store-select');
    const getStore = () => storeSelect ? storeSelect.value : '';

    function notify(ok, msg) {
        if (window.admin && admin.toastr) {
            ok ? admin.toastr.success(msg) : admin.toastr.error(msg);
        }
    }

    function postJson(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify(payload)
        }).then(r => r.json());
    }

    function renderKeys(browse) {
        const tbody = document.getElementById('cm-keys-tbody');
        const notice = document.getElementById('cm-browse-notice');
        const statEntries = document.getElementById('cm-stat-entries');
        const statSize = document.getElementById('cm-stat-size');
        const expBadge = document.getElementById('cm-expired-badge');

        if (notice) notice.classList.toggle('d-none', !!browse.supported);
        if (statEntries && browse.stats) statEntries.textContent = browse.stats.total;
        if (statSize && browse.stats) statSize.textContent = browse.stats.size;
        if (expBadge && browse.stats) expBadge.textContent = labels.expiredCount + ': ' + browse.stats.expired;

        if (!tbody) return;
        tbody.innerHTML = '';

        if (!browse.items || browse.items.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.className = 'text-center py-4 text-muted';
            td.textContent = labels.emptyKeys;
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        browse.items.forEach(item => {
            const tr = document.createElement('tr');

            const tdKey = document.createElement('td');
            tdKey.className = 'cm-key-cell';
            tdKey.textContent = item.key;

            const tdType = document.createElement('td');
            const typeBadge = document.createElement('span');
            typeBadge.className = 'badge bg-light text-dark border';
            typeBadge.textContent = item.type;
            tdType.appendChild(typeBadge);

            const tdSize = document.createElement('td');
            tdSize.className = 'small text-muted';
            tdSize.textContent = item.size;

            const tdExp = document.createElement('td');
            tdExp.className = 'small';
            tdExp.textContent = item.expires_at + ' ';
            if (item.expired) {
                const expSpan = document.createElement('span');
                expSpan.className = 'badge bg-danger ms-1';
                expSpan.textContent = labels.expired;
                tdExp.appendChild(expSpan);
            }

            const tdPrev = document.createElement('td');
            tdPrev.className = 'cm-preview-cell text-muted';
            tdPrev.textContent = item.preview;

            const tdAct = document.createElement('td');
            tdAct.className = 'text-end text-nowrap';

            const btnIns = document.createElement('button');
            btnIns.type = 'button';
            btnIns.className = 'btn btn-xs btn-outline-info me-1 cm-row-inspect';
            btnIns.dataset.key = item.key;
            btnIns.dataset.hashed = item.is_hashed ? '1' : '0';
            btnIns.innerHTML = '<i class="icon-eye"></i>';

            const btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-xs btn-outline-danger cm-row-forget';
            btnDel.dataset.key = item.key;
            btnDel.dataset.hashed = item.is_hashed ? '1' : '0';
            btnDel.innerHTML = '<i class="icon-trash"></i>';

            tdAct.appendChild(btnIns);
            tdAct.appendChild(btnDel);

            tr.appendChild(tdKey);
            tr.appendChild(tdType);
            tr.appendChild(tdSize);
            tr.appendChild(tdExp);
            tr.appendChild(tdPrev);
            tr.appendChild(tdAct);
            tbody.appendChild(tr);
        });
    }

    function refreshKeys() {
        const search = document.getElementById('cm-browse-search')?.value || '';
        const status = document.getElementById('cm-browse-status')?.value || 'all';
        const url = routes.keys + '?store=' + encodeURIComponent(getStore()) + '&search=' + encodeURIComponent(search) + '&status=' + encodeURIComponent(status);
        fetch(url, {headers: {'Accept': 'application/json'}})
            .then(r => r.json())
            .then(res => {
                if (res && res.status && res.data) {
                    renderKeys(res.data);
                }
            });
    }

    let currentInspect = null;
    function inspectKey(key, hashed) {
        if (!key) return;
        const url = routes.inspect + '?store=' + encodeURIComponent(getStore()) + '&key=' + encodeURIComponent(key) + '&hashed=' + (hashed ? '1' : '0');
        fetch(url, {headers: {'Accept': 'application/json'}})
            .then(r => r.json())
            .then(res => {
                if (!res || !res.status || !res.data || !res.data.found) {
                    notify(false, labels.keyNotFound);
                    return;
                }
                const d = res.data;
                currentInspect = {key: d.key, hashed: !!hashed, value: d.value, type: d.type};
                document.getElementById('cm-inspect-title').textContent = d.key;
                const meta = document.getElementById('cm-inspect-meta');
                meta.innerHTML = '';
                [
                    'Store: ' + d.store,
                    'Type: ' + d.type,
                    'Size: ' + d.size,
                    d.expires_at ? ('Expires: ' + d.expires_at) : null
                ].filter(Boolean).forEach(txt => {
                    const b = document.createElement('span');
                    b.className = 'badge bg-light text-dark border';
                    b.textContent = txt;
                    meta.appendChild(b);
                });
                document.getElementById('cm-inspect-value').textContent = d.value;
                document.getElementById('cm-inspect-edit').classList.toggle('d-none', !d.editable);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('cm-modal-inspect')).show();
            });
    }

    function forgetKey(key, hashed) {
        if (!key) return;
        const runDelete = () => {
            postJson(routes.forget, {store: getStore(), key: key, hashed: !!hashed}).then(res => {
                notify(!!res.status, res.message);
                if (res.status) {
                    const m = bootstrap.Modal.getInstance(document.getElementById('cm-modal-inspect'));
                    if (m) m.hide();
                    refreshKeys();
                }
            });
        };

        if (window.Swal) {
            Swal.fire({
                title: labels.confirmDelete,
                text: key,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: labels.yes,
                cancelButtonText: labels.cancel
            }).then(r => { if (r.isConfirmed) runDelete(); });
        } else if (confirm(labels.confirmDelete + '\n' + key)) {
            runDelete();
        }
    }

    if (storeSelect) {
        storeSelect.addEventListener('change', function () {
            const url = routes.index + '?store=' + encodeURIComponent(this.value);
            if (window.admin && admin.ajax && admin.ajax.load) {
                admin.ajax.load(url);
            } else {
                window.location.href = url;
            }
        });
    }

    document.querySelectorAll('.cm-switch-store').forEach(btn => {
        btn.addEventListener('click', function () {
            const url = routes.index + '?store=' + encodeURIComponent(this.dataset.store);
            if (window.admin && admin.ajax && admin.ajax.load) {
                admin.ajax.load(url);
            } else {
                window.location.href = url;
            }
        });
    });

    document.querySelectorAll('.btn-cache-action').forEach(btn => {
        btn.addEventListener('click', function () {
            const action = this.dataset.action;
            const needsConfirm = this.dataset.confirm === '1';
            const execAction = () => {
                const out = document.getElementById('cache-action-output');
                if (out) out.textContent = 'Running ' + action + '...';
                postJson(routes.run, {action: action, store: getStore()}).then(res => {
                    if (out) out.textContent = res.output || res.message;
                    notify(!!res.status, res.message);
                    refreshKeys();
                }).catch(err => {
                    if (out) out.textContent = String(err);
                    notify(false, String(err));
                });
            };

            if (needsConfirm && window.Swal) {
                Swal.fire({
                    title: labels.confirmAction,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: labels.yes,
                    cancelButtonText: labels.cancel
                }).then(r => { if (r.isConfirmed) execAction(); });
            } else {
                execAction();
            }
        });
    });

    document.getElementById('cm-btn-refresh-keys')?.addEventListener('click', refreshKeys);
    document.getElementById('cm-browse-status')?.addEventListener('change', refreshKeys);
    document.getElementById('cm-browse-search')?.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); refreshKeys(); }
    });

    document.getElementById('cm-btn-lookup')?.addEventListener('click', () => {
        inspectKey(document.getElementById('cm-lookup-key').value.trim(), false);
    });
    document.getElementById('cm-btn-lookup-forget')?.addEventListener('click', () => {
        forgetKey(document.getElementById('cm-lookup-key').value.trim(), false);
    });

    document.getElementById('cm-keys-tbody')?.addEventListener('click', function (e) {
        const insBtn = e.target.closest('.cm-row-inspect');
        if (insBtn) {
            inspectKey(insBtn.dataset.key, insBtn.dataset.hashed === '1');
            return;
        }
        const delBtn = e.target.closest('.cm-row-forget');
        if (delBtn) {
            forgetKey(delBtn.dataset.key, delBtn.dataset.hashed === '1');
        }
    });

    document.getElementById('cm-inspect-delete')?.addEventListener('click', () => {
        if (currentInspect) forgetKey(currentInspect.key, currentInspect.hashed);
    });

    document.getElementById('cm-inspect-edit')?.addEventListener('click', () => {
        if (!currentInspect) return;
        const m = bootstrap.Modal.getInstance(document.getElementById('cm-modal-inspect'));
        if (m) m.hide();
        document.getElementById('cm-put-key').value = currentInspect.key;
        document.getElementById('cm-put-value').value = currentInspect.value;
        document.getElementById('cm-put-ttl').value = '';
        document.getElementById('cm-put-json').checked = currentInspect.type === 'array';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('cm-modal-put')).show();
    });

    document.getElementById('cm-btn-new-key')?.addEventListener('click', () => {
        document.getElementById('cm-put-key').value = '';
        document.getElementById('cm-put-value').value = '';
        document.getElementById('cm-put-ttl').value = '';
        document.getElementById('cm-put-json').checked = false;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('cm-modal-put')).show();
    });

    document.getElementById('cm-put-save')?.addEventListener('click', () => {
        const key = document.getElementById('cm-put-key').value.trim();
        const value = document.getElementById('cm-put-value').value;
        const ttl = document.getElementById('cm-put-ttl').value;
        const asJson = document.getElementById('cm-put-json').checked;
        postJson(routes.put, {store: getStore(), key: key, value: value, ttl: ttl, as_json: asJson}).then(res => {
            notify(!!res.status, res.message);
            if (res.status) {
                bootstrap.Modal.getInstance(document.getElementById('cm-modal-put'))?.hide();
                refreshKeys();
            }
        });
    });

    document.getElementById('cm-btn-selftest')?.addEventListener('click', () => {
        postJson(routes.test, {store: getStore()}).then(res => {
            notify(!!res.status, res.message);
        });
    });
})();
</script>
