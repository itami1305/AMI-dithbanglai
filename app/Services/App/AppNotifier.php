<?php

namespace App\Services\App;

use App\Models\AppAccount;
use App\Models\Student;
use App\Models\Teacher;

/** Tạo thông báo trong app. Hồ sơ chưa có tài khoản thì bỏ qua. */
class AppNotifier
{
    /**
     * @param  string|null  $link  màn cần mở khi bấm, ví dụ "bookings/12"
     */
    public function send(Student|Teacher|null $owner, string $title, string $body, ?string $link = null): void
    {
        /** @var AppAccount|null $account */
        $account = $owner?->account;
        $account?->notifications()->create(['title' => $title, 'body' => $body, 'link' => $link]);
    }
}
