@extends('admin.layout')
@section('title', $definition['label'])
@section('content')
<div class="top"><h1>{{ $definition['label'] }}</h1>@unless($record)<div class="top-actions"><a class="btn" href="{{ route('admin.content.index', $section) }}?create=1" data-modal-url>+ Thêm mới</a></div>@endunless</div>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@php
    $labels = ['key' => 'Khóa', 'value' => 'Giá trị JSON', 'code' => 'Mã', 'name' => 'Tên', 'description' => 'Mô tả', 'question_set_code' => 'Mã bộ đề', 'total' => 'Số câu', 'minutes' => 'Thời gian (phút)', 'pass_score' => 'Điểm đạt', 'critical_count' => 'Số câu điểm liệt', 'structure' => 'Cấu trúc đề (JSON)', 'sort_order' => 'Thứ tự hiển thị', 'is_active' => 'Đang hoạt động', 'slug' => 'Đường dẫn', 'title' => 'Tiêu đề', 'kicker' => 'Tiêu đề phụ', 'icon' => 'Biểu tượng', 'featured' => 'Nổi bật', 'button_label' => 'Nhãn nút', 'seo_description' => 'Mô tả SEO', 'price_note' => 'Ghi chú giá', 'features' => 'Ưu điểm (JSON)', 'course_id' => 'ID khóa học', 'theme' => 'Giao diện', 'amount' => 'Giá', 'original_amount' => 'Giá gốc', 'unit' => 'Đơn vị', 'benefit_groups' => 'Quyền lợi (JSON)', 'short_label' => 'Nhãn ngắn', 'number' => 'Số chương', 'date' => 'Ngày', 'province' => 'Tỉnh / thành phố', 'center' => 'Trung tâm', 'address' => 'Địa chỉ', 'license_classes' => 'Hạng bằng (JSON)', 'exam_school_id' => 'Trường thi'];
