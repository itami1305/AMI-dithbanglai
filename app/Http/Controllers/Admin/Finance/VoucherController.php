<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\StudentCharge;
use App\Models\StudentInstallment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Phiếu thu / phiếu đề nghị thanh toán (khoản phải đóng và đợt đóng của học viên). */
class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải phiếu', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $type = $request->query('type', 'charges');

            if ($type === 'installments') {
                $rows = StudentInstallment::query()
                    ->with('student:id,name,phone')
                    ->when($term !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                    ->latest()
                    ->paginate(25)
                    ->withQueryString();
            } else {
                $rows = StudentCharge::query()
                    ->with('student:id,name,phone')
                    ->when($term !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                    ->latest()
                    ->paginate(25)
                    ->withQueryString();
                $type = 'charges';
            }

            return view('admin.finance.vouchers', compact('rows', 'term', 'type'));
        });
    }
}
