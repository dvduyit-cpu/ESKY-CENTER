<div class="app-flash-notifications no-print" aria-live="polite" aria-atomic="true">
    @foreach(['success' => ['success', 'check-circle-fill'], 'warning' => ['warning', 'exclamation-triangle-fill'], 'error' => ['danger', 'x-octagon-fill'], 'status' => ['info', 'info-circle-fill']] as $key => [$color, $icon])
        @if(session($key))
        <div class="alert alert-{{ $color }} alert-dismissible fade show border-0 shadow-sm" @if($key !== 'error') data-auto-dismiss="5000" @endif role="{{ $key === 'error' ? 'alert' : 'status' }}">
            <i class="bi bi-{{ $icon }} me-2"></i>{{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
        @endif
    @endforeach
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
        <strong><i class="bi bi-x-circle-fill me-2"></i>Vui lòng kiểm tra:</strong>
        <ul class="mb-0 mt-1 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
    @endif
</div>
