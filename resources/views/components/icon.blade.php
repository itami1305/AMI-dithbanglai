@props(['name'])
@php
    // Nhúng thẳng SVG để không phải tải cả bộ font icon.
    static $icons = [];
    if (! isset($icons[$name])) {
        $svg = file_get_contents(resource_path("svg/{$name}.svg"));
        preg_match('/viewBox="0 0 (\d+) (\d+)"/', $svg, $box);
        preg_match('/<path[^>]*>/', $svg, $path);
        $icons[$name] = [$box[1], $box[2], $path[0]];
    }
    [$w, $h, $path] = $icons[$name];
@endphp
<svg {{ $attributes->class('icon') }} viewBox="0 0 {{ $w }} {{ $h }}" style="width: {{ round($w / $h, 3) }}em" aria-hidden="true" focusable="false">{!! $path !!}</svg>
