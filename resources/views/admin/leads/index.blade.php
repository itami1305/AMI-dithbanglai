@extends('admin.layout')
@section('title', 'Lead tư vấn')
@section('content')
<div class="top"><div><div class="eyebrow">Tuyển sinh</div><h1>Lead tư vấn</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('admin.leads.create') }}">+ Tạo lead</a><a class="btn gh" href="{{ route('admin.students.index') }}">Hồ sơ học viên</a></div></div>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('admin.leads.index', array_filter(['q' => $term, 'assignee' => $assignee, 'source' => $source])) }}" @class(['chip', 'on' => ! $status]) @if(! $status) aria-current="page" @endif>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\LeadStatus::cases() as $case)
        <a href="{{ route('admin.leads.index', array_filter(['q' => $term, 'assignee' => $assignee, 'source' => $source, 'status' => $case->value])) }}" @class(['chip', 'on' => $status === $case]) @if($status === $case) aria-current="page" @endif>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>
    @endforeach
</nav>
<form class="bar" method="get">
    @if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
    <input name="q" value="{{ $term }}" placeholder="Tìm theo tên, số điện thoại hoặc email" aria-label="Tìm lead">
    <select name="assignee" aria-label="Lọc theo người phụ trách">
        <option value="">Mọi người phụ trách</option>
        <option value="me" @selected($assignee === 'me')>Của tôi</option>
        <option value="none" @selected($assignee === 'none')>Chưa phân công</option>
    </select>
    <select name="source" aria-label="Lọc theo nguồn">
        <option value="">Mọi nguồn</option>
        <option value="web" @selected($source === 'web')>Yêu cầu web</option>
        <option value="manual" @selected($source === 'manual')>Tự tạo</option>
    </select>
    <button class="btn" type="submit">Lọc</button>
</form>
<div class="card"><div class="table-wrap"><table class="leads-table"><thead><tr><th>Khách hàng</th><th>Nhu cầu</th><th>Trạng thái</th><th>Ghi chú</th><th>Phụ trách</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse ($leads as $lead)
<tr>
    <td><strong>{{ $lead->name }}</strong><div>{{ $lead->phone }}</div>@if($lead->email)<div class="muted">{{ $lead->email }}</div>@endif @if($lead->duplicate_count)<span class="tag t-w" title="Có {{ $lead->duplicate_count }} lead khác cùng số điện thoại">Trùng SĐT</span>@endif</td>
    <td>{{ ($lead->course ? ($courseNames[$lead->course] ?? $lead->course) : null) ?: ($lead->interest ?: '—') }}@if($lead->package || $lead->province)<div class="muted">{{ collect([$lead->package ? ($packageNames[$lead->course.'/'.$lead->package] ?? $lead->package) : null, $lead->province])->filter()->implode(' · ') }}</div>@endif<div class="muted">{{ $lead->sourceLabel() }} · {{ $lead->created_at->format('d/m/Y') }}</div></td>
    <td><span class="tag {{ $lead->status->tone() }}">{{ $lead->status->label() }}</span>@if($lead->student)<div><span class="tag t-ok">Đã có hồ sơ</span></div>@endif @if($lead->appointment_at && $lead->status === \App\Enums\LeadStatus::Appointment)<div class="muted">Hẹn {{ $lead->appointment_at->format('d/m H:i') }}</div>@endif</td>
    <td>@if($lead->latestActivities->isNotEmpty())<ul class="notes-list">@foreach($lead->latestActivities as $activity)<li><span class="muted">{{ $activity->created_at->format('d/m') }}</span> @if($activity->type !== 'note')<span class="tag t-w">{{ \App\Models\LeadActivity::TYPES[$activity->type] ?? $activity->type }}</span> @endif{{ $activity->body }}</li>@endforeach</ul>@else<span class="muted">—</span>@endif</td>
    <td>@if($lead->assignee){{ $lead->assignee->name }}@else<span class="muted">Chưa phân công</span>@endif</td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.leads.show', $lead) }}" aria-label="Xử lý lead {{ $lead->name }}">Xử lý</a></td>
</tr>
@empty<tr><td colspan="6" class="empty">Không có lead phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $leads->links() }}</div>
@endsection
