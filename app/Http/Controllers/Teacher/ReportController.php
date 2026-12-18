<?php

namespace App\Http\Controllers\Teacher;

use App\Services\App\SchoolReports;
use App\Support\SystemLog;
use App\Support\ValidationMessages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Báo cáo theo khoảng ngày, xuất Excel cùng số liệu đang xem. */
class ReportController extends TeacherWebController
{
    public function __construct(private SchoolReports $reports) {}

    public function index(Request $request): View
    {
        return $this->tryAction('tải báo cáo', function () use ($request) {
            [$tab, $from, $to] = $this->filters($request);
            $teacher = $this->teacher();

            return view('teacher.reports', ['tab' => $tab, 'from' => $from, 'to' => $to, 'tabs' => $this->reports->tabs($teacher), 'rows' => $this->reports->rows($teacher, $tab, $from, $to)]);
        });
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->tryAction('xuất báo cáo', function () use ($request) {
            [$tab, $from, $to] = $this->filters($request);
            $rows = $this->reports->rows($this->teacher(), $tab, $from, $to);
            $meta = SchoolReports::TABS[$tab];
            $book = new Spreadsheet;
            $sheet = $book->getActiveSheet()->setTitle($meta['label']);
            $sheet->setCellValue('A1', "{$meta['label']}, {$from->format('d/m/Y')} - {$to->format('d/m/Y')}");
            $sheet->fromArray($meta['columns'], null, 'A3');
            foreach ($rows as $index => $row) {
                foreach ($row as $column => $value) {
                    // Chữ luôn ghi dạng chuỗi để tên bắt đầu bằng "=" không thành công thức.
                    $sheet->setCellValueExplicit([$column + 1, $index + 4], $value, is_string($value) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
                }
            }
            $sheet->getStyle('A1:Z3')->getFont()->setBold(true);
            foreach (array_keys($meta['columns']) as $column) {
                $sheet->getColumnDimensionByColumn($column + 1)->setWidth($column === 0 ? 34 : 18);
            }
            SystemLog::audit('data.exported', ['model' => 'SchoolReport', 'tab' => $tab, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => $rows->count()]);

            return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), "bao-cao-{$tab}-{$from->format('Ymd')}-{$to->format('Ymd')}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        });
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon} mặc định từ đầu tháng đến hôm nay */
    private function filters(Request $request): array
    {
        $input = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'tab' => ['nullable', 'string']], ValidationMessages::ALL, ['from' => 'từ ngày', 'to' => 'đến ngày']);
        $from = Carbon::parse($input['from'] ?? today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($input['to'] ?? 'today')->endOfDay();
        if ($to->lessThan($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        $tabs = $this->reports->tabs($this->teacher());
        $tab = $input['tab'] ?? $tabs[0];
        abort_unless(in_array($tab, $tabs, true), array_key_exists($tab, SchoolReports::TABS) ? 403 : 404);

        return [$tab, $from, $to];
    }
}
