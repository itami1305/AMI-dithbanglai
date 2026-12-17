{{-- Mở lại popup khi form bị lỗi, hoặc khi mở bằng liên kết ?truong= (không có JavaScript). --}}
@php($leadFailed = old('source') === 'school' && $errors->lead->any())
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
