# Phase 10 — Readiness

**READY_FOR_PHASE_10 cho xây dựng cấu hình và kiểm thử ngoại tuyến.** Phase 10 ở `NOT_STARTED` đến khi được giao. Việc triển khai/ghi vào runtime và việc port Workday/Attendance có điều kiện riêng.

Tài liệu này ghi điều kiện bàn giao từ Phase 9. Kết quả triển khai được cập nhật trong [báo cáo Phase 10](phase-10-attendance-configuration-review.md).

| Đầu vào | Kết quả rà soát | Điều kiện |
| --- | --- | --- |
| Source CRUD Phase 10 | Đã có Controller, policy và UI nguồn cho Shifts, AttGradeTypes và AttGrades. Snapshot có DDL/mã quyền. | Đối chiếu validation, duplicate, reference checks, trạng thái và audit trên fixture trước khi mở menu. |
| Nền Employees, OrgStructures và Common | Có ID/lookup, cây, UI dùng chung và các bộ kiểm ngoại tuyến. | Giữ quyền consumer, scope và ID lịch sử. WorkHistories chỉ được đọc trong use case đã có. |
| LeaveTypes, Holidays | Snapshot và consumer đọc đã xác định. | Phase 10 dùng reference hoặc fixture. Writer/màn hình riêng cần use case nguồn. |
| WorkHistory writer và dữ liệu hiệu lực | `NEEDS_BUSINESS_CONFIRMATION`. Nguồn V1 có ba đường chọn khác mốc, lookup V2 hiện dùng cho Contracts. | Không chặn cấu hình Phase 10. Cần owner ghi/điều chuyển, dữ liệu mẫu và xử lý hòa thời điểm trước khi triển khai Workday/Attendance runtime. |
| DB local và quyền runtime | Host cấu hình hiệu lực ngoài loopback, đích MySQL/`hrm` đã được nhận diện ở cấu hình. **NOT_TESTED** quyền, currencies và toàn vẹn runtime. | Kiểm metadata và số liệu trên local đã xác minh. Phase 10 dùng SQLite ngoại tuyến hoặc `hrm_v2_test` đã duyệt. |
| Currency/Payroll | Code và DDL Phase 8.9 đã bàn giao; dữ liệu lịch sử và actual runtime chưa kiểm. | Đây là dependency hợp đồng/Payroll. Hai runner Attendance V1 không đọc bảng Currencies. |
| Importer log/scheduler | **BLOCKED cho tích hợp runtime log** vì chưa có writer, schema nguồn/mapping, de-dup, cursor và lịch vận hành đã xác nhận. | Mở ở Phase 14 sau khi có bằng chứng và quyền. Phase 10 chưa cần importer. |
| Baseline thuật toán | Kế hoạch và ca fixture đã lập theo source; golden Workday/Attendance chưa thu. | Chặn chuyển thuật toán sang runtime đến khi có đối chứng hai bước, trường hợp chỉnh tay/tính lại và tính cạnh tranh. |

Phase 10 triển khai ba module **Shifts, AttGradeTypes, AttGrades**, cùng lookup tối thiểu từ nguồn đã xác nhận, kiểm quyền/API/UI và fixtures cấu hình. Rosters/OrgRosters, đơn phép/tăng ca, trực, đồng bộ, phân tích Workdays và tính bảng công có mốc riêng. [Lộ trình](attendance-migration-plan.md) · [Nguồn và mapping](attendance-database-mapping.md) · [Phase 9](phase-09-employee-records-review.md)
