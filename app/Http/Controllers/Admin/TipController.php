<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VideoKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TipRequest;
use App\Models\Tip;
use App\Models\Video;
use App\Support\SafeHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Exam tips (/admin/content/tips): the list of tip cards and, on the same page, the list of exam-tip videos.
 */
class TipController extends Controller
{
    public function index(): View
    {
        return $this->tryAction('tải danh sách mẹo thi', function () {
            return view('admin.tips.index', [
                'tips' => Tip::query()->ordered()->get(),
                'videos' => Video::query()->ofKind(VideoKind::Tip)->get(),
                'kind' => VideoKind::Tip,
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form thêm mẹo', function () {
            $next = (int) Tip::query()->max('sort_order') + 10;

            return view('admin.tips.form', ['tip' => new Tip(['sort_order' => min($next, 65535), 'is_active' => true])]);
        });
    }

    public function store(TipRequest $request): RedirectResponse
    {
        return $this->tryAction('thêm mẹo thi', function () use ($request) {
            $tip = Tip::create($this->data($request));

            return $this->back($request, $tip, 'Đã thêm mẹo.');
        });
    }

    public function edit(Tip $tip): View
    {
        return $this->tryAction('mở mẹo để sửa', function () use ($tip) {
            return view('admin.tips.form', ['tip' => $tip]);
        });
    }

    public function update(TipRequest $request, Tip $tip): RedirectResponse
    {
        return $this->tryAction('lưu mẹo thi', function () use ($request, $tip) {
            $tip->update($this->data($request));

            return $this->back($request, $tip, 'Đã lưu mẹo.');
        });
    }

    public function destroy(Tip $tip): RedirectResponse
    {
        return $this->tryAction('xóa mẹo thi', function () use ($tip) {
            $tip->delete();

            return redirect()->route('admin.tips.index')->with('status', "Đã xóa mẹo {$tip->title}.");
        });
    }

    /**
     * @return array{title: string, content: string, sort_order: int, is_active: bool}
     */
    private function data(TipRequest $request): array
    {
        return [
            'title' => trim($request->validated('title')),
            'content' => SafeHtml::clean($request->validated('content')),
            'sort_order' => (int) $request->validated('sort_order'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * Back to the form inside the iframe modal, or to the list when the form was opened directly.
     */
    private function back(Request $request, Tip $tip, string $status): RedirectResponse
    {
        return $request->boolean('modal')
            ? redirect()->route('admin.tips.edit', ['tip' => $tip, 'modal' => 1, 'saved' => 1])->with('status', $status)
            : redirect()->route('admin.tips.index')->with('status', $status);
    }
}
