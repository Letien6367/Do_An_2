# Tiến độ phát triển

Hiện dự án có thiết kế 20 bảng và SQL khởi tạo. Các dòng dưới đây theo dõi phần triển khai ứng dụng. Bắt đầu với [T01](tasks/T01.md). Có thể chạy lần lượt từ T01 đến T42. Cột “Cần đạt trước” cho biết các phụ thuộc trực tiếp nếu chọn task theo chức năng.

## Mẫu lệnh giao cho AI

```text
Chỉ thực hiện task T01 trong dự án này. Đọc AGENTS.md, docs/PROJECT_SPEC.md,
docs/DATABASE_DESIGN.md, database/hotel_booking.sql, docs/PROGRESS.md và docs/tasks/T01.md.
Kiểm tra hiện trạng và phụ thuộc, tóm tắt kế hoạch rồi triển khai đúng phạm vi.
Chạy từng ca nghiệm thu và các kiểm thử hồi quy liên quan. Cập nhật docs/PROGRESS.md
với file đã sửa, lệnh đã chạy và kết quả thực tế. Dừng sau T01.
```

Thay cả ba chỗ `T01` bằng mã muốn giao. Giao việc trong thư mục chứa tài liệu này. Trạng thái mỗi dòng là **Chưa làm**, **Đang làm**, **Đạt** hoặc **Bị chặn**. Sau khi chạy task, thêm một mục ở phần nhật ký cuối file và liên kết từ dòng task tới mục đó nếu cần.

