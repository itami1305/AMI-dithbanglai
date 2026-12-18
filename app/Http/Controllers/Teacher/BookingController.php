<?php

namespace App\Http\Controllers\Teacher;

use App\Exceptions\ApiException;
use App\Models\SessionBooking;
use App\Services\App\BookingService;
use App\Support\ValidationMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Xác nhận lượt đặt và ghi kết quả buổi học, chỉ trong ca của chính giáo viên. */
class BookingController extends TeacherWebController
{
    public function __construct(private BookingService $bookings) {}

    public function show(int $booking): View
    {
        return $this->tryAction('mở lượt đặt', fn () => view('teacher.booking', ['booking' => $this->find($booking)->load(['session', 'student.enrollment', 'latestResult', 'results'])]));
    }

    public function confirm(Request $request, int $booking): RedirectResponse
    {
        return $this->tryApp('xác nhận lượt đặt', function () use ($request, $booking) {
            $model = $this->bookings->confirm($this->find($booking));

            return $this->done($request, 'teacher.sessions.show', ['session' => $model->training_session_id], "Đã xác nhận {$model->student->name}.");
        });
    }

    public function reject(Request $request, int $booking): RedirectResponse
    {
        return $this->tryApp('từ chối lượt đặt', function () use ($request, $booking) {
            $input = $request->validate(['reason' => ['required', 'string', 'max:200']], ValidationMessages::ALL, ['reason' => 'lý do']);
            $model = $this->bookings->reject($this->find($booking), $input['reason']);

            return $this->done($request, 'teacher.sessions.show', ['session' => $model->training_session_id], 'Đã từ chối và báo học viên.');
        });
    }

    public function record(Request $request, int $booking): RedirectResponse
    {
        return $this->tryApp('lưu kết quả', function () use ($request, $booking) {
            try {
                $result = $this->bookings->recordFrom($this->find($booking), $request->all());
            } catch (ApiException $e) {
                // Số liệu bất thường: form hiện thêm ô xác nhận kèm lý do.
                throw $e->errorCode === 'abnormal_result' ? ValidationException::withMessages($e->details) : $e;
            }

            return $this->done($request, 'teacher.bookings.show', ['booking' => $booking], $result->savedMessage());
        });
    }

    private function find(int $id): SessionBooking
    {
        return SessionBooking::query()->whereHas('session', fn ($query) => $query->where('teacher_id', $this->teacher()->id))->findOrFail($id);
    }
}
