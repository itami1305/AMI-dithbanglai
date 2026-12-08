@extends('layouts.app', [
    'title' => 'Liên hệ tư vấn học và thi bằng lái xe',
    'description' => 'Liên hệ AMI để được tư vấn miễn phí về hồ sơ, lịch khai giảng, học phí và sân tập gần bạn.',
    'breadcrumbs' => ['Liên hệ' => route('contact')],
])

@php
    $infos = [
        ['phone-flip', 'Hotline tư vấn 24/7', config('site.hotline'), 'text-lg'],
        ['location-dot', 'Văn phòng ghi danh trung tâm', config('site.address'), 'text-sm'],
        ['clock', 'Thời gian làm việc', config('site.hours'), 'text-sm'],
    ];
@endphp

@section('content')
<section class="py-14 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
            <div class="lg:col-span-5 space-y-6">
                <span class="text-red-600 font-bold text-sm uppercase">Kết nối với AMI</span>
                <h1 class="text-3xl font-extrabold text-gray-900">Tư Vấn Lộ Trình Học &amp; Thi Bằng Lái Miễn Phí</h1>
                <p class="text-gray-600 text-sm leading-relaxed">Đội ngũ chuyên viên tuyển sinh của AMI sẵn sàng giải đáp mọi thắc mắc về thủ tục hồ sơ, lịch khai giảng khóa mới và sân tập gần nơi bạn sinh sống nhất.</p>
                <div class="space-y-4 pt-2">
                    @foreach ($infos as [$icon, $label, $value, $size])
                        <div class="flex items-start space-x-4 bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
                            <div class="w-10 h-10 rounded-lg bg-red-50 text-red-600 flex items-center justify-center flex-shrink-0"><x-icon :name="$icon" /></div>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold">{{ $label }}</p>
                                <p class="font-bold text-gray-900 {{ $size }}">{{ $value }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-7">
                <div class="bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
                    <h2 class="text-xl font-extrabold text-gray-900 mb-6">Gửi Yêu Cầu Tư Vấn Khóa Học</h2>
                    <form method="post" action="{{ route('lead.store') }}" class="space-y-4">
                        <x-lead-hidden source="contact" />
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="contact-name" class="field-label">Họ và tên *</label>
                                <input id="contact-name" name="name" type="text" required maxlength="100" autocomplete="name" value="{{ old('name') }}" placeholder="Nhập họ tên của bạn" class="field py-3">
                            </div>
                            <div>
                                <label for="contact-phone" class="field-label">Số điện thoại / Zalo *</label>
                                <input id="contact-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel" value="{{ old('phone') }}" placeholder="09xx xxx xxx" class="field py-3">
                            </div>
                        </div>
                        <div>
                            <label for="contact-interest" class="field-label">Hạng bằng quan tâm</label>
                            <select id="contact-interest" name="interest" class="field py-3 bg-white">
                                @foreach (config('site.lead_interests') as $interest)<option @selected(old('interest') === $interest)>{{ $interest }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="contact-note" class="field-label">Ghi chú thêm (Khu vực muốn học, thời gian rảnh...)</label>
                            <textarea id="contact-note" name="note" rows="3" maxlength="1000" placeholder="Ví dụ: Tôi muốn học vào cuối tuần gần khu vực..." class="field py-3">{{ old('note') }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-3.5 rounded-xl bg-red-gradient text-white font-bold shadow-md hover:opacity-95 transition">
                            <x-icon name="paper-plane" class="mr-2" /> Nhận Tư Vấn &amp; Ưu Đãi Học Phí
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
