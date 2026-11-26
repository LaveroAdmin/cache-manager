<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">{{ trans('lavero-admin-cache::cache.driver') }}</div>
            <div class="fs-5 fw-bold font-monospace">{{ $info['cache_driver'] }}</div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Config Cache</div>
            <div class="fs-5 fw-bold">{{ $info['config_cached'] ? 'ON' : 'OFF' }}</div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Route Cache</div>
            <div class="fs-5 fw-bold">{{ $info['routes_cached'] ? 'ON' : 'OFF' }}</div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">OPcache</div>
            <div class="fs-5 fw-bold">{{ $info['opcache_enabled'] ? $info['opcache_memory'] : 'OFF' }}</div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">{{ trans('lavero-admin-cache::cache.actions') }}</h5>
    </div>
    <div class="card-body d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary btn-cache-action" data-action="optimize_clear"><i class="icon-broom me-1"></i> optimize:clear</button>
        <button type="button" class="btn btn-outline-danger btn-cache-action" data-action="flush_store"><i class="icon-trash me-1"></i> Cache::flush()</button>
        <button type="button" class="btn btn-outline-secondary btn-cache-action" data-action="config_cache">config:cache</button>
        <button type="button" class="btn btn-outline-secondary btn-cache-action" data-action="config_clear">config:clear</button>
        <button type="button" class="btn btn-outline-secondary btn-cache-action" data-action="route_cache">route:cache</button>
        <button type="button" class="btn btn-outline-secondary btn-cache-action" data-action="route_clear">route:clear</button>
        <button type="button" class="btn btn-outline-secondary btn-cache-action" data-action="view_cache">view:cache</button>
        <button type="button" class="btn btn-outline-secondary btn-cache-action" data-action="view_clear">view:clear</button>
        <button type="button" class="btn btn-outline-info btn-cache-action" data-action="opcache_reset">OPcache Reset</button>
        <button type="button" class="btn btn-outline-success btn-cache-action" data-action="storage_link">storage:link</button>
    </div>
    <div class="card-footer">
        <pre id="cache-action-output" class="mb-0 small text-muted font-monospace">Ready.</pre>
    </div>
</div>

<script>
document.querySelectorAll('.btn-cache-action').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var action = this.dataset.action;
        var out = document.getElementById('cache-action-output');
        out.textContent = 'Running ' + action + '...';
        fetch('{{ route("cache-manager.run") }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'},
            body: JSON.stringify({action: action})
        })
        .then(r => r.json())
        .then(res => {
            out.textContent = res.output || res.message;
            if (window.admin && admin.toastr) {
                res.status ? admin.toastr.success(res.message) : admin.toastr.error(res.message);
            }
        });
    });
});
</script>
