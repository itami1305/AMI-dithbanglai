<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Question;
use App\Models\QuestionSet;
use App\Services\QuestionBank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuestionSeeder extends Seeder
{
    /** code => [tên, nhãn ngắn, khóa đánh dấu điểm liệt trong file nguồn] */
    private const SETS = [
        'A1' => ['Bộ 250 câu (A1, A)', 'A1', 'diemLietA1'],
        'B1' => ['Bộ 300 câu (B1)', 'B1', 'diemLietB1'],
        'oto' => ['Bộ 600 câu (B, C1, C, D, E)', 'ô tô', 'diemLiet'],
    ];

    public function run(QuestionBank $bank): void
    {
        if (Question::exists()) {
            return;
        }

        $explanations = json_decode(file_get_contents(resource_path('quiz/critical-explanations.json')), true, flags: JSON_THROW_ON_ERROR);
        $status = config('quiz.critical_explanations') === 'approved' ? 'approved' : 'draft';
        $now = now();

        DB::transaction(function () use ($bank, $explanations, $status, $now) {
            foreach (config('quiz.chapters') as $number => $name) {
                Chapter::firstOrCreate(['number' => $number], ['name' => $name]);
            }

            $sets = [];

            foreach (array_keys(self::SETS) as $order => $code) {
                [$name, $label] = self::SETS[$code];
                $sets[$code] = QuestionSet::firstOrCreate(['code' => $code], ['name' => $name, 'short_label' => $label, 'sort_order' => $order + 1]);
            }

            $questions = $links = [];

            foreach ($bank->all() as $number => $question) {
                $explanation = $explanations[$number] ?? null;

                $questions[] = [
                    'number' => $number,
                    'chapter_number' => $question['chapter'],
                    // Cùng công thức với trang câu điểm liệt đang chạy để không đổi URL.
                    'slug' => "cau-{$number}-".Str::slug(Str::words($question['q'], 14, '')),
                    'text' => $question['q'],
                    'options' => json_encode($question['options'], JSON_UNESCAPED_UNICODE),
                    'correct_index' => $question['correct'],
                    'image' => $question['image'] ? basename($question['image']) : null,
                    'tip' => $question['tip'] ?? null,
                    'explanation' => $explanation,
                    'explanation_status' => $explanation === null ? null : $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                foreach (self::SETS as $code => [, , $criticalKey]) {
                    if ($question['sets'][$code]) {
                        $links[] = ['question_set_id' => $sets[$code]->id, 'question_number' => $number, 'is_critical' => $question[$criticalKey]];
                    }
                }
            }

            foreach (array_chunk($questions, 100) as $chunk) {
                Question::insert($chunk);
            }

            foreach (array_chunk($links, 200) as $chunk) {
                DB::table('question_set_question')->insert($chunk);
            }
        });
    }
}
