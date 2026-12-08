<?php

namespace App\Services;

use Random\Randomizer;

class ExamBuilder
{
    public function __construct(private QuestionBank $bank) {}

    /**
     * Bốc đề thi thử: ngẫu nhiên theo chuyên đề, luôn có đúng 1 câu điểm liệt.
     *
     * @return int[] danh sách số câu, sắp theo chương như đề thật
     */
    public function exam(array $class): array
    {
        $questions = $this->bank->forClass($class);
        $normal = array_filter($questions, fn ($q) => ! $this->bank->isCritical($q, $class));
        $picked = [];

        $groups = $class['structure'] ?? collect($this->distribute($class))
            ->map(fn ($count, $topic) => ['chapters' => config("quiz.topics.{$topic}"), 'count' => $count])->values()->all();
        foreach ($groups as $group) {
            $pool = array_filter($normal, fn ($q) => in_array($q['chapter'], $group['chapters'], true) && ! in_array($q['id'], array_column($picked, 'id'), true));
            if (count($pool) < $group['count']) {
                throw new \RuntimeException('Không đủ câu hỏi trong chương để tạo đề thi.');
            }
            $picked = array_merge($picked, array_slice($this->shuffle($pool), 0, $group['count']));
        }

        $critical = array_filter($questions, fn ($q) => $this->bank->isCritical($q, $class) && ! in_array($q['id'], array_column($picked, 'id'), true));
        $criticalCount = $class['critical_count'] ?? 1;
        if (count($critical) < $criticalCount) {
            throw new \RuntimeException('Không đủ câu điểm liệt để tạo đề thi.');
        }
        $picked = array_merge($picked, array_slice($this->shuffle($critical), 0, $criticalCount));

        $picked = $this->shuffle($picked);
        usort($picked, fn ($a, $b) => $a['chapter'] <=> $b['chapter']);

        return array_column($picked, 'id');
    }

    /**
     * Danh sách câu để ôn: tất cả, câu điểm liệt ("dl") hoặc theo chương ("ch1".."ch6").
     *
     * @return int[]
     */
    public function study(array $class, string $filter): array
    {
        $questions = array_filter($this->bank->forClass($class), fn ($q) => match (true) {
            $filter === 'all' => true,
            $filter === 'dl' => $this->bank->isCritical($q, $class),
            default => $q['chapter'] === (int) substr($filter, 2),
        });

        return array_column($questions, 'id');
    }

    /** Chia số câu theo tỷ lệ (phần dư lớn nhất), dành 1 câu cho điểm liệt. */
    public function distribute(array $class): array
    {
        $rest = $class['total'] - 1;
        $sum = array_sum($class['ratio']);
        $counts = $remainders = [];

        foreach ($class['ratio'] as $topic => $weight) {
            $raw = $rest * $weight / $sum;
            $counts[$topic] = (int) floor($raw);
            $remainders[$topic] = $raw - $counts[$topic];
        }

        arsort($remainders);

        foreach (array_slice(array_keys($remainders), 0, $rest - array_sum($counts)) as $topic) {
            $counts[$topic]++;
        }

        return $counts;
    }

    private function shuffle(array $items): array
    {
        return (new Randomizer)->shuffleArray(array_values($items));
    }
}
