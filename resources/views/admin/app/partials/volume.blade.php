{{-- Khối lượng đào tạo của một học viên: mức luật, chỉ tiêu trường, số chính thức, số giáo viên ghi. Cần $student, $enrollment, $volume. --}}
@php($number = \App\Services\App\TrainingRules::number(...))
<div class="card"><h2>Khối lượng đào tạo <span class="tag {{ $volume['state']->tone() }}">{{ $volume['state']->label() }}</span></h2>
@if(! $enrollment->ruleSet)
    <div class="warn-box" role="note">Hồ sơ chưa chốt định mức. Chọn khóa hoặc chương trình đào tạo ở phần Ghi danh rồi lưu, hệ thống sẽ lấy định mức theo ngày khai giảng.</div>
    @if($volume['parts'] !== [])<p class="muted">Chỉ tiêu đặt trước đây: {{ collect($volume['parts'])->map(fn ($part) => $part['label'].' '.$number($part['value']).'/'.$number($part['target']).' '.$part['unit'])->implode(' · ') }}.</p>@endif
@else
    <p class="muted">{{ $enrollment->program->label() }} · {{ $enrollment->ruleSet->document_no }}, hiệu lực {{ $enrollment->ruleSet->effective_from->format('d/m/Y') }}. Định mức đã chụp vào hồ sơ, luật mới không tự thay đổi.@if($enrollment->rule_move_reason) Chuyển bộ quy định vì: {{ $enrollment->rule_move_reason }}.@endif</p>
    <form class="admin-form" method="post" action="{{ route('admin.students.app.volume', $student) }}">@include('admin.partials.modal-field') @method('PUT')
        <div class="volume" role="table" aria-label="Khối lượng đào tạo">
            <div class="volume-row volume-head" role="row"><span role="columnheader">Nội dung</span><span role="columnheader">Chỉ tiêu</span><span role="columnheader">Số chính thức</span><span role="columnheader">Kết quả</span></div>
            @foreach($volume['parts'] as $part)
            <div class="volume-row" role="row">
                <div role="cell"><strong>{{ $part['label'] }}</strong><small class="muted">@if($part['law'] !== null)Luật: {{ $number($part['law']) }} {{ $part['unit'] }}{{ $part['required'] < $part['target'] ? ', cần đạt '.$number($part['required']) : '' }}@else Không có mức tối thiểu @endif</small></div>
                <div role="cell">@if($part['law'] !== null)<label><span class="volume-label">Chỉ tiêu ({{ $part['unit'] }})</span><input type="number" step="0.1" min="{{ $part['law'] }}" name="target[{{ $part['key'] }}]" value="{{ old('target.'.$part['key'], $part['target']) }}" aria-label="Chỉ tiêu {{ $part['label'] }} ({{ $part['unit'] }})" required></label>@else<span class="muted">—</span>@endif</div>
                <div role="cell"><label><span class="volume-label">Số chính thức ({{ $part['unit'] }})</span><input type="number" step="0.1" min="0" name="official[{{ $part['key'] }}]" value="{{ old('official.'.$part['key'], $enrollment->official[$part['key']] ?? '') }}" aria-label="Số chính thức {{ $part['label'] }} ({{ $part['unit'] }})" placeholder="{{ $part['unit'] }}"></label>@if($part['recorded'] > 0)<small class="muted">GV ghi {{ $number($part['recorded']) }} {{ $part['unit'] }}</small>@endif</div>
                <div role="cell"><span class="tag {{ $part['state'] ? \App\Enums\VolumeState::from($part['state'])->tone() : 't-n' }}">{{ $part['state_label'] }}</span>@if($part['percent'] !== null)<small class="muted">{{ $part['percent'] }}%{{ $part['percent'] < 100 ? ', thiếu '.$number($part['required'] - $part['value']).' '.$part['unit'] : '' }}</small>@endif</div>
            </div>
            @endforeach
        </div>
        <div class="form-grid">
            <label>Ngày đối chiếu với trường <input type="date" name="official_checked_on" value="{{ old('official_checked_on', $enrollment->official_checked_on?->toDateString()) }}" max="{{ today()->toDateString() }}"></label>
            <label>Nguồn số liệu <input name="official_source" value="{{ old('official_source', $enrollment->official_source) }}" maxlength="150" placeholder="Ví dụ: báo cáo DAT của trường"></label>
        </div>
        <p class="muted">Chỉ tiêu có thể cao hơn luật, không được thấp hơn. Chỉ số chính thức mới được tính là Đủ; số giáo viên ghi để tham khảo.</p>
        <div><button class="btn" type="submit">Lưu khối lượng</button></div>
    </form>
@endif
</div>
