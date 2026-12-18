{{-- Hạn giấy phép dạy lái của $teacher, đổi màu khi sắp hết hạn. --}}
@if($expires = $teacher->teaching_permit_expires_on)
<div><span class="tag {{ $expires->lessThan(today()) ? 't-r' : ($expires->lessThanOrEqualTo(today()->addDays(\App\Models\TrainingVehicle::WARNING_DAYS)) ? 't-w' : 't-n') }}">{{ $expires->lessThan(today()) ? 'Hết hạn' : 'Hạn' }} {{ $expires->format('d/m/Y') }}</span></div>
@endif
