@php
    $teacher = auth('teacher')->user()->teacher;
    $manager = $teacher->isManager();
    $items = array_filter([
        $manager ? ['route' => 'teacher.home', 'active' => 'teacher.home', 'label' => 'Tổng quan', 'icon' => 'grid'] : null,
        ['route' => 'teacher.school', 'active' => 'teacher.school*', 'label' => 'Thông tin trường', 'icon' => 'building'],
        $manager ? ['route' => 'teacher.courses.index', 'active' => 'teacher.courses.*', 'label' => 'Khóa đào tạo', 'icon' => 'book'] : null,
        $manager ? ['route' => 'teacher.teachers.index', 'active' => 'teacher.teachers.*', 'label' => 'Giáo viên', 'icon' => 'users'] : null,
        ['route' => 'teacher.students.index', 'active' => 'teacher.students.*', 'label' => 'Học viên', 'icon' => 'users'],
        ['route' => 'teacher.password', 'active' => 'teacher.password', 'label' => 'Đổi mật khẩu', 'icon' => 'lock'],
    ]);
@endphp
<aside class="side" id="side">
    <x-admin.brand :href="route('teacher.home')" title="AMI TRƯỜNG" />
    <div class="nav-caption">{{ mb_strtoupper($teacher->school->name) }}</div>
    <nav class="side-flat" aria-label="Quản lý trường">
        @foreach ($items as $item)
            @php($active = request()->routeIs($item['active']))
            <a href="{{ route($item['route']) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>
                <x-admin.icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
    <div class="side-bottom">
        <form method="post" action="{{ route('teacher.logout') }}">@csrf<button class="side-logout" type="submit">Đăng xuất</button></form>
        <div class="side-account"><div class="av">{{ mb_substr($teacher->name, 0, 1) }}</div><div>{{ $teacher->name }}<small>{{ $teacher->position->label() }}</small></div></div>
    </div>
</aside>
