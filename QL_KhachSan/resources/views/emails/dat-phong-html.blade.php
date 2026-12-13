<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Thông báo đặt phòng</title></head>
<body style="margin:0;padding:0;background:#f3f4ee;font-family:Arial,sans-serif;color:#193c35;">
<table role="presentation" style="width:100%;border-collapse:collapse;background:#f3f4ee;"><tr><td style="padding:32px 14px;">
    <table role="presentation" style="width:100%;max-width:600px;margin:0 auto;border-collapse:collapse;background:#fff;border:1px solid #dce6df;border-radius:12px;">
        <tr><td style="background:#174c40;padding:28px 32px;color:#fff;">
            <span style="font-family:Georgia,serif;font-size:22px;">Khách sạn An Nhiên</span>
            <p style="margin:8px 0 0;font-size:13px;color:#d7e8de;">Một kỳ nghỉ, nhiều kỷ niệm</p>
        </td></tr>
        <tr><td style="padding:32px;">
            <p style="margin:0 0 14px;font-size:15px;">Xin chào {{ $thongTin['ten'] }},</p>
            <h1 style="margin:0 0 14px;font-family:Georgia,serif;font-size:27px;line-height:1.3;font-weight:normal;">{{ $thongTin['loai'] === 'huy' ? 'Đơn đặt phòng đã được hủy' : 'Đơn đặt phòng đã được xác nhận' }}</h1>
            <p style="margin:0 0 24px;color:#536b63;font-size:15px;line-height:1.6;">{{ $thongTin['loai'] === 'huy' ? 'Chúng tôi đã ghi nhận việc hủy đơn đặt phòng của bạn.' : 'Cảm ơn bạn đã lựa chọn An Nhiên. Thông tin kỳ nghỉ của bạn được ghi bên dưới.' }}</p>
            <table role="presentation" style="width:100%;border-collapse:collapse;background:#f4f7f2;font-size:14px;line-height:1.5;">
                <tr><td colspan="2" style="padding:18px 18px 6px;font-weight:bold;">Thông tin đặt phòng</td></tr>
                <tr><td style="padding:8px 18px;color:#536b63;">Mã đặt phòng</td><td style="padding:8px 18px;text-align:right;word-break:break-all;font-weight:bold;">{{ $thongTin['ma'] }}</td></tr>
                <tr><td style="padding:8px 18px;color:#536b63;">Ngày nhận phòng</td><td style="padding:8px 18px;text-align:right;">{{ $thongTin['ngay_nhan'] }}</td></tr>
                <tr><td style="padding:8px 18px;color:#536b63;">Ngày trả phòng</td><td style="padding:8px 18px;text-align:right;">{{ $thongTin['ngay_tra'] }}</td></tr>
                <tr><td style="padding:8px 18px 18px;color:#536b63;">Tiền phòng đã chốt</td><td style="padding:8px 18px 18px;text-align:right;font-weight:bold;">{{ number_format((int) $thongTin['tong_tien_phong'], 0, ',', '.') }} đ</td></tr>
            </table>
            <table role="presentation" style="margin:26px 0 0;border-collapse:collapse;"><tr><td style="border-radius:6px;background:#174c40;"><a href="{{ $thongTin['lien_ket'] }}" style="display:inline-block;padding:14px 24px;color:#fff;text-decoration:none;font-size:14px;font-weight:bold;">{{ str_contains($thongTin['lien_ket'], '/nhan-phieu-tai-quay') ? 'Nhận phiếu đặt tại quầy' : 'Xem đơn đặt phòng' }}</a></td></tr></table>
            <p style="margin:24px 0 0;color:#536b63;font-size:13px;line-height:1.6;">Vui lòng đăng nhập tài khoản để xem thông tin đặt phòng.</p>
        </td></tr>
        <tr><td style="padding:20px 32px;border-top:1px solid #e4eae4;color:#75877f;font-size:12px;line-height:1.6;">Khách sạn An Nhiên<br>Cảm ơn bạn đã đồng hành cùng chúng tôi.</td></tr>
    </table>
</td></tr></table>
</body></html>
