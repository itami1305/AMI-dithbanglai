{{-- File upload control (uploadfile). Requires $name, $label; optional $current (stored path), $url (link to the stored file), $accept, $hint, $maxKb (size limit, default 10 MB), $disabled. --}}
<div class="uploadfile full" data-uploadfile data-max-kb="{{ $maxKb ?? 10240 }}">
    <label class="uploadfile-zone">
        <span class="uploadfile-label">{{ $label }}</span>
        <input type="file" name="{{ $name }}" accept="{{ $accept ?? '.pdf,.jpg,.jpeg,.png' }}" @disabled($disabled ?? false)>
        <span class="uploadfile-text" data-uploadfile-text>Kéo thả file vào đây hoặc bấm để chọn</span>
        <small class="muted">{{ $hint ?? 'PDF, JPG hoặc PNG, tối đa 10 MB' }}</small>
    </label>
    <p class="uploadfile-error" role="alert" data-uploadfile-error hidden></p>
    @if($current ?? null)
        <div class="uploadfile-current">
            <a href="{{ $url }}" target="_blank" rel="noopener">Xem file đã tải lên ({{ basename($current) }})</a>
            <label><input type="checkbox" name="remove_{{ $name }}" value="1"> Xóa file này</label>
        </div>
    @endif
</div>
