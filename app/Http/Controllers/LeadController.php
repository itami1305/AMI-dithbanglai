<?php

namespace App\Http\Controllers;

use App\Enums\SchoolStatus;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        return $this->tryAction('gửi đăng ký tư vấn', function () use ($request) {
            // Ô bẫy bot: người thật không nhìn thấy nên luôn để trống.
            if ($request->filled('website')) {
                return back();
            }

            $data = $request->validateWithBag('lead', [
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 .\-]{7,16}[0-9]$/'],
                'interest' => ['nullable', 'string', 'max:100'],
                'course' => ['nullable', 'string', 'max:100'],
                'package' => ['nullable', 'string', 'max:50'],
                'note' => ['nullable', 'string', 'max:1000'],
                'source' => ['required', 'in:contact,modal,register,school'],
                'exam_school_id' => ['exclude_unless:source,school', 'required', 'integer',
                    Rule::exists('exam_schools', 'id')->where('status', SchoolStatus::Active->value)],
            ], [
                'name.required' => 'Vui lòng nhập họ tên.',
                'phone.required' => 'Vui lòng nhập số điện thoại.',
                'phone.regex' => 'Số điện thoại chưa đúng định dạng.',
                'exam_school_id.required' => 'Vui lòng chọn trường muốn đăng ký.',
                'exam_school_id.integer' => 'Trường đã chọn không còn nhận đăng ký.',
                'exam_school_id.exists' => 'Trường đã chọn không còn nhận đăng ký.',
            ]);

            Lead::create($data);

            // Chỗ nối thêm Google Sheet / email / CRM khi chốt kênh nhận.

            return back()->with('lead_sent', $data['source']);
        }, 'lead');
    }
}
