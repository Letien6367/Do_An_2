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
| [T05](tasks/T05.md) · Hồ sơ và đặt lại mật khẩu | F01 | T04 | Đạt · [nhật ký](#t05-03122026) |
| [T06](tasks/T06.md) · Phân quyền và bố cục cho từng vai trò | F01 F08 F09 F12 | T04 | Đạt · [nhật ký](#t06-03122026) |
| [T07](tasks/T07.md) · Ghi và tra cứu nhật ký thao tác | F12 | T06 | Đạt · [nhật ký](#t07-03122026) |
| [T08](tasks/T08.md) · Quản lý tài khoản nhân viên | F12 | T07 | Đạt · [nhật ký](#t08-03122026) |

## II. Danh mục, giá và phòng trống

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T09](tasks/T09.md) · Quản lý danh mục loại phòng | F11 | T07 | Đạt · [nhật ký](#t09-03122026) |
| [T10](tasks/T10.md) · Quản lý giá theo ngày và chính sách hủy | F11 | T09 | Đạt · [nhật ký](#t10-03122026) |
| [T11](tasks/T11.md) · Quản lý mã giảm giá và hạng thành viên | F06 F11 | T07 | Chưa làm |
| [T12](tasks/T12.md) · Trang công khai xem loại phòng | F02 | T09, T10 | Chưa làm |
| [T13](tasks/T13.md) · Tính báo giá từng đêm | F02 F03 F06 | T10, T11 | Chưa làm |
| [T14](tasks/T14.md) · Truy vấn tồn phòng và quy ước khóa | F02 F03 F08 F09 | T03 | Chưa làm |
| [T15](tasks/T15.md) · Quản lý phòng vật lý và lịch bảo trì | F09 F11 | T07, T09, T14 | Chưa làm |
| [T16](tasks/T16.md) · Tìm phòng và xem tổng giá | F02 | T12, T13, T14 | Chưa làm |

## III. Đặt phòng, thu tiền và đổi/hủy

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T17](tasks/T17.md) · Tạo phiếu đặt nguyên tử và chống gửi trùng | F03 | T07, T13, T14 | Chưa làm |
| [T18](tasks/T18.md) · Đặt phòng online, chọn trả tiền tại khách sạn | F03 F04 | T05, T06, T16, T17 | Chưa làm |
| [T19](tasks/T19.md) · Lịch sử và chi tiết đơn của khách | F05 | T18 | Chưa làm |
| [T20](tasks/T20.md) · Đặt tại quầy và tra cứu hồ sơ khách | F01 F08 F12 | T07, T17, T19 | Chưa làm |
| [T21](tasks/T21.md) · Giữ chỗ có hạn và tự giải phóng | F03 F04 | T17 | Chưa làm |
| [T22](tasks/T22.md) · Sổ thu, cọc và hoàn tiền tại quầy | F04 F10 | T07, T20 | Chưa làm |
| [T23](tasks/T23.md) · Đặt cọc online qua cổng sandbox | F04 | T18, T21, T22 | Chưa làm |
| [T24](tasks/T24.md) · Khách gửi yêu cầu đổi ngày hoặc hủy | F05 | T19 | Chưa làm |
| [T25](tasks/T25.md) · Xét duyệt yêu cầu đổi ngày | F05 F08 | T17, T20, T24 | Chưa làm |
| [T26](tasks/T26.md) · Duyệt hủy và xử lý khách không đến | F04 F05 F08 | T21, T22, T24 | Chưa làm |
| [T27](tasks/T27.md) · Email xác nhận và hủy đặt phòng | F04 | T18, T23, T26 | Chưa làm |

## IV. Vận hành khách sạn

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T28](tasks/T28.md) · Bảng lễ tân và sơ đồ phòng | F08 F09 | T06, T15, T20 | Chưa làm |
| [T29](tasks/T29.md) · Xếp phòng và làm thủ tục nhận phòng | F08 | T17, T28 | Chưa làm |
| [T30](tasks/T30.md) · Chuyển phòng trong kỳ lưu trú | F08 | T29 | Chưa làm |
| [T31](tasks/T31.md) · Gia hạn kỳ nghỉ | F08 | T13, T14, T29 | Chưa làm |
| [T32](tasks/T32.md) · Quản lý danh mục dịch vụ | F10 F11 | T07 | Chưa làm |
| [T33](tasks/T33.md) · Đặt và ghi nhận sử dụng dịch vụ | F03 F10 | T18, T29, T32 | Chưa làm |
| [T34](tasks/T34.md) · Trả từng phòng và chốt đêm thực ở | F08 F09 F10 | T22, T26, T29, T33 | Chưa làm |
| [T35](tasks/T35.md) · Quyết toán và phát hành hóa đơn | F05 F10 | T22, T26, T33, T34 | Chưa làm |
| [T36](tasks/T36.md) · Tích lũy đêm và hiển thị quyền lợi VIP | F06 | T11, T19, T34 | Chưa làm |
| [T37](tasks/T37.md) · Phân công dọn phòng và báo hỏng | F09 | T15, T30, T34 | Chưa làm |

## V. Sau lưu trú, báo cáo và nghiệm thu

| Task | Chức năng | Cần đạt trước | Trạng thái |
|---|---|---|---|
| [T38](tasks/T38.md) · Đánh giá, phản hồi và đặt lại | F02 F07 | T12, T19, T34 | Chưa làm |
| [T39](tasks/T39.md) · Email nhắc nhận phòng theo lịch | F04 | T27, T28 | Chưa làm |
| [T40](tasks/T40.md) · Báo cáo doanh thu và dòng tiền | F13 | T06, T35 | Chưa làm |
| [T41](tasks/T41.md) · Báo cáo công suất và khách hàng | F13 | T15, T20, T34 | Chưa làm |
| [T42](tasks/T42.md) · Nghiệm thu tích hợp và hướng dẫn demo | F01 F02 F03 F04 F05 F06 F07 F08 F09 F10 F11 F12 F13 | T08, T23, T25, T27, T31, T35, T36, T37, T38, T39, T40, T41 | Chưa làm |

## Nhật ký thực hiện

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

### T06 03/12/2026

- Áp ma trận ba vai trò bằng Gate trong `config/phan_quyen.php` và Policy công việc phòng. Chỉ người được giao đang hoạt động với vai trò nhân viên mới được cập nhật việc dọn. Quyền duyệt hoàn, báo cáo và sửa giá dành cho quản trị viên. Các endpoint nghiệp vụ cụ thể thuộc các task tương ứng, test T06 sử dụng route riêng trong test để kiểm tra middleware quyền.
- Middleware kiểm tra lại tài khoản mỗi request. Tài khoản khóa bị đăng xuất, hủy phiên và chuyển tới đăng nhập. Khi đổi vai trò, quyền mới có hiệu lực ở request tiếp theo. Laravel gửi ba quyền điều hướng cho React.
- Có trang `/le-tan` và `/quan-tri` với dữ liệu tài khoản thật. Đăng nhập lễ tân tới khu lễ tân, quản trị viên tới khu quản trị, khách tới trang chủ. Hồ sơ khách dùng layout riêng, các khu dùng menu và vùng thông báo theo quyền, liên kết tới route đã có.
- File thay đổi gồm `config/phan_quyen.php`, `KiemTraTaiKhoan.php`, `HandleInertiaRequests.php`, `AppServiceProvider.php`, `CongViecPhong.php`, `CongViecPhongPolicy.php`, `KhuVucController.php`, `TaiKhoanController.php`, `bootstrap/app.php`, `routes/web.php`, `DieuHuongTaiKhoan.jsx`, `NguoiDungLayout.jsx`, `NhanVienLayout.jsx`, các trang chủ trong `NguoiDung`, `LeTan`, `QuanTri`, trang `HoSo.jsx`, `TaiKhoanTest.php`, `PhanQuyenTest.php`, README, phiếu T06 và tiến độ.
- Pint và `php artisan test` đạt 28 ca với 400 kiểm chứng, `npm.cmd run build` thành công. Chrome headless kiểm tra ba vai trò ở 1440 px và 390 px, đúng menu, đúng trang, tải lại, truy cập trực tiếp bị chặn và khóa tài khoản mất phiên. Các lượt hoàn tất có 0 lỗi JavaScript và trang vừa chiều ngang. Ba tài khoản trình duyệt ở database test đã được dọn.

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
