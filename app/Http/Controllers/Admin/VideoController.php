<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VideoKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Videos of the homepage players. The route's "kind" default picks the list:
 * intro videos (/admin/content/videos) or exam-tip videos (/admin/content/tips/videos).
 */
class VideoController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tryAction('tải danh sách video', function () use ($request) {
            $kind = $this->kind($request);

            return view('admin.videos.index', ['kind' => $kind, 'videos' => Video::query()->ofKind($kind)->paginate(20)]);
        });
    }

    public function create(Request $request): View
    {
        return $this->tryAction('mở form thêm video', function () use ($request) {
            $kind = $this->kind($request);
            $next = (int) Video::query()->where('kind', $kind->value)->max('sort_order') + 10;

            return view('admin.videos.form', ['kind' => $kind, 'video' => new Video(['kind' => $kind, 'sort_order' => min($next, 65535), 'is_active' => true])]);
        });
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        return $this->tryAction('thêm video', function () use ($request) {
            $kind = $this->kind($request);
            $video = Video::create(['kind' => $kind] + $this->data($request));

            return $this->back($request, $kind, $video, 'Đã thêm video.');
        });
    }

    public function edit(Request $request, Video $video): View
    {
        return $this->tryAction('mở video để sửa', function () use ($request, $video) {
            $kind = $this->kind($request, $video);

            return view('admin.videos.form', ['kind' => $kind, 'video' => $video]);
        });
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        return $this->tryAction('lưu video', function () use ($request, $video) {
            $kind = $this->kind($request, $video);
            $video->update($this->data($request));

            return $this->back($request, $kind, $video, 'Đã lưu video.');
        });
    }

    public function destroy(Request $request, Video $video): RedirectResponse
    {
        return $this->tryAction('xóa video', function () use ($request, $video) {
            $kind = $this->kind($request, $video);
            $video->delete();

            return redirect()->to($kind->indexRoute())->with('status', "Đã xóa video {$video->title}.");
        });
    }

    /**
     * The list this route manages; a video from the other list is not found here.
     */
    private function kind(Request $request, ?Video $video = null): VideoKind
    {
        $kind = VideoKind::from((string) $request->route('kind'));
        abort_if($video !== null && $video->kind !== $kind, 404);

        return $kind;
    }

    /**
     * @return array{title: string, youtube_url: ?string, sort_order: int, is_active: bool}
     */
    private function data(VideoRequest $request): array
    {
        $url = trim((string) $request->validated('youtube_url'));

        return [
            'title' => trim($request->validated('title')),
            'youtube_url' => $url === '' ? null : $url,
            'sort_order' => (int) $request->validated('sort_order'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * Back to the form inside the iframe modal, or to the list when the form was opened directly.
     */
    private function back(Request $request, VideoKind $kind, Video $video, string $status): RedirectResponse
    {
        return $request->boolean('modal')
            ? redirect()->route($kind->routePrefix().'edit', ['video' => $video, 'modal' => 1, 'saved' => 1])->with('status', $status)
            : redirect()->to($kind->indexRoute())->with('status', $status);
    }
}
