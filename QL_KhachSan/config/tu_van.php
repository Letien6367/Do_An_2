<?php

// Lễ tân có thể bổ sung câu trả lời đã xác nhận và những cách khách thường hỏi.
// Khi nội dung còn trống, chatbot hiển thị số điện thoại và Zalo.
return [
    'dia_chi' => ['tu_khoa' => ['địa chỉ khách sạn', 'địa chỉ', 'khách sạn ở đâu', 'chỉ đường', 'bản đồ'], 'noi_dung' => ''],
    'gui_xe' => ['tu_khoa' => ['gửi xe', 'đỗ xe', 'đậu xe', 'bãi xe', 'bãi đỗ', 'parking', 'chỗ để xe', 'để ô tô', 'đậu ô tô'], 'noi_dung' => ''],
    'thu_cung' => ['tu_khoa' => ['thú cưng', 'chó mèo', 'mang chó', 'mang mèo', 'vật nuôi', 'đem chó', 'đem mèo', 'dẫn cún', 'pet friendly'], 'noi_dung' => ''],
    'hanh_ly' => ['tu_khoa' => ['hành lý', 'giữ đồ', 'gửi đồ', 'gửi vali', 'giữ vali', 'gửi va li'], 'noi_dung' => ''],
    'ho_boi' => ['tu_khoa' => ['hồ bơi', 'bể bơi', 'hồ tắm', 'swimming pool'], 'noi_dung' => ''],
    'tre_em' => ['tu_khoa' => ['phụ thu trẻ em', 'chính sách trẻ em', 'giường phụ', 'nôi em bé', 'bé có mất phí', 'trẻ em có tính tiền', 'bé có phụ thu'], 'noi_dung' => ''],
    'tiep_can' => ['tu_khoa' => ['xe lăn', 'khuyết tật', 'lối tiếp cận', 'thang máy'], 'noi_dung' => ''],
    'dua_don' => ['tu_khoa' => ['đưa đón sân bay', 'đón ở sân bay', 'xe đưa đón', 'đón tại sân bay', 'đón ở ga'], 'noi_dung' => ''],
    'giay_to' => ['tu_khoa' => ['giấy tờ nhận phòng', 'mang giấy tờ', 'cần giấy tờ', 'căn cước', 'cccd', 'hộ chiếu'], 'noi_dung' => ''],
    'hut_thuoc' => ['tu_khoa' => ['hút thuốc', 'phòng không khói thuốc'], 'noi_dung' => ''],
    'theo_gio' => ['tu_khoa' => ['thuê theo giờ', 'phòng theo giờ', 'nghỉ theo giờ', 'thuê vài tiếng', 'nghỉ trưa'], 'noi_dung' => ''],
    'wifi' => ['tu_khoa' => ['mật khẩu wifi', 'pass wifi', 'mật khẩu wi fi', 'pass wi fi'], 'noi_dung' => ''],
    'dat_online' => [
        'tu_khoa' => ['cách đặt phòng', 'hướng dẫn đặt phòng', 'đặt phòng như thế nào', 'đặt phòng sao', 'đặt phòng kiểu gì', 'đặt phòng ở đâu', 'đặt phòng có cần đăng nhập', 'chưa có tài khoản', 'không đăng nhập có đặt được'],
        'noi_dung' => 'Anh/chị có thể xem giá và phòng trống trước khi đăng nhập. Để đặt, chọn “Xem phòng”, kiểm tra ngày và số khách, rồi đăng nhập để điền thông tin. Xem lại tổng tiền và điều khoản trước khi bấm “Gửi đơn đặt phòng”.',
    ],
    'giu_phong' => [
        'tu_khoa' => ['xem giá có giữ phòng', 'xem giá thì đã giữ chỗ', 'giữ chỗ chưa', 'chat có giữ phòng', 'đặt giúp tôi luôn', 'đặt giúp mình luôn', 'chốt phòng giúp', 'giữ phòng giúp', 'giữ phòng cho mình'],
        'noi_dung' => 'Xem báo giá trong chat chưa giữ phòng. Anh/chị mở “Xem phòng” để kiểm tra lại giá và chỗ, sau đó tiếp tục đặt trên website. Em không thể tạo đơn trong chat.',
    ],
    'dat_ho' => [
        'tu_khoa' => ['đặt hộ', 'đặt giùm', 'đặt cho bố mẹ', 'đặt cho ba mẹ', 'đặt cho người khác', 'đặt cho bạn', 'người đặt không ở'],
        'noi_dung' => 'Trong bước đặt phòng có phần liên hệ và danh sách khách ở từng phòng. Anh/chị điền đúng người sẽ lưu trú và hỏi lễ tân trước về thủ tục nếu người đặt không đi cùng. Vui lòng không gửi giấy tờ qua chat.',
        'lien_he' => true,
    ],
    'yeu_cau_rieng' => [
        'tu_khoa' => ['yêu cầu đặc biệt', 'phòng cạnh nhau', 'phòng kế nhau', 'phòng gần nhau', 'phòng liền nhau', 'phòng cùng tầng', 'phòng tầng cao', 'phòng yên tĩnh', 'chọn số phòng', 'xa thang máy'],
        'noi_dung' => 'Anh/chị ghi mong muốn vào ô “Yêu cầu đặc biệt” khi đặt phòng. Lễ tân sẽ cần kiểm tra phòng thực tế trước khi xác nhận có thể sắp xếp theo yêu cầu.',
        'lien_he' => true,
    ],
    'gia_phong' => [
        'tu_khoa' => ['giá cơ bản', 'giá thay đổi', 'sao giá khác', 'sao giá lại khác', 'giá trên web khác', 'giá cuối tuần', 'tính giá thế nào', 'giá cả kỳ là gì'],
        'noi_dung' => 'Giá cơ bản là mức tham khảo cho một phòng một đêm. Báo giá cả kỳ cộng giá từng đêm cho tất cả phòng đã chọn rồi tính các ưu đãi áp dụng. Chọn đúng ngày và số phòng để xem tổng tiền của nhóm.',
    ],
    'giam_gia' => [
        'tu_khoa' => ['nhập mã ở đâu', 'nhập mã giảm giá', 'nhập mã ưu đãi', 'áp mã', 'dùng mã', 'cộng dồn', 'giảm hạng', 'mã không áp dụng', 'mã bị lỗi'],
        'noi_dung' => 'Nhập mã vào ô “Mã ưu đãi” rồi kiểm tra lại giá. Nếu đủ điều kiện, hệ thống giảm theo hạng thành viên trước rồi áp mã trên số tiền còn lại. Anh/chị xem riêng hai khoản giảm ở bước xác nhận.',
    ],
    'dich_vu_them' => [
        'tu_khoa' => ['mua thêm dịch vụ', 'đặt thêm dịch vụ', 'thêm dịch vụ', 'tiền dịch vụ tính', 'tính phí dịch vụ', 'dịch vụ mua kèm'],
        'noi_dung' => 'Khi đặt phòng, anh/chị có thể chọn dịch vụ cho từng phòng. Bước xác nhận tách tiền phòng và tiền dịch vụ tạm tính. Dịch vụ mua kèm chỉ được tính phí khi đã phục vụ.',
    ],
    'gia_han' => [
        'tu_khoa' => ['gia hạn phòng', 'gia hạn lưu trú', 'đang ở muốn ở thêm', 'đang ở khách sạn muốn ở thêm', 'đã nhận phòng muốn ở thêm', 'đang ở muốn kéo dài'],
        'noi_dung' => 'Nếu đang lưu trú, anh/chị cho lễ tân biết ngày trả mới để kiểm tra chỗ và báo giá các đêm thêm. Chat chưa thay đổi ngày trả trên đơn của mình.',
        'lien_he' => true,
    ],
    'dat_lai' => [
        'tu_khoa' => ['đặt lại phòng', 'đặt lại như lần trước', 'đặt lại đơn cũ', 'đặt giống lần trước', 'đặt lại chuyến trước'],
        'noi_dung' => 'Mở “Đặt phòng của tôi”, chọn đơn cũ rồi tìm mục “Đặt lại”. Kiểm tra ngày mới, giá và tình trạng phòng trước khi gửi đơn mới.',
        'lich_su' => true,
    ],
    'rut_don' => [
        'tu_khoa' => ['rút yêu cầu đặt phòng', 'rút đơn', 'lỡ đặt nhầm', 'đặt nhầm ngày', 'đặt trùng đơn', 'đặt hai lần'],
        'noi_dung' => 'Kiểm tra từng đơn trong “Đặt phòng của tôi”. Nếu đơn trực tuyến đang chờ xác nhận và chưa thu tiền, hãy xem có nút “Rút yêu cầu đặt phòng” không. Nếu đã thanh toán, kiểm tra điều khoản đổi hoặc hủy trước khi gửi yêu cầu.',
        'lich_su' => true,
    ],
    'nhan_phieu' => [
        'tu_khoa' => ['đơn đặt tại quầy', 'đã đặt tại quầy', 'nhận lịch sử đặt', 'liên kết đơn tại quầy', 'đặt ở quầy không thấy', 'thêm đơn tại quầy'],
        'noi_dung' => 'Sau khi đăng nhập, vào “Hồ sơ”, chọn “Nhận lịch sử đặt vào tài khoản” và làm theo bước xác minh. Không gửi mã xác minh hay giấy tờ trong chat.',
    ],
    'otp' => [
        'tu_khoa' => ['mã otp', 'gửi lại otp', 'chưa nhận được otp', 'không nhận được otp', 'otp hết hạn', 'gửi lại mã', 'chưa nhận được mã đặt lại mật khẩu'],
        'noi_dung' => 'Nếu đang đặt lại mật khẩu, anh/chị kiểm tra cả thư rác và dùng mã trong email mới nhất. Khi hết thời gian chờ, bấm “Gửi lại mã” ở màn hình xác minh. Không gửi mã OTP cho bất kỳ ai, kể cả trong chat.',
    ],
];
