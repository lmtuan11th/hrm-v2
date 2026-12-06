# Checklist nghiệm thu HRM V2

Xác nhận phiên bản, môi trường UAT độc lập, người nghiệm thu và tài khoản thử. **Chỉ thêm, sửa, xóa, cấp quyền, phân tích hoặc tính công có lưu trên môi trường UAT được xác minh và phê duyệt**. Nếu thiếu môi trường, quyền hoặc dữ liệu mẫu, ghi `BLOCKED` và lý do. Dùng hồ sơ tổng hợp và tệp phi nhạy cảm. Không nhập dữ liệu thật vào biên bản.

Ghi kết quả quan sát, ngày, người thử và mô tả biến thể đã chạy. Dùng [sổ phản hồi](uat-feedback-register.md) và [mẫu ký theo phạm vi](uat-sign-off-template.md). Ca UAT-F08 kiểm kê export, hiện không có thao tác nghiệm thu export đã xác nhận.

## UAT-B01 · Quản trị · Đăng nhập và đăng xuất

- Mục tiêu và kỳ vọng. Phiên hợp lệ mở trang chính. Tài khoản sai/vô hiệu hóa bị từ chối. Đăng xuất xóa phiên.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. Phiên hợp lệ.
- Dữ liệu đề xuất. Tài khoản UAT đang hoạt động, sai mật khẩu, tài khoản đã vô hiệu hóa.

1. Đăng nhập bằng tài khoản UAT.
2. Thử lại với mật khẩu sai.
3. Thử tài khoản đã vô hiệu hóa.
4. Thoát bằng nút Đăng xuất.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B02 · Quản trị · Tài khoản và nhóm

- Mục tiêu và kỳ vọng. Chỉ có quyền phù hợp mới lưu, liên kết nhân viên cũ giữ nguyên khi sửa thông tin tài khoản.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. users.view/create/edit, roles.view/create/update.
- Dữ liệu đề xuất. Tài khoản và nhóm UAT01, một liên kết employee mẫu có sẵn.

1. Mở Tài khoản và tạo tài khoản mẫu.
2. Gán nhóm UAT và lưu.
3. Sửa tên hiển thị, tải lại.
4. Mở lại tài khoản và kiểm nhóm.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B03 · Quản trị · Quyền nhóm và quyền riêng

- Mục tiêu và kỳ vọng. Quyền hữu hiệu phản ánh override, menu/API phù hợp. Người phân quyền chỉ gán được quyền mình nắm giữ.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. permissions.view/assign, roles.view. Ethnics.view.
- Dữ liệu đề xuất. Một nhóm fixture và một user fixture, quyền xem Dân tộc.

1. Gán quyền xem cho nhóm.
2. Đăng nhập user UAT để xem menu.
3. Áp dụng Deny riêng và mở phiên lại.
4. Thu hồi Deny, gán Allow riêng, rồi thu hồi quyền thử nghiệm.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B04 · Danh mục · Dân tộc

- Mục tiêu và kỳ vọng. Mã trùng bị từ chối. Hủy giữ dữ liệu. Xóa mềm hợp lệ và grid cập nhật.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. ethnics.view/create/edit/delete.
- Dữ liệu đề xuất. Mã UAT-ETH, tên Dân tộc mẫu.

1. Tìm theo mã.
2. Thêm, sửa và tải lại.
3. Thử lưu trùng mã.
4. Hủy hộp xác nhận xóa, mở lại rồi xác nhận trên bản ghi rời.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B05 · Danh mục · Tôn giáo, học vấn, nhân sự, hợp đồng

- Mục tiêu và kỳ vọng. Mỗi bảng giữ rules, liên kết, audit và kiểu số theo nghiệp vụ. Chặn xóa nếu còn tham chiếu.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. religions.view/create/edit/delete, educations.view/create/edit/delete. Quyền từng danh mục theo Policy.
- Dữ liệu đề xuất. Dữ liệu mẫu độc lập cho Tôn giáo, Học vấn, chức danh, vị trí, loại hợp đồng.

