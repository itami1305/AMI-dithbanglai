<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\LicenseClass;
use App\Models\Question;
use App\Services\ExamGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamController extends ApiController
{
    public function store(Request $request, ExamGenerator $generator): JsonResponse
    {
        return $this->attempt('tạo đề thi thử', function () use ($request, $generator) {
            $code = $request->validate(
                ['license_class' => ['required', 'string', 'max:10']],
                ['license_class.*' => 'Cần gửi license_class là mã hạng bằng.'],
            )['license_class'];

            $class = LicenseClass::where('is_active', true)->where('code', $code)->first()
                ?? throw new ApiException(404, 'license_class_not_found', "Không có hạng bằng \"{$code}\".", ['license_class' => $code]);

            return response()->json(['data' => [
                'license_class' => $class->code,
                'total' => $class->total,
                'minutes' => $class->minutes,
                'pass_score' => $class->pass_score,
                'questions' => $generator->generate($class)->map(fn (Question $question) => [
                    'number' => $question->number,
                    'chapter' => $question->chapter_number,
                    'text' => $question->text,
                    'options' => $question->options,
                    'correct_index' => $question->correct_index,
                    'image_url' => $question->image ? route('api.questions.image', $question->number) : null,
                    'tip' => $question->tip,
                    'is_critical' => (bool) $question->pivot->is_critical,
                ]),
            ]]);
        });
    }
}
