# Nguồn dữ liệu hợp đồng cho Payroll Phase 17

| Nguồn | Các dữ liệu cần đối chiếu |
| --- | --- |
| `contracts` | Nhân viên, số và loại hợp đồng, lịch sử công tác, ngày hiệu lực/kết thúc, ngày ký, trạng thái gốc, ngạch/bậc, `personal_rate`, lương cơ bản, lương đóng bảo hiểm, chín khoản phụ cấp và 11 ID tiền tệ. |
| `appendix_contracts` | Hợp đồng cha và cùng nhân viên, loại phụ lục, ngày hiệu lực/kết thúc, ngạch/bậc, `personal_rate`, lương, bảo hiểm, phụ cấp và ID tiền tệ. Dữ liệu là nội dung riêng của phụ lục. |
| `salary_ranks`, `salary_rank_details` | Nhãn, mã và liên kết bậc → ngạch. Bậc có ba cột mức tiền `DECIMAL(20,4)` và các cột hệ số thực tế theo DDL. Quan hệ tra cứu hiện tại và dữ liệu đã lưu trên hợp đồng là hai nguồn cần đối soát khi dựng kỳ lương. |
| `contract_types`, `app_contract_types`, Employees, WorkHistories | Loại hợp đồng/phụ lục và thông tin công tác ở thời điểm nghiệp vụ. Liên hệ hình thức lao động thông qua dữ liệu nhân viên/công tác khi xác định consumer. |
| `currencies` | Có ID trên hợp đồng/phụ lục và config option V1. Phase 8.9 bổ sung danh mục theo DDL C03_Currency và lookup. Cần xác minh ánh xạ GUID nguồn sang ID số lịch sử, đơn vị và quy tắc tiền tệ theo kỳ. |

## Xác nhận nghiệp vụ trước khi tính kỳ

1. Hợp đồng vừa có hiệu lực, tương lai, hết hạn, có ngày kết thúc NULL, hoặc hai hợp đồng trùng kỳ. Xác định bản ghi được chọn, trạng thái nào tham gia, và cách xử lý tại ngày cắt kỳ.
2. Hợp đồng gốc và phụ lục đổi lương đầu kỳ hoặc giữa kỳ. Xác định mức trước/sau ngày điều chỉnh, biên ngày hiệu lực/kết thúc và cơ chế ưu tiên khi nhiều phụ lục trùng ngày.
3. Giá trị NULL, chuỗi rỗng lịch sử, chữ và số 0 trong cột VARCHAR. Xác định NULL kế thừa hay thay thế, chuẩn parse hợp lệ, đơn vị tiền, hệ số cá nhân và ý nghĩa từng khoản phụ cấp.
4. Đổi bậc, đổi vị trí hoặc thay đổi catalog sau ngày ký. Đối soát giá trị hợp đồng đã lưu với giá trị danh mục và chọn lịch sử công tác theo kỳ. Kiểm dòng bị xóa mềm hoặc lịch sử cũ còn trỏ tới danh mục đã xóa.
5. Phân biệt lương cơ bản, mức đóng bảo hiểm, tiền/hệ số ở danh mục và thỏa thuận trong phụ lục. Chủ nghiệp vụ xác nhận quy tắc chính xác, scale, quy tắc làm tròn và kết quả đối chứng.

Các ca trên là `NEEDS_BUSINESS_CONFIRMATION` cho Phase 17. Source đã kiểm chứng các thao tác lưu và tham chiếu. Công thức lương, thuế, bảo hiểm, chia ngày và chọn điều khoản theo kỳ nằm trong đặc tả Payroll riêng. [DDL và mapping](../migration/contract-field-mapping.md) · [Hiệu lực](contract-effective-dates.md) · [WorkHistories](work-history-management.md) · [Lộ trình](../migration/migration-plan.md)


## Quan hệ gián tiếp với công trực

DutyAdjustmentService V1 cập nhật phần công chế độ trực vào paid_work_day của header Attendance và lưu snapshot. Rà source Payroll không thấy consumer trực tiếp của các bảng Duty hoặc công thức phụ cấp trực. Đối chiếu đầu vào paid_work_day trước khi triển khai Payroll. [Duty và Attendance](duty-attendance-dependencies.md)

## Đầu vào chấm công sau Phase 15

Bảng công hiện có gồm header tháng `attendances`, item theo ngày `attendance_items` và snapshot ra trực `duty_daily_adjustments` khi bật cờ. Các chỉ số tiềm năng cho Payroll là công chuẩn/thực/hưởng, giờ theo nhóm đi trễ/về sớm, OT, nghỉ hưởng và không hưởng. WorkHistory cuối kỳ làm tham chiếu bối cảnh lịch sử. DDL PayrollTables là danh mục bảng lương và cấu hình export; chưa thấy khóa Attendance ID ở bảng lương hay consumer xác định kỳ đã chốt trong repo. Vì nghiệp vụ tính lại V1 thay Attendance ID, trước khi chạy Payroll cần chốt cách resolve kỳ, khóa kết quả đã dùng, audit và xử lý Manual. [Kết quả Attendance](../migration/attendance-result-field-mapping.md) · [Tính lại](attendance-recalculation.md)

## Điều kiện bổ sung sau Phase 15.11

Trước Phase 17 cần xác nhận quy tắc nhận bảng công theo người/kỳ và ràng buộc tham chiếu khi V1 thay Attendance ID. Cần dữ liệu đã kiểm DECIMAL trên MySQL và quy trình chốt/giữ sửa tay. Kiểm dữ liệu OT Approved có slot âm vì legacy có thể phân bổ giờ vượt approved trong case đã tái hiện. Chưa có phép tính Payroll và chưa xác nhận kết quả công đã dùng/chốt từ source. [Findings](../migration/phase-15-11-findings.md) · [An toàn tính lại](attendance-recalculation-safety.md)
