<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSchool;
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
    public function __invoke(Request $request): RedirectResponse
    {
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
            throw ValidationException::withMessages(['file' => 'Không đọc được file Excel.']);
        }

        if (count($rows) < 2 || array_map('trim', array_map('strval', array_slice($rows[0], 0, 5))) !== ['Mã trường', 'Tên trường', 'Tỉnh/thành', 'Địa chỉ', 'Số điện thoại']) {
            throw ValidationException::withMessages(['file' => 'File cần có hàng tiêu đề: Mã trường, Tên trường, Tỉnh/thành, Địa chỉ, Số điện thoại; tối đa 5000 dòng.']);
        }

        $records = [];
        $errors = [];
        $seen = [];
        foreach (array_slice($rows, 1) as $offset => $row) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }
            $data = array_combine(['code', 'name', 'province', 'address', 'phone'], array_map(fn ($value) => trim((string) $value), array_pad(array_slice($row, 0, 5), 5, '')));
            $validator = Validator::make($data, [
                'code' => 'required|string|max:50',
                'name' => 'required|string|max:200',
                'province' => 'required|string|max:100',
                'address' => 'required|string|max:300',
                'phone' => 'nullable|string|max:30',
            ]);
            $line = $offset + 2;
            if ($validator->fails() || isset($seen[$data['code']])) {
                $errors[] = $line;

                continue;
            }
            $seen[$data['code']] = true;
            $data['phone'] = $data['phone'] ?: null;
            $records[] = $data;
        }

        if ($errors || ! $records) {
            throw ValidationException::withMessages(['file' => 'Dữ liệu không hợp lệ hoặc mã trùng trong file tại dòng: '.implode(', ', array_slice($errors, 0, 20)).'.']);
        }

        DB::transaction(fn () => ExamSchool::upsert($records, ['code'], ['name', 'province', 'address', 'phone']));

        return redirect()->route('admin.content.index', 'schools')->with('status', 'Đã nhập '.count($records).' trường thi.');
    }
}
