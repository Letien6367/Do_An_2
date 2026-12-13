# Đồ án 2 · Website đặt phòng và quản lý khách sạn

## 1. Sản phẩm và hiện trạng

Website cho **một khách sạn**, phục vụ khách tự đặt online và nhân viên vận hành tại quầy. Một lượt đặt đi từ chọn ngày, báo giá, xác nhận đến xếp phòng, ghi dịch vụ, trả phòng, thanh toán và đánh giá. Khách có thể xem lại toàn bộ lịch sử và quyền lợi Thường/VIP. Quản trị viên nhìn được doanh thu và số phòng thực sự đã bán.

Đầu vào của giai đoạn phát triển là [thiết kế 20 bảng](DATABASE_DESIGN.md) và [script MySQL](../database/hotel_booking.sql). Các tính năng bên dưới là yêu cầu cần triển khai. Tiến độ của từng tính năng được theo dõi trong [danh sách task](PROGRESS.md).

**Công nghệ** gồm ReactJS và Bootstrap cho frontend tiếng Việt, Laravel/PHP cho backend và MySQL/InnoDB cho dữ liệu. Frontend và backend nằm trong cùng dự án, kết nối qua Inertia.js. Ví dụ, khi khách tìm phòng, trang React gửi ngày nhận/trả tới Laravel. Laravel truy vấn MySQL, tính số chỗ và tổng giá rồi trả kết quả để React hiển thị.

Giao diện khách ưu tiên điện thoại. Màn hình lễ tân ưu tiên tra cứu và thao tác nhanh tại quầy. Hiển thị tiền VND và ngày theo lịch Việt Nam. Dùng giá nguyên đồng, lưu thời điểm theo UTC và diễn giải ngày kinh doanh tại `Asia/Ho_Chi_Minh`.

## 2. Vai trò và ranh giới dữ liệu

| Người dùng | Được thực hiện | Giới hạn dữ liệu |
|---|---|---|
| Khách hàng | Trước đăng nhập: xem phòng, tiện nghi, đánh giá, tìm chỗ và xem báo giá. Sau đăng nhập: đặt phòng, chọn dịch vụ/cọc, xem lịch sử, hóa đơn và hạng, gửi yêu cầu đổi/hủy, đánh giá và đặt lại | Chỉ đọc, sửa dữ liệu đặt phòng của chính mình |
| Lễ tân | Tra hồ sơ, đặt tại quầy, duyệt đổi/hủy, nhận/trả/chuyển phòng, ghi dịch vụ, thu tiền và lập hóa đơn. Phân công dọn phòng, nhận và cập nhật việc được giao, báo hỏng | Chỉ người được giao cập nhật tiến độ dọn; quyền duyệt hoàn tiền, cấu hình, quản trị tài khoản và xem báo cáo thuộc quản trị viên |
| Quản trị viên | Điều hành nghiệp vụ tại quầy, phân công buồng phòng, xử lý báo hỏng và lịch bảo trì; quản lý phòng, giá, dịch vụ, hạng, khuyến mãi và chính sách; duyệt hoàn tiền, phản hồi đánh giá, xem báo cáo; quản trị tài khoản, phân quyền và tra nhật ký | Ghi nhật ký các điều chỉnh, giao dịch và thay đổi quyền; bảo vệ tài khoản quản trị hoạt động cuối cùng |

## 3. Chức năng theo hành trình người dùng

