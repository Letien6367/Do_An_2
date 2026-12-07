Kính gửi {{ $thongTin['ten'] }},

@if ($thongTin['loai'] === 'huy')
Đơn đặt phòng của quý khách đã được hủy.
@else
Đơn đặt phòng của quý khách đã được xác nhận.
@endif
Mã đặt: {{ $thongTin['ma'] }}
Ngày nhận: {{ $thongTin['ngay_nhan'] }}
Ngày trả: {{ $thongTin['ngay_tra'] }}
Tiền phòng theo giá đã chốt: {{ number_format((int) $thongTin['tong_tien_phong'], 0, ',', '.') }} đ
Xem đơn: {{ $thongTin['lien_ket'] }}

Khách sạn An Nhiên
