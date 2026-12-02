# Hướng dẫn làm việc trong dự án quản lý khách sạn

## Mỗi lượt làm một việc

1. Đọc `docs/PROJECT_SPEC.md`, `docs/DATABASE_DESIGN.md`, phần SQL liên quan trong `database/hotel_booking.sql`, `docs/PROGRESS.md` và đúng phiếu trong `docs/tasks/` mà người dùng giao. Kiểm tra code hiện có trước khi sửa. Thư mục dự án là thư mục chứa các file này.
2. Xác định đầu vào, kết quả cần bàn giao và các task phụ thuộc. Đối chiếu trạng thái với code và kết quả chạy thực tế. Nếu thiếu một phụ thuộc, nêu chính xác phần thiếu. Chỉ bắt đầu task khác khi được giao.
3. Tóm tắt ngắn cách làm. Triển khai qua điểm vào thật của tính năng (HTTP, lệnh Artisan hoặc dịch vụ nghiệp vụ theo phiếu). Tận dụng code đã có. Chỉ thay đổi file thuộc task và những chỗ tích hợp cần thiết.
4. Chạy các ca nghiệm thu trong phiếu và các kiểm thử hồi quy liên quan. Với thay đổi giao diện, mở đúng trang, thử trạng thái có dữ liệu, trống và lỗi; kiểm tra trên điện thoại và máy tính. Chỉ hiển thị nút khi đã có hành động thực sự tương ứng.
5. Cập nhật dòng của task trong `docs/PROGRESS.md`. Ghi file thay đổi, lệnh đã chạy, kết quả thực tế và điều còn vướng. Chỉ ghi **Đạt** khi đạt mọi tiêu chí. Nếu chỉ kiểm thử được một phần thì ghi **Đang làm** hoặc **Bị chặn** và nêu phần chưa kiểm tra. Dừng sau task đó.

## Quy ước triển khai

- Trong `resources/js/pages`, dùng `NguoiDung` cho trang công khai và khách hàng, `LeTan` cho nghiệp vụ tại quầy và công việc phòng, `QuanTri` cho quản trị hệ thống và điều hành kinh doanh. `TaiKhoan` chứa màn hình xác thực dùng chung. Trang nghiệp vụ tại quầy có thể dùng chung cho quản trị viên theo ma trận quyền trong `docs/PROJECT_SPEC.md`.
- Dùng tên file thể hiện hành động: `TaiKhoan/DangNhap.jsx`, `NguoiDung/TrangChu.jsx`, `QuanTri/Phong/DanhSach.jsx`, `QuanTri/Phong/ChiTiet.jsx`. Tên trang mà Laravel trả qua Inertia khớp đường dẫn tính từ `pages/` và bỏ đuôi `.jsx`. Bộ tìm trang phải hỗ trợ thư mục lồng nhau. Đặt bố cục dùng chung trong `resources/js/layouts`, ví dụ `LeTanLayout.jsx`. Thêm màn hình khi thực hiện task tương ứng.
- Viết màn hình bằng ReactJS (JavaScript/JSX) và Bootstrap. Tổ chức trang trong `resources/js/pages`, dùng component chung cho bố cục, form và bảng khi có nhu cầu dùng lại. Vite đóng gói giao diện. Blade cung cấp tài liệu HTML gốc để Inertia khởi chạy React.
- Dùng Inertia.js kết nối trang React với route và controller Laravel trong cùng dự án. Form gửi tới Laravel và hiển thị lỗi kiểm tra dữ liệu tại trường tương ứng. Controller chỉ trả các trường người dùng được phép xem.
- Laravel/PHP xử lý phiên đăng nhập, phân quyền và giao dịch với MySQL. Form Request kiểm tra đầu vào, Policy/middleware kiểm tra quyền. Máy chủ chốt giá, tồn phòng, tiền và trạng thái của đơn.
- SQL tiếng Việt là cấu trúc gốc. Kiểm tra tên cột, enum, khóa ghép, quy ước timestamps và mảng JSON trước khi viết model. Chỉ thêm model khi task dùng đến. Nếu một thay đổi thực sự cần sửa cấu trúc, giải thích tác động dữ liệu và thống nhất với người dùng trước.
- Dùng cơ sở dữ liệu MySQL thử nghiệm riêng cho test. Lệnh khởi tạo hoặc làm sạch phải xác định đúng kết nối test. Bảo toàn dữ liệu đã có và các sửa đổi của người dùng. Không chạy `migrate:fresh` trên cơ sở dữ liệu làm việc.
- Kiểm tra quyền cho từng hành động trên máy chủ, kể cả khi đã ẩn nút. Lọc tài nguyên theo chủ sở hữu. Dùng CSRF cho form, binding cho tham số truy vấn, hash cho mật khẩu và cấu hình môi trường cho thông tin bí mật. Loại mật khẩu, token và khóa ký khỏi log.
- Với thay đổi ảnh hưởng nhiều bảng, dùng transaction. Với cạnh tranh đặt chỗ, dùng MySQL thật với hai kết nối độc lập. Với email và gọi hệ thống thanh toán ngoài, phân biệt việc đã commit ở MySQL với việc bên ngoài đã tiếp nhận. Quy tắc khóa và lưu giá nằm trong thiết kế CSDL.
- Nếu thiếu thông tin đăng nhập sandbox hoặc DB, hoàn thành phần có thể kiểm tra bằng môi trường test rồi ghi phần chưa xác minh. Chỉ dùng dữ liệu giả trong seeder/test đã chỉ rõ. Không tuyên bố đã tích hợp cổng thật dựa trên một nút bấm hay một callback tự tạo.
