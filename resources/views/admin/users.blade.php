@extends('admin.layout')
@section('title', 'Tài khoản quản trị')
@section('content')
<div class="top"><h1>Tài khoản quản trị</h1><a class="btn" data-modal-url href="{{ route('admin.users.create') }}">+ Thêm tài khoản</a></div>
<div class="card"><h2>Danh sách tài khoản</h2><div class="table-wrap"><table class="users-table"><thead><tr><th>Tài khoản</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($users as $user)
<tr><td><strong>{{ $user->name }}</strong><small class="user-email">{{ $user->email }}</small></td><td><span class="tag {{ $user->is_active ? 't-ok' : 't-w' }}">{{ $user->is_active ? 'Hoạt động' : 'Tạm khóa' }}</span></td><td><a class="btn gh icon-btn" data-modal-url href="{{ route('admin.users.edit', $user) }}" aria-label="Sửa tài khoản {{ $user->name }}" title="Sửa"><x-admin.icon name="edit" /></a></td></tr>
@empty
<tr><td colspan="3">Chưa có tài khoản.</td></tr>
@endforelse
</tbody></table></div>{{ $users->links() }}</div>
@endsection
