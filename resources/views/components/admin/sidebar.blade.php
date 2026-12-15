@php
    $items = [
        ['route' => 'admin.dashboard', 'label' => 'Tổng quan', 'icon' => 'grid'],
        ['route' => 'admin.leads.*', 'href' => 'admin.leads.index', 'label' => 'Lead tư vấn', 'icon' => 'users'],
        ['route' => 'admin.students.*', 'href' => 'admin.students.index', 'label' => 'Hồ sơ học viên', 'icon' => 'users'],
        ['route' => 'admin.content.index', 'section' => 'courses', 'label' => 'Khóa học', 'icon' => 'book'],
        ['route' => 'admin.content.index', 'section' => 'schedules', 'label' => 'Lịch thi', 'icon' => 'calendar'],
        ['route' => 'admin.schools.*', 'href' => 'admin.schools.index', 'label' => 'Trường thi', 'icon' => 'grid'],
        ['route' => 'admin.tips.*', 'href' => 'admin.tips.index', 'label' => 'Mẹo thi', 'icon' => 'book'],
        ['route' => 'admin.videos.*', 'href' => 'admin.videos.index', 'label' => 'Video giới thiệu', 'icon' => 'play'],
        ['route' => 'admin.settings.*', 'href' => 'admin.settings.index', 'label' => 'Website', 'icon' => 'grid'],
    ];
@endphp
<aside class="side" id="side">
    <x-admin.brand :href="route('admin.dashboard')" />
    <div class="nav-caption">KHÔNG GIAN LÀM VIỆC</div>
    <button class="nav-parent" type="button" aria-expanded="true" aria-controls="admin-menu">
        <x-admin.icon name="grid" /><span>Quản trị AMI</span><x-admin.icon name="chevron" />
    </button>
    <nav id="admin-menu" aria-label="Quản trị">
        @foreach ($items as $item)
            @php($active = request()->routeIs($item['route']) && (!isset($item['section']) || request()->route('section') === $item['section']))
            <a href="{{ isset($item['section']) ? route($item['route'], $item['section']) : route($item['href'] ?? $item['route']) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>
                <x-admin.icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
            </a>
        @endforeach
        @php($examActive = (request()->routeIs('admin.content.*') && in_array(request()->route('section'), ['classes', 'sets', 'chapters'], true)) || request()->routeIs('admin.questions.*'))
        <div class="nav-group">
            <button class="nav-exam-parent" type="button" aria-expanded="{{ $examActive ? 'true' : 'false' }}" aria-controls="admin-exam-menu">
                <x-admin.icon name="grid" /><span>Đề thi</span><x-admin.icon name="chevron" />
            </button>
            <div id="admin-exam-menu" class="nav-exam-children" @unless($examActive) hidden @endunless>
                @foreach ([['section' => 'classes', 'label' => 'Hạng bằng', 'icon' => 'book'], ['section' => 'sets', 'label' => 'Bộ đề', 'icon' => 'grid'], ['section' => 'chapters', 'label' => 'Chương', 'icon' => 'book'], ['route' => 'admin.questions.index', 'label' => 'Câu hỏi', 'icon' => 'grid']] as $item)
                    @php($active = isset($item['section']) ? request()->routeIs('admin.content.*') && request()->route('section') === $item['section'] : request()->routeIs('admin.questions.*'))
                    <a href="{{ isset($item['section']) ? route('admin.content.index', $item['section']) : route($item['route']) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>
                        <x-admin.icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
        <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')]) @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
            <x-admin.icon name="users" /><span>Tài khoản</span>
        </a>
    </nav>
    <div class="side-bottom">
        <a href="{{ route('home') }}" target="_blank" rel="noopener"><x-admin.icon name="external" /><span>Xem trang web</span></a>
        <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="side-logout" type="submit">Đăng xuất</button></form>
        <div class="side-account"><div class="av">{{ mb_substr(auth('admin')->user()->name, 0, 1) }}</div><div>{{ auth('admin')->user()->name }}<small>Trang quản trị</small></div></div>
    </div>
</aside>
