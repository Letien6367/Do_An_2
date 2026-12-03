<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;

class NhatKyThaoTac
{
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
