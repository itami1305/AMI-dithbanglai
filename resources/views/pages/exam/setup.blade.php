<div id="exam-setup" class="p-6 sm:p-8 space-y-7">
    <noscript><p class="text-sm text-amber-900 bg-amber-50 border border-amber-200 rounded-xl p-4">Vui lòng bật JavaScript để ôn thi và thi thử.</p></noscript>
    <fieldset>
        <legend class="font-bold text-gray-900 mb-3"><span class="text-red-600">1.</span> Chọn hạng giấy phép lái xe</legend>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach ($classes as $id => $class)
                <label class="choice p-3">
                    <input type="radio" name="class" value="{{ $id }}" class="sr-only" @checked($id === 'B' || ($id === array_key_first($classes) && ! isset($classes['B'])))
                           data-name="{{ $class['name'] }}" data-total="{{ $class['total'] }}" data-minutes="{{ $class['minutes'] }}" data-pass="{{ $class['pass'] }}"
                           data-bank="{{ $stats[$id]['total'] }}" data-critical="{{ $stats[$id]['critical'] }}" data-chapters='@json($stats[$id]['chapters'])'>
                    <span class="choice-title block font-extrabold">Hạng {{ $class['name'] }}</span>
                    <span class="block text-xs text-gray-500">{{ $class['desc'] }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
    <fieldset>
        <legend class="font-bold text-gray-900 mb-3"><span class="text-red-600">2.</span> Chọn hình thức</legend>
        <div class="grid sm:grid-cols-2 gap-3">
            <label class="choice p-4">
                <input type="radio" name="mode" value="study" class="sr-only" checked>
                <span class="block font-bold"><x-icon name="book-open" class="mr-2 text-red-600" />Ôn thi</span>
                <span class="block text-sm text-gray-500 mt-1">Học lần lượt từng câu. Chọn đáp án là hiện ngay đúng/sai và mẹo AMI.</span>
            </label>
            <label class="choice p-4">
                <input type="radio" name="mode" value="exam" class="sr-only">
                <span class="block font-bold"><x-icon name="stopwatch" class="mr-2 text-red-600" />Thi thử</span>
                <span class="block text-sm text-gray-500 mt-1">Đề ngẫu nhiên theo cấu trúc sát hạch, có giờ, có câu điểm liệt. Không hiện đáp án cho đến khi nộp bài.</span>
            </label>
        </div>
    </fieldset>
    <div id="study-filter-box">
        <label for="study-filter" class="block font-bold text-gray-900 mb-3"><span class="text-red-600">3.</span> Ôn theo chuyên đề</label>
        <select id="study-filter" class="w-full sm:w-auto max-w-full px-4 py-2.5 rounded-xl border border-gray-300 text-sm font-medium"></select>
    </div>
    <div id="setup-info" class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-sm text-gray-700"></div>
    <button type="button" id="btn-start" class="w-full sm:w-auto px-8 py-3 rounded-full bg-red-gradient text-white font-bold shadow-md hover:opacity-95 disabled:opacity-50">
        <x-icon name="play" class="mr-2" /> Bắt đầu
    </button>
    <script type="application/json" id="chapter-names">@json($chapters)</script>
</div>
