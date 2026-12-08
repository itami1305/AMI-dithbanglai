<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Question;
use App\Services\QuestionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionSetController extends ApiController
{
    private const PER_PAGE = 50;

    public function __construct(private QuestionCatalog $catalog) {}

    public function index(): JsonResponse
    {
        return $this->attempt('tải danh sách bộ đề', fn () => response()->json([
            'data' => $this->catalog->setSummaries(self::PER_PAGE),
        ]));
    }

    public function questions(Request $request, string $code): JsonResponse
    {
        return $this->attempt('tải danh sách câu hỏi', function () use ($request, $code) {
            $input = $request->validate([
                'page' => ['integer', 'min:1'],
                'per_page' => ['integer', 'min:1', 'max:'.self::PER_PAGE],
                'chapter' => ['integer', 'min:1'],
                'critical' => ['in:0,1'],
            ], [
                'page.*' => 'Tham số page phải là số nguyên từ 1.',
                'per_page.*' => 'Tham số per_page phải từ 1 đến '.self::PER_PAGE.'.',
                'chapter.*' => 'Tham số chapter phải là số chương.',
                'critical.*' => 'Tham số critical chỉ nhận 0 hoặc 1.',
            ]);

            $set = $this->catalog->set($code);
            $page = (int) ($input['page'] ?? 1);
            $paginator = $this->catalog
                ->inSet($set, isset($input['chapter']) ? (int) $input['chapter'] : null, (bool) ($input['critical'] ?? false))
                ->paginate((int) ($input['per_page'] ?? self::PER_PAGE), ['questions.*'], 'page', $page);

            $totalPages = (int) ceil($paginator->total() / $paginator->perPage());

            if ($page > max($totalPages, 1)) {
                throw new ApiException(404, 'page_out_of_range', "Trang {$page} không tồn tại, bộ này có {$totalPages} trang.", [
                    'page' => $page,
                    'total_pages' => $totalPages,
                ]);
            }

            return response()->json([
                'data' => collect($paginator->items())->map(fn (Question $question) => [
                    'number' => $question->number,
                    'slug' => $question->slug,
                    'text' => $question->text,
                    'chapter' => $question->chapter_number,
                    'is_critical' => (bool) $question->pivot->is_critical,
                    'has_image' => $question->image !== null,
                ]),
                'meta' => [
                    'page' => $page,
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'total_pages' => $totalPages,
                ],
            ]);
        });
    }
}
