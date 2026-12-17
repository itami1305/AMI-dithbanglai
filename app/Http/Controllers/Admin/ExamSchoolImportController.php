<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSchool;
use App\Services\App\SchoolManagerAccounts;
use App\Support\SystemLog;
use App\Support\VietnamAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;

class ExamSchoolImportController extends Controller
{
    public function __invoke(Request $request, SchoolManagerAccounts $managers): RedirectResponse
    {
        return $this->tryAction('nhập file trường thi', function () use ($request, $managers) {
            $file = $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120'])['file'];

            try {
                $reader = IOFactory::createReaderForFile($file->getRealPath());
                $reader->setReadDataOnly(true);
                $sheet = $reader->load($file->getRealPath())->getActiveSheet();
                if ($sheet->getHighestDataRow() > 5001) {
                    throw ValidationException::withMessages(['file' => 'File chỉ được chứa tối đa 5000 dòng dữ liệu.']);
                }
                $rows = $sheet->toArray('', true, true, false);
            } catch (ReaderException|Exception|\RuntimeException $exception) {
                SystemLog::exception($exception, 'đọc file Excel nhập trường thi', ['file' => $file->getClientOriginalName()]);
                throw ValidationException::withMessages(['file' => 'Không đọc được file Excel.']);
            }

            $headers = array_map(fn ($value) => trim((string) $value), $rows[0] ?? []);
            $withWard = ($headers[5] ?? '') === 'Xã/phường';
            if (count($rows) < 2 || array_slice($headers, 0, 5) !== ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại']) {
                throw ValidationException::withMessages(['file' => 'File cần có hàng tiêu đề: Mã trường, Tên trường, Tỉnh/thành, Địa chỉ, Số điện thoại (thêm cột Xã/phường nếu có); tối đa 5000 dòng.']);
            }

            $records = [];
            $errors = [];
            $seen = [];
            foreach (array_slice($rows, 1) as $offset => $row) {
                if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                $line = $offset + 2;
                $data = array_combine(['code', 'name', 'province', 'address', 'phone', 'ward'], array_map(fn ($value) => trim((string) $value), array_pad(array_slice($row, 0, 6), 6, '')));
                $validator = Validator::make($data, [
                    'code' => 'required|string|max:50',
                    'name' => 'required|string|max:200',
                    'province' => 'required|string|max:100',
                    'address' => 'required|string|max:255',
                    'phone' => 'nullable|string|max:30',
                ]);
                if ($validator->fails()) {
                    $errors[] = "dòng {$line}: thiếu hoặc sai dữ liệu";

                    continue;
                }
                if (isset($seen[$data['code']])) {
                    $errors[] = "dòng {$line}: mã trường {$data['code']} bị trùng";

                    continue;
                }
                $provinceCode = VietnamAddress::provinceCodeFromName($data['province']);
                if ($provinceCode === null) {
                    $errors[] = "dòng {$line}: không nhận ra tỉnh/thành \"{$data['province']}\"";

                    continue;
                }
                $wardId = $withWard && $data['ward'] !== '' ? VietnamAddress::wardIdFromName($data['ward'], $provinceCode) : null;
                if ($withWard && $data['ward'] !== '' && $wardId === null) {
                    $errors[] = "dòng {$line}: xã/phường \"{$data['ward']}\" không thuộc ".VietnamAddress::provinceName($provinceCode);

                    continue;
                }
                $seen[$data['code']] = true;
                $records[] = [
                    'code' => $data['code'],
                    'name' => $data['name'],
                    ...VietnamAddress::attributes(['province_code' => $provinceCode, 'ward_id' => $wardId, 'address_detail' => $data['address']]),
                    'phone' => $data['phone'] ?: null,
                ];
            }

            if ($errors || ! $records) {
                $more = count($errors) > 20 ? ' (và '.(count($errors) - 20).' lỗi khác)' : '';
                throw ValidationException::withMessages(['file' => $errors
                    ? 'Không nhập file vì có lỗi — '.implode('; ', array_slice($errors, 0, 20)).$more.'.'
                    : 'File không có dòng dữ liệu nào.']);
            }

            DB::transaction(fn () => ExamSchool::upsert($records, ['code'], ['name', 'province', 'province_code', 'ward_id', 'ward_name', 'address_detail', 'phone']));
            // upsert không phát sinh model event nên ghi audit riêng.
            SystemLog::audit('data.imported', [
                'model' => 'ExamSchool',
                'file' => $file->getClientOriginalName(),
                'rows' => count($records),
                'codes' => array_column($records, 'code'),
            ]);

            $missing = 0;
            ExamSchool::query()->active()->whereIn('code', array_column($records, 'code'))->whereDoesntHave('managers')->get()
                ->each(function (ExamSchool $school) use ($managers, &$missing): void {
                    $managers->ensure($school);
                    $missing += $managers->needsManager($school) ? 1 : 0;
                });
            $managers->flashCreated();

            return redirect()->route('admin.schools.index')->with('status', 'Đã nhập '.count($records).' trường thi.'
                .($missing > 0 ? " Có {$missing} trường chưa tạo được tài khoản vì thiếu số điện thoại hoặc số đã được dùng." : ''));
        });
    }
}