1. Thêm và tìm mẫu ở hai danh mục.
2. Chọn lookup tốt nghiệp và chức danh trong consumer liên quan.
3. Thử xóa danh mục còn tham chiếu.
4. Kiểm dữ liệu sau lọc theo mã 0 và reset.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B06 · Danh mục · Vùng, địa chỉ và lookup

- Mục tiêu và kỳ vọng. Lookup khớp chuỗi đang đổi. Giá trị lịch sử không bị xóa khi lưu nhóm khác.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. regions.view, employees.view/edit.
- Dữ liệu đề xuất. Vùng/địa chỉ mẫu có cả mã lịch sử.

1. Mở Vùng và tra dữ liệu thử.
2. Mở hồ sơ và chọn tỉnh/huyện/xã có trong lookup.
3. Đổi cấp trên rồi kiểm lựa chọn cấp dưới.
4. Lưu thay đổi nhỏ với ID cũ hợp lệ.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B07 · Cơ cấu · Cây, parent và chuyển đơn vị

- Mục tiêu và kỳ vọng. Hierarchy hợp lệ, chặn chu trình/parent sai và xóa có tham chiếu. Scope lọc theo cây được giữ.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. org_structures.view/create/edit/delete.
- Dữ liệu đề xuất. Cây UAT gồm đơn vị cha, hai đơn vị con, một nhân viên thuộc nhánh.

1. Thêm một đơn vị cha và con.
2. Đổi parent hợp lệ.
3. Thử chọn chính nó hoặc hậu duệ làm parent.
4. Thử xóa đơn vị còn con hoặc nhân viên.
5. Lọc hồ sơ theo nhánh.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B08 · Cơ cấu · Chọn đơn vị trên cây và modal

- Mục tiêu và kỳ vọng. Single trả một ID, multi theo nhánh, tìm/xóa hoạt động. Popup ở trong vùng thao tác của modal.
- Điều kiện. Có fixture browser cục bộ hoặc host UAT đã duyệt.
- Quyền. Quyền xem consumer, ví dụ org_rosters.view và quyền lưu tương ứng.
- Dữ liệu đề xuất. Cây mẫu hai tầng, modal lịch đơn vị.

1. Chọn một đơn vị trong form.
2. Ở bộ lọc nhiều đơn vị, thử chọn tất cả, bỏ tất cả, cascade và indeterminate.
3. Tìm rồi xóa lựa chọn.
4. Mở modal và kiểm vị trí popup/khi cuộn.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-B09 · Danh mục · Kiểm tra giá trị nhập sai

- Mục tiêu và kỳ vọng. Từ chối giá trị sai. Giá trị 0 hợp lệ và không bị bỏ khi gửi.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. ethnics.create/edit. Không cần phiên với unit test validator.
- Dữ liệu đề xuất. Mã dài hơn 32 ký tự, tên quá dài, thứ tự âm, thứ tự bằng 0.

1. Mở form Dân tộc.
2. Thử lần lượt mã dài và thứ tự âm.
3. Sửa lại đúng độ dài và thứ tự 0.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C01 · Nhân viên · Tiếp nhận và kiểm tra hồ sơ

- Mục tiêu và kỳ vọng. Hồ sơ nằm đúng đơn vị, ngày hợp lệ, audit theo tài khoản. Thiếu dữ liệu hoặc mã trùng bị từ chối.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/create/edit.
- Dữ liệu đề xuất. UAT-E001, đơn vị UAT-A, ngày vào làm 01/12/2025, ngày sinh 29/02/2000.

1. Mở Nhân viên và thêm hồ sơ.
2. Nhập cá nhân, liên hệ, địa chỉ và công việc.
3. Lưu rồi tra lại theo mã, kiểm phòng ban và ngày.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C02 · Nhân viên · Sửa hồ sơ và chuyển tab

- Mục tiêu và kỳ vọng. Các nhóm không đổi giữ nguyên. Hủy không lưu. Tài khoản chỉ đọc không sửa được.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/edit. RO chỉ employees.view.
- Dữ liệu đề xuất. Hồ sơ UAT-E001 có nhiều nhóm thông tin, địa chỉ lịch sử.

