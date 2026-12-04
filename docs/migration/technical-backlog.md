# Backlog kỹ thuật HRM V2

| Nguồn | Mức ảnh hưởng | Hạng mục | Mốc xem lại | Trạng thái |
| --- | --- | --- | --- | --- |
| Phase 13 | Duty runtime | Kiểm quyền catalog và hai workflow, MySQL/MariaDB TIME/DECIMAL, khôi phục theo UNIQUE và khóa đồng thời giữa V1/V2 trên datasource test đã duyệt. | Trước khi mở ghi runtime | NOT_TESTED |
| Phase 13 | Quy chiếu phê duyệt | V1 ghi Users.id vào approved_by dù chú thích lịch sử có thể chỉ nhân viên. Xác nhận nguồn cũ, tie WorkHistory/AttGrade, kỳ khóa và trường hợp ra trực xung đột. | Trước khi dùng nguồn để tính lại kỳ công | NEEDS_BUSINESS_CONFIRMATION |
| Phase 13 | Nguồn log | Xác minh thiết bị, writer import, dedup và scheduler. Giữ hai cờ Duty độc lập và false khi chuẩn bị runner. | Readiness Phase 14 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 12 | Kỳ công đã chốt | Xác nhận quyền sửa sau duyệt, quy tắc khóa kỳ và xử lý phép hoặc OT chồng nhau. Xác nhận công thức, consumer và dư phép độc lập. | Trước khi bật runner tính lại | NEEDS_BUSINESS_CONFIRMATION |
| Phase 12 | Nghiệm thu runtime | Kiểm tám mã quyền, engine MySQL/MariaDB, DATETIME/DECIMAL và cập nhật đồng thời trên datasource test đã duyệt. | Trước khi mở thao tác ghi trên môi trường sử dụng | NOT_TESTED |
| Phase 11.9 | Popup cây trong Modal | Tọa độ popup lệch và bị cắt do jqx dùng tọa độ trang trong phần tử con. Đã sửa vị trí, vòng đời và reset Common. | Nghiệm thu trên trình duyệt sử dụng HRM V2 thực tế | READY_FOR_MANUAL_ACCEPTANCE |
| Phase 11 | Nghiệm thu runtime | Xác nhận schema và tám quyền trên đích được duyệt. Kiểm lưu, xóa và cạnh tranh giữa roster, Shift và OrgStructure trên MySQL/MariaDB test độc lập. | Trước khi mở ghi `hrm` | NOT_TESTED |
| Phase 11 | Lịch hồi tố và dữ liệu lịch sử | Chốt trạng thái văn bản, quy ước tuần C#, tie dữ liệu cũ, ca lưu trữ và chính sách sửa/khóa kỳ khi chạy tính lại. | Trước khi bật Workday/Attendance runtime | NEEDS_BUSINESS_CONFIRMATION |
| Phase 11 | Ghi catalog quyền | Patch dự phòng khi xác minh thiếu mã quyền. Chuẩn bị backup và phê duyệt môi trường trước khi ghi. | Khi có kết quả metadata runtime | NEEDS_APPROVAL |
| Phase 10 | Nghiệm thu runtime | Đối chiếu schema, dữ liệu giờ ca, 16 mã quyền và khóa ghi/cạnh tranh trên MySQL/MariaDB test độc lập. | Phase 10 theo môi trường đã xác minh | NOT_TESTED |
| Phase 10 | Bảo toàn kỳ cũ | Type/ca/loại nghỉ đọc cấu hình hiện tại trong engine V1, không có versioning đã xác minh. Chốt điều kiện sửa, chốt kỳ và kiểm tính lại. | Trước mở Workday/Attendance runtime | NEEDS_BUSINESS_CONFIRMATION |
| Phase 10 | Tham chiếu lịch sử | `canSoftDelete` V1 kiểm AttGrades cho type; Shifts kiểm type/lịch/Workdays. Tham chiếu type từ hồ sơ/công tác và shift từ chi tiết công/nguồn khác cần đặc tả chặn riêng nếu yêu cầu. | Trước khi duyệt ghi cấu hình dùng chung | NEEDS_APPROVAL |
| Phase 10 | Chất lượng dữ liệu | V1 đã có dữ liệu hệ số, mốc giờ và công thức. Xác minh giá trị đang dùng trước khi đặt giới hạn nghiệp vụ mới ngoài kiểu/scale và các rule đã chốt. | Nghiệm thu cấu hình và đối soát V1 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 9 | Toàn vẹn dữ liệu | Xác minh metadata local và chạy thống kê orphan, lifecycle, lịch sử, mã quyền/currency. Host cấu hình hiện ngoài loopback. | Nghiệm thu trên môi trường được duyệt | NOT_TESTED |
| Phase 9 | Rủi ro sai số công | Chốt WorkHistories writer, giờ trùng, expiry và dữ liệu nhập trước khi mở roster fallback/tính công runtime. | Phase 11/14/15 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 9 | Rủi ro mất hiệu chỉnh | V1 tính lại soft-delete cả header đã chỉnh tay cùng Employee và tháng. Xác nhận quy tắc kỳ mở, tính lại và bảo toàn thay đổi. | Phase 15 trước khi mở ghi | NEEDS_BUSINESS_CONFIRMATION |
| Phase 9 | Đồng bộ và cạnh tranh | Thiếu contract importer, scheduler, map thẻ, cursor/de-dup. Chốt một bên ghi. Kiểm phân tích Workday cạnh tranh và giữ Manual trước khi bật. | Phase 14/16 | BLOCKED ingress, NOT_TESTED cạnh tranh |
| Phase 9 | Hợp đồng API | Trường duty_analysis_enabled trong payload Workday được gán trước khi result khởi tạo lại. Thu baseline V1 để chốt phản hồi khi port. | Phase 14 | NOT_TESTED |
| Phase 9 | Bảo mật khi port | Hai action tính/phân tích V1 trả thẳng exception message ra JSON. Kiểm phân loại lỗi công khai và xử lý lỗi nội bộ bằng envelope V2 trước khi mở route. | Phase 14/15 | OPEN |
| Phase 9 | Giao diện | Một số grid danh mục cũ để cột thao tác sau dữ liệu, ví dụ RewardTypes. Chỉnh khi nghiệm thu có yêu cầu và tránh refactor hàng loạt. | Khi có feedback tương ứng | OPEN |
| Phase 6.10 | Nghiệm thu | Đi lại Employees trên browser/role thật, thiết bị và độ rộng màn hình tuần hoàn. So sánh lookup, null ngày và thao tác hồ sơ trên datasource test độc lập. | Phase 16, hoặc sớm hơn nếu phát sinh feedback chặn sử dụng | NOT_TESTED trên runtime |
| Phase 6.10 | Giao diện | Review chữ hiển thị khi chọn các danh mục Employees. jqxDropDownList dùng chữ ký `selectionRenderer(element, index, label, value)`. Các module Phase 7 đã dùng chữ ký này. | Phase 16 | OPEN |
| Phase 6.10 | Tích hợp | Địa chỉ hai cấp cần schema và mapping đã xác nhận. | Phase 16, hoặc sớm hơn nếu có schema và môi trường | BLOCKED |
| Phase 6.10 | Toàn vẹn dữ liệu | Nguồn ghi WorkHistories, thời điểm hiệu lực, quyền và quy tắc kỳ đã chốt. | Trước khi mở writer liên quan; Phase 8 chỉ nối tham chiếu đọc | NEEDS_BUSINESS_CONFIRMATION |
| Phase 7 | Nghiệm thu | Kiểm bốn màn hình trên runtime, các role thực, dữ liệu nhiều trang và cơ chế khóa đồng thời MySQL/MariaDB trên DB test độc lập. | Phase 16 và đợt nghiệm thu Phase 7 | NOT_TESTED trên runtime |
| Phase 7 | Bảo mật | Xác minh vai trò được cấp quyền xem chi tiết ngân hàng và review scope theo Employee nếu chính sách triển khai yêu cầu. | Trước khi cấp quyền trên môi trường dùng chung | OPEN |
| Phase 7 | Bảo mật và nghiệp vụ | Xác minh storage và quyền tài liệu, luồng upload/file V1, xử lý xóa file và dữ liệu lịch sử trước khi mở attachment. | Khi đặc tả nghiệp vụ file được duyệt | NEEDS_BUSINESS_CONFIRMATION |
| Phase 7 | Nghiệp vụ | Cảnh báo hết hạn chứng chỉ và quy tắc tài khoản nhận lương. | Khi có yêu cầu nghiệp vụ, Payroll theo kế hoạch | FUTURE_MODULE |
| Phase 8 | Runtime | Kiểm endpoint local và metadata, đối chiếu tám mã quyền theo role, thử luồng ghi và khóa số hợp đồng/tạo phụ lục đồng thời xóa cha trên MySQL/MariaDB test riêng. | Nghiệm thu Phase 8 | NOT_TESTED trên runtime |
| Phase 8.9 | Dữ liệu | C03_Currency đã đối chiếu. Cần số liệu runtime và bảng nối GUID nguồn sang ID tiền tệ lịch sử trước khi nạp dữ liệu. | Nghiệm thu Phase 8.9 | NEEDS_APPROVAL |
| Phase 8 | Nghiệp vụ | Chốt trạng thái/điều khoản hiệu lực theo kỳ, nhiều phụ lục, chuẩn parse VARCHAR tiền và đơn vị hệ số/phụ cấp. | Payroll Phase 17 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 8 | Tệp | Xác minh nguồn tham chiếu tệp, kho lưu trữ và quyền truy cập nếu có nghiệp vụ tải tệp hợp đồng. | Trước khi đặc tả luồng tệp hợp đồng | NEEDS_BUSINESS_CONFIRMATION |

