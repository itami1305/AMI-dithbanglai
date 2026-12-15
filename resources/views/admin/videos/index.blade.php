@extends('admin.layout')
@section('title', $kind->label())
@section('content')
<div class="top"><div><div class="eyebrow">Trang chủ</div><h1>{{ $kind->label() }}</h1></div><div class="top-actions"><a class="btn" href="{{ route($kind->routePrefix().'create') }}" data-modal-url>+ Thêm video</a></div></div>
<p class="muted">Video hiển thị ở khung phát "{{ $kind->label() }}" trên trang chủ, theo thứ tự tăng dần. Video chưa có link YouTube hiện nhãn "Sắp ra mắt".</p>
<div class="card">@include('admin.videos.table'){{ $videos->links() }}</div>
@endsection
