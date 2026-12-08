@extends('admin.layout')
@section('title', 'Đăng ký tư vấn')
@section('content')
<h1>Đăng ký tư vấn</h1>
<form class="search-form" method="get"><input name="q" value="{{ request('q') }}" placeholder="Tên hoặc số điện thoại" aria-label="Tìm đăng ký tư vấn"><button class="btn" type="submit">Tìm</button></form>
<div class="table-wrap"><table><thead><tr><th>Thời gian</th><th>Tên</th><th>Điện thoại</th><th>Quan tâm</th><th>Khóa học</th><th>Gói</th><th>Ghi chú</th><th>Nguồn</th></tr></thead><tbody>
@foreach ($leads as $lead)
<tr><td>{{ $lead->created_at }}</td><td>{{ $lead->name }}</td><td>{{ $lead->phone }}</td><td>{{ $lead->interest }}</td><td>{{ $lead->course }}</td><td>{{ $lead->package }}</td><td>{{ $lead->note }}</td><td>{{ $lead->source }}</td></tr>
@endforeach
</tbody></table></div>
{{ $leads->links() }}
@endsection
