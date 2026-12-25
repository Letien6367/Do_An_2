# Rà soát chức năng và giao diện khách sạn An Nhiên

**Ngày 22/12/2026 · Laravel, Inertia, React, MySQL · F01–F13 và trợ lý**

**Khuyến nghị giữ trạng thái đang nghiệm thu.** Luồng đặt và lưu trú đúng lịch chạy xuyên suốt. Tám vấn đề ưu tiên cao dưới đây có thể làm sai đơn, sai tiền, sai số đêm hoặc chặn vận hành. Nên xử lý mục 01–05 trước, rồi kiểm tra lại các trạng thái chờ ở 06–08. Mục 09–20 gồm rủi ro vận hành, sai lệch với đặc tả và cải tiến giao diện.

## Kết quả kiểm tra

- `npm.cmd run build` thành công. Sau khi build, `php artisan test --compact` đạt **186 ca, 3.940 kiểm chứng** trên kết nối `mysql_test`. Bộ hiện có bao gồm tranh phòng, gửi lặp, phân quyền, giá, thanh toán giả lập và trợ lý.
- Chạy thêm **13 ca tạm, 89 kiểm chứng** qua PHPUnit với dữ liệu mẫu trên CSDL test. Các ca chẩn đoán xác nhận hành vi hiện tại, kể cả kết quả sai. Không cộng vào tổng số test hồi quy đạt. Không sửa mã ứng dụng hay bộ test của dự án.
- **Luồng chuẩn qua HTTP Laravel** đi từ khách xem giá, đặt 2 phòng × 2 đêm, lễ tân duyệt, xếp và nhận từng phòng, phục vụ 1 suất ăn, trả phòng, lập hóa đơn, ghi thu đến khách xem hóa đơn và đánh giá. Kết quả có 4 đêm phòng × 600.000 ₫ + 80.000 ₫ dịch vụ, 1 hóa đơn, doanh thu và thu ròng cùng 2.480.000 ₫, dư 0 ₫, 2 đêm xét hạng, 2 việc dọn, 1 đánh giá 5 sao.
- **Chrome** đã mở 33 trang ở chiều rộng 320, 390 và 1.440 px với khách vãng lai và ba vai trò demo. Không ghi nhận lỗi JavaScript chưa xử lý, ảnh tải lỗi hay tràn ngang toàn trang trong lần quét này. Đã thử thêm tìm từ trang chủ, ngày sai, chế độ tối, tìm phòng bằng biểu mẫu trợ lý, mở thẻ kết quả và hai bộ lọc báo cáo. Phần giao diện dưới đây có ảnh minh họa.
- **Giới hạn** gồm các biểu mẫu và trạng thái chưa thao tác hết, điện thoại vật lý, bản in giấy, SMTP, OTP gửi đến hộp thư thật, Gemini trực tiếp, thanh toán, IPN và hoàn qua VNPAY thật. Các ca tạo đơn và giao dịch dùng CSDL test, email giả lập. Kịch bản xuyên suốt dùng HTTP nội bộ của Laravel. Không có phiên trình duyệt liên tục từ đặt đến đánh giá.

## P1 · Tám vấn đề đã tái hiện trên MySQL test

### 01 · Hai tab có thể xác nhận nhầm đơn và nhầm khách

Mở xác nhận A với 2 phòng, sau đó xem trước B với 1 phòng trong cùng phiên. Gửi yêu cầu xác nhận giống nút ở A, kết quả lưu **1 phòng của B**. Tại quầy, mở lần lượt xác nhận của khách A và B rồi gửi từ A, đơn thuộc **hồ sơ B**. Đã mô phỏng thứ tự các yêu cầu HTTP, không cần hai lần gửi đồng thời.

Màn hình hiển thị mã lần đặt nhưng chỉ gửi hình thức thanh toán. Máy chủ lấy bản nháp mới nhất của phiên. Cần ràng buộc lần gửi với đúng mã và phiên bản báo giá, khách và người tạo. Từ chối bản cũ kèm thông báo xem lại. Kiểm tra cả mở tab mới, nút Back và gửi lại cùng một xác nhận.

Nguồn — `NguoiDung/DatPhong/XacNhan.jsx:22,144`, `DatPhongOnlineController.php:82,109–112`, `DatPhongTaiQuayController.php:45–59,75–80`.

### 02 · Đến muộn 2 ngày, ở 1 đêm nhưng ghi nhận 3 đêm

