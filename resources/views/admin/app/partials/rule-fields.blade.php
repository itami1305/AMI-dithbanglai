{{-- Form sửa bản nháp. Chỉ tiêu và chương trình đều lấy từ dữ liệu nên luật thêm chỉ tiêu mới không cần sửa code. Cần $set. --}}
@php
    $metrics = old('metrics', [...$set->metrics, ['key' => '', 'label' => '', 'unit' => 'giờ', 'ratio' => null, 'moto_ratio' => null]]);
    $groups = collect(\App\Enums\TrainingProgram::cases())->groupBy(fn ($program) => ['car' => 'Ô tô, học mới', 'upgrade' => 'Nâng hạng', 'motorcycle' => 'Mô tô'][$program->group()]);
    // Mô tô và ô tô dùng chỉ tiêu khác nhau: chỉ hiện ô đang có trong nhóm và chỉ tiêu chưa nhóm nào dùng.
    $used = fn ($programs) => collect($programs)->flatMap(fn ($program) => array_keys($set->targets[$program->value] ?? []))->unique();
    $everywhere = collect($set->metrics)->pluck('key')->diff($used(\App\Enums\TrainingProgram::cases()));
@endphp
<form class="admin-form card" method="post" action="{{ route('admin.training-rules.update', $set) }}">@include('admin.partials.modal-field') @method('PUT')
    <h2>Văn bản</h2>
    <div class="form-grid">
        <label class="full">Tên bộ quy định <input name="name" value="{{ old('name', $set->name) }}" maxlength="150" required></label>
        <label>Số văn bản <input name="document_no" value="{{ old('document_no', $set->document_no) }}" maxlength="100" required></label>
        <label>Ngày hiệu lực <input type="date" name="effective_from" value="{{ old('effective_from', $set->effective_from->toDateString()) }}" required></label>
        <label class="full">Liên kết văn bản <input type="url" name="document_url" value="{{ old('document_url', $set->document_url) }}" maxlength="500" placeholder="https://"></label>
        <label class="full">Ghi chú <textarea name="note" rows="2" maxlength="2000">{{ old('note', $set->note) }}</textarea></label>
    </div>

    <h2>Chỉ tiêu và tỷ lệ phải đạt</h2>
    <p class="muted">Để trống tỷ lệ nếu luật không đặt mức tối thiểu, hệ thống chỉ theo dõi. Thêm chỉ tiêu ở dòng cuối; xóa tên để bỏ chỉ tiêu. Chỉ tiêu mới hiện ở phần khối lượng sau khi lưu.</p>
    <div class="rule-metrics">@foreach($metrics as $index => $metric)
        <fieldset class="rule-metric"><legend class="sr-only">Chỉ tiêu {{ $metric['label'] ?: 'mới' }}</legend><input type="hidden" name="metrics[{{ $index }}][key]" value="{{ $metric['key'] ?? '' }}">
            <label>Tên <input name="metrics[{{ $index }}][label]" value="{{ $metric['label'] ?? '' }}" maxlength="60" placeholder="Chỉ tiêu mới"></label>
            <label>Đơn vị <select name="metrics[{{ $index }}][unit]">@foreach(\App\Models\TrainingRuleSet::UNITS as $unit)<option @selected($metric['unit'] === $unit)>{{ $unit }}</option>@endforeach</select></label>
            <label>Ô tô (%) <input type="number" step="0.1" min="0.1" max="100" name="metrics[{{ $index }}][ratio]" value="{{ $metric['ratio'] ?? '' }}"></label>
            <label>Mô tô (%) <input type="number" step="0.1" min="0.1" max="100" name="metrics[{{ $index }}][moto_ratio]" value="{{ $metric['moto_ratio'] ?? '' }}"></label>
        </fieldset>@endforeach</div>

    <h2>Giới hạn khác</h2>
    <div class="form-grid">@foreach(\App\Models\TrainingRuleSet::LIMITS as $key => $label)<label>{{ $label }} <input type="number" step="0.1" min="0" name="limits[{{ $key }}]" value="{{ old('limits.'.$key, $set->limits[$key] ?? '') }}" required></label>@endforeach</div>

    <h2>Khối lượng tối thiểu</h2>
    @foreach($groups as $group => $programs)
    @php($keys = $used($programs)->merge($everywhere))
    <details class="app-add" @if($loop->first || $errors->any()) open @endif><summary>{{ $group }} ({{ count($programs) }} chương trình)</summary>
        @foreach($programs as $program)<fieldset class="rule-program"><legend>{{ $program->label() }}</legend>
            @foreach(collect($set->metrics)->whereIn('key', $keys) as $metric)<label>{{ $metric['label'] }} ({{ $metric['unit'] }}) <input type="number" step="0.1" min="0" name="targets[{{ $program->value }}][{{ $metric['key'] }}]" value="{{ old("targets.{$program->value}.{$metric['key']}", $set->targets[$program->value][$metric['key']] ?? '') }}"></label>@endforeach
        </fieldset>@endforeach
    </details>
    @endforeach
    <div><button class="btn" type="submit">Lưu bản nháp</button></div>
</form>
