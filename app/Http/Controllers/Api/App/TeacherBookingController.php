<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\TeacherBookingResource;
use App\Models\SessionBooking;
use App\Services\App\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Giáo viên xác nhận lượt đặt và ghi kết quả buổi dạy. */
class TeacherBookingController extends ApiController
{
    private const RELATIONS = ['session', 'student.enrollment', 'latestResult', 'results'];

    public function __construct(private BookingService $bookings) {}

    public function show(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('tải lượt đặt', fn () => $this->respond($this->find($request, $booking)));
    }

    public function confirm(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('xác nhận lượt đặt', fn () => $this->respond($this->bookings->confirm($this->find($request, $booking)), 'Đã xác nhận.'));
    }

    public function reject(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('từ chối lượt đặt', function () use ($request, $booking) {
            $input = $this->input($request, ['reason' => ['required', 'string', 'max:200']], ['reason' => 'lý do']);

            return $this->respond($this->bookings->reject($this->find($request, $booking), $input['reason']), 'Đã từ chối và báo học viên.');
        });
    }

    public function record(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('lưu kết quả', function () use ($request, $booking) {
            $result = $this->bookings->recordFrom($this->find($request, $booking), $request->all());

            return $this->respond($this->find($request, $booking), $result->savedMessage());
        });
    }

    private function respond(SessionBooking $booking, ?string $message = null): JsonResponse
    {
        return $this->success(new TeacherBookingResource($booking->load(self::RELATIONS)), $message);
    }

    private function find(Request $request, int $id): SessionBooking
    {
        return SessionBooking::query()->with(self::RELATIONS)
            ->whereHas('session', fn ($query) => $query->where('teacher_id', $this->teacher($request)->id))->findOrFail($id);
    }
}