Đặt 10–13/12, thực nhận 15 giờ ngày 12, trả 11 giờ ngày 13. Với giá 600.000 ₫/đêm, hệ thống lập hóa đơn **1.800.000 ₫**, cộng **3 đêm VIP** và ghi **3 phòng-đêm đã ở**. Khi trả, hệ thống lấy mọi đêm trước ngày kết thúc mà không giới hạn theo ngày nhận thực tế.

Theo T34–T36, cần phân biệt đêm thực ở và phí giữ phòng hoặc đến muộn nếu có. Chỉ 1 đêm được tính cho công suất và tích hạng. Nếu có thu cho thời gian trước khi nhận, cần thể hiện căn cứ riêng trên bảng kê. Kiểm tra thêm nhận sau nửa đêm và trả ngay trong ngày.

Nguồn — `TraPhongLuuTru.php:30–47`, `QuyetToanHoaDon.php:24–34`, `TichLuyThanhVien.php:9–16`, `BaoCaoCongSuat.php:46–48`.

### 03 · Đổi lịch sau khi xếp phòng làm kẹt bước nhận khách

Đã xếp cho 10–11/12, khách đồng ý giá mới và lễ tân duyệt thành 10–12/12. Chỉ **1/2 đêm** có phòng vật lý. Nhận khách bị chặn. Xếp lại cùng phòng và tên không bổ sung đêm thiếu. Giao diện ẩn phần xếp khi thấy số phòng cũ.

Khi duyệt cần kiểm tra và gán cùng số phòng cho toàn kỳ, hoặc bỏ toàn bộ phân phòng cũ để xếp lại và thông báo cho lễ tân. Không để một chi tiết chưa nhận khách ở trạng thái chỉ xếp một phần.

Nguồn — `XuLyDoiNgay.php:165–189`, `NhanPhongTaiQuay.php:83–90,140–149`, `LeTan/DonDatPhong/NhanPhong.jsx:34`.

### 04 · Còn chỗ từng đêm nhưng không có phòng cho cả kỳ

Cùng loại có 2 phòng. Phòng A đã được xếp đêm 10, B đã được xếp đêm 11. Hệ thống báo còn **1 phòng** từ 10 đến 12 và duyệt đổi một đơn khác vào kỳ này. Danh sách phòng xếp được trả về **0**. Mỗi đêm còn một chỗ ở hai phòng khác nhau, trong khi quy trình nhận yêu cầu một số phòng xuyên suốt.

Cần kiểm tra khả năng bố trí liên tục ở bước chốt, hoặc hỗ trợ xếp lại các lịch chưa nhận một cách an toàn. Kiểm tra tương tự khi lịch bảo trì xen kẽ. Không trừ thêm lần nữa các đơn đã được gán phòng.

Nguồn — `TonPhong.php:24–43`, `TaoPhieuDatPhong.php:104–117`, `XuLyDoiNgay.php:148–164`, `NhanPhongTaiQuay.php:19–42,105–113`.

### 05 · Phí hủy cả đơn cao hơn tổng phí hủy từng phòng

Hai phòng 600.000 ₫, sau khi đổi riêng một phòng thì ngày nhận lần lượt là 07 và 15/12. Lúc 15 giờ ngày 06/12, chính sách miễn phí trước ít nhất 24 giờ và phí muộn 50%. Ước tính cả đơn **600.000 ₫**, từng phòng **300.000 + 0 ₫**. Hệ thống lấy ngày sớm nhất để tính phí cho tất cả. Đúng 14 giờ ngày 06/12, phòng nhận 14 giờ ngày 07 vẫn bị tính 300.000 ₫ dù điều khoản mẫu ghi “ít nhất 24 giờ”.

Tính hạn theo từng phòng, cộng tiền sau khi áp chính sách từng phần và dùng cùng kết quả cho báo phí, duyệt, hóa đơn. Thử trước, đúng và sau mốc một giây.

Nguồn — `GuiYeuCauDoiHuy.php:18–42`, `XuLyHuyDon.php:114–123`, `HotelDemoSeeder.php:53`.

### 06 · Đổi lịch 366 đêm làm mất đường xử lý trên giao diện

Gửi lịch 12/12/2026–13/12/2027. Hệ thống lưu yêu cầu chờ. Khi lễ tân mở trang xử lý, bước báo giá báo quá 365 đêm và trả HTTP 302 về trang trước. Lễ tân không tới được nút từ chối trên trang đó, khách bị chặn gửi yêu cầu khác. Từ chối qua nghiệp vụ máy chủ vẫn có thể thực hiện.

