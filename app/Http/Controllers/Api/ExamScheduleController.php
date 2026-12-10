<?php

namespace App\Http\Controllers\Api;

use App\Models\ExamSchedule;
use App\Support\VietnamAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamScheduleController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->attempt('tải lịch thi', function () use ($request) {
            $input = $request->validate([
                'license_class' => ['string', 'max:10'],
                'month' => ['date_format:Y-m'],
                'province' => ['string', 'max:100'],
            ], [
                'license_class.*' => 'Tham số license_class không hợp lệ.',
                'month.*' => 'Tham số month phải có dạng YYYY-MM.',
                'province.*' => 'Tham số province không hợp lệ.',
            ]);

            if (isset($input['province'])) {
                $input['province'] = VietnamAddress::provinceName(VietnamAddress::provinceCodeFromName($input['province'])) ?? $input['province'];
            }

            // Lịch thi ít bản ghi nên lọc trong bộ nhớ, đồng thời dựng danh sách bộ lọc.
            $all = ExamSchedule::query()->whereHas('school', fn ($query) => $query->active())->with('school')->orderBy('date')->get()->sortBy(fn (ExamSchedule $item) => [$item->date->format('Y-m-d'), $item->school->province])->values();

            $items = $all
                ->when(isset($input['license_class']), fn ($c) => $c->filter(fn ($i) => in_array($input['license_class'], $i->license_classes, true)))
                ->when(isset($input['month']), fn ($c) => $c->filter(fn ($i) => $i->date->format('Y-m') === $input['month']))
                ->when(isset($input['province']), fn ($c) => $c->filter(fn ($i) => $i->school->province === $input['province']))
                ->values();

            return response()->json([
                'data' => $items->map(fn (ExamSchedule $item) => [
                    'date' => $item->date->format('Y-m-d'),
                    'province' => $item->school->province,
                    'center' => $item->school->name,
                    'address' => $item->school->addressLine(),
                    'license_classes' => $item->license_classes,
                ]),
                'meta' => ['filters' => [
                    'license_classes' => $all->pluck('license_classes')->flatten()->unique()->sort(SORT_NATURAL)->values(),
                    'months' => $all->map(fn ($i) => $i->date->format('Y-m'))->unique()->sort()->values(),
                    'provinces' => $all->map(fn ($item) => $item->school->province)->unique()->sort()->values(),
                ]],
            ]);
        });
    }
}
