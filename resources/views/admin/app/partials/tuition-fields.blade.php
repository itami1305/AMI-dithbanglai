{{-- Khối nhập học phí trong một form (tính toán ở admin-demo.js, kiểm tra ở StudentTuition). Cần $tuitionCourses, $leadPackage; tùy chọn $allowLater, $paid (đã thu trước đó). --}}
@php($tuition = \App\Services\App\StudentTuition::class)
@php($selected = (string) old('tuition_package', $leadPackage?->id))
@php($rows = (array) old('installments') ?: [[]])
<div class="card" data-tuition>
    <h2>Học phí</h2>
    @if($allowLater ?? false)
    <label>Lập học phí
        <select name="tuition_mode" data-tuition-mode>
            <option value="{{ $tuition::NOW }}">Lập ngay</option>
            <option value="{{ $tuition::LATER }}" @selected(old('tuition_mode') === $tuition::LATER)>Chưa chốt học phí</option>
        </select>
        <small class="muted">Chưa lập học phí thì học viên vẫn đặt lịch học được nhưng chưa xếp thi được.</small>
    </label>
    @endif
    <fieldset class="tuition-body" data-tuition-body>
        <div class="form-grid">
            <label class="full">Gói học
                <select name="tuition_package" data-tuition-package required>
                    <option value="">Chọn gói</option>
                    @foreach($tuitionCourses as $course)<optgroup label="{{ $course->name }}">@foreach($course->packages as $package)<option value="{{ $package->id }}" data-amount="{{ $package->amount }}" @selected($selected === (string) $package->id)>{{ $course->name }} · {{ $package->name }} · {{ number_format($package->amount, 0, ',', '.') }}đ</option>@endforeach</optgroup>@endforeach
                    <option value="{{ $tuition::CUSTOM }}" @selected($selected === $tuition::CUSTOM)>Giá thỏa thuận</option>
                </select>
                @if($leadPackage)<small class="muted">Khách đã đăng ký gói {{ $leadPackage->name }}. Đổi gói nếu chốt khác.</small>@endif
            </label>
            <label class="full" data-tuition-custom>Nội dung học phí <input name="tuition_name" value="{{ old('tuition_name') }}" maxlength="150" placeholder="Ví dụ: Trọn gói hạng B, giá theo nhóm" required><small class="muted">Học viên thấy nội dung này trên app.</small></label>
            <label>Học phí (đồng) <input type="number" name="tuition_amount" data-tuition-amount value="{{ old('tuition_amount') }}" min="1" max="1000000000" step="1" required></label>
            <label>Giảm giá (đồng) <input type="number" name="tuition_discount" data-tuition-discount value="{{ old('tuition_discount') }}" min="0" max="1000000000" step="1" placeholder="Để trống nếu không giảm"></label>
            <label class="full" data-tuition-reason>Lý do giảm giá <input name="tuition_discount_reason" value="{{ old('tuition_discount_reason') }}" maxlength="130" required><small class="muted">Học viên thấy lý do này trên app.</small></label>
        </div>
        <div class="tuition-total"><span>Phải đóng</span><b data-tuition-total aria-live="polite">0đ</b></div>
        <fieldset data-tuition-plan>
            <h3>Lịch đóng</h3>
            <p class="muted">Một dòng là đóng một lần. Thêm đợt để chia nhỏ, đợt cuối tự nhận phần còn lại.</p>
            <div class="tuition-rows" data-tuition-rows data-max="{{ $tuition::MAX_INSTALLMENTS }}">
                @foreach($rows as $row)@include('admin.app.partials.tuition-row', ['index' => $loop->index, 'row' => (array) $row])@endforeach
            </div>
            <template>@include('admin.app.partials.tuition-row', ['index' => '__INDEX__', 'row' => []])</template>
            <div><button class="btn gh" type="button" data-tuition-add>Thêm đợt</button></div>
        </fieldset>
        <h3>Đã thu cọc <small class="muted">(không bắt buộc)</small></h3>
        @if(($paid ?? 0) > 0)<p class="muted">Đã ghi nhận thu {{ number_format($paid, 0, ',', '.') }}đ trước đó, số này tự trừ vào công nợ. Chỉ nhập khoản thu mới.</p>@endif
        <label>Số tiền đã thu (đồng) <input type="number" name="deposit_amount" data-tuition-deposit value="{{ old('deposit_amount') }}" min="0" max="1000000000" step="1" placeholder="Để trống nếu chưa thu"></label>
        <fieldset class="form-grid" data-tuition-deposit-info>
            <label>Ngày thu <input type="date" name="deposit_paid_at" value="{{ old('deposit_paid_at', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
            <label>Hình thức <select name="deposit_method">@foreach(\Illuminate\Support\Arr::except(\App\Models\StudentPayment::METHODS, 'adjustment') as $value => $label)<option value="{{ $value }}" @selected(old('deposit_method') === $value)>{{ $label }}</option>@endforeach</select></label>
        </fieldset>
    </fieldset>
</div>
