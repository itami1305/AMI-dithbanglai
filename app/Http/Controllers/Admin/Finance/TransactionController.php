<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\StudentPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Danh sách giao dịch thanh toán học phí. */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải giao dịch', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $method = $request->query('method', '');

            $transactions = StudentPayment::query()
                ->with('student:id,name,phone')
                ->when($method !== '' && isset(StudentPayment::METHODS[$method]), fn ($q) => $q->where('method', $method))
                ->when($term !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                ->latest('paid_at')
                ->paginate(25)
                ->withQueryString();

            return view('admin.finance.transactions', compact('transactions', 'term', 'method'));
        });
    }
}