## Bổ sung Phase 14

| Mục | Trạng thái và bằng chứng cần có |
| --- | --- |
| Ingress SQL Server | BLOCKED. Thiếu nguồn thực thi, key nguồn/thiết bị, cursor, task đã bỏ bí mật, đồng bộ replay và lock cross-host. Đọc task không lấy được metadata. |
| Workday runtime | NEEDS_APPROVAL cho MySQL test độc lập và kế hoạch một writer, backup/cutover. Endpoint hiệu lực hiện không loopback. Bộ dữ liệu tổng hợp đã kiểm rollback và re-entry. |
| Chu kỳ và tie lịch sử | NEEDS_BUSINESS_CONFIRMATION cho tuần C#, RedExpress, bản ghi cùng effective timestamp, ca trùng ngày nghỉ và policy chốt/ghi Manual. Giữ PHP V1 trên các ca hiện tại. |
| Kỳ qua biên | LEGACY_BEHAVIOR. Log tháng trước bị cắt cả khi cửa ca đầu tháng có đệm; kỳ sau chỉ lấy ngày đầu. Xác minh dữ liệu thực trước khi đề xuất cửa truy vấn khác. |
| Data scope | Chưa có mapping tổ chức theo tài khoản từ tác vụ V1. Dùng quyền toàn cục đã xác minh, bộ lọc hiện tại không thay ACL. Vai trò live NOT_TESTED. |
| Phản hồi duty | VERIFIED fixture. `duty_analysis_enabled` không có trong payload cuối của V1. Night dates giữ định dạng Date của engine PHP theo locale. |