1. Mở hồ sơ và lần lượt chuyển tám tab.
2. Đổi duy nhất số liên hệ mẫu rồi lưu, tải lại.
3. Thử Hủy hoặc về danh sách khi đang nhập.
4. Mở bằng user chỉ đọc.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C03 · Quá trình công tác · Điều chuyển và lịch hiệu lực

- Mục tiêu và kỳ vọng. Thay thông tin hiện tại không ghi đè lịch sử. Resolver chọn theo ngày nghiệp vụ. Không tạo bước duyệt điều chuyển.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/edit, contracts.view, attendances.calculate. Lookup theo consumer.
- Dữ liệu đề xuất. Nhân viên mẫu có lịch sử A→B giữa kỳ và dòng hiệu lực tương lai.

1. Tra lịch sử đã chuẩn bị.
2. Đổi thông tin hiện tại của hồ sơ UAT.
3. Đối chiếu ca và công trước/sau mốc, kiểm dòng tương lai.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C04 · Nhân viên · Nghỉ việc và điều kiện tính công

- Mục tiêu và kỳ vọng. Dùng ngày hiệu lực và archive theo quy tắc hiện hành. Hợp đồng/lịch sử còn lại. Không tự kết thúc hợp đồng.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/edit, contracts.view, attendances.calculate.
- Dữ liệu đề xuất. Ba hồ sơ mẫu gồm có ngày nghỉ trước kỳ, Inactive còn thời gian làm việc và archive.

1. Đối chiếu hồ sơ và hợp đồng mẫu trước/sau ngày nghỉ.
2. Chạy xem trước trên phạm vi từng người.
3. So điều kiện ngày vào/nghỉ, Inactive và archive.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C05 · Hồ sơ · Bằng cấp, chứng chỉ, ngân hàng, giấy tờ

- Mục tiêu và kỳ vọng. Dữ liệu đúng nhân viên, ngày/flags lịch sử đúng. Lookup giới hạn projection. Số ngân hàng giữ số 0 đầu.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employee_qualifications.view/create/edit/delete, employee_certificates.view/create/edit/delete, employee_bank_accounts.view/create/edit/delete, employee_document_requests.view/create/edit/delete theo thao tác.
- Dữ liệu đề xuất. UAT-E001, tài khoản giả có số 0 đầu, giấy tờ mẫu.

1. Mở từng danh sách riêng.
2. Tra đúng nhân viên rồi thêm/sửa dữ liệu mẫu.
3. Lọc và xóa mẫu khi được phép.
4. Mở bằng user lookup-only để kiểm dữ liệu nhạy cảm.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C06 · Liên module · Tiếp nhận nhân viên

- Mục tiêu và kỳ vọng. Hồ sơ, hợp đồng, grade và lịch áp đúng người. WorkHistories dùng nguồn đã phê duyệt.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/create, contracts.view/create, att_grades.view/create, rosters.view/create.
- Dữ liệu đề xuất. UAT-E001, đơn vị đã chuẩn bị, WorkHistory fixture, hợp đồng và grade/ca mẫu.

1. Tra danh mục và đơn vị.
2. Tạo hồ sơ và lấy mã.
3. Tra bối cảnh công tác có sẵn theo ngày.
4. Tạo hợp đồng cho đúng hồ sơ.
5. Gán grade và lịch cá nhân.
6. Mở lại từng màn hình đối chiếu ID và ngày.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-C07 · Hồ sơ · Khen thưởng và kỷ luật

- Mục tiêu và kỳ vọng. Kiểm quyền lưu/tải, dữ liệu giữ đúng quyết định, rollback khi lưu tệp lỗi.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. rewards.view/create/edit/delete, disciplines.view/create/edit/delete.
- Dữ liệu đề xuất. Quyết định giả, nhân viên/người ký mẫu, tệp phi nhạy cảm.

1. Mở từng module, tạo quyết định có loại/ngày/người ký.
2. Đính kèm và tải tệp mẫu.
3. Đổi nội dung và kiểm lịch sử liên kết.
4. Thử tệp sai định dạng hoặc thao tác với user chỉ xem.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-D01 · Hợp đồng · Điều khoản, tiền và ngày

