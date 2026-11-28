<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2026-11-28 — Chuẩn hoá slug 4 cơ sở sang pattern <slug>-<region> + setup đầy đủ
 * cơ sở 137C NCT (HCM):
 *   59ntn      → 59ntn-hn
 *   207nvt     → 207nvt-hcm
 *   11-15tdn   → 1115tdn-dn
 *   137nct     → 137cnct-hcm  (kèm update tên/địa chỉ/giờ mở cửa đầy đủ)
 *
 * SCRM phía lara-scrm cần migration đồng bộ riêng để update
 * co_so.booking_co_so_slug + dropdown trong simple-booking.blade.php.
 * Idempotent.
 */
return new class extends Migration {
    public function up(): void
    {
        $renames = [
            '59ntn'    => '59ntn-hn',
            '207nvt'   => '207nvt-hcm',
            '11-15tdn' => '1115tdn-dn',
            '137nct'   => '137cnct-hcm',
        ];

        foreach ($renames as $old => $new) {
            // Nếu đã rename rồi (slug mới tồn tại) hoặc slug cũ không có → bỏ qua.
            $existsNew = DB::table('co_so')->where('slug', $new)->exists();
            $existsOld = DB::table('co_so')->where('slug', $old)->exists();
            if ($existsNew || !$existsOld) {
                continue;
            }
            DB::table('co_so')
                ->where('slug', $old)
                ->update(['slug' => $new, 'updated_at' => now()]);
        }

        // Update đầy đủ thông tin cho 137C NCT (chi nhánh truyền thống).
        DB::table('co_so')
            ->where('slug', '137cnct-hcm')
            ->update([
                'ten'          => 'Chi nhánh 137C NCT',
                'dia_chi'      => '137C Nguyễn Chí Thanh, phường An Đông, TP. Hồ Chí Minh',
                'active'       => 1,
                'is_aggregate' => 0,
                'gio_mo_cua'   => '08:00:00',
                'gio_dong_cua' => '20:00:00',
                // thoi_gian_ca_phut copy từ 207nvt-hcm (có thể NULL — cấu hình sau qua UI).
                'thoi_gian_ca_phut' => DB::table('co_so')
                    ->where('slug', '207nvt-hcm')
                    ->value('thoi_gian_ca_phut'),
                'updated_at'   => now(),
            ]);
    }

    public function down(): void
    {
        $renames = [
            '59ntn-hn'     => '59ntn',
            '207nvt-hcm'   => '207nvt',
            '1115tdn-dn'   => '11-15tdn',
            '137cnct-hcm'  => '137nct',
        ];

        foreach ($renames as $new => $old) {
            $existsOld = DB::table('co_so')->where('slug', $old)->exists();
            $existsNew = DB::table('co_so')->where('slug', $new)->exists();
            if ($existsOld || !$existsNew) {
                continue;
            }
            DB::table('co_so')
                ->where('slug', $new)
                ->update(['slug' => $old, 'updated_at' => now()]);
        }
    }
};
