<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Công nợ học phí: còn nợ, tất cả có phí, hoặc chưa lập học phí. */
class DebtController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải công nợ', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $filter = $request->query('filter', 'debt');

            $students = Student::query()
                ->with('enrollment.school:id,name')
                ->withSum('charges as total_charges', 'amount')
                ->withSum('payments as total_payments', 'amount')
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
                ->when($filter === 'unset', fn ($q) => $q->doesntHave('charges')->latest(), fn ($q) => $q->has('charges'))
                ->when($filter === 'debt', fn ($q) => $q->whereRaw('(SELECT SUM(amount) FROM student_charges WHERE student_id = students.id) > (SELECT COALESCE(SUM(amount), 0) FROM student_payments WHERE student_id = students.id)'))
                ->orderByRaw('(COALESCE(total_charges, 0) - COALESCE(total_payments, 0)) DESC')
                ->paginate(25)
                ->withQueryString();

            return view('admin.finance.debts', compact('students', 'term', 'filter'));
        });
    }
}