| Mã | Chức năng và kết quả mà người dùng nhìn thấy |
|---|---|
| F01 · Tài khoản | Khách đăng ký, đăng nhập, đặt lại mật khẩu và cập nhật hồ sơ. Tạo khách tại quầy khi chưa có tài khoản. Chỉ liên kết hồ sơ cũ sau khi xác minh quyền sở hữu. |
| F02 · Danh mục và tìm phòng | Xem danh sách/chi tiết, ảnh đại diện, bộ ảnh, sức chứa, giá cơ bản, tiện nghi và điều khoản. Nhập ngày nhận/trả, số phòng, số khách, lọc theo tiện nghi và khoảng giá. Kết quả cho biết còn bao nhiêu phòng và tổng tiền của kỳ nghỉ. |
| F03 · Đặt phòng | Chọn một hay nhiều phòng và loại phòng, phân bổ số khách, thêm thông tin liên hệ, tên người ở, yêu cầu đặc biệt, dịch vụ tùy chọn. Xem giá từng đêm, giảm VIP, mã ưu đãi và số phải trả trước khi xác nhận. Nhận một mã đặt duy nhất. |
| F04 · Cọc, thanh toán và email | Chọn trả tại quầy hoặc cọc qua cổng thử nghiệm. Xem trạng thái chờ, thành công, thất bại, hết hạn, số đã thu và còn phải thu. Nhận email xác nhận đặt phòng và hủy. |
| F05 · Lịch sử | Xem các nhóm sắp tới, đang ở, hoàn tất, đã hủy/hết hạn/không đến. Chi tiết hiển thị số phòng đặt, đêm ở, giá đã chốt, cọc, dịch vụ, hóa đơn và tiến độ yêu cầu đổi/hủy. |
| F06 · Thành viên | Trang hồ sơ hiện số đêm đã tích lũy, hạng hiện tại, quyền lợi, số đêm còn thiếu và ưu đãi khi đặt. Quản trị viên điều chỉnh được ngưỡng và phần trăm giảm cho đơn mới. |
| F07 · Sau lưu trú | Chủ đơn hoàn tất được chấm 1–5 sao và bình luận một lần; quản trị viên phản hồi. Nút đặt lại điền sẵn loại/số lượng phòng rồi yêu cầu ngày mới và báo giá lại. |
| F08 · Lễ tân | Xem danh sách đến/đi theo ngày, sơ đồ phòng theo tầng, tra theo mã/điện thoại. Tạo đơn tại quầy, xếp số phòng thực tế, nhận phòng, chuyển phòng, gia hạn, xử lý không đến và trả từng phòng trong đơn. |
| F09 · Buồng phòng | Trả phòng sinh việc dọn; lễ tân phụ trách nhận việc, đánh dấu đang dọn/đã sạch, báo hỏng. Quản trị viên hoặc lễ tân phân công dọn. Quản trị viên lên lịch bảo trì và mở lại phòng. |
| F10 · Dịch vụ và hóa đơn | Quản lý danh mục và giá dịch vụ. Khách yêu cầu khi đặt hoặc lễ tân ghi thêm trong kỳ ở. Chỉ dịch vụ đã phục vụ được tính vào hóa đơn. Lễ tân xem bảng kê, khấu trừ cọc, ghi thu hoặc đề nghị xử lý hoàn; khách xem/in hóa đơn. |
| F11 · Quản lý kinh doanh | Quản lý loại phòng, phòng, tầng, giá từng ngày/cuối tuần/lễ, điều khoản đổi hủy, mã giảm và giới hạn lượt dùng. Bảo toàn giá/chính sách đã chốt của đơn cũ. |
| F12 · Quản trị và lịch sử | Quản trị viên quản lý nhân viên, phân quyền, khóa/mở tài khoản. Lễ tân và quản trị viên tra hồ sơ, hạng, lịch sử lưu trú để phục vụ khách. Quản trị viên tra nhật ký theo tác nhân, đơn, thao tác và thời gian. |
| F13 · Báo cáo | Lọc khoảng ngày để xem doanh thu phòng/dịch vụ/phí hủy, tiền thực thu, tỷ lệ lấp đầy, tỷ lệ hủy, loại phòng được đặt nhiều, khách quay lại và kênh online/tại quầy. |

## 4. Quy tắc định lượng và trạng thái

**Bán theo đêm.** Khoảng ở là [ngày nhận, ngày trả). Một phòng từ 10/06 đến 12/06 chiếm hai đêm 10 và 11. Phòng có thể nhận khách mới ngày 12 sau khi dọn. Một đơn đặt hai phòng trong hai đêm sinh một phiếu, hai chi tiết, bốn dòng đêm. Kiểm tra sức chứa theo từng phòng. Dùng chung tồn phòng cho cả hai kênh.