Kiểm tra tối đa 365 đêm và giờ nhận mới ngay khi gửi. Cho phép mở trang xử lý và từ chối kể cả khi không lập được báo giá.

Nguồn — `DoiHuyRequest.php:16–24`, `GuiYeuCauDoiHuy.php:72–86`, `XuLyDoiNgay.php:41`, `XuLyYeuCauController.php:13–19`.

### 07 · Email xác nhận cũ có thể được gửi sau email hủy

Mô phỏng lỗi gửi thư xác nhận, sau đó khách sạn hủy đơn và gửi thư hủy thành công. Chạy lại hàng đợi cho thư còn tồn. Thứ tự thư mà bộ giả lập nhận được là **hủy → xác nhận**. Khách có thể hiểu rằng đơn đã được khôi phục.

Trước khi gửi lại, đối chiếu trạng thái và phiên bản đơn. Bỏ qua xác nhận đã lỗi thời và ghi lý do. Kiểm tra cả trường hợp đổi ngày khi còn thư chờ.

Nguồn — `EmailDatPhong.php:30–49,52–95`.

### 08 · Sự cố chặn nhận khách biến mất sau 20 báo hỏng mới

Tạo một báo hỏng ảnh hưởng sử dụng và thêm 20 báo hỏng nhẹ. Phòng vẫn bị chặn nhưng danh sách quản trị chỉ trả 20 bản ghi gần nhất, thiếu sự cố ban đầu. Nút xử lý hoặc tạo lịch cho bản ghi này không còn trong danh sách. Phần việc dọn có phân trang riêng.

Ưu tiên tất cả sự cố còn mở, cho lọc theo phòng, mức độ và trạng thái, phân trang độc lập. Từ cảnh báo phòng bị chặn nên mở được đúng sự cố.

Nguồn — `DonPhongController.php:29–54`, `SuCoPhong.php:10–28`, `LeTan/DonPhong/DanhSach.jsx:48–52`.

## P2 · Dữ liệu, thu tiền và quyền thao tác

| Mục | Tình huống và kết quả | Hướng xử lý và vị trí kiểm tra |
|---|---|---|
| 09 · Liên kết lịch sử tại quầy | **Đã thử.** Nhập lịch sử đủ ngưỡng VIP của CSDL test. Hồ sơ hiện 10 đêm, còn thiếu 0, vẫn hạng Thường, giảm 0%. Báo giá dùng hạng đang lưu. | Xét lại hạng trong giao dịch gộp sau khi chuyển đơn. Đếm ngày phân biệt nếu hai hồ sơ có đêm trùng. `NhanPhieuTaiQuayController.php:52–56`, `HoSoController.php:26–37`, `BaoGiaPhong.php:32–40`. |
| 10 · Thu dư trước khi lập hóa đơn | **Đã thử.** Đơn xác nhận 600.000 ₫ chưa có dịch vụ vẫn ghi thành công khoản thanh toán 6.000.000 ₫. Chỉ sau phát hành hóa đơn mới kiểm tra trần theo số còn thiếu. Đây là rủi ro nhập nhầm. | Nên cảnh báo và yêu cầu giải thích khoản vượt tạm tính, hoặc chặn nếu khách sạn không nhận ứng trước vượt mức. Không tự bỏ qua khoản tiền đã thực nhận. `SoThuTaiQuay.php:57–74`, `LeTan/SoThu/ChiTiet.jsx`. |
| 11 · Mã giảm 100% và cọc 0 ₫ | **Đã thử với cấu hình cổng giả.** Khuyến mãi hợp lệ giảm toàn bộ tiền phòng. Chọn cọc vẫn tạo đơn chờ, sau đó ứng dụng từ chối khởi tạo thanh toán vì số tiền bằng 0. | Chỉ cho chọn cọc khi số tiền nằm trong khoảng cổng chấp nhận. Kiểm tra lại trước khi lưu phiếu và cho chọn xác nhận không cọc. `KhuyenMaiRequest.php:28`, `DatPhongOnlineController.php:102–113`, `VnPaySandbox.php:51–57`. |
| 12 · Đơn hết hạn còn dịch vụ chờ | **Đã thử.** Chọn ăn sáng, để quá hạn cọc rồi chạy xử lý hết hạn. Đêm đã trả chỗ nhưng phiếu ăn sáng vẫn ở `da_yeu_cau`. Trang khách diễn giải thành “Chờ phục vụ”. Chưa thấy khoản này bị đưa vào hóa đơn. | Đóng dịch vụ chờ trong giao dịch hết hạn, dùng chung logic cho lịch chạy và IPN muộn. `GiuChoCoHan.php:35–46`, `VnPaySandbox.php:143–149`, `ThanhCong.jsx:128–136`. |
| 13 · Phân công dọn phòng | **Đối chiếu tài liệu và code.** F09 và T37 cho lễ tân phân công. Route và giao diện chỉ cho quản trị giao việc, lễ tân tự nhận việc trống. Quản trị cũng được cập nhật tiến độ thay người phụ trách. Nhật ký tiến độ dự án có mô tả gần với cách triển khai. | Chốt lại ma trận quyền. Nếu giữ yêu cầu F09, tách quyền giao việc khỏi quản lý phòng. Nếu giữ cách vận hành hiện tại, đồng bộ T37 và đặc tả. `routes/web.php:143–144`, `config/phan_quyen.php`, `DonPhongController.php:109–118`. |

