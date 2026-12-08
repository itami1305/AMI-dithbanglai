<div id="quiz-container" class="hidden p-6 sm:p-8">
    <div class="flex justify-between items-center mb-4 gap-3">
        <span id="question-number" class="font-bold text-red-600 text-sm uppercase"></span>
        <div class="flex items-center gap-2">
            <span id="critical-badge" class="hidden bg-red-100 text-red-700 text-xs font-bold px-3 py-1 rounded-full"><x-icon name="circle-exclamation" class="mr-1" /> Câu điểm liệt</span>
            <span id="question-id" class="text-xs text-gray-400"></span>
        </div>
    </div>

    <h2 id="question-text" class="text-lg sm:text-xl font-bold text-gray-900 mb-5 leading-relaxed"></h2>
    <img id="question-image" class="hidden max-w-full max-h-96 mx-auto mb-6 rounded-lg border border-gray-100" alt="Hình minh họa câu hỏi">
    <div id="options-list" class="space-y-3"></div>

    <div id="explanation-box" class="hidden mt-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-900">
        <p class="font-bold mb-1"><x-icon name="lightbulb" class="text-amber-500 mr-1" /> Giải thích mẹo AMI:</p>
        <p id="explanation-text"></p>
    </div>

    <div class="mt-8 pt-6 border-t border-gray-100 flex flex-wrap justify-between items-center gap-3">
        <button type="button" id="btn-prev" class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 disabled:opacity-40"><x-icon name="arrow-left" class="mr-2" /> Câu trước</button>
        <div class="flex flex-wrap gap-3">
            <button type="button" id="btn-next" class="px-6 py-2.5 rounded-xl bg-gray-900 text-white font-semibold hover:bg-gray-800">Câu tiếp theo <x-icon name="arrow-right" class="ml-2" /></button>
            <button type="button" id="btn-submit" class="hidden px-6 py-2.5 rounded-xl bg-red-gradient text-white font-bold shadow hover:opacity-95">Nộp Bài Thi</button>
        </div>
    </div>

    <div class="mt-6">
        <p class="text-xs font-bold text-gray-500 uppercase mb-2">Danh sách câu hỏi</p>
        <div id="question-grid" class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto p-1"></div>
    </div>
    <div class="mt-6 text-right">
        <button type="button" data-back-setup class="text-sm text-gray-500 hover:text-red-600"><x-icon name="sliders" class="mr-1" /> Đổi hạng / hình thức</button>
    </div>
</div>
