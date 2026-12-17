{{-- Nội dung bộ quy định đã ban hành, chỉ xem. Cần $set. --}}
@php($number = \App\Services\App\TrainingRules::number(...))
<div class="card"><h2>Văn bản</h2>
    <p>{{ $set->document_no }}, hiệu lực từ {{ $set->effective_from->format('d/m/Y') }}.@if($set->document_url) <a href="{{ $set->document_url }}" target="_blank" rel="noopener">Mở văn bản</a>@endif</p>
    @if($set->note)<div class="warn-box" role="note">{{ $set->note }}</div>@endif
    <p class="muted">Bộ này đã khóa. Luật đổi thì về danh sách, bấm Nhân bản để tạo bộ mới.</p>
</div>
<div class="card"><h2>Khối lượng tối thiểu</h2>
    <div class="table-wrap"><table class="app-table rule-table"><thead><tr><th>Chương trình</th><th>Khối lượng</th></tr></thead><tbody>
    @foreach(\App\Enums\TrainingProgram::cases() as $program)@if($set->covers($program))
        <tr><td><strong>{{ $program->label() }}</strong></td><td>{{ collect($set->requirements($program))->whereNotNull('target')->map(fn ($row) => $row['label'].' '.$number($row['target']).' '.$row['unit'])->implode(' · ') }}</td></tr>
    @endif @endforeach
    </tbody></table></div>
</div>
<div class="card"><h2>Mức phải đạt và giới hạn</h2>
    <ul class="app-money">
        @foreach($set->metrics as $metric)<li><span>{{ $metric['label'] }} ({{ $metric['unit'] }})</span><span>{{ $metric['ratio'] === null && $metric['moto_ratio'] === null ? 'Chỉ theo dõi' : 'Ô tô '.($metric['ratio'] === null ? '—' : $number($metric['ratio']).'%').' · Mô tô '.($metric['moto_ratio'] === null ? '—' : $number($metric['moto_ratio']).'%') }}</span></li>@endforeach
        @foreach(\App\Models\TrainingRuleSet::LIMITS as $key => $label)<li><span>{{ $label }}</span><span>{{ $number($set->limits[$key]) }}</span></li>@endforeach
    </ul>
</div>