## I. Nền tảng, tài khoản và phân quyền

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T01](tasks/T01.md) · Khởi tạo Laravel, Inertia, ReactJS và Bootstrap | Nền tảng | — | Đạt · [nhật ký](#t01-03122026) |
| [T02](tasks/T02.md) · Kết nối và khởi tạo MySQL từ SQL gốc | Nền tảng | T01 | Đạt · [nhật ký](#t02-03122026) |
| [T03](tasks/T03.md) · Dữ liệu mẫu dùng lại được | Nền tảng | T02 | Đạt · [nhật ký](#t03-03122026) |
| [T04](tasks/T04.md) · Đăng ký, đăng nhập và đăng xuất | F01 | T03 | Đạt · [nhật ký](#t04-03122026) |
| [T05](tasks/T05.md) · Hồ sơ, đổi và đặt lại mật khẩu | F01 | T04 | Đạt · [nhật ký](#t05-03122026) · [đổi mật khẩu và xác minh OTP khi đang đăng nhập](#t05-22122026) |
| [T06](tasks/T06.md) · Phân quyền và bố cục cho từng vai trò | F01 F08 F09 F12 | T04 | Đạt · [nhật ký](#t06-03122026) · [tổng quan quản trị, lễ tân và khách hàng](#t06-22122026) · [lỗi nhập liệu](#t06-23122026) |
| [T07](tasks/T07.md) · Ghi và tra cứu nhật ký thao tác | F12 | T06 | Đạt · [nhật ký](#t07-03122026) |
| [T08](tasks/T08.md) · Quản lý tài khoản nhân viên | F12 | T07 | Đạt · [nhật ký](#t08-03122026) |

## II. Danh mục, giá và phòng trống

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T09](tasks/T09.md) · Quản lý danh mục loại phòng | F11 | T07 | Đạt · [nhật ký](#t09-03122026) |
| [T10](tasks/T10.md) · Quản lý giá theo ngày và chính sách hủy | F11 | T09 | Đạt · [nhật ký](#t10-03122026) |
| [T11](tasks/T11.md) · Quản lý mã giảm giá và hạng thành viên | F06 F11 | T07 | Đạt · [nhật ký](#t11-03122026) |
| [T12](tasks/T12.md) · Trang công khai xem loại phòng | F02 | T09, T10 | Đạt · [nhật ký](#t12-03122026) |
| [T13](tasks/T13.md) · Tính báo giá từng đêm | F02 F03 F06 | T10, T11 | Đạt · [nhật ký](#t13-03122026) |
| [T14](tasks/T14.md) · Truy vấn tồn phòng và quy ước khóa | F02 F03 F08 F09 | T03 | Đạt · [nhật ký](#t14-03122026) |
| [T15](tasks/T15.md) · Quản lý phòng vật lý và lịch bảo trì | F09 F11 | T07, T09, T14 | Đạt · [nhật ký](#t15-03122026) |
| [T16](tasks/T16.md) · Tìm phòng và xem tổng giá | F02 | T12, T13, T14 | Chưa làm |

## III. Đặt phòng, thu tiền và đổi/hủy

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T17](tasks/T17.md) · Tạo phiếu đặt nguyên tử và chống gửi trùng | F03 | T07, T13, T14 | Chưa làm |
| [T18](tasks/T18.md) · Đặt phòng online, chọn trả tiền tại khách sạn | F03 F04 | T05, T06, T16, T17 | Chưa làm |
| [T19](tasks/T19.md) · Lịch sử và chi tiết đơn của khách | F05 | T18 | Chưa làm |
| [T20](tasks/T20.md) · Đặt tại quầy và tra cứu hồ sơ khách | F01 F08 F12 | T07, T17, T19 | Chưa làm |
| [T21](tasks/T21.md) · Giữ chỗ có hạn và tự giải phóng | F03 F04 | T17 | Chưa làm |
| [T22](tasks/T22.md) · Sổ thu, cọc và hoàn tiền tại quầy | F04 F10 | T07, T20 | Đạt · [nhật ký](#t22-04122026) · [phiếu thu tiền mặt](#t22-23122026) |
| [T23](tasks/T23.md) · Đặt cọc online qua cổng sandbox | F04 | T18, T21, T22 | Đang làm · [nhật ký](#t23-04122026) |
| [T24](tasks/T24.md) · Khách gửi yêu cầu đổi ngày hoặc hủy | F05 | T19 | Đang làm · [nhật ký](#t24-04122026) |
| [T24A](tasks/T24A.md) · Quản lý đơn đặt phòng online và tại quầy | F05 F08 | T20, T22, T24 | Đang làm · [nhật ký](#t24a-06122026) |
| [T25](tasks/T25.md) · Xét duyệt yêu cầu đổi ngày | F05 F08 | T17, T20, T24 | Đạt · [nhật ký](#t25t29-06122026) |
| [T26](tasks/T26.md) · Duyệt hủy và xử lý khách không đến | F04 F05 F08 | T21, T22, T24 | Đạt · [nhật ký](#t25t29-06122026) · [giới hạn phí theo cọc](#t26-22122026) |
| [T27](tasks/T27.md) · Email xác nhận và hủy đặt phòng | F04 | T18, T23, T26 | Đang làm · [nhật ký](#t25t29-06122026) |

## IV. Vận hành khách sạn

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T28](tasks/T28.md) · Bảng lễ tân và sơ đồ phòng | F08 F09 | T06, T15, T20 | Đạt · [nhật ký](#t25t29-06122026) · [tổng quan ca](#t28-22122026) · [lịch xếp phòng](#t28-lich-22122026) · [lịch sử nhận và trả](#t28-23122026) |
| [T29](tasks/T29.md) · Xếp phòng và làm thủ tục nhận phòng | F08 | T17, T28 | Đạt · [nhật ký](#t25t29-06122026) |
| [T30](tasks/T30.md) · Chuyển phòng trong kỳ lưu trú | F08 | T29 | Đang làm · [nhật ký](#t30t34-06122026) |
| [T31](tasks/T31.md) · Gia hạn kỳ nghỉ | F08 | T13, T14, T29 | Đang làm · [nhật ký](#t30t34-06122026) |
| [T32](tasks/T32.md) · Quản lý danh mục dịch vụ | F10 F11 | T07 | Đang làm · [nhật ký](#t30t34-06122026) |
| [T33](tasks/T33.md) · Đặt và ghi nhận sử dụng dịch vụ | F03 F10 | T18, T29, T32 | Đang làm · [nhật ký](#t30t34-06122026) |
| [T34](tasks/T34.md) · Trả từng phòng và chốt đêm thực ở | F08 F09 F10 | T22, T26, T29, T33 | Đang làm · [nhật ký](#t30t34-06122026) |
| [T35](tasks/T35.md) · Quyết toán và phát hành hóa đơn | F05 F10 | T22, T26, T33, T34 | Đang làm · [xem và in hóa đơn](#t35-23122026) |
| [T36](tasks/T36.md) · Tích lũy đêm và hiển thị quyền lợi VIP | F06 | T11, T19, T34 | Chưa làm |
| [T37](tasks/T37.md) · Phân công dọn phòng và báo hỏng | F09 | T15, T30, T34 | Chưa làm |

## V. Sau lưu trú, báo cáo và nghiệm thu

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T38](tasks/T38.md) · Đánh giá, phản hồi và đặt lại | F02 F07 | T12, T19, T34 | Đang làm · [giao diện đánh giá](#t38-sao) |
| [T39](tasks/T39.md) · Email nhắc nhận phòng theo lịch | F04 | T27, T28 | Bỏ theo yêu cầu đồ án |
| [T40](tasks/T40.md) · Báo cáo doanh thu và dòng tiền | F13 | T06, T35 | Đang làm · [nhật ký](#t40t42-06122026) |
| [T41](tasks/T41.md) · Báo cáo công suất và khách hàng | F13 | T15, T20, T34 | Đang làm · [nhật ký](#t40t42-06122026) |
| [T42](tasks/T42.md) · Nghiệm thu tích hợp và hướng dẫn demo | F01 F02 F03 F04 F05 F06 F07 F08 F09 F10 F11 F12 F13 | T08, T23, T25, T27, T31, T35, T36, T37, T38, T40, T41 | Đang làm · [nhật ký](#t40t42-06122026) |

## Nhật ký thực hiện

### T06 23/12/2026

**Đạt.** Đã rà soát 52 biểu mẫu React. Các ô có thể bật thông báo mặc định của trình duyệt nay hiển thị lỗi tiếng Việt màu đỏ ngay dưới ô. Trình duyệt vẫn chặn dữ liệu sai. Khi gửi, con trỏ chuyển đến ô sai đầu tiên. Lỗi nhập liệu tự cập nhật khi sửa. Giữ các biểu mẫu đã dùng `noValidate` và báo lỗi từ Laravel.

Thêm `resources/js/components/ONhap.jsx`. Cập nhật `TimPhongTrangChu.jsx`, `TroLyKhachSan.jsx` và các trang trong `resources/js/pages` gồm `TaiKhoan/XacMinhOtp.jsx`, `NguoiDung/LoaiPhong/{DanhSach,ChiTiet}.jsx`, `NguoiDung/DatPhong/ThanhCong.jsx`, `LeTan/{TrangChu,BangPhong}.jsx`, `LeTan/DonDatPhong/{ChiTiet,NhanPhong}.jsx`, `LeTan/{KhachHang,DonPhong}/DanhSach.jsx`, `LeTan/SoThu/ChiTiet.jsx`, `QuanTri/BaoCao/CongSuat.jsx` và `QuanTri/NhanVien/DanhSach.jsx`.

`npm.cmd run build` và `git diff --check` đạt. `php artisan test --compact --colors=never` đạt 250 ca với 4.486 kiểm chứng. Playwright chạy Chrome ở 1440 px chế độ tối và 390 px chế độ sáng trên MySQL thử nghiệm. Đã thử ô trống, số ngoài giới hạn, số thập phân, ngày sai, mã OTP sai định dạng và nội dung quá ngắn. Đã kiểm tra tìm phòng, trợ lý, tra đơn, thu tiền mặt, mã chuyển khoản, đề nghị và duyệt hoàn, hủy đơn và từng phòng, gia hạn, dịch vụ, xử lý báo hỏng và báo cáo công suất. Các ca đã thử hiện dòng báo lỗi màu đỏ dưới ô, không bật thông báo mặc định, không tràn ngang và không có lỗi JavaScript.

### Gọn menu khu vực làm việc 03/12/2026

- Theo phản hồi giao diện, bỏ hai liên kết Lễ tân/Quản trị trong menu nội bộ. Trang công khai dùng một liên kết Khu vực làm việc, trỏ tới khu quản trị hoặc lễ tân theo quyền của tài khoản.
- File thay đổi gồm `DieuHuongTaiKhoan.jsx`, `NhanVienLayout.jsx` và nhật ký này. Build thành công. Chrome 1440/390 px kiểm tra cả quản trị viên và lễ tân, menu trang nội bộ, trang chủ, liên kết quay về khu vực làm việc và đăng xuất.

### Chỉnh font 03/12/2026

- Theo yêu cầu chỉnh font, đổi font nội dung sang Inter với các độ đậm 400/500/600/700, đồng bộ biến font Bootstrap để form/nút/bảng dùng cùng font. Các tiêu đề dùng Inter, riêng tiêu đề lớn ở trang chủ dùng Playfair Display. Nhãn form và tiêu đề bảng dùng độ đậm 600.
- File thay đổi gồm `resources/css/trang-chu.css` và nhật ký tiến độ này. `npm.cmd run build` thành công. Chrome ở 1440 px và 390 px kiểm tra font đã tải, computed font của nội dung, tiêu đề, ô nhập và bảng, hiển thị tiếng Việt, trang vừa chiều ngang và 0 lỗi JavaScript.

### T10 03/12/2026

- Áp giá theo loại phòng, khoảng ngày bao gồm hai đầu và các thứ trong tuần, có chọn nhanh cuối tuần/cả tuần và xem trước số ngày. Ghi theo khóa ghép loại/ngày bằng upsert trong transaction khóa loại phòng. Áp lại cập nhật giá, giá đêm đã chốt trong đơn được giữ nguyên.
- Xuất bản chính sách thành dòng phiên bản mới, chuyển bản cũ sang lưu trữ, giữ nguyên điều khoản và tham chiếu của đơn cũ. ChinhSachDatPhong::hienHanh chọn chính sách hiện hành cho đơn mới. Việc xuất bản có khóa transaction và nhật ký người thay đổi.
- File thay đổi gồm ChinhSachDatPhong, GiaPhongController, ChinhSachController, GiaPhongRequest, ChinhSachRequest, QuanLyGiaPhong, XuatBanChinhSach, hai trang QuanTri/GiaPhong và QuanTri/ChinhSach, route/quyền/menu, GiaChinhSachTest, ChinhSachConcurrencyTest, README, phiếu T10 và tiến độ. Tích hợp nhỏ ở NhanVienController chuyển người tự hạ quyền về khu lễ tân.
- Pint đạt, bộ test đầy đủ đạt 47 ca / 650 kiểm chứng. Kiểm tra hai tuần chỉ thay bốn ngày cuối tuần, upsert giữ một giá/ngày, validation, bảo toàn giá cũ và điều khoản cũ, quyền quản trị. Hai tiến trình PHP xuất bản đồng thời để lại đúng một bản hiện hành, hai bản mới và hai nhật ký.
- Chrome 1440/390 px kiểm tra xem trước bốn ngày, thay giá yêu cầu xem trước lại, áp giá và xác nhận bảng có bốn dòng; chặn phí hủy 101% rồi xuất bản hợp lệ, có đúng một nhãn chính sách hiện hành. Các fixture trình duyệt trong database test được dọn, trạng thái chính sách trước kiểm thử được khôi phục.

### T09 03/12/2026

- Quản trị thêm/sửa mã, tên, mô tả, sức chứa, giá cơ bản, trạng thái bán, bộ ảnh và tiện nghi. Bộ ảnh nhập URL http/https, đổi thứ tự bằng nút Lên/Xuống, ảnh đầu đại diện. Tiện nghi được chuẩn hóa dấu cách/chữ hoa và tên Wi-Fi, trùng bị từ chối. Thay đổi cùng nhật ký nằm trong transaction.
- File thay đổi gồm LoaiPhong, LoaiPhongController, LoaiPhongRequest, hai trang trong QuanTri/LoaiPhong, route/quyền/menu, tests/Support/PhieuDatFixture, LoaiPhongTest, phiếu T09 và tiến độ.
- Pint/build đạt, toàn bộ bộ test đạt 42 ca / 588 kiểm chứng. Kiểm tra bộ ảnh, thứ tự, giá/sức chứa/mã trùng, phân quyền và giữ nguyên giá đêm đã chốt khi sửa giá hoặc dừng bán. Chrome 1440/390 px tạo hai ảnh, đổi thứ tự, gửi sai sức chứa rồi sửa và lưu, đọc lại tiện nghi chuẩn hóa và ngừng bán. Fixture trình duyệt đã dọn.

### T08 03/12/2026

- Tạo/sửa nhân viên, vai trò và khóa/mở tài khoản. Danh sách có lọc và phân trang, mật khẩu mới được băm, thay đổi có nhật ký cùng transaction. Khóa các dòng nhân viên theo ID và kiểm tra lại người thao tác cùng số quản trị đang hoạt động trong transaction.
- File thay đổi gồm NhanVienController, NhanVienRequest, QuanLyNhanVien, hai trang React trong QuanTri/NhanVien, TruongChon, PhanTrang, routes/web.php, config/phan_quyen.php, HandleInertiaRequests, DieuHuongTaiKhoan, NhanVienTest, NhanVienConcurrencyTest, phiếu T08 và tiến độ.
- Pint/build đạt, bộ test đạt 39 ca / 552 kiểm chứng. Hai tiến trình PHP độc lập thử đồng thời hạ quyền hai quản trị, một thành công và một bị từ chối, còn một quản trị hoạt động và một nhật ký. Chrome ở 1440/390 px thử form trống, tạo, sửa, khóa và lọc danh sách. Dữ liệu trình duyệt trong database test đã dọn.

### T07 03/12/2026

- Thêm service `NhatKyThaoTac::ghi` dùng chung. Service yêu cầu transaction đang mở, lưu tác nhân/đối tượng/phiếu/thời điểm cùng snapshot trước/sau. Lọc khóa nhạy cảm đệ quy trước khi ghi và khi đọc nhật ký cũ. Đăng ký, cập nhật hồ sơ và đặt lại mật khẩu gọi service trong cùng transaction của thay đổi dữ liệu.
- Trang `/quan-tri/nhat-ky` dành cho quản trị viên, có lọc mã phiếu, hành động, loại đối tượng, người thực hiện và khoảng ngày Việt Nam. Phân trang 20 dòng, sắp xếp thời gian/ID mới nhất, mở xem nội dung trước/sau. Menu Nhật ký chỉ hiện khi có quyền.
- File thay đổi gồm `app/Services/NhatKyThaoTac.php`, `app/Http/Controllers/NhatKyController.php`, `app/Http/Requests/TraNhatKyRequest.php`, `HoSoController.php`, `TaiKhoanController.php`, `MatKhauController.php`, `HandleInertiaRequests.php`, `config/phan_quyen.php`, `routes/web.php`, `resources/js/components/DieuHuongTaiKhoan.jsx`, `resources/js/pages/QuanTri/NhatKy/DanhSach.jsx`, `tests/Feature/NhatKyTest.php`, README, phiếu T07 và tiến độ.
- Pint đạt, `php artisan test` đạt 35 ca / 500 assertions, `npm.cmd run build` thành công. Kiểm tra một thay đổi hồ sơ sinh một sự kiện, lưu lại cùng dữ liệu giữ số nhật ký, rollback nghiệp vụ xóa cả thay đổi và log, lỗi ghi log hoàn tác hồ sơ. Fixture phiếu có hai sự kiện đổi ngày/hoàn tiền lọc đúng mã và hành động. Kiểm tra lọc người/loại, ngày UTC quy đổi ngày Việt Nam, phân trang, che dữ liệu nhạy cảm, phân quyền.
- Chrome headless ở 1440 px và 390 px kiểm tra trang có dữ liệu, chi tiết, bộ lọc, phân trang giữ bộ lọc, tải lại, trạng thái trống và báo lỗi ngày. Tạo thay đổi hồ sơ qua HTTP trên database test và tìm được sự kiện trong trang quản trị. Các lượt hoàn tất có 0 lỗi JavaScript, trang vừa chiều ngang. Các tài khoản và nhật ký fixture được dọn khỏi database test sau kiểm tra.

### T06 22/12/2026

**Thống kê lễ tân và khách hàng trên Tổng quan quản trị.** Ô lễ tân đếm tài khoản thuộc vai trò lễ tân, tách đang hoạt động và đã khóa. Ô khách hàng đếm hồ sơ, tách có tài khoản và vãng lai. Mỗi ô mở đúng danh sách tương ứng. Tổng nhân viên hoạt động chỉ gồm tài khoản lễ tân và quản trị đang hoạt động. Đối chiếu dữ liệu làm việc có 3 lễ tân đang hoạt động và 8 hồ sơ khách, trong đó 6 có tài khoản và 2 vãng lai.

Đã sửa `app/Services/TongQuanQuanTri.php`, `resources/js/pages/QuanTri/TrangChu.jsx`, `resources/css/tong-quan-quan-tri.css`, `tests/Feature/PhanQuyenTest.php` và `docs/PROGRESS.md`. `php artisan test --compact --colors=never` đạt 176 ca với 3.547 kiểm chứng trên MySQL thử nghiệm. `npm.cmd run build`, `vendor/bin/pint.bat --test` trên hai tệp PHP và `git diff --check` đạt. Đã kiểm tra Chrome ở 320, 390, 1440 px, gồm dữ liệu trống, lễ tân bị khóa, khách vãng lai và đối chiếu số lượng với hai danh sách đích. Đã dọn dữ liệu thử.

Trang `/quan-tri` hiển thị doanh thu hóa đơn, thu ròng, đơn mới và phòng hoạt động. Biểu đồ dùng cùng dữ liệu với báo cáo doanh thu, cho chọn từng ngày trong tháng hiện tại hoặc 7 ngày gần nhất, kể cả khi thu ròng âm. Danh sách đơn theo kênh và trạng thái lấy ngày tạo đơn trong tháng theo giờ Việt Nam. Tình trạng phòng lấy từ tổng quan ca lễ tân. Quản trị có thể mở sổ thu tương ứng để xem yêu cầu hoàn đang chờ. Tiền hoàn chỉ trừ vào thu ròng sau khi giao dịch thành công. Đã giữ các lối tắt và năm thao tác gần nhất.

Đã cập nhật `app/Http/Controllers/{KhuVucController,BaoCaoDoanhThuController}.php`, `app/Services/{TongQuanQuanTri,TongQuanLeTan,BaoCaoDoanhThu}.php`, `resources/js/pages/QuanTri/TrangChu.jsx`, `resources/js/components/DongTienQuanTri.jsx`, `resources/css/tong-quan-quan-tri.css`, `tests/Feature/BaoCaoTest.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 175 ca với 3.495 kiểm chứng trên MySQL thử nghiệm. `npm.cmd run build`, `vendor/bin/pint.bat --test` trên các tệp PHP vừa sửa và `git diff --check` đạt. Chrome qua Playwright ở 320, 390, 1024, 1440 và 1920 px đã thử sáng, tối, dữ liệu trống, ngày có tiền hoàn lớn hơn tiền thu, chuyển kỳ, chọn cột, mở báo cáo đúng kỳ, lọc đơn, xem sổ thu, sơ đồ và công suất. Kiểm thử HTTP xác nhận khách và lễ tân bị chặn ở trang quản trị. Dữ liệu trình duyệt được hoàn tác sau mỗi yêu cầu, đã dọn tài khoản thử. Đối chiếu chỉ đọc từ 01 đến 22/12/2026 được 14 phòng hoạt động, 22 đơn tạo trong tháng, doanh thu 6.689.500 ₫ và thu ròng 7.354.500 ₫.

### T06 03/12/2026

- Áp ma trận ba vai trò bằng Gate trong `config/phan_quyen.php` và Policy công việc phòng. Chỉ người được giao đang hoạt động với vai trò nhân viên mới được cập nhật việc dọn. Quyền duyệt hoàn, báo cáo và sửa giá dành cho quản trị viên. Các endpoint nghiệp vụ cụ thể thuộc các task tương ứng, test T06 sử dụng route riêng trong test để kiểm tra middleware quyền.
- Middleware kiểm tra lại tài khoản mỗi request. Tài khoản khóa bị đăng xuất, hủy phiên và chuyển tới đăng nhập. Khi đổi vai trò, quyền mới có hiệu lực ở request tiếp theo. Laravel gửi ba quyền điều hướng cho React.
- Có trang `/le-tan` và `/quan-tri` với dữ liệu tài khoản thật. Đăng nhập lễ tân tới khu lễ tân, quản trị viên tới khu quản trị, khách tới trang chủ. Hồ sơ khách dùng layout riêng, các khu dùng menu và vùng thông báo theo quyền, liên kết tới route đã có.
- File thay đổi gồm `config/phan_quyen.php`, `KiemTraTaiKhoan.php`, `HandleInertiaRequests.php`, `AppServiceProvider.php`, `CongViecPhong.php`, `CongViecPhongPolicy.php`, `KhuVucController.php`, `TaiKhoanController.php`, `bootstrap/app.php`, `routes/web.php`, `DieuHuongTaiKhoan.jsx`, `NguoiDungLayout.jsx`, `NhanVienLayout.jsx`, các trang chủ trong `NguoiDung`, `LeTan`, `QuanTri`, trang `HoSo.jsx`, `TaiKhoanTest.php`, `PhanQuyenTest.php`, README, phiếu T06 và tiến độ.
- Pint và `php artisan test` đạt 28 ca với 400 kiểm chứng, `npm.cmd run build` thành công. Chrome headless kiểm tra ba vai trò ở 1440 px và 390 px, đúng menu, đúng trang, tải lại, truy cập trực tiếp bị chặn và khóa tài khoản mất phiên. Các lượt hoàn tất có 0 lỗi JavaScript và trang vừa chiều ngang. Ba tài khoản trình duyệt ở database test đã được dọn.

### T05 22/12/2026

**Quên mật khẩu khi đang đăng nhập.** Bên dưới ô mật khẩu hiện tại, khách và nhân viên có thể yêu cầu OTP qua email của tài khoản. Máy chủ đối chiếu ID và email của tài khoản từ lúc gửi mã đến khi lưu mật khẩu. Mã có hiệu lực 10 phút, được gửi lại sau 60 giây. Xác minh và lưu thành công sẽ cấp lại mã phiên, xóa thông tin khôi phục và giữ đăng nhập. Người chưa đăng nhập vẫn nhập email ở trang Quên mật khẩu.

Đã cập nhật `routes/web.php`, `app/Http/Controllers/MatKhauController.php`, `app/Services/KhoiPhucMatKhau.php`, `resources/js/layouts/MatKhauLayout.jsx`, `resources/js/pages/TaiKhoan/{DoiMatKhau,XacMinhOtp,DatLaiMatKhau}.jsx`, `tests/Feature/HoSoMatKhauTest.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 173 ca với 3.369 kiểm chứng, gồm gửi lại sau lỗi email, hết hạn xác minh, đổi người dùng giữa chừng, gửi email của người khác và bỏ qua bước OTP. Đã kiểm tra đường dẫn bằng `php artisan route:list`. `npm.cmd run build`, `git diff --check` và `vendor/bin/pint.bat --test` cho controller, service và test đều đạt. Chrome qua Playwright ở 390 và 1440 px đạt tám lượt cho khách, lễ tân, quản trị viên và người chưa đăng nhập. Đã thử bỏ trống, sai mã, xác nhận mật khẩu chưa khớp, tải lại sau khi lưu và đăng nhập bằng cả mật khẩu cũ và mới. Thử nghiệm dùng hộp thư cục bộ, chưa gửi ra ngoài. Đã dọn tám tài khoản và dữ liệu liên quan khỏi MySQL thử nghiệm. Chính sách môi trường chặn xóa thư mục tạm của lượt thử trình duyệt ngoài dự án.

**Đổi mật khẩu bằng mật khẩu hiện tại.**

Đã thêm `/doi-mat-khau` cho tài khoản đang đăng nhập. Khách mở mục Đổi mật khẩu trong Hồ sơ, nhân viên mở từ nhóm Hệ thống. Khi lưu, máy chủ khóa tạm dòng dữ liệu của tài khoản đang đăng nhập, kiểm tra mật khẩu hiện tại, yêu cầu mật khẩu mới khác mật khẩu cũ và khớp với lần nhập lại. Lưu thành công sẽ hủy mã khôi phục cũ, cấp lại mã phiên và giữ đăng nhập. Nhật ký của nhân viên chỉ ghi nhận hành động đổi mật khẩu.

Đã sửa `routes/web.php`, `app/Http/Controllers/MatKhauController.php`, `app/Http/Requests/DoiMatKhauRequest.php`, `app/Services/{KhoiPhucMatKhau,NhatKyThaoTac}.php`, `resources/js/pages/TaiKhoan/DoiMatKhau.jsx`, `resources/js/components/DauTrang.jsx`, `resources/js/layouts/{NguoiDungLayout,NhanVienLayout}.jsx`, `resources/js/nhatKy.js`, `tests/Feature/HoSoMatKhauTest.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 169 ca với 3.252 kiểm chứng trên MySQL thử nghiệm. `npm.cmd run build` và `git diff --check` đạt. `vendor/bin/pint.bat --test` đạt trên controller, request, service và test. Riêng `routes/web.php` vẫn có hai cảnh báo về tên lớp và thứ tự import như bản HEAD. Chrome qua Playwright ở 1440 và 390 px đã thử cả ba vai trò, gồm để trống, hiện/ẩn mật khẩu, sai mật khẩu hiện tại, nhập lại chưa khớp, đổi thành công, tải lại trang và đăng nhập bằng mật khẩu cũ và mới. Đã dọn sáu tài khoản thử cùng dữ liệu liên quan.

### T05 03/12/2026

- Khách chỉnh tên, số điện thoại và email của chính mình tại `/ho-so`. Laravel lấy hồ sơ theo phiên đăng nhập, đồng bộ tên/email trong transaction và xác nhận mật khẩu hiện tại trước khi đổi email. Email trùng được báo cạnh trường nhập.
- Thêm `/quen-mat-khau` và `/dat-lai-mat-khau` qua Laravel password broker. Token băm lưu ở `ma_dat_lai_mat_khau`, hết hạn sau 60 phút và bị xóa sau khi dùng. Các yêu cầu gửi thư trả cùng thông báo. Liên kết dùng fragment để trình duyệt đọc token, còn giá trị token bị loại khỏi dữ liệu flash.
- File thay đổi gồm `HoSoController.php`, `MatKhauController.php`, ba Form Request mới, `DangKyRequest.php`, `DoDaiMatKhau.php`, `KhachHang.php`, `AppServiceProvider.php`, `HandleInertiaRequests.php`, `config/auth.php`, `bootstrap/app.php`, `routes/web.php`, `.env`, `.env.example`, các trang React trong `NguoiDung` và `TaiKhoan`, `TaiKhoanLayout.jsx`, `HoSoMatKhauTest.php`, README, phiếu T05 và tiến độ.
- Pint đạt, `php artisan test` đạt 23 ca với 276 kiểm chứng. Kiểm tra cập nhật và đăng nhập lại, email trùng, thiếu mật khẩu hiện tại, sửa hồ sơ người khác, quyền khách, thông báo gửi email, hết hạn, dùng lại token và mật khẩu cũ mất hiệu lực. `npm.cmd run build` thành công.
- Chrome headless ở 1440 px và 390 px kiểm tra lưu hồ sơ, lỗi form, nhận thư qua Mailpit, mở liên kết, xác nhận mật khẩu và đăng nhập lại. Mailpit chạy ở 127.0.0.1 với SMTP cổng 1025 và hộp thư cổng 8025. Các bản ghi trình duyệt được dọn khỏi `quanlykhachsan_test`. Kiểm thử email dùng SMTP local.

### T04 03/12/2026

- Sửa lỗi đăng nhập trả HTTP 500 khi cột mật khẩu chứa giá trị sai định dạng Bcrypt. Form trả lỗi đăng nhập, Laravel vẫn từ chối thông tin không hợp lệ. Cập nhật `TaiKhoanController.php` và `TaiKhoanTest.php`. Pint đạt, `php artisan test` đạt 19 ca / 217 assertions.

- Thêm đăng ký, đăng nhập, đăng xuất qua Laravel session và Inertia. Đăng ký tạo tài khoản cùng hồ sơ Thường trong transaction, gán vai trò khách bằng mặc định CSDL. Đăng nhập kiểm tra tài khoản hoạt động và tái tạo mã phiên. Đăng xuất hủy phiên và tạo lại CSRF token. Các form POST có giới hạn tần suất.
- Ánh xạ User và factory sang bảng/cột tiếng Việt, thêm model KhachHang. Inertia chỉ gửi id, tên và vai trò tài khoản. Trang chủ có nút đăng nhập/đăng ký hoặc tên và đăng xuất. Hai form React dùng Bootstrap và layout chung theo phong cách trang chủ.
- File thay đổi gồm `app/Models/User.php`, `app/Models/KhachHang.php`, `database/factories/UserFactory.php`, `app/Http/Controllers/TaiKhoanController.php`, hai Form Request trong `app/Http/Requests`, `HandleInertiaRequests.php`, `routes/web.php`, `resources/js/pages/TaiKhoan/DangKy.jsx`, `DangNhap.jsx`, `resources/js/layouts/TaiKhoanLayout.jsx`, `resources/js/components/TruongNhap.jsx`, `NguoiDung/TrangChu.jsx`, `resources/css/trang-chu.css`, `tests/Feature/TaiKhoanTest.php`, README, phiếu T04 và tiến độ.
- Pint đạt, `php artisan test` đạt 18 ca / 212 assertions. Kiểm tra tạo đúng cặp tài khoản/hồ sơ, băm mật khẩu, email trùng, validation và mật khẩu Unicode quá dài, rollback khi tạo hồ sơ lỗi, ngăn gửi thêm quyền quản trị, ba vai trò đăng nhập được, tài khoản khóa/sai mật khẩu bị chặn, đổi mã phiên, hủy phiên/token và giới hạn trang guest.
- `npm.cmd run build` thành công. Chrome headless kiểm tra 1440px và 390px trên server dùng database test, gồm form trống, đăng ký thật, tải lại giữ đăng nhập, sai mật khẩu giữ email, đăng nhập đúng, đăng xuất và email trùng. Trang chủ vừa chiều ngang, các lượt kiểm tra hoàn tất có 0 lỗi JavaScript. Hai tài khoản trình duyệt tạo trong database test đã được dọn theo email xác định.
- Kiểm tra trên server local cổng 8000 xác nhận cả năm tài khoản demo đăng nhập/đăng xuất thành công. T05 đang chờ được giao.

### T03 03/12/2026

- Tạo dữ liệu demo qua `php artisan db:seed`, dùng bảng tiếng Việt. Seeder chạy trong transaction, khóa hai hạng theo thứ tự để tuần tự hóa các lần chạy đồng thời. Dùng mã/số phòng/email ổn định, phát hiện dữ liệu xung đột và hoàn tác toàn bộ lần seed.
- Có Standard 600.000đ với phòng 201, Deluxe 900.000đ với phòng 301/302, giá Deluxe 1.100.000đ đêm 31/12/2026, chính sách hủy 24 giờ/50%, mã DEMO10 trong năm 2026, ăn sáng và giặt ủi. Tạo 5 tài khoản cho ba vai trò và 2 hồ sơ khách Thường/VIP.
- Mật khẩu tạo mới lấy từ cấu hình `DEMO_PASSWORD`, băm bằng Hash. Đã tạo mật khẩu demo ngẫu nhiên trong .env local. Seeder giữ hash cũ khi chạy lại và chỉ cho local/testing. Hồ sơ VIP được gán hạng mẫu, các bảng giao dịch giữ số dòng cũ.
- File thay đổi gồm `database/seeders/DatabaseSeeder.php`, `database/seeders/HotelDemoSeeder.php`, `config/demo.php`, `.env` local, `.env.example`, `tests/Feature/DemoSeederTest.php`, `README.md`, phiếu T03 và tiến độ.
- Chạy Pint, `php artisan test`, `php artisan config:clear`, `php artisan db:seed`. Khởi động lại MySQL XAMPP cổng 3306 để xử lý lỗi kết nối do dịch vụ đang tắt ở lượt test đầu. Lượt kiểm tra sau khi dịch vụ hoạt động đạt 12 test / 101 assertions. Kiểm thử gồm chạy lại giữ dữ liệu/liên kết/hash, giá riêng, phòng Deluxe, ba vai trò, hạng khách, hoàn tác khi email trùng dữ liệu khác, thiếu mật khẩu và chặn production.
- Đã seed trên database chính, chạy lại và so sánh nội dung toàn bộ 20 bảng đều giữ nguyên. Xác minh hash của 5 tài khoản khớp DEMO_PASSWORD. Các bảng đặt phòng, đêm lưu trú, giao dịch, hóa đơn đều có 0 dòng. T04 đang chờ được giao.

### T02 03/12/2026

- Đã thêm lệnh `php artisan hotel:database` và lựa chọn `--testing`. Lệnh tạo schema trống, khóa lần nhập đồng thời, phát hiện cấu trúc có sẵn/nhập dở, kiểm tra bảng/cột và hai hạng thành viên.
- Đã cấu hình kết nối `mysql` và `mysql_test`, charset utf8mb4, UTC. PHPUnit dùng mysql_test và kiểm tra tên database thực trước khi chạy ca có dữ liệu. Đã đưa ba migration mặc định về `database/migrations` theo yêu cầu. Composer setup gọi `hotel:database` để tạo 20 bảng từ SQL.
- File thay đổi: `app/Console/Commands/InitializeDatabase.php`, `app/Support/TestDatabase.php`, `config/database.php`, `.env` local, `.env.example`, `phpunit.xml`, `tests/TestCase.php`, `tests/Feature/DatabaseSetupTest.php`, `composer.json`, thư mục migrations, `README.md`, nhật ký và phiếu T02.
- Đã khởi tạo thành công hai schema trên một MySQL 26.10.0 tạm ở cổng 13308, dùng riêng cho kiểm chứng. `php artisan test` đạt 7 test / 38 assertions, gồm schema 20 bảng, ngưỡng hạng, tên DB/UTC/charset, chạy lại bảo toàn hồ sơ có dấu và emoji, từ chối cấu trúc nhập dở, chặn database phát triển làm test và hồi quy trang chủ.
- Theo cấu hình đồ án 1, chuyển môi trường local và cấu hình mẫu sang XAMPP (MariaDB 10.4.32) ở cổng 3306. Cập nhật thêm `database/hotel_booking.sql` và `docs/DATABASE_DESIGN.md`. MySQL kiểm tra mảng JSON bằng JSON Schema. MariaDB dùng thủ tục và trigger cho cả thao tác thêm và sửa.
- Đã chạy `php artisan config:clear`, `php artisan hotel:database` và `php artisan hotel:database --testing`. Hai database mới `quanlykhachsan` và `quanlykhachsan_test` có đủ 20 bảng. Cả hai lệnh khởi tạo chạy lại thành công. Trên XAMPP, `php artisan test` đạt 8 ca với 44 kiểm chứng, bao gồm kiểm tra dữ liệu JSON sai khi thêm và sửa loại phòng. Pint đạt. T02 đã nghiệm thu.

### T01 03/12/2026

- Hoàn thành nền tảng Laravel 12.75.0, Inertia Laravel 2.0.28, Inertia React 2.3.29, React 19.3.1, Bootstrap 5.3.9 và Vite 7.3.8. Tên khách sạn mẫu là An Nhiên; ảnh phòng và lời giới thiệu dùng minh họa.
- File thay đổi trong T01: `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `bootstrap/app.php`, `routes/web.php`, `.env.example`, `.env` local, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/views/app.blade.php`, `resources/js/app.jsx`, `resources/js/pages/NguoiDung/TrangChu.jsx`, `resources/css/trang-chu.css`, `resources/images/phong-nghi.jpg`, `tests/Feature/ExampleTest.php`, `README.md`, phiếu T01 và nhật ký này.
- `composer check-platform-reqs` đạt; `php artisan --version` trả Laravel 12.75.0. `php artisan test` đạt 3 test / 24 assertions, gồm kiểm tra tên trang Inertia và đổi tên từ cấu hình. `npm.cmd run build` thành công.
- Kiểm tra Chrome headless thật ở 1440px và 390px cho cả Vite dev và bản build. Mở trực tiếp và tải lại trang đều thành công, ảnh tải được, Bootstrap có hiệu lực và giao diện vừa chiều ngang. Không ghi nhận lỗi JavaScript hoặc phản hồi HTTP lỗi trong các lượt này.
- Đổi tạm APP_NAME trong `.env`, tải lại trang bằng bản build và thấy tên mới; đã khôi phục tên mẫu. Đối chiếu hash trước/sau xác nhận SQL và tài liệu nền tảng được bảo toàn trước khi cập nhật checklist nghiệm thu.
- Có thể xem tại `http://127.0.0.1:8000` trong phiên hiện tại. README ghi cách khởi động lại khi dừng server. T01 đạt đủ năm tiêu chí; phần MySQL theo T02 đang chờ giao.

- 03/12/2026 · Chuyển sang ba vai trò. Đồng bộ đặc tả, SQL khởi tạo, tài liệu CSDL, các phiếu task và cấu trúc trang React. Lễ tân tiếp nhận công việc buồng phòng; quản trị viên tiếp nhận điều hành kinh doanh.

- 03/12/2026 · Tổ chức giao diện: tạo khung thư mục React theo khu vực và chức năng trong `resources/js/pages`, bố cục chung trong `resources/js/layouts`. Cập nhật quy ước trong `AGENTS.md` và vị trí trang chủ trong T01. Thay đổi này chỉ thiết lập cấu trúc thư mục.

Mỗi lần chạy ghi mã task, ngày, trạng thái, file thay đổi, lệnh kiểm tra, kết quả thực tế và điểm còn vướng. T01 đã được nghiệm thu theo nhật ký phía trên.

### UI 03/12/2026 · Thiết kế lại toàn bộ màn hình hiện có

Trạng thái **Đạt** cho UI-01 đến UI-08 trong kế hoạch giao diện được duyệt. Phạm vi áp dụng gồm các màn hình của T01–T10. Các màn danh mục công khai, tìm phòng, đặt phòng, lịch sử, vận hành tại quầy và báo cáo được phát triển cùng các task nghiệp vụ T11–T42.

| Phần việc | Kết quả |
|---|---|
| UI-01 · Thành phần dùng chung | Đồng bộ màu xanh rừng, Inter và Playfair Display, nút, form, lỗi, nhãn trạng thái, phân trang và phản hồi đang lưu. Có hiện/ẩn mật khẩu, ảnh dự phòng khi thiếu hoặc tải lỗi. |
| UI-02 · Trang chủ | Ảnh lớn, phần giới thiệu không gian, bộ ảnh mở bằng hộp thoại có thể đóng bằng Escape, liên kết tài khoản theo vai trò. Bổ sung ảnh sân vườn minh họa tạo bằng ImageGen, đóng gói JPEG 518 KB. |
| UI-03 · Tài khoản và hồ sơ | Bố cục ảnh và biểu mẫu cho bốn trang xác thực, hồ sơ có khu vực thông tin cá nhân riêng. Lỗi và thông báo dùng chung cách trình bày. |
| UI-04 · Khu vực làm việc | Menu theo nhóm kinh doanh/hệ thống, đánh dấu trang hiện tại, thu gọn trên điện thoại. Tổng quan quản trị có số liệu thật về loại phòng, loại đang bán và nhân viên hoạt động, ba lối tắt và năm sự kiện mới nhất. Trang lễ tân hiển thị tài khoản làm việc và lối về trang khách sạn. |
| UI-05 · Loại phòng | Bộ lọc, số kết quả, giá căn phải, ảnh dự phòng và trạng thái mở bán. Màn hình điện thoại dùng thẻ. Form tổ chức lại thông tin, tiện nghi và bộ ảnh. |
| UI-06 · Nhân viên và nhật ký | Tên/email nhóm chung, trạng thái dễ đọc, form có thông tin và bảo mật. Nhật ký có tên hành động tiếng Việt và phần mở rộng nội dung trước/sau. |
| UI-07 · Giá và chính sách | Cột thiết lập giá, vùng xem trước riêng và danh sách giá đã lưu. Ngày trong tuần chọn bằng các ô có nhãn. Chính sách hiện hành nằm đầu trang kể cả khi phân trang lịch sử, bên dưới có form xuất bản và các phiên bản mở rộng được. |
| UI-08 · Nghiệm thu | Build đạt, 48 test Laravel với 677 assertions đạt, Pint và git diff --check đạt. Chrome được kiểm tra tại 1440, 768, 390 và 360 px cho cả ba vai trò. |

Các file thay đổi trong đợt giao diện này gồm

- Bố cục và thành phần trong `resources/js/layouts/{TaiKhoanLayout,NguoiDungLayout,NhanVienLayout}.jsx`, `resources/js/components/{ThuongHieu,DauTrang,ChanTrang,DieuHuongTaiKhoan,TruongNhap,AnhPhong,PhanTrang}.jsx`, `resources/js/nhatKy.js` và `resources/css/trang-chu.css`.
- Các trang `resources/js/pages/NguoiDung/{TrangChu,HoSo}.jsx`, `resources/js/pages/LeTan/TrangChu.jsx`, `resources/js/pages/QuanTri/TrangChu.jsx`, các trang `DanhSach.jsx` trong `QuanTri/{LoaiPhong,NhanVien,NhatKy,GiaPhong,ChinhSach}` và các trang `BieuMau.jsx` trong `QuanTri/{LoaiPhong,NhanVien}`.
- Ảnh mới `resources/images/san-vuon.jpg`.
- Tích hợp dữ liệu hiển thị tại `app/Http/Controllers/{KhuVucController,ChinhSachController}.php`. Kiểm thử tổng quan bằng dữ liệu thật và giới hạn trường của nhật ký tại `tests/Feature/PhanQuyenTest.php`.
- Nhật ký nghiệm thu trong `docs/PROGRESS.md`.

Đã chạy `npm.cmd run build`, `php artisan test`, `vendor/bin/pint --test` cho các file PHP có sửa và `git diff --check`. Chrome kiểm tra điều hướng theo quyền, thẻ danh sách trên điện thoại, trường mật khẩu, bộ ảnh, biểu mẫu lỗi, danh sách rỗng, ảnh URL lỗi, xem trước giá và khóa nút áp giá khi thay điều kiện. Kiểm tra phím Tab, Space, Escape và chế độ giảm chuyển động trên bản build cuối.

Các lượt lưu qua trình duyệt sử dụng server riêng ở cổng 8001 với database `quanlykhachsan_test`. Đã thử thêm/sửa loại phòng, áp giá hai ngày, tạo nhân viên, xuất bản chính sách, mở nhật ký, đăng ký khách, lưu hồ sơ và đặt lại mật khẩu từ liên kết thử nghiệm rồi đăng nhập bằng mật khẩu mới. Đã xóa dữ liệu tạm, đối chiếu số dòng các bảng về trạng thái ban đầu và dừng server kiểm thử. Bộ test Laravel cuối cùng chạy thành công sau khi dọn dữ liệu thử.

Có thể mở bản giao diện tại `http://127.0.0.1:8000`. Các ảnh phòng và sân vườn được trình bày là hình minh họa cho đồ án.

### T11 03/12/2026

Trạng thái **Đạt**. Thêm màn Mã giảm giá và Hạng thành viên trong menu kinh doanh của quản trị.

- Khuyến mãi có danh sách, tìm mã, lọc kích hoạt, phân trang, thêm và chỉnh sửa. Chuẩn hóa mã in hoa, chặn trùng, ngày kết thúc trước ngày bắt đầu, phần trăm ngoài khoảng (0, 100], quá hai chữ số thập phân và giới hạn lượt sai. Giới hạn để trống được lưu NULL để biểu diễn không giới hạn.
- Hạng Thường và VIP được tra theo mã THUONG/VIP, cập nhật ngưỡng và tỷ lệ trong một transaction khóa các hạng theo ID. Hạng Thường bắt đầu từ 0 đêm, VIP tối thiểu 1 đêm. Mã và ID hạng ổn định. Hai cấu hình được kiểm tra và lưu cùng nhau.
- Quy định hiệu lực được hiển thị trên giao diện. Tỷ lệ mới dùng cho báo giá/xác nhận đơn mới. Ngưỡng mới được dùng khi xét hạng sau hoàn tất lưu trú theo nghiệp vụ T36. Giá và khoản giảm của phiếu, đêm lưu trú đã chốt tiếp tục đọc bản chụp trong đơn.
- Hai quyền mới chỉ cấp quản trị viên. Middleware, Form Request và menu dùng cùng quyền. Thao tác tạo/sửa mã và đổi hạng ghi nhật ký trong cùng transaction.
- Đã chạy npm.cmd run build thành công, php artisan test đạt 52 test / 755 assertions. Các ca mới gồm tạo/sửa/lọc mã, giới hạn NULL và hữu hạn, mã trùng, ngày ngược/ngày không tồn tại, giảm quá 100%/0/quá độ chính xác, ngưỡng trùng hoặc sai, quyền khách/lễ tân trên các route, snapshot tỷ lệ và số tiền đêm cũ, rollback cấu hình khi nhật ký lỗi.
- Chrome thực tế ở 1440 px và 390 px đạt với trạng thái trống, có dữ liệu, lỗi nhập, tạo và sửa mã, bật/tắt, lưu rồi tải lại cấu hình VIP. Các lượt lưu chạy server cổng 8001 trên quanlykhachsan_test. Dữ liệu tạm đã dọn, cấu hình hạng thử đã khôi phục và server kiểm thử đã dừng.

File mới gồm app/Models/KhuyenMai.php, app/Models/HangThanhVien.php, app/Http/Requests/KhuyenMaiRequest.php, app/Http/Requests/HangThanhVienRequest.php, app/Http/Controllers/KhuyenMaiController.php, app/Http/Controllers/HangThanhVienController.php, resources/js/pages/QuanTri/KhuyenMai/DanhSach.jsx, resources/js/pages/QuanTri/KhuyenMai/BieuMau.jsx, resources/js/pages/QuanTri/HangThanhVien/DanhSach.jsx và tests/Feature/KhuyenMaiHangTest.php.

File tích hợp gồm config/phan_quyen.php, routes/web.php, app/Http/Middleware/HandleInertiaRequests.php, resources/js/layouts/NhanVienLayout.jsx, resources/js/nhatKy.js, docs/tasks/T11.md và docs/PROGRESS.md.

Mở /quan-tri/khuyen-mai và /quan-tri/hang-thanh-vien bằng tài khoản quản trị để kiểm tra. Phiếu T11 đã đạt đủ ba tiêu chí nghiệm thu.

### T12 03/12/2026

Trạng thái **Đạt**. Trang /phong và /phong/{id} đọc danh mục MySQL, hiển thị giá cơ bản tham khảo, bộ ảnh, mô tả, sức chứa, tiện nghi, điều khoản hủy hiện hành và giờ lưu trú theo Asia/Ho_Chi_Minh. Loại ngừng bán bị ẩn và trả 404 khi mở trực tiếp. Danh sách trống và ảnh thiếu/lỗi có thông báo. Liên kết Phòng nghỉ nằm trong đầu trang chung, gồm cả trang chủ.

Chọn giờ mặc định nhận từ 14:00 và trả trước 12:00 tại config/khach_san.php. Đây là cấu hình ứng dụng có thể điều chỉnh theo khách sạn.

File gồm config/khach_san.php, app/Http/Controllers/PhongCongKhaiController.php, resources/js/layouts/CongKhaiLayout.jsx, resources/js/pages/NguoiDung/LoaiPhong/{DanhSach,ChiTiet}.jsx, resources/js/components/DauTrang.jsx, resources/css/trang-chu.css, routes/web.php và tests/Feature/PhongCongKhaiTest.php.

Kiểm thử HTTP đạt danh sách, giá khớp DB, dữ liệu ảnh rỗng, giờ địa phương, chặn loại tắt bán và danh sách rỗng. Chrome tại 1440/390 px đạt xem danh sách, chuyển ảnh, đọc chính sách và quay lại danh sách.

Ngày 16/12/2026, chỉnh lưới thẻ phòng trong `DanhSach.jsx` và `trang-chu.css`. Bốn phòng hiển thị hai cột trên máy tính và một cột trên điện thoại. Thẻ có ảnh cùng tỷ lệ, giá mỗi đêm và nút xem chi tiết cùng khu vực. `npm.cmd run build` thành công. `php artisan test --filter='PhongCongKhaiTest|TimPhongTest'` đạt 2 ca với 133 kiểm chứng. Edge kiểm tra bố cục và liên kết chi tiết ở 390, 768 và 1900 px, cùng báo giá theo ngày, kết quả trống và URL phòng không tồn tại ở 320 px.

### T13 03/12/2026

Trạng thái **Đạt**. BaoGiaPhong::tinh nhận phong[] với loai_phong_id, ngay_nhan, ngay_tra, so_luong và so_khach tính cho mỗi phòng. Mã ưu đãi nhận qua ma_khuyen_mai. HTTP POST /bao-gia trả JSON báo giá để luồng tìm/đặt phòng tiếp tục sử dụng. Giá và hạng lấy từ DB cùng tài khoản phiên đăng nhập. Tính tiền bằng số nguyên đồng, tỷ lệ theo phần vạn, giảm hạng trước rồi giảm mã trên phần còn lại, làm tròn mỗi khoản của từng đêm. Dùng giá riêng nếu có, fallback giá cơ bản. Báo giá đọc dữ liệu, việc giữ chỗ/lượt mã thuộc giao dịch tạo phiếu ở các task sau.

Mã được xét theo ngày tạo báo giá tại Việt Nam, trạng thái và số lượt đã dùng trên đơn có hiệu lực. Đơn chờ cọc hết hạn được loại khỏi số giữ lượt. Kết quả gồm chi tiết đêm, số lượng phòng, tổng giá gốc, tổng giảm hạng, tổng giảm mã và số tiền cuối. Tổng tiền vượt khả năng biểu diễn số nguyên được báo lỗi.

File gồm app/Services/BaoGiaPhong.php, app/Services/PhieuDatHieuLuc.php, app/Http/Controllers/BaoGiaController.php, routes/web.php và tests/Feature/BaoGiaTest.php.

Các ca đạt gồm 1.000.000đ giảm VIP 5% rồi mã 10% còn 855.000đ, hai giá đêm làm tròn riêng, khách Thường và dữ liệu giả hạng từ trình duyệt, mã hết hạn/chưa hiệu lực, quá sức chứa, báo giá không sinh phiếu.

### T14 03/12/2026

Trạng thái **Đạt**. TonPhong::doc(typeId, from, to, excludeDetailIds) trả tồn theo đêm và số nhỏ nhất cả kỳ. Khoảng lưu trú nửa mở, đếm phòng hoạt động, gộp lịch bảo trì theo phòng phân biệt, loại đêm đã trả chỗ và phiếu hết hiệu lực. Tham số loại trừ chi tiết hỗ trợ thay thế phần đặt cũ.

GiaoDichTonPhong::chay(typeIds, closure) là điểm bắt đầu giao dịch ghi công suất, thiết lập READ COMMITTED cho giao dịch đó và khóa loại phòng tăng dần theo ID trước khi chạy closure. Caller bắt đầu giao dịch bằng điểm này để các luồng ghi dùng cùng thứ tự khóa. T15 sử dụng trực tiếp cơ chế này.

File gồm app/Services/TonPhong.php, app/Services/GiaoDichTonPhong.php, app/Services/PhieuDatHieuLuc.php và tests/Feature/TonPhongTest.php. Ca kiểm thử MySQL đạt 3 phòng trừ 1 bảo trì và 1 đặt còn 1, hai lịch cùng phòng chỉ trừ một, ngày trả không chiếm đêm kế tiếp, dọn phòng không trừ tồn tương lai, giữ chỗ hết hạn không chặn, phiếu hủy được loại, loại trừ phần đặt cũ và một đêm hết chỗ làm cả kỳ hết chỗ.

### T15 03/12/2026

Trạng thái **Đạt**. Quản trị có danh sách phòng theo tầng, thêm/sửa số phòng, tầng, loại và mở/ngừng phục vụ. Mỗi phòng có lịch bảo trì với lý do, ngày khóa/ngày mở lại, người phụ trách và trạng thái. Có chỉnh ngày mở lại để kết thúc sớm và hủy lịch. Tất cả thay đổi cùng khóa công suất T14, kiểm tra cả tổng chỗ cho đơn chưa xếp và số phòng đã gán. Thiếu chỗ hoặc đụng phòng của khách đang ở thì transaction hoàn tác và trả lỗi rõ ràng. Phòng đã được gán trong lịch sử giữ loại hiện tại để bảo toàn liên kết khóa ngoại. Nhật ký lưu nội dung trước/sau cùng thời điểm cho các thay đổi vòng đời phòng và bảo trì.

File gồm app/Models/Phong.php, app/Http/Requests/{PhongRequest,BaoTriRequest}.php, app/Http/Controllers/PhongController.php, app/Services/QuanLyPhong.php, resources/js/pages/QuanTri/Phong/{DanhSach,BieuMau,BaoTri}.jsx, config/phan_quyen.php, app/Http/Middleware/HandleInertiaRequests.php, resources/js/layouts/NhanVienLayout.jsx, resources/js/nhatKy.js, routes/web.php và tests/Feature/QuanLyPhongTest.php.

Nghiệm thu đạt số phòng trùng, lịch ngày ngược, tồn giảm khi bảo trì và phục hồi khi rút ngắn/hủy, chặn thiếu chỗ cho đơn chưa xếp, chặn phòng đã gán và ngừng phòng có khách, quyền truy cập. Ca đồng thời dùng hai tiến trình PHP/MySQL thật, giữ khóa ở tiến trình thứ nhất để tiến trình thứ hai phải chờ, kết quả đúng một lịch được nhận khi chỉ còn một chỗ.

Lượt nghiệm thu chung T12–T15 chạy npm.cmd run build thành công, php artisan test đạt **58 test / 845 assertions**, Pint các file PHP liên quan đạt. Chrome ở 1440/390 px đã thử lưu phòng, lỗi biểu mẫu, tạo/sửa/rút ngắn/hủy bảo trì và ngừng phục vụ. Dữ liệu thử chạy trên quanlykhachsan_test ở cổng HTTP 8001, đã dọn và dừng server thử. Một lệnh chuẩn bị QA bị bộ duyệt tự động chặn, đã thực hiện thành công bằng các bước tạo fixture và chạy server tách riêng.

### T16 03/12/2026

Trạng thái **Đạt**. Trang `/phong` có form ngày nhận/trả, số phòng, khách mỗi phòng, tiện nghi chính xác kể cả dấu, mã ưu đãi và khoảng **tổng tiền cho mọi phòng trong cả kỳ**. Kết quả dùng `TonPhong::doc` và `BaoGiaPhong::tinh` để hiển thị tồn cả kỳ, đủ/thiếu chỗ, số đêm, giá gốc, giảm hạng, giảm mã và tiền cuối. Chi tiết nhận cùng bộ lọc, hiển thị cùng báo giá và liên kết quay lại giữ điều kiện. Tìm lại chỉ đọc, không sinh phiếu hay giảm tồn. Tiện nghi được đối chiếu chính xác trên danh sách JSON đã ép kiểu của model, tương thích MariaDB hiện tại.

File: `app/Services/TimPhong.php`, `app/Http/Controllers/PhongCongKhaiController.php`, `resources/js/components/TomTatBaoGia.jsx`, `resources/js/pages/NguoiDung/LoaiPhong/{DanhSach,ChiTiet}.jsx`, `tests/Feature/TimPhongTest.php`, `docs/tasks/T16.md`, `docs/PROGRESS.md`. Đã chạy `php artisan test --filter=TimPhongTest` đạt 1 test / 94 assertions và `npm.cmd run build` đạt. Ca ngày bằng nhau trả lỗi, lọc tiện nghi có dấu, giá tổng đúng/không khớp, sức chứa 3 và 4 khách/phòng, ba phòng chỉ còn hai chỗ, tổng danh sách/chi tiết cùng tham số và tìm lặp đạt.

### T17 03/12/2026

Trạng thái **Đạt**. `TaoPhieuDatPhong::tao` là nghiệp vụ chung cho kênh trực tuyến và tại quầy. Mã `DP` 32 ký tự được cấp bằng `capMa()` cho từng lần gửi, là khóa duy nhất trong `phieu_dat_phong.ma`; phía HTTP của T18 giữ mã trong session. Dịch vụ kiểm tra vai trò/chủ sở hữu, danh sách khách của từng phòng, ngày và sức chứa. Transaction READ COMMITTED khóa các loại phòng theo ID và khóa mã ưu đãi, đọc lại báo giá, dấu vân tay báo giá và từng đêm tồn trước khi ghi một phiếu, từng phòng, giá và khoản giảm mỗi đêm, phiên bản chính sách. Nhật ký lưu hash nội dung yêu cầu để gửi lại cùng mã trả phiếu cũ, nội dung/khách/kênh khác bị từ chối. Phiếu trả tại khách sạn bắt đầu `da_xac_nhan`; cọc sandbox là task riêng.

File: `app/Services/TaoPhieuDatPhong.php`, `app/Services/BaoGiaPhong.php`, `tests/Feature/TaoPhieuDatPhongTest.php`, `docs/tasks/T17.md`, `docs/PROGRESS.md`. Đã chạy `php artisan test --filter=TaoPhieuDatPhongTest` đạt 3 test / 23 assertions. Kiểm thử 2 phòng × 2 đêm tạo 2 chi tiết và 4 đêm, giá/hạng/chính sách/khách lưu đúng, gửi lại không nhân đôi, sửa nội dung từ chối, giá đổi từ chối, lỗi tại bước ghi nhật ký rollback. Hai tiến trình PHP với hai kết nối MySQL chạy đồng thời tranh lượt mã cuối và phòng cuối, mỗi kịch bản chỉ một phiếu được tạo. Kênh tại quầy lấy hạng từ hồ sơ khách và ghi đúng nhân viên tạo.

### T18 03/12/2026

Trạng thái **Đạt**. Từ chi tiết phòng có thể vào `/dat-phong` với ngày, số phòng, số khách và mã ưu đãi đã chọn. Khách chưa đăng nhập được chuyển tới đăng nhập rồi trở về trang đặt. Form cho thêm/bỏ phòng và chọn loại, ngày, số người, tên từng khách theo từng phòng; số người ở hai phòng cùng loại có thể khác nhau. Nhập liên hệ, ghi chú, mã ưu đãi. Máy chủ kiểm tra báo giá và tồn trước màn xem lại. Màn xác nhận hiển thị từng phòng, từng đêm, giảm hạng/mã, điều khoản hiện hành, giờ nhận/trả và tổng. Chỉ có thanh toán tại khách sạn, phiếu vào trạng thái `da_xac_nhan` và chưa ghi nhận khoản thu.

Mã lần đặt và dữ liệu đã xem trước nằm trong session; POST xác nhận không đọc `tong_tien` hoặc `khach_hang_id` từ trình duyệt. Dịch vụ T17 kiểm tra lại giá, chính sách, mã và tồn dưới khóa; khi thay đổi, trả lỗi và bắt khách mở form xem trước lại. Phiếu thành công có URL `/dat-phong/{ma}`, chỉ chủ sở hữu được mở; tên khách và giá mỗi đêm đọc từ bản chốt trong CSDL. POST lặp lại với cùng session trả về cùng phiếu. Mã mới được cấp khi khách bắt đầu lần đặt mới.

File: `app/Http/Controllers/DatPhongOnlineController.php`, `app/Http/Controllers/TaiKhoanController.php`, `app/Services/{TaoPhieuDatPhong,TimPhong,BaoGiaPhong}.php`, `resources/js/pages/NguoiDung/DatPhong/{TaoMoi,XacNhan,ThanhCong}.jsx`, `resources/js/pages/NguoiDung/LoaiPhong/{DanhSach,ChiTiet}.jsx`, `routes/web.php`, `tests/Feature/DatPhongOnlineTest.php`, `docs/tasks/T18.md`, `docs/PROGRESS.md`. Kiểm thử HTTP đạt ca xem trước, tạo 2 phòng/4 đêm, tên khách khác nhau từng phòng, chống sửa chủ/tổng, chủ khác bị 404, gửi lại không nhân đôi, giá/tồn/chính sách thay đổi đều từ chối xác nhận cũ. Chrome thật 1440/390 px đi trọn luồng tìm→đăng nhập→xem trước→đặt→mở lại phiếu, trang kết quả rỗng và form lỗi; không có lỗi JavaScript, không tràn ngang sau khi ổn định phông chữ. Dữ liệu QA chỉ ở `quanlykhachsan_test`, đã xóa fixture và dừng server QA cổng 8001.

Lượt kiểm tra cuối T16–T18: `php artisan test` đạt **64 test / 1066 assertions**, `npm.cmd run build` và Pint cho các file PHP đã sửa đều đạt. Đã sửa liên kết từ kết quả tìm kiếm sang chi tiết khi hai ô giá để trống, tránh truyền giá trị `null` thành chuỗi trong URL. Việc khóa hạng thành viên và bản chính sách hiện hành khi chốt phiếu giữ đúng ưu đãi/điều khoản trong lúc quản trị viên cập nhật. `git diff --check` toàn repository báo một dấu cách cuối dòng ở `database/hotel_booking.sql` do thay đổi ngoài các task này; file SQL không được chỉnh trong T16–T18.

### Hiển thị phòng trên trang chủ · 03/12/2026

Trạng thái **Đạt** theo yêu cầu bổ sung. Trang `/` hiển thị tối đa 6 loại phòng đang mở bán, xếp giá cơ bản tăng dần, ngay dưới ảnh chính. Thẻ phòng gồm ảnh đại diện, tên, sức chứa, tiện nghi, giá tham khảo mỗi đêm và liên kết xem chi tiết. Có nút tới danh sách/tìm phòng; nút trên ảnh chính cuộn tới khu vực phòng nghỉ. Thẻ có hiệu ứng hover nhẹ và tắt chuyển động khi người dùng chọn giảm hiệu ứng. Tái sử dụng `AnhPhong` cho ảnh trống/lỗi.

File thay đổi: `routes/web.php`, `resources/js/pages/NguoiDung/TrangChu.jsx`, `resources/css/trang-chu.css`, `tests/Feature/ExampleTest.php`, `docs/PROGRESS.md`. `php artisan test --filter=ExampleTest` đạt 4 test / 56 assertions; `npm.cmd run build` và Pint hai file PHP đạt. Kiểm thử đảm bảo danh mục trống, chỉ hiện loại đang mở bán, giới hạn 6 và đúng thứ tự giá. Chrome tại 1440/390 px hiển thị dữ liệu hiện có, mở chi tiết đúng, không lỗi JavaScript hay tràn ngang. Dùng dữ liệu mô phỏng ở phản hồi trình duyệt để thử danh mục trống và ảnh tải lỗi; không sửa CSDL làm việc.

### Gọn thanh điều hướng công khai · 03/12/2026

Trạng thái **Đạt**. Bỏ liên kết “Phòng nghỉ” ở thanh đầu trang sau khi danh sách phòng đã hiển thị ngay trên trang chủ. Nút “Xem tất cả & tìm phòng” trong khu vực phòng tiếp tục mở danh sách `/phong`. File thay đổi: `resources/js/components/DauTrang.jsx`, `docs/PROGRESS.md`. Đã chạy build và kiểm tra điều hướng trên màn hình máy tính, điện thoại.

### T19 03/12/2026

Trạng thái **Đạt**. Trang `/dat-phong-cua-toi` lọc hồ sơ của tài khoản hiện tại, nhóm sắp tới/đang ở/hoàn tất/đã đóng và phân trang 10 phiếu. Mỗi phiếu hiển thị mã, trạng thái, kênh, loại/số phòng, ngày, giá gốc, hai khoản giảm và tổng từ `dem_luu_tru` đã chốt. Chi tiết `/dat-phong/{ma}` kiểm tra chủ sở hữu, hiện tên khách từng phòng, giá từng đêm, bản chính sách gắn phiếu, hạn giữ, tiền cọc/đã thu; chỉ hiện dịch vụ, giao dịch và hóa đơn khi có dữ liệu. Thanh điều hướng khách có liên kết lịch sử.

File: `app/Http/Controllers/{LichSuDatPhongController,DatPhongOnlineController}.php`, `resources/js/pages/NguoiDung/DatPhong/{LichSu,ThanhCong}.jsx`, `resources/js/components/DieuHuongTaiKhoan.jsx`, `routes/web.php`, `tests/Feature/DatPhongOnlineTest.php`, `docs/tasks/T19.md`, `docs/PROGRESS.md`. Đã chạy `php artisan test --filter=DatPhongOnlineTest` đạt 3 test / 195 assertions và Vite build đạt. Ca thử gồm rỗng, 12 phiếu/2 trang, nhóm hủy, 2 phòng, cọc/dịch vụ/hóa đơn, đổi giá cơ bản và hạng hiện tại không đổi tiền cũ; khách khác chỉ thấy danh sách rỗng và bị 404 khi đoán mã/ID.

### T20 03/12/2026

Trạng thái **Đạt**. Lễ tân và quản trị tra khách theo tên, email, điện thoại hoặc mã phiếu; hồ sơ trùng tên/số được giữ thành từng dòng riêng với ID. Có form tạo khách vãng lai không cần tài khoản, hồ sơ thể hiện hạng, liên hệ và lịch sử đặt; từ đó tạo phiếu `tai_quay` qua cùng dịch vụ báo giá, kiểm tra tồn, khóa công suất và chốt giá/chính sách như online. Mã yêu cầu giữ trong phiên; gửi lại cùng yêu cầu trả về phiếu cũ. Phiếu ghi `nguoi_tao_id` và nhật ký.

Khách có tài khoản nhận lại lịch sử vãng lai tại `/ho-so/nhan-phieu-tai-quay` bằng mật khẩu hiện tại, mã phiếu, số điện thoại và email khớp cả hồ sơ vãng lai, phiếu, tài khoản. Giao dịch chuyển toàn bộ phiếu của hồ sơ vãng lai sang hồ sơ tài khoản và ghi nhật ký. Hệ thống không tự ghép hồ sơ vì trùng số điện thoại. Hồ sơ vãng lai thiếu email hoặc dùng email khác chưa thể tự nhận bằng màn hình này; lễ tân cần xác minh bên ngoài trước khi xử lý theo quy trình riêng.

File chính: `app/Http/Controllers/{KhachTaiQuayController,DatPhongTaiQuayController,NhanPhieuTaiQuayController}.php`, `resources/js/pages/LeTan/{KhachHang,DatPhong}/`, `resources/js/pages/NguoiDung/DatPhong/NhanPhieuTaiQuay.jsx`, các form đặt dùng chung ở `resources/js/pages/NguoiDung/DatPhong/`, `resources/js/pages/NguoiDung/HoSo.jsx`, `resources/js/layouts/NhanVienLayout.jsx`, `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`, `tests/Feature/{DatPhongTaiQuayTest,NhanPhieuTaiQuayTest,TaoPhieuDatPhongTest}.php`, `docs/tasks/T20.md`, `docs/PROGRESS.md`.

Kiểm thử T20 đạt: khách mới tạo/tìm theo mã, gửi lại không nhân phiếu, khách VIP giữ chủ và giảm giá, khách thường bị chặn trang nhân viên, xác minh nhận phiếu sai mật khẩu/số/email không chuyển dữ liệu, hai kết nối online/tại quầy tranh phòng cuối chỉ một đơn thành công. Toàn bộ `php artisan test` đạt **70 test / 1311 assertions**; `npm.cmd run build` và Pint các file PHP liên quan đạt. Chrome tại 1440/390 px kiểm tra đăng nhập, tra khách VIP, hồ sơ, form đặt quầy, lỗi nhập liệu, trang lịch sử và form nhận phiếu; không lỗi JavaScript hay tràn ngang. Lượt kiểm tra trình duyệt trên dữ liệu demo chỉ đọc và gửi form rỗng; các giao dịch tạo phiếu/ghép hồ sơ đã thử tự động trên `quanlykhachsan_test`.

### Bổ sung xóa có điều kiện và menu thao tác · 04/12/2026

Trạng thái **Đạt** theo kế hoạch người dùng duyệt. Quản trị viên có quyền `xoa_danh_muc` để xóa loại phòng chưa có phòng/giá riêng/chi tiết đặt, mã giảm giá chưa dùng, khách vãng lai chưa liên kết và chưa có phiếu. Xóa phòng dùng khóa loại phòng chung với tạo đơn, chặn lịch sử xếp khách/công việc, kiểm tra lại công suất sau xóa và rollback nếu thiếu chỗ cho đơn chưa xếp phòng. Gỡ giá riêng theo loại và ngày đưa báo giá mới về giá cơ bản. Giá trong đêm đã chốt giữ nguyên. Các thao tác ghi nhật ký cùng giao dịch. Gửi lại yêu cầu đã xóa không ghi thêm nhật ký.

Menu ba chấm dùng chung ở loại phòng, phòng, mã giảm giá, nhân viên và hồ sơ khách. Giá theo ngày có nút Gỡ giá riêng. Menu portal tránh bị bảng cắt, đặt theo vị trí nút và đổi hướng khi sát mép, đóng bằng Esc/click ngoài, hỗ trợ phím mũi tên/Home/End và focus. Hộp xác nhận dùng dialog có giữ focus, chọn Quay lại mặc định, khóa nút lúc gửi và hiện lỗi máy chủ. Mục bị chặn có giải thích. Màn hình nhân viên có liên kết chỉnh sửa hiện có. Hồ sơ khách chỉ hiện thao tác xóa cho quản trị viên.

File backend thay đổi gồm `app/Services/{XoaDanhMuc,QuanLyPhong}.php`, `app/Http/Controllers/{XoaDanhMucController,LoaiPhongController,PhongController,KhuyenMaiController,KhachTaiQuayController}.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `config/phan_quyen.php`, `routes/web.php`. Giao diện gồm `resources/js/components/ThaoTac.jsx`, `resources/css/thao-tac.css`, `resources/js/pages/QuanTri/{LoaiPhong,Phong,KhuyenMai,NhanVien,GiaPhong}/DanhSach.jsx`, `resources/js/pages/LeTan/KhachHang/ChiTiet.jsx`, `resources/js/nhatKy.js`. Kiểm thử gồm `tests/Feature/{XoaDanhMucTest,QuanLyPhongTest}.php`.

`php artisan test` đạt 73 test / 1361 assertions. Sau đó bổ sung ca chặn khách liên kết tài khoản và chạy riêng `XoaDanhMucTest` đạt 2 test / 44 assertions. Vite build và Pint đạt. Chrome 1440/390 px đạt mở menu, điều khiển bàn phím, đóng/hủy xác nhận, chặn mục đã dùng, xác nhận xóa loại chưa dùng, gỡ giá riêng, danh sách trống và lỗi từ máy chủ khi dữ liệu thay đổi sau khi tải trang. Các trang liên quan không lỗi JavaScript hoặc tràn ngang. Dữ liệu QA và giao dịch thử chỉ ở `quanlykhachsan_test`, đã dọn fixture và dừng server QA 8001. Đã khởi động MySQL XAMPP tại cổng 3306 để kiểm thử. Không có thay đổi cấu trúc CSDL.

### T21 04/12/2026

Trạng thái **Đạt**. Khách đặt online có thể chọn xác nhận và trả tại khách sạn hoặc giữ chỗ chờ cọc. Lựa chọn chờ cọc tạo phiếu `cho_xu_ly` với `han_giu_cho` sau 15 phút theo `config/khach_san.php`. Trang xác nhận hiển thị cọc dự kiến 30% tiền phòng do Laravel tính bằng số nguyên đồng. Trang chi tiết và lịch sử hiển thị hạn theo giờ Việt Nam. Cổng thanh toán online thuộc T23, màn hình hiện báo rõ cổng đang được kết nối và phiếu thử sẽ tự hết hạn nếu chưa có cọc.

Lệnh `php artisan dat-phong:het-han` quét phiếu chờ cọc đến hạn. Dịch vụ khóa loại phòng theo thứ tự rồi khóa phiếu, đọc lại trạng thái và hạn trong giao dịch. Khi hết hạn, phiếu thành `het_han`, đêm chưa ở thành `da_tra_cho`, bỏ số phòng gán và ghi nhật ký. Quy tắc tồn và lượt mã đã dùng `PhieuDatHieuLuc`, nên phiếu chờ còn hạn giữ chỗ/lượt mã, phiếu hết hạn trả lại chỗ/lượt mã. Lệnh lặp không tạo thêm thay đổi. `GiuChoCoHan::xacNhanCoc` là điểm vào nội bộ để T23 xác nhận sau khi đối soát cọc, dùng cùng thứ tự khóa để tránh xác nhận đồng thời với hết hạn. Lịch `routes/console.php` chạy mỗi phút. Demo dùng `php artisan schedule:work` để chạy lịch hoặc gọi thủ công `php artisan dat-phong:het-han`.

File thay đổi: `config/khach_san.php`, `app/Services/{TaoPhieuDatPhong,GiuChoCoHan}.php`, `app/Console/Commands/XuLyGiuChoQuaHan.php`, `routes/console.php`, `app/Http/Controllers/{DatPhongOnlineController,LichSuDatPhongController}.php`, `resources/js/pages/NguoiDung/DatPhong/{XacNhan,ThanhCong,LichSu}.jsx`, `resources/js/nhatKy.js`, `tests/Feature/{TaoPhieuDatPhongTest,DatPhongOnlineTest}.php`, `docs/tasks/T21.md`, `docs/PROGRESS.md`.

Kiểm thử MySQL thật đạt trước hạn 14 phút còn giữ, đúng hạn 15 phút giải phóng, lượt mã được dùng lại, gọi lệnh hai lần chỉ một nhật ký, xác nhận trước hạn không bị lệnh hết hạn thu hồi, hai kết nối tranh khóa chỉ một chuyển trạng thái. HTTP kiểm tra khách chọn chờ cọc, số cọc và gửi lại không sinh thêm phiếu. `php artisan test --compact` đạt **77 test / 1422 assertions**. `npm.cmd run build`, Pint và `php artisan schedule:list` đạt. Chrome 1440/390 px kiểm tra lựa chọn chờ cọc trong trang xác nhận, số cọc, không lỗi JavaScript và không tràn ngang. Dữ liệu thử cũ `WEB18` không có đơn liên quan được dọn khỏi `quanlykhachsan_test` để chạy bộ test. Database làm việc không bị xóa hoặc thay đổi trong kiểm thử này.

### T22 23/12/2026

**Đạt.** Khi thu tiền mặt, lễ tân xác nhận đã nhận đủ tiền. Máy chủ tự cấp mã phiếu thu theo ID giao dịch (ví dụ `PT000028`) và ghi cùng mã vào nhật ký. Chuyển khoản vẫn cần mã giao dịch ngân hàng duy nhất. Đổi phương thức hoặc sửa thông tin thu sẽ bỏ tích xác nhận. Giữ nguyên chứng từ cũ, luồng hoàn và VNPAY.

Giao diện cảnh báo nếu nhập vượt số còn thu và ẩn biểu mẫu khi đã thu đủ. Máy chủ khóa phiếu rồi tính lại số còn thu từ tổng hóa đơn hoặc từ tiền phòng còn hiệu lực sau giảm, dịch vụ đã phục vụ và phí đã chốt, trừ thu ròng. Gửi lại một yêu cầu đã thành công giữ nguyên giao dịch và mã phiếu thu.

Đã sửa `app/Http/Controllers/SoThuTaiQuayController.php`, `app/Services/SoThuTaiQuay.php`, `resources/js/pages/LeTan/SoThu/ChiTiet.jsx`, `tests/Feature/SoThuTaiQuayTest.php`, `tests/Feature/T35T38Test.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 250 ca với 4.486 kiểm chứng trên MySQL thử nghiệm, gồm thu ròng sau hoàn, chống ghi trùng, chặn hoàn vượt khi chạy đồng thời, phân quyền, mã ngân hàng và hạn mức trước/sau hóa đơn. `npm.cmd run build`, `vendor/bin/pint.bat --test` trên bốn tệp PHP và `git diff --check` đạt. Chrome qua Playwright ở 1440 và 390 px đã thử sổ trống, cọc chuyển khoản 382.500 ₫, chặn nhập 9.725.000 ₫, thu tiền mặt 972.500 ₫ và kiểm tra lịch sử khi đã thu đủ. Không có lỗi JavaScript hoặc tràn ngang. Đã dọn dữ liệu và công cụ thử tạm.

### T22 04/12/2026

Trạng thái **Đạt**. Thêm sổ thu từng phiếu tại `/le-tan/so-thu/{phieu}`, truy cập từ hồ sơ khách. Lễ tân/quản trị viên ghi cọc hoặc thu thêm bằng tiền mặt/chuyển khoản sau khi xác nhận đã nhận tiền và đối chiếu mã biên nhận/tham chiếu. Mã yêu cầu duy nhất; gửi lại cùng nội dung trả giao dịch cũ, nội dung khác bị chặn. Giao dịch thành công giữ nguyên, không có thao tác sửa/xóa. Tổng thu ròng tính riêng cọc + thanh toán − hoàn thành công; yêu cầu hoàn đang chờ không trừ tiền.

Lễ tân/quản trị viên đề nghị hoàn theo khoản thu gốc cùng phiếu, cùng phương thức. Khóa phiếu rồi khóa khoản thu gốc trước khi tính tổng hoàn thành công hoặc đang chờ, nên hai yêu cầu đồng thời không vượt khoản gốc. Chỉ quản trị viên duyệt/từ chối. Khi duyệt phải xác nhận đã hoàn và ghi mã chứng từ mới; mã trùng bị chặn. Từ chối giải phóng hạn mức có thể đề nghị lại. Lý do đề nghị, quyết định và chứng từ được ghi nhật ký cùng transaction. Khoản qua cổng thanh toán chỉ xử lý qua API sandbox trong T23; phiếu chờ cọc online không nhận thu tại quầy để tránh xung đột với hạn giữ chỗ.

File thay đổi: `app/Services/SoThuTaiQuay.php`, `app/Http/Controllers/SoThuTaiQuayController.php`, `routes/web.php`, `app/Http/Controllers/KhachTaiQuayController.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/pages/LeTan/KhachHang/ChiTiet.jsx`, `resources/js/pages/LeTan/SoThu/ChiTiet.jsx`, `tests/Feature/SoThuTaiQuayTest.php`, `docs/tasks/T22.md`, `docs/PROGRESS.md`.

Kiểm thử `php artisan test --filter=SoThuTaiQuayTest --compact` đạt **4 test / 62 assertions**, gồm 300.000 + 200.000 − 100.000 = 400.000, tiền âm, khác phiếu, gửi lại cùng mã, lý do thay đổi, chứng từ thiếu/trùng, quyền lễ tân và tranh hoàn giữa hai kết nối MySQL. Toàn bộ `php artisan test --compact` đạt **81 test / 1484 assertions**. `npm.cmd run build`, `vendor/bin/pint --test` và `php artisan route:list --path=le-tan/so-thu` đạt. Chrome headless 1440/390 px trên database test kiểm tra trạng thái có giao dịch, rỗng và lỗi nhập; không tràn ngang, lỗi form hiện bằng tiếng Việt. Fixture thử đã xóa khỏi database test. QA Chrome tạo năm ảnh trong `storage/app`; hệ thống duyệt lệnh tự động từ chối xóa file ảnh và hồ sơ Chrome tạm nên các ảnh QA và hồ sơ tạm chưa được dọn.

### Bổ sung T18 · Nút đặt phòng từ chi tiết loại phòng 04/12/2026

Trang `/phong/{loaiPhong}` nay hiện nút **Đặt phòng này** cả khi khách mở trực tiếp và chưa tìm theo ngày. Nút dẫn tới `/dat-phong` với loại phòng được chọn sẵn; nếu đã tìm theo ngày thì giữ ngày nhận/trả, số phòng, số khách và mã ưu đãi. Khi bộ lọc đã chọn không còn chỗ, trang giải thích cần đổi ngày/điều kiện thay vì dẫn vào luồng đặt không hợp lệ. Form đặt phòng không âm thầm chọn loại khác nếu loại được truyền bằng URL đã ngừng mở bán hoặc không tồn tại.

File thay đổi: `resources/js/pages/NguoiDung/LoaiPhong/ChiTiet.jsx`, `app/Http/Controllers/DatPhongOnlineController.php`, `docs/PROGRESS.md`. Đã chạy `npm.cmd run build` đạt, `php artisan test --filter=DatPhongOnlineTest --compact` đạt **4 test / 228 assertions**, Pint cho controller đạt. Không phát sinh thay đổi CSDL.

### T23 04/12/2026

Trạng thái **Đang làm**: đã triển khai luồng VNPAY Sandbox theo [hướng dẫn cấu hình](VNPAY_SANDBOX.md), nhưng chưa có `VNPAY_TMN_CODE` và `VNPAY_HASH_SECRET` của nhóm nên chưa chạy được giao dịch thật qua sandbox. Khi thiếu cấu hình, lựa chọn cọc online bị ẩn và máy chủ chặn yêu cầu chọn cọc. Khách có phiếu chờ cọc được chuyển sang VNPAY bằng Inertia location. Return URL chỉ chuyển về trang chi tiết; chỉ IPN hợp lệ được ghi nhận. Giao dịch thất bại có thể thử lại. IPN trùng không tạo thêm tiền; cọc đến muộn/đến lần hai ghi nhận tiền, tạo yêu cầu hoàn đang chờ và không xác nhận lại phòng. Cần đối soát và xử lý hoàn qua cổng khi có tài khoản sandbox.

File thay đổi: `.env.example`, `config/vnpay.php`, `app/Services/VnPaySandbox.php`, `app/Http/Controllers/CocVnPayController.php`, `app/Http/Controllers/DatPhongOnlineController.php`, `resources/js/pages/NguoiDung/DatPhong/{XacNhan,ThanhCong}.jsx`, `routes/web.php`, `tests/Feature/DatPhongOnlineTest.php`, `docs/VNPAY_SANDBOX.md`, `docs/tasks/T23.md`, `docs/PROGRESS.md`. `php artisan test --compact` đạt **83 test / 1510 assertions** với callback ký giả lập trên MySQL test, gồm thất bại/thử lại/thành công/trùng/chữ ký sai/sai tiền/Return URL/cọc đến sau cọc thành công và cọc đến sau hạn. `npm.cmd run build`, Pint và `git diff --check` đạt. Chưa thể nghiệm thu ca một lượt thật qua sandbox nên chưa đánh dấu T23 Đạt.

### T24 04/12/2026

Trạng thái **Đang làm**. Khách gửi yêu cầu đổi ngày hoặc hủy cho toàn đơn/một phòng từ chi tiết đặt phòng, xem danh sách yêu cầu và trạng thái. Máy chủ kiểm tra chủ đơn, loại phòng thuộc phiếu, trạng thái trước nhận phòng, ngày hợp lệ, khóa phiếu và chặn yêu cầu chờ xung đột. Gửi yêu cầu chỉ thêm dòng `yeu_cau_doi_huy` và nhật ký trong transaction, chưa thay đêm, giá, tiền hoặc lịch. Phí hủy ước tính theo phiên bản chính sách gắn đơn và thời điểm gửi ở múi giờ khách sạn được lưu trong nhật ký để khách xem lại.

File thay đổi: `app/Http/Requests/DoiHuyRequest.php`, `app/Services/GuiYeuCauDoiHuy.php`, `app/Http/Controllers/YeuCauDoiHuyController.php`, `app/Http/Controllers/DatPhongOnlineController.php`, `resources/js/pages/NguoiDung/DatPhong/{YeuCauDoiHuy,ThanhCong}.jsx`, `routes/web.php`, `tests/Feature/DatPhongOnlineTest.php`, `docs/tasks/T24.md`, `docs/PROGRESS.md`. `php artisan test --compact` đạt **85 test / 1558 assertions**; ca T24 kiểm tra một phòng trong đơn hai phòng, không đổi đêm/tiền, chặn trùng, sai ngày, chi tiết của đơn khác và đơn đã hoàn tất; phí muộn ước tính 600.000đ lúc 14:01 giờ Việt Nam được lưu đúng. `npm.cmd run build` đạt; Pint đã sửa định dạng controller và test. Chưa kiểm tra trực quan màn hình ở desktop/điện thoại với dữ liệu, rỗng và lỗi nên chưa đánh dấu Đạt.

### T24A 06/12/2026

Ngày 20/12/2026, bổ sung nhãn màu cho tám trạng thái trong cột Kênh · trạng thái ở `LeTan/DonDatPhong/DanhSach.jsx` và `quan-tri.css`. Đã chạy `npm.cmd run build` và `php artisan test --compact --filter=QuanLyDonDatPhongTest` (3 ca đạt, 317 kiểm chứng). Trên Edge ở 390 và 1440 px, tám mẫu nhãn có độ tương phản chữ/nền thấp nhất 6,25:1 ở chế độ sáng và 7,15:1 ở chế độ tối. Đã kiểm tra danh sách có đơn, danh sách trống và lỗi khoảng ngày.

Trạng thái **Đang làm**. Đã thêm trang `/le-tan/don-dat-phong` cho lễ tân và quản trị viên xem chung đơn online/tại quầy, tìm mã/tên/số, lọc kênh/trạng thái/ngày nhận/yêu cầu chờ và phân trang. Chi tiết hiển thị từng phòng, giá từng đêm, tiền đã thu ròng sau hoàn, yêu cầu đổi/hủy, chính sách, hóa đơn và liên kết hồ sơ khách/sổ thu. Mã đơn trong hồ sơ khách mở chi tiết mới. Các trang chỉ đọc; quyền được kiểm tra trên route bằng `can:cap_nhat_don_phong`.

File thay đổi: `app/Http/Controllers/QuanLyDonDatPhongController.php`, `routes/web.php`, `resources/js/layouts/NhanVienLayout.jsx`, `resources/js/pages/LeTan/DonDatPhong/{DanhSach,ChiTiet}.jsx`, `resources/js/pages/LeTan/KhachHang/ChiTiet.jsx`, `tests/Feature/QuanLyDonDatPhongTest.php`, `docs/tasks/T24A.md`, `docs/PROGRESS.md`. Test mới kiểm tra cả hai vai trò, khách bị chặn, hai kênh, đơn hai phòng không nhân tiền, hoàn tiền, lọc yêu cầu chờ, chi tiết và URL sai. `php artisan test --filter=QuanLyDonDatPhongTest` đạt **1 test / 99 assertions**; toàn bộ `php artisan test` đạt **86 test / 1657 assertions**; `npm.cmd run build`, `php -l`, `php artisan route:list --path=le-tan/don-dat-phong` và Pint đạt. Chưa kiểm tra trực quan trên trình duyệt ở desktop/điện thoại với dữ liệu, trống và lỗi nên chưa đánh dấu Đạt.

### T25–T29 06/12/2026

**T25 · Đạt.** Lễ tân mở yêu cầu trong trang đơn, xem báo giá mới và duyệt/từ chối. Khách có trang xác nhận báo giá riêng, chỉ chủ đơn truy cập được. Máy chủ tính đêm chung theo giá đã chốt, đêm mới theo giá hiện hành và tỷ lệ VIP/mã của lúc đặt; khách đồng ý theo mã báo giá lưu trong nhật ký. Khi duyệt, khóa loại phòng/đơn/yêu cầu, kiểm lại tồn và mã báo giá; xóa đêm cũ không còn trong kỳ sau khi lưu snapshot vào nhật ký. Test gồm hết chỗ, đổi giá, chưa đồng ý, từ chối có lý do, giữ giá đêm chung và hai nhân viên duyệt đồng thời.

**T26 · Đạt.** Duyệt hủy một phòng giữ phòng còn lại; hủy hết mới chuyển đơn sang `da_huy` và trả lượt mã. Phí được lấy từ snapshot thời điểm khách gửi yêu cầu; test tại 13:59/14:00 trước giờ nhận 24 tiếng cho phí 0/300.000đ. Đêm hủy được trả chỗ, khoản phí và căn cứ lưu nhật ký theo ID yêu cầu. Tiền có thể cần hoàn tính sau khi trừ phòng còn hiệu lực và các phí đã chốt; không tạo giao dịch hoàn thành công tự động. Không đến chỉ áp dụng sau 10 giờ tính từ 14:00 của ngày nhận muộn nhất trong đơn, khi chưa phòng nào nhận khách. Trường hợp không đến giữ lượt mã đã dùng. Test lặp, đã nhận phòng, hoàn tiền và trả lượt mã đạt.

**T27 · Đang làm.** Sự kiện email xác nhận/hủy được ghi cùng giao dịch trong `nhat_ky_thao_tac`; lệnh `php artisan dat-phong:gui-email` hoặc lịch mỗi phút gửi sau commit và thử lại lỗi. Mail fake kiểm tra nội dung mã, ngày, tiền, link; rollback không tạo mail; tạo đơn gửi lại/cọc xác nhận trùng không tạo thêm sự kiện; lỗi mail ghi log và thử lại thành công. Hướng dẫn chạy local ở [EMAIL_DEMO.md](EMAIL_DEMO.md). Chưa có thông tin VNPAY Sandbox của nhóm để xác minh bằng một giao dịch cọc thật; T23 vẫn Đang làm. Khi máy chủ dừng sau khi mail được nhận nhưng trước khi ghi kết quả, có thể gửi trùng khi thử lại; giới hạn này đã ghi trong tài liệu.

**T28 · Đạt.** `/le-tan/bang-phong` hiển thị khách đến/đi theo từng chi tiết và ngày Việt Nam, kể cả phòng chưa xếp; tìm mã/tên/số, phân trang, sơ đồ theo tầng, phân biệt lưu trú, vệ sinh và bảo trì đúng ngày. Test đơn hai phòng có ngày trả khác nhau và lịch bảo trì tương lai đạt.

**T29 · Đạt.** Trang từng phòng đặt cho xếp phòng vật lý sạch, đúng loại, không bảo trì/trùng đêm trên toàn kỳ; ghi tên người ở. Nhận phòng từ giờ chuẩn ghi thời điểm một lần và chuyển đơn sang `dang_luu_tru` khi nhận phòng đầu tiên. Kiểm tra cạnh tranh hai kết nối cùng xếp một phòng chỉ một thành công; nhận một phòng trong đơn hai phòng không chạm phòng còn lại. Nút nhận chỉ hiện khi phòng đã xếp và đủ điều kiện lúc xem.

File thêm: `app/Services/{XuLyDoiNgay,XuLyHuyDon,EmailDatPhong,NhanPhongTaiQuay}.php`, `app/Http/Controllers/{XuLyYeuCau,KhongDen,BangLeTan,NhanPhong}Controller.php`, `app/Console/Commands/GuiEmailDatPhong.php`, `app/Mail/ThongBaoDatPhong.php`, `resources/views/emails/dat-phong.blade.php`, `resources/js/pages/LeTan/{BangPhong,DonDatPhong/YeuCau,DonDatPhong/NhanPhong}.jsx`, `resources/js/pages/NguoiDung/DatPhong/BaoGiaDoiNgay.jsx`, `tests/Feature/XuLyYeuCauTest.php`, `docs/EMAIL_DEMO.md`. Tích hợp sửa `app/Services/{TaoPhieuDatPhong,GiuChoCoHan,PhieuDatHieuLuc}.php`, `app/Http/Controllers/{DatPhongOnline,QuanLyDonDatPhong}Controller.php`, `config/khach_san.php`, `routes/{web,console}.php`, `resources/js/{layouts/NhanVienLayout.jsx,pages/LeTan/DonDatPhong/ChiTiet.jsx,pages/NguoiDung/DatPhong/{ThanhCong,YeuCauDoiHuy}.jsx}`, `resources/css/trang-chu.css`, các test đặt online/tại quầy và `docs/tasks/T25.md` đến `T29.md`.

`php artisan test --compact` đạt **101 test / 1798 assertions** sau khi dọn fixture QA khỏi `mysql_test`; Pint, Vite build và `git diff --check` đạt. Edge headless ở 1440/390 px mở bảng lễ tân, danh sách đơn có dữ liệu/trống, chi tiết, trang yêu cầu đổi/hủy, xếp phòng và báo giá khách bằng fixture riêng trong DB test; không lỗi JavaScript hoặc tràn ngang. Đã xem ảnh chụp màn hình, sửa mã đơn dài trên mobile bằng `overflow-wrap`. Fixture QA chỉ dùng DB test và đã dọn. Không chạy lệnh xóa dữ liệu trên DB làm việc.

### Sửa lỗi duyệt yêu cầu hủy 06/12/2026

Trang "LeTan/DonDatPhong/YeuCau.jsx" khóa nút Duyệt của yêu cầu hủy vì biểu thức so sánh "baoGia?.chenh_lech !== 0" trả true khi không có báo giá đổi ngày. Đã giới hạn điều kiện chờ khách đồng ý cho yêu cầu có báo giá. Nút duyệt hủy hoạt động; duyệt đổi ngày có chênh lệch vẫn cần khách đồng ý. File sửa: "resources/js/pages/LeTan/DonDatPhong/YeuCau.jsx". Kiểm tra: "npm.cmd run build" đạt; "php artisan test --filter=XuLyYeuCauTest --compact" đạt 15 test / 137 assertions; kiểm tra biểu thức JS cho hủy, đổi có/không chênh lệch và từ chối đạt. Chưa thao tác duyệt thật trên đơn của người dùng.

### Sửa xung đột yêu cầu hủy và Không đến 06/12/2026

Đơn ở trạng thái `khong_den` không còn cho duyệt hủy; trang yêu cầu hiện lý do và chỉ cho từ chối yêu cầu tồn đọng. Đánh dấu Không đến bị chặn trên máy chủ khi còn yêu cầu đổi/hủy đang chờ; nút tương ứng cũng ẩn ở trang đơn. Yêu cầu hủy được gửi trước giờ nhận vẫn có thể duyệt sau giờ nhận nếu đơn còn xác nhận và phòng chưa nhận khách, dùng thời điểm gửi để xét điều kiện và phí. Không tự đảo trạng thái hoặc phí của đơn đã đánh dấu Không đến trước bản sửa này. File sửa: `app/Services/XuLyHuyDon.php`, `app/Http/Controllers/{QuanLyDonDatPhong,XuLyYeuCau}Controller.php`, `resources/js/pages/LeTan/DonDatPhong/YeuCau.jsx`, `tests/Feature/XuLyYeuCauTest.php`, `docs/PROGRESS.md`. Kiểm tra: 17 test liên quan / 157 assertions; toàn bộ 103 test / 1818 assertions, Pint và Vite build đạt.

### T26 22/12/2026

Khi khách không đến, khách sạn chỉ giữ phần cọc đã thu của phòng đó. Đơn chưa thu cọc có phí 0 đồng. Đơn nhiều phòng phân bổ cọc theo giá phòng sau giảm, giới hạn theo số cọc còn lại sau các phí đã chốt và khoản hoàn thành công hoặc chờ xử lý. Lễ tân xem trước phí cả đơn hoặc từng phòng. Trường hợp khách chủ động báo hủy áp dụng chính sách hủy của đơn.

Đơn cũ chưa lập hóa đơn được tính lại phí khi xem, ghi nhật ký điều chỉnh khi lập hóa đơn nếu số tiền thay đổi. Theo xác nhận của người dùng, đã điều chỉnh riêng hóa đơn HD0000000021 trong một giao dịch MySQL. Sự kiện 270 lưu phí cũ 850.000 đồng và phí mới 255.000 đồng, tham chiếu sự kiện 260. Đơn đã thu 255.000 đồng, còn thu 0 đồng. Báo cáo ngày 01–22/12/2026 ghi nhận tổng doanh thu 6.689.500 đồng.

Đã sửa `app/Services/{PhiHuyVaKhongDen,XuLyHuyDon,QuyetToanHoaDon,NhatKyThaoTac}.php`, `app/Http/Controllers/{QuanLyDonDatPhong,DatPhongOnline,SoThuTaiQuay}Controller.php`, `resources/js/nhatKy.js`, `resources/js/pages/LeTan/{DonDatPhong,SoThu}/ChiTiet.jsx`, `resources/js/pages/NguoiDung/DatPhong/{XacNhan,ThanhCong}.jsx`, `tests/Feature/XuLyYeuCauTest.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 166 ca với 3.195 kiểm chứng trên MySQL thử nghiệm. Các ca bao gồm hủy trước và sát hạn, hoàn tiền, khách đã nhận phòng, xử lý lặp, cọc trả qua cổng, đơn nhiều phòng, phí cũ và chặn thu thêm 595.000 đồng. `npm.cmd run build` và `git diff --check` đạt. Playwright với Chrome 1440 và 390 px đã kiểm tra xác nhận đặt phòng, đơn có và chưa có cọc, xử lý trùng ở hai thẻ, Sổ thu, hóa đơn và nhật ký. `vendor/bin/pint.bat --test` còn báo các nhóm lỗi định dạng đã có ở ba controller, XuLyHuyDon và XuLyYeuCauTest khi so với HEAD.

### T30–T34 06/12/2026

**T30 · Đang làm.** Trang quản lý từng phòng đang ở có thao tác chuyển sang phòng sạch cùng loại từ hôm nay. Máy chủ khóa loại phòng, kiểm tra phòng đích cho toàn bộ đêm còn lại và bảo trì, cập nhật nguyên tử số phòng từng đêm, ghi lý do và thời điểm. Phòng cũ chuyển cần dọn và có tối đa một việc dọn đang mở. Gửi lại cùng phòng không đổi đêm cũ hoặc sinh thêm việc. Đã kiểm tra phòng đích bận.

**T31 · Đang làm.** Lễ tân xem giá các đêm thêm rồi xác nhận. Mã báo giá được kiểm lại trong giao dịch; giữ nguyên giá đêm cũ và tỷ lệ ưu đãi lúc đặt. Kiểm lại tồn loại phòng, lịch phòng vật lý và bảo trì trước khi thêm đêm. Gửi lại cùng ngày trả không thêm đêm; hết chỗ giữ nguyên ngày và giá cũ. Nếu phòng hiện tại không thể giữ, trang báo cần bố trí phòng khác.

**T32 · Đang làm.** Quản trị viên có trang danh mục dịch vụ để thêm, sửa tên/đơn vị/giá và ngừng bán; giá âm hoặc thiếu đơn vị bị chặn. Chỉ dịch vụ đang bán vào form đặt mới; phiếu dịch vụ giữ đơn giá đã chốt. Lễ tân không có quyền sửa danh mục.

**T33 · Đang làm.** Khách chọn dịch vụ theo từng phòng khi đặt; báo giá hiển thị tiền phòng, tiền dịch vụ dự kiến và tổng nếu phục vụ hết. Phiếu dịch vụ được tạo cùng transaction của đơn, giữ tên/giá và trạng thái chờ. Lễ tân thêm dịch vụ trong kỳ ở, xác nhận phục vụ hoặc hủy từng phiếu; mã thao tác chống gửi trùng. Chỉ phiếu đã phục vụ tính vào tiền dịch vụ thực tế; hủy đơn hoặc đánh dấu Không đến tự hủy dịch vụ chờ và không thể xác nhận phục vụ về sau. Kiểm thử đơn hai phòng có số lượng riêng, giá danh mục thay đổi không sửa phiếu cũ, ngừng bán làm lần đặt mới thất bại không tạo đơn dở.

**T34 · Đang làm.** Trước khi trả phòng, mọi dịch vụ chờ phải được xử lý. Trả từng phòng chốt đêm đã ở, giải phóng đêm thừa, ghi giờ trả, đánh dấu phòng cần dọn và tạo một việc dọn. Đơn hai phòng giữ trạng thái đang lưu trú khi phòng đầu trả; phòng cuối trả chuyển hoàn tất. Gửi lại không nhân việc dọn hoặc đổi giờ trả. Bước quyết toán/hóa đơn là T35.

File thêm: `app/Services/{ChuyenPhongLuuTru,GiaHanLuuTru,DichVuLuuTru,TraPhongLuuTru}.php`, `app/Http/Controllers/{VanHanhLuuTru,DichVu,PhieuDichVu,TraPhong}Controller.php`, `resources/js/pages/QuanTri/DichVu/DanhSach.jsx`. File sửa: `app/Services/TaoPhieuDatPhong.php`, `app/Http/Controllers/{DatPhongOnline,DatPhongTaiQuay,NhanPhong}Controller.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `config/phan_quyen.php`, `routes/web.php`, `resources/js/layouts/NhanVienLayout.jsx`, `resources/js/pages/{LeTan/DonDatPhong/{NhanPhong,ChiTiet},NguoiDung/DatPhong/{TaoMoi,XacNhan,ThanhCong}}.jsx`, `tests/Feature/{TaoPhieuDatPhong,XuLyYeuCau}Test.php`, `docs/tasks/T30.md` đến `T34.md`, `docs/PROGRESS.md`.

`php artisan test --compact`: **109 test / 1881 assertions**; `npm.cmd run build` và `vendor/bin/pint --dirty` đạt. `vendor/bin/pint --test` trên toàn repo còn báo line ending ở `config/database.php` (file không thuộc task, không thay đổi); không sửa file này. Các route nghiệp vụ có trong `php artisan route:list --path=le-tan/don-dat-phong`. Đã dùng dữ liệu thử riêng trên mysql_test và phiên đăng nhập thật để kiểm tra HTTP/Inertia cho danh mục dịch vụ, phòng đang lưu trú, đơn hai phòng và form đặt phòng; dữ liệu thử đã dọn. Chưa kiểm tra được hình ảnh và thao tác trên trình duyệt ở desktop/mobile vì hệ thống duyệt tự động chặn lệnh mở Edge headless với cổng remote debugging (blocked by policy). Các task để Đang làm đến khi kiểm tra giao diện này.

### T09 bổ sung · Tải ảnh loại phòng từ máy (06/12/2026)

**Đang làm.** Biểu mẫu quản trị đã cho chọn nhiều ảnh JPG/PNG/WebP trên máy, xem trước, đổi thứ tự và bỏ ảnh. Máy chủ giới hạn 12 ảnh, mỗi ảnh tối đa 5 MB; lưu vào disk `public`, ghi đường dẫn `/storage/loai-phong/...` vào JSON, giữ URL cũ khi sửa và xóa file do ứng dụng quản lý sau khi không còn loại phòng nào dùng. Ảnh mới được dọn nếu giao dịch lưu thất bại. Đã tạo liên kết `public/storage` tới `storage/app/public`.

File thay đổi: `app/Http/Controllers/LoaiPhongController.php`, `app/Http/Requests/LoaiPhongRequest.php`, `resources/js/pages/QuanTri/LoaiPhong/BieuMau.jsx`, `tests/Feature/LoaiPhongTest.php`, `docs/PROGRESS.md`. `php artisan test --filter=LoaiPhongTest --compact`: 6 test / 61 assertions; `php artisan test --compact`: 112 test / 1906 assertions; `npm.cmd run build`, `php -l` và Pint đạt. Chưa kiểm tra trực quan bằng trình duyệt trên desktop/điện thoại; cần kiểm tra chọn ảnh thật, xem trước và hiển thị sau lưu để đóng mục này.

### T35 23/12/2026

**Đạt phần xem và in hóa đơn.** Đã sửa `resources/js/pages/HoaDon/ChiTiet.jsx`, thêm `resources/css/hoa-don.css` và cập nhật nhật ký này. Bản in A4 dùng logo An Nhiên, giờ Việt Nam, mô tả tiếng Việt và số tiền căn phải. Bảng kê lặp tiêu đề khi sang trang, giữ phần tổng tiền và lời cảm ơn cùng nhau. Màn hình nhỏ hiển thị nhãn và giá trị theo từng khoản. Giữ nguyên dữ liệu lúc phát hành và phân biệt số còn thu hoặc cần hoàn hiện tại.

`npm.cmd run build` và `git diff --check` đạt. `php artisan test --compact --colors=never` đạt 250 ca với 4.486 kiểm chứng trên MySQL thử nghiệm, gồm quyết toán, chống lập trùng, giữ giá lúc lập và quyền xem hóa đơn. Playwright mở trang thật trên Chrome ở 320, 390, 515, 768 và 1440 px. Đã kiểm tra PDF A4 bằng PyMuPDF với hóa đơn còn thu 972.500 ₫, đã trả đủ, không phát sinh và hóa đơn 38 dòng có khoản cần hoàn. Bản dài in 3 trang, không mất dòng hoặc cắt số tiền. Chưa in trên máy in vật lý.

### T35–T39 · 06/12/2026

**T35 · Đang làm.** Đã thêm quyết toán thủ công sau khi đơn hoàn tất/hủy/không đến, chụp từng đêm `da_o`, dịch vụ `da_phuc_vu` và từng phí đã chốt vào `hoa_don` + `chi_tiet_hoa_don` trong một transaction. Mỗi đơn chỉ có một hóa đơn; sổ thu hiển thị tổng hóa đơn và số dư hiện tại, cho thu phí còn thiếu trên đơn hủy/không đến sau khi lập hóa đơn và chặn thu vượt; khoản hoàn xử lý bằng luồng sổ thu. Trang hóa đơn xem/in cho nhân viên và chủ đơn hiển thị số còn lúc lập và số dư hiện tại. Test 2 đêm × 855.000đ + 100.000đ dịch vụ − 300.000đ cọc = 1.510.000đ; hủy chỉ còn phí, gửi lại không trùng, đổi giá sau khi lập không sửa bản in, khách khác bị chặn.

**T36 · Đang làm.** Khi phòng cuối trả, xét lại hạng từ COUNT DISTINCT ngày `da_o` thuộc đơn `da_hoan_tat` của chủ hồ sơ; cập nhật hạng và nhật ký trong cùng transaction. Đổi ngưỡng hạng tính lại các hồ sơ. Hồ sơ khách hiện số đêm đã tích lũy, hạng và số đêm còn thiếu. Test 8 đêm cộng hai phòng cùng 2 đêm chỉ thành 10; đêm trả chỗ không tính, tính lại không ghi đổi hạng hai lần.

**T37 · Đang làm.** Thêm trang `/le-tan/don-phong` để quản trị viên giao việc dọn và nhân viên được giao cập nhật tiến độ. Hoàn thành đồng bộ phòng sang `sach`; báo hỏng ghi sự kiện có ID, quản trị viên thấy và mở form tạo bảo trì. Báo hỏng không tự khóa phòng. Test quyền nhân viên khác/khách, giao và hoàn thành đạt.

**T38 · Đang làm.** Chủ đơn hoàn tất được chấm 1–5 sao một lần; quản trị viên phản hồi có ID tác nhân. Trang loại phòng chỉ lấy một đánh giá mỗi đơn qua EXISTS, không công bố thông tin liên hệ. Trang đơn có lối đặt lại qua chi tiết loại phòng với ngày mới để xem giá/chỗ hiện tại; loại ngừng bán đưa khách đến danh sách loại khác. Test chủ/khách khác/lễ tân/quản trị và hiển thị công khai đạt.

**T39 · Đã bỏ theo yêu cầu.** Email nhắc nhận phòng theo lịch không thuộc phạm vi demo đồ án. Giữ email xác nhận đặt/hủy từ T27; bộ gửi bỏ qua email nhắc cũ nếu có trong hàng đợi.

File thêm: `app/Services/{QuyetToanHoaDon,TichLuyThanhVien}.php`, `app/Http/Controllers/{HoaDon,DonPhong,DanhGia}Controller.php`, `resources/js/pages/{HoaDon/ChiTiet,LeTan/DonPhong/DanhSach}.jsx`, `tests/Feature/T35T38Test.php`. File tích hợp sửa: `app/Services/{TraPhongLuuTru,EmailDatPhong,SoThuTaiQuay}.php`, `app/Http/Controllers/{HangThanhVien,HoSo,DatPhongOnline,QuanLyDonDatPhong,PhongCongKhai,SoThuTaiQuay}Controller.php`, `routes/web.php`, `resources/js/layouts/NhanVienLayout.jsx`, `resources/js/pages/{LeTan/{DonDatPhong/ChiTiet,SoThu/ChiTiet},NguoiDung/HoSo,NguoiDung/DatPhong/{TaoMoi,ThanhCong},NguoiDung/LoaiPhong/ChiTiet}.jsx`, `docs/PROGRESS.md`.

Kiểm tra sau khi bỏ T39: `php artisan test --compact` **118 test / 1992 assertions**; `npm.cmd run build`, Pint theo file và `php artisan schedule:list` đạt. Chưa kiểm tra trực quan các trang mới trên desktop/mobile bằng trình duyệt; theo quy ước dự án giữ trạng thái Đang làm đến khi kiểm tra giao diện thực tế. Không thay đổi dữ liệu DB làm việc; test dùng `mysql_test` với transaction.

### Bỏ T39 theo yêu cầu đồ án · 06/12/2026

Đã gỡ `app/Console/Commands/NhacNhanPhong.php`, lịch `dat-phong:nhac-nhan`, nhánh nội dung/tiêu đề email nhắc và ca test T39. Bộ gửi chỉ xử lý loại `xac_nhan` và `huy`; sự kiện email nhắc cũ nếu đã xếp được ghi `email_bo_qua` một lần để không gửi nhầm. Đã cập nhật F04, T39, phụ thuộc T42 và hướng dẫn email; T35–T38 giữ nguyên. Test xác nhận email cũ và mới: email xác nhận gửi một lần, email nhắc cũ không gửi. `php artisan list --raw` và `schedule:list` không còn lệnh nhắc; toàn bộ 118 test / 1992 assertions, Vite build, Pint đạt.

### T40–T42 · 06/12/2026

**T40 · Đang làm.** Trang `/quan-tri/bao-cao/doanh-thu` lọc ngày Việt Nam, tính doanh thu từ dòng hóa đơn theo ngày lập và dòng tiền từ giao dịch thành công theo ngày thanh toán. Tiền hoàn mang dấu trừ, không JOIN hai tập dòng khiến nhân tiền. Test kiểm tra hóa đơn nhiều dòng, cọc khác tháng, hoàn, kỳ không có hóa đơn và chặn lễ tân/khách. Chưa kiểm tra trực quan trang trên desktop/điện thoại.

**T41 · Đang làm.** Trang `/quan-tri/bao-cao/cong-suat` tính mẫu số phòng đêm từ trạng thái lịch sử phòng/bảo trì lúc nhận phòng, tử số đêm `da_o`; kênh và tỷ lệ hủy theo ngày tạo đơn; loại phổ biến theo chi tiết phòng hợp lệ; khách quay lại theo đơn hoàn tất thứ hai của cùng hồ sơ. Test đạt 2/3 phòng đêm, một đơn hai phòng chỉ tính một kênh, kỳ trống và đơn tạo sát nửa đêm. Phòng nhập trực tiếp không có nhật ký lịch sử được xem là tồn tại cả kỳ, đã ghi trên màn báo cáo; chưa kiểm tra trực quan.

**T42 · Đang làm.** Đã bổ sung README chạy từ bản sao mới, tài khoản ba vai trò, scheduler, email, ảnh tải lên, hai kịch bản demo và báo cáo. [Biên bản nghiệm thu](ACCEPTANCE_T42.md) đối chiếu F01–F13 với ca test và chỉ rõ phần chưa xác minh. Chụp trang chủ bằng Edge headless ở cửa sổ hẹp, phát hiện và sửa tiêu đề hero bị cắt; viewport CSS 390 px chưa xác minh. Bộ test riêng từng chặng chưa thay thế một lượt trình duyệt liên tục. Chưa có merchant VNPAY/IPN HTTPS để xác nhận Sandbox thật; chưa chạy QA đầy đủ desktop/mobile nên không đánh dấu Đạt.

File thêm: `app/Http/Controllers/{BaoCaoDoanhThu,BaoCaoCongSuat}Controller.php`, `app/Services/BaoCaoCongSuat.php`, `resources/js/pages/QuanTri/BaoCao/{DoanhThu,CongSuat}.jsx`, `tests/Feature/BaoCaoTest.php`, `docs/ACCEPTANCE_T42.md`. File sửa tích hợp: `routes/web.php`, `config/phan_quyen.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/layouts/NhanVienLayout.jsx`, `resources/css/trang-chu.css`, `README.md`, `docs/PROGRESS.md`. `php artisan test --compact`: **122 test / 2095 assertions**; `npm.cmd run build`, Pint cho PHP mới, `php artisan route:list --path=quan-tri/bao-cao` và `git diff --check` đạt.

### T33/T35 bổ sung · Hiển thị dịch vụ đã phục vụ trước khi lập hóa đơn (06/12/2026)

Đơn #5 trên database làm việc có hai phiếu dịch vụ `da_phuc_vu` trị giá 160.000đ và 40.000đ, nhưng chưa có hóa đơn và đơn còn `da_xac_nhan`. Trước sửa, chi tiết đơn/sổ thu chỉ hiện tiền phòng và tiền đã thực nhận, khiến 200.000đ dịch vụ không có trong số tạm tính. Đã bổ sung tiền dịch vụ đã phục vụ, tổng tạm tính và số còn thu/cần hoàn tạm tính vào hai màn. Dịch vụ chờ hoặc đã hủy không tính; sau khi có hóa đơn, sổ thu dùng tổng hóa đơn đã chốt. Số **Đã thu** vẫn chỉ lấy giao dịch thành công, không tự tăng khi bấm **Đã phục vụ**.

File sửa: `app/Http/Controllers/{QuanLyDonDatPhong,SoThuTaiQuay}Controller.php`, `resources/js/pages/LeTan/{DonDatPhong,SoThu}/ChiTiet.jsx`, `tests/Feature/T35T38Test.php`, `docs/PROGRESS.md`. Test bổ sung trên MySQL test xác nhận dịch vụ 160.000đ + 40.000đ, bỏ dịch vụ chờ 50.000đ và giữ tiền đã thu 900.000đ. Toàn bộ `php artisan test --compact` đạt **123 test / 2125 assertions**; `npm.cmd run build`, Pint theo file đạt. Chưa kiểm tra trực quan hai trang trên trình duyệt desktop/điện thoại; các mục giao diện liên quan tiếp tục Đang làm.

### T03/T04 bổ sung · Đặt lại mật khẩu tài khoản demo (06/12/2026)

Theo yêu cầu, đặt lại mật khẩu cho đúng năm email `thuong`, `vip`, `letan1`, `letan2`, `quantri` tại `@demo.example` trên database làm việc thành cùng giá trị demo `admin123@`. Mật khẩu được lưu bằng `Hash::make`, không ghi bản rõ vào bảng. Cập nhật `DEMO_PASSWORD` trong `.env` local để lần seed mới khớp, sửa hướng dẫn trong `README.md`. Không đụng tài khoản khác hoặc database test. `php artisan config:clear` thành công; `Hash::check` trả `true` cho cả năm tài khoản, cấu hình demo đọc đúng giá trị mới. Không cần build/test ứng dụng vì không sửa logic đăng nhập; cần đăng nhập thủ công để kiểm tra giao diện nếu muốn nghiệm thu UI.

### Sửa thông báo validation tiếng Việt dùng chung (06/12/2026)

Ứng dụng đã đặt `APP_LOCALE=vi` nhưng thiếu `lang/vi/validation.php`, nên các form dùng `$request->validate()` không có thông báo riêng hiển thị khóa như `validation.required`. Bổ sung bản dịch quy tắc kiểm tra dữ liệu và tên trường thông dụng tại một chỗ; các thông báo nghiệp vụ đã viết riêng vẫn được ưu tiên. Kiểm thử HTTP đường tạo đơn tại quầy thiếu khách và bộ lọc Đơn đặt phòng sai kiểu/ngày đều trả câu tiếng Việt, cùng các quy tắc `required`, `min`, `between`, `email`. File thêm: `lang/vi/validation.php`, `tests/Feature/ThongBaoLoiTiengVietTest.php`; file sửa: `docs/PROGRESS.md`. `php artisan test --compact` đạt **125 test / 2134 assertions**, Pint và `php -l` đạt. Chưa kiểm tra trực quan toàn bộ form trên trình duyệt; cần mở lại trang để thấy thông báo mới.

<a id="t28-lich-22122026"></a>

### T28 23/12/2026

**Đạt phần chờ trả phòng.** Khi chọn Hôm nay, bảng lễ tân liệt kê mọi phòng đã nhận và chưa trả theo ngày trả tăng dần. Nhãn phân biệt phòng quá ngày trả, trả hôm nay và đang lưu trú đến ngày sau. Nút Quản lý lưu trú mở đúng chi tiết phòng. Các ngày khác vẫn lọc theo ngày trả dự kiến. Số Phòng chờ trả hôm nay ở trang Tổng quan vẫn chỉ đếm phòng đến ngày trả.

Đã cập nhật `app/Http/Controllers/BangLeTanController.php`, `resources/js/pages/LeTan/BangPhong.jsx`, `tests/Feature/T35T38Test.php` và `docs/PROGRESS.md`. Đối chiếu chỉ đọc cho thấy phòng 402 trong cột chờ trả ngày 23/12 và lịch dự kiến ngày 24/12. Chrome qua Playwright trên MySQL thử nghiệm ở 1440, 390 và 320 px đã kiểm tra thứ tự, nhãn ngày trả, mở chi tiết lưu trú và lịch trống. `php artisan test --compact --colors=never` đạt 251 ca với 4.592 kiểm chứng. `npm.cmd run build`, `vendor/bin/pint.bat --test` trên hai tệp PHP vừa sửa và `git diff --check` đạt.

**Đạt.** Bảng lễ tân tách phòng chờ nhận, phòng chờ trả và lịch sử trong ngày theo giờ Việt Nam. Ngày tương lai hiển thị lịch dự kiến kể cả phòng chưa xếp. Khi khách nhận và trả cùng ngày, mỗi chi tiết đặt phòng có một dòng lịch sử với cả hai giờ. Khi trả sớm, lịch sử ghi rõ ngày trả dự kiến ban đầu. Tìm theo tên, số điện thoại hoặc mã đơn áp dụng cho cả ba danh sách. Mỗi danh sách có phân trang riêng.

Đã sửa `app/Http/Controllers/BangLeTanController.php`, `resources/js/pages/LeTan/BangPhong.jsx`, `tests/Feature/{XuLyYeuCauTest,T35T38Test}.php` và `docs/PROGRESS.md`. Đã đổi các kiểm thử từng yêu cầu phòng trả xong xuất hiện ở cả hai cột sang kiểm tra đủ giờ nhận và trả trong lịch sử, số phòng đang chờ và mốc nửa đêm.

`php artisan test --compact --colors=never` đạt 250 ca với 4.544 kiểm chứng. `npm.cmd run build` và `git diff --check` đạt. Chrome qua Playwright ở 1440, 390 và 320 px đã kiểm tra ngày có hai phòng trả sớm, tìm khách, ngày trống và lịch dự kiến trên MySQL thử nghiệm. `vendor/bin/pint.bat --test` đạt trên controller và T35T38Test. XuLyYeuCauTest vẫn còn bốn nhóm cảnh báo định dạng có từ trước.

### T28 · Lịch xếp phòng ngày 22/12/2026

**Đồng bộ lịch xếp phòng trên Bảng lễ tân và Tổng quan lễ tân, quản trị.** Đã đối chiếu dữ liệu làm việc trong giao dịch chỉ đọc. Ngày 22/12 có 14 phòng trống sạch. Phòng 502 và 603 đã xếp cho kỳ 23–24/12. Chọn đêm 23/12 có 2 phòng đã xếp và 12 phòng trống. Số phòng chờ nhận tính theo ngày đến tại Việt Nam. Các số liệu cập nhật khi mở hoặc tải lại trang.

Sơ đồ ghi rõ ngày, tách trạng thái phòng trong ngày khỏi lịch nhận khách gần nhất sau ngày đang xem. Lịch sắp tới chỉ tính đêm đầu của lượt đã xác nhận còn giữ chỗ, có số phòng và chưa nhận. Bộ lọc trên Tổng quan lễ tân đếm mỗi phòng có lịch sắp tới một lần. Liên kết tóm tắt mở ngày gần nhất có khách đã xếp phòng. Nhãn chưa xếp chỉ dùng cho đặt phòng đang thiếu số phòng. Khách đang ở vẫn chiếm phòng tới khi trả thực tế, kể cả qua ngày trả. Nếu có lượt đến trong ngày, sơ đồ mở riêng được cả hai đơn. Lịch khách đến vẫn giữ đơn đã hoàn tất khi tra cứu lại.

Đã sửa `app/Http/Controllers/BangLeTanController.php`, `app/Services/{SoDoPhong,TongQuanLeTan,TongQuanQuanTri}.php`, `resources/js/components/LichXepPhong.jsx`, `resources/js/pages/LeTan/{BangPhong,TrangChu,DonDatPhong/NhanPhong}.jsx`, `resources/js/pages/QuanTri/TrangChu.jsx`, `resources/css/tong-quan-le-tan.css`, `tests/Feature/XuLyYeuCauTest.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 178 ca với 3.775 kiểm chứng trên MySQL thử nghiệm. Đã kiểm tra xếp trước qua HTTP, chuyển ngày lúc 0 giờ Việt Nam, đơn nhiều phòng, phòng chưa xếp, trả khác ngày, bảo trì theo ngày, lịch nhiều đêm, hủy, không đến, giải phóng chỗ và trả phòng. `npm.cmd run build`, `git diff --check` và `vendor/bin/pint.bat --test` trên controller và ba service đạt.

Chrome qua Playwright ở 360, 375, 1440 và 1720 px đã kiểm tra hai vai trò, giao diện sáng và tối, tra cứu, lọc tầng, chuyển ngày, liên kết từ phòng đặt đến đúng sơ đồ, phòng có nhiều lượt liên tiếp, trang trống và lỗi ngày không hợp lệ. Đã hoàn tác dữ liệu và dọn tài khoản thử. Không còn vướng mắc trong phạm vi này.

### T28 22/12/2026

Trang `/le-tan` hiển thị các phòng đang hoạt động theo tầng, bộ lọc tình trạng, lịch nhận trả, số phòng đã nhận và đã trả trong ngày Việt Nam, phòng quá ngày trả, đơn chờ xác nhận, đơn có yêu cầu đổi hủy và phòng cần dọn, đang dọn hoặc bảo trì. Lễ tân có thể tra đơn, mở đơn theo phòng và bắt đầu đặt tại quầy. Các số liệu được lấy khi mở hoặc tải lại trang.

Phòng còn khách được xác định theo số phòng ở đêm gần nhất cho tới khi trả thực tế. Một phòng có thể vừa còn khách, vừa được xếp cho lượt đến tiếp theo. Tổng phòng hoạt động chỉ tính mỗi số phòng một lần. Phòng trống sạch chưa có khách ở hay khách được xếp, đã sạch, không vướng bảo trì hoặc sự cố ảnh hưởng lưu trú. Đơn chưa xếp số phòng được nhắc riêng. Đã đối chiếu dữ liệu làm việc bằng truy vấn chỉ đọc, có 14 phòng trống sạch trên 5 tầng.

Đã sửa `app/Http/Controllers/KhuVucController.php`, `app/Services/{TongQuanLeTan,SuCoPhong}.php`, `resources/js/pages/LeTan/TrangChu.jsx`, `resources/css/tong-quan-le-tan.css`, `tests/Feature/XuLyYeuCauTest.php` và `docs/PROGRESS.md`.

`php artisan test --compact --colors=never` đạt 174 ca với 3.423 kiểm chứng trên MySQL thử nghiệm. `npm.cmd run build` và `git diff --check` đạt. `vendor/bin/pint.bat --test` đạt trên controller và hai service. Tệp XuLyYeuCauTest vẫn có bốn cảnh báo định dạng đã có trước thay đổi này. Đã đối chiếu riêng phương thức kiểm thử mới với kết quả Pint. Chrome qua Playwright ở 320, 390, 1024, 1440 và 1920 px đã kiểm tra giao diện sáng và tối, chưa có phòng, phòng trống sạch, có khách, cần dọn, bảo trì, lọc trạng thái, tra đơn trống và có kết quả, các liên kết đặt phòng, đơn, nhận trả, dọn phòng và bảng lễ tân. Dữ liệu mô phỏng được hoàn tác sau từng yêu cầu và đã dọn tài khoản thử.

### T28 sửa khách đi sau trả phòng · 07/12/2026

Bảng lễ tân trước đây lọc mất đơn hoàn tất và chỉ lấy ngày trả dự kiến, nên khách đã xác nhận trả không xuất hiện. Đã lấy thêm phòng trả thực tế trong ngày Việt Nam, kể cả trả sớm và đơn đã hoàn tất. Phòng chưa trả vẫn hiện theo ngày dự kiến. Danh sách có nhãn Đã trả phòng/Dự kiến trả. Sơ đồ phòng loại lượt đã trả trước cuối ngày được chọn để không hiện Đang ở từ dữ liệu đêm lịch sử.

File sửa: app/Http/Controllers/BangLeTanController.php, resources/js/pages/LeTan/BangPhong.jsx, tests/Feature/T35T38Test.php, docs/PROGRESS.md. Chạy T35T38Test và XuLyYeuCauTest đạt 30 test / 364 assertions. Ca mới kiểm tra đơn hoàn tất trả sớm, biên ngày Việt Nam, không lặp ngày dự kiến và bỏ nhãn Đang ở sau trả. Vite build và Pint theo file đạt. Chưa kiểm tra trực quan trên trình duyệt desktop/mobile, nên phần nghiệm thu giao diện bổ sung còn mở.
### T24A bổ sung · Nhóm đơn theo ngày đặt và chọn ngày xem (07/12/2026)

Danh sách mặc định hiển thị tất cả ngày, mới nhất trước, chia nhóm theo ngày tạo đơn tại Asia/Ho_Chi_Minh. Mỗi nhóm mở sẵn, có thể thu gọn bằng chuột hoặc bàn phím, hiển thị số đơn trên trang. Có ô Ngày đặt đơn và nút xem ngày đã chọn, Hôm nay, Tất cả ngày. Các lối chọn nhanh giữ bộ lọc đã áp dụng và bắt đầu từ trang đầu. Giữ phân trang 20 đơn, ghi rõ số lượng trên trang khi nhóm bị chia qua nhiều trang. Giờ tạo đơn hiển thị theo Việt Nam. Trạng thái trống có thông báo theo ngày đã chọn.

File sửa: app/Http/Controllers/QuanLyDonDatPhongController.php, resources/js/pages/LeTan/DonDatPhong/DanhSach.jsx, lang/vi/validation.php, tests/Feature/QuanLyDonDatPhongTest.php, docs/PROGRESS.md. Test kiểm tra ngày đặt sát nửa đêm UTC/VN, lọc kết hợp tên và kênh, đúng mốc đầu ngày hôm sau, danh sách rỗng và ngày sai định dạng. Toàn bộ php artisan test --compact đạt 126 test / 2210 assertions. npm.cmd run build và Pint theo file đạt. Chưa kiểm tra trực quan desktop/mobile trên trình duyệt, phần nghiệm thu giao diện bổ sung còn mở.
### T24A điều chỉnh · Chỉ xem một ngày đặt đơn (07/12/2026)

Theo làm rõ của người dùng, thay bố cục nhiều nhóm ngày bằng một bảng duy nhất cho ngày đang chọn. Mặc định hôm nay theo Asia/Ho_Chi_Minh, ngày trống cũng về hôm nay. Bỏ nút Tất cả ngày và khối thu gọn. Chọn ngày rồi bấm Xem ngày đã chọn để thay danh sách. Xóa bộ lọc giữ ngày đang xem. Bộ lọc và phân trang vẫn kết hợp với ngày tạo đơn.

File sửa: app/Http/Controllers/QuanLyDonDatPhongController.php, resources/js/pages/LeTan/DonDatPhong/DanhSach.jsx, tests/Feature/QuanLyDonDatPhongTest.php, docs/PROGRESS.md. Toàn bộ test đạt 126 test / 2224 assertions, build Vite đạt. Pint đã chuẩn hóa import của test. Chưa kiểm tra trực quan desktop/mobile trên trình duyệt.
### Rà soát UX/UI và mô tả · 09/12/2026

Đã kiểm kê phạm vi 46 file trang React và đối chiếu các luồng chính của khách, lễ tân, quản trị với layout, CSS, controller và đặc tả. Bổ sung kết quả vào docs/ACCEPTANCE_T42.md với 20 mục cần xử lý, mức ưu tiên, vị trí, tác động và điều kiện kiểm tra, cùng đề xuất câu chữ và thứ tự thực hiện. Phát hiện chính gồm điểm vào tạo đơn tại quầy thiếu khách, khoản cần hoàn bỏ sót dịch vụ đã phục vụ, trạng thái/form sau trả phòng, số phòng sau chuyển, lỗi ngày không có vùng hiển thị, textarea người ở tự xóa dòng trống, enum kỹ thuật và ngày giờ chưa đồng nhất.

Đây là lượt rà soát mã nguồn và mô tả; chưa triển khai sửa ứng dụng. Website cổng 8000 không kết nối được, browser access host không khả dụng và native pipe computer-use báo os error 2, nên chưa kiểm tra tương tác desktop/mobile thực tế. Không chạy lại bộ test ứng dụng cho thay đổi tài liệu. File thay đổi: docs/ACCEPTANCE_T42.md và docs/PROGRESS.md. Các cổng UI của T42 tiếp tục mở. Có thể đọc phần Rà soát UX, UI và mô tả trong biên bản để xem từng phát hiện và tiêu chí kiểm tra.
### Tài liệu UX/UI riêng theo yêu cầu · 09/12/2026

Tạo docs/RA_SOAT_UX_UI.md làm báo cáo riêng, liệt kê đủ 46 file trang React, component/layout/CSS, 26 vấn đề hiện trạng và thứ tự xử lý. Tạo docs/MO_TA_UX_UI.md mô tả giao diện mục tiêu theo hành trình khách, lễ tân, quản trị, quy tắc chung, một bảng đơn theo ngày chọn, dịch vụ/thanh toán, câu chữ, responsive, truy cập và checklist nghiệm thu. Các đề xuất được ghi rõ là mục tiêu chưa triển khai, tách khỏi kết quả chạy ứng dụng.

Đã đọc bổ sung các trang danh mục, hồ sơ khách, giá và form tại quầy để đối chiếu phạm vi. Kiểm tra mới nhất trang chủ cổng 8000 trả HTTP 200. Công cụ trình duyệt vẫn báo browser access host unavailable, native pipe báo os error 2, chưa nghiệm thu trực quan desktop/mobile. Chỉ thêm hai tài liệu và cập nhật PROGRESS.md. Kiểm tra danh mục file, liên kết tài liệu và git diff --check, không chạy lại test/build ứng dụng cho lượt viết tài liệu.

Đọc [báo cáo rà soát UX/UI](RA_SOAT_UX_UI.md) và [mô tả UX/UI riêng](MO_TA_UX_UI.md).

### T40 bổ sung · Biểu đồ báo cáo doanh thu (09/12/2026)

Đã bổ sung bốn thẻ tổng doanh thu, thu ròng, tiền hoàn và số hóa đơn; biểu đồ cột doanh thu theo ngày/tháng có thể chọn cột xem chi tiết; biểu đồ tròn cơ cấu tiền phòng, dịch vụ, phí hủy/không đến; bảng chi tiết và dòng tổng đối chiếu. Bộ lọc dùng chung khoảng ngày, cách nhóm và các nút Hôm nay, 7 ngày qua, Tháng này. Kỳ không phát sinh hiển thị 0; biểu đồ có thông báo khi chưa có doanh thu. Bảng và biểu đồ cuộn ngang trong khối trên màn hình hẹp. Không thêm thư viện hoặc thay đổi database.

Doanh thu nhóm theo ngày lập hóa đơn; dòng tiền nhóm theo ngày giao dịch thành công, thu ròng trừ tiền hoàn. Các mốc nhóm dùng giờ Việt Nam, tháng đầu/cuối chỉ tính ngày trong khoảng lọc. Số hóa đơn được đếm riêng để tránh nhân số khi có nhiều dòng hóa đơn. Kiểm thử bổ sung kiểm tra biên UTC/Việt Nam, kỳ rỗng, nhóm ngày/tháng, tiền cọc khác tháng hóa đơn, hoàn tiền và bộ lọc sai.

File thay đổi trong task: `app/Http/Controllers/BaoCaoDoanhThuController.php`, `resources/js/pages/QuanTri/BaoCao/DoanhThu.jsx`, `resources/css/bao-cao.css` (mới), `tests/Feature/BaoCaoTest.php`, `docs/PROGRESS.md`. Mở bằng tài khoản quản trị tại `/quan-tri/bao-cao/doanh-thu` qua mục Báo cáo. Toàn bộ `php artisan test --compact` đạt **126 test / 2290 assertions**; test riêng BaoCaoTest đạt **4 test / 169 assertions**; `npm.cmd run build`, Pint theo file và `git diff --check` đạt.

Trạng thái: đã triển khai và kiểm thử dữ liệu/build; nghiệm thu trực quan desktop/mobile còn mở. Lần thử công cụ trình duyệt hiện tại vẫn báo browser access host unavailable và native pipe os error 2, nên chưa xác nhận tương tác/bố cục trên trình duyệt thực tế.

### T24A điều chỉnh · Danh sách theo công việc và lọc ngày tùy chọn (09/12/2026)

Theo yêu cầu mới, bỏ giới hạn mặc định vào ngày tạo hôm nay. Mặc định Đang xử lý lấy đơn chờ xử lý, đã xác nhận và đang lưu trú của mọi ngày. Thêm Tất cả, Đến hôm nay và Yêu cầu đổi/hủy; chuyển lựa chọn sẽ đặt lại bộ lọc. Đến hôm nay chỉ lấy đơn đã xác nhận/đang lưu trú có phòng đến hôm nay theo Việt Nam, chưa nhận và còn đêm giữ chỗ. Yêu cầu đổi/hủy lấy đơn có yêu cầu đang chờ, kể cả đơn đã kết thúc. Chọn trạng thái cụ thể từ Đang xử lý chuyển sang Tất cả rồi áp dụng trạng thái đã chọn.

Bộ lọc ngày tùy chọn gồm loại Ngày đặt đơn/Ngày nhận phòng, Từ ngày và Đến ngày. Chỉ nhập Từ ngày lọc đúng một ngày, thêm Đến ngày lọc khoảng; bỏ trống không giới hạn ngày. Ngày tạo dùng ranh giới UTC tương ứng ngày Việt Nam. Tra đúng toàn bộ mã đơn bỏ qua điều kiện khác, về trang đầu và có thông báo phạm vi. Tìm tên/số/một phần mã vẫn kết hợp bộ lọc. Xóa bộ lọc xem Tất cả. Giữ một bảng, mới nhất trước, phân trang 20; bổ sung ngày tạo cạnh giờ tạo, mô tả điều kiện áp dụng và lối xóa bộ lọc khi rỗng. Giữ URL ngày cũ hoạt động, không sửa database hoặc trạng thái đơn.

File thay đổi trong lượt này: `app/Http/Controllers/QuanLyDonDatPhongController.php`, `resources/js/pages/LeTan/DonDatPhong/DanhSach.jsx`, `tests/Feature/QuanLyDonDatPhongTest.php`, `docs/MO_TA_UX_UI.md` (mục 4.3), `docs/tasks/T24A.md`, `docs/PROGRESS.md`. Mở `/le-tan/don-dat-phong` bằng tài khoản lễ tân hoặc quản trị; chọn Đang xử lý để bỏ điều kiện ngày của URL cũ.

Kiểm tra: test riêng đạt **3 test / 317 assertions**, toàn bộ `php artisan test --compact` đạt **128 test / 2452 assertions**; `npm.cmd run build`, Pint theo hai file PHP và `git diff --check` đạt. Ca kiểm tra gồm đơn cũ đang xử lý, các trạng thái kết thúc, phòng đã nhận/phòng đã hủy, đơn nhiều phòng không lặp, yêu cầu chờ trên đơn kết thúc, tra mã bất chấp bộ lọc, biên ngày Việt Nam, một ngày/khoảng ngày, phân trang và dữ liệu sai. Không thay đổi dữ liệu làm việc.

Trạng thái nghiệm thu UI: **Đang làm**. Đã thử lại công cụ nhưng browser access host unavailable và native pipe os error 2; chưa kiểm tra trực quan desktop/mobile cho các trạng thái có dữ liệu, rỗng và lỗi. Logic HTTP và build đã kiểm thử như trên.

### T29 bổ sung · Nhận phòng sớm trong ngày, miễn phí (09/12/2026)

Theo yêu cầu, lễ tân/quản trị được xác nhận nhận sớm trước giờ chuẩn trong đúng ngày nhận. Phòng phải được xếp đủ toàn kỳ, sạch, hoạt động, không có lịch bảo trì/trùng khách và khách trước đã trả hoặc chuyển sang phòng khác. Dùng chung điều kiện cho màn hình và thao tác máy chủ; POST kiểm tra lại trong giao dịch khóa loại/đơn/chi tiết/phòng. Kiểm tra khách trước đang ở cả khi hai lịch đêm không trùng nhau, dùng phòng của đêm gần nhất đến hôm nay để không chặn nhầm phòng đã chuyển đi.

Giao diện hiển thị giờ chuẩn, giờ kiểm tra theo Việt Nam, lý do cụ thể nếu bị chặn và nút Cho nhận phòng sớm khi đủ điều kiện. Xác nhận nêu rõ miễn phí 0 đ, giữ nguyên giá và ngày trả. Trước ngày đặt hoặc từ giờ trả dự kiến trở đi vẫn bị chặn; đến giờ chuẩn dùng nhận phòng bình thường. Giờ nhận thực tế lưu UTC và hiển thị Việt Nam. Nhật ký nhận phòng giữ người xác nhận, thêm cờ nhận sớm, phí 0 đ và giờ chuẩn. Gửi lặp không thay giờ hoặc thêm nhật ký. Không thêm bảng/cột, giao dịch thu hay phí phát sinh.

File sửa: `app/Services/NhanPhongTaiQuay.php`, `app/Http/Controllers/NhanPhongController.php`, `resources/js/pages/LeTan/DonDatPhong/NhanPhong.jsx`, `tests/Feature/XuLyYeuCauTest.php`, `docs/tasks/T29.md`, `docs/MO_TA_UX_UI.md` (mục 4.6), `docs/PROGRESS.md`. Vào Đơn đặt phòng → Xem đơn → Xếp/nhận phòng. Trong đúng ngày nhận, trước giờ chuẩn, phòng đủ điều kiện sẽ hiện nút Cho nhận phòng sớm.

Kiểm tra: toàn bộ `php artisan test --compact` đạt **130 test / 2594 assertions**, `npm.cmd run build`, Pint theo ba file PHP và `git diff --check` đạt. Test mới qua HTTP gồm cả hai vai trò, khách bị chặn, cần xác nhận riêng, miễn phí/giữ nguyên giá, giờ UTC/hiển thị Việt Nam, người xác nhận, gửi lặp, trước ngày/hết kỳ, khách trước chưa trả/đã chuyển, bẩn/bảo trì/ngừng hoạt động, đơn đã hủy và nhận bình thường tại 14:00. Không chỉnh dữ liệu làm việc.

Trạng thái phần bổ sung: đã triển khai, kiểm thử HTTP và build; nghiệm thu UI **Đang làm**. Đã thử lại công cụ nhưng browser access host unavailable và native pipe os error 2, nên chưa kiểm tra trực quan các trạng thái trên desktop/mobile.

### T29 sửa nút xác nhận nhận phòng (09/12/2026)

Sau khi người dùng bấm OK, nút không gửi yêu cầu do gọi nối tiếp `.post()` từ `useForm.transform()`, trong khi phiên bản Inertia đang dùng trả về `undefined` từ transform. Sửa hai nút nhận sớm và nhận bình thường thành hai lệnh transform rồi post riêng. File sửa: `resources/js/pages/LeTan/DonDatPhong/NhanPhong.jsx` và `docs/PROGRESS.md`. `npm.cmd run build` đạt; `php artisan test --filter=early_ --compact` đạt 4 test / 189 assertions (kiểm tra HTTP, không thay thế kiểm thử nhấp chuột). Chưa kiểm tra trực quan/nhấp chuột vì browser access host unavailable và native pipe os error 2; nghiệm thu UI vẫn mở.

### Báo hỏng · Đang làm (09/12/2026)

Đã sửa danh sách báo hỏng của quản trị hiển thị số phòng thực tế thay vì ID, tại `app/Http/Controllers/DonPhongController.php` và `resources/js/pages/LeTan/DonPhong/DanhSach.jsx`. Build Vite và Pint theo controller đạt. Các phần liên kết báo hỏng với lịch bảo trì, trạng thái xử lý, danh sách của lễ tân, số lượng cần xử lý và kiểm thử tương ứng chưa hoàn thành.

### T05 · Khôi phục mật khẩu bằng OTP (10/12/2026)

Đã triển khai nhập email, xác minh OTP và đổi mật khẩu trong phiên đã xác minh. Mã sáu chữ số dùng một lần, hết hạn sau 10 phút, khóa sau năm lần sai và gửi lại sau 60 giây. Dùng lại bảng ma_dat_lai_mat_khau. Đã cập nhật controller, service, notification, request, route, cấu hình mail, form React, README và kiểm thử HoSoMatKhauTest. Bốn test/85 assertions đạt, build Vite đạt và Mailpit nhận đúng thư thử qua SMTP local. Chưa kiểm tra gửi ra Gmail vì máy chưa có thông tin SMTP của tài khoản gửi.

Gửi OTP qua Gmail thật · Đã xác thực với `smtp.gmail.com:587` qua STARTTLS bằng cấu hình trong `.env` cục bộ. Khi gọi `KhoiPhucMatKhau::gui()`, Laravel nhận sự kiện `MessageSent` cho đúng địa chỉ nhận sau khi Gmail tiếp nhận thư OTP. Chờ người dùng xác nhận thư xuất hiện trong hộp thư và nhập mã trên web.

### Duyệt và hủy đơn tại quầy

Đơn online chờ nhân viên xác nhận sau khi chọn trả tại khách sạn hoặc khi cổng ghi nhận cọc đúng hạn. Đơn tại quầy xác nhận khi lập. Lễ tân và quản trị viên mở chi tiết đơn để xác nhận, từ chối hoặc hủy trước khi nhận phòng. Thao tác hủy lưu lý do, người xử lý, trả tồn theo đêm và xác định phí theo bên đề nghị. Khoản hoàn từ cọc qua cổng được ghi chờ đối soát.

Đã bổ sung giá trị ENUM bằng `database/bo_sung_cho_xac_nhan.sql` trên MySQL làm việc và kiểm thử, đồng bộ SQL khởi tạo. Thay đổi liên quan đến dịch vụ tạo phiếu, giữ chỗ, cọc VNPAY, hủy, sổ thu, controller và trang đơn của nhân viên/khách. Chạy `php artisan test --compact` đạt 132 test với 2.642 kiểm chứng. Build Vite đạt. Chrome mở form hủy đơn, đổi bên đề nghị và hiển thị trường lý do ở chiều rộng 1440 và 390 px. Thanh toán và hoàn tiền qua cổng được kiểm thử bằng dữ liệu thử nghiệm.

### Tạo đơn tại quầy từ danh sách đơn

Khi vào trang tạo đơn chưa chọn khách, DatPhongTaiQuayController chuyển đến danh sách chọn khách. KhachTaiQuayController và hai trang LeTan/KhachHang/DanhSach, TaoMoi giữ ngữ cảnh chọn khách khi tìm kiếm và tạo hồ sơ. Chọn khách hoặc tạo khách vãng lai từ luồng này sẽ mở form đặt phòng cho đúng hồ sơ. Đã build Vite và chạy DatPhongTaiQuayTest (2 test, 98 assertions). Chrome ở 1440 px và 390 px đã kiểm tra bấm nút từ danh sách đơn, tìm kiếm trống kết quả, lỗi form tạo khách và chọn khách để mở form đặt phòng.

### Hoàn thiện sau rà soát nghiệp vụ và giao diện · 11/12/2026

- **Đặt phòng và lưu trú.** Khách rút được đơn online chờ xác nhận khi chưa từng thu tiền. Danh sách nhắc lễ tân khi đơn chờ quá 30 phút. Với đơn nhiều phòng, có thể xử lý hủy hoặc không đến riêng phòng đủ điều kiện, giữ đúng đêm và phí của các phòng khác. Khách và nhân viên thấy đúng phạm vi được gửi hoặc duyệt. Xếp phòng giữ nguyên tên khách nhiều dòng. Chuyển phòng kiểm tra cả khách trước chưa trả phòng. Trang chi tiết và bảng khách đi lấy đúng số phòng sau khi chuyển.
- **Sổ thu và hoàn tiền.** Hóa đơn đã lập chỉ cho thu phần còn thiếu. Sổ thu đề xuất số tiền, kiểm tra lại ở máy chủ và chặn ghi trùng. Khi xử lý hủy hoặc không đến, tiền dư từ cọc qua cổng được liên kết với giao dịch gốc và chờ đối soát. Có thể lập bổ sung đề nghị cho quyết định cũ hoặc lần đối soát thất bại. Chỉ quyết định có xác nhận và chứng từ thực hoàn mới ghi nhận tiền hoàn thành công.
- **Các trang vận hành.** Tổng quan lễ tân dẫn tới đơn chờ duyệt, phòng chờ nhận và chờ trả. Trang báo hỏng hiện số phòng, tiến độ xử lý và lịch bảo trì liên quan. Quản trị lập một lịch cho mỗi báo hỏng. Lễ tân theo dõi sự cố mình gửi và cập nhật phần việc dọn phòng được giao. Màn hình OTP đếm ngược theo thời gian phía máy chủ. Đã làm rõ cách tính công suất, giảm nội dung và liên kết sổ thu trùng.
- **File chính.** Các dịch vụ XuLyHuyDon, GuiYeuCauDoiHuy, NhanPhongTaiQuay, ChuyenPhongLuuTru, SoThuTaiQuay, QuanLyPhong cùng các controller và trang React tương ứng trong LeTan, NguoiDung, TaiKhoan và QuanTri. Route trong routes/web.php, thời gian nhắc trong config/khach_san.php. Quy tắc xác nhận đơn đã cập nhật tại PROJECT_SPEC.md.
- **Kiểm tra.** `php artisan test --compact --colors=never` trên MySQL thử nghiệm đạt 139 test, 2.765 kiểm chứng. `npm.cmd run build` thành công. Chrome kiểm tra 8 trang nhân viên ở 1440 px và 390 px, thao tác xếp phòng với tên khách nhiều dòng và thời gian chờ gửi lại OTP. Các ca cọc và hoàn tiền dùng dữ liệu thử nghiệm. Chưa thực hiện giao dịch VNPAY hoặc gửi thư Gmail thật trong lượt này.

### Căn hàng giá và nút xem chi tiết trên trang phòng nghỉ

Đã chỉnh `resources/js/pages/NguoiDung/LoaiPhong/DanhSach.jsx` để hàng giá và nút Xem chi tiết nằm ở cuối từng thẻ, kể cả loại phòng thiếu tiện nghi. Build Vite đạt. Hai kiểm thử PhongCongKhaiTest và TimPhongTest đạt với 133 kiểm chứng. Đã đo vị trí trên Chrome ở 1440, 820 và 390 px cho cả danh mục và kết quả lọc ngày, kiểm tra liên kết mở đúng phòng và giữ bộ lọc.

### Chân trang khách hàng

Đã gỡ chú thích ảnh minh họa trong ChanTrang.jsx và CSS tương ứng trong trang-chu.css. Build Vite đạt. Chrome đã kiểm tra trang chủ và danh mục phòng ở 1440 px và 390 px.

### Gửi email ngay sau khi xác nhận đơn
EmailDatPhong.php gửi riêng thông báo vừa ghi sau khi giao dịch MySQL hoàn tất. Lệnh dat-phong:gui-email tiếp tục xử lý thư tồn và thử lại thư lỗi. Hai ca email trong XuLyYeuCauTest đạt với 11 kiểm chứng, gồm giao dịch bị hủy, gửi sau khi lưu, tránh gửi trùng và thử lại khi lỗi. Đơn 11 đang chờ gửi tại thời điểm kiểm tra. Kiểm thử dùng mail giả lập.

### Quản lý tài khoản · 13/12/2026

Trang /quan-tri/tai-khoan cho quản trị viên tìm theo tên/email, lọc ba vai trò và trạng thái, mở hồ sơ khách, tạo/sửa nhân sự, khóa và mở khóa có xác nhận và nhật ký. Đường dẫn danh sách cũ chuyển tới trang mới. Cập nhật routes/web.php, NhanVienController, KhuVucController, QuanLyNhanVien, NhanVienLayout, ThaoTac, nhatKy.js, các trang QuanTri/TrangChu, QuanTri/NhanVien và NhanVienTest. Kiểm thử NhanVien đạt 5 ca với 75 kiểm chứng. Build Vite đạt. Chrome trên MySQL thử nghiệm ở 1440 và 390 px đã kiểm tra tìm khách, hủy hộp xác nhận, khóa và mở khóa qua menu ba chấm.

### Hộp xác nhận thao tác dùng chung
XacNhanThaoTac.jsx dùng giao diện dialog của hệ thống tại các trang tài khoản, rút đơn, xử lý hủy/không đến và nhận/trả phòng. Các nút dùng tên hành động và hỗ trợ quay lại bằng Escape. Build Vite đạt. Chrome đã thử quay lại và xác nhận khóa/mở tài khoản trên dữ liệu thử ở 1440 và 390 px.

### Luồng dọn phòng, báo hỏng và bảo trì · 13/12/2026

Đã triển khai theo ví dụ phòng 201. Lễ tân tiếp nhận việc chưa giao, theo dõi vệ sinh và xác nhận phòng sạch. Quản trị phân công lễ tân, xử lý báo hỏng nhẹ có kết quả hoặc lập lịch sửa chữa. Báo hỏng có mức độ, sự cố ảnh hưởng sử dụng chưa xử lý chặn nhận khách và xác nhận sạch. Quản trị dùng nút bắt đầu, hủy lịch chờ và xác nhận hoàn tất. Lịch đang sửa chỉ được gia hạn/cập nhật hoặc hoàn tất. Hoàn tất lưu thời điểm thực tế, người xử lý trong nhật ký, chuyển phòng cần dọn và tạo hoặc dùng lại việc dọn đang mở.

Các file liên quan gồm DonPhongController, PhongController, BaoTriRequest, QuanLyPhong, LichBaoTri, SuCoPhong, TonPhong, NhanPhongTaiQuay, GiaHanLuuTru, BaoCaoCongSuat, BangLeTanController, routes/web.php, các trang LeTan/DonPhong/DanhSach và QuanTri/Phong/BaoTri, BieuMau cùng nhatKy.js. PROJECT_SPEC và DATABASE_DESIGN đã đồng bộ quy tắc. Dùng bảng hiện có và nhật ký, không cần đổi cấu trúc MySQL.

Ngày kết thúc dự kiến vẫn dùng để tính lịch tương lai. Khi lịch mở đã đến hạn mà chưa hoàn tất, hệ thống tiếp tục khóa bán cả phần tương lai, hiển thị quá hạn và yêu cầu quản trị xử lý. Các đêm đã xếp phòng và khách đang ở được kiểm tra trước khi lưu lịch. Lịch đã đóng chỉ để xem, sự cố mới lập lịch mới. Dữ liệu hoàn tất cũ thiếu thời điểm thực tế dùng khoảng ngày đã lưu.

Đã chạy php artisan test --compact trên MySQL thử nghiệm, đạt 141 ca với 2.812 kiểm chứng. npm.cmd run build đạt. Chrome thử ở 1440 và 390 px, quay lại hộp xác nhận và chạy luồng lập lịch, bắt đầu, hoàn tất, lễ tân tiếp nhận, bắt đầu theo dõi và xác nhận sạch. Các ca tự động kiểm tra quyền, lịch quá hạn, sự cố chưa xử lý, chặn hoàn tất sai trình tự và lịch ảnh hưởng đơn.

### Giữ ngữ cảnh khi đặt từ chi tiết loại phòng
Trang NguoiDung/LoaiPhong/ChiTiet.jsx cho chọn ngày, số phòng và khách mỗi phòng, kiểm tra giá/tồn trước khi tiếp tục đặt đúng loại đang xem. Sửa điều kiện sau khi báo giá sẽ ẩn nút tiếp tục cho đến khi khớp kết quả kiểm tra. NguoiDung/DatPhong/TaoMoi.jsx hiển thị loại đã chọn dưới dạng thông tin với nút Đổi loại phòng, giữ tính năng nhiều phòng và giao diện chọn loại của quầy. Build Vite đạt. 14 ca PhongCongKhaiTest, TimPhongTest, DatPhongOnlineTest và DatPhongTaiQuayTest đạt với 555 kiểm chứng. Chrome trên dữ liệu thử ở 1440 và 390 px đã thử chọn ngày/khách tại chi tiết, xem giá, giữ ngày và loại khi chuyển sang đặt phòng, ẩn báo giá cũ khi sửa điều kiện và đổi loại phòng rõ ràng.

### Áp dụng biểu trưng An Nhiên

Dùng ảnh biểu trưng do người dùng cung cấp trong ThuongHieu.jsx, chỉnh kích thước bằng trang-chu.css. Thành phần được dùng ở trang khách, đăng nhập và khu vực nhân viên. Build Vite thành công. Chrome kiểm tra trang chủ, phòng và đăng nhập ở 1440 và 390 px, ảnh tải thành công và không tràn ngang. Khu vực nhân viên dùng cùng thành phần, chưa kiểm tra trực tiếp sau thay đổi.

### Email chúc mừng nâng hạng VIP

Đạt kiểm thử tự động. TichLuyThanhVien cập nhật hạng trong transaction, khóa hồ sơ khách và ghi yêu cầu email khi chuyển THUONG sang VIP. EmailDatPhong dùng chung cơ chế lưu thư chờ, gửi sau commit, khóa gửi và thử lại qua lệnh dat-phong:gui-email. Ưu tiên email tài khoản, khách vãng lai dùng email hồ sơ, thiếu email hợp lệ được ghi nhật ký bỏ qua. ThongBaoLenHang.php và emails/len-hang.blade.php chứa tên, số đêm, hạng và phần trăm giảm tại thời điểm nâng hạng.

File thay đổi gồm app/Services/TichLuyThanhVien.php, app/Services/EmailDatPhong.php, app/Mail/ThongBaoLenHang.php, resources/views/emails/len-hang.blade.php, tests/Feature/T35T38Test.php và docs/PROGRESS.md. Chạy php artisan test --compact đạt 144 ca với 2.825 kiểm chứng. Sau khi tăng kiểm chứng rollback, nhóm T35T38Test đạt 12 ca với 195 kiểm chứng. Pint đã định dạng file test. Các ca mới kiểm tra dưới ngưỡng, vừa đủ ngưỡng, không gửi trùng khi tính lại, email tài khoản và hồ sơ, mức giảm cấu hình, lỗi gửi rồi thử lại, rollback và thiếu email. Dùng Mail fake/mock và mailer array trong cơ sở dữ liệu thử riêng. Chưa xác minh thư VIP tới hộp Gmail thật. SMTP có thể tiếp nhận thư trước khi kết nối báo lỗi hoặc trước khi ứng dụng ghi dấu đã gửi, nên trường hợp gián đoạn này vẫn có khả năng gửi lặp khi thử lại.

### Giao diện email khách hàng

Thêm mẫu HTML cho email xác nhận/hủy đặt phòng và email nâng hạng VIP, giữ bản văn bản cho ứng dụng email hỗ trợ văn bản. Thư đặt phòng có nút đến chi tiết đơn hoặc nhận phiếu tại quầy theo đường dẫn hiện có. File thay đổi gồm app/Mail/ThongBaoDatPhong.php, app/Mail/ThongBaoLenHang.php, resources/views/emails/dat-phong-html.blade.php, resources/views/emails/len-hang-html.blade.php, tests/Feature/T35T38Test.php và docs/PROGRESS.md. Kiểm tra php artisan test --compact --filter=T35T38Test đạt 13 ca, 200 kiểm chứng, gồm trạng thái xác nhận/hủy, nút và giá. Chưa kiểm tra giao diện trong Gmail thực tế.

### Sửa thông báo họ tên khách đặt phòng

Bổ sung tên tiếng Việt cho các trường lồng nhau trong lang/vi/validation.php, xóa lỗi họ tên tương ứng khi nhập lại trong resources/js/pages/NguoiDung/DatPhong/TaoMoi.jsx. Bổ sung kiểm tra thông báo qua luồng đặt phòng trong tests/Feature/DatPhongOnlineTest.php. npm.cmd run build thành công, php artisan test --compact --filter=DatPhongOnlineTest đạt 11 ca và 326 kiểm chứng. Chưa kiểm tra trực tiếp trên trình duyệt.

### Giao diện theo mẫu An Nhiên

Cập nhật trang chủ, danh sách và chi tiết loại phòng, đầu hiệu và chân trang, các layout công khai, tài khoản và nhân viên, bảng lễ tân và stylesheet trang-chu.css. Ảnh courtyard.webp, veranda.webp và an-nhien-brand.webp lấy từ bộ mẫu. Thanh tìm kiếm dùng GET /phong với các tham số hiện có. Danh sách khách đến và khách đi trình bày theo từng phòng, giữ liên kết đến đơn và thao tác xem phòng.

Đã chạy npm.cmd run build và php artisan test --compact (146 ca, 2.833 kiểm chứng). Trên Edge đã thử đổi ảnh, gửi tìm kiếm từ trang chủ, mở chi tiết phòng, đăng nhập, mở menu di động và bảng phòng. Đã mở 15 trang từ menu quản trị ở chiều rộng 390 và 1440 px, không ghi nhận lỗi JavaScript hoặc tràn ngang toàn trang. Chưa thao tác trực tiếp mọi biểu mẫu nghiệp vụ.

### Đối chiếu trang chủ với mẫu An Nhiên

Đã đối chiếu bản mẫu và trang Laravel trên Edge ở 390 px và 1440 px. Cập nhật TrangChu.jsx, TimPhongTrangChu.jsx, BieuTuongTrangChu.jsx và trang-chu-mau.css cùng hai ảnh deluxe.webp và an-nhien-logo.webp. Menu, ba ảnh bìa, thanh tìm phòng, thẻ loại phòng và mục trải nghiệm dùng bố cục của mẫu. Tra cứu đơn dẫn vào chức năng hiện có theo quyền. Trang chủ giới thiệu tối đa ba loại phòng và dùng ảnh Deluxe của mẫu khi danh mục Deluxe thiếu ảnh.

Build Vite thành công. ExampleTest đạt 4 ca với 56 kiểm chứng. Đã thử menu trên điện thoại, chuyển slide, mở và đóng thư viện ảnh, chọn hai phòng và kiểm tra số phòng trong URL kết quả ở cả hai kích thước.

### Điều chỉnh font chữ

Thống nhất font chữ trang chủ với hệ chữ dùng chung, tăng khoảng cách dòng tiêu đề và bỏ khoảng cách chữ âm ở tiêu đề lớn để hiển thị dấu tiếng Việt rõ hơn. Font dự phòng cho tiêu đề dùng Times New Roman. Build Vite thành công, đã xem trang chủ ở 390 px và 1440 px, mở 15 trang nội bộ để kiểm tra tràn ngang và lỗi JavaScript. Chưa kiểm tra riêng từng trạng thái dữ liệu của mọi trang.

### Đồng bộ điều hướng giao diện khách

Đang làm. Dùng chung đầu trang và chân trang theo mẫu cho trang chủ, các trang công khai, hồ sơ và đăng nhập. Thêm điều hướng hồ sơ, lịch sử đặt phòng và đăng xuất trong hồ sơ. Chỉnh kiểu chữ và khung nội dung trang công khai. Đã chạy npm.cmd run build, ExampleTest đạt 4 ca. Trên Edge đã mở sáu trang công khai ở 390 và 1440 px, thử menu và không thấy lỗi JavaScript hay tràn ngang. Đã mở 15 trang từ menu quản trị. Chưa xác minh từng trạng thái tài khoản khách và chưa thiết kế lại toàn bộ nội dung từng trang nội bộ theo mẫu.

### Đồng bộ giao diện khách hàng

Cập nhật trang-chu.css, CongKhaiLayout, TaiKhoanLayout và các trang hồ sơ, loại phòng, lịch sử đặt phòng. Giao diện dùng cùng kiểu khung, nút, biểu mẫu và màu của An Nhiên. Trang chi tiết có khu vực chọn phòng cố định trên màn hình lớn, tiện nghi được trình bày thành nhãn. Lịch sử hiển thị hai cột trên màn hình lớn và một cột trên điện thoại. Đã giữ các biểu mẫu và route nghiệp vụ.

npm.cmd run build thành công. DatPhongOnlineTest đạt 11 ca với 326 kiểm chứng. Kiểm tra trình duyệt trên màn hình 390 px và 1440 px cho trang công khai, đăng nhập, hồ sơ, lịch sử và trang nhập đặt phòng, không phát hiện lỗi JavaScript hoặc tràn ngang toàn trang. Đã thử tìm phòng, đổi ảnh và lựa chọn số phòng. Chưa kiểm tra trực quan từng trạng thái đổi hủy, OTP và thanh toán thực tế.

### Đưa đăng xuất lên đầu trang

Thêm menu tài khoản trên đầu trang với liên kết hồ sơ hoặc khu vực làm việc, lịch sử đặt phòng của khách và thao tác đăng xuất. Bỏ nút đăng xuất ở chân trang. Đã chạy npm.cmd run build và thử mở menu, đóng bằng Escape, đăng xuất bằng tài khoản khách trên Edge ở 390 px và 1440 px.

### Thông tin liên hệ ở chân trang

Cập nhật ChanTrang.jsx, thay các liên kết điều hướng ở chân trang bằng email, điện thoại, Facebook và Zalo do người dùng cung cấp. Đã build Vite thành công, kiểm tra địa chỉ liên kết và tràn ngang ở kích thước 390 px và 1440 px.

### Tinh chỉnh đầu trang An Nhiên

Tham khảo cách Aman và Four Seasons làm nổi bật thao tác đặt phòng. Đầu trang dùng nền ngà, điều hướng chữ và gạch vàng ở mục hiện tại. Nút Tìm phòng chuyển đến biểu mẫu chọn ngày trên trang chủ. Trên điện thoại, menu và tài khoản dùng nút biểu tượng có tên truy cập. Tệp sửa gồm DauTrang.jsx, TimPhongTrangChu.jsx, trang-chu-mau.css và PROGRESS.md.

Vite build thành công. ExampleTest và PhongCongKhaiTest đạt 5 ca với 95 kiểm chứng. Kiểm tra trên Edge từ 320 đến 1440 px, gồm menu thu gọn, đóng bằng Escape, mục Phòng nghỉ, liên kết Trải nghiệm và nút Tìm phòng. Đã kiểm tra menu tài khoản khách và quản trị viên sau khi đăng nhập.

### Thiết kế lại khu vực quản trị

Áp dụng bố cục theo mẫu với sidebar xanh, menu theo nhóm, mục đang mở nổi bật và nút đăng xuất trên thanh đầu trang. Trang tổng quan hiển thị phòng vật lý đang hoạt động, đêm phòng từ đơn tạo hôm nay đã xác nhận, thực thu sau hoàn tiền, liên kết thao tác nhanh và hoạt động gần đây. Ngày báo cáo tính theo giờ Việt Nam. Các trang quản trị dùng chung kiểu bảng, biểu mẫu và vùng thông báo. Bộ lọc doanh thu hiển thị lỗi cạnh trường ngày khi chọn khoảng ngày không hợp lệ.

Tệp thay đổi gồm NhanVienLayout.jsx, QuanTri/TrangChu.jsx, QuanTri/BaoCao/DoanhThu.jsx, quan-tri.css, BieuTuongTrangChu.jsx, nhatKy.js, KhuVucController.php, BaoCaoTest.php và PROGRESS.md. Build Vite, Pint theo tệp và toàn bộ 147 ca kiểm thử Laravel đạt với 2.859 kiểm chứng. Đã mở 16 trang từ sidebar trên Edge ở 390 và 1440 px, kiểm tra tổng quan ở 320 px, bộ lọc tài khoản không có kết quả, khoảng ngày sai, liên kết báo cáo, đăng xuất và quyền lễ tân. Chưa thao tác qua mọi biểu mẫu quản trị trong trình duyệt.

Ngày 17/12/2026, cập nhật `NhanVienLayout.jsx` để lễ tân dùng cùng bố cục sidebar, biểu tượng và thanh tài khoản với quản trị, tiếp tục lọc menu theo quyền. Build Vite và `php artisan test --filter=NhanVienTest` đạt 4 ca với 70 kiểm chứng. Edge kiểm tra layout tổng quan với dữ liệu mô phỏng lễ tân ở 390 và 1440 px, quản trị ở 1440 px, menu điện thoại và đóng bằng Escape. Chưa kiểm tra đầy đủ các trang nghiệp vụ bằng tài khoản thật trong lượt này.

### Hiệu ứng tải An Nhiên

Thay thanh tiến trình mặc định của Inertia bằng thẻ giữa màn hình có biểu trưng, vòng xoay màu vàng và chữ Đang tải. Thẻ xuất hiện sau 180 ms với tác vụ có báo tiến trình, tự ẩn khi hoàn tất hoặc hủy và hỗ trợ chế độ giảm chuyển động. Tệp sửa gồm app.jsx, DangTai.jsx, dang-tai.css và PROGRESS.md.

Build Vite thành công. ExampleTest, PhongCongKhaiTest và PhanQuyenTest đạt 11 ca với 246 kiểm chứng. Edge ở 390 px và 1440 px đã kiểm tra chuyển trang chậm và nhanh, đổi trang khi đang tải, gửi biểu mẫu trả lỗi và chế độ giảm chuyển động.

### Chỉnh chữ chi tiết đặt phòng

Thống nhất font tiêu đề, tách mã đặt phòng cho dễ đọc và hiển thị trạng thái dịch vụ bằng tiếng Việt. Cần kiểm tra build và trình duyệt.

### Tự chuyển ảnh trang chủ

Trang chủ tự chuyển giữa ba ảnh mỗi 6 giây, có nút dừng/bật và giữ nút chuyển thủ công. Người dùng bật giảm chuyển động có thể chủ động bật tự chuyển. Đã build Vite và kiểm tra trên Edge ở 390 và 1440 px, gồm tự chuyển, tạm dừng, chuyển tay và chế độ giảm chuyển động.

### Chế độ sáng và tối

Thêm nút đổi màu trong đầu trang khách, thanh công cụ nội bộ và màn hình hóa đơn. Lần đầu dùng giao diện sáng. Trang đọc lựa chọn của trình duyệt trước khi nạp giao diện và đồng bộ khi đổi màu ở tab khác.

Các file giao diện gồm `DoiCheDoMau.jsx`, `BieuTuongTrangChu.jsx`, `DauTrang.jsx`, `NhanVienLayout.jsx`, `HoaDon/ChiTiet.jsx`, `app.jsx`, `app.blade.php` và `che-do-mau.css`.

Đã chạy `npm run build` và `php artisan test --filter="ExampleTest|PhongCongKhaiTest|PhanQuyenTest"` (11 ca, 246 kiểm chứng). Đã kiểm tra bằng Edge việc đổi màu bằng bàn phím, giữ lựa chọn qua Inertia và tải lại, đồng bộ hai tab, trang chủ ở 320/390/1440 px, bảng quản trị ở 390/1440 px, biểu mẫu đăng nhập báo lỗi, danh sách đơn, biểu đồ doanh thu, menu thao tác và danh sách tài khoản trống. Các màn hình nội bộ trong lượt kiểm tra trình duyệt dùng tài khoản quản trị.

### Nút Tìm phòng trên thanh điều hướng

Cập nhật `DauTrang.jsx`, `trang-chu-mau.css` và `che-do-mau.css`. Nút có biểu tượng tìm kiếm, dáng bo tròn và màu riêng cho giao diện sáng/tối. Đã build Vite và kiểm tra trên Edge từ 320 đến 1440 px, gồm trạng thái rê chuột và dùng Enter từ danh sách phòng về khung tìm phòng.

### Tinh gọn nhật ký quản trị

Trang nhật ký, bộ lọc và hoạt động gần đây dùng chung truy vấn trong NhatKyThaoTac, NhatKyController và KhuVucController. DonPhongController và DanhGiaController lưu trạng thái dọn phòng, đánh giá và phản hồi ở bản ghi nghiệp vụ. EmailDatPhong giữ dòng chờ để gửi lại, giải phóng dòng chờ sau khi gửi thành công và ghi tối đa một lỗi vận chuyển cho mỗi thư. Các dấu đã xử lý của phiên bản cũ vẫn có hiệu lực. Lịch sử hiện có không được dọn hàng loạt.

Đổi nút Xóa bộ lọc trong QuanTri/NhatKy/DanhSach.jsx, thêm biểu tượng trong BieuTuongTrangChu.jsx, bổ sung nhãn nghiệp vụ trong nhatKy.js và cập nhật EMAIL_DEMO.md. Bổ sung hoặc cập nhật ca kiểm thử trong NhatKyTest, DatPhongTaiQuayTest, T35T38Test và XuLyYeuCauTest. Build Vite đạt. Chạy toàn bộ php artisan test trên MySQL test đạt 148 ca, 2866 kiểm chứng. Kiểm tra Edge ở 1440 px sáng và 390 px tối với dữ liệu thật, kết quả tìm kiếm trống và đặt lại bộ lọc bằng bàn phím.

Danh sách, bộ lọc và tổng quan quản trị dùng danh mục sự kiện vận hành trong NhatKyThaoTac. Danh mục bao gồm quyết định về đơn, nhận trả phòng, thu và hoàn tiền, phòng có thể bán, chính sách giá và quyền truy cập. TaiKhoanController, HoSoController, KhachTaiQuayController, KhoiPhucMatKhau, QuanLyNhanVien và VnPaySandbox đã bỏ các lần ghi nhật ký cho thao tác cá nhân hoặc bước khởi tạo giao dịch. Dữ liệu phục vụ gửi lại email và chốt phí vẫn được lưu cho nghiệp vụ. Nhãn tiếng Việt được bổ sung trong nhatKy.js. Không xóa lịch sử cũ.

NhatKyTest và PhanQuyenTest kiểm tra cả việc ngừng ghi hồ sơ cá nhân và lọc sự kiện khỏi nhật ký, lựa chọn bộ lọc và tổng quan. Chạy php artisan test trên MySQL test đạt 148 ca với 2872 kiểm chứng. Build Vite thành công. Đã thử danh sách có dữ liệu trên Edge ở 1440 px, trạng thái trống, xóa bộ lọc và lỗi khoảng ngày ở 390 px.

### Nút thao tác quản trị

Quan-tri.css định dạng nút chính, nút phụ, tiêu điểm bàn phím và vùng chạm trên thiết bị cảm ứng. ThaoTac.jsx, thao-tac.css và BieuTuongTrangChu.jsx dùng biểu tượng nét cho menu thao tác. Các trang tài khoản, phòng, loại phòng, khuyến mãi, dịch vụ và nhật ký bổ sung biểu tượng hoặc nút phụ theo thao tác hiện có.

Đã chạy npm run build và php artisan test (148 ca đạt). Kiểm tra trang tài khoản trên Edge ở 1440 và 390 px với hai chế độ sáng, tối. Menu ba chấm mở bằng Enter, đóng bằng Escape và trả tiêu điểm về nút. Đã thử lọc về danh sách trống, xóa bộ lọc và gửi khoảng ngày sai ở trang nhật ký.

Trang tài khoản truyền trạng thái cảnh báo vào ThaoTac.jsx cho thao tác khóa. Điều chỉnh che-do-mau.css để màu chữ cảnh báo hiển thị đúng trên nền tối. Đã build Vite, chạy NhanVienTest (4 ca đạt), kiểm tra màu trước và khi rê chuột rồi mở và đóng hộp xác nhận trên Edge ở 1440 px sáng và 390 px tối.

Trong che-do-mau.css, logo dùng tông ngà ở chế độ tối cho đầu trang, chân trang, thanh bên nội bộ và thẻ tải. Đã build Vite và xem ảnh chụp trên Edge của đầu trang, chân trang và thanh bên quản trị, gồm kích thước máy tính và điện thoại.

### Kế hoạch trợ lý An Nhiên

Ngày 17/12/2026, thêm [kế hoạch chatbot](KE_HOACH_CHATBOT.md). Đã đối chiếu luồng tìm phòng, cấu hình cọc, trang khách và phân quyền bằng `rg` và `Get-Content`. Đã kiểm tra 10 liên kết nội bộ bằng `Test-Path` và rà soát thay đổi bằng `git diff --check`. Chỉ cập nhật tài liệu, chưa triển khai hoặc thử gọi API.

### Trợ lý khách sạn · Đang làm

Đã thêm khung hỗ trợ trong TroLyKhachSan.jsx và tro-ly-khach-san.css, gắn vào TrangChu.jsx và CongKhaiLayout.jsx. Các nút mở danh sách phòng, hướng dẫn chính sách và liên hệ lễ tân hoạt động. npm run build và git diff --check thành công. Kiểm tra Edge tại trang chủ kích thước 1440 và 390 px, mở khung và chọn liên hệ thành công. Chưa kiểm tra đủ chế độ sáng/tối, các trang khác và trạng thái lỗi. Chưa tích hợp Gemini, ô nhập tự do, tìm tồn, báo giá, giới hạn API hay kiểm thử hội thoại theo kế hoạch.

### Trợ lý khách sạn · Bản tư vấn và báo giá

Đã nối TroLyKhachSan.jsx với POST /tu-van, TuVanController và GeminiTuVan. Cấu hình Laravel đọc GEMINI_API_KEY từ .env, hỗ trợ đổi GEMINI_MODEL và GEMINI_DAILY_LIMIT (mặc định 100 lần gọi/ngày cho cả website). Điền khóa rồi lưu file. Nếu máy chủ dùng cache cấu hình, chạy php artisan config:clear. Khóa trống vẫn dùng được các mục tư vấn cơ bản và biểu mẫu tra phòng. Luồng chat dùng lại giá, tồn và cọc của trang phòng. Đề xuất chia đều khách giữa các phòng cùng loại.

Build Vite thành công. TuVanTest, BaoGiaTest, TimPhongTest và TonPhongTest đạt 6 ca, 146 kiểm chứng trên kết nối MySQL test. Edge ở 390 px tối và 1440 px sáng đã gửi câu hỏi, tìm phòng cho 4 khách, xem thẻ giá và đặt lại hội thoại. Các ca Gemini đã dùng phản hồi mô phỏng gồm hai lượt hỏi, lỗi nhà cung cấp và giới hạn ngày. Cần khóa có hạn mức để xác minh cuộc hội thoại thật.

Trợ lý nhận diện hai vợ chồng, số đêm và ngân sách khi AI bỏ sót. Form tự tính ngày trả. TuVanTest đạt 5 ca, Vite build thành công. Thử câu hỏi thực tế trên Edge 390 px cho kết quả 2 khách, 2 đêm, ngân sách 3.000.000 đồng.

Đã sửa TimPhong::boLoc để chấp nhận ngân sách chỉ có giá tối đa khi mở chi tiết từ chatbot. TuVanTest và TimPhongTest đạt 6 ca, 137 kiểm chứng. Đã bấm Xem phòng trong Edge với 2 khách, 2 đêm, ngân sách 3 triệu và mở đúng chi tiết phòng.

Trợ lý nhận câu hỏi hotline, SĐT và tổng đài, trả số từ cấu hình khách sạn dùng chung với chân trang và nút liên hệ. Các câu chưa hiểu được hỏi lại chủ đề. TuVanTest đạt 6 ca, build Vite thành công. Đã thử từ form tìm phòng sang câu hỏi hotline trên Edge ở 390 và 1440 px, kiểm tra số hiển thị, liên kết gọi và form được đóng.

Mở rộng Trợ lý An Nhiên cho khách trước, trong và sau kỳ nghỉ. ThongTinTuVan tổng hợp dịch vụ hiện hành, tiện nghi, hạng, điều khoản và hướng dẫn hỗ trợ. Trong config/tu_van.php có thể bổ sung câu trả lời đã xác nhận. GeminiTuVan chọn các mục phù hợp với câu hỏi và chủ đề trước đó. TuVanController và TroLyKhachSan hiển thị hỗ trợ hoặc liên hệ lễ tân khi thiếu thông tin. Đã build Vite, chạy TuVanTest và TimPhongTest (9 ca đạt), thử danh mục dịch vụ trên Edge 390 và 1440 px và câu hỏi thú cưng trên điện thoại.

Tư vấn theo tình huống: GeminiTuVan soạn lời trả lời từ thông tin công khai và tối đa 4 lượt hỏi đáp gần nhất trong phiên. TuVanController hiển thị câu tư vấn kèm thao tác phù hợp, tra giá và tồn bằng dịch vụ hiện có. Bắt đầu lại xóa ngữ cảnh. Đã build Vite, chạy TuVanTest và TimPhongTest (10 ca đạt, 175 kiểm chứng), thử Gemini thật qua giao diện với tình huống gia đình đến lúc 9h và đổi sang 13h. Có ghi nhận lỗi 503 tạm thời từ nhà cung cấp trong lúc kiểm tra.

Đã rút gọn thông tin liên hệ trong chatbot thành số điện thoại và liên kết Zalo, cập nhật lời tư vấn mẫu và hướng dẫn Gemini. Đã build Vite, chạy TuVanTest (9 ca đạt) và thử hỏi hotline trên Edge ở 390 và 1440 px.

Đã chỉnh giao diện chat trong TroLyKhachSan.jsx, BieuTuongTrangChu.jsx và tro-ly-khach-san.css. Dùng ảnh hiên nhà ở màn chào, thu gọn chủ đề trong hội thoại, cố định ô nhập và phân biệt hai bên tin nhắn. Vite build thành công. Đã xem ảnh màn chào, thử form tra phòng, hỏi hotline, đặt lại hội thoại, lỗi giới hạn lượt và đóng khung trên Edge ở 390 px tối và 1440 px sáng.

Trợ lý ưu tiên câu trả lời sẵn trong ThongTinTuVan, sau đó kiểm tra phạm vi trước khi gọi Gemini trong TuVanController. GeminiTuVan phân loại thêm out_of_scope với trường hợp dễ nhầm. TuVanTest và TimPhongTest đạt 12 ca, 193 kiểm chứng. Đã thử trên giao diện ba luồng: giờ nhận phòng, câu bóng đá ngoài phạm vi và tư vấn gia đình có bé đến sớm.

Đã thử trực tiếp câu hỏi ăn sáng giá nhiêu, hỏi tiếp 2 suất và đổi chủ đề sang World Cup. Kết quả lần lượt là 80.000 đồng/suất, 160.000 đồng và thông báo phạm vi hỗ trợ. TuVanTest và TimPhongTest đạt 13 ca, 199 kiểm chứng, gồm kiểm tra số lần gọi Gemini.

Chatbot chuyển câu chưa có đáp án mẫu đến Gemini để xét phạm vi theo ngữ cảnh và tư vấn trong cùng lượt, kể cả khi thiếu từ khóa. Đã thử yêu cầu chuẩn bị hoa và thiệp qua giao diện thật. TuVanTest và TimPhongTest đạt 14 ca, 206 kiểm chứng.

Khi khách hỏi đơn đã tạo chưa sau khi bấm xác nhận, chatbot hướng dẫn đối chiếu trong Đặt phòng của tôi ngay cả khi Gemini gián đoạn. Đã thử câu hỏi trên giao diện và thấy liên kết lịch sử đơn. TuVanTest và TimPhongTest đạt 15 ca, 212 kiểm chứng.

### Trợ lý khách sạn · Hội thoại theo tình huống · 22/12/2026

Đã bổ sung ví dụ hội thoại và hướng dẫn phân loại cho Gemini, kết hợp cách nhận diện tiếng Việt trong Laravel. Bot phân biệt chờ cọc, chờ xác nhận, cọc quá hạn, hủy, hoàn tiền, đến trễ, khách không đến và trả phòng muộn. Mốc giờ lấy từ cấu hình. Đối với đơn cụ thể, bot hướng khách đến chi tiết đơn để kiểm tra. Việc huấn luyện lại mô hình và thu thập lịch sử khách làm dữ liệu huấn luyện nằm ngoài phạm vi thay đổi.

Bot giữ tiêu chí trong phiên, hiểu câu trả lời ngắn, thay đổi số người, phòng và đêm, ngày tương đối, ngân sách mỗi đêm hoặc cả kỳ. Khi khách thay đổi lựa chọn, máy chủ tra lại tồn và giá. Bot dùng báo giá vừa hiển thị để trả lời câu hỏi về lựa chọn rẻ nhất và tiền cọc. Màn chào cho biết khi còn ngữ cảnh và cho phép bắt đầu lại. Các thao tác đặt, hủy và xác nhận thanh toán vẫn do luồng nghiệp vụ hiện có xử lý.

Đã sửa `app/Http/Controllers/TuVanController.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `app/Services/{GeminiTuVan,ThongTinTuVan,TieuChiTuVan}.php`, `resources/js/components/TroLyKhachSan.jsx`, `resources/css/tro-ly-khach-san.css`, `tests/Feature/TuVanTest.php` và `docs/PROGRESS.md`.

`npm.cmd run build` thành công. Một lượt kiểm thử chạy đồng thời lúc Vite thay manifest bị lỗi thiếu manifest. Chạy lại sau khi dựng xong bằng `php artisan test --compact --colors=never tests/Feature/TuVanTest.php` đạt 22 ca với 280 kiểm chứng. `php artisan test --compact --colors=never` trên MySQL thử nghiệm đạt 186 ca với 3.940 kiểm chứng. `vendor/bin/pint.bat --test` trên 6 tệp PHP và `git diff --check` đạt.

Đã dùng Chrome qua Playwright ở 390 px và 1440 px, kiểm tra sáng và tối với dữ liệu giả. Đã thử hỏi báo giá, gửi biểu mẫu, đổi ngày, hỏi tiếp tiền cọc, xử lý ngày sai, tải lại và xóa ngữ cảnh. Hai lượt Gemini thật qua ứng dụng đều trả HTTP 200 cho tình huống gia đình hai người lớn và một bé tìm phòng rồi hỏi nhận phòng sớm. Đã thử riêng khi thiếu khóa. Dữ liệu mô phỏng được hoàn tác, các tệp và phiên thử đã được dọn. Câu hỏi ngoài các tình huống đã nhận diện vẫn phụ thuộc khả năng và hạn mức của Gemini.

### Trợ lý khách sạn · Giữ hội thoại khi chuyển trang · 22/12/2026

Đã kiểm tra trên local. Laravel lưu 20 lượt hỏi đáp gần nhất theo phiên và chủ sở hữu, tách riêng 4 lượt ngữ cảnh dành cho Gemini. Khi mở khung chat trên trang khác hoặc sau khi tải lại, giao diện gọi GET /tu-van/lich-su để khôi phục tin nhắn, thẻ báo giá và tiêu chí tìm kiếm đã gửi. Chỉ khôi phục được phần chữ còn lưu của các phiên trước bản cập nhật. Giá cũ là giá lúc tra cứu. Trang chi tiết kiểm tra lại giá và tồn phòng. Bắt đầu lại xóa lịch sử và ngữ cảnh.

Tệp cập nhật gồm routes/web.php, app/Http/Controllers/TuVanController.php, app/Http/Middleware/HandleInertiaRequests.php, resources/js/components/TroLyKhachSan.jsx, tests/Feature/TuVanTest.php và docs/PROGRESS.md.

Đã chạy npm.cmd run build, php artisan test --compact --colors=never tests/Feature/TuVanTest.php (25 ca, 342 kiểm chứng), php artisan test --compact --colors=never (189 ca, 4.002 kiểm chứng trên MySQL test), Pint cho controller, middleware và test, php -l routes/web.php. Đều đạt. Chrome qua Playwright ở 390 px sáng và 1440 px tối đã kiểm tra tìm Family 4 khách, mở chi tiết từ thẻ, tải lại, hỏi tiền cọc, đặt lại hội thoại, quay lại và khôi phục biểu mẫu ngày sai. Đã kiểm tra chuyển từ khách vãng lai sang tài khoản Thường, chuyển trang qua menu, thử lại khi tải lịch sử lỗi, đăng xuất và vào tài khoản VIP. Không gọi Gemini thật để khôi phục lịch sử. Chưa thử trên thiết bị di động vật lý.

### Trợ lý khách sạn · So sánh chi phí khi chia phòng · 22/12/2026

Đã kiểm tra trên local. Với yêu cầu tìm phòng rẻ hơn, máy chủ tra lại tồn và báo giá sau giảm cho cả nhóm. Chỉ so sánh với báo giá trước khi cùng ngày ở và số khách. Nếu vượt ngân sách, trợ lý nêu mức thấp nhất và khoản chênh, giữ giới hạn cũ và cho phép khách tìm lại theo tổng mới. Khi chưa đồng ý, không đưa thẻ đặt phòng vượt mức. Vẫn áp dụng quy tắc các phòng cùng loại và chia đều khách.

Tệp cập nhật gồm app/Http/Controllers/TuVanController.php, resources/js/components/TroLyKhachSan.jsx, tests/Feature/TuVanTest.php và docs/PROGRESS.md.

Đã chạy npm.cmd run build, php artisan test --compact --colors=never tests/Feature/TuVanTest.php (29 ca, 415 kiểm chứng), php artisan test --compact --colors=never (193 ca, 4.075 kiểm chứng trên MySQL test), Pint cho controller và test. Đều đạt. Chrome qua Playwright 390 px sáng và 1440 px tối đã kiểm tra 4 khách từ 23 đến 26/12/2026, chuyển từ Family sang 2 Standard, tiết kiệm 900.000 ₫, vượt 600.000 ₫ khi giới hạn 3 triệu. Đã thử tải lại, chấp nhận ngân sách mới, mở chi tiết, không đủ phòng và giả lập lỗi 503. Khi chạy liên tục gặp giới hạn 429, đã chạy lại thành công sau khi hết thời gian chờ. Không gọi Gemini thật cho phép so sánh này. Chưa thử trên thiết bị di động vật lý.

### Trợ lý khách sạn · Điều chỉnh kích thước khung chat · 22/12/2026

Khung neo ở góc dưới bên phải. Kéo cạnh trái, cạnh trên hoặc góc trên trái bằng chuột hay cảm ứng. Nút − và + thay đổi mỗi chiều 60 px mỗi lần trong khoảng 340 × 420 đến 680 × 800 px. Màn hình hẹp hoặc thấp ưu tiên phần hiển thị khả dụng. Lưu kích thước đã chọn trong sessionStorage của tab. Khung rộng bố trí ảnh và giá phòng cạnh nhau.

Tệp cập nhật gồm resources/js/components/TroLyKhachSan.jsx, resources/js/components/useKichThuocTroLy.js, resources/js/components/BieuTuongTrangChu.jsx, resources/css/tro-ly-khach-san.css và docs/PROGRESS.md.

Đã chạy npm.cmd run build và php artisan test --compact --colors=never tests/Feature/TuVanTest.php (29 ca đạt, 415 kiểm chứng). Đã kiểm tra Chrome qua Playwright ở 1440 px tối, 390 và 320 px sáng, chuyển sang 720 × 350 px và trở lại. Đã thử kéo, nút điều chỉnh, bàn phím, giới hạn hai chiều, giữ bản nháp khi đổi cỡ, đóng mở, trạng thái chào, tìm phòng, xem báo giá, chuyển trang chi tiết, tải lại, giả lập lỗi 503 khi lấy lịch sử rồi thử lại. Cảm ứng được mô phỏng trên Chrome, chưa thử với điện thoại vật lý.

### Trợ lý khách sạn · Câu hỏi thường gặp và tư vấn báo giá · 23/12/2026

Đã kiểm tra trên local. Kho cấu hình hiện có 24 chủ đề và 154 cụm từ, gồm cả chủ đề chưa có thông tin xác nhận. Bổ sung ví dụ tiếng Việt trong hướng dẫn Gemini và tính toán tại máy chủ theo mục đích hỏi. Khi tra phòng, hệ thống so sánh tổng tiền, cách chia nhóm và tiện nghi theo danh mục. Có thể hỏi tiếp tiền bình quân, chênh lệch, cọc và tiền phòng sau cọc. Giới hạn ngữ cảnh theo phiên, không huấn luyện lại mô hình hay thu thập hội thoại để huấn luyện. Khi chỉ đổi ngày, không tự gán ngân sách 0 từ phản hồi Gemini.

Để bổ sung nội dung, cập nhật tu_khoa và noi_dung trong config/tu_van.php theo thông tin lễ tân xác nhận. Chủ đề chưa rõ giữ nội dung trống để hướng khách tới lễ tân. Bổ sung câu mẫu trong tests/Feature/CauHoiTuVanTest.php và chạy php artisan test --compact --colors=never --filter=TuVanTest. Giá, giờ, tồn phòng, tỷ lệ cọc và phí hủy tiếp tục dùng dữ liệu nghiệp vụ tương ứng.

Tệp thay đổi gồm config/tu_van.php, app/Http/Controllers/TuVanController.php, app/Services/GeminiTuVan.php, app/Services/ThongTinTuVan.php, app/Services/TieuChiTuVan.php, app/Services/TuVanBaoGia.php, tests/Feature/CauHoiTuVanTest.php, tests/Feature/TuVanTest.php và docs/PROGRESS.md.

Đã chạy php artisan test --compact --colors=never --filter=TuVanTest (84 ca, 799 kiểm chứng, gồm 49 cách hỏi khi không có AI), php artisan test --compact --colors=never (248 ca, 4.459 kiểm chứng trên MySQL test) và Pint --test cho các tệp PHP trên. Đều đạt. Chrome qua Playwright ở 1440 px và 390 px đã thử với Gemini thật, dùng câu mẫu tự soạn, kiểm tra hỏi đổi ngày, Standard và Deluxe, tiền mỗi người, cọc và tiền còn lại, nhận sớm, xếp phòng cạnh nhau và gửi xe. Không thử trên điện thoại vật lý.

<a id="t38-sao"></a>
### T38 · Tên người đánh giá và chọn sao · 24/12/2026

Trang loại phòng hiển thị tên hiện tại của tài khoản chủ đơn, giờ Việt Nam, số sao, bình luận và phản hồi. Nếu thiếu tên tài khoản, dùng “Khách lưu trú”. Trang đơn báo trước tên công khai và cho khách tự chọn 1–5 sao bằng chuột, cảm ứng hoặc bàn phím. Trang nhân viên dùng cùng biểu tượng sao.

Tệp thay đổi gồm `app/Http/Controllers/PhongCongKhaiController.php`, `resources/js/components/DanhGia.jsx`, `resources/css/danh-gia.css`, `resources/js/pages/{NguoiDung/LoaiPhong/ChiTiet,NguoiDung/DatPhong/ThanhCong,LeTan/DonDatPhong/ChiTiet}.jsx`, `tests/Feature/T35T38Test.php`, `docs/PROGRESS.md` và [ảnh demo](demo-danh-gia/).

- `php artisan test --compact --colors=never --filter="T35T38Test|PhongCongKhaiTest|DatPhongOnlineTest|QuanLyDonDatPhongTest|TimPhongTest"` đạt 32 ca, 1.107 kiểm chứng trên MySQL test. Đã kiểm tra chủ đơn, trạng thái hoàn tất, điểm ngoài phạm vi, gửi lại, bỏ trống bình luận, tên tài khoản, các trường công khai và đơn hai phòng cùng loại. Chỉ quản trị viên phản hồi được và hệ thống lưu đúng người phản hồi.
- `npm.cmd run build`, `vendor\bin\pint.bat --test app/Http/Controllers/PhongCongKhaiController.php tests/Feature/T35T38Test.php` và `git diff --check` đạt.
- Chrome qua Playwright ở 1200, 390 và 320 px với dữ liệu thử riêng. Đã kiểm tra danh sách trống, lỗi chưa chọn sao, xem trước, phím mũi tên, chạm cả năm mức và gửi 4 sao. Đánh giá hiện đúng trên đơn và trang phòng. Đặt lại khi hết chỗ báo không thể đặt và không tạo thêm đơn. Đã dọn dữ liệu thử.
- Đã kiểm tra giao diện khách trên trình duyệt mô phỏng điện thoại. Chưa kiểm tra trực quan trang nhân viên và trường hợp đổi giá khi đặt lại trong lượt này.

### 25/12/2026 — T16 · Nút xóa bộ lọc phòng

- Trang Phòng nghỉ dùng nút “Xóa bộ lọc” có viền, biểu tượng đặt lại và trạng thái khi rê chuột hoặc dùng bàn phím. Nút nằm cùng hàng với “Tìm phòng” ở cả giao diện sáng và tối.
- Trên màn hình rộng tối đa 575 px, nút tư vấn thu gọn thành biểu tượng khi có nút xóa để tránh che thao tác.
- `npm.cmd run build` thành công. `php artisan test --compact --colors=never --filter="TimPhongTest|PhongCongKhaiTest|TuVanTest"` đạt 86 ca với 935 kiểm chứng.
- Đã kiểm tra trên Chrome qua Playwright ở 320, 390, 575, 576 và 1440 px. Đã thử xóa bằng chuột, dùng Enter khi không có kết quả, gửi thiếu ngày và mở lại trợ lý trên màn hình nhỏ.
