{{-- Hai mục của Quy định đào tạo. Cần $tab (sets | review), $reviewCount. --}}
<nav class="chips" aria-label="Quy định đào tạo">
    <a href="{{ route('admin.training-rules.index') }}" @class(['chip', 'on' => $tab === 'sets'])>Bộ quy định</a>
    <a href="{{ route('admin.training-rules.review') }}" @class(['chip', 'on' => $tab === 'review'])>Hồ sơ cần rà soát <b>{{ $reviewCount }}</b></a>
</nav>
