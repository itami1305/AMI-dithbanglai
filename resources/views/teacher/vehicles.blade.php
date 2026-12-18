@extends('teacher.layout')
@section('title', 'Xe tập lái')
@section('content')
@php($keep = array_filter(['q' => $term]))
<div class="top"><div><div class="eyebrow">Xe của trường</div><h1>Xe tập lái</h1></div><div class="top-actions"><a class="btn" data-modal-url href="{{ route('teacher.vehicles.create') }}">+ Thêm xe</a></div></div>
<nav class="chips" aria-label="Lọc theo trạng thái">
    <a href="{{ route('teacher.vehicles.index', $keep) }}" @class(['chip', 'on' => ! $status && ! $expiring])>Tất cả <b>{{ $counts->sum() }}</b></a>
    @foreach(\App\Enums\VehicleStatus::cases() as $case)<a href="{{ route('teacher.vehicles.index', $keep + ['status' => $case->value]) }}" @class(['chip', 'on' => $status === $case])>{{ $case->label() }} <b>{{ $counts[$case->value] ?? 0 }}</b></a>@endforeach
    <a href="{{ route('teacher.vehicles.index', $keep + ['expiring' => 1]) }}" @class(['chip', 'on' => $expiring])>Giấy tờ cần gia hạn <b>{{ $expiringTotal }}</b></a>
</nav>
<form class="bar" method="get">@if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif @if($expiring)<input type="hidden" name="expiring" value="1">@endif<input name="q" value="{{ $term }}" placeholder="Tìm theo biển số hoặc tên xe" aria-label="Tìm xe"><button class="btn" type="submit">Tìm kiếm</button></form>
<div class="card"><div class="table-wrap"><table class="app-table school-courses"><thead><tr><th>Xe</th><th>Giấy tờ</th><th>Phụ trách, trạng thái</th><th><span class="sr-only">Thao tác</span></th></tr></thead><tbody>
@forelse($vehicles as $vehicle)
<tr>
    <td><strong>{{ $vehicle->plate }}</strong><div>{{ $vehicle->name }}</div><div class="muted">Hạng {{ $vehicle->license_class_code }} · {{ \App\Models\TrainingVehicle::TRANSMISSIONS[$vehicle->transmission] }}</div></td>
    <td>@foreach(\App\Models\TrainingVehicle::PAPERS as $column => $label)<div class="muted">{{ $label }}: {{ $vehicle->{$column}?->format('d/m/Y') ?? 'chưa khai' }}</div>@endforeach @if($vehicle->warnings() !== [])<span class="tag {{ $vehicle->expiredPaperOn(today()) ? 't-r' : 't-w' }}">{{ $vehicle->expiredPaperOn(today()) ? 'Đã hết hạn' : 'Sắp hết hạn' }}</span>@endif</td>
    <td>{{ $vehicle->teacher?->name ?? 'Chưa giao ai' }}<div class="muted">{{ $vehicle->upcoming_count }} ca sắp tới</div><span class="tag {{ $vehicle->status->tone() }}">{{ $vehicle->status->label() }}</span></td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('teacher.vehicles.edit', $vehicle->id) }}" aria-label="Sửa xe {{ $vehicle->plate }}">Sửa</a></td>
</tr>
@empty<tr><td colspan="4" class="empty">Chưa có xe phù hợp</td></tr>@endforelse
</tbody></table></div>{{ $vehicles->links() }}</div>
@endsection
