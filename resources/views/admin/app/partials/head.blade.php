{{-- Đầu trang form: $eyebrow, $heading, $back (tuyến danh sách); tùy chọn $tag [tone, nhãn]; $backUrl và $backLabel khi quay lại một trang con, hiện cả trong modal. --}}
<div class="top"><div><div class="eyebrow">{{ $eyebrow }}</div><h1>{{ $heading }}</h1></div>@isset($tag)<span class="tag {{ $tag[0] }}">{{ $tag[1] }}</span>@endisset</div>
@isset($backUrl)<p><a href="{{ $backUrl }}">← {{ $backLabel }}</a></p>@elseif(! request()->boolean('modal'))<p><a href="{{ route($back) }}">← Quay lại danh sách</a></p>@endisset
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
