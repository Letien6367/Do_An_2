# Cơ sở dữ liệu đặt phòng và quản lý khách sạn

Thiết kế cho một khách sạn, dùng MySQL/InnoDB và Laravel. File triển khai là `hotel_booking.sql`. Bảng và cột nghiệp vụ dùng tiếng Việt không dấu, các từ cách nhau bằng dấu gạch dưới. Dữ liệu hiển thị cho người dùng có thể lưu đầy đủ dấu tiếng Việt. Mỗi phòng vật lý có một số phòng duy nhất. Khách đặt số lượng theo loại phòng, còn lễ tân gán phòng vật lý theo từng đêm. Nhờ đó một đơn có thể chứa hai phòng Deluxe mà khách chưa cần biết mình sẽ ở phòng 301 hay 302.

## Sơ đồ quan hệ nghiệp vụ chính

```mermaid
erDiagram
    NGUOI_DUNG |o--o| KHACH_HANG : "tài khoản của khách"
    HANG_THANH_VIEN ||--o{ KHACH_HANG : "xếp hạng"
    KHACH_HANG ||--o{ PHIEU_DAT_PHONG : "đặt phòng"
    CHINH_SACH_DAT_PHONG ||--o{ PHIEU_DAT_PHONG : "áp dụng"
    KHUYEN_MAI |o--o{ PHIEU_DAT_PHONG : "ưu đãi"
    PHIEU_DAT_PHONG ||--|{ CHI_TIET_DAT_PHONG : "gồm"
    LOAI_PHONG ||--o{ CHI_TIET_DAT_PHONG : "loại đã đặt"
    LOAI_PHONG ||--o{ PHONG : "phòng thực tế"
    CHI_TIET_DAT_PHONG ||--|{ DEM_LUU_TRU : "giá và chỗ mỗi đêm"
    PHONG |o--o{ DEM_LUU_TRU : "xếp phòng"
    PHONG ||--o{ CONG_VIEC_PHONG : "dọn phòng và bảo trì"
    CHI_TIET_DAT_PHONG ||--o{ PHIEU_DICH_VU : "sử dụng"
    DICH_VU ||--o{ PHIEU_DICH_VU : "đơn giá đã chốt"
    PHIEU_DAT_PHONG ||--o{ GIAO_DICH_THANH_TOAN : "thu hoặc hoàn"
    PHIEU_DAT_PHONG ||--o| HOA_DON : "xuất hóa đơn"
    HOA_DON ||--|{ CHI_TIET_HOA_DON : "chi tiết"
```

## Danh mục 20 bảng

