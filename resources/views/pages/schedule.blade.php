@extends('layouts.app', [
    'title' => 'Lịch thi sát hạch bằng lái xe theo tỉnh/thành',
    'description' => 'Tra cứu lịch thi sát hạch giấy phép lái xe theo hạng thi, tháng và tỉnh/thành.',
    'canonical' => route('schedule'),
    'breadcrumbs' => ['Lịch thi' => route('schedule')],
    'scripts' => ['resources/js/schedule.js'],
])

@section('content')
<section class="bg-gray-50 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold text-gray-900">Lịch Thi Sát Hạch</h1>
        <p class="mt-2 text-gray-600">Tra cứu địa điểm thi theo hạng thi, tháng và tỉnh/thành.</p>

        <form id="schedule-filters" method="get" action="{{ route('schedule') }}" class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
            <div>
                <label for="schedule-category" class="block text-sm font-semibold mb-2">Hạng thi</label>
                <select id="schedule-category" name="hang" class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white">
                    <option value="">Tất cả hạng thi</option>
                    @foreach ($categories as $category)<option value="{{ $category }}" @selected($filters['hang'] === $category)>Hạng {{ $category }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="schedule-month" class="block text-sm font-semibold mb-2">Tháng thi</label>
                <select id="schedule-month" name="thang" class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white">
                    <option value="">Tất cả tháng</option>
                    @foreach ($months as $month)<option value="{{ $month }}" @selected($filters['thang'] === $month)>Tháng {{ (int) substr($month, 5) }}/{{ substr($month, 0, 4) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="schedule-province" class="block text-sm font-semibold mb-2">Tỉnh / thành</label>
                <select id="schedule-province" name="tinh" class="w-full px-3 py-2.5 rounded-xl border border-gray-300 bg-white">
                    <option value="">Tất cả tỉnh / thành</option>
                    @foreach ($provinces as $province)<option value="{{ $province }}" @selected($filters['tinh'] === $province)>{{ $province }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <noscript><button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-red-700 text-white font-semibold">Lọc</button></noscript>
                <a href="{{ route('schedule') }}" class="w-full text-center px-4 py-2.5 rounded-xl border border-red-700 text-red-700 font-semibold hover:bg-red-50">Xóa bộ lọc</a>
            </div>
        </form>

        <p role="status" class="mt-6 text-sm font-semibold text-gray-600">{{ $items->count() }} lịch thi phù hợp</p>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach ($items as $item)
                <article class="rounded-2xl bg-white border border-gray-100 p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900">{{ $item['center'] }}</h2>
                    <p class="mt-3 text-sm leading-7 text-gray-600">Ngày thi: <time datetime="{{ $item['date'] }}">{{ date('d/m/Y', strtotime($item['date'])) }}</time> · Tỉnh/thành: {{ $item['province'] }} · Địa điểm: {{ $item['address'] }} · Hạng thi: Hạng {{ implode(', ', $item['categories']) }}</p>
                </article>
            @endforeach
        </div>
        @if ($items->isEmpty())
            <p class="mt-4 bg-white p-6 rounded-xl text-gray-600">Không có lịch thi phù hợp. Hãy thử hạng, tháng hoặc tỉnh/thành khác.</p>
        @endif

        <section class="mt-12" aria-labelledby="exam-schools-title">
            <h2 id="exam-schools-title" class="text-2xl font-bold text-gray-900">Trường thi {{ $filters['tinh'] !== '' ? 'tại '.$filters['tinh'] : 'theo tỉnh/thành' }}</h2>
            <p class="mt-2 text-sm text-gray-600">Danh sách trường thi tham khảo; vui lòng xác nhận lịch và địa điểm với đơn vị tổ chức.</p>
            <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                @forelse ($schools as $school)
                    <article class="rounded-2xl bg-white border border-gray-100 p-6 shadow-sm">
                        <h3 class="text-lg font-bold text-gray-900">{{ $school->name }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ $school->province }} · {{ $school->address }}</p>
                        @if ($school->phone)<p class="mt-1 text-sm text-gray-600">Điện thoại: {{ $school->phone }}</p>@endif
                    </article>
                @empty
                    <p class="rounded-2xl bg-white p-6 text-gray-600">Chưa có trường thi phù hợp.</p>
                @endforelse
            </div>
            <div class="mt-6">{{ $schools->links() }}</div>
        </section>
    </div>
</section>
@endsection
