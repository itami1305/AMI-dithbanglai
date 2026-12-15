<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SettingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteSettingRequest;
use App\Models\SiteSetting;
use App\Support\FileUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * Website settings (/admin/content/site): each setting has a type that picks its form control (text, file, color...).
 */
class SiteSettingController extends Controller
{
    public function index(): View
    {
        return $this->tryAction('tải cấu hình website', function () {
            return view('admin.settings.index', [
                'settings' => SiteSetting::query()->orderBy('key')->paginate(25),
            ]);
        });
    }

    public function create(): View
    {
        return $this->tryAction('mở form thêm cấu hình', function () {
            return view('admin.settings.form', ['setting' => new SiteSetting, 'types' => SettingType::cases()]);
        });
    }

    public function store(SiteSettingRequest $request): RedirectResponse
    {
        return $this->tryAction('thêm cấu hình website', function () use ($request) {
            $setting = new SiteSetting(['key' => $request->validated('key'), 'type' => $request->settingType()]);
            $this->save($request, $setting);

            return $this->back($request, $setting, 'Đã thêm cấu hình.');
        });
    }

    public function edit(SiteSetting $setting): View
    {
        return $this->tryAction('mở cấu hình để sửa', function () use ($setting) {
            return view('admin.settings.form', ['setting' => $setting, 'types' => SettingType::cases()]);
        });
    }

    public function update(SiteSettingRequest $request, SiteSetting $setting): RedirectResponse
    {
        return $this->tryAction('lưu cấu hình website', function () use ($request, $setting) {
            $this->save($request, $setting);

            return $this->back($request, $setting, 'Đã lưu cấu hình.');
        });
    }

    /**
     * Store the new value; for an image, keep the current file when none is uploaded and remove the replaced upload.
     */
    private function save(SiteSettingRequest $request, SiteSetting $setting): void
    {
        $type = $setting->type;

        if ($type !== SettingType::File) {
            $setting->value = $type->cast($request->validated('value'));
            $setting->save();

            return;
        }

        $upload = $request->file('value');
        if ($upload === null) {
            $setting->save();

            return;
        }

        $old = $setting->uploadedPath();
        $path = FileUpload::store($upload, SiteSetting::UPLOAD_DIR, SiteSetting::UPLOAD_DISK);
        try {
            $setting->value = SiteSetting::UPLOAD_DISK.'/'.$path;
            $setting->save();
        } catch (Throwable $e) {
            Storage::disk(SiteSetting::UPLOAD_DISK)->delete($path);
            throw $e;
        }
        if ($old !== null) {
            Storage::disk(SiteSetting::UPLOAD_DISK)->delete($old);
        }
    }

    /**
     * Back to the form inside the iframe modal, or to the list when the form was opened directly.
     */
    private function back(Request $request, SiteSetting $setting, string $status): RedirectResponse
    {
        return $request->boolean('modal')
            ? redirect()->route('admin.settings.edit', ['setting' => $setting, 'modal' => 1, 'saved' => 1])->with('status', $status)
            : redirect()->route('admin.settings.index')->with('status', $status);
    }
}
