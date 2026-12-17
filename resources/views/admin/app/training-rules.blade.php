@extends('admin.layout')
@section('title', 'Quy định đào tạo')
@section('content')
<div class="top"><div><div class="eyebrow">App di động</div><h1>Quy định đào tạo</h1></div></div>
@include('admin.app.partials.rules-tabs', ['tab' => 'sets'])
<p class="muted rules-intro">Có luật mới: nhân bản bộ đang dùng, sửa số liệu và ngày hiệu lực, xem trước rồi ban hành. Học viên nhận mức theo ngày khai giảng của khóa, hồ sơ cũ không đổi.</p>
<div class="card"><div class="table-wrap"><table class="app-table"><thead><tr><th>Bộ quy định</th><th>Hiệu lực</th><th>Trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@foreach($sets as $set)
<tr>
    <td><strong>{{ $set->name }}</strong><div class="muted">{{ $set->document_no }}</div></td>
    <td>Từ {{ $set->effective_from->format('d/m/Y') }}<div class="muted">{{ $set->enrollments_count }} hồ sơ</div></td>
    <td><span class="tag {{ $set->status->tone() }}">{{ $set->status->label() }}</span>@if($set->is($current)) <span class="tag t-n">Đang áp dụng</span>@endif</td>
    <td><div class="app-links"><a class="btn gh sm" data-modal-url href="{{ route('admin.training-rules.edit', $set) }}" aria-label="{{ $set->isDraft() ? 'Sửa' : 'Xem' }} {{ $set->name }}">{{ $set->isDraft() ? 'Sửa' : 'Xem' }}</a>
        @if($set->isDraft())<form method="post" action="{{ route('admin.training-rules.destroy', $set) }}" onsubmit="return confirm('Xóa bản nháp này?')">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Xóa</button></form>
        @else<form method="post" action="{{ route('admin.training-rules.copy', $set) }}">@csrf<button class="btn gh sm" type="submit">Nhân bản</button></form>@endif</div></td>
</tr>
@endforeach
</tbody></table></div>{{ $sets->links() }}</div>
@endsection
