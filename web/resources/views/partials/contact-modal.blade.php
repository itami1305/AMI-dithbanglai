<x-modal id="contact-modal" title="Liên Hệ Tư Vấn">
    <form method="post" action="{{ route('lead.store') }}" class="p-6 space-y-4">
        <x-lead-hidden source="modal" />
        <div>
            <label for="contact-modal-name" class="field-label">Họ và tên *</label>
            <input id="contact-modal-name" name="name" type="text" required maxlength="100" autocomplete="name" placeholder="Nhập họ tên của bạn" class="field">
        </div>
        <div>
            <label for="contact-modal-phone" class="field-label">Số điện thoại / Zalo *</label>
            <input id="contact-modal-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel" placeholder="09xx xxx xxx" class="field">
        </div>
        <div>
            <label for="contact-modal-interest" class="field-label">Hạng bằng quan tâm</label>
            <select id="contact-modal-interest" name="interest" class="field bg-white">
                @foreach (config('site.lead_interests') as $interest)<option>{{ $interest }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="contact-modal-note" class="field-label">Ghi chú thêm</label>
            <textarea id="contact-modal-note" name="note" rows="3" maxlength="1000" placeholder="Khu vực muốn học, thời gian rảnh..." class="field"></textarea>
        </div>
        <button type="submit" class="w-full py-3 rounded-xl bg-red-gradient text-white font-bold">Nhận Tư Vấn</button>
    </form>
</x-modal>
