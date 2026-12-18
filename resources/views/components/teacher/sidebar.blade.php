@php
    $teacher = auth('teacher')->user()->teacher;
    $manager = $teacher->isManager();
    $chip = \App\Enums\SchoolEventKind::Chip;
    $graduation = \App\Enums\SchoolEventKind::Graduation;
    // route, nhãn, icon, mẫu tuyến đang mở, chỉ điều hành, tham số tuyến
    $groups = [
        '' => [['teacher.home', 'Tổng quan', 'grid', 'teacher.home', false]],
        'Giảng dạy' => [
            ['teacher.sessions.index', 'Lịch dạy', 'calendar', ['teacher.sessions.*', 'teacher.bookings.*'], false],
            ['teacher.templates.index', 'Ca mẫu hằng tuần', 'repeat', 'teacher.templates.*', false],
            ['teacher.students.index', 'Học viên', 'users', 'teacher.students.*', false],
        ],
        'Thi' => [
            ['teacher.events.index', $chip->label(), 'chip', 'teacher.events.*', true, $chip],
            ['teacher.events.index', $graduation->label(), 'award', 'teacher.events.*', true, $graduation],
            ['teacher.exams.index', 'Kỳ sát hạch', 'flag', 'teacher.exams.*', false],
            ['teacher.exam-results', 'Kết quả sát hạch', 'check', 'teacher.exam-results', false],
        ],
        'Trường' => [
            ['teacher.courses.index', 'Khóa và lớp', 'book', ['teacher.courses.*', 'teacher.groups.*'], true],
            ['teacher.teachers.index', 'Giáo viên', 'users', 'teacher.teachers.*', true],
            ['teacher.vehicles.index', 'Xe tập lái', 'car', 'teacher.vehicles.*', true],
            ['teacher.reports.index', 'Báo cáo', 'chart', 'teacher.reports.*', false],
            ['teacher.school', 'Thông tin trường', 'building', 'teacher.school*', false],
        ],
        'Cá nhân' => [
            ['teacher.profile', 'Hồ sơ của tôi', 'user', 'teacher.profile', false],
            ['teacher.reviews.index', 'Đánh giá', 'star', 'teacher.reviews.*', false],
            ['teacher.password', 'Đổi mật khẩu', 'lock', 'teacher.password', false],
        ],
    ];
    $openKind = request()->route('kind');
    $openKind = $openKind instanceof \BackedEnum ? $openKind->value : $openKind;
@endphp
<aside class="side" id="side">
    <x-admin.brand :href="route('teacher.home')" title="AMI TRƯỜNG" />
    <div class="nav-caption">{{ mb_strtoupper($teacher->school->name) }}</div>
    @foreach ($groups as $caption => $items)
    @if ($caption !== '')<div class="nav-caption nav-group" id="nav-{{ $loop->index }}">{{ $caption }}</div>@endif
    <nav class="side-flat" @if ($caption !== '') aria-labelledby="nav-{{ $loop->index }}" @else aria-label="Trang chính" @endif>
        @foreach ($items as $item)
            @continue ($item[4] && ! $manager)
            @php($kind = $item[5] ?? null)
            @php($active = request()->routeIs($item[3]) && ($kind === null || $openKind === $kind->value))
            <a href="{{ route($item[0], $kind ? ['kind' => $kind->value] : []) }}" @class(['on' => $active]) @if($active) aria-current="page" @endif>
                <x-admin.icon :name="$item[2]" /><span>{{ $item[1] }}</span>
            </a>
        @endforeach
    </nav>
    @endforeach
    <div class="side-bottom">
        <form method="post" action="{{ route('teacher.logout') }}">@csrf<button class="side-logout" type="submit">Đăng xuất</button></form>
        <div class="side-account"><div class="av">{{ mb_substr($teacher->name, 0, 1) }}</div><div>{{ $teacher->name }}<small>{{ $teacher->position->label() }}</small></div></div>
    </div>
</aside>
