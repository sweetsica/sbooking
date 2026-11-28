<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\KhachHang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 2026-11-28: dashboard /lich-hen?tab=approval phải tôn trọng ?ngay=YYYY-MM-DD.
 * Trước fix: tab approval bỏ qua ngay → user chọn 18/11 vẫn thấy mọi ngày.
 */
class DashboardApprovalNgayFilterTest extends TestCase
{
    use RefreshDatabase, BookingTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    protected function makePendingBooking(string $ngay): Booking
    {
        $kh = KhachHang::create([
            'co_so_id' => $this->coSo->id,
            'ho_ten' => 'KH ' . $ngay,
            'so_dien_thoai' => '0900' . substr(preg_replace('/\D/', '', $ngay), -6),
        ]);
        return Booking::create([
            'co_so_id'      => $this->coSo->id,
            'khach_hang_id' => $kh->id,
            'phong_id'      => $this->phongSlot2->id,
            'khung_gio_id'  => $this->khung9->id,
            'dich_vu_id'    => $this->dichVu->id,
            'sale_id'       => $this->sale->id,
            'nguoi_tao_id'  => $this->sale->id,
            'nguon'         => 'sa',
            'ngay_dat'      => $ngay,
            'gio_thuc_hien' => '09:00:00',
            'gio_ket_thuc'  => '10:00:00',
            'trang_thai'    => 'cho_duyet',
            'da_duyet'      => false,
        ]);
    }

    public function test_approval_tab_voi_ngay_filter_chi_hien_booking_ngay_do(): void
    {
        $bkMatch = $this->makePendingBooking('2026-11-18');
        $bkOther = $this->makePendingBooking('2026-11-20');

        $this->actingAs($this->admin)
            ->get("/{$this->coSo->slug}/lich-hen?tab=approval&ngay=2026-11-18")
            ->assertOk()
            ->assertSee('KH 2026-11-18')
            ->assertDontSee('KH 2026-11-20');
    }

    public function test_approval_tab_khong_co_ngay_filter_hien_tat_ca(): void
    {
        $bk1 = $this->makePendingBooking('2026-11-18');
        $bk2 = $this->makePendingBooking('2026-11-20');

        $this->actingAs($this->admin)
            ->get("/{$this->coSo->slug}/lich-hen?tab=approval")
            ->assertOk()
            ->assertSee('KH 2026-11-18')
            ->assertSee('KH 2026-11-20');
    }
}