**Chốt giá.** Từng đêm lấy giá riêng theo ngày, thiếu thì dùng giá cơ bản. Giảm VIP trên giá gốc rồi giảm khuyến mãi trên phần còn lại; làm tròn mỗi khoản đến đồng, tổng giảm không vượt giá đêm. Ví dụ đêm giá 1.000.000đ, VIP 5% và mã 10% cho ra 50.000đ + 95.000đ tiền giảm, còn 855.000đ. Đơn hiển thị bằng dữ liệu đã chốt. Khi khách sửa ngày hoặc gia hạn, giữ nguyên các đêm không đổi, báo giá lại các đêm mới và yêu cầu xác nhận nếu số tiền thay đổi.

**Tránh bán trùng.** Tìm kiếm cho kết quả tại thời điểm đọc. Khi ghi đơn, khóa các loại phòng theo thứ tự ID, kiểm tra lại từng đêm, sức chứa, tình trạng hoạt động, bảo trì và hạn giữ chỗ rồi ghi nguyên đơn. Nếu hai người cùng lấy phòng hoặc lượt mã cuối, chỉ một giao dịch được hưởng chỗ hoặc lượt ưu đãi đó. Nếu giá đổi từ lúc xem, hiển thị giá mới để xác nhận lại. Một lần nhấn gửi lại do mất mạng không được tạo thêm phiếu.

| Đối tượng | Chuyển trạng thái nghiệp vụ |
|---|---|
| Phiếu đặt | Đơn lập tại quầy vào `da_xac_nhan`. Đơn online trả tại khách sạn vào `cho_xac_nhan`. Đơn online chọn cọc bắt đầu ở `cho_xu_ly`, sang `cho_xac_nhan` khi nhận cọc đúng hạn hoặc `het_han` khi hết hạn giữ chỗ. Lễ tân hoặc quản trị viên xác nhận. Chủ đơn có thể rút đơn online đang chờ xác nhận nếu chưa từng thu tiền. Trước nhận phòng có thể `da_huy` hoặc `khong_den` theo nghiệp vụ. Nhận phòng đầu tiên chuyển `dang_luu_tru`; hoàn tất khi mọi phòng đã được xử lý. |
| Đêm lưu trú | Tạo `da_giu_cho`. Xếp phòng phải đúng loại, không trùng đêm hoặc bảo trì. Khi trả phòng, đánh dấu đêm thực tế `da_o`, trả lại đêm thừa thành `da_tra_cho` với số phòng được xóa. Lưu vết việc chuyển phòng. |
| Yêu cầu đổi/hủy | `cho_xu_ly` → `da_duyet` hoặc `tu_choi`. Có thể áp dụng cả đơn hoặc một chi tiết. Duyệt đổi kiểm tra lại tồn, duyệt hủy xử lý các đêm chưa ở. Hủy một phòng trong đơn nhiều phòng chỉ giải phóng phần đó. |
| Tiền | Chỉ giao dịch `thanh_cong` tác động số dư. Thu ròng = cọc + thanh toán − hoàn. Hoàn tiền liên kết đúng khoản thu gốc; tổng đã hoàn và đang hoàn không vượt tiền đã thu. Không dùng tiền cọc làm doanh thu lần thứ hai. |
| Hóa đơn | Một hóa đơn tổng kết cho mỗi đơn. Tổng dòng = số lượng × đơn giá − tiền giảm. Chốt tên, giá và số tiền thu tại lúc lập. Có thể chốt hóa đơn phí hủy cho đơn hủy toàn bộ. |
| Buồng phòng | Trạng thái sạch/cần dọn/đang dọn phục vụ bàn giao. Quản trị lập lịch bảo trì và xử lý các bước bắt đầu, hủy lịch chờ hoặc hoàn tất sau khi sửa xong. Ngày kết thúc là dự kiến, lịch mở quá hạn tiếp tục khóa bán cho đến khi hoàn tất. Hoàn tất bảo trì chuyển phòng sang cần dọn/kiểm tra lại. Lễ tân tiếp nhận theo dõi việc vệ sinh và xác nhận phòng sạch. Sự cố ảnh hưởng sử dụng còn mở chặn xác nhận sạch và nhận khách. Báo hỏng ban đầu là ghi nhận sự cố; quản trị viên kiểm tra các đơn bị ảnh hưởng trước khi khóa bán. |
| VIP | Khởi tạo Thường và VIP. Mốc mẫu 10 đêm hoàn tất → VIP giảm 5% tiền phòng cho lần đặt sau. Đếm ngày lưu trú phân biệt của chủ đơn trên các đơn đã hoàn tất, kể cả đặt hộ. Hai phòng cùng đêm chỉ cộng một đêm. |

