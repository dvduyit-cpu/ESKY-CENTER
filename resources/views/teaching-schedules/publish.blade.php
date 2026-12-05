<div class="modal fade" id="publishScheduleModal" tabindex="-1" aria-labelledby="publishScheduleTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content rounded-4">
<form method="POST" action="{{ route('teaching-schedules.publish') }}" data-confirm="Phát hành lịch dạy và gửi PDF đến các email đã nhập?">@csrf
    <input type="hidden" name="_publication" value="1">
    @foreach(['week'=>$start->toDateString(),'month'=>$current->format('Y-m'),'view'=>$viewMode,'teacher'=>request('teacher'),'teacher_name'=>request('teacher_name')] as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
    <div class="modal-header"><h2 class="modal-title fs-5" id="publishScheduleTitle">Phát hành lịch dạy qua email</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body">
        @if(old('_publication') && $errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="schedule-summary mb-3"><i class="bi bi-file-earmark-pdf me-2"></i>PDF đính kèm: {{ $viewMode === 'calendar' ? 'Tháng '.$current->format('m/Y') : $start->format('d/m/Y').' – '.$start->copy()->addDays(6)->format('d/m/Y') }}<br><small>Bản PDF dạng bảng giống bản in, đen trắng và có chỗ ký Phó giám đốc. Nội dung theo bộ lọc hiện tại.</small></div>
        <label class="form-label fw-semibold" for="scheduleRecipients">Email người nhận</label><textarea id="scheduleRecipients" name="recipients" class="form-control" rows="3" maxlength="10000" required placeholder="teacher1@example.com; teacher2@example.com">{{ old('recipients') }}</textarea><small class="text-muted">Tối đa 50 địa chỉ; phân cách bằng dấu phẩy, chấm phẩy hoặc xuống dòng. Danh sách người nhận được ẩn khi gửi.</small>
        <div class="d-flex align-items-center justify-content-between mt-4 mb-2"><strong>Nội dung email</strong><a data-keep-label data-no-loading href="{{ route('teaching-schedules.pdf', request()->only(['week','month','view','teacher','teacher_name'])) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Xem PDF trước khi gửi</a></div>
        <div class="schedule-email-editor border rounded-3 bg-white">
            <div class="schedule-email-toolbar" role="toolbar" aria-label="Định dạng nội dung email và chữ ký">
                @foreach(['bold'=>['type-bold','In đậm'], 'italic'=>['type-italic','In nghiêng'], 'underline'=>['type-underline','Gạch chân'], 'insertUnorderedList'=>['list-ul','Danh sách'], 'insertOrderedList'=>['list-ol','Danh sách số'], 'justifyLeft'=>['text-left','Căn trái'], 'justifyCenter'=>['text-center','Căn giữa'], 'justifyRight'=>['text-right','Căn phải'], 'removeFormat'=>['eraser','Xóa định dạng']] as $command => [$icon, $label])
                <button data-keep-label type="button" data-email-command="{{ $command }}" title="{{ $label }}" aria-label="{{ $label }}"><i class="bi bi-{{ $icon }}"></i></button>
                @endforeach
                <label class="d-flex align-items-center gap-2 mb-0">Màu chữ <input type="color" id="scheduleEmailColor" value="#111111" aria-label="Màu chữ"></label>
            </div>
            <textarea name="email_body" id="scheduleEmailBody" hidden>{{ old('email_body', view('emails.teaching-schedule-message')->render()) }}</textarea>
            <div id="scheduleEmailEditor" class="schedule-email-content p-3" contenteditable="true" role="textbox" aria-label="Nội dung email và chữ ký" aria-multiline="true">{!! \App\Support\TeachingScheduleEmail::sanitize(old('email_body', view('emails.teaching-schedule-message')->render())) !!}</div>
        </div>
<div class="d-flex justify-content-between align-items-center mt-4 mb-2"><strong>Chữ ký email</strong><button data-keep-label type="button" class="btn btn-sm btn-outline-primary" id="saveScheduleSignature" data-url="{{ route('teaching-schedules.email-signature') }}">Lưu chữ ký</button></div>
        <div class="schedule-email-editor border rounded-3 bg-white">
            <div class="schedule-email-toolbar" role="toolbar" aria-label="Định dạng nội dung email và chữ ký">
                @foreach(['bold'=>['type-bold','In đậm'], 'italic'=>['type-italic','In nghiêng'], 'underline'=>['type-underline','Gạch chân'], 'insertUnorderedList'=>['list-ul','Danh sách'], 'insertOrderedList'=>['list-ol','Danh sách số'], 'justifyLeft'=>['text-left','Căn trái'], 'justifyCenter'=>['text-center','Căn giữa'], 'justifyRight'=>['text-right','Căn phải'], 'removeFormat'=>['eraser','Xóa định dạng']] as $command => [$icon, $label])
                <button data-keep-label type="button" data-email-command="{{ $command }}" title="{{ $label }}" aria-label="{{ $label }}"><i class="bi bi-{{ $icon }}"></i></button>
                @endforeach
                <label class="d-flex align-items-center gap-2 mb-0">Màu chữ <input type="color" id="scheduleSignatureColor" value="#111111" aria-label="Màu chữ"></label>
            </div>
            <textarea name="email_signature" id="scheduleSignatureBody" hidden>{{ old('email_signature', \App\Support\UserPreferences::value(auth()->user(), 'teaching_schedule_email_signature', view('emails.teaching-schedule-signature')->render())) }}</textarea>
            <div id="scheduleSignatureEditor" class="schedule-email-content p-3" contenteditable="true" role="textbox" aria-label="Nội dung email và chữ ký" aria-multiline="true">{!! \App\Support\TeachingScheduleEmail::sanitize(old('email_signature', \App\Support\UserPreferences::value(auth()->user(), 'teaching_schedule_email_signature', view('emails.teaching-schedule-signature')->render()))) !!}</div>
        </div>
        <small class="text-muted">Chữ ký đã lưu sẽ tự điền cho những lần gửi sau trên tài khoản của bạn. Bôi đen văn bản rồi chọn định dạng hoặc màu chữ.</small>
    </div>
    <div class="modal-footer"><button data-keep-label type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button><button data-keep-label type="submit" class="btn btn-success"><i class="bi bi-send me-2"></i>Gửi lịch kèm PDF</button></div>
</form></div></div></div>
@if(old('_publication') && $errors->any())
@push('scripts')<script>document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal(document.getElementById('publishScheduleModal')).show());</script>@endpush
@endif
@push('scripts')<script src="{{ asset('js/teaching-schedule-email.js') }}?v={{ filemtime(public_path('js/teaching-schedule-email.js')) }}"></script>@endpush