- Mục tiêu và kỳ vọng. Kiểm khoảng ngày, số hợp đồng, audit, quyền. Lưu đúng khoản và ID tiền tệ, không tự áp lương từ ngạch/bậc.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. contracts.view/create/edit. Currencies.view nếu mở danh mục riêng.
- Dữ liệu đề xuất. UAT-E001, số UAT-HD01, ngày có hiệu lực và một khoản lương chuỗi chính xác.

1. Mở hợp đồng mới.
2. Chọn nhân viên, loại, ngày, ngạch/bậc và từng tiền tệ cần dùng.
3. Nhập số hợp đồng thủ công và số tiền.
4. Lưu, sửa một trường và tra lại.
5. Thử ngày sai hoặc số trùng theo quy tắc.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-D02 · Phụ lục · Sửa đổi hợp đồng

- Mục tiêu và kỳ vọng. Phụ lục theo đúng cha và quyền riêng. Terms cha nguyên vẹn. Chặn mismatch và xóa cha còn phụ lục.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. contracts.view/delete, appendix_contracts.view/create/edit/delete theo thao tác.
- Dữ liệu đề xuất. Hai hợp đồng mẫu, phụ lục chỉ của UAT-HD01.

1. Mở UAT-HD01 và thêm phụ lục có hiệu lực, khoản tiền riêng.
2. Sửa, refresh và mở hợp đồng thứ hai.
3. So điều khoản cha trước/sau.
4. Thử xóa cha khi phụ lục còn hiệu lực rồi thử xóa riêng phụ lục.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-D03 · Tiền tệ, ngạch và bậc · Tham chiếu

- Mục tiêu và kỳ vọng. Số tiền giữ nguyên, ID lịch sử được bảo toàn. SalaryRanks/Details chỉ đọc qua lookup trong phạm vi này.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. currencies.view/create/edit/delete. Contracts.view hoặc appendix_contracts.view khi lấy lookup qua consumer.
- Dữ liệu đề xuất. Hai currency mẫu và một ID lịch sử, một bậc thuộc ngạch khác.

1. Tra danh mục tiền tệ.
2. Đổi tiền tệ các khoản độc lập.
3. Chọn ngạch/bậc đúng, thử bậc sai ngạch.
4. Mở hợp đồng lịch sử có ID cũ rồi lưu thay đổi khác.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-E01 · Chấm công · Phương thức và ngày hiệu lực

- Mục tiêu và kỳ vọng. Giữ ngày giờ, lịch sử và lookup phù hợp. Công dùng grade đã giải đúng theo kỳ.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. att_grade_types.view/create/edit, att_grades.view/create/edit.
- Dữ liệu đề xuất. Hai grade mẫu, hai mốc DATETIME, nhân viên UAT-E001.

1. Tạo phương thức theo cấu hình mẫu đã duyệt.
2. Gán grade cho nhân viên tại mốc giữa kỳ.
3. Tra lại trước/sau ngày hiệu lực.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-E02 · Chấm công · Ca ngày, ca qua đêm, loại nghỉ

- Mục tiêu và kỳ vọng. Ca qua ngày giữ giờ theo thiết kế và loại nghỉ được dùng. Ngày lễ đọc từ dữ liệu hiện có.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. shifts.view/create/edit, leave_types.view/create/edit.
- Dữ liệu đề xuất. Ca 08:00–17:00, ca 22:00–06:00, loại nghỉ mẫu.

1. Tạo hai ca và điền giờ nghỉ.
2. Chọn ca qua ngày cho lịch mẫu.
3. Tạo loại nghỉ và kiểm lookup trong đơn phép.
4. Kiểm ngày lễ mẫu đã cấu hình sẵn.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-E03 · Lịch làm việc · Cá nhân và đơn vị

- Mục tiêu và kỳ vọng. Giữ quy tắc overlap và lịch sử, exact slots. Workday chọn theo resolver hiện hành.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. rosters.view/create/edit/delete, org_rosters.view/create/edit/delete.
- Dữ liệu đề xuất. Một lịch cá nhân, lịch đơn vị hai tuần, ca mẫu, hai mốc hiệu lực.

