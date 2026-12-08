<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * 60 câu điểm liệt được công khai thành trang riêng để Google đọc được.
 * Các câu còn lại KHÔNG được đưa ra qua lớp này.
 */
class CriticalQuestions
{
    private ?array $items = null;

    public function __construct(private QuestionBank $bank) {}

    /** @return array<int, array> khóa là số câu, mỗi câu kèm slug và giải thích */
    public function all(): array
    {
        if ($this->items === null) {
            $explanations = json_decode(file_get_contents(resource_path('quiz/critical-explanations.json')), true);
            $this->items = [];

            foreach ($this->bank->all() as $id => $question) {
                if (! $question['diemLiet']) {
                    continue;
                }

                $this->items[$id] = $question + [
                    'slug' => $question['slug'] ?? "cau-{$id}-".Str::slug(Str::words($question['q'], 14, '')),
                    'explanation' => $question['explanation'] ?? ($explanations[$id] ?? null),
                    'explanation_status' => $question['explanation_status'] ?? null,
                    'classes' => array_keys(array_filter([
                        'A1, A' => $question['diemLietA1'],
                        'B1' => $question['diemLietB1'],
                        'B, C1, C, D, E' => true,
                    ])),
                ];
            }
        }

        return $this->items;
    }
}
