<?php

namespace Tests\Support;

use App\Models\LoaiPhong;
use Illuminate\Support\Facades\DB;

class PhieuDatFixture
{
    public static function tao(LoaiPhong $type): array
    {
        $customer = DB::table('khach_hang')->insertGetId([
            'ten' => 'Khách fixture', 'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
        ]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId([
            'ten' => 'Bản cũ fixture', 'dieu_khoan' => 'Điều khoản cũ',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50,
        ]);
        $booking = DB::table('phieu_dat_phong')->insertGetId([
            'ma' => 'FIX-'.bin2hex(random_bytes(8)), 'khach_hang_id' => $customer,
            'kenh_dat' => 'tai_quay', 'trang_thai' => 'da_xac_nhan', 'ten_lien_he' => 'Khách fixture',
            'so_dien_thoai_lien_he' => '0901234567', 'chinh_sach_id' => $policy,
            'ma_hang_khi_dat' => 'THUONG', 'phan_tram_giam_theo_hang_khi_dat' => 0,
        ]);
        $detail = DB::table('chi_tiet_dat_phong')->insertGetId([
            'phieu_dat_phong_id' => $booking, 'loai_phong_id' => $type->id,
            'ngay_nhan_phong' => '2026-12-10', 'ngay_tra_phong' => '2026-12-11', 'so_khach' => 1,
        ]);
        $night = DB::table('dem_luu_tru')->insertGetId([
            'chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $type->id,
            'ngay_luu_tru' => '2026-12-10', 'gia_goc' => $type->gia_co_ban,
        ]);

        return ['phieu' => $booking, 'dem' => $night, 'chinh_sach' => $policy];
    }
}
