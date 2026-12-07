<div class="schedule-bulk-bar no-print">
    @if($canDelete && $viewMode === 'table')
    <form id="scheduleBulkForm" method="POST" action="{{ route('teaching-schedules.bulk-destroy') }}" class="schedule-bulk-controls" data-confirm="Xóa các lịch dạy đã chọn?">@csrf @method('DELETE')
        <input type="hidden" name="week" value="{{ $start->toDateString() }}"><input type="hidden" name="teacher" value="{{ request('teacher') }}"><input type="hidden" name="teacher_name" value="{{ request('teacher_name') }}">
        <label class="d-flex align-items-center gap-2"><input type="checkbox" id="selectAllSchedules" class="form-check-input m-0"><span>Chọn tất cả lịch đang hiển thị</span></label><span id="scheduleSelectionCount" role="status">Đã chọn 0 lịch</span>
        <button data-keep-label type="submit" id="deleteSelectedSchedules" class="btn btn-danger" disabled><i class="bi bi-trash3 me-2"></i>Xóa lịch đã chọn</button>
    </form>
    @endif
    <div class="schedule-action-buttons ms-auto">
        @php
            $documentParams = request()->only(['week','month','view','teacher','teacher_name','all']);
            $documentRoute = $indexRoute === 'teaching-schedules.personal' ? 'teaching-schedules.personal' : 'teaching-schedules';
        @endphp
        <a data-keep-label data-no-loading class="btn btn-outline-secondary" href="{{ route($documentRoute.'.print', $documentParams) }}" target="_blank" rel="noopener"><i class="bi bi-printer me-2"></i>In lịch</a>
        <a data-keep-label data-no-loading class="btn btn-outline-secondary" href="{{ route($documentRoute.'.pdf', $documentParams) }}"><i class="bi bi-file-earmark-pdf me-2"></i>Tải PDF</a>
        <a data-keep-label data-no-loading class="btn btn-outline-success" href="{{ route($documentRoute.'.excel', $documentParams) }}"><i class="bi bi-file-earmark-excel me-2"></i>Excel</a>
        @if($canPublish)<button data-keep-label type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#publishScheduleModal"><i class="bi bi-envelope-paper me-2"></i>Phát hành lịch</button>@endif
@if($canCreate && $viewMode === 'table')
<form method="POST" action="{{ route('teaching-schedules.copy-next-week') }}" class="m-0" data-confirm="Sao chép toàn bộ lịch dạy từ tuần {{ $start->format('d/m/Y') }} sang tuần {{ $start->copy()->addWeek()->format('d/m/Y') }}? Lịch trùng giờ giáo viên, lớp hoặc phòng sẽ được thay thế bằng lịch mới; các lịch khác được giữ nguyên.">
    @csrf
    <input type="hidden" name="week" value="{{ $start->toDateString() }}">
    <button data-keep-label type="submit" class="btn btn-outline-primary schedule-copy-button" title="Sao chép toàn bộ lịch dạy sang tuần tiếp theo, gồm tất cả giáo viên"><i class="bi bi-copy me-2"></i>Sao chép tuần sau</button>
</form>
@endif
        @if($canCreate)<button data-keep-label type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal" id="newSchedule"><i class="bi bi-plus-lg me-2"></i>Thêm lịch dạy</button>@endif
    </div>
</div>
