{{-- Thẻ tài khoản app: $owner (Student|Teacher), $saveUrl, $toggleUrl --}}
@php($account = $owner->account)
<div class="card"><h2>Tài khoản app @if($account)<span class="tag {{ $account->is_active ? 't-ok' : 't-r' }}">{{ $account->is_active ? 'Đang mở' : 'Đã khóa' }}</span>@endif</h2>
    <p class="muted">@if($account)Đăng nhập bằng số {{ $account->phone }}. {{ $account->last_login_at ? 'Lần cuối '.$account->last_login_at->format('d/m/Y H:i') : 'Chưa đăng nhập lần nào' }}.@else Chưa có tài khoản. Đặt mật khẩu để tạo, số đăng nhập là {{ $owner->phone }}.@endif</p>
    <form class="admin-form" method="post" action="{{ $saveUrl }}" autocomplete="off">@include('admin.partials.modal-field')
        <label>{{ $account ? 'Mật khẩu mới' : 'Mật khẩu' }} <input type="password" name="password" minlength="8" maxlength="100" required autocomplete="new-password"></label>
        <div><button class="btn" type="submit">{{ $account ? 'Đặt lại mật khẩu' : 'Tạo tài khoản' }}</button></div>
    </form>
    @if($account)<form class="app-toggle" method="post" action="{{ $toggleUrl }}">@include('admin.partials.modal-field') @method('PUT')<button class="btn {{ $account->is_active ? 'danger' : 'gh' }}" type="submit">{{ $account->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}</button></form>@endif
</div>