[Review Phase 14](phase-14-workday-analysis-review.md) · [Đối soát](../testing/workday-analysis-parity-report.md)

## Phase 15

| Mục | Trạng thái |
| --- | --- |
| Runtime và tính lại | NEEDS_APPROVAL. Test MySQL cô lập, one writer, backup và quyết định scope thay thế. `attendanceWriteEnabled` và `attendanceReplaceEnabled` mặc định false. |
| Header không có provenance/khóa kỳ | NEEDS_BUSINESS_CONFIRMATION. Công chuẩn/thực/hưởng có thể sửa tay mà không để lại mã/note. Cần quy trình xác nhận bảng đã chỉnh/chốt trước cấp quyền replace. |
| Date trong Duty V1 PHP | FRAMEWORK_ADAPTATION. Trường DATE từ ORM có thể convert locale khi cast string. Giữ ISO DATE tại adapter V2 để so sánh cùng schema, không đổi công thức. |
| Cấu hình legacy và dữ liệu lịch sử | NEEDS_BUSINESS_CONFIRMATION cho RedExpress ngoài grammar, tie same-date và dữ liệu thật đã ẩn danh. |
| Ingress SQL Server | BLOCKED như Phase 14; runner Attendance dùng trung gian Workdays, không đồng bộ thiết bị. |

[Review Phase 15](phase-15-attendance-calculation-review.md)

## Phase 15.11

- F01 đã sửa và có test. Ghi Attendance/Workday chỉ tiếp tục khi khóa được Employee còn active trên cùng write connection.
- Giữ BLOCKED ghi runtime đến khi kiểm MySQL độc lập, mô hình một writer và dữ liệu/phiên bản đầu vào trong các kỳ bị ghi lại.
- NEEDS_BUSINESS_CONFIRMATION cho OT Approved có slot âm, provenance Manual, tie hiệu lực và quy tắc giữ kỳ đã dùng trong Payroll. Hành vi slot âm được tái hiện trong PHP V1; chưa có bằng chứng dữ liệu live chứa case này. [Findings](phase-15-11-findings.md)
