<?php

namespace App\Http\Controllers;

use App\Enums\SchoolStatus;
use App\Http\Requests\PartnerApplicationRequest;
use App\Models\ExamSchool;
use App\Support\VietnamAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Partner school registration from the public "Trường thi" page.
 */
class PartnerApplicationController extends Controller
{
    /**
     * Save the school as "Chờ duyệt"; it stays off the public list until an admin activates it.
     */
    public function store(PartnerApplicationRequest $request): RedirectResponse
    {
        return $this->tryAction('gửi đăng ký trường đối tác', function () use ($request) {
            // Ô bẫy bot: người thật không nhìn thấy nên luôn để trống.
            if ($request->filled('website')) {
                return back();
            }

            $data = $request->validated();
            $contact = $data['contact_name'].(filled($data['contact_title'] ?? null) ? " ({$data['contact_title']})" : '');

            ExamSchool::create(VietnamAddress::attributes($data) + [
                'name' => $data['school_name'],
                'type' => $data['type'],
                'status' => SchoolStatus::Pending,
                'representative' => $data['contact_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'training_license_no' => $data['training_license_no'] ?? null,
                'notes' => implode("\n", array_filter([
                    'Đăng ký đối tác qua website ngày '.now()->format('d/m/Y H:i').'.',
                    "Người liên hệ: {$contact}.",
                    filled($data['note'] ?? null) ? 'Lời nhắn: '.$data['note'] : null,
                ])),
            ]);

            return back()->with('partner_sent', true);
        }, 'partner');
    }

    /**
     * Wards of a province for the public province → ward cascade.
     */
    public function wards(Request $request): JsonResponse
    {
        return $this->tryAction('tải danh sách xã/phường', function () use ($request) {
            $wards = VietnamAddress::wards((string) $request->query('province'));

            return response()->json(array_map(fn (string $code, string $name): array => [$code, $name], array_keys($wards), $wards));
        });
    }
}
