@extends('layouts.app', [
    'title' => 'Trường thi bằng lái xe theo tỉnh/thành',
    'description' => 'Danh sách trường đào tạo và sát hạch lái xe đối tác của AMI theo tỉnh/thành. Đăng ký học tại trường gần bạn hoặc đăng ký trở thành trường đối tác.',
    'canonical' => route('schools'),
    'breadcrumbs' => ['Trường thi' => route('schools')],
    'scripts' => ['resources/js/schools.js'],
])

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
        <div class="mt-6">{{ $schools->links('pagination::tailwind') }}</div>
        <p class="mt-4 text-xs text-gray-500">Thông tin trường mang tính tham khảo; vui lòng xác nhận lịch và địa điểm với tư vấn viên. <a href="{{ route('schedule') }}" class="text-red-700 font-semibold">Xem lịch thi</a></p>
    </div>
</section>
@endsection

@push('modals')
    @include('partials.partner-modal')
    @include('partials.school-lead-modal')
@endpush
