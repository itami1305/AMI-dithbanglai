@extends('admin.layout')
@section('title', 'Trường thi')
@section('content')
<div class="top"><div><div class="eyebrow">Đối tác đào tạo</div><h1>Trường thi</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('admin.schools.create') }}">+ Thêm mới</a><a class="btn gh" href="{{ route('admin.content.schools.import.form') }}" data-modal-url>Nhập Excel</a></div></div>
@php($keep = array_filter($filters))
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('admin.schools.index', $keep) }}" @class(['chip', 'on' => ! $status]) @if(! $status) aria-current="page" @endif>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\SchoolStatus::cases() as $case)
        <a href="{{ route('admin.schools.index', $keep + ['status' => $case->value]) }}" @class(['chip', 'on' => $status === $case]) @if($status === $case) aria-current="page" @endif>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>
    @endforeach
</nav>
<form class="bar" method="get">
    @if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
    <input name="q" value="{{ $filters['q'] }}" placeholder="Tên, mã trường, MST, số giấy phép" aria-label="Tìm trường">
    <select name="province_code" aria-label="Lọc theo tỉnh/thành" data-select-filter="Tìm tỉnh/thành">
        <option value="">Mọi tỉnh/thành</option>
        @foreach($provinces as $code => $name)<option value="{{ $code }}" @selected($filters['province_code'] === (string) $code)>{{ $name }}</option>@endforeach
    </select>
    <select name="type" aria-label="Lọc theo loại cơ sở">
        <option value="">Mọi loại cơ sở</option>
        @foreach(\App\Enums\SchoolType::cases() as $type)<option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>@endforeach
    </select>
    <select name="eligibility" aria-label="Lọc theo điều kiện">
        <option value="">Mọi tình trạng</option>
        <option value="eligible" @selected($filters['eligibility'] === 'eligible')>Đủ điều kiện đào tạo</option>
        <option value="ineligible" @selected($filters['eligibility'] === 'ineligible')>Chưa đủ điều kiện đào tạo</option>
        <option value="expiring" @selected($filters['eligibility'] === 'expiring')>Giấy phép sắp hết hạn</option>
    </select>
    <button class="btn" type="submit">Lọc</button>
</form>
<div class="card"><div class="table-wrap"><table class="schools-table"><thead><tr><th>Trường</th><th>Giấy phép</th><th>Hạng đào tạo</th><th>Điều kiện</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($schools as $school)
@php($issues = $school->eligibilityIssues())
@php($warnings = $school->expiryWarnings())
<tr>
    <td><strong>{{ $school->name }}</strong>@unless($school->status === \App\Enums\SchoolStatus::Active) <span class="tag {{ $school->status->tone() }}">{{ $school->status->label() }}</span>@endunless<div class="muted">{{ $school->code }} · {{ $school->type->label() }}</div><div class="muted">{{ $school->province }}@if($school->addressLine()) — {{ $school->addressLine() }}@endif</div></td>
    <td>
        @if($school->type->trains())<div>{{ $school->training_license_no ?: 'Chưa có GP đào tạo' }}</div>@if($school->training_license_expires_at)<div class="muted">HH {{ $school->training_license_expires_at->format('d/m/Y') }}</div>@endif @endif
        @if($school->type->examines())<div>{{ $school->exam_center_cert_no ? 'SH '.$school->exam_center_cert_no : 'Chưa có GCN sát hạch' }}@if($school->exam_center_grade) · loại {{ $school->exam_center_grade }}@endif</div>@if($school->exam_center_cert_expires_at)<div class="muted">HH {{ $school->exam_center_cert_expires_at->format('d/m/Y') }}</div>@endif @endif
    </td>
    <td>{{ $school->licenseClasses->pluck('code')->implode(', ') ?: '—' }}@if($school->training_capacity)<div class="muted">Lưu lượng {{ number_format($school->training_capacity, 0, ',', '.') }}</div>@endif</td>
    <td>
        @if($issues === [])<span class="tag t-ok">Đủ điều kiện</span>@else<span class="tag t-r">Chưa đủ</span><div class="muted">{{ $issues[0] }}@if(count($issues) > 1) (+{{ count($issues) - 1 }})@endif</div>@endif
        @foreach($warnings as $warning)<div><span class="tag t-w">{{ $warning }}</span></div>@endforeach
        <div class="muted">{{ $school->verified_at ? 'Đã đối chiếu '.$school->verified_at->format('d/m/Y') : 'Chưa đối chiếu giấy tờ' }}</div>
    </td>
    <td><div class="row-actions">
        @if($school->status === \App\Enums\SchoolStatus::Pending)
            <form method="post" action="{{ route('admin.schools.approve', $school) }}">@csrf<input type="hidden" name="return_status" value="{{ $status?->value }}"><button class="btn sm" type="submit" aria-label="Duyệt {{ $school->name }}">Duyệt</button></form>
        @endif
        <a class="btn gh sm" data-modal-url href="{{ route('admin.schools.edit', $school) }}" aria-label="Sửa {{ $school->name }}">Sửa</a>
    </div></td>
</tr>
@empty<tr><td colspan="5" class="empty">Không có trường phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $schools->links() }}</div>
@endsection
