<?php

namespace App\Http\Controllers\Api\App;

use App\Exceptions\ApiException;
use App\Http\Controllers\Api\ApiController;
use App\Models\Question;
use App\Models\StudentDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Trả ảnh câu hỏi và giấy tờ qua đường dẫn ký có hạn. */
class FileController extends ApiController
{
    public function question(int $number): BinaryFileResponse
    {
        return $this->attempt("tải hình câu {$number}", function () use ($number) {
            $image = Question::query()->find($number)?->image;
            $file = $image ? config('quiz.image_path').DIRECTORY_SEPARATOR.basename($image) : null;

            if ($file === null || ! is_file($file)) {
                throw new ApiException(404, 'image_not_found', "Câu {$number} không có hình.");
            }

            return response()->file($file, ['Cache-Control' => 'private, max-age=86400']);
        });
    }

    public function document(StudentDocument $document): BinaryFileResponse
    {
        return $this->attempt('mở giấy tờ', function () use ($document) {
            $disk = Storage::disk(StudentDocument::DISK);
            if (! $disk->exists($document->file)) {
                throw new ApiException(404, 'file_not_found', 'Tệp giấy tờ không còn trên máy chủ. Vui lòng tải lên lại.');
            }

            return response()->file($disk->path($document->file), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        });
    }
}
