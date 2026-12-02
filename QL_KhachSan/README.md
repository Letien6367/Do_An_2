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

```powershell
composer check-platform-reqs
php artisan --version
php artisan test
npm.cmd run build
```

Kiểm tra trang bằng trình duyệt ở kích thước máy tính và điện thoại, mở trực tiếp và tải lại khi Vite đã dừng. Test trang chủ xác minh đúng tên component Inertia và tên ứng dụng từ cấu hình. Nhật ký T01 trong `docs/PROGRESS.md` ghi kết quả nghiệm thu.
