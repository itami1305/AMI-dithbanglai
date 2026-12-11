<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ExamSchedule;
use App\Models\Lead;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return $this->tryAction('tải trang tổng quan', function () {
            $start = now()->startOfMonth()->subMonths(5);
            $registrations = Lead::query()->where('created_at', '>=', $start)->get(['created_at'])
                ->groupBy(fn (Lead $lead) => $lead->created_at->format('Y-n'));
            $months = collect(range(5, 0))->map(function (int $offset) use ($registrations): array {
                $date = now()->startOfMonth()->subMonths($offset);

                return ['label' => 'T'.$date->month, 'count' => (int) ($registrations->get($date->year.'-'.$date->month)?->count() ?? 0)];
            });

            return view('admin.dashboard', [
                'leadCount' => Lead::count(),
                'courseCount' => Course::where('is_active', true)->count(),
                'scheduleCount' => ExamSchedule::whereDate('date', '>=', today())->count(),
                'recentLeads' => Lead::latest()->limit(5)->get(),
                'upcomingSchedules' => ExamSchedule::with('school')->whereDate('date', '>=', today())->orderBy('date')->limit(5)->get(),
                'months' => $months,
                'maxRegistrations' => max(1, $months->max('count')),
            ]);
        });
    }
}
