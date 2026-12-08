<section id="home-schools" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 scroll-mt-24" aria-labelledby="home-schools-title">
    <div class="rounded-2xl border border-red-100 bg-red-50 p-6 sm:p-8">
        <h2 id="home-schools-title" class="text-2xl font-extrabold text-gray-900">Chọn trường gần bạn</h2>
        <p class="mt-2 text-gray-700">Chọn tỉnh/thành để tìm địa điểm học. Danh sách trường sẽ hiển thị khi có dữ liệu đã xác minh.</p>
        <form id="home-search" class="mt-5 flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1 max-w-lg">
                <label for="home-province" class="block text-sm font-semibold text-gray-900 mb-2">Bạn đang ở tỉnh/thành nào?</label>
                <select id="home-province" required class="w-full rounded-xl bg-white text-gray-900 px-4 py-3 border border-gray-300 focus:outline-none focus:ring-2 focus:ring-red-600">
                    <option value="">Chọn tỉnh/thành</option>
                    @foreach ($provinces as $province)<option>{{ $province }}</option>@endforeach
                    <option value="other">Tỉnh/thành khác</option>
                </select>
                <input id="home-province-other" type="text" aria-label="Nhập tỉnh/thành hiện tại" placeholder="Nhập tỉnh/thành hiện tại" disabled required maxlength="100" class="hidden mt-2 w-full rounded-xl bg-white text-gray-900 px-4 py-3 border border-gray-300 focus:outline-none focus:ring-2 focus:ring-red-600">
            </div>
            <button type="submit" class="rounded-xl bg-red-700 text-white font-semibold px-6 py-3 hover:bg-red-800">Tìm trường</button>
        </form>
        <div id="home-choices" class="hidden mt-6 scroll-mt-24" role="status" aria-live="polite">
            <p id="home-choices-summary" class="text-gray-700"></p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-white p-5 border border-gray-100">
                    <h3 class="font-bold text-gray-900">Địa điểm học</h3>
                    <p class="text-sm text-gray-600 mt-2">Chưa có danh sách điểm học đã xác minh theo khu vực. Vui lòng hỏi tư vấn để xác nhận địa chỉ, lịch học và học phí.</p>
                </div>
                <div class="rounded-xl bg-white p-5 border border-gray-100">
                    <h3 class="font-bold text-gray-900">Địa điểm thi</h3>
                    <p class="text-sm text-gray-600 mt-2">Lịch thi hiện có chỉ minh họa giao diện, không phải lịch chính thức. Hãy xác nhận với đơn vị tổ chức trước khi đăng ký.</p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('courses.index') }}" class="rounded-full bg-red-700 text-white font-semibold px-5 py-3">Xem khóa học</a>
                <a href="{{ route('schedule') }}" class="rounded-full border border-red-700 text-red-700 font-semibold px-5 py-3">Xem lịch thi minh họa</a>
                <a href="{{ route('contact') }}" data-open-modal="contact-modal" class="rounded-full border border-red-700 text-red-700 font-semibold px-5 py-3">Hỏi tư vấn địa điểm</a>
            </div>
        </div>
    </div>
</section>
