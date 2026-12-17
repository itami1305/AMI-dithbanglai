@extends('admin.layout')
@section('title', $set->name)
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Quy định đào tạo', 'heading' => $set->name, 'back' => 'admin.training-rules.index', 'tag' => [$set->status->tone(), $set->status->label()]])
@if($set->isDraft())
    @include('admin.app.partials.rule-fields')
@else
    @include('admin.app.partials.rule-summary')
@endif
@if($previous)
<div class="card"><h2>Khác với bộ trước</h2>
    <p class="muted">So với {{ $previous->name }} ({{ $previous->document_no }}).</p>
    @forelse($differences as $row)<div class="app-doc"><strong>{{ $row['group'] }}</strong><div>{{ implode(' · ', $row['changes']) }}</div></div>@empty<p>Chưa có số liệu nào thay đổi.</p>@endforelse
</div>
@endif
@if($set->isDraft())
<div class="card"><h2>Ban hành</h2>
    <p>Áp dụng cho khóa khai giảng từ <strong>{{ $set->effective_from->format('d/m/Y') }}</strong>. Hồ sơ đã ghi danh giữ nguyên định mức. @if($affected > 0)Có <strong>{{ $affected }} học viên</strong> đang học khóa khai giảng từ ngày này, cần chuyển riêng sau khi ban hành.@else Chưa có học viên nào ở khóa khai giảng từ ngày này.@endif</p>
    <p class="muted">Phần so sánh ở trên lấy theo bản đã lưu. Ban hành xong thì không sửa được, muốn đổi phải nhân bản.</p>
    <form method="post" action="{{ route('admin.training-rules.publish', $set) }}" onsubmit="return confirm('Ban hành bộ quy định này? Sau đó không sửa được.')">@include('admin.partials.modal-field') @method('PUT')<button class="btn" type="submit">Ban hành</button></form>
</div>
@elseif($movable->isNotEmpty())
<div class="card"><h2>Chuyển học viên đang học sang bộ này</h2>
    <p class="muted">Chỉ dùng khi trường hoặc Sở yêu cầu. Số đã học và chỉ tiêu cao hơn luật được giữ. Đã đánh dấu sẵn học viên có khóa khai giảng trong thời gian hiệu lực của bộ này.</p>
    <form class="admin-form" method="post" action="{{ route('admin.training-rules.move', $set) }}">@include('admin.partials.modal-field') @method('PUT')
        <div class="rule-move">@foreach($movable as $enrollment)<label class="app-check"><input type="checkbox" name="enrollments[]" value="{{ $enrollment->id }}" @checked(in_array($enrollment->id, old('enrollments', $expectedIds)))> <span>{{ $enrollment->student->name }}<small class="muted">{{ $enrollment->program->label() }}{{ $enrollment->trainingCourse ? ' · '.$enrollment->trainingCourse->code.', khai giảng '.$enrollment->trainingCourse->starts_on->format('d/m/Y') : '' }} · đang dùng: {{ $enrollment->ruleSet->name }}</small></span></label>@endforeach</div>
        <label>Lý do <input name="reason" value="{{ old('reason') }}" maxlength="255" required></label>
        <div><button class="btn" type="submit">Chuyển học viên đã chọn</button></div>
    </form>
</div>
@endif
@endsection
