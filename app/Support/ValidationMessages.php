<?php

namespace App\Support;

/** Thông báo kiểm tra dữ liệu tiếng Việt dùng chung cho API và trang quản trị của giáo viên; ":attribute" là tên hiển thị của trường. */
class ValidationMessages
{
    public const ALL = [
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
}
