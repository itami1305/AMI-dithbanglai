<?php

namespace App\Http\Requests\Admin;

use App\Enums\SchoolStatus;
use App\Enums\SchoolType;
use App\Support\VietnamAddress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamSchoolRequest extends FormRequest
{
    /** Uploaded licence scans, keyed by the column that stores their path. */
    public const FILES = ['training_license_file', 'exam_center_cert_file'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $count = ['nullable', 'integer', 'min:0', 'max:65535'];
        $scan = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'];

        return [
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(SchoolType::class)],
            'status' => ['required', Rule::enum(SchoolStatus::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'tax_code' => ['nullable', 'regex:/^\d{10}(-\d{3})?$/'],
            'representative' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'url', 'max:200'],
            'registry_code' => ['nullable', 'string', 'max:50'],

            'license_classes' => ['nullable', 'array'],
            'license_classes.*' => ['integer', 'distinct', 'exists:license_classes,id'],
            'training_license_no' => ['nullable', 'string', 'max:100'],
            'training_license_issuer' => ['nullable', 'string', 'max:150'],
            'training_license_issued_at' => ['nullable', 'date', 'before_or_equal:today'],
            'training_license_expires_at' => ['nullable', 'date', 'after_or_equal:training_license_issued_at'],
            'training_license_file' => $scan,
            'remove_training_license_file' => ['nullable', 'boolean'],
            'training_capacity' => ['nullable', 'integer', 'min:0', 'max:100000'],

            'exam_center_cert_no' => ['nullable', 'string', 'max:100'],
            'exam_center_grade' => ['nullable', 'integer', Rule::in([1, 2, 3])],
            'exam_center_cert_issued_at' => ['nullable', 'date', 'before_or_equal:today'],
            'exam_center_cert_expires_at' => ['nullable', 'date', 'after_or_equal:exam_center_cert_issued_at'],
            'exam_center_cert_file' => $scan,
            'remove_exam_center_cert_file' => ['nullable', 'boolean'],

            'yard_area' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'yard_ownership' => ['nullable', Rule::in(['owned', 'leased'])],
            'practice_vehicle_count' => $count,
            'theory_teacher_count' => $count,
            'practice_teacher_count' => $count,
            'simulator_count' => $count,
            'has_dat' => ['nullable', 'boolean'],

            'verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + VietnamAddress::rules(true);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'tên trường', 'type' => 'loại cơ sở', 'status' => 'trạng thái',
            'tax_code' => 'mã số thuế', 'email' => 'email', 'website' => 'website',
            'license_classes' => 'hạng được đào tạo', 'license_classes.*' => 'hạng được đào tạo',
            'training_license_issued_at' => 'ngày cấp giấy phép đào tạo', 'training_license_expires_at' => 'ngày hết hạn giấy phép đào tạo',
            'training_license_file' => 'bản scan giấy phép đào tạo', 'training_capacity' => 'lưu lượng đào tạo',
            'exam_center_grade' => 'loại trung tâm sát hạch',
            'exam_center_cert_issued_at' => 'ngày cấp giấy chứng nhận sát hạch', 'exam_center_cert_expires_at' => 'ngày hết hạn giấy chứng nhận sát hạch',
            'exam_center_cert_file' => 'bản scan giấy chứng nhận sát hạch',
            'yard_area' => 'diện tích sân tập', 'yard_ownership' => 'hình thức sử dụng sân tập',
            'practice_vehicle_count' => 'số xe tập lái', 'theory_teacher_count' => 'số giáo viên lý thuyết',
            'practice_teacher_count' => 'số giáo viên thực hành', 'simulator_count' => 'số cabin học lái',
            'notes' => 'ghi chú', 'province_code' => 'tỉnh/thành', 'ward_id' => 'xã/phường', 'address_detail' => 'địa chỉ chi tiết',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = ['tax_code.regex' => 'Mã số thuế gồm 10 chữ số, chi nhánh thêm "-" và 3 chữ số.'];
        foreach (self::FILES as $file) {
            $messages["{$file}.uploaded"] = 'Không tải được :attribute lên máy chủ. File có thể vượt giới hạn dung lượng của máy chủ, vui lòng chọn file nhỏ hơn rồi thử lại.';
            $messages["{$file}.mimes"] = 'File :attribute phải là PDF, JPG hoặc PNG.';
            $messages["{$file}.max"] = 'File :attribute không được vượt quá 10 MB.';
        }

        return $messages;
    }
}
