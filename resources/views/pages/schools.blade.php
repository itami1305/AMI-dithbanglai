@extends('layouts.app', [
    'title' => 'Trường thi bằng lái xe theo tỉnh/thành',
    'description' => 'Danh sách trường đào tạo và sát hạch lái xe đối tác của AMI theo tỉnh/thành. Đăng ký học tại trường gần bạn hoặc đăng ký trở thành trường đối tác.',
    'canonical' => route('schools'),
    'breadcrumbs' => ['Trường thi' => route('schools')],
    'scripts' => ['resources/js/schools.js'],
])

@php
    $partnerErrors = $errors->partner;
    // Hai form dùng chung tên ô (phone, note...), nên form đối tác chỉ lấy lại dữ liệu cũ khi chính nó bị lỗi.
    $po = fn (string $key, mixed $default = null): mixed => $partnerErrors->any() ? old($key, $default) : $default;
    $provinceCode = (string) $po('province_code');
    $wardId = (string) $po('ward_id');
    // Mở lại popup khi form đăng ký học bị lỗi, hoặc khi mở bằng liên kết ?truong= (không có JavaScript).
    $leadFailed = old('source') === 'school' && $errors->lead->any();
@endphp

@section('content')
<section class="bg-gray-50 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-gray-900">Trường Thi Bằng Lái Xe</h1>
                <p class="mt-2 text-gray-600">Chọn trường đào tạo và sát hạch gần bạn để đăng ký học.</p>
            </div>
            <a href="{{ route('schools', ['dang-ky' => 'doi-tac']) }}" data-open-modal="partner-modal" class="inline-flex items-center justify-center gap-2 shrink-0 px-5 py-3 rounded-xl bg-gray-900 text-white text-sm font-bold shadow hover:bg-black transition"><x-icon name="graduation-cap" /> Đăng ký trường đối tác</a>
        </div>

        @if (session('partner_sent'))
            <p role="status" class="mt-6 rounded-xl bg-green-50 border border-green-200 p-4 text-sm font-semibold text-green-800">Cảm ơn bạn đã đăng ký trường đối tác! AMI sẽ liên hệ trong 1–2 ngày làm việc.</p>
        @endif

        <form id="school-filters" method="get" action="{{ route('schools') }}" class="mt-8 flex flex-col sm:flex-row sm:items-end gap-3 bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex-1 sm:max-w-md">
                <label for="school-province" class="block text-sm font-semibold mb-2">Tỉnh / thành</label>
                <select id="school-province" name="tinh" class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white">
                    <option value="">Tất cả tỉnh / thành</option>
                    @foreach ($provinces as $name)<option value="{{ $name }}" @selected($province === $name)>{{ $name }}</option>@endforeach
                </select>
            </div>
            <noscript><button type="submit" class="px-4 py-2.5 rounded-xl bg-red-700 text-white font-semibold">Lọc</button></noscript>
            <a href="{{ route('schools') }}" class="text-center px-4 py-2.5 rounded-xl border border-red-700 text-red-700 font-semibold hover:bg-red-50">Xóa bộ lọc</a>
            <p role="status" class="sm:ml-auto sm:pb-2.5 text-sm font-semibold text-gray-600">{{ $schools->total() }} trường {{ $province !== '' ? 'tại '.$province : 'trên toàn quốc' }}</p>
        </form>

        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($schools as $school)
                <article class="flex flex-col h-full rounded-2xl bg-white border border-gray-100 p-6 shadow-sm">
                    <span class="self-start text-xs font-semibold text-red-700 bg-red-50 rounded-full px-2.5 py-1">{{ $school->type->label() }}</span>
                    <h2 class="mt-3 text-lg font-bold text-gray-900">{{ $school->name }}</h2>
                    <ul class="mt-3 space-y-1.5 text-sm text-gray-600">
                        <li class="flex gap-2"><x-icon name="location-dot" class="mt-1 text-red-700 shrink-0" /><span>{{ collect([$school->addressLine(), $school->province])->filter()->implode(', ') }}</span></li>
                        @if ($school->phone)<li class="flex gap-2"><x-icon name="phone" class="mt-1 text-red-700 shrink-0" /><a href="tel:{{ preg_replace('/\D/', '', $school->phone) }}" class="font-semibold text-gray-800 hover:text-red-700">{{ $school->phone }}</a></li>@endif
                        @if ($school->licenseClasses->isNotEmpty())<li class="flex gap-2"><x-icon name="car" class="mt-1 text-red-700 shrink-0" /><span>Hạng {{ $school->licenseClasses->pluck('code')->implode(', ') }}</span></li>@endif
                    </ul>
                    <div class="mt-auto pt-5">
                        <a href="{{ route('schools', array_filter(['tinh' => $province, 'page' => request('page'), 'truong' => $school->id])) }}" data-open-modal="school-lead-modal" data-school-id="{{ $school->id }}" data-school-name="{{ $school->name }}" class="block w-full text-center py-2.5 rounded-xl bg-red-gradient text-white text-sm font-bold shadow-sm hover:opacity-95 transition">Đăng ký học tại trường này</a>
                    </div>
                </article>
            @empty
                <p class="md:col-span-2 lg:col-span-3 rounded-2xl bg-white p-6 text-gray-600">Chưa có trường phù hợp. Hãy chọn tỉnh/thành khác hoặc <a href="{{ route('contact') }}" class="font-semibold text-red-700">gửi yêu cầu tư vấn</a>.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $schools->links() }}</div>
        <p class="mt-4 text-xs text-gray-500">Thông tin trường mang tính tham khảo; vui lòng xác nhận lịch và địa điểm với tư vấn viên. <a href="{{ route('schedule') }}" class="text-red-700 font-semibold">Xem lịch thi</a></p>
    </div>
