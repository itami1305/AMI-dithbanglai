{{-- Bảng khoản tiền: $title, $kind, $rows [[id, nhãn, phụ, số tiền]], $fields (view), $removable --}}
<h3>{{ $title }}</h3>
<ul class="app-money">
    @forelse($rows as [$id, $label, $note, $amount])
        <li><span><strong>{{ $label }}</strong>@if($note)<small class="muted">{{ $note }}</small>@endif</span><b>{{ number_format($amount, 0, ',', '.') }}đ</b>
        @if($removable)<form method="post" action="{{ route('admin.students.app.money.destroy', [$student, $kind, $id]) }}" onsubmit="return confirm('Xóa khoản này?')">@include('admin.partials.modal-field') @method('DELETE')<button class="btn danger icon-btn" type="submit" aria-label="Xóa {{ $label }}" title="Xóa"><x-admin.icon name="trash" /></button></form>@endif</li>
    @empty<li class="muted">Chưa có.</li>@endforelse
</ul>
<details class="app-add"><summary>+ Thêm</summary>
    <form class="admin-form" method="post" action="{{ route('admin.students.app.money.store', [$student, $kind]) }}">@include('admin.partials.modal-field')
        <div class="form-grid">
            @if($kind !== 'payments')<label>Nội dung <input name="name" maxlength="150" required></label>@endif
            <label>Số tiền (đồng) <input type="number" name="amount" step="1" required></label>
            @if($kind === 'installments')<label>Hạn đóng <input type="date" name="due_date" required></label>@endif
            @if($kind === 'payments')
                <label>Ngày thu <input type="date" name="paid_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
                <label>Hình thức <select name="method">@foreach(\App\Models\StudentPayment::METHODS as $value => $name)<option value="{{ $value }}">{{ $name }}</option>@endforeach</select></label>
                <label>Ghi chú <input name="note" maxlength="255" placeholder="Bắt buộc khi điều chỉnh"></label>
            @endif
        </div>
        <button class="btn" type="submit">Lưu</button>
    </form>
</details>
