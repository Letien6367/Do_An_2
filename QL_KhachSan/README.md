# Website đặt phòng và quản lý khách sạn

Ứng dụng Laravel/PHP, Inertia.js, ReactJS, Bootstrap và MySQL. T01 cung cấp trang chủ tiếng Việt và kết nối dữ liệu từ Laravel đến React. Xem chức năng dự kiến trong [đặc tả](docs/PROJECT_SPEC.md) và trạng thái từng task trong [tiến độ](docs/PROGRESS.md).

## Môi trường đã kiểm tra

| Thành phần | Phiên bản |
|---|---|
| PHP | 8.2.12 |
| Laravel | 12.75.0 |
| Inertia Laravel | 2.0.28 |
| Inertia React | 2.3.29 |
| React / React DOM | 19.3.1 |
| Bootstrap | 5.3.9 |
| Vite | 7.3.8 |
| Node.js / npm | 22.20.0 / 10.9.3 |
| Composer | 2.8.11 |

Các bản cài cụ thể được ghi trong `composer.lock` và `package-lock.json`.

## Chạy trên Windows

Mở terminal PowerShell tại thư mục chứa `artisan`.

```powershell
cd D:\hotel-booking\QL_KhachSan
composer install
npm.cmd ci
```

Với một bản sao mới của dự án, tạo môi trường rồi sinh khóa. Giữ cấu hình môi trường của bản đang làm việc nếu file `.env` đã tồn tại.

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

Đặt `SESSION_DRIVER=file` và `CACHE_STORE=file`. Trang chủ T01 có thể chạy trước khi nhập MySQL. Kết nối và khởi tạo SQL được thực hiện theo [T02](docs/tasks/T02.md).

### Chế độ phát triển

Chạy hai terminal trong cùng thư mục.

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
npm.cmd run dev -- --host 127.0.0.1
```

Mở [trang chủ local](http://127.0.0.1:8000). Vite cập nhật trang khi sửa JSX hoặc CSS. Nhấn Ctrl+C tại terminal để kết thúc.

### Chạy bằng bản build

Dừng Vite rồi chạy:

```powershell
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Nếu Vite bị đóng đột ngột và file `public/hot` còn lại, kiểm tra Vite đã dừng rồi xóa file này bằng `Remove-Item -LiteralPath public/hot`. Laravel dùng `public/build/manifest.json` để tải JS/CSS đã build.

## Các file của trang chủ

- `routes/web.php` truyền `appName` từ `config('app.name')`.
- `app/Http/Middleware/HandleInertiaRequests.php` nối Inertia vào nhóm route web.
- `resources/views/app.blade.php` là HTML gốc.
- `resources/js/app.jsx` khởi chạy React và tìm trang trong thư mục con.
- `resources/js/pages/NguoiDung/TrangChu.jsx` là màn hình trang chủ.
- `resources/css/trang-chu.css` bổ sung kiểu trình bày trên Bootstrap.
- `resources/images/phong-nghi.jpg` là ảnh minh họa lưu trong dự án.

Tên mẫu là **Khách sạn An Nhiên**. Đổi `APP_NAME` trong `.env`, chạy `php artisan config:clear` nếu đã cache cấu hình, rồi tải lại trang. Tên trên đầu trang, tiêu đề trình duyệt và lời chào nhận từ Laravel.

