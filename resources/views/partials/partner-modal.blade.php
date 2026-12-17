@php
    $partnerErrors = $errors->partner;
    // Hai form dùng chung tên ô (phone, note...), nên form đối tác chỉ lấy lại dữ liệu cũ khi chính nó bị lỗi.
    $po = fn (string $key, mixed $default = null): mixed => $partnerErrors->any() ? old($key, $default) : $default;
    $provinceCode = (string) $po('province_code');
    $wardId = (string) $po('ward_id');
@endphp
<x-modal id="partner-modal" title="Đăng Ký Trường Đối Tác" subtitle="AMI sẽ liên hệ xác minh giấy phép và trao đổi hợp tác" width="max-w-2xl" :open="$partnerErrors->any() || (request('dang-ky') === 'doi-tac' && ! session('partner_sent'))">
    <form method="post" action="{{ route('partner.store') }}" class="p-6">
        @csrf
        <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        @if ($partnerErrors->any())
            <div role="alert" class="mb-4 rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">
                <p class="font-semibold">Chưa gửi được đăng ký:</p>
                <ul class="mt-1 list-disc pl-5">@foreach ($partnerErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label for="partner-school" class="field-label">Tên trường / trung tâm *</label>
                <input id="partner-school" name="school_name" type="text" required maxlength="200" value="{{ $po('school_name') }}" placeholder="Trung tâm đào tạo lái xe..." class="field">
            </div>
            <div>
                <label for="partner-type" class="field-label">Loại cơ sở *</label>
                <select id="partner-type" name="type" required class="field bg-white">
                    @foreach (\App\Enums\SchoolType::cases() as $type)<option value="{{ $type->value }}" @selected($po('type', \App\Enums\SchoolType::Both->value) === $type->value)>{{ $type->label() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="partner-license" class="field-label">Số giấy phép đào tạo</label>
                <input id="partner-license" name="training_license_no" type="text" maxlength="50" value="{{ $po('training_license_no') }}" class="field">
            </div>
            <div>
                <label for="partner-contact" class="field-label">Người liên hệ *</label>
                <input id="partner-contact" name="contact_name" type="text" required maxlength="100" autocomplete="name" value="{{ $po('contact_name') }}" class="field">
            </div>
            <div>
                <label for="partner-title" class="field-label">Chức vụ</label>
                <input id="partner-title" name="contact_title" type="text" maxlength="100" autocomplete="organization-title" value="{{ $po('contact_title') }}" class="field">
            </div>
            <div>
                <label for="partner-phone" class="field-label">Số điện thoại *</label>
                <input id="partner-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel" value="{{ $po('phone') }}" placeholder="09xx xxx xxx" class="field">
            </div>
            <div>
                <label for="partner-email" class="field-label">Email</label>
                <input id="partner-email" name="email" type="email" maxlength="150" autocomplete="email" value="{{ $po('email') }}" class="field">
            </div>
            <div>
                <label for="partner-province" class="field-label">Tỉnh / thành *</label>
                <select id="partner-province" name="province_code" required data-ward-target="ward_id" data-ward-url="{{ route('address.wards') }}" class="field bg-white">
                    <option value="">Chọn tỉnh/thành</option>
                    @foreach ($addressProvinces as $code => $name)<option value="{{ $code }}" @selected($provinceCode === (string) $code)>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="partner-ward" class="field-label">Xã / phường *</label>
                <select id="partner-ward" name="ward_id" required @disabled($provinceCode === '') class="field bg-white disabled:bg-gray-50">
                    <option value="">{{ $provinceCode === '' ? 'Chọn tỉnh/thành trước' : 'Chọn xã/phường' }}</option>
                    @foreach (\App\Support\VietnamAddress::wards($provinceCode ?: null) as $code => $name)<option value="{{ $code }}" @selected($wardId === (string) $code)>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="partner-address" class="field-label">Địa chỉ chi tiết *</label>
                <input id="partner-address" name="address_detail" type="text" required maxlength="255" value="{{ $po('address_detail') }}" placeholder="Số nhà, tên đường, thôn/xóm..." class="field">
            </div>
            <div class="sm:col-span-2">
                <label for="partner-note" class="field-label">Ghi chú</label>
                <textarea id="partner-note" name="note" rows="2" maxlength="1000" placeholder="Hạng đào tạo, lưu lượng, sân sát hạch..." class="field">{{ $po('note') }}</textarea>
            </div>
        </div>
        <button type="submit" class="mt-5 w-full py-3 rounded-xl bg-gray-900 text-white font-bold shadow hover:bg-black transition">Gửi Đăng Ký Đối Tác</button>
    </form>
</x-modal>
