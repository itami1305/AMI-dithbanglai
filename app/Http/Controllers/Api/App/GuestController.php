<?php

namespace App\Http\Controllers\Api\App;

use App\Enums\SchoolStatus;
use App\Enums\VideoKind;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\CourseResource;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\ExamSchedule;
use App\Models\ExamSchool;
use App\Models\Lead;
use App\Models\Video;
use App\Services\CriticalQuestions;
use App\Support\AppSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Nội dung công khai của app khi chưa đăng nhập, cùng dữ liệu với các trang trên web. */
class GuestController extends ApiController
{
    public function home(): JsonResponse
    {
        return $this->attempt('tải trang chủ', fn () => $this->success([
            'images' => [
                'hero' => AppSettings::image('hero_image'),
                'intro' => AppSettings::image('intro_image'),
                'intro_background' => AppSettings::image('intro_background'),
            ],
            'intro_videos' => $this->videos(VideoKind::Intro),
            'tip_videos' => $this->videos(VideoKind::Tip),
        ]));
    }

    public function courses(): JsonResponse
    {
        return $this->attempt('tải danh sách khóa học', fn () => $this->success(
            Course::query()->where('is_active', true)->with('packages')->orderBy('sort_order')->get()
                ->map(fn (Course $course): array => (new CourseResource($course))->withDetail()->resolve()),
        ));
    }

    public function schedules(): JsonResponse
    {
        return $this->attempt('tải lịch thi', fn () => $this->success(
            ExamSchedule::query()->whereHas('school', fn ($query) => $query->active())->with('school')->orderBy('date')->get()
                ->map(fn (ExamSchedule $item): array => [
                    'id' => $item->id,
                    'date' => $item->date->toDateString(),
                    'province' => $item->school->province,
                    'center' => $item->school->name,
                    'address' => $item->school->addressLine(),
                    'license_classes' => $item->license_classes ?? [],
                ]),
        ));
    }

    public function schools(Request $request): JsonResponse
    {
        return $this->attempt('tải danh sách trường thi', function () use ($request) {
            $input = $this->input($request, [
                'province' => ['nullable', 'string', 'max:100'],
                'page' => ['nullable', 'integer', 'min:1'],
            ], ['province' => 'tỉnh/thành', 'page' => 'trang']);
            $active = ExamSchool::query()->active();
            $page = (clone $active)
                ->when($input['province'] ?? null, fn ($query, string $province) => $query->where('province', $province))
                ->with('licenseClasses:id,code')->orderBy('name')->orderBy('id')->paginate(12);

            return $this->success(
                $page->getCollection()->map(fn (ExamSchool $school): array => [
                    'id' => $school->id,
                    'name' => $school->name,
                    'type_label' => $school->type->label(),
                    'address' => implode(', ', array_filter([$school->addressLine(), $school->province])),
                    'phone' => $school->phone,
                    'license_classes' => $school->licenseClasses->pluck('code'),
                ]),
                meta: [
                    'page' => $page->currentPage(),
                    'total' => $page->total(),
                    'total_pages' => $page->lastPage(),
                    'provinces' => (clone $active)->whereNotNull('province')->distinct()->pluck('province')
                        ->sortBy(fn (string $name): string => Str::lower(Str::ascii($name)))->values(),
                ],
            );
        });
    }

    public function criticalQuestions(CriticalQuestions $questions): JsonResponse
    {
        return $this->attempt('tải danh sách câu điểm liệt', function () use ($questions) {
            $chapters = Chapter::query()->pluck('name', 'number');

            return $this->success(
                collect($questions->all())->groupBy('chapter')->map(fn ($items, int $chapter): array => [
                    'chapter' => $chapters[$chapter] ?? "Chương {$chapter}",
                    'questions' => $items->map(fn (array $item): array => ['number' => $item['id'], 'text' => $item['q']])->values(),
                ])->values(),
                meta: ['total' => count($questions->all())],
            );
        });
    }

    /** Chỉ nhóm câu điểm liệt được trả kèm đáp án, vì web đã công khai nhóm này. */
    public function criticalQuestion(CriticalQuestions $questions, int $number): JsonResponse
    {
        return $this->attempt('tải câu điểm liệt', function () use ($questions, $number) {
            $all = $questions->all();
            $item = $all[$number] ?? throw new ApiException(404, 'question_not_found', "Câu {$number} không phải câu điểm liệt.");
            $numbers = array_keys($all);
            $position = array_search($number, $numbers, true);

            return $this->success([
                'number' => $number,
                'text' => $item['q'],
                'options' => $item['options'],
                'correct_index' => $item['correct'],
                'explanation' => config('quiz.critical_explanations') === 'approved' ? $item['explanation'] : null,
                'image' => empty($item['image']) ? null : URL::temporarySignedRoute('api.app.files.question', now()->addHours(6), ['number' => $number], false),
                'classes' => $item['classes'],
                'position' => $position + 1,
                'total' => count($numbers),
                'previous' => $numbers[$position - 1] ?? null,
                'next' => $numbers[$position + 1] ?? null,
            ]);
        });
    }

    public function storeLead(Request $request): JsonResponse
    {
        return $this->attempt('gửi đăng ký tư vấn', function () use ($request) {
            $input = $this->input($request, [
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', AuthController::PHONE_RULE],
                'interest' => ['nullable', 'string', 'max:100'],
                'course' => ['nullable', 'string', 'max:100'],
                'package' => ['nullable', 'string', 'max:50'],
                'note' => ['nullable', 'string', 'max:1000'],
                'exam_school_id' => ['nullable', 'integer', Rule::exists('exam_schools', 'id')->where('status', SchoolStatus::Active->value)],
            ], ['name' => 'họ tên', 'phone' => 'số điện thoại', 'interest' => 'hạng bằng quan tâm', 'course' => 'khóa học', 'package' => 'gói học', 'note' => 'ghi chú', 'exam_school_id' => 'trường']);
            Lead::create($input + ['source' => Lead::SOURCE_APP]);

            return $this->created(null, 'Đã gửi yêu cầu. AMI sẽ gọi lại cho bạn.');
        });
    }

    /** @return list<array{id: int, title: string, youtube_id: ?string, thumbnail: string}> */
    private function videos(VideoKind $kind): array
    {
        return Video::query()->shown($kind)->get()->map(fn (Video $video): array => [
            'id' => $video->id,
            'title' => $video->title,
            'youtube_id' => $video->youtubeId(),
            // Ảnh trên máy chủ trả đường dẫn tương đối, ảnh YouTube giữ nguyên.
            'thumbnail' => $video->youtubeId() ? $video->thumbnailUrl() : '/'.Video::PLACEHOLDER_IMAGE,
        ])->all();
    }
}