1. Gán lịch cá nhân rồi lịch đơn vị.
2. Kiểm bảy ô ca cá nhân và hai tuần đơn vị.
3. Thử khoảng trùng nhánh/người.
4. Đổi mốc và đối chiếu ca được chọn.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-E04 · Nghỉ phép · Khoảng nghỉ và ảnh hưởng công

- Mục tiêu và kỳ vọng. Giữ thời lượng/ngày/trạng thái. Workday dùng input đã xác minh. Không tự trừ số dư phép.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. leave_days.view/create/edit/delete, attendances.calculate khi xem Workday.
- Dữ liệu đề xuất. Đơn nguyên/nửa ngày, một khoảng nhiều ngày, paid/unpaid và ngày giao với lễ/log.

1. Tạo đơn phép mẫu và chọn trạng thái hỗ trợ.
2. Sửa, lọc ngày bắt đầu, xóa mẫu rời.
3. Đối chiếu Workday với đơn Approved, đơn ngoài khoảng và trường hợp chồng.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-E05 · Tăng ca · Bốn loại, giờ duyệt và kỳ công

- Mục tiêu và kỳ vọng. Giữ 4 slot và precision. Công dùng giờ duyệt theo engine hiện hành.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. overtimes.view/create/edit/delete, attendances.calculate.
- Dữ liệu đề xuất. OT mẫu bốn slot, giờ duyệt và số lẻ. Fixture lịch sử có một slot âm.

1. Tạo đơn với ngày công/ca/loại, lưu giờ đăng ký và giờ duyệt.
2. Lọc, sửa một trường và đọc lại.
3. So kết quả tính công cho đơn Approved.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-E06 · Trực và ra trực · Trạng thái và snapshot

- Mục tiêu và kỳ vọng. Giữ trạng thái, liên kết trực gốc và rollback. Duty Analysis và Duty Credit độc lập.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employee_duties.view/create/edit/submit/approve, duty_rests.view/create/edit/submit/approve theo thao tác.
- Dữ liệu đề xuất. Trực đêm cuối tháng, gợi ý nghỉ bù đầu tháng, một ca không phải đêm.

1. Tạo lịch trực mẫu.
2. Gửi và duyệt bằng vai trò có quyền.
3. Đối chiếu gợi ý nghỉ bù Draft.
4. Kiểm nghỉ đã duyệt và bảng công theo cấu hình fixture.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F01 · Log máy công · Reader, giờ và scope

- Mục tiêu và kỳ vọng. Reader giữ dòng hợp lệ kể cả trùng timestamp, lọc xóa mềm và biên thời gian theo quy tắc.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate qua Workday. Không có attendance_logs.*.
- Dữ liệu đề xuất. Hai log cùng timestamp khác nguồn, một xóa mềm, log đúng biên và ngoài biên.

1. Dùng bộ log mẫu đã chuẩn bị.
2. Đối chiếu mã nhân viên, thời điểm và thiết bị.
3. Xem số dòng đọc và đối chiếu ngày công.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F02 · Log máy công · Đồng bộ, checkpoint và replay

- Mục tiêu và kỳ vọng. Một writer, khóa định danh và retry/replay theo hợp đồng đã duyệt.
- Điều kiện. Có môi trường và cửa sổ thao tác do DBA và chủ nghiệp vụ duyệt.
- Quyền. Quyền tác vụ tích hợp cần xác nhận riêng.
- Dữ liệu đề xuất. Bộ mẫu thiết bị, thẻ/employee mapping, checkpoint đầu/cuối, lỗi nguồn mô phỏng.

1. Khi có harness tích hợp duyệt, kiểm thử nhập mới và replay cùng tập mẫu.
2. Ngắt nguồn mô phỏng rồi xác minh resume và trạng thái.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F03 · Ngày công · Xem trước, lọc, trạng thái thiếu log

