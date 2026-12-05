<!doctype html><html lang="en"><head><meta charset="utf-8"></head><body style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;color:#111">
@if($emailBody !== null)
{!! \App\Support\TeachingScheduleEmail::sanitize($emailBody) !!}
@else
@include('emails.teaching-schedule-body')
@endif
</body></html>
