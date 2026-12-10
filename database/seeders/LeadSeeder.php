<?php

namespace Database\Seeders;

use App\Enums\LeadStatus;
use App\Models\AdminUser;
use App\Models\Lead;
use App\Support\VietnamAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One fictitious web lead for trying the lead pipeline by hand (assign, note, appointment, convert).
 * The phone and email are placeholders, not a real person. Skipped when a lead with that phone exists.
 * Not part of DatabaseSeeder: run it explicitly with `php artisan db:seed --class=LeadSeeder`.
 */
class LeadSeeder extends Seeder
{
    public const PHONE = '0900000001';

    public function run(): void
    {
        if (Lead::query()->where('phone_normalized', Lead::normalizePhone(self::PHONE))->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $lead = Lead::create([
                'name' => 'Nguyễn Văn Thử',
                'phone' => self::PHONE,
                'email' => 'lead.thu@example.com',
                'province_code' => '11',
                'province' => VietnamAddress::provinceName('11'),
                'ward_id' => '267',
                'ward_name' => VietnamAddress::wardName('267'),
                'address_detail' => 'Thôn 2',
                'interest' => 'Hạng B - Ô tô số tự động (B1 cũ)',
                'course' => 'hang-b',
                'package' => 'dong-hanh',
                'note' => 'Muốn học cuối tuần, hỏi lịch thi tháng sau. (Lead mẫu để test)',
                'source' => 'register',
                'status' => LeadStatus::New,
            ]);

            $admin = AdminUser::query()->orderBy('id')->first();
            if ($admin !== null) {
                $lead->update(['assigned_admin_id' => $admin->id]);
                $lead->log('assignment', 'Phân công cho '.$admin->name, null);
            }
        });
    }
}
