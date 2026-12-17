{{-- Một đợt đóng: $index, $row [amount, due_date]. --}}
<div class="tuition-row">
    <label>Hạn đóng <input type="date" name="installments[{{ $index }}][due_date]" value="{{ $row['due_date'] ?? '' }}" required></label>
    <label>Số tiền (đồng) <input type="number" name="installments[{{ $index }}][amount]" value="{{ $row['amount'] ?? '' }}" min="1" max="1000000000" step="1" required></label>
    <button class="btn danger icon-btn" type="button" data-tuition-remove aria-label="Bỏ đợt này" title="Bỏ đợt"><x-admin.icon name="trash" /></button>
</div>
