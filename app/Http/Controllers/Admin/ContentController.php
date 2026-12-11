<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\ExamSchool;
use App\Models\LicenseClass;
use App\Support\VietnamAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContentController extends Controller
{
    /** Số nhóm quyền lợi tối đa của một gói học. */
    public const MAX_BENEFIT_GROUPS = 5;

    private function definition(string $section): array
    {
        abort_unless(array_key_exists($section, config('admin', [])), 404);

        return config("admin.{$section}");
    }

    public function index(string $section): View
    {
        return $this->tryAction('tải danh sách nội dung', function () use ($section) {
            $definition = $this->definition($section);
            $model = $definition['model'];

            return view('admin.content', [
                'section' => $section,
                'definition' => $definition,
                'records' => $model::query()->when($section === 'courses', fn ($query) => $query->with('packages'))->when($section === 'schedules', fn ($query) => $query->with('school'))->paginate(25),
                'schools' => $section === 'schedules' ? ExamSchool::orderBy('province')->orderBy('name')->get() : collect(),
                'record' => null,
            ]);
        });
    }

    public function edit(string $section, string $id): View
    {
        return $this->tryAction('mở nội dung để sửa', function () use ($section, $id) {
            $definition = $this->definition($section);
            $model = $definition['model'];

            return view('admin.content', [
                'section' => $section,
                'definition' => $definition,
                'records' => $model::query()->paginate(25),
                'schools' => $section === 'schedules' ? ExamSchool::orderBy('province')->orderBy('name')->get() : collect(),
                'record' => $model::findOrFail($id),
            ]);
        });
    }

    public function editCoursePackage(Course $course, CoursePackage $package): View
    {
        return $this->tryAction('mở gói học để sửa', function () use ($course, $package) {
            abort_unless($package->course_id === $course->id, 404);

            return view('admin.course-package-edit', compact('course', 'package'));
        });
    }

    public function updateCoursePackage(Request $request, Course $course, CoursePackage $package): RedirectResponse
    {
        return $this->tryAction('lưu gói học', function () use ($request, $course, $package) {
            abort_unless($package->course_id === $course->id, 404);

            $input = $request->only(['amount', 'description']);
            $input['benefit_groups'] = collect($request->input('benefit_groups', []))
                ->filter(fn ($group) => is_array($group))
                ->map(fn (array $group) => [
                    'label' => is_string($group['label'] ?? null) ? trim($group['label']) : $group['label'] ?? null,
                    'items' => is_string($group['items'] ?? null)
                        ? array_values(array_filter(array_map('trim', preg_split('/\R/u', $group['items'])), fn (string $line) => $line !== ''))
                        : $group['items'] ?? null,
                ])->values()->all();

            $data = Validator::make($input, [
                'amount' => 'required|integer|min:0|max:4294967295',
                'description' => 'required|string|max:500',
                'benefit_groups' => 'required|array|min:1|max:'.self::MAX_BENEFIT_GROUPS,
                'benefit_groups.*.label' => 'required|string|max:120',
                'benefit_groups.*.items' => 'required|array|min:1|max:30',
                'benefit_groups.*.items.*' => 'required|string|max:255',
            ], [], [
                'amount' => 'giá',
                'description' => 'mô tả',
                'benefit_groups' => 'nhóm quyền lợi',
                'benefit_groups.*.label' => 'tiêu đề nhóm quyền lợi',
                'benefit_groups.*.items' => 'danh sách quyền lợi',
                'benefit_groups.*.items.*' => 'quyền lợi',
            ])->validate();
            $package->update($data);

            return redirect()->route('admin.content.index', 'courses')->with('status', 'Đã lưu gói học.');
        });
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        return $this->tryAction('thêm dữ liệu', function () use ($request, $section) {
            $definition = $this->definition($section);
            $data = $this->validated($request, $definition);
            $model = $definition['model'];
            $model::create($data);

            return redirect()->route('admin.content.index', $section)->with('status', 'Đã thêm dữ liệu.');
        });
    }

    public function update(Request $request, string $section, string $id): RedirectResponse
    {
        return $this->tryAction('lưu dữ liệu', function () use ($request, $section, $id) {
            $definition = $this->definition($section);
            $model = $definition['model'];
            $record = $model::findOrFail($id);
            $data = $this->validated($request, $definition, $record);
            $record->update($data);

            return redirect()->route('admin.content.edit', [$section, $id])->with('status', 'Đã lưu dữ liệu.');
        });
    }

    public function destroy(string $section, string $id): RedirectResponse
    {
        return $this->tryAction('xóa dữ liệu', function () use ($section, $id) {
            abort_unless($section === 'schedules', 403, 'Chỉ lịch thi được xóa trực tiếp; hãy tắt các nội dung khác để tránh ảnh hưởng dữ liệu liên quan.');
            $definition = $this->definition($section);
            $model = $definition['model'];
            $model::findOrFail($id)->delete();

            return redirect()->route('admin.content.index', $section)->with('status', 'Đã xóa dữ liệu.');
        });
    }

    private function validated(Request $request, array $definition, ?object $record = null): array
    {
        $rules = [];
        foreach ($definition['fields'] as $field => $rule) {
            $rules[$field] = explode('|', $rule);
            if ($field === 'slug' || $field === 'code' || $field === 'key' || $field === 'number') {
                $model = new $definition['model'];
                $unique = Rule::unique($model->getTable(), $field);
                if ($record) {
                    $unique->ignore($record->getKey(), $record->getKeyName());
                }
                if ($model instanceof CoursePackage && $field === 'code') {
                    $unique->where('course_id', $request->input('course_id'));
                }
                $rules[$field][] = $unique;
            }
        }
        if ($record && isset($definition['key'])) {
            unset($rules[$definition['key']]);
        }
        if (isset($definition['address'])) {
            $rules += VietnamAddress::rules($definition['address']['required'] ?? false);
        }
        $data = Validator::make($request->all(), $rules)->validate();
        if (isset($definition['address'])) {
            $data = VietnamAddress::attributes($data) + $data;
        }
        foreach ($definition['json'] ?? [] as $field) {
            $data[$field] = json_decode($data[$field], true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($data[$field])) {
                throw ValidationException::withMessages([$field => 'Cần nhập mảng hoặc đối tượng JSON.']);
            }
        }
        if ($model = $definition['model']) {
            if ($model === LicenseClass::class) {
                $structure = $data['structure'];
                $valid = array_is_list($structure) && count($structure) > 0;
                $sum = 0;
                foreach ($structure as $group) {
                    $valid = $valid && is_array($group) && isset($group['chapters'], $group['count'])
                        && is_array($group['chapters']) && $group['chapters'] !== []
                        && array_is_list($group['chapters'])
                        && count($group['chapters']) === count(array_unique($group['chapters']))
                        && count(array_filter($group['chapters'], fn ($chapter) => is_int($chapter) && $chapter >= 1 && $chapter <= 6)) === count($group['chapters'])
                        && is_int($group['count']) && $group['count'] > 0;
                    $sum += is_array($group) && is_int($group['count'] ?? null) ? $group['count'] : 0;
                }
                if (! $valid || $sum + (int) $data['critical_count'] !== (int) $data['total'] || (int) $data['pass_score'] > (int) $data['total']) {
                    throw ValidationException::withMessages(['structure' => 'Cấu trúc đề phải hợp lệ; tổng số câu theo chương và câu điểm liệt phải bằng tổng câu, điểm đạt không vượt tổng câu.']);
                }
            }
            foreach (['features', 'benefit_groups', 'license_classes'] as $field) {
                if (isset($data[$field]) && ! array_is_list($data[$field])) {
                    throw ValidationException::withMessages([$field => 'Cần nhập danh sách JSON.']);
                }
            }
        }

        return $data;
    }
}
