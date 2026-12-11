@extends('admin.layout')
@section('title', 'Cấu hình website')
@section('content')
<div class="top"><div><div class="eyebrow">Website</div><h1>Cấu hình website</h1></div><div class="top-actions"><a class="btn" href="{{ route('admin.settings.create') }}" data-modal-url>+ Thêm cấu hình</a></div></div>
<div class="card"><h2>Danh sách</h2><div class="table-wrap"><table class="settings-table"><thead><tr><th>Mã</th><th>Tên hiển thị</th><th>Giá trị</th><th>Thao tác</th></tr></thead><tbody>
@foreach($settings as $setting)
<tr>
    <td><code>{{ $setting->key }}</code></td>
    <td>{{ $setting->label() }}<small class="setting-key"><code>{{ $setting->key }}</code></small><span class="tag t-r setting-type">{{ $setting->type->label() }}</span></td>
    <td class="setting-value">
        @if($setting->type === \App\Enums\SettingType::File)
            @if($url = $setting->fileUrl())<a href="{{ $url }}" target="_blank" rel="noopener" class="setting-thumb" title="{{ $setting->value }}"><img src="{{ $url }}" alt="" loading="lazy"></a>@else<span class="muted">Chưa có ảnh</span>@endif
        @elseif($setting->type === \App\Enums\SettingType::Color)
            <span class="setting-swatch" style="background: {{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $setting->value) ? $setting->value : 'transparent' }}"></span><code>{{ $setting->value }}</code>
        @else
            <span title="{{ $setting->preview(500) }}">{{ $setting->preview() }}</span>
        @endif
    </td>
    <td><a class="btn gh sm" data-modal-url href="{{ route('admin.settings.edit', $setting) }}" aria-label="Sửa {{ $setting->label() }}">Sửa</a></td>
</tr>
@endforeach
</tbody></table></div>{{ $settings->links() }}</div>
@endsection
