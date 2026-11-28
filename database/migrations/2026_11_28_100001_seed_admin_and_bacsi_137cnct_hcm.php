<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * 2026-11-28 — Seed 1 admin vận hành + 8 bác sĩ chuyên khoa cho cơ sở
 * 137C NCT (slug 137cnct-hcm).
 *
 * Password pattern thống nhất: 137c@nct
 * Email domain: @longevity.com.vn
 * Idempotent: upsert theo username.
 */
return new class extends Migration {
    public function up(): void
    {
        $csId = DB::table('co_so')->where('slug', '137cnct-hcm')->value('id');
        if (!$csId) {
            // Cơ sở chưa tồn tại (migration trước chưa chạy) → bỏ qua, chạy lại sau.
            return;
        }

        $vrAdminCoSoId = DB::table('vai_tro')->where('ma', 'admin_co_so')->value('id');
        $vrBacSiId     = DB::table('vai_tro')->where('ma', 'bac_si')->value('id');
        if (!$vrAdminCoSoId || !$vrBacSiId) {
            return;
        }

        $pw = Hash::make('137c@nct');
        $now = now();

        // 1 Admin cơ sở.
        $this->upsertUser([
            'username'     => 'admin.137cnct',
            'name'         => 'Admin 137C NCT',
            'email'        => 'admin.137cnct@longevity.com.vn',
            'password'     => $pw,
            'co_so_id'     => $csId,
            'phong_ban_id' => null,
            'vai_tro_id'   => $vrAdminCoSoId,
            'is_admin'     => 0,
            'chuc_danh'    => null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        // 8 bác sĩ chuyên khoa.
        $bacSis = [
            ['username' => 'bs.noikhoa.137cnct',   'name' => 'BS Nội khoa 137C NCT'],
            ['username' => 'bs.hscc.137cnct',      'name' => 'BS Hồi sức cấp cứu 137C NCT'],
            ['username' => 'bs.dalieu.137cnct',    'name' => 'BS Da liễu 137C NCT'],
            ['username' => 'bs.yhct.137cnct',      'name' => 'BS YHCT 137C NCT'],
            ['username' => 'bs.phusan.137cnct',    'name' => 'BS Phụ sản 137C NCT'],
            ['username' => 'bs.xquang.137cnct',    'name' => 'BS XQuang 137C NCT'],
            ['username' => 'bs.sieuam.137cnct',    'name' => 'BS Siêu âm 137C NCT'],
            ['username' => 'bs.xetnghiem.137cnct', 'name' => 'BS Xét nghiệm 137C NCT'],
        ];

        foreach ($bacSis as $bs) {
            $this->upsertUser([
                'username'     => $bs['username'],
                'name'         => $bs['name'],
                'email'        => $bs['username'] . '@longevity.com.vn',
                'password'     => $pw,
                'co_so_id'     => $csId,
                'phong_ban_id' => null,
                'vai_tro_id'   => $vrBacSiId,
                'is_admin'     => 0,
                'chuc_danh'    => 'BS.',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
    }

    public function down(): void
    {
        $usernames = [
            'admin.137cnct',
            'bs.noikhoa.137cnct',
            'bs.hscc.137cnct',
            'bs.dalieu.137cnct',
            'bs.yhct.137cnct',
            'bs.phusan.137cnct',
            'bs.xquang.137cnct',
            'bs.sieuam.137cnct',
            'bs.xetnghiem.137cnct',
        ];
        DB::table('users')->whereIn('username', $usernames)->delete();
    }

    /**
     * Upsert user theo username. Chỉ set password lần đầu để không ghi đè nếu
     * user đã đổi mật khẩu qua UI sau khi seed.
     */
    private function upsertUser(array $data): void
    {
        $username = $data['username'];
        $existing = DB::table('users')->where('username', $username)->first();

        if ($existing) {
            // Không ghi đè password + email_verified_at.
            unset($data['password'], $data['created_at']);
            DB::table('users')->where('id', $existing->id)->update($data);
            return;
        }

        DB::table('users')->insert($data);
    }
};
