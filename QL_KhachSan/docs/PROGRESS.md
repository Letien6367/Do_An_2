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