## Giao diện và trải nghiệm

| Mục | Quan sát | Đề xuất |
|---|---|---|
| 14 · Tìm phòng | **Chrome.** Tại `/phong`, nhập ngày nhận 12/01/2027, trả 10/01/2027, 3 phòng. Sau khi gửi, hai ngày trống, số phòng về 1 và không báo lỗi. [Ảnh sau khi gửi](invalid.png) | Giữ giá trị đã nhập và hiện lỗi cạnh ngày trả. Kiểm tra thêm mã ưu đãi sai, giá tối đa thấp hơn tối thiểu. `NguoiDung/LoaiPhong/DanhSach.jsx:7–62`, `CongKhaiLayout.jsx`. |
| 15 · Báo cáo công suất | **Chrome.** Lọc từ 22/12 đến 01/12/2026. Trang quay về kỳ 01–22/12 mà không báo lỗi. Báo cáo doanh thu cùng dữ liệu giữ hai ngày sai và báo rõ. [Công suất](cong-suat.png) · [Doanh thu](doanh-thu.png) | Dùng chung cách kiểm tra và giữ dữ liệu của trang doanh thu. `QuanTri/BaoCao/CongSuat.jsx:8–18`, `DoanhThu.jsx:79–95`. |
| 16 · Trợ lý trên điện thoại | **Chrome 390 × 840.** Nút “Cần tư vấn?” che một phần dòng tiện nghi ở vị trí cuộn ban đầu. Khi có 4 kết quả, khung tự cuộn xuống cuối, chỉ thấy hai lựa chọn cuối dù máy chủ xếp giá thấp trước. [Ảnh bộ lọc](invalid.png) · [Ảnh sau khi nhận báo giá](chat.png) | Thu nhỏ nút khi đang dùng bộ lọc. Với trả lời dài, đưa đầu câu trả lời mới và thẻ đầu vào vùng nhìn. `tro-ly-khach-san.css:1–14,146`, `TroLyKhachSan.jsx:44`, `TuVanController.php:317`. |
| 17 · Đơn hủy một phần hoặc trả sớm | **Đọc code.** Lịch sử lấy mọi chi tiết và đêm, kể cả đã trả chỗ, để ghi “Tổng tiền phòng” và số phòng. Chi tiết có cảnh báo về phần còn hiệu lực nhưng không đánh dấu đêm đã trả trong bảng từng phòng. | Tách giá lúc đặt và giá còn hiệu lực. Ghi trạng thái từng phòng, từng đêm. Thử đơn 2 phòng đã hủy 1 và phòng trả sớm 1 đêm. `LichSuDatPhongController.php:27–53`, `DatPhongOnlineController.php:134–155`, `ThanhCong.jsx:46–53,67–100`. |
| 18 · Đặt lại | **Đọc code.** Đơn 2 phòng cùng loại tạo 2 liên kết riêng, mỗi liên kết cố định `so_phong=1`. Khách phải tự phục hồi số lượng, khác F07. | Gom theo loại, điền số lượng cũ và hỏi lại ngày. Nêu rõ phạm vi khi khách chỉ muốn đặt lại một phòng. `ThanhCong.jsx:156–158`. |
| 19 · Trợ lý và khả năng đặt cọc | **Đọc code.** Thẻ phòng luôn ghi “Cọc online”, trong khi trang xác nhận ẩn lựa chọn nếu chưa cấu hình cổng. Với 3 khách và 2 phòng, trợ lý yêu cầu chia đều dù biểu mẫu đặt phòng cho phép 2 + 1. | Dùng cùng điều kiện cổng với bước xác nhận. Gợi ý phân bổ số khách hoặc dẫn thẳng đến form nhiều phòng. `TuVanController.php:284–317`, `TroLyKhachSan.jsx:103–108`, `XacNhan.jsx:130–135`. |
| 20 · Ngày và đơn vị đếm | **Chrome và code.** Trang chủ hiển thị ngày/tháng/năm. Ô ngày gốc trên Chrome thử nghiệm hiện tháng/ngày/năm, một số trang còn hiện năm-tháng-ngày. Bảng lễ tân ghi “Khách đến/đi” dù đếm chi tiết phòng. | Dùng ngày/tháng/năm cho phần văn bản, thêm mô tả ngày đã chọn nếu trình duyệt dùng định dạng khác. Ghi “Phòng nhận/trả” hoặc đếm khách riêng. `BangLeTanController.php:22–59`, `LeTan/BangPhong.jsx:103–104`, `ThanhCong.jsx:72–75`. |

