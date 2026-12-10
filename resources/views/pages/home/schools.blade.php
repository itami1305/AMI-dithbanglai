<section id="home-schools" class="ami-container pb-10 scroll-mt-16" aria-labelledby="home-schools-title">
    <h2 id="home-schools-title" class="ami-title">2) Chọn trường thi gần bạn</h2>
    <div class="rounded-xl bg-white p-5 sm:p-7 shadow-sm">
        <p class="text-gray-700">Chọn tỉnh/thành để tìm trường thi. Vui lòng xác nhận địa điểm và lịch thi với đơn vị tổ chức.</p>
        <form id="home-search" method="get" action="{{ route('home') }}#home-schools" class="mt-5 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1 max-w-lg">
                <label for="home-province" class="block text-sm font-semibold text-gray-900 mb-2">Bạn đang ở tỉnh/thành nào?</label>
                <select id="home-province" name="tinh" required class="w-full rounded-xl bg-white text-gray-900 px-4 py-3 border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#ad0909]">
                    <option value="">Chọn tỉnh/thành</option>
                    @foreach ($provinces as $province)<option value="{{ $province }}" @selected($selectedProvince === $province)>{{ $province }}</option>@endforeach
                </select>
            </div>
            <button type="submit" class="ami-btn-red py-3">Tìm trường</button>
        </form>
        <div id="home-choices" class="mt-6 scroll-mt-24" role="status" aria-live="polite">
            @if ($selectedProvince !== '')<p class="text-gray-700">{{ $schools->count() }} trường thi tại {{ $selectedProvince }}.</p>@endif
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                @forelse ($schools as $school)
                    <article class="rounded-lg bg-[#f7f7f9] p-5 border-l-4 border-[#ad0909]">
                        <h3 class="font-bold text-gray-900">{{ $school->name }}</h3>
                        <p class="text-sm text-gray-600 mt-2">{{ $school->addressLine() }} · {{ $school->province }}</p>
                        @if ($school->phone)<p class="text-sm text-gray-600 mt-1">Điện thoại: {{ $school->phone }}</p>@endif
                    </article>
                @empty
                    <p class="rounded-lg bg-[#f7f7f9] p-5 text-sm text-gray-600">{{ $selectedProvince === '' ? 'Chọn tỉnh/thành để xem trường thi.' : 'Chưa có trường thi tại tỉnh/thành này.' }}</p>
                @endforelse
            </div>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('courses.index') }}" class="ami-btn-dark">Xem khóa học</a>
                <a href="{{ route('schools', array_filter(['tinh' => $selectedProvince])) }}" class="ami-btn-outline">Đăng ký trường thi</a>
                <a href="{{ route('schedule') }}" class="ami-btn-outline">Xem lịch thi</a>
                <a href="{{ route('contact') }}" data-open-modal="contact-modal" class="ami-btn-outline">Hỏi tư vấn địa điểm</a>
            </div>
        </div>
    </div>
</section>
