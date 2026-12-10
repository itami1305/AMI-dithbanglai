@extends('admin.layout')
@section('title', 'Lead '.$lead->name)
@section('content')
@php($modal = request()->boolean('modal'))
@php($statusValue = old('status', $lead->status->value))
<div class="top"><div><div class="eyebrow">Lead #{{ $lead->id }} · {{ $lead->isManual() ? 'tạo' : 'đăng ký' }} {{ $lead->created_at->format('d/m/Y H:i') }}</div><h1>{{ $lead->name }}</h1></div><span class="tag {{ $lead->status->tone() }}">{{ $lead->status->label() }}</span></div>
@unless($modal)<p><a href="{{ route('admin.leads.index') }}">← Quay lại danh sách</a></p>@endunless
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if($duplicates->isNotEmpty())
<div class="warn-box" role="note"><strong>Có {{ $duplicates->count() }} lead trùng số điện thoại/email:</strong>
    <ul>@foreach($duplicates as $duplicate)<li><a href="{{ route('admin.leads.show', ['lead' => $duplicate] + ($modal ? ['modal' => 1] : [])) }}">#{{ $duplicate->id }} {{ $duplicate->name }}</a> — {{ $duplicate->phone }} · {{ $duplicate->status->label() }} · {{ $duplicate->created_at->format('d/m/Y') }}</li>@endforeach</ul>
</div>
@endif
<div class="lead-layout">
    <div>
        <div class="card"><h2>Thông tin {{ $lead->isManual() ? 'lead' : 'đăng ký' }}</h2><dl class="detail-list">
            <div><dt>Điện thoại</dt><dd>{{ $lead->phone }}</dd></div>
            <div><dt>Nguồn</dt><dd>{{ $lead->sourceLabel() }}@if($lead->webFormLabel())<div class="muted">{{ $lead->webFormLabel() }}</div>@endif</dd></div>
            <div class="wide"><dt>Địa chỉ</dt><dd>{{ $lead->fullAddress() ?? '—' }}</dd></div>
            <div><dt>Quan tâm</dt><dd>{{ $lead->interest ?: '—' }}</dd></div>
            @if($lead->examSchool)<div><dt>Trường đăng ký</dt><dd>{{ $lead->examSchool->name }}<div class="muted">{{ $lead->examSchool->province }}</div></dd></div>@endif
            <div><dt>Khóa học / gói</dt><dd>{{ collect([$courseName ?? $lead->course, $packageName])->filter()->implode(' · ') ?: '—' }}</dd></div>
            <div class="wide"><dt>{{ $lead->isManual() ? 'Ghi chú ban đầu' : 'Lời nhắn của khách' }}</dt><dd>{{ $lead->note ?: '—' }}</dd></div>
        </dl></div>

        <div class="card"><h2>Xử lý lead</h2>
            <form class="admin-form lead-form" method="post" action="{{ route('admin.leads.update', $lead) }}">
                @csrf @method('PUT') @if($modal)<input type="hidden" name="modal" value="1">@endif
                <div class="form-grid">
                    <label>Trạng thái <select name="status" required @disabled($lead->student)>@foreach(\App\Enums\LeadStatus::cases() as $case)<option value="{{ $case->value }}" @selected($statusValue === $case->value)>{{ $case->label() }}</option>@endforeach</select></label>
                    @if($lead->student)<input type="hidden" name="status" value="{{ $lead->status->value }}">@endif
                    <label>Người phụ trách
                        <select name="assigned_admin_id" data-select-filter="Tìm người phụ trách"><option value="">Chưa phân công</option>@foreach($admins as $admin)<option value="{{ $admin->id }}" @selected((string) old('assigned_admin_id', $lead->assigned_admin_id) === (string) $admin->id)>{{ $admin->name }}</option>@endforeach</select>
                    </label>
                    <label>Lịch hẹn <small class="muted">bắt buộc khi Hẹn gặp</small><input type="datetime-local" name="appointment_at" value="{{ old('appointment_at', $lead->appointment_at?->format('Y-m-d\TH:i')) }}"></label>
                    <label>Lý do thất bại <small class="muted">bắt buộc khi Thất bại</small><input name="lost_reason" value="{{ old('lost_reason', $lead->lost_reason) }}" maxlength="255"></label>
                    <label class="full">Email <input type="email" name="email" value="{{ old('email', $lead->email) }}" maxlength="255"></label>
                    @include('admin.partials.address-fields', ['record' => $lead])
                </div>
                <div><button class="btn" type="submit">Lưu xử lý</button></div>
            </form>
        </div>

        <div class="card"><h2>Hồ sơ học viên</h2>
            @if($lead->student)
                <p>Đã tạo hồ sơ <strong>#{{ $lead->student->id }}</strong> ngày {{ $lead->student->created_at->format('d/m/Y') }}. <a href="{{ route('admin.students.index', ['q' => $lead->phone]) }}" @if($modal) target="_top" @endif>Xem hồ sơ →</a></p>
            @elseif($lead->status === \App\Enums\LeadStatus::Won)
                <form method="post" action="{{ route('admin.leads.convert', $lead) }}">@csrf @if($modal)<input type="hidden" name="modal" value="1">@endif
                    <p class="muted">Tạo hồ sơ học viên từ thông tin lead. Lead được giữ nguyên để tra cứu lịch sử tư vấn.</p>
                    <button class="btn" type="submit">Chuyển thành hồ sơ học viên</button>
                </form>
            @else
                <p class="muted">Chuyển trạng thái sang <strong>Đã chốt</strong> để tạo hồ sơ học viên.</p>
            @endif
        </div>
    </div>

    <div class="card"><h2>Tiến trình chăm sóc</h2>
        <form class="admin-form note-form" method="post" action="{{ route('admin.leads.notes.store', $lead) }}">
            @csrf @if($modal)<input type="hidden" name="modal" value="1">@endif
            <label>Ghi chú mới <textarea name="body" rows="3" maxlength="2000" required placeholder="Đã gọi, khách hẹn cuối tuần xem sân tập...">{{ old('body') }}</textarea></label>
            <div><button class="btn gh" type="submit">Thêm ghi chú</button></div>
        </form>
        <ol class="timeline">
            @foreach($lead->activities as $activity)
                <li @class(['is-note' => $activity->type === 'note'])><div class="timeline-head"><strong>{{ $activity->label() }}</strong><span class="muted">{{ $activity->created_at->format('d/m/Y H:i') }} · {{ $activity->admin?->name ?? 'Hệ thống' }}</span></div>@if($activity->body)<p>{{ $activity->body }}</p>@endif</li>
            @endforeach
            @unless($lead->isManual())<li><div class="timeline-head"><strong>Tiếp nhận lead</strong><span class="muted">{{ $lead->created_at->format('d/m/Y H:i') }}</span></div><p>Yêu cầu web từ {{ $lead->webFormLabel() }}</p></li>@endunless
        </ol>
    </div>
</div>
@endsection