- Mục tiêu và kỳ vọng. Xem trước không ghi. Kiểm hiện tượng thiếu log, trễ/sớm, nghỉ/phép/OT/duty đúng fixture. Validation rõ.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate. Attendances.view một mình không mở Workdays.
- Dữ liệu đề xuất. Kỳ 12/2025, cùng nhân viên/đơn vị, một ca thiếu lượt, một ca đêm và nghỉ phép.

1. Chọn tháng và một nhân viên/đơn vị.
2. Xem trước và kiểm không thay số dòng lưu.
3. Tra dòng ca đêm và ngày thiếu log từ fixture đã chuẩn bị.
4. Thử chọn phạm vi rỗng hoặc không khớp.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F04 · Bảng công · Xem trước, chi tiết và quyền

- Mục tiêu và kỳ vọng. Detail đúng người/ngày, preview không ghi. Quyền xem không cho phép tính/sửa. Scope sai bị từ chối.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.view, attendances.calculate theo thao tác.
- Dữ liệu đề xuất. Kỳ 12/2025, có/không Workdays, ba scope đã hỗ trợ.

1. Lọc danh sách theo kỳ, đơn vị, người.
2. Mở chi tiết từng ngày và tổng hợp.
3. Chạy xem trước với quyền tính công.
4. Thử lại với user chỉ đọc và scope không hợp lệ.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F05 · Liên module · Từ ca và log qua bảng công tháng

- Mục tiêu và kỳ vọng. Ngày công 17 chứa timestamp thô hai ngày. Item bảng công mang giờ từ Workday. Preview không ghi. Tính lại giữ header cũ khi gate đóng.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate, attendances.view.
- Dữ liệu đề xuất. Ca 22:00–06:00, 22:00:11 ngày 17 và 06:00:22 ngày 18/12/2025, ID riêng trong SQLite.

1. Xem trước Phân tích ngày công.
2. Đối chiếu kết quả đã lưu trong môi trường được duyệt.
3. Xem trước tính công rồi mở bảng công chi tiết.
4. So thời điểm qua ngày, tổng công và số log nguồn.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F06 · Tính lại · Manual, identity và rollback

- Mục tiêu và kỳ vọng. Guard giữ dữ liệu cũ, reject khi không đủ điều kiện, không có phần ghi dở cho người lỗi.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate. Quyền sửa/xóa riêng và gate phù hợp.
- Dữ liệu đề xuất. Bảng công fixture đã lưu có một row Manual/không rõ hoặc trùng. Một nhân viên mô phỏng lỗi.

1. Xem đề xuất tính lại.
2. Kiểm thông báo bị chặn.
3. Tải lại và đối chiếu ID/header/items, audit và bản ghi Manual.
4. Đối chiếu fixture rollback do lỗi.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-F07 · Chấm công · Kỳ thật và ghi dùng chung

- Mục tiêu và kỳ vọng. Round trip và lock đáp ứng phê duyệt, xác định rõ Manual/kỳ đóng, không chạy trên hrm.
- Điều kiện. Có môi trường và cửa sổ thao tác do DBA và chủ nghiệp vụ duyệt.
- Quyền. attendances.calculate và phê duyệt kết nối/cutover.
- Dữ liệu đề xuất. Môi trường MySQL UAT đã được DBA duyệt, một writer, snapshot synthetic.

1. Xác nhận môi trường và nguồn kỳ.
2. Đối chiếu kết quả hai bước với bộ mẫu nghiệp vụ.
3. Kiểm đồng thời, precision, khóa và phục hồi trong UAT độc lập.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-G01 · Trải nghiệm · Xác nhận xóa/tác vụ và thông báo

- Mục tiêu và kỳ vọng. Hủy trả false, giữ dữ liệu/focus, không báo thành công sai. Dialog đúng nhãn, backdrop sạch.
- Điều kiện. Có fixture browser cục bộ hoặc host UAT đã duyệt.
- Quyền. Theo màn hình dùng modal. Browser fixture không có auth.
- Dữ liệu đề xuất. Modal form với nội dung chưa lưu, hộp SweetAlert2 và thông báo mẫu.

