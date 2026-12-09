<?php

namespace App\Http\Controllers;

use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use Illuminate\Http\Request;

/** Lọc lịch thi ngay trên server (qua tham số URL) nên chạy được cả khi tắt JavaScript. */
class ScheduleController extends Controller
{
    public function __invoke(Request $request)
    {
        $all = ExamSchedule::query()->with('school')->orderBy('date')->get()->map(fn (ExamSchedule $schedule) => [
            'date' => $schedule->date->format('Y-m-d'), 'province' => $schedule->school->province,
            'center' => $schedule->school->name, 'address' => $schedule->school->address,
            'categories' => $schedule->license_classes ?? [],
        ]);
        $filters = [];

        foreach (['hang', 'thang', 'tinh'] as $name) {
            $value = $request->query($name);
            $filters[$name] = is_string($value) ? $value : '';
        }

        $items = $all
            ->when($filters['hang'] !== '', fn ($c) => $c->filter(fn ($i) => in_array($filters['hang'], $i['categories'], true)))
            ->when($filters['thang'] !== '', fn ($c) => $c->filter(fn ($i) => str_starts_with($i['date'], $filters['thang'])))
            ->when($filters['tinh'] !== '', fn ($c) => $c->where('province', $filters['tinh']))
            ->values();

        return view('pages.schedule', [
            'items' => $items,
            'filters' => $filters,
            'categories' => $all->pluck('categories')->flatten()->unique()->sort(SORT_NATURAL)->values(),
            'months' => $all->map(fn ($i) => substr($i['date'], 0, 7))->unique()->sort()->values(),
            'provinces' => $all->pluck('province')->merge(ExamSchool::query()->distinct()->pluck('province'))->unique()->sort()->values(),
            'schools' => ExamSchool::query()->when($filters['tinh'] !== '', fn ($query) => $query->where('province', $filters['tinh']))->orderBy('name')->paginate(12)->withQueryString(),
        ]);
    }
}