## Đối chiếu phạm vi

| Nhóm | Phần đã kiểm tra và nguồn đối chiếu | Mục cần theo dõi |
|---|---|---|
| F01 · Tài khoản | Đăng nhập demo 3 vai trò, trang đăng ký, mật khẩu, hồ sơ, liên kết lịch sử. Bộ `TaiKhoanTest`, `HoSoMatKhauTest`, `NhanPhieuTaiQuayTest` | 09 |
| F02 · Danh mục, tìm phòng | Tìm từ trang chủ, bộ lọc, chi tiết, báo giá, tồn. `TimPhongTest`, `TonPhongTest`, `BaoGiaTest` | 04, 14, 16 |
| F03 · Đặt phòng | Đơn nhiều phòng, bản nháp, gửi lặp, cạnh tranh. `TaoPhieuDatPhongTest`, `DatPhongOnlineTest` và ca bổ sung | 01, 04 |
| F04 · Cọc, thanh toán, email | IPN giả lập, thử gửi lại thư, hết hạn. `DatPhongOnlineTest`, `SoThuTaiQuayTest` | 07, 10–12 |
| F05 · Lịch sử, đổi/hủy | Đổi một phần, phí, phê duyệt và lịch sử. `XuLyYeuCauTest`, `QuanLyDonDatPhongTest` | 03, 05, 06, 17 |
| F06 · Thành viên | Đếm đêm phân biệt, ngưỡng, gộp hồ sơ. `KhuyenMaiHangTest`, `T35T38Test` | 02, 09 |
| F07 · Sau lưu trú | Khách đánh giá, quyền phản hồi, liên kết đặt lại. `T35T38Test` và ca xuyên suốt | 18 |
| F08 · Lễ tân | Bảng phòng, đơn quầy, nhận, chuyển, gia hạn, trả phòng. `DatPhongTaiQuayTest`, `XuLyYeuCauTest` | 01–06, 20 |
| F09 · Buồng phòng | Phân công, vệ sinh, sự cố, bảo trì. `QuanLyPhongTest`, `T35T38Test` | 08, 13 |
| F10 · Dịch vụ, hóa đơn | Phục vụ, lập hóa đơn, thu và đối chiếu số dư. `SoThuTaiQuayTest`, `T35T38Test` | 02, 05, 10, 12 |
| F11 · Kinh doanh | Loại phòng, giá, khuyến mãi, hạng, chính sách. `GiaChinhSachTest`, `LoaiPhongTest`, `KhuyenMaiHangTest` | 05, 11 |
| F12 · Quản trị | Trang tài khoản, nhật ký, kiểm thử phân quyền và cạnh tranh quản trị. `NhanVienConcurrencyTest`, `PhanQuyenTest`, `NhatKyTest` | 13 |
| F13 · Báo cáo | Đối chiếu doanh thu, thu ròng, công suất và bộ lọc. `BaoCaoTest` và ca bổ sung | 02, 15 |
| Trợ lý | `TuVanTest`, biểu mẫu tìm, thẻ kết quả và chuyển sang chi tiết trên Chrome | 16, 19 |

**Cách đọc vị trí mã nguồn.** Các controller nằm trong `app/Http/Controllers`, dịch vụ trong `app/Services`, trang trong `resources/js/pages`. Ảnh chụp dùng dữ liệu local. Mức ưu tiên là đề xuất rà soát, chưa thay đổi trạng thái nghiệm thu từng phiếu.
