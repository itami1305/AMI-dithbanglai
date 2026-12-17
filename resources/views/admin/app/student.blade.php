@extends('admin.layout')
@section('title', 'App: '.$student->name)
@section('content')
@php($enrollment = $student->enrollment)
@include('admin.app.partials.head', ['eyebrow' => 'Dữ liệu app học viên · '.$student->phone, 'heading' => $student->name, 'back' => 'admin.students.index', 'tag' => [$volume['state']->tone(), 'Tiến độ '.$volume['percent'].'% · '.$volume['state']->label()]])
<div class="lead-layout">
    <div>
        <div class="card"><h2>Ghi danh</h2>
            <p class="muted">Học viên chỉ thấy ca của giáo viên thuộc trường này, và chỉ đặt lịch được khi trạng thái là Đang học.</p>
            <form class="admin-form" method="post" action="{{ route('admin.students.app.enrollment', $student) }}">@include('admin.partials.modal-field') @method('PUT')
                <div class="form-grid">
                    <label class="full">Trường <select name="exam_school_id" data-select-filter="Tìm trường" required><option value="">Chọn trường</option>@foreach($schools as $school)<option value="{{ $school->id }}" @selected((string) old('exam_school_id', $enrollment?->exam_school_id) === (string) $school->id)>{{ $school->name }}</option>@endforeach</select></label>
                    <label>Hạng <select name="license_class_code" required>@foreach($classes as $class)<option value="{{ $class->code }}" @selected(old('license_class_code', $enrollment?->license_class_code ?? 'B') === $class->code)>{{ $class->name }}</option>@endforeach</select></label>
                    @include('admin.app.partials.course-select', ['selectedCourse' => $enrollment?->training_course_id, 'selectedProgram' => $enrollment?->program?->value])
                    @if($enrollment?->course_code && ! $enrollment->training_course_id)<p class="muted full">Mã khóa nhập tay trước đây: {{ $enrollment->course_code }}. Mã này được giữ đến khi bạn chọn khóa hoặc đổi trường, hạng.</p>@endif
                    <label>Trạng thái <select name="status">@foreach(\App\Models\Enrollment::STATUSES as $value => $label)<option value="{{ $value }}" @selected(old('status', $enrollment?->status ?? 'studying') === $value)>{{ $label }}</option>@endforeach</select></label>
                    <label>Số buổi thực hành trong gói <input type="number" name="session_quota" value="{{ old('session_quota', $enrollment?->session_quota) }}" min="1" max="500" placeholder="Để trống nếu không giới hạn"></label>
                    <label>Ngày hoàn thành khóa <input type="date" name="completed_at" value="{{ old('completed_at', $enrollment?->completed_at?->toDateString()) }}"></label>
                </div>
                <div><button class="btn" type="submit">Lưu ghi danh</button></div>
            </form>
        </div>

        @includeWhen($enrollment, 'admin.app.partials.volume')

        <div class="card"><h2>Học phí <span class="tag {{ $student->charges->isEmpty() ? 't-r' : ($student->debt() > 0 ? 't-w' : 't-ok') }}">{{ $student->charges->isEmpty() ? 'Chưa lập học phí' : ($student->debt() > 0 ? 'Còn nợ '.number_format($student->debt(), 0, ',', '.').'đ' : 'Không nợ') }}</span></h2>
            @if($student->charges->isEmpty())
            <div class="warn-box" role="note">Chưa lập học phí nên học viên chưa xếp thi được.@if($student->installments->isNotEmpty()) Hãy thêm khoản phải đóng bên dưới.@endif</div>
            @if($student->installments->isEmpty())<p><a class="btn" href="{{ route('admin.students.app.tuition.create', ['student' => $student] + (request()->boolean('modal') ? ['modal' => 1] : [])) }}">Lập học phí</a></p>@endif
            @endif
            @include('admin.app.partials.money', ['title' => 'Khoản phải đóng', 'kind' => 'charges', 'removable' => true, 'rows' => $student->charges->map(fn ($row) => [$row->id, $row->name, null, $row->amount])])
            @include('admin.app.partials.money', ['title' => 'Lịch đóng theo đợt', 'kind' => 'installments', 'removable' => true, 'rows' => $student->installments->map(fn ($row) => [$row->id, $row->name, 'Hạn '.$row->due_date->format('d/m/Y'), $row->amount])])
            @include('admin.app.partials.money', ['title' => 'Đã thu', 'kind' => 'payments', 'removable' => false, 'rows' => $student->payments->map(fn ($row) => [$row->id, \App\Models\StudentPayment::METHODS[$row->method] ?? $row->method, $row->paid_at->format('d/m/Y').($row->note ? ' · '.$row->note : ''), $row->amount])])
            <p class="muted">Khoản đã thu không sửa hay xóa được. Ghi nhầm thì thêm khoản "Điều chỉnh" với số âm.</p>
        </div>
    </div>
    <div>
        @include('admin.app.partials.account', ['owner' => $student, 'saveUrl' => route('admin.students.app.account', $student), 'toggleUrl' => route('admin.students.app.account.active', $student)])
        <div class="card"><h2>Thông tin cá nhân</h2>
            <form class="admin-form" method="post" action="{{ route('admin.students.app.profile', $student) }}">@include('admin.partials.modal-field') @method('PUT')
                <label>Họ tên <input name="name" value="{{ old('name', $student->name) }}" maxlength="100" required></label>
                <label>Ngày sinh <input type="date" name="birth_date" value="{{ old('birth_date', $student->birth_date?->toDateString()) }}"></label>
                <label>Số CCCD/CMND <input name="id_number" value="{{ old('id_number', $student->id_number) }}" maxlength="12" inputmode="numeric"></label>
                <div><button class="btn" type="submit">Lưu thông tin</button></div>
            </form>
        </div>
        <div class="card"><h2>Giấy tờ</h2>
            @php($documents = $student->documents->keyBy('type'))
            @foreach(\App\Models\StudentDocument::TYPES as $type => $label)
                @php($document = $documents->get($type))
                <div class="app-doc"><div class="app-doc-head"><strong>{{ $label }}</strong>@if($document)<span class="tag {{ ['approved' => 't-ok', 'rejected' => 't-r'][$document->status] ?? 't-w' }}">{{ \App\Models\StudentDocument::STATUSES[$document->status] }}</span>@else<span class="tag t-n">Chưa nộp</span>@endif</div>
                @if($document)
                    <p class="muted"><a href="{{ route('admin.students.app.document', [$student, $document]) }}" target="_blank" rel="noopener">Xem tệp</a> · nộp {{ $document->updated_at->format('d/m/Y') }}@if($document->expires_at) · hạn {{ $document->expires_at->format('d/m/Y') }}@endif @if($document->review_note) · {{ $document->review_note }}@endif</p>
                    <details class="app-add"><summary>Duyệt giấy tờ</summary><form class="admin-form" method="post" action="{{ route('admin.students.app.document.review', [$student, $document]) }}">@include('admin.partials.modal-field') @method('PUT')
                        <label>Kết quả <select name="status"><option value="approved">Hợp lệ</option><option value="rejected">Cần nộp lại</option></select></label>
                        <label>Ngày hết hạn <input type="date" name="expires_at" value="{{ $document->expires_at?->toDateString() }}"></label>
                        <label>Lý do (khi cần nộp lại) <input name="review_note" maxlength="255"></label>
                        <button class="btn" type="submit">Lưu</button>
                    </form></details>
                @endif</div>
            @endforeach
        </div>
    </div>
</div>
@endsection
