<?php

namespace App\Services;

use App\Models\Phong;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuanLyPhong
{
    public function __construct(private GiaoDichTonPhong $transaction, private TonPhong $inventory) {}

    private function kiemTra(int $typeId): void
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        $dates = $this->inventory->demHieuLuc($typeId)->where('n.ngay_luu_tru', '>=', $today)->distinct()->pluck('n.ngay_luu_tru');
        foreach ($dates as $date) {
            $result = $this->inventory->doc($typeId, $date, CarbonImmutable::parse($date)->addDay()->toDateString());
            if ($result['dem'][0]['so_du'] < 0) {
                throw ValidationException::withMessages(['cong_suat' => "Thay đổi làm thiếu phòng cho đơn đang có hiệu lực vào ngày $date."]);
            }
        }
        $assigned = $this->inventory->demHieuLuc($typeId)->join('phong as r', 'r.id', '=', 'n.phong_duoc_xep_id')
            ->where(function ($q) use ($today) {
                $q->where('n.ngay_luu_tru', '>=', $today)->orWhere(function ($q) {
                    $q->where('p.trang_thai', 'dang_luu_tru')->whereNull('d.thoi_diem_tra_phong');
                });
            })->get(['r.id', 'r.dang_hoat_dong', 'n.ngay_luu_tru']);
        foreach ($assigned as $night) {
            $blocked = LichBaoTri::trongKhoang($night->ngay_luu_tru, CarbonImmutable::parse($night->ngay_luu_tru)->addDay()->toDateString())->where('phong_id', $night->id)->exists();
            if (! $night->dang_hoat_dong || $blocked) {
                throw ValidationException::withMessages(['cong_suat' => 'Phòng đã được xếp cho đơn còn hiệu lực hoặc có khách đang lưu trú.']);
            }
        }
    }

    public function luu(?int $id, array $data, int $actor): void
    {
        $old = $id ? Phong::findOrFail($id) : null;
        $types = [$data['loai_phong_id'], ...($old ? [$old->loai_phong_id] : [])];
        try {
            $this->transaction->chay($types, function () use ($id, $old, $types, $data, $actor) {
                $room = $id ? Phong::lockForUpdate()->findOrFail($id) : new Phong;
                if ($old && $old->loai_phong_id !== $room->loai_phong_id) {
                    throw ValidationException::withMessages(['loai_phong_id' => 'Phòng vừa thay đổi loại, hãy tải lại rồi lưu.']);
                }
                if ($room->exists && $room->loai_phong_id != $data['loai_phong_id']
                    && DB::table('dem_luu_tru')->where('phong_duoc_xep_id', $room->id)->exists()) {
                    throw ValidationException::withMessages(['loai_phong_id' => 'Phòng đã có lịch sử xếp phòng, hãy giữ loại phòng hiện tại.']);
                }
                $before = $room->getAttributes();
                $room->fill($data)->save();
                foreach (array_unique($types) as $type) {
                    $this->kiemTra((int) $type);
                }
                app(NhatKyThaoTac::class)->ghi($id ? 'cap_nhat_phong' : 'tao_phong', 'phong', $room->id, $actor, $before, $room->getAttributes());
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['so_phong' => 'Số phòng đã được sử dụng.']);
        }
    }

    public function xoa(int $id, int $actor): void
    {
        $old = Phong::find($id);
        if (! $old) {
            return;
        }
        $this->transaction->chay([$old->loai_phong_id], function () use ($id, $actor, $old) {
            $room = Phong::lockForUpdate()->find($id);
            if (! $room) {
                return;
            }
            if ($room->loai_phong_id !== $old->loai_phong_id) {
                throw ValidationException::withMessages(['xoa' => 'Phòng vừa đổi loại. Hãy tải lại trang.']);
            }
            if ($reason = app(XoaDanhMuc::class)->lyDo('phong', $room)) {
                throw ValidationException::withMessages(['xoa' => $reason]);
            }
            $before = $room->getAttributes();
            $room->delete();
            $this->kiemTra($old->loai_phong_id);
            app(NhatKyThaoTac::class)->ghi('xoa_phong', 'phong', $id, $actor, $before, []);
        });
    }

    public function baoTri(int $roomId, array $data, int $actor, ?int $jobId = null, bool $transition = false): void
    {
        $typeId = Phong::findOrFail($roomId)->loai_phong_id;
        $this->transaction->chay([$typeId], function () use ($roomId, $typeId, $data, $actor, $jobId, $transition) {
            $room = Phong::lockForUpdate()->findOrFail($roomId);
            if ($room->loai_phong_id != $typeId) {
                throw ValidationException::withMessages(['cong_suat' => 'Loại phòng vừa thay đổi, hãy tải lại trang.']);
            }
            $incidentId = $data['bao_hong_id'] ?? null;
            unset($data['bao_hong_id']);
            if ($incidentId) {
                DB::table('nhat_ky_thao_tac')->where('id', $incidentId)->where('doi_tuong_id', $roomId)
                    ->where('hanh_dong', 'bao_hong_phong')->lockForUpdate()->firstOrFail();
                if (DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'xu_ly_bao_hong')->where('loai_doi_tuong', 'bao_hong')->where('doi_tuong_id', $incidentId)->exists()) {
                    throw ValidationException::withMessages(['bao_hong_id' => 'Sự cố đã được xử lý.']);
                }
                if ($jobId || DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'bao_hong')
                    ->where('doi_tuong_id', $incidentId)->where('hanh_dong', 'len_lich_bao_hong')->exists()) {
                    throw ValidationException::withMessages(['bao_hong_id' => 'Sự cố đã có lịch bảo trì. Vui lòng xem lại danh sách báo hỏng.']);
                }
            }
            $before = $jobId ? (array) DB::table('cong_viec_phong')->where('id', $jobId)->where('phong_id', $roomId)->where('loai', 'bao_tri')->lockForUpdate()->first() : [];
            abort_if($jobId && ! $before, 404);
            $status = $data['trang_thai'] ?? 'cho_thuc_hien';
            $oldStatus = $before['trang_thai'] ?? 'cho_thuc_hien';
            if ($before && in_array($oldStatus, ['da_hoan_tat', 'da_huy'], true)) {
                throw ValidationException::withMessages(['viec' => 'Lịch đã đóng. Vui lòng tạo lịch mới cho sự cố mới.']);
            }
            $allowed = ['cho_thuc_hien' => ['dang_thuc_hien', 'da_huy'], 'dang_thuc_hien' => ['da_hoan_tat']];
            if (($status !== $oldStatus && (! $transition || ! in_array($status, $allowed[$oldStatus] ?? [], true)))
                || (! $jobId && $status !== 'cho_thuc_hien')) {
                throw ValidationException::withMessages(['viec' => 'Hãy dùng nút bắt đầu, hủy lịch hoặc xác nhận hoàn tất.']);
            }
            $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
            if ($status === 'dang_thuc_hien' && $data['ngay_bat_dau'] > $today) {
                throw ValidationException::withMessages(['viec' => 'Chưa đến ngày bắt đầu bảo trì.']);
            }
            if (in_array($status, ['cho_thuc_hien', 'dang_thuc_hien'], true)
                && $data['ngay_bat_dau'] <= $today && app(NhanPhongTaiQuay::class)->coKhachDangO($roomId, 0)) {
                throw ValidationException::withMessages(['cong_suat' => 'Phòng còn khách. Vui lòng chuyển hoặc trả phòng trước khi bảo trì.']);
            }
            $data['nguoi_duoc_giao_id'] = null;
            $values = [...$data, 'phong_id' => $roomId, 'loai' => 'bao_tri',
                'thoi_diem_huy' => ($data['trang_thai'] ?? '') === 'da_huy' ? now('UTC') : null];
            if ($jobId) {
                DB::table('cong_viec_phong')->where('id', $jobId)->update($values);
            } else {
                $jobId = DB::table('cong_viec_phong')->insertGetId($values);
            }
            if ($status === 'da_hoan_tat') {
                DB::table('cong_viec_phong')->where('id', $jobId)->update(['thoi_diem_hoan_tat' => now('UTC')]);
                DB::table('phong')->where('id', $roomId)->update(['trang_thai_ve_sinh' => 'can_don']);
                if (! DB::table('cong_viec_phong')->where('phong_id', $roomId)->where('loai', 'don_phong')
                    ->whereIn('trang_thai', ['cho_thuc_hien', 'dang_thuc_hien'])->exists()) {
                    DB::table('cong_viec_phong')->insert(['phong_id' => $roomId, 'loai' => 'don_phong',
                        'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Dọn và kiểm tra sau bảo trì #'.$jobId]);
                }
            }
            if ($incidentId) {
                app(NhatKyThaoTac::class)->ghi('len_lich_bao_hong', 'bao_hong', $incidentId, $actor, [], ['cong_viec_id' => $jobId]);
            }
            $this->kiemTra($typeId);
            $after = (array) DB::table('cong_viec_phong')->where('id', $jobId)->first();
            app(NhatKyThaoTac::class)->ghi('luu_bao_tri', 'cong_viec_phong', $jobId, $actor, $before, $after);
        });
    }
}
