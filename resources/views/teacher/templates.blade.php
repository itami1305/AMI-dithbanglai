@extends('teacher.layout')
@section('title', 'Ca mẫu hằng tuần')
@section('content')
<div class="top"><div><div class="eyebrow">Lịch dạy của tôi</div><h1>Ca mẫu hằng tuần</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('teacher.templates.create') }}">+ Thêm ca mẫu</a></div></div>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(session('skipped'))<div class="warn-box" role="note"><strong>{{ count(session('skipped')) }} ca chưa mở được</strong><ul>@foreach(array_slice(session('skipped'), 0, 10) as $line)<li>{{ $line }}</li>@endforeach</ul></div>@endif
<div class="lead-layout">
    <div class="card"><h2>Ca mẫu</h2><div class="table-wrap"><table class="app-table school-courses"><thead><tr><th>Thứ, giờ</th><th>Buổi dạy</th><th>Địa điểm</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
    @forelse($templates as $template)
    <tr>
        <td><strong>{{ \App\Models\SessionTemplate::WEEKDAYS[$template->weekday] }}</strong><div>{{ $template->start }} - {{ $template->end }}</div></td>
        <td>{{ $template->type->label() }}<div class="muted">{{ $template->capacity }} chỗ{{ $template->vehicle ? ' · xe '.$template->vehicle->plate : '' }}</div></td>
        <td>{{ $template->location }}<div class="muted">{{ $template->content }}</div></td>
        <td><a class="btn gh sm" data-modal-url href="{{ route('teacher.templates.edit', $template->id) }}" aria-label="Sửa ca mẫu {{ \App\Models\SessionTemplate::WEEKDAYS[$template->weekday] }} {{ $template->start }}">Sửa</a>
            <form method="post" action="{{ route('teacher.templates.destroy', $template->id) }}">@csrf @method('DELETE')<button class="btn gh sm" type="submit" aria-label="Xóa ca mẫu {{ \App\Models\SessionTemplate::WEEKDAYS[$template->weekday] }} {{ $template->start }}">Xóa</button></form></td>
    </tr>
    @empty<tr><td colspan="4" class="empty">Chưa có ca mẫu. Thêm các ca bạn dạy cố định mỗi tuần, sau đó mở ca hàng loạt.</td></tr>@endforelse
    </tbody></table></div></div>
    <div>
        <div class="card"><h2>Mở ca từ mẫu</h2><form class="admin-form" method="post" action="{{ route('teacher.templates.generate') }}">@csrf
            <label>Mở cho <select name="weeks">@foreach(range(1, \App\Services\App\TeacherSchedule::MAX_WEEKS) as $weeks)<option value="{{ $weeks }}" @selected((int) old('weeks', 1) === $weeks)>{{ $weeks }} tuần tới</option>@endforeach</select><small class="muted">Tính từ hôm nay. Ca đã mở thì không tạo lại; ca trùng giờ hoặc rơi vào ngày nghỉ được bỏ qua.</small></label>
            <div><button class="btn" type="submit" @disabled($templates->isEmpty())>Mở ca</button></div>
        </form></div>
        <div class="card"><h2>Ngày nghỉ</h2>
            <ul class="app-money">@forelse($daysOff as $off)<li><span><strong>{{ $off->day->format('d/m/Y') }}</strong><small class="muted">{{ $off->reason }}</small></span><form method="post" action="{{ route('teacher.days-off.destroy', $off->id) }}">@csrf @method('DELETE')<button class="btn gh sm" type="submit" aria-label="Bỏ ngày nghỉ {{ $off->day->format('d/m/Y') }}">Bỏ</button></form></li>
            @empty<li class="muted">Chưa báo nghỉ ngày nào</li>@endforelse</ul>
            <details class="app-add" @if($errors->hasAny(['day', 'reason'])) open @endif><summary>Báo ngày nghỉ</summary><form class="admin-form" method="post" action="{{ route('teacher.days-off.store') }}">@csrf
                <label>Ngày <input type="date" name="day" value="{{ old('day') }}" min="{{ today()->toDateString() }}" required></label>
                <label>Lý do <input name="reason" value="{{ old('reason') }}" maxlength="200"></label>
                <div><button class="btn" type="submit">Báo nghỉ</button></div>
            </form></details>
        </div>
    </div>
</div>
@endsection
