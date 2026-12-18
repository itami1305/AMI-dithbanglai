@extends('teacher.layout')
@section('title', 'Học viên')
@section('content')
@php($keep = array_filter(['q' => $filters['q'], 'class' => $filters['class'], 'course' => $filters['course']]))
<div class="top"><div><div class="eyebrow">{{ $isManager ? 'Học viên đang học của trường' : 'Học viên đang học, đúng hạng bạn dạy' }}</div><h1>Học viên</h1></div></div>
@if($isManager)<nav class="chips" aria-label="Lọc theo tình trạng ghi danh">
    <a href="{{ route('teacher.students.index', $keep) }}" @class(['chip', 'on' => ! $filters['missing']])>Tất cả <b>{{ $total }}</b></a>
    <a href="{{ route('teacher.students.index', $keep + ['missing' => 1]) }}" @class(['chip', 'on' => $filters['missing']])>Thiếu khóa hoặc chương trình <b>{{ $missingTotal }}</b></a>
</nav>@endif
<form class="bar" method="get">
    @if($filters['missing'])<input type="hidden" name="missing" value="1">@endif
    <input name="q" value="{{ $filters['q'] }}" placeholder="{{ $isManager ? 'Tìm theo tên, số điện thoại hoặc mã khóa' : 'Tìm theo tên hoặc mã khóa' }}" aria-label="Tìm học viên">
    <select name="class" aria-label="Lọc theo hạng"><option value="">Mọi hạng</option>@foreach($classes as $class)<option value="{{ $class }}" @selected($filters['class'] === $class)>Hạng {{ $class }}</option>@endforeach</select>
    @if($isManager)<select name="course" aria-label="Lọc theo khóa" data-select-filter="Tìm khóa"><option value="">Mọi khóa</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected($filters['course'] === $course->id)>{{ $course->code }}{{ $course->name ? ' · '.$course->name : '' }}</option>@endforeach</select>@endif
    <button class="btn" type="submit">Lọc</button>
</form>
<div class="card"><div class="table-wrap"><table class="app-table school-people"><thead><tr><th>Học viên</th><th>Hạng, khóa</th><th>{{ $isManager ? 'Tiến độ' : 'Giờ lý thuyết' }}</th>@if($isManager)<th><span class="sr-only">Thao tác</span></th>@endif</tr></thead><tbody>
@forelse($students as $student)
<tr>
    <td><strong>{{ $student['name'] }}</strong>@if($isManager) @if($student['is_new'])<span class="tag t-ok">Mới</span>@endif<div>{{ $student['phone'] }}</div><div class="muted">Ghi danh {{ \Illuminate\Support\Carbon::parse($student['enrolled_at'])->format('d/m/Y') }}</div>@endif</td>
    <td>Hạng {{ $student['license_class'] }}<div class="muted">{{ $student['course_code'] ? 'Khóa '.$student['course_code'] : 'Chưa xếp khóa' }}</div>@if($isManager && $student['missing'] !== [])<span class="tag t-w">Thiếu {{ implode(', ', $student['missing']) }}</span>@endif</td>
    <td>@if($isManager)<span class="tag {{ \App\Enums\VolumeState::from($student['state'])->tone() }}">{{ $student['state_label'] }}</span> {{ $student['percent'] }}%<div class="meter" aria-hidden="true"><i style="width:{{ $student['percent'] }}%"></i></div>@endif
        <div class="muted">@if($student['theory']){{ $isManager ? 'Lý thuyết ' : '' }}{{ \App\Services\App\TrainingRules::number($student['theory']['value']) }}/{{ \App\Services\App\TrainingRules::number($student['theory']['required']) }} giờ @else Chưa có định mức giờ lý thuyết @endif @if($student['needs_theory']) · chưa có lịch học @elseif($student['next_theory_at']) · học {{ \Illuminate\Support\Carbon::parse($student['next_theory_at'])->format('H:i d/m') }} @endif</div></td>
    @if($isManager)<td><a class="btn gh sm" data-modal-url href="{{ route('teacher.students.show', $student['id']) }}" aria-label="Mở {{ $student['name'] }}">{{ $student['missing'] === [] ? 'Mở' : 'Bổ sung' }}</a></td>@endif
</tr>
@empty<tr><td colspan="{{ $isManager ? 4 : 3 }}" class="empty">Chưa có học viên phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $students->links() }}</div>
@endsection
