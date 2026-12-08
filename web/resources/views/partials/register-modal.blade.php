<x-modal id="register-modal" title="Đăng Ký Khóa Học" subtitle="Bước 3 / 3 · Để lại thông tin tư vấn">
    <form method="post" action="{{ route('lead.store') }}" class="p-6 space-y-4">
        <x-lead-hidden source="register" />
        <div>
            <label for="register-name" class="field-label">Họ và tên học viên *</label>
            <input id="register-name" name="name" type="text" required maxlength="100" autocomplete="name" placeholder="Nguyễn Văn A" class="field">
        </div>
        <div>
            <label for="register-phone" class="field-label">Số điện thoại liên hệ *</label>
            <input id="register-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel" placeholder="0909 xxx xxx" class="field">
        </div>
        <div>
            <label for="register-course" class="field-label">Khóa học đăng ký</label>
            <input id="register-course" name="course" type="text" readonly value="{{ $course['name'] }}" class="field bg-gray-50 font-semibold text-red-700">
        </div>
        <div>
            <label for="register-package" class="field-label">Gói đăng ký</label>
            <input id="register-package" name="package" type="text" readonly class="field bg-gray-50 font-semibold text-red-700">
        </div>
        <p class="text-xs text-gray-500">Giá và quyền lợi gói chỉ mang tính minh họa; tư vấn viên sẽ xác nhận chi tiết.</p>
        <button type="submit" class="w-full py-3 rounded-xl bg-red-gradient text-white font-bold shadow hover:opacity-95 transition">Xác Nhận Đăng Ký Ngay</button>
    </form>
</x-modal>
