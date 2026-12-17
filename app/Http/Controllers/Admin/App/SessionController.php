<?php

namespace App\Http\Controllers\Admin\App;

use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Services\App\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ca học giáo viên đã khai trên app. */
class SessionController extends AppAdminController
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải ca học', function () use ($request) {
            $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'teacher' => ['nullable', 'integer']]);

            return view('admin.app.sessions', [
                'date' => $filters['date'] ?? null,
                'teacherId' => $filters['teacher'] ?? null,
                'teachers' => Teacher::query()->orderBy('name')->get(['id', 'name']),
                'sessions' => TrainingSession::query()->with(['teacher.school:id,name', 'bookings.student:id,name,phone'])
                    ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('starts_at', $date))
                    ->when($filters['teacher'] ?? null, fn (Builder $query, $id) => $query->where('teacher_id', $id))
                    ->orderByDesc('starts_at')->paginate(20)->withQueryString(),
            ]);
        });
    }

    public function cancel(Request $request, TrainingSession $session, BookingService $bookings): RedirectResponse
    {
        return $this->tryApp('hủy ca học', function () use ($request, $session, $bookings) {
            $input = $request->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Cần nhập lý do hủy ca.']);
            $bookings->cancelSession($session, $input['reason']);

            return back()->with('status', 'Đã hủy ca và báo cho học viên.');
        });
    }
}