@endphp
@if($record)<p><a href="{{ route('admin.content.index', $section) }}">← Quay lại danh sách / thêm mới</a></p>@endif
@if(!$record && (request()->boolean('create') || ($errors->any() && !$errors->has('file'))))<div class="card">@endif
@if($record)<div class="card"><h2>Chỉnh sửa {{ $section === 'site' ? $record->label() : $definition['label'] }}</h2>@endif
@if($record || request()->boolean('create') || ($errors->any() && !$errors->has('file')))<form class="admin-form" method="post" action="{{ $record ? route('admin.content.update', [$section, $record->getKey()]) : route('admin.content.store', $section) }}">@csrf @if($record)@method('PUT')@endif
@foreach($definition['fields'] as $field => $rule)
@if(!$record || $field !== ($definition['key'] ?? ''))
@php($value = old($field, $record?->$field))
@if(in_array($field, $definition['json'] ?? [])) @php($value = old($field, $record ? json_encode($record->$field, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '')) @endif
<label>{{ $labels[$field] ?? $field }} @if($section === 'schedules' && $field === 'exam_school_id')<select name="exam_school_id" required data-select-filter="Tìm theo tên, mã hoặc tỉnh/thành"><option value="">Chọn trường thi</option>@foreach($schools as $school)<option value="{{ $school->id }}" @selected((string)$value === (string)$school->id)>{{ $school->province }} — {{ $school->name }} ({{ $school->code }})</option>@endforeach</select>
@elseif(in_array($field, $definition['boolean'] ?? []))<select name="{{ $field }}"><option value="1" @selected((string)$value === '1')>Có</option><option value="0" @selected((string)$value === '0')>Không</option></select>
@elseif(in_array($field, $definition['json'] ?? []) || in_array($field, ['description', 'seo_description']))<textarea name="{{ $field }}">{{ $value }}</textarea>
@else <input name="{{ $field }}" value="{{ $value }}" @if(str_starts_with($rule, 'required')) required @endif>@endif</label>
@endif
@if($field === 'name' && isset($definition['address']))
@include('admin.partials.address-fields', ['record' => $record, 'required' => $definition['address']['required'] ?? false])
@endif
@endforeach
<button class="btn" type="submit">{{ $record ? 'Lưu thay đổi' : 'Thêm mới' }}</button></form>@endif
@if($record)</div>@endif
@if(!$record && (request()->boolean('create') || ($errors->any() && !$errors->has('file'))))</div>@endif
@if(!$record && !request()->boolean('create') && (!$errors->any() || $errors->has('file')))
@if($section === 'courses')
<div class="course-grid">@foreach($records as $item)
<article class="card course-card"><div class="course-symbol"><x-admin.icon name="book" /></div><div class="course-heading"><h2>{{ $item->name }}</h2><span class="tag {{ $item->is_active ? 't-ok' : 't-w' }}">{{ $item->is_active ? 'Đang mở' : 'Tạm dừng' }}</span></div><p class="course-description">{{ $item->description }}</p>@foreach($item->packages as $package)<div class="package-summary"><span>{{ $package->name }}</span><div class="package-actions"><strong>{{ number_format($package->amount, 0, ',', '.') }} ₫</strong><a class="btn gh sm" data-modal-url href="{{ route('admin.content.courses.packages.edit', [$item, $package]) }}" aria-label="Sửa gói {{ $package->name }}">Sửa</a></div></div>@endforeach<div class="course-footer"><span class="muted">{{ $item->packages->count() }} gói</span><a class="btn gh sm" data-modal-url href="{{ route('admin.content.edit', [$section, $item->getKey()]) }}">Chỉnh sửa</a></div></article>
@endforeach</div>{{ $records->links() }}
@else
<div class="card"><h2>Danh sách</h2><div class="table-wrap"><table @class(['schedules-table' => $section === 'schedules', 'settings-table' => $section === 'site'])><thead><tr>@if($section === 'site')<th>Mã</th><th>Tên hiển thị</th><th>Giá trị</th>@else<th>{{ $section === 'schedules' ? 'Ngày thi' : 'ID' }}</th><th>{{ $section === 'schedules' ? 'Tỉnh / thành phố' : 'Tên/mã' }}</th>@endif @if($section === 'schedules')<th>Trường thi</th>@endif<th>Thao tác</th></tr></thead><tbody>
@foreach($records as $item)
<tr>@if($section === 'site')<td><code>{{ $item->key }}</code></td><td>{{ $item->label() }}<small class="setting-key"><code>{{ $item->key }}</code></small></td><td class="setting-value" title="{{ $item->preview(500) }}">{{ $item->preview() }}</td>@else<td>{{ $section === 'schedules' ? $item->date->format('d/m/Y') : $item->getKey() }}</td><td>{{ $section === 'schedules' ? $item->school->province : ($item->name ?? $item->key ?? $item->code ?? '') }}</td>@endif @if($section === 'schedules')<td>{{ $item->school->name }}</td>@endif<td>@if($section === 'schedules')<div class="row-actions"><a class="btn gh icon-btn" data-modal-url href="{{ route('admin.content.edit', [$section, $item->getKey()]) }}" aria-label="Sửa lịch thi ngày {{ $item->date->format('d/m/Y') }}" title="Sửa"><x-admin.icon name="edit" /></a><form method="post" action="{{ route('admin.content.destroy', [$section, $item->getKey()]) }}" onsubmit="return confirm('Xóa bản ghi này?')">@csrf @method('DELETE')<button class="btn danger icon-btn" type="submit" aria-label="Xóa lịch thi ngày {{ $item->date->format('d/m/Y') }}" title="Xóa"><x-admin.icon name="trash" /></button></form></div>@else<a class="btn gh sm" data-modal-url href="{{ route('admin.content.edit', [$section, $item->getKey()]) }}">Sửa</a>@endif</td></tr>
@endforeach</tbody></table></div>{{ $records->links() }}</div>
@endif
@endif
@endsection
