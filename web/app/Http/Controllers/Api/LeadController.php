<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Lead;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeadController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        return $this->attempt('gửi đăng ký tư vấn', function () use ($request) {
            $input = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 .\-]{7,16}[0-9]$/'],
                'interest' => ['nullable', 'string', 'max:100'],
                'course_slug' => ['nullable', 'string', 'max:100'],
                'package_code' => ['nullable', 'string', 'max:50'],
                'note' => ['nullable', 'string', 'max:1000'],
                'source' => ['required', 'in:contact,modal,register'],
            ], [
                'name.*' => 'Họ tên bắt buộc, tối đa 100 ký tự.',
                'phone.required' => 'Số điện thoại là bắt buộc.',
                'phone.*' => 'Số điện thoại chưa đúng định dạng.',
                'interest.*' => 'Nội dung quan tâm tối đa 100 ký tự.',
                'course_slug.*' => 'course_slug tối đa 100 ký tự.',
                'package_code.*' => 'package_code tối đa 50 ký tự.',
                'note.*' => 'Ghi chú tối đa 1000 ký tự.',
                'source.*' => 'source phải là contact, modal hoặc register.',
            ]);

            $key = $request->header('Idempotency-Key');

            if ($key !== null && ! Str::isUuid($key)) {
                throw new ApiException(422, 'validation_failed', 'Header Idempotency-Key phải là UUID.', ['Idempotency-Key' => ['Phải là UUID.']]);
            }

            $data = [
                'name' => $input['name'],
                'phone' => $input['phone'],
                'interest' => $input['interest'] ?? null,
                'course' => $input['course_slug'] ?? null,
                'package' => $input['package_code'] ?? null,
                'note' => $input['note'] ?? null,
                'source' => $input['source'],
            ];

            if ($key !== null && ($existing = Lead::where('idempotency_key', $key)->first())) {
                return $this->replay($existing, $data);
            }

            try {
                $lead = Lead::create($data + ['idempotency_key' => $key]);
            } catch (UniqueConstraintViolationException) {
                // Hai request cùng khóa đến một lúc.
                return $this->replay(Lead::where('idempotency_key', $key)->firstOrFail(), $data);
            }

            return response()->json(['data' => ['id' => $lead->id]], 201);
        });
    }

    private function replay(Lead $lead, array $data): JsonResponse
    {
        foreach ($data as $column => $value) {
            if ($lead->{$column} !== $value) {
                throw new ApiException(409, 'idempotency_conflict', 'Idempotency-Key này đã dùng cho một đăng ký có nội dung khác.');
            }
        }

        return response()->json(['data' => ['id' => $lead->id]]);
    }
}
