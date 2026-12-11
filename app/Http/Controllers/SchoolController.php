<?php

namespace App\Http\Controllers;

use App\Models\ExamSchool;
use App\Support\VietnamAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Public list of partner schools: learners register to study at a school, schools apply to become partners.
 */
class SchoolController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách trường thi', function () use ($request) {
            $province = $request->query('tinh');
            $province = is_string($province) ? trim($province) : '';
            $provinceCode = VietnamAddress::provinceCodeFromName($province);
            $province = VietnamAddress::provinceName($provinceCode) ?? $province;

            $active = ExamSchool::query()->active();

            $schools = (clone $active)
                ->when($province !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('province', $province)
                    ->when($provinceCode, fn ($query) => $query->orWhere('province_code', $provinceCode))))
                ->with('licenseClasses:id,code')
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString();

            // School preset in the "study here" popup: from ?truong= (no-JS link) or from a failed submission.
            $picked = $request->old('source') === 'school' ? $request->old('exam_school_id') : $request->query('truong');

            return view('pages.schools', [
                'schools' => $schools,
                'province' => $province,
                'provinces' => (clone $active)->whereNotNull('province')->distinct()->pluck('province')
                    ->sortBy(fn (string $name): string => Str::lower(Str::ascii($name)))->values(),
                'addressProvinces' => VietnamAddress::provinces(),
                'pickedSchool' => is_string($picked) && ctype_digit($picked) ? (clone $active)->find((int) $picked, ['id', 'name']) : null,
            ]);
        });
    }
}
