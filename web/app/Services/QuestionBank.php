<?php

namespace App\Services;

use RuntimeException;

/**
 * Đọc bộ câu hỏi từ resources/ (không nằm trong public/ nên không tải trực tiếp được).
 */
class QuestionBank
{
    /** @var array<int, array>|null */
    private ?array $questions = null;

    /** @return array<int, array> câu hỏi, khóa là số câu (id) */
    public function all(): array
    {
        if ($this->questions === null) {
            $data = json_decode((string) @file_get_contents(config('quiz.data_path')), true);

            if (empty($data['questions'])) {
                throw new RuntimeException('Không đọc được bộ câu hỏi.');
            }

            $this->questions = array_column($data['questions'], null, 'id');
        }

        return $this->questions;
    }

    public function find(int $id): array
    {
        return $this->all()[$id] ?? throw new RuntimeException("Không có câu hỏi {$id}.");
    }

    /** @return array<int, array> các câu thuộc bộ đề của một hạng */
    public function forClass(array $class): array
    {
        return array_filter($this->all(), fn (array $q) => $q['sets'][$class['bank']]);
    }

    /** Số lượng câu theo từng hạng, dùng cho màn hình chọn đề. */
    public function stats(): array
    {
        return array_map(function (array $class) {
            $bank = $this->forClass($class);
            $chapters = array_count_values(array_column($bank, 'chapter'));
            ksort($chapters);

            return [
                'total' => count($bank),
                'critical' => count(array_filter($bank, fn ($q) => $q[$class['dl_key']])),
                'chapters' => $chapters,
            ];
        }, config('quiz.classes'));
    }

    public function imageFile(array $question): ?string
    {
        if (empty($question['image'])) {
            return null;
        }

        $file = config('quiz.image_path').DIRECTORY_SEPARATOR.basename($question['image']);

        return is_file($file) ? $file : null;
    }
}
