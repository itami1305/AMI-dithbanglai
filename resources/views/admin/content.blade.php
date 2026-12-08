@extends('admin.layout')
@section('title', $definition['label'])
@section('content')
<h1>{{ $definition['label'] }}</h1>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@php
    $labels = ['key' => 'Khóa', 'value' => 'Giá trị JSON', 'code' => 'Mã', 'name' => 'Tên', 'description' => 'Mô tả', 'question_set_code' => 'Mã bộ đề', 'total' => 'Số câu', 'minutes' => 'Thời gian (phút)', 'pass_score' => 'Điểm đạt', 'critical_count' => 'Số câu điểm liệt', 'structure' => 'Cấu trúc đề (JSON)', 'sort_order' => 'Thứ tự hiển thị', 'is_active' => 'Đang hoạt động', 'slug' => 'Đường dẫn', 'title' => 'Tiêu đề', 'kicker' => 'Tiêu đề phụ', 'icon' => 'Biểu tượng', 'featured' => 'Nổi bật', 'button_label' => 'Nhãn nút', 'seo_description' => 'Mô tả SEO', 'price_note' => 'Ghi chú giá', 'features' => 'Ưu điểm (JSON)', 'course_id' => 'ID khóa học', 'theme' => 'Giao diện', 'amount' => 'Giá', 'original_amount' => 'Giá gốc', 'unit' => 'Đơn vị', 'benefit_groups' => 'Quyền lợi (JSON)', 'short_label' => 'Nhãn ngắn', 'number' => 'Số chương', 'date' => 'Ngày', 'province' => 'Tỉnh / thành phố', 'center' => 'Trung tâm', 'address' => 'Địa chỉ', 'license_classes' => 'Hạng bằng (JSON)'];
@endphp
@if($record)<p><a href="{{ route('admin.content.index', $section) }}">← Quay lại danh sách / thêm mới</a></p>@endif
@if(!$record)<details class="create-panel" @if($errors->any()) open @endif><summary class="btn">+ Thêm {{ mb_strtolower($definition['label']) }}</summary>@endif
@if($record)<h2>Chỉnh sửa {{ $definition['label'] }}</h2>@endif
<form class="admin-form" method="post" action="{{ $record ? route('admin.content.update', [$section, $record->getKey()]) : route('admin.content.store', $section) }}">@csrf @if($record)@method('PUT')@endif
@foreach($definition['fields'] as $field => $rule)
@if(!$record || $field !== ($definition['key'] ?? ''))
@php($value = old($field, $record?->$field))
@if(in_array($field, $definition['json'] ?? [])) @php($value = old($field, $record ? json_encode($record->$field, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '')) @endif
<label>{{ $labels[$field] ?? $field }} @if(in_array($field, $definition['boolean'] ?? []))<select name="{{ $field }}"><option value="1" @selected((string)$value === '1')>Có</option><option value="0" @selected((string)$value === '0')>Không</option></select>
@elseif(in_array($field, $definition['json'] ?? []) || in_array($field, ['description', 'seo_description']))<textarea name="{{ $field }}">{{ $value }}</textarea>
@else <input name="{{ $field }}" value="{{ $value }}" @if(str_starts_with($rule, 'required')) required @endif>@endif</label>
@endif
@endforeach
<button class="btn" type="submit">{{ $record ? 'Lưu thay đổi' : 'Thêm mới' }}</button></form>
@if(!$record)</details>@endif
<h2>Danh sách</h2><div class="table-wrap"><table><thead><tr><th>ID</th><th>Tên/mã</th><th>Thao tác</th></tr></thead><tbody>
@foreach($records as $item)
<tr><td>{{ $item->getKey() }}</td><td>{{ $item->name ?? $item->key ?? $item->code ?? $item->date ?? '' }}</td><td><a href="{{ route('admin.content.edit', [$section, $item->getKey()]) }}">Sửa</a>
@if($section === 'schedules')<form method="post" action="{{ route('admin.content.destroy', [$section, $item->getKey()]) }}" class="inline" onsubmit="return confirm('Xóa bản ghi này?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Xóa</button></form>@endif</td></tr>
@endforeach</tbody></table></div>{{ $records->links() }}
@endsection