</section>
@endsection

@push('modals')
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

<x-modal id="school-lead-modal" title="Đăng Ký Học Tại Trường" subtitle="AMI sẽ gọi lại xác nhận khóa học và lịch học" :open="$pickedSchool !== null">
    <form method="post" action="{{ route('lead.store') }}" class="p-6 space-y-4">
        <x-lead-hidden source="school" />
        <input type="hidden" name="exam_school_id" value="{{ $pickedSchool?->id }}">
        @if ($leadFailed)
            <p role="alert" class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">{{ implode(' ', $errors->lead->all()) }}</p>
        @endif
        <div>
            <label for="school-lead-school" class="field-label">Trường đăng ký</label>
            <input id="school-lead-school" type="text" readonly value="{{ $pickedSchool?->name }}" class="field bg-gray-50 font-semibold text-red-700">
        </div>
        <div>
            <label for="school-lead-name" class="field-label">Họ và tên *</label>
            <input id="school-lead-name" name="name" type="text" required maxlength="100" autocomplete="name" value="{{ $leadFailed ? old('name') : '' }}" placeholder="Nguyễn Văn A" class="field">
        </div>
        <div>
            <label for="school-lead-phone" class="field-label">Số điện thoại / Zalo *</label>
            <input id="school-lead-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel" value="{{ $leadFailed ? old('phone') : '' }}" placeholder="09xx xxx xxx" class="field">
        </div>
        <div>
            <label for="school-lead-interest" class="field-label">Hạng bằng muốn học</label>
            <select id="school-lead-interest" name="interest" class="field bg-white">
                @foreach (config('site.lead_interests') as $interest)<option @selected($leadFailed && old('interest') === $interest)>{{ $interest }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="school-lead-note" class="field-label">Ghi chú</label>
            <textarea id="school-lead-note" name="note" rows="2" maxlength="1000" placeholder="Thời gian rảnh, mong muốn học/thi..." class="field">{{ $leadFailed ? old('note') : '' }}</textarea>
        </div>
        <button type="submit" class="w-full py-3 rounded-xl bg-red-gradient text-white font-bold shadow hover:opacity-95 transition">Gửi Đăng Ký Học</button>
    </form>
</x-modal>
@endpush
