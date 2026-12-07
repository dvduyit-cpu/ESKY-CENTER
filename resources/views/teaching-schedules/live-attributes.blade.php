@if($item->start_time && $item->end_time)
data-teaching-start="{{ $item->teaching_date->copy()->setTimeFromTimeString($item->start_time)->getTimestampMs() }}"
data-teaching-end="{{ $item->teaching_date->copy()->setTimeFromTimeString($item->end_time)->getTimestampMs() }}"
@endif