1. Mở xác nhận rồi chọn Hủy, Esc và click ngoài.
2. Kiểm nội dung form, focus và backdrop.
3. Thử Confirm rồi kiểm PNotify theo kết quả mock.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-G02 · Trải nghiệm · Menu, grid, dropdown, lỗi mạng

- Mục tiêu và kỳ vọng. Đủ chỉ dẫn, đúng trạng thái, giữ dữ liệu khi lỗi, không báo success sai hoặc gửi ghi trùng.
- Điều kiện. Có fixture browser cục bộ hoặc host UAT đã duyệt.
- Quyền. Quyền xem theo module. Ghi cần quyền riêng.
- Dữ liệu đề xuất. Một vai trò chỉ đọc, một người có quyền, một danh mục trống, kết nối mock lỗi.

1. Mở danh sách từ menu, kiểm nút, cột thao tác và bộ lọc.
2. Thử loading/empty, giá trị ngày/dropdown, lỗi lưu.
3. Ngắt mạng mô phỏng và bấm Lưu hai lần ở môi trường test.
4. Kết nối lại và kiểm dữ liệu nháp đang nhập.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-G03 · Phân quyền · Ma trận vai trò UAT thực tế

- Mục tiêu và kỳ vọng. Quyền hữu hiệu phù hợp vai trò và phạm vi do owner chốt.
- Điều kiện. Có người chịu trách nhiệm, môi trường và tài khoản thử đã duyệt.
- Quyền. Grant đã phê duyệt theo Policy, không suy từ tên vai trò.
- Dữ liệu đề xuất. Các tài khoản UAT thật đã được phê duyệt trên môi trường cách ly, dữ liệu không nhạy cảm.

1. Mở từng vai trò theo kịch bản được giao.
2. Kiểm menu, toolbar, ghi và xem trường nhạy cảm theo phạm vi được duyệt.
3. Ghi role, kết quả và finding.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-G04 · Quản trị · Hết hạn phiên theo thời gian triển khai

- Mục tiêu và kỳ vọng. Phiên hết hạn mất quyền, hành vi page/API theo cấu hình.
- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. Phiên hợp lệ ban đầu.
- Dữ liệu đề xuất. Thời hạn session đã xác nhận trên host UAT.

1. Mở trang với tài khoản thử.
2. Chờ đúng thời hạn, thao tác lại.
3. Kiểm thông báo và yêu cầu đăng nhập lại.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-G05 · Payroll · Điều khoản hiệu lực và dữ liệu nguồn

- Mục tiêu và kỳ vọng. Các nguồn được nhận diện với type, precision, hiệu lực và giới hạn. Chốt nghiệp vụ trước Phase 17.
- Điều kiện. Có tài liệu nguồn và kết quả đối chiếu đúng phiên bản.
- Quyền. Quyền đọc được phê duyệt theo từng nguồn.
- Dữ liệu đề xuất. Bộ mẫu entity/ngày/tiền/giờ và điều khoản thay đổi giữa kỳ.

1. Đối chiếu bảng nguồn và giới hạn theo tài liệu Payroll.
2. Ghi nhận quy tắc chưa chốt và chủ quyết định.
3. Khi có đặc tả, xác nhận kỳ và ưu tiên với người phụ trách.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |

## UAT-G06 · Chứng nhận · Ghi nhận nghiệm thu nghiệp vụ

- Mục tiêu và kỳ vọng. Kết luận gắn với phiên bản, vai trò, môi trường, phạm vi, ngoại lệ và chữ ký.
- Điều kiện. Có người chịu trách nhiệm, môi trường và tài khoản thử đã duyệt.
- Quyền. Vai trò nghiệp vụ đã được chỉ định.
- Dữ liệu đề xuất. Checklist trống, kết quả test và sổ finding.

1. Chạy checklist theo phạm vi.
2. Đính kèm bằng chứng phi nhạy cảm và đánh giá findings.
3. Ghi quyết định và chữ ký nếu có thẩm quyền.

| Kết quả thực tế | PASS / FAIL / BLOCKED | Ghi chú và Finding ID | Người nghiệm thu | Ngày |
| --- | --- | --- | --- | --- |
| | | | | |