| Bảng | Dữ liệu và mục đích |
|---|---|
| `nguoi_dung` | Tài khoản đăng nhập, mật khẩu đã băm, một trong ba vai trò `khach_hang`, `le_tan`, `quan_tri_vien`. |
| `ma_dat_lai_mat_khau` | Mã xác thực đã băm phục vụ đặt lại mật khẩu qua email theo quy ước Laravel. |
| `khach_hang` | Hồ sơ khách, số điện thoại, hạng hiện tại. Khách tại quầy có thể chưa có tài khoản. Một tài khoản liên kết tối đa một hồ sơ khách. |
| `hang_thanh_vien` | Tên hạng, ngưỡng số đêm và phần trăm giảm. SQL khởi tạo hạng Thường và VIP. |
| `loai_phong` | Sức chứa, đơn giá, trạng thái mở bán, danh sách đường dẫn ảnh theo thứ tự hiển thị và danh sách tiện nghi. |
| `phong` | Số phòng, tầng, loại phòng, trạng thái vệ sinh và trạng thái hoạt động. |
| `gia_phong_theo_ngay` | Giá riêng của loại phòng cho một ngày. Quản trị viên có thể áp giá cho nhiều ngày cuối tuần hoặc dịp lễ trong một thao tác. |
| `chinh_sach_dat_phong` | Phiên bản điều khoản, hạn hủy miễn phí và phần trăm phí hủy muộn. Khi đổi quy định, thêm phiên bản mới và ngừng áp dụng bản cũ cho đơn mới. |
| `khuyen_mai` | Mã ưu đãi, thời gian được đặt, mức giảm và giới hạn số lượt dùng. |
| `phieu_dat_phong` | Mã đơn, chủ đơn, kênh đặt, liên hệ tại thời điểm đặt, yêu cầu, trạng thái, hạn giữ chỗ, hạng và tỷ lệ giảm đã chốt. Mỗi phiếu đã hoàn tất có thể nhận một đánh giá và một phản hồi. |
| `chi_tiet_dat_phong` | Mỗi dòng là một phòng khách đặt, có loại phòng, ngày nhận/trả dự kiến, số khách, danh sách họ tên khách lưu trú và thời điểm nhận/trả thực tế. |
| `dem_luu_tru` | Mỗi dòng là một đêm của một phòng đặt. Lưu giá gốc, khoản giảm VIP, khoản giảm khuyến mãi, số phòng đã gán nếu có và trạng thái đêm. |
| `yeu_cau_doi_huy` | Yêu cầu đổi ngày hoặc hủy, xét cho một phòng hoặc cả đơn, cùng kết quả và người xử lý. |
| `cong_viec_phong` | Công việc dọn phòng hoặc bảo trì, phòng, người được giao, trạng thái và ghi chú. Công việc bảo trì có thêm khoảng ngày khóa phòng. |
| `dich_vu` | Danh mục minibar, ăn sáng, giặt ủi, đón sân bay cùng đơn vị tính và đơn giá hiện hành. |
| `phieu_dich_vu` | Dịch vụ đặt trước hoặc dùng tại khách sạn, phòng đặt, lịch phục vụ, số lượng, tên và giá tại thời điểm ghi nhận. |
| `giao_dich_thanh_toan` | Giao dịch cọc, thanh toán, hoàn tiền, phương thức, trạng thái và mã giao dịch. Khoản hoàn tham chiếu giao dịch gốc trong cùng đơn. |
| `hoa_don` | Hóa đơn tổng kết của một đơn, người nhận, người lập, ngày phát hành và số tiền đã thu ròng tại lúc lập. |
| `chi_tiet_hoa_don` | Các dòng tiền phòng, dịch vụ hoặc phí hủy với số lượng, đơn giá, giảm giá đã chốt. |
| `nhat_ky_thao_tac` | Lịch sử thao tác như đổi ngày, chuyển phòng, sửa giá, hoàn tiền, kèm người thực hiện và nội dung thay đổi. |

### Cách lưu các danh sách

- `loai_phong.danh_sach_anh` lưu đường dẫn theo thứ tự hiển thị. Ảnh đầu tiên là ảnh đại diện. `loai_phong.tien_nghi` lưu tên tiện nghi, ví dụ `["Wi-Fi", "Bồn tắm"]`. Laravel dùng thống nhất cách viết tên khi nhập và khi lọc bằng `whereJsonContains`.
- `chi_tiet_dat_phong.danh_sach_khach` lưu họ tên những người ở phòng đó. Có thể bổ sung tên khi nhận phòng, tối đa bằng `so_khach`. Dùng kiểu ép `array` trong model Laravel cho cả ba danh sách.
- Ghi số sao và thời điểm đánh giá vào chính `phieu_dat_phong`. Lọc `so_sao IS NOT NULL` để lấy các đánh giá; lấy loại phòng qua `chi_tiet_dat_phong` khi hiển thị trên website.

## Cách lưu một đơn thực tế

Khách đặt hai phòng Deluxe từ ngày 10 đến ngày 12. Tạo một dòng `phieu_dat_phong`, hai dòng `chi_tiet_dat_phong` và bốn dòng `dem_luu_tru` cho đêm 10 và 11. Ban đầu `phong_duoc_xep_id` có thể để trống. Lễ tân có thể gán hai phòng 301 và 302 khi khách đến. Khóa duy nhất trên cặp số phòng thực tế và ngày ngăn việc xếp hai lượt khách vào cùng phòng trong cùng một đêm.

