@if (session('lead_sent'))
    <div role="status" class="bg-green-50 border-b border-green-200 text-green-800 text-sm font-semibold text-center px-4 py-3">
        Cảm ơn bạn đã đăng ký tại {{ config('site.name') }}! Chuyên viên tư vấn sẽ liên hệ lại qua số điện thoại của bạn trong ít phút.
    </div>
@endif
@if ($errors->lead->any())
    <div role="alert" class="bg-amber-50 border-b border-amber-200 text-amber-900 text-sm font-semibold text-center px-4 py-3">
        Chưa gửi được yêu cầu: {{ implode(' ', $errors->lead->all()) }}
    </div>
@endif
