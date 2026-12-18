<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\TeacherStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\App\BookingResource;
use App\Http\Resources\App\SessionResource;
use App\Models\SessionBooking;
use App\Models\SessionReview;
use App\Models\Teacher;
use App\Models\TrainingSession;
use App\Services\App\BookingService;
use App\Services\App\TeacherReviews;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Học viên xem ca trống, đặt, hủy và đánh giá buổi học. */
class BookingController extends ApiController
{
    private const RELATIONS = ['session.teacher', 'session.vehicle', 'latestResult', 'review'];

    public function __construct(private BookingService $bookings, private TeacherReviews $reviews) {}

    public function sessions(Request $request): JsonResponse
    {
        return $this->attempt('tải ca học', function () use ($request) {
            $input = $this->input($request, ['from' => ['nullable', 'date_format:Y-m-d'], 'days' => ['nullable', 'integer', 'min:1', 'max:31']], ['from' => 'ngày bắt đầu', 'days' => 'số ngày']);
            $from = Carbon::parse($input['from'] ?? 'today')->startOfDay();
            $to = $from->copy()->addDays((int) ($input['days'] ?? 7));
            $enrollment = $this->student($request)->enrollment;

            if ($enrollment?->status !== 'studying') {
                return $this->success([], meta: ['blocked_reason' => 'Bạn chưa được ghi danh vào khóa đang học nên chưa đặt lịch được. Vui lòng liên hệ AMI.']);
            }
            $sessions = TrainingSession::query()->notCancelled()
                ->where('starts_at', '>', now())->where('starts_at', '>=', $from)->where('starts_at', '<', $to)
                ->whereHas('teacher', fn ($query) => $query->where('exam_school_id', $enrollment->exam_school_id)->where('status', TeacherStatus::Approved))
                ->with(['teacher', 'vehicle'])->withCount('holdingBookings')->orderBy('starts_at')->get();
            $ratings = $sessions->pluck('teacher')->keyBy('id')->map(fn (Teacher $teacher): array => $this->reviews->score($teacher));
            $sessions->each(fn (TrainingSession $session) => $session->teacher->setAttribute('rating', $ratings[$session->teacher_id]));

            return $this->success(SessionResource::collection($sessions), meta: ['blocked_reason' => null]);
        });
    }

    public function index(Request $request): JsonResponse
    {
        return $this->attempt('tải lịch đã đặt', fn () => $this->success(BookingResource::collection(
            $this->student($request)->bookings()->with(self::RELATIONS)->get()->sortByDesc('session.starts_at')->take(100)->values(),
        )));
    }

    public function show(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('tải buổi học', fn () => $this->success(new BookingResource($this->find($request, $booking))));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->attempt('đặt lịch', function () use ($request) {
            $input = $this->input($request, ['session_id' => ['required', 'integer']], ['session_id' => 'ca học']);
            $booking = $this->bookings->book($this->student($request), (int) $input['session_id']);

            return $this->created(new BookingResource($booking->load(self::RELATIONS)), 'Đã đặt lịch, chờ giáo viên xác nhận.');
        });
    }

    public function cancel(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('hủy lịch', fn () => $this->success(
            new BookingResource($this->bookings->cancelByStudent($this->find($request, $booking))->load(self::RELATIONS)),
            'Đã hủy lịch.',
        ));
    }

    public function review(Request $request, int $booking): JsonResponse
    {
        return $this->attempt('gửi đánh giá', function () use ($request, $booking) {
            $rules = ['stars' => ['required', 'integer', 'min:1', 'max:5'], 'comment' => ['nullable', 'string', 'max:1000'], 'criteria' => ['nullable', 'array']];
            foreach (array_keys(SessionReview::CRITERIA) as $key) {
                $rules["criteria.{$key}"] = ['nullable', 'integer', 'min:1', 'max:5'];
            }
            $input = $this->input($request, $rules, ['stars' => 'số sao', 'comment' => 'nhận xét', 'criteria' => 'tiêu chí', 'criteria.*' => 'điểm tiêu chí']);
            $model = $this->find($request, $booking);

            if (! BookingResource::reviewable($model)) {
                throw new ApiException(409, 'review_not_allowed', $model->review ? 'Bạn đã đánh giá buổi học này.' : 'Chỉ đánh giá được buổi đã học, trong '.SessionReview::WINDOW_DAYS.' ngày.');
            }
            try {
                $model->review()->create($input + ['teacher_id' => $model->session->teacher_id]);
            } catch (UniqueConstraintViolationException) {
                throw new ApiException(409, 'review_not_allowed', 'Bạn đã đánh giá buổi học này.');
            }

            return $this->created(new BookingResource($model->load(self::RELATIONS)), 'Cảm ơn bạn đã đánh giá.');
        });
    }

    private function find(Request $request, int $id): SessionBooking
    {
        return $this->student($request)->bookings()->with(self::RELATIONS)->findOrFail($id);
    }
}
