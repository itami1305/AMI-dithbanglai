<fieldset class="benefit-group" data-benefit-group>
    <legend>Nhóm quyền lợi</legend>
    <label>Tiêu đề nhóm <input type="text" name="benefit_groups[{{ $index }}][label]" maxlength="120" value="{{ $group['label'] ?? '' }}" placeholder="VD: TẤT CẢ QUYỀN LỢI PHỔ THÔNG, CỘNG THÊM:" required></label>
    <label>Danh sách quyền lợi (mỗi dòng một mục) <textarea name="benefit_groups[{{ $index }}][items]" rows="6" required>{{ $group['items'] ?? '' }}</textarea></label>
    <button class="btn gh sm benefit-group__remove" type="button" data-benefit-remove>Xóa nhóm này</button>
</fieldset>
