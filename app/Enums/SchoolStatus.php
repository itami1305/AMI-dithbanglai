<?php

namespace App\Enums;

/**
 * Status of a school: waiting for AMI approval, or its operating status as recorded by the licensing authority.
 */
enum SchoolStatus: string
{
    /** Registered as a partner from the website; not shown publicly until an admin approves it. */
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Revoked = 'revoked';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ duyệt',
            self::Active => 'Đang hoạt động',
            self::Suspended => 'Tạm đình chỉ',
            self::Revoked => 'Bị thu hồi giấy phép',
            self::Closed => 'Ngừng hoạt động',
        };
    }

    /**
     * CSS class of the admin status tag.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 't-ok',
            self::Pending => 't-w',
            default => 't-r',
        };
    }
}
