<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Services\QuestionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionController extends ApiController
{
    private const MAX_BATCH = 100;

    public function __construct(private QuestionCatalog $catalog) {}

    public function show(Request $request, int $number): JsonResponse
    {
        return $this->attempt("tải câu hỏi số {$number}", function () use ($request, $number) {
            $input = $request->validate([
                'set' => ['string', 'max:10'],
                'chapter' => ['integer', 'min:1'],
                'critical' => ['in:0,1'],
            ], [
                'set.*' => 'Tham số set không hợp lệ.',
                'chapter.*' => 'Tham số chapter phải là số chương.',
                'critical.*' => 'Tham số critical chỉ nhận 0 hoặc 1.',
            ]);

            $set = $this->catalog->set($input['set'] ?? 'oto');
            $question = $this->catalog->find($number);
            $navigation = $this->catalog->navigation(
                $set,
                $number,
                isset($input['chapter']) ? (int) $input['chapter'] : null,
                (bool) ($input['critical'] ?? false),
            );

            return (new QuestionResource($question))->inSet($set->code)
                ->additional(['meta' => ['navigation' => $navigation]])
                ->response();
        });
    }

    public function batch(Request $request): JsonResponse
    {
        return $this->attempt('tải nhiều câu hỏi', function () use ($request) {
            $input = $request->validate(
                ['numbers' => ['required', 'string', 'regex:/^\d{1,5}(,\d{1,5})*$/']],
                ['numbers.*' => 'Tham số numbers phải là danh sách số câu, cách nhau bằng dấu phẩy.'],
            );
            $numbers = array_map('intval', explode(',', $input['numbers']));

            if (count($numbers) > self::MAX_BATCH) {
                throw new ApiException(422, 'too_many_numbers', 'Chỉ lấy tối đa '.self::MAX_BATCH.' câu một lần, yêu cầu đang có '.count($numbers).'.', [
                    'count' => count($numbers),
                ]);
            }

            $found = Question::with(['chapter', 'sets'])->findMany($numbers)->keyBy('number');
            $missing = array_values(array_diff($numbers, $found->keys()->all()));

            if ($missing !== []) {
                throw new ApiException(404, 'question_not_found', 'Không tìm thấy câu hỏi số '.implode(', ', $missing).'.', ['numbers' => $missing]);
            }

            return QuestionResource::collection(array_map(fn (int $number) => $found[$number], $numbers))->response();
        });
    }

    public function sitemap(): JsonResponse
    {
        return $this->attempt('tải danh mục câu hỏi cho sitemap', fn () => response()->json([
            'data' => $this->catalog->sitemapIndex(),
        ]));
    }

    public function image(int $number): BinaryFileResponse
    {
        return $this->attempt("tải hình câu {$number}", function () use ($number) {
            $question = $this->catalog->find($number);
            $file = $question->image ? config('quiz.image_path').DIRECTORY_SEPARATOR.basename($question->image) : null;

            if ($file === null || ! is_file($file)) {
                throw new ApiException(404, 'image_not_found', "Câu {$number} không có hình.", ['number' => $number]);
            }

            return response()->file($file);
        });
    }
}
