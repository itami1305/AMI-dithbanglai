<?php

namespace App\Http\Requests;

use App\Enums\SchoolType;
use App\Support\VietnamAddress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Public form a school fills in to become an AMI partner.
 */
class PartnerApplicationRequest extends FormRequest
{
    /** Errors go to their own bag so they do not show up in the learner forms on the same page. */
    protected $errorBag = 'partner';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $address = VietnamAddress::rules(required: true);
        $address['ward_id'][0] = 'required';

        return [
            'school_name' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(SchoolType::class)],
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 .\-]{7,16}[0-9]$/'],
            'email' => ['nullable', 'email', 'max:150'],
            ...$address,
            'training_license_no' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Số điện thoại chưa đúng định dạng.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'school_name' => 'tên trường/trung tâm',
            'type' => 'loại cơ sở',
            'contact_name' => 'người liên hệ',
            'contact_title' => 'chức vụ',
            'phone' => 'số điện thoại',
            'province_code' => 'tỉnh/thành',
            'ward_id' => 'xã/phường',
            'address_detail' => 'địa chỉ chi tiết',
            'training_license_no' => 'số giấy phép đào tạo',
            'note' => 'ghi chú',
        ];
    }
}
