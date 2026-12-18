{{-- Province → ward cascade backed by assets/data. Optional: $provinces, $record (model using HasAddress), $required, $wardUrl. --}}
@php($provinces ??= \App\Support\VietnamAddress::provinces())
@php($required ??= false)
@php($provinceCode = (string) old('province_code', $record?->province_code))
@php($wardId = (string) old('ward_id', $record?->ward_id))
<label>Tỉnh/thành
    <select name="province_code" @required($required) data-select-filter="Tìm tỉnh/thành" data-ward-target="ward_id" data-ward-url="{{ $wardUrl ?? route('admin.address.wards') }}">
        <option value="">Chưa chọn</option>
        @foreach($provinces as $code => $name)<option value="{{ $code }}" @selected($provinceCode === (string) $code)>{{ $name }}</option>@endforeach
    </select>
    @if($record?->province && ! $record->province_code)<small class="muted">Đã ghi trước đây: {{ $record->province }}</small>@endif
</label>
<label>Xã/phường
    <select name="ward_id" data-select-filter="Tìm xã/phường" @disabled($provinceCode === '')>
        <option value="">{{ $provinceCode === '' ? 'Chọn tỉnh/thành trước' : 'Chưa chọn' }}</option>
        @foreach(\App\Support\VietnamAddress::wards($provinceCode ?: null) as $code => $name)<option value="{{ $code }}" @selected($wardId === (string) $code)>{{ $name }}</option>@endforeach
    </select>
</label>
<label class="full">Địa chỉ chi tiết <input name="address_detail" value="{{ old('address_detail', $record?->address_detail) }}" maxlength="255" @required($required) placeholder="Số nhà, tên đường, thôn/xóm..."></label>
