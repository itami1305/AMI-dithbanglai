<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách học viên', function () use ($request) {
            $term = trim((string) $request->query('q', ''));
            $students = Student::query()
                ->with(['creator:id,name', 'enrollment:id,student_id,status,session_quota'])
                ->withExists('charges')
                ->withSum('charges', 'amount')
                ->withSum('payments', 'amount')
                ->withCount(['bookings as completed_bookings_count' => fn (Builder $q) => $q->where('status', 'completed')])
                ->when($term !== '', function (Builder $query) use ($term): void {
                    $digits = Lead::normalizePhone($term);
                    $query->where(function (Builder $query) use ($term, $digits): void {
                        $query->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%');
                        if (strlen($digits) >= 3) {
                            $query->orWhere('phone_normalized', 'like', '%'.$digits.'%');
                        }
                    });
                })
                ->latest()->paginate(20)->withQueryString();

            return view('admin.students.index', compact('students', 'term'));
        });
    }
}
