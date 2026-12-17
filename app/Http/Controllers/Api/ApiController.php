<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AppAccount;
use App\Models\Student;
use App\Models\Teacher;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Throwable;

/**
 * Controller chung của mọi API: bắt ngoại lệ và trả phản hồi đúng một mẫu.
 *
 * Thành công: {"data": ..., "message": string|null, "meta": {}}
 * Lỗi (ApiException): {"error": {"code", "message", "details", "request_id"}}
 */
abstract class ApiController extends Controller
{
    /** Thông báo kiểm tra dữ liệu dùng chung; ":attribute" lấy từ tham số $attributes của input(). */
    private const MESSAGES = [
        'required' => 'Cần nhập :attribute.',
        'required_if_accepted' => 'Cần nhập :attribute.',
        'required_with' => 'Cần nhập :attribute.',
        'required_if' => 'Cần nhập :attribute.',
        'string' => ':Attribute không hợp lệ.',
        'integer' => ':Attribute phải là số nguyên.',
        'numeric' => ':Attribute phải là số.',
        'boolean' => ':Attribute không hợp lệ.',
        'array' => ':Attribute không hợp lệ.',
        'email' => ':Attribute không đúng định dạng.',
        'regex' => ':Attribute không đúng định dạng.',
        'date' => ':Attribute không phải ngày hợp lệ.',
        'date_format' => ':Attribute không đúng định dạng.',
        'after' => ':Attribute phải sau :date.',
        'in' => ':Attribute không nằm trong danh sách cho phép.',
        'exists' => ':Attribute không tồn tại.',
        'uuid' => ':Attribute không hợp lệ.',
        'file' => ':Attribute phải là một tệp.',
        'mimes' => ':Attribute chỉ nhận tệp :values.',
        'uploaded' => 'Không tải được :attribute lên. Tệp có thể quá lớn.',
        'confirmed' => ':Attribute nhập lại không khớp.',
        'min.string' => ':Attribute cần ít nhất :min ký tự.',
        'min.numeric' => ':Attribute nhỏ nhất là :min.',
        'min.array' => ':Attribute cần ít nhất :min mục.',
        'max.string' => ':Attribute tối đa :max ký tự.',
        'max.numeric' => ':Attribute lớn nhất là :max.',
        'max.array' => ':Attribute tối đa :max mục.',
        'max.file' => ':Attribute tối đa :max KB.',
        'gt.numeric' => ':Attribute phải lớn hơn :value.',
    ];

    /**
     * try/catch chung cho mọi endpoint.
     *
     * @param  string  $action  việc đang làm, được ghép vào thông báo lỗi
     */
    protected function attempt(string $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            throw ApiException::from($e, $action);
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function success(mixed $data = null, ?string $message = null, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json(
            ['data' => $data, 'message' => $message, 'meta' => (object) $meta],
            $status,
            options: JSON_UNESCAPED_UNICODE,
        );
    }

    protected function created(mixed $data, ?string $message = null): JsonResponse
    {
        return $this->success($data, $message, status: 201);
    }

    /**
     * @param  class-string<JsonResource>  $resource
     */
    protected function paginated(LengthAwarePaginator $page, string $resource, ?string $message = null): JsonResponse
    {
        return $this->success($resource::collection($page->items()), $message, [
            'page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'total_pages' => $page->lastPage(),
        ]);
    }

    /**
     * Kiểm tra dữ liệu gửi lên với thông báo tiếng Việt chung.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes  tên hiển thị của từng trường
     * @return array<string, mixed>
     */
    protected function input(Request $request, array $rules, array $attributes = []): array
    {
        return $request->validate($rules, self::MESSAGES, $attributes);
    }

    protected function account(Request $request): AppAccount
    {
        return $request->user('sanctum');
    }

    protected function student(Request $request): Student
    {
        return $this->account($request)->student ?? throw new ApiException(403, 'forbidden', 'Tài khoản này không có hồ sơ học viên.');
    }

    protected function teacher(Request $request): Teacher
    {
        return $this->account($request)->teacher ?? throw new ApiException(403, 'forbidden', 'Tài khoản này không có hồ sơ giáo viên.');
    }
}
