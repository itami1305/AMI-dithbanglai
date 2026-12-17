<footer class="bg-gray-900 text-gray-300 pt-14 pb-8 border-t-4 border-red-600">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 pb-10 border-b border-gray-800">
            <div class="col-span-1 md:col-span-2 space-y-4">
                <div class="inline-block bg-white px-3 py-1.5 rounded-xl">
                    <img src="{{ asset(config('site.footer_logo') ?: 'images/logo-ami.webp') }}" alt="{{ config('site.name') }}" loading="lazy" class="h-[60px] w-auto max-w-[220px] object-contain">
                </div>
                <p class="text-sm text-gray-400 max-w-md leading-relaxed">
                    <strong>{{ config('site.name') }}</strong> – Nền tảng đào tạo lái xe hiện đại, đồng hành cùng hàng trăm nghìn học viên chinh phục tấm bằng lái an toàn, vững tay lái trên mọi hành trình.
                </p>
            </div>
            <div>
                <p class="text-white font-bold text-sm uppercase tracking-wider mb-4">Danh Mục Nhanh</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('courses.index') }}" class="hover:text-red-400 transition">Các khóa đào tạo GPLX</a></li>
                    <li><a href="{{ route('quiz.show') }}" class="hover:text-red-400 transition">Thi thử 600 câu lý thuyết</a></li>
                    <li><a href="{{ route('critical.index') }}" class="hover:text-red-400 transition">60 câu điểm liệt</a></li>
                    <li><a href="{{ route('tips') }}" class="hover:text-red-400 transition">Mẹo ôn thi &amp; Sa hình</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-red-400 transition">Liên hệ tư vấn</a></li>
                    <li><a href="{{ route('privacy') }}" class="hover:text-red-400 transition">Chính sách bảo mật</a></li>
                    <li><a href="{{ route('account-deletion') }}" class="hover:text-red-400 transition">Xóa tài khoản ứng dụng</a></li>
                </ul>
            </div>
            <div>
                <p class="text-white font-bold text-sm uppercase tracking-wider mb-4">Hỗ Trợ Học Viên</p>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><x-icon name="phone" class="text-red-500 mr-2" /><a href="tel:{{ preg_replace('/\D/', '', config('site.hotline')) }}">{{ config('site.hotline') }}</a></li>
                    <li><x-icon name="envelope" class="text-red-500 mr-2" /><a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a></li>
                    <li><x-icon name="globe" class="text-red-500 mr-2" />{{ config('site.website') }}</li>
                </ul>
            </div>
        </div>
        <div class="pt-6 text-center text-xs text-gray-500">© {{ date('Y') }} {{ config('site.name') }}.</div>
    </div>
</footer>
