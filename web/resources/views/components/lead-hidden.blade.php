@props(['source'])
@csrf
<input type="hidden" name="source" value="{{ $source }}">
{{-- Ô bẫy bot --}}
<div class="absolute -left-[9999px]" aria-hidden="true">
    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
</div>