Ảnh minh họa được tải từ [Unsplash](https://images.unsplash.com/photo-1611892440504-42a792e24d32). Trang dùng font DM Sans và Playfair Display từ Google Fonts, có font hệ thống dự phòng khi mất kết nối.

## Kiểm tra

### Khởi tạo MySQL

Máy này dùng MariaDB của XAMPP tại `127.0.0.1:3306` qua driver `mysql`. Khi chạy local theo đồ án 1, dùng tài khoản `root` và để trống `DB_PASSWORD`.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quanlykhachsan
DB_TEST_DATABASE=quanlykhachsan_test
DB_USERNAME=root
DB_PASSWORD=
```

Sau khi lưu `.env` và bật MySQL trong XAMPP, chạy các lệnh trong thư mục chứa `artisan`.

```powershell
php artisan config:clear
php artisan hotel:database
php artisan hotel:database --testing
php artisan test
```

Lệnh `php artisan hotel:database` khởi tạo kết nối `mysql` cho phát triển. Lệnh có `--testing` dùng kết nối `mysql_test`. Cả hai hỗ trợ MySQL từ 8.0.17 và MariaDB của XAMPP 10.4.32, dùng charset utf8mb4 và múi giờ kết nối UTC. Database test phải có hậu tố `_test` và tên khác database phát triển. Bộ test kiểm tra kết nối thực tế trước khi chạy các ca làm việc với dữ liệu.

Lệnh khởi tạo tạo schema nếu cần và nhập SQL khi schema trống. Khi schema đã đủ bảng và cột theo SQL, lệnh kiểm tra hai hạng rồi kết thúc để giữ các bản ghi hiện có. Nếu phát hiện bảng lạ, thiếu bảng/cột hoặc thiếu hạng, lệnh báo lỗi để người vận hành kiểm tra dữ liệu. MySQL có thể giữ các bảng tạo thành công trước khi một câu DDL bị lỗi; hãy sao lưu và kiểm tra nguyên nhân trước khi tiếp tục nhập.

Ba migration mặc định của Laravel nằm trong `database/migrations`. Chạy `php artisan migrate` sẽ tạo thêm các bảng mặc định. Để khởi tạo 20 bảng của đồ án từ `database/hotel_booking.sql`, dùng `php artisan hotel:database`. `composer setup` cũng dùng lệnh này. Bộ test T02 dùng transaction cho hồ sơ mẫu và dọn bảng kiểm tra do chính test tạo trong database test.

### Dữ liệu mẫu T03

Điền `DEMO_PASSWORD` trong `.env` bằng mật khẩu demo bạn chọn, sau đó chạy trong thư mục dự án.

```powershell
php artisan config:clear
php artisan db:seed
php artisan test
```

Môi trường local trên máy này đã được nạp mẫu. Năm tài khoản demo hiện dùng chung mật khẩu `admin123@`; `.env` cũng đặt `DEMO_PASSWORD=admin123@` để lần seed mới dùng cùng giá trị. Seeder chỉ dùng mật khẩu này khi tạo tài khoản lần đầu; chạy lại seed không tự đổi mật khẩu đã băm. Nếu dữ liệu hiện có xung đột với mẫu, toàn bộ lần seed được hoàn tác và thông báo tên bảng/cột để bạn kiểm tra.

| Email demo | Vai trò / hạng |
|---|---|
| `thuong@demo.example` | Khách hàng Thường |
| `vip@demo.example` | Khách hàng VIP |
| `letan1@demo.example` | Lễ tân 1 |
| `letan2@demo.example` | Lễ tân 2 |
| `quantri@demo.example` | Quản trị viên |

T04 đã có màn hình đăng nhập. Hồ sơ VIP được gán hạng để thử ưu đãi. Seeder tạo danh mục và hồ sơ, các bài test tự quản lý dữ liệu giao dịch trong database test.

### Tài khoản T04

Mở `http://127.0.0.1:8000/dang-ky` để tạo tài khoản khách hàng. Nhập họ tên, email, mật khẩu từ 8 ký tự và xác nhận mật khẩu. Laravel tạo tài khoản cùng hồ sơ khách hạng Thường, sau đó đăng nhập và đưa về trang chủ.

Mở `http://127.0.0.1:8000/dang-nhap` để đăng nhập. Năm tài khoản demo trong bảng phía trên hiện dùng mật khẩu `admin123@` trên máy này. Trang chủ hiển thị tên người dùng và nút Đăng xuất. Các form có lỗi tiếng Việt, giữ họ tên/email và xóa trường mật khẩu sau khi gửi. Đăng nhập kiểm tra trạng thái tài khoản, tạo lại mã phiên và giới hạn số lần gửi form. Đăng xuất dùng POST với CSRF và hủy phiên.

Chạy `php artisan test` để kiểm tra backend và `npm.cmd run build` để đóng gói giao diện. Các ca đăng ký/đăng nhập tự tạo dữ liệu trong transaction trên database test.

### Hồ sơ và đặt lại mật khẩu T05

Đăng nhập bằng tài khoản khách rồi mở **Hồ sơ** trên trang chủ hoặc `http://127.0.0.1:8000/ho-so`. Khách có thể cập nhật họ tên, số điện thoại và email. Đổi email yêu cầu mật khẩu hiện tại.

Trên trang đăng nhập, chọn **Quên mật khẩu?**, nhập email của tài khoản rồi mở hộp thư Mailpit tại `http://127.0.0.1:8025`. Mở thư **Mã OTP đặt lại mật khẩu**, nhập mã 6 chữ số trong 10 phút rồi đặt mật khẩu mới trên cùng trình duyệt. Mailpit nhận thư qua SMTP trên máy local. Gmail và các hộp thư bên ngoài cần cấu hình SMTP gửi thư thực tế.

Máy này dùng `MAIL_HOST=127.0.0.1` và `MAIL_PORT=1025`. Khi `MAIL_MAILER=log`, thư đặt lại mật khẩu dùng kết nối SMTP để giữ mã đặt lại ngoài log ứng dụng. Khi khởi động lại máy, có thể chạy Mailpit đã cài bằng PowerShell.

```powershell
& "$env:LOCALAPPDATA\HotelBooking\Mailpit\mailpit.exe" --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025
```

Nếu cài trên máy khác, tải chương trình tại [trang cài đặt Mailpit](https://mailpit.axllent.org/docs/install/).

### Gửi OTP đến Gmail thật

Trong file `.env` của máy chạy Laravel, điền thông tin của **hộp thư gửi**. Khách nhập email đã đăng ký của mình ở trang Quên mật khẩu để nhận mã.

```dotenv
OTP_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME="dia-chi-gui@gmail.com"
MAIL_PASSWORD="mat-khau-ung-dung-cua-hop-thu-gui"
MAIL_FROM_ADDRESS="dia-chi-gui@gmail.com"
```

Bật xác minh hai bước cho tài khoản gửi và tạo mật khẩu ứng dụng nếu tài khoản hỗ trợ. Điền mật khẩu ứng dụng trực tiếp trong `.env`, rồi chạy `php artisan config:clear` tại thư mục dự án. Cấu hình SMTP này cũng áp dụng cho các thư khác dùng cùng kết nối. [Hướng dẫn mật khẩu ứng dụng của Google](https://support.google.com/accounts/answer/185833).

Để thử trên máy với Mailpit, dùng `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, `MAIL_SCHEME=null` và để trống thông tin đăng nhập SMTP. Mở hộp thư tại [Mailpit local](http://127.0.0.1:8025).

### Phân quyền T06

Đăng nhập với lễ tân sẽ tới `/le-tan`, quản trị viên tới `/quan-tri` và khách tới trang chủ. Menu hiện theo quyền do Laravel cung cấp. Quản trị viên mở được cả khu quản trị và khu lễ tân. Khách chỉnh hồ sơ tại `/ho-so`. Tài khoản bị khóa sẽ mất phiên ở request tiếp theo.

Quyền các thao tác nằm trong `config/phan_quyen.php`. Các route riêng tư dùng `auth` và `can:tên_quyền`. Khi triển khai cập nhật công việc dọn ở T37, gọi Policy `update` trên model `CongViecPhong` để kiểm tra người được giao. Nghiệp vụ thu tiền, sửa giá, duyệt hoàn, dọn phòng và báo cáo được triển khai ở các task tương ứng. Trang khu vực hiện hiển thị thông tin tài khoản đăng nhập.

### Nhật ký thao tác T07

Đăng nhập bằng quản trị viên, chọn **Nhật ký** trên menu hoặc mở `http://127.0.0.1:8000/quan-tri/nhat-ky`. Dùng bộ lọc mã đặt phòng, hành động, loại đối tượng, người thực hiện và khoảng ngày. Mỗi trang có tối đa 20 sự kiện. Chọn **Xem thay đổi** để đọc dữ liệu trước/sau. Thời gian hiển thị và ngày lọc theo múi giờ Việt Nam.

Đăng ký, cập nhật hồ sơ và đặt lại mật khẩu bắt đầu ghi sự kiện từ T07. Để tạo dữ liệu thật xem thử, đăng nhập bằng khách, sửa tên hoặc số điện thoại trong Hồ sơ rồi đăng nhập bằng quản trị viên để tra hành động **Cập nhật hồ sơ**.

Các task sau dùng `app(NhatKyThaoTac::class)->ghi($hanhDong, $loaiDoiTuong, $doiTuongId, $nguoiThucHienId, $truoc, $sau, $phieuDatPhongId)` trong transaction của nghiệp vụ. Hai snapshot lấy các trường nghiệp vụ đã chọn, mã phiếu là ID nội bộ và có thể là null. Hệ thống tự ghi thời gian UTC và loại trường mật khẩu/token/khóa bí mật. Nếu ghi nhật ký thất bại, exception làm hoàn tác transaction của nghiệp vụ.

### Quản lý nhân viên, loại phòng và giá T08–T10

Đăng nhập quản trị viên để sử dụng các menu sau.

- **Nhân viên** tại `/quan-tri/nhan-vien` có danh sách lọc vai trò/trạng thái và form tạo/sửa/khóa/mở. Khi sửa, để trống mật khẩu để giữ mật khẩu hiện tại. Hệ thống bảo vệ quản trị viên hoạt động cuối cùng trong transaction.
- **Loại phòng** tại `/quan-tri/loai-phong` cho nhập mã, sức chứa, giá cơ bản, mô tả, tiện nghi và bộ ảnh. Chọn ảnh JPG/PNG/WebP từ máy (tối đa 12 ảnh, mỗi ảnh 5 MB), xem trước, đổi thứ tự hoặc bỏ ảnh; ảnh đầu làm đại diện. Chạy `php artisan storage:link` một lần để ảnh tải lên hiển thị.
- **Giá theo ngày** tại `/quan-tri/gia-phong` áp dụng cho khoảng ngày bao gồm hai đầu. Chọn loại phòng, giá, khoảng ngày và các thứ trong tuần, bấm **Xem trước ngày áp dụng**, kiểm tra rồi bấm **Áp giá**. Muốn áp giá dịp lễ, chọn khoảng ngày của dịp lễ và cả tuần. Giá theo ngày có một dòng cho mỗi loại/ngày.
- **Chính sách hủy** tại `/quan-tri/chinh-sach` xuất bản phiên bản mới với điều khoản, số giờ hủy miễn phí và phần trăm phí hủy muộn. Bản mới trở thành hiện hành cho đơn mới, các đơn cũ tiếp tục tham chiếu bản cũ.

Các thay đổi trên có nhật ký. Kiểm tra bằng `php artisan test` và `npm.cmd run build`. Hai ca đồng thời dùng tiến trình PHP độc lập trên database test.

Trong HeidiSQL, làm mới `quanlykhachsan` và xem `loai_phong`, `phong`, `gia_phong_theo_ngay`, `chinh_sach_dat_phong`, `khuyen_mai`, `dich_vu`, `nguoi_dung`, `khach_hang`. Standard có phòng 201 với giá 600.000đ, Deluxe có phòng 301 và 302 với giá 900.000đ. Đêm 31/12/2026, giá Deluxe là 1.100.000đ. Mã DEMO10 giảm 10%, tối đa 100 lượt, áp dụng từ 01/01/2026 đến 31/12/2026. Ăn sáng giá 80.000đ/suất, giặt ủi giá 40.000đ/kg. Chính sách demo cho hủy miễn phí trước giờ nhận ít nhất 24 giờ, hủy muộn thu 50% tiền phòng sau giảm của các đêm bị hủy.

Seeder chỉ chạy ở `local` và `testing`. Để nạp mẫu vào database test, dùng `php artisan db:seed --database=mysql_test --env=testing`. Bộ test tự gọi seeder trong transaction và hoàn tác dữ liệu sau mỗi ca.

```powershell
composer check-platform-reqs
php artisan --version
php artisan test
npm.cmd run build
```

Kiểm tra trang bằng trình duyệt ở kích thước máy tính và điện thoại, mở trực tiếp và tải lại khi Vite đã dừng. Test trang chủ xác minh đúng tên component Inertia và tên ứng dụng từ cấu hình. Nhật ký T01 trong `docs/PROGRESS.md` ghi kết quả nghiệm thu.

## Demo toàn bộ nghiệp vụ

Từ bản sao mới, cài Composer/npm và tạo `.env` như trên. Bật MySQL, điền `DB_DATABASE=quanlykhachsan`, `DB_TEST_DATABASE=quanlykhachsan_test`, `DB_USERNAME=root`, `DB_PASSWORD=` (hoặc tài khoản máy của bạn), `DEMO_PASSWORD` tự chọn, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `MAIL_MAILER=log`. Sau đó chạy theo thứ tự:

```powershell
php artisan key:generate
php artisan hotel:database
php artisan hotel:database --testing
php artisan db:seed
php artisan storage:link
npm.cmd run build
php artisan test --compact
php artisan serve --host=127.0.0.1 --port=8000
```

Nếu `.env` đã có `APP_KEY`, giữ nguyên khóa và bỏ qua `key:generate`. Không chạy `migrate:fresh` trên database làm việc. Dùng terminal khác chạy `php artisan schedule:work` để giải phóng chỗ chờ quá hạn và gửi email xác nhận/hủy; có thể gọi `php artisan dat-phong:het-han` và `php artisan dat-phong:gui-email` thủ công. Email demo nằm trong `storage/logs/laravel.log`; hướng dẫn thêm ở [EMAIL_DEMO.md](docs/EMAIL_DEMO.md).

Đăng nhập ở `/dang-nhap` bằng `thuong@demo.example` hoặc `vip@demo.example` (khách), `letan1@demo.example` (lễ tân), `quantri@demo.example` (quản trị viên); mật khẩu là giá trị `DEMO_PASSWORD` tại lần seed đầu tiên. Đổi giá trị này sau khi đã seed không tự đổi mật khẩu tài khoản cũ. Khách xem phòng ở `/`, `/phong`, đặt online ở `/dat-phong`, theo dõi `/dat-phong-cua-toi`. Lễ tân và quản trị viên mở `/le-tan/don-dat-phong` để tìm cả đơn online lẫn tại quầy; các bước xếp phòng, nhận/trả, dịch vụ, sổ thu, hóa đơn ở chi tiết đơn. Quản trị viên mở `/quan-tri/bao-cao/doanh-thu` và `/quan-tri/bao-cao/cong-suat` để xem báo cáo theo ngày Việt Nam.

**Kịch bản 1 — đơn hai phòng, hai đêm:** Khách chọn một loại còn ít nhất hai phòng, hai đêm liên tiếp, số khách phù hợp; xem báo giá và xác nhận trả tại quầy. Kiểm tra mã đơn và bốn dòng đêm. Lễ tân tìm mã đơn, xếp hai phòng vật lý, nhận từng phòng, ghi và phục vụ dịch vụ, trả từng phòng, lập một hóa đơn và ghi số thu còn thiếu. Khách mở lại lịch sử để xem hóa đơn, đánh giá sau khi đơn hoàn tất. Kiểm tra hạng thành viên chỉ cộng **hai đêm khác nhau**, hai phòng cần dọn, doanh thu khớp các dòng hóa đơn. Chọn ngày lưu trú gần hiện tại để thao tác nhận/trả đúng điều kiện thời gian; dữ liệu mẫu tương lai chỉ dùng để kiểm tra tìm/đặt.

**Kịch bản 2 — cạnh tranh và cọc:** Bộ test MySQL kiểm tra hai yêu cầu tranh phòng cuối chỉ một đơn được nhận (`TaoPhieuDatPhongTest`), callback thanh toán lặp chỉ ghi một khoản thu và callback sau hạn tạo khoản cần đối soát (`DatPhongOnlineTest`). Để demo qua VNPAY Sandbox thật, cần tài khoản merchant, khóa trong `.env` và IPN HTTPS công khai theo [VNPAY_SANDBOX.md](docs/VNPAY_SANDBOX.md). Khi thiếu khóa, luồng trả tại quầy vẫn hoạt động; lựa chọn cọc online được ẩn.

**Kiểm tra giao diện trước khi bảo vệ:** Trên bản build, mở trực tiếp và tải lại các URL trên bằng cả ba vai trò; thử form hợp lệ/sai, danh sách có dữ liệu/trống, ảnh tải lên và trang 390 px/desktop. Ghi kết quả thực tế vào [biên bản nghiệm thu](docs/ACCEPTANCE_T42.md). Các chức năng còn phải kiểm tra trực quan hoặc qua Sandbox được ghi rõ trong [tiến độ](docs/PROGRESS.md).