**Quy ước nghiệp vụ đề xuất để chạy demo.** Nhận phòng chuẩn 14:00, trả phòng 12:00 giờ Việt Nam. Giữ chỗ cọc 15 phút; số tiền cọc là 30% tiền phòng sau giảm, làm tròn đồng. Mức phí hủy muộn tính theo phần trăm trong phiên bản chính sách gắn với đơn, trên tiền phòng sau giảm của các đêm bị hủy. Hạn giữ, tỷ lệ cọc và giờ chuẩn là cấu hình Laravel. Thời điểm kiểm tra hủy là lúc khách gửi yêu cầu. Một lần đặt dùng tối đa một mã bên cạnh ưu đãi VIP. Phiếu chờ cọc còn hạn giữ một lượt mã; hủy toàn bộ trước lưu trú hoặc hết hạn thì trả lượt. Hủy một phần vẫn giữ lượt nếu còn phòng. Thanh toán tại quầy dùng tiền mặt/chuyển khoản. Cổng online chạy sandbox. Tất cả mức mẫu này cần hiển thị rõ trước khi khách xác nhận.

## 5. Chất lượng và nghiệm thu cuối

- Giao diện ReactJS/Bootstrap tiếng Việt. Mỗi form giữ dữ liệu hợp lệ khi báo lỗi, đặt lỗi từ Laravel cạnh trường tương ứng và thông báo số tiền, bước tiếp theo. Danh sách dài có lọc/phân trang. Có nhãn cho trường nhập, thao tác được bằng bàn phím, không chỉ dùng màu để biểu thị trạng thái.
- Endpoint quản trị kiểm tra vai trò. Endpoint khách kiểm tra chủ sở hữu cả khi truy cập thẳng URL. Trang công khai chỉ hiện thông tin phòng và nội dung đánh giá phù hợp; giữ riêng số điện thoại, email, danh sách người ở và dữ liệu thanh toán.
- Kiểm thử với MySQL thật cho khóa, JSON, tiền và ràng buộc. Dùng thời gian cố định trong test cho hết hạn, hủy sát giờ và hai ngày liền kề. Kiểm tra rollback khi lỗi giữa chừng và chạy lại các thao tác nhạy cảm.
- Kịch bản bàn giao gồm khách đặt 2 phòng × 2 đêm, lễ tân tìm được đơn, nhận từng phòng, thêm dịch vụ, trả và thu tiền, khách xem hóa đơn và đánh giá. Đối chiếu bốn dòng đêm với hai đêm cộng hạng, một hóa đơn, đúng tổng doanh thu, hai phòng có việc dọn.
- Kịch bản cạnh tranh gồm hai yêu cầu lấy phòng cuối, hai lần callback cùng giao dịch và một callback sau hết hạn. Kết quả mong đợi lần lượt là một đơn hợp lệ, một khoản thu, và trường hợp cọc muộn cần đối soát. Phòng đã bán cho khách khác không bị thu hồi.

### Duyệt đơn trực tuyến

Đơn thanh toán tại khách sạn giữ tồn theo đêm và chờ lễ tân hoặc quản trị viên xác nhận. Đơn chọn cọc VNPAY giữ chỗ có hạn, sau khi ghi nhận cọc đúng hạn sẽ chờ nhân viên xác nhận. Đơn tạo tại quầy được xác nhận khi lập. Nhân viên ghi lý do khi từ chối đơn hoặc hủy trước khi khách nhận phòng. Hủy theo đề nghị của khách áp dụng chính sách của đơn. Nếu khách sạn chủ động hủy hoặc từ chối, phí hủy bằng 0. Sổ thu ghi nhận khoản cần hoàn để đối soát riêng.