| Quy ước | Cách áp dụng |
|---|---|
| Khoảng ngày | Ngày nhận thuộc kỳ nghỉ, ngày trả nằm ngoài kỳ nghỉ. Khách khác có thể nhận phòng vào ngày trả sau khi đã dọn. Cùng quy ước cho lịch bảo trì. |
| Tiền | VND nguyên đồng, dùng `DECIMAL(14,0)`. Theo đêm, áp giảm hạng trên giá gốc rồi áp mã trên phần còn lại, làm tròn mỗi khoản đến đồng. Lưu từng khoản giảm cho mỗi đêm. |
| Thời gian | Lưu thời điểm giao dịch theo UTC, đặt múi giờ kết nối là UTC. Ngày kinh doanh `DATE` theo lịch khách sạn Việt Nam. |
| Chính sách | Giờ nhận/trả chuẩn được cấu hình tại ứng dụng cho khách sạn. Hạn miễn phí tính lùi từ giờ nhận theo phiên bản điều khoản gắn với đơn. |
| Lịch sử khách | Tra theo `khach_hang.id`. Khi liên kết khách tại quầy với tài khoản, xác minh quyền sở hữu hồ sơ trước khi cho xem các đơn cũ. |

## Quy tắc Laravel phải thực thi trong giao dịch

**Bán phòng và khóa bảo trì.** Dùng cùng một giao dịch InnoDB cho đặt online, đặt tại quầy, gia hạn, đổi ngày, thay đổi số phòng hoạt động và khóa phòng bảo trì.

1. Khóa các dòng `loai_phong` liên quan bằng `SELECT ... FOR UPDATE` theo thứ tự ID tăng dần. Tất cả luồng thay đổi tồn phòng phải lấy cùng khóa. Dùng mức cô lập `READ COMMITTED` cho luồng này để phép đếm sau khi chờ khóa nhìn thấy kết quả đã commit mới nhất.
2. Với từng loại và từng đêm, tính **số có thể bán = số phòng hoạt động − số phòng hoạt động bị khóa bảo trì − số đêm phòng còn hiệu lực**. Đếm phòng bảo trì phân biệt theo `LichBaoTri::trongKhoang`. `ngay_ket_thuc` là dự kiến. Lịch mở quá hạn tiếp tục khóa bán đến khi quản trị xác nhận hoàn tất. Lịch hoàn tất có `thoi_diem_hoan_tat` sử dụng ngày Việt Nam của thời điểm thực tế để giải phóng phần còn lại. Dữ liệu cũ thiếu thời điểm hoàn tất dùng khoảng ngày đã lưu. Hoàn tất bảo trì chuyển phòng sang `can_don` và tạo hoặc dùng lại việc dọn đang mở. Lễ tân kiểm tra sạch trước khi nhận khách. Việc dọn phòng chỉ ảnh hưởng điều kiện bàn giao phòng tại quầy. Đếm đêm trạng thái `da_giu_cho` hoặc `da_o` của đơn còn hiệu lực, gồm cả đơn `cho_xu_ly` chưa hết hạn. Với kỳ nghỉ nhiều đêm, lấy số nhỏ nhất trên toàn kỳ. Khi sửa đơn, loại phần đặt cũ đang được thay thế ra khỏi phép đếm trước khi thử phương án mới.
3. Kiểm tra đủ sức chứa và đủ chỗ cho **toàn bộ** đơn. Tạo đơn, từng phòng đặt và đủ các đêm từ ngày nhận đến trước ngày trả trong cùng giao dịch. Giá theo đêm ưu tiên `gia_phong_theo_ngay`, sau đó dùng `loai_phong.gia_co_ban`. Khóa dòng mã ưu đãi trước khi kiểm tra lượt dùng để hai khách không cùng lấy lượt cuối.
4. Khi gán số phòng, kiểm tra phòng hoạt động, đúng loại, không vướng bảo trì, không trùng khách khác. Nếu cần giữ nguyên một số phòng toàn kỳ thì kiểm tra từng đêm của chính phòng đó. Chỉ nhận khách vào phòng đã dọn. Khi thêm lịch bảo trì, kiểm tra cả lượt đã gán số phòng và công suất còn lại cho khách chưa xếp phòng.
5. Khi hết hạn giữ chỗ hoặc hủy, khóa và cập nhật đơn, chuyển các đêm chưa ở sang `da_tra_cho`, bỏ số phòng đã gán và lưu lịch sử. Thao tác lặp lại phải cho cùng kết quả. Khi đổi phòng, lưu số phòng cũ/mới và thời điểm trong nhật ký. Các đêm đã ở giữ nguyên.

