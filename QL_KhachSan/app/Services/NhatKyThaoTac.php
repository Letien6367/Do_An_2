<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;

class NhatKyThaoTac
{
    public static function suKienQuanTrong(): Builder
    {
        return DB::table('nhat_ky_thao_tac as n')->whereIn('n.hanh_dong', [
            // Đơn đặt và việc sử dụng phòng.
            'tao_phieu_dat_phong', 'xac_nhan_don', 'tu_choi', 'rut_yeu_cau', 'het_han_giu_cho',
            'huy_tu_khach_san', 'huy_theo_khach', 'duyet_huy', 'tu_choi_huy', 'danh_dau_khong_den',
            'doi_ngay', 'duyet_doi_ngay', 'tu_choi_doi_ngay', 'xep_phong', 'nhan_phong', 'tra_phong',
            'chuyen_phong', 'gia_han_phong',
            // Số tiền phải trả, tiền đã thu và quyết định hoàn tiền.
            'them_dich_vu', 'xu_ly_dich_vu', 'thu_tien_tai_quay', 'xac_nhan_coc', 'ket_qua_coc_vnpay',
            'doi_soat_coc_muon', 'de_nghi_hoan_tien', 'duyet_hoan_tien', 'tu_choi_hoan_tien',
            'bo_sung_doi_soat_hoan', 'hoan_tien', 'lap_hoa_don', 'dieu_chinh_phi_khong_den',
            // Phòng có thể bán và chính sách kinh doanh.
            'tao_phong', 'cap_nhat_phong', 'xoa_phong', 'tao_loai_phong', 'cap_nhat_loai_phong',
            'xoa_loai_phong', 'bao_hong_phong', 'xu_ly_bao_hong', 'luu_bao_tri', 'sua_dich_vu',
            'ap_gia_theo_ngay', 'go_gia_rieng', 'tao_khuyen_mai', 'cap_nhat_khuyen_mai',
            'xoa_khuyen_mai', 'xuat_ban_chinh_sach', 'cap_nhat_hang_thanh_vien',
            // Quyền truy cập hệ thống.
            'tao_nhan_vien', 'cap_nhat_nhan_vien', 'doi_trang_thai_tai_khoan', 'dat_lai_mat_khau_nhan_vien',
            'doi_mat_khau_nhan_vien',
        ]);
    }

    public function ghi(
        string $hanhDong,
        string $loaiDoiTuong,
        int $doiTuongId,
        ?int $nguoiThucHienId,
        array $truoc,
        array $sau,
        ?int $phieuDatPhongId = null,
    ): int {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Ghi nhật ký trong cùng transaction với thay đổi nghiệp vụ.');
        }

        return DB::table('nhat_ky_thao_tac')->insertGetId([
            'hanh_dong' => $hanhDong,
            'loai_doi_tuong' => $loaiDoiTuong,
            'doi_tuong_id' => $doiTuongId,
            'nguoi_thuc_hien_id' => $nguoiThucHienId,
            'phieu_dat_phong_id' => $phieuDatPhongId,
            'noi_dung_thay_doi' => json_encode([
                'truoc' => $this->loaiBoBiMat($truoc),
                'sau' => $this->loaiBoBiMat($sau),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'thoi_diem_tao' => now(),
        ]);
    }

    public function loaiBoBiMat(array $data): array
    {
        $safe = [];
        foreach ($data as $key => $value) {
            $normalized = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $key));
            if (preg_match('/password|passwd|matkhau|token|secret|privatekey|apikey|accesskey|signingkey|signkey|khoacong|khoaky/', $normalized)) {
                continue;
            }
            $safe[$key] = is_array($value) ? $this->loaiBoBiMat($value) : $value;
        }

        return $safe;
    }
}
