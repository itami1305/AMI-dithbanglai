@extends('teacher.layout')
@section('title', 'Báo cáo')
@section('content')
@php($range = ['from' => $from->toDateString(), 'to' => $to->toDateString()])
@php($meta = \App\Services\App\SchoolReports::TABS[$tab])
<div class="top"><div><div class="eyebrow">{{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }}</div><h1>Báo cáo</h1></div><div class="top-actions"><a class="btn gh" href="{{ route('teacher.reports.export', ['tab' => $tab] + $range) }}">Tải Excel</a></div></div>
@if(count($tabs) > 1)<nav class="chips" aria-label="Loại báo cáo">@foreach($tabs as $item)<a href="{{ route('teacher.reports.index', ['tab' => $item] + $range) }}" @class(['chip', 'on' => $tab === $item])>{{ \App\Services\App\SchoolReports::TABS[$item]['label'] }}</a>@endforeach</nav>@endif
<form class="bar" method="get"><input type="hidden" name="tab" value="{{ $tab }}"><input type="date" name="from" value="{{ $range['from'] }}" aria-label="Từ ngày"><input type="date" name="to" value="{{ $range['to'] }}" aria-label="Đến ngày"><button class="btn" type="submit">Xem</button></form>
<div class="card"><div class="table-wrap"><table class="app-table report-table"><thead><tr>@foreach($meta['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)<tr>@foreach($row as $index => $value)<td data-label="{{ $meta['columns'][$index] }}">@if($index === 0)<strong>{{ $value }}</strong>@else{{ is_string($value) ? $value : \App\Services\App\TrainingRules::number($value) }}@endif</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($meta['columns']) }}" class="empty">Không có số liệu trong khoảng ngày này</td></tr>@endforelse
</tbody></table></div></div>
<p class="muted">{{ match($tab) {
    'teaching' => 'Chỉ tính ca đã bắt đầu, chưa hủy và có ít nhất một học viên có mặt. Km do giáo viên ghi, không phải số DAT chính thức.',
    'courses' => 'Khóa có ngày học trong khoảng đã chọn, tính trên học viên đang học ở thời điểm xem. Cột Đủ khối lượng gồm cả hồ sơ chờ đối chiếu số chính thức.',
    'exams' => 'Chỉ tính kỳ thi AMI đã duyệt và đã tới ngày thi. Tỷ lệ đỗ tính trên lượt đã có kết quả.',
} }}</p>
@endsection