**Thanh toán và hóa đơn.** Mỗi yêu cầu thu/hoàn có `ma_yeu_cau_giao_dich` duy nhất. Callback từ cổng thanh toán dùng lại khóa và đối chiếu mã giao dịch, số tiền, đơn, trạng thái. Nếu cọc đến sau khi đơn đã hết hạn, đối soát và xử lý hoàn tiền hoặc kiểm tra lại tồn phòng trước khi xác nhận. Khi hoàn tiền, khóa giao dịch thu gốc, kiểm tra khoản thu đã thành công và tổng hoàn thành công hoặc đang xử lý không vượt khoản thu. Giá trị thu ròng chỉ tính giao dịch thành công, bằng cọc cộng thanh toán trừ hoàn.

Xuất một hóa đơn cuối cho cả đơn. Trong cùng giao dịch, chép giá các đêm đã ở, dịch vụ đã giao hoặc phí hủy vào `chi_tiet_hoa_don`. Tổng hóa đơn bằng tổng `so_luong × don_gia − tien_giam`. Tiền cọc là tiền đã thanh toán, không phải dòng doanh thu hoặc khoản giảm giá. Số còn phải thu tại lúc lập bằng tổng hóa đơn trừ `tien_da_thu_khi_lap`. Đóng băng các dòng sau khi phát hành.

**Trả phòng và xét VIP.** Khi lễ tân trả phòng, ghi giờ thực tế, chuyển các đêm thực ở sang `da_o`, giải phóng đêm thừa, đánh dấu phòng cần dọn và tạo phiếu dọn phòng. Đóng đơn khi mọi phòng đã được xử lý. Quy ước đề xuất là cộng đêm cho chủ đơn, kể cả khi đặt hộ. Mỗi ngày lưu trú chỉ tính một lần dù khách đặt nhiều phòng. Ví dụ, hai phòng trong hai đêm cho chủ đơn hai đêm xét hạng.

Truy vấn tính số đêm của chủ đơn theo quy tắc cơ sở:

```sql
SELECT COUNT(DISTINCT n.ngay_luu_tru) AS so_dem_da_hoan_tat
FROM phieu_dat_phong AS b
JOIN chi_tiet_dat_phong AS br ON br.phieu_dat_phong_id = b.id
JOIN dem_luu_tru AS n ON n.chi_tiet_dat_phong_id = br.id
WHERE b.khach_hang_id = ? AND b.trang_thai = 'da_hoan_tat' AND n.trang_thai = 'da_o';
```

Khóa hồ sơ khách trước khi cập nhật hạng, chọn hạng có ngưỡng cao nhất mà khách đạt được. Mốc khởi tạo là VIP từ 10 đêm, giảm 5% giá phòng cho lần đặt tiếp theo. Đơn cũ giữ nguyên giá. Laravel kiểm tra chủ sở hữu và trạng thái `da_hoan_tat` trước khi cho viết đánh giá.

## Tra cứu và báo cáo

