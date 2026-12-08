<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\Schema;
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
            if (Schema::hasTable('questions') && Question::exists()) {
                $this->questions = Question::query()->with('sets')->orderBy('number')->get()->mapWithKeys(function (Question $question) {
                    $sets = $question->sets->mapWithKeys(fn ($set) => [$set->code => true])->all();
                    $critical = $question->sets->mapWithKeys(fn ($set) => [$set->code => (bool) $set->pivot->is_critical])->all();

                    return [$question->number => [
                        'id' => $question->number, 'q' => $question->text, 'chapter' => $question->chapter_number,
                        'options' => $question->options, 'correct' => $question->correct_index,
                        'image' => $question->image, 'tip' => $question->tip,
                        'sets' => $sets + ['A1' => false, 'B1' => false, 'oto' => false],
                        'diemLiet' => $critical['oto'] ?? false,
                        'diemLietA1' => $critical['A1'] ?? false,
                        'diemLietB1' => $critical['B1'] ?? false,
                        'critical' => $critical,
                        'explanation' => $question->explanation,
                        'explanation_status' => $question->explanation_status,
                        'slug' => $question->slug,
                    ]];
                })->all();

                return $this->questions;
            }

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

    public function isCritical(array $question, array $class): bool
    {
        return $class['dl_key'] === 'critical'
            ? (bool) ($question['critical'][$class['bank']] ?? false)
            : (bool) $question[$class['dl_key']];
    }

    /** Số lượng câu theo từng hạng, dùng cho màn hình chọn đề. */
    public function stats(?array $classes = null): array
    {
        return array_map(function (array $class) {
            $bank = $this->forClass($class);
            $chapters = array_count_values(array_column($bank, 'chapter'));
            ksort($chapters);

            return [
                'total' => count($bank),
                'critical' => count(array_filter($bank, fn ($q) => $this->isCritical($q, $class))),
                'chapters' => $chapters,
            ];
        }, $classes ?? config('quiz.classes'));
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
