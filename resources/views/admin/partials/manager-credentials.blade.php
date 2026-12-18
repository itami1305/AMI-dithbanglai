{{-- Tài khoản điều hành vừa tạo. Mật khẩu chỉ có trong lần tải trang này, sau đó phải đặt lại. --}}
@if(session(\App\Services\App\SchoolManagerAccounts::FLASH))
@php($accounts = decrypt(session(\App\Services\App\SchoolManagerAccounts::FLASH)))
<div class="card" role="status"><h2>Tài khoản điều hành vừa tạo</h2>
    <p class="muted">Mật khẩu chỉ hiện một lần. Hãy sao chép và gửi riêng cho trường trước khi rời trang; nếu lỡ mất thì đặt lại trong trang sửa trường. Trường dùng tài khoản này để đăng nhập app và trang quản trị tại {{ route('teacher.login') }}.</p>
    <div class="table-wrap"><table class="app-table"><thead><tr><th>Trường</th><th>Số đăng nhập</th><th>Mật khẩu</th></tr></thead><tbody>
    @foreach($accounts as $account)<tr><td>{{ $account['school'] }}</td><td>{{ $account['phone'] }}</td><td><code>{{ $account['password'] }}</code></td></tr>@endforeach
    </tbody></table></div>
</div>
@endif