| Nhu cầu | Nguồn dữ liệu |
|---|---|
| Lịch sử đặt | Lọc `phieu_dat_phong.khach_hang_id`, sắp xếp theo `thoi_diem_tao`. Nạp các phòng, đêm, giao dịch và hóa đơn tương ứng. |
| Doanh thu phòng, dịch vụ | Cộng dòng hóa đơn theo `hoa_don.thoi_diem_lap` và `chi_tiet_hoa_don.loai`. Báo cáo dòng tiền dùng riêng `giao_dich_thanh_toan.thoi_diem_thanh_toan`. |
| Công suất thực tế | Số phòng-đêm `da_o` chia cho tổng số phòng-đêm mở bán trong kỳ. Để tái lập mẫu số lịch sử, lưu khoảng ngừng phục vụ bằng các dòng `bao_tri` trong `cong_viec_phong` và ghi các thay đổi vòng đời phòng vào nhật ký. |
| Khách quay lại, tỷ lệ hủy, kênh đặt | Nhóm đơn theo khách, trạng thái và kênh `kenh_dat`; xác định cùng khoảng ngày tạo đơn khi so sánh các kênh. |
| Gửi mail, đặt lại | Gửi mail qua Laravel sau khi commit đơn. Đặt lại lấy loại phòng từ đơn cũ rồi truy vấn lại giá và tồn cho ngày mới. |

## Nhập thiết kế vào MySQL

Nếu đã nhập phiên bản năm vai trò, sao lưu dữ liệu và rà soát tài khoản trước khi chuyển đổi. Giữ nguyên ID và các liên kết lịch sử; chuyển `nhan_vien_buong_phong` sang `le_tan`, `quan_ly` sang `quan_tri_vien`, kiểm tra số lượng theo vai trò rồi mới thu hẹp ENUM. Hai phép ánh xạ mở rộng quyền của các tài khoản liên quan. Script khởi tạo bên dưới dành cho database trống.

XAMPP của đồ án dùng MariaDB 10.4.32 và driver Laravel `mysql`. Chạy lệnh Artisan trong README để khởi tạo. MariaDB dùng trigger kiểm tra danh sách ảnh, tiện nghi và tên khách khi thêm hoặc sửa.

Trên MySQL, cần phiên bản từ 8.0.17 để kiểm tra cấu trúc danh sách JSON bằng `JSON_SCHEMA_VALID`. Trong MySQL Workbench, dùng một schema **mới, trống**. Ví dụ, chạy hai lệnh dưới đây nếu chưa có schema tên `quanlykhachsan`, chọn schema làm mặc định rồi mở và chạy toàn bộ file `database/hotel_booking.sql`.

```sql
CREATE DATABASE quanlykhachsan CHARACTER SET utf8mb4;
USE quanlykhachsan;
```

Script tạo 20 bảng và khởi tạo hai hạng thành viên. Khi tích hợp Laravel, đặt `DB_DATABASE=quanlykhachsan` trong `.env` nếu dùng tên cơ sở dữ liệu ở ví dụ trên.

### Ánh xạ với Laravel

- Khai báo tên bảng qua `$table` và chỉ định khóa ngoại trong các quan hệ Eloquent, ví dụ bảng `phieu_dat_phong` liên kết với khách qua `khach_hang_id`.
- Với bảng có cả hai cột thời gian, ánh xạ `CREATED_AT` và `UPDATED_AT` sang `thoi_diem_tao` và `thoi_diem_cap_nhat`. Với bảng chỉ có thời điểm tạo, đặt `UPDATED_AT = null`. Tắt timestamps cho model có bảng không dùng các cột này.
- Model đăng nhập dùng bảng `nguoi_dung`. Biểu mẫu đăng ký và trang hồ sơ dùng cột `ten`. Các cột kỹ thuật `email`, `password`, `remember_token` và `email_verified_at` giữ tên theo cơ chế xác thực của Laravel.
- Cấu hình bảng lưu mã đặt lại mật khẩu thành `ma_dat_lai_mat_khau`. Bảng này giữ ba cột `email`, `token` và `created_at` mà Laravel sử dụng. Khi chuyển thiết kế thành migrations, hợp nhất với migrations xác thực mặc định để mỗi bảng chỉ được tạo một lần.
