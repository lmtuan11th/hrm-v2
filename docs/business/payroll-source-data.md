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

## Phase 16.1 — Đánh giá sơ bộ các nguồn

**NEEDS_BUSINESS_CONFIRMATION**. Đã xác định source và DDL tham chiếu. Completeness, orphan, effective dating trên dữ liệu đã ẩn danh và precision MySQL chưa nghiệm thu.

| Nguồn | Bảng | Ý nghĩa | Hiệu lực và precision | Completeness và verification | Quyết định cần có |
| --- | --- | --- | --- | --- | --- |
| Employees | employees, employee_bank_accounts | Danh tính, lifecycle, điểm vào payroll_group_id/payroll_table_id và tài khoản liên quan | date_effective DATETIME, ngày vào/nghỉ; ID cũ | V2 có profile và bank CRUD, completeness/role thật NOT_TESTED | Chốt nguồn nhân viên và tài khoản nhận lương, quyền PII |
| WorkHistories | work_histories | Tổ chức, vị trí, chức danh, type chấm công theo thời điểm | date_effective DATETIME; index theo employee/date | LOOKUP_ONLY; tie, orphan và writer chưa duyệt | Quy tắc hiệu lực, tie và khóa lịch sử trong kỳ |
| Contracts | contracts, contract_types | Số/loại, trạng thái, kỳ hiệu lực, salary/ins salary | date_start/date_end/date_signed DATETIME, personal_rate DECIMAL(12,4), amount VARCHAR | 43 cột DDL; source CRUD có, dữ liệu completeness và choice kỳ NOT_VERIFIED | Chốt contract hợp lệ và overlapping; định nghĩa parse NULL/0/chuỗi |
| AppendixContracts | appendix_contracts, app_contract_types | Phụ lục đổi mức, điều khoản lịch sử | date_effect/date_end/date_signed DATETIME và từng amount chuỗi, personal_rate DECIMAL(12,4) | 42 cột DDL; tham chiếu cha/same employee, lookup đã có | Chọn ưu tiên khi trùng, biên giữa kỳ, NULL kế thừa hay thay thế |
| SalaryRanks + Details | salary_ranks, salary_rank_details | Ngạch, bậc, mức danh mục | 3 mức tiền DECIMAL(20,4), giữ liên kết bậc–ngạch | Lookup đã có; dữ liệu mới/cũ cần đối chứng | Chốt dùng mức đã ghi hợp đồng hay mức danh mục theo kỳ |
| Currencies | currencies DDL Phase 8.9 | 11 ID currency theo cặp khoản, mã tiền tệ | ID số bên HRM; GUID C03_Currency cần map | V2 CRUD và lookup; table ngoài dump hrm.sql; ID runtime chưa xác minh | Approve preflight, kiểm mapping/đơn vị và mức lưu; tỷ giá nếu đặc tả yêu cầu |
| Allowances | contracts, appendix_contracts | 9 khoản phụ cấp và 9 ID tiền tệ, cùng đơn vị tiền lương và bảo hiểm | Chuỗi amount và ID theo khoản | Field mapping tĩnh; chưa biết độ đầy đủ/phân bổ theo tháng | Chốt ý nghĩa khoản, quy tắc nhập/đơn vị, hiệu lực và làm tròn |
| LeaveDays | leave_days, leave_types | Khoảng nghỉ, paid/unpaid và policy quota | date_start/date_end/date_inform DATETIME, giờ/ngày/half-day theo form/DDL | Nguồn CRUD và reader đã có; giờ ranh giới và overlap thực chưa kiểm | Chốt paid/unpaid, priority khi chồng, cutoff |
| Overtimes | overtimes, overtime_types, shifts | 4 slots register, approved_hours và type/ca | DECIMAL(10,2), work_date, status và approver | Có source và fixture; F04 slot âm historical | Chốt xử lý âm, chồng, làm tròn và kỳ khóa |
| Duty | employee_duties, duty_rests, duty_daily_adjustments, duty_types, duty_policies, duty_credit_rules | Trực/ra trực và phần điều chỉnh công hưởng | duty_date/rest_date/work_date; snapshot DECIMAL(6,2)/(7,2) | Cờ Duty credit độc lập; nguồn gián tiếp paid_work_day | Chốt approver, priority, làm tròn và thời điểm snapshot |
| Workdays | workdays, attendance_logs | Dòng ca/ngày, Machine/Manual và giờ thô/đã làm tròn | Date/time, DECIMAL(10,2) ở chỉ số giờ/phút | 25/25 synthetic; raw ingress, Manual và locks chưa đủ runtime evidence | Chốt dedup, cutoff, freeze nguồn và time window |
| Attendances | attendances, attendance_items | Header người/kỳ và từng ngày; công chuẩn/thực/hưởng, OT, nghỉ, duty | DECIMAL(10,2); header ID đổi khi replace; kỳ và local dates | 25/25 ISO synthetic; scale MySQL, closed period và provenance chưa xác nhận | Chốt snapshot Payroll và giữ Manual/ID; gates P16-01/03/04 |
| Cấu hình Payroll | payroll_groups, payroll_tables | Catalog phân nhóm, bảng lương và config export | ID theo Employees, metadata kỳ cần xác định | Tham chiếu/ kế hoạch, thiếu evidence consumer hoàn chỉnh | Xác nhận output, owner, ngày cắt kỳ và ký nghiệm thu trước Phase 17 |

Mở đặc tả Phase 17 khi có owner dữ liệu/kỳ lương, quyết định ID và manual, nguồn kỳ chốt, quy tắc salary/allowance/currency, quyền và dữ liệu đối chứng. Dữ liệu công chỉ dùng sau khi các điều kiện an toàn ghi được nghiệm thu riêng. [Schema](../migration/database-table-inventory.md) · [Backlog](../migration/technical-backlog.md)

## Phase 16.4 — Integrity của nguồn Payroll

**WAITING_FOR_BUSINESS_REQUIREMENTS**. Mọi dòng dưới đây được xác minh tĩnh về mapping hoặc DDL. Độ đầy đủ, sức khỏe dữ liệu thật và khả năng round trip MySQL còn NOT_TESTED. Chốt input theo thời điểm, vai trò read-only, kỳ đã đóng, provenance và tiền tệ từng khoản trước khi thiết kế tính lương.

| Nguồn | Quan hệ đã xác minh | Hiệu lực và precision | Giới hạn và tình trạng |
| --- | --- | --- | --- |
| Employees / WorkHistories | employee_id, org, job/grade, hiệu lực và trạng thái | ID số, code chuỗi. WorkHistory effective/expiry và date_quit. | Chưa có writer V2, tie/active flags và completeness theo người/kỳ. P16-09/11 |
| Contracts / AppendixContracts | employee_id, contract_id, work_history_id, salary ranks và currency | Ngày ký, ngày bắt đầu/hiệu lực, hết hạn. Salary/insurance và allowance 1–9 VARCHAR · personal_rate DECIMAL(12,4). | Chốt ưu tiên phụ lục và tiền tệ legacy · đối soát với snapshot. P16-12/27 |
| SalaryRanks / SalaryRankDetails | salary_rank_id và rank detail thuộc rank | Các amount DECIMAL(20,4). Có user_create/user_update và date_create/date_update legacy. | Hoàn chỉnh ngạch/bậc theo kỳ và tham chiếu currency cần owner xác nhận. P16-08/12 |
| Currencies | ID INT UNSIGNED theo DDL riêng, ID số của các khoản | Giữ currency theo khoản, code và marker default có thể NULL. | DDL và crosswalk GUID runtime cần xác nhận trước mọi lookup/ghi. P16-12 |
| LeaveDays / Overtimes | Employee, approver, LeaveType, OT slot và shift | DATETIME interval, Approved status, OT DECIMAL(10,2) theo slot. | Negative slot, ngày qua kỳ và luồng approval cần nghiệm thu. P16-07/14 |
| EmployeeDuties / DutyRests / DutyDailyAdjustments | Employee, duty/rest, policy và attendance_id | Ngày hạch toán DATE, adjustment DECIMAL(7,2), khóa nguồn duty_rest_id. | Tách cờ phân tích và cờ cộng công, snapshot còn phụ thuộc attendance ID. P16-03/04 |
| Workdays / Attendances / AttendanceItems | Employee, tháng, grade/history, shift, item/rows | Giờ và số công DECIMAL(10,2), DATETIME mốc ca và tháng. | Manual/closed period, nguồn idempotency và tính liên tục ID chưa chốt. P16-03/04/08/26 |

[DDL](../migration/database-schema-compatibility-matrix.md) · [Findings](../testing/database-integrity-findings.md) · [Read-only audit](../../data/audit/README.md).

## Phase 16.5 — Payroll security dependency

**WAITING_FOR_BUSINESS_REQUIREMENTS**. Nguồn hiện có dùng function-level permissions và audit. Cần chủ nghiệp vụ chốt ai xem/tính/duyệt/điều chỉnh/xuất lương, phạm vi Employee/Org, payslip, mức hiển thị lương/tài khoản, least privilege cho cấu hình lương, separation of duties và audit phòng ngừa. [Security review](../migration/phase-16-05-permission-security-review.md) · [Readiness](../migration/phase-16-06-readiness-review.md).

## Phase 16.6 — Kết quả kiểm chứng đầu vào chấm công

32/32 ca executable ISO khớp, có 7 ca bổ sung từ logs. Công/giờ/ngày/shift/ID trong fixture khớp theo mốc đã chọn. Chỉ phân loại source data và các hạn chế kỳ. Chưa chốt Payroll formulas, quyền, closed-period, scope/history và currency. [Payroll attendance readiness](attendance-payroll-data-readiness.md) · [Decision register](attendance-business-decision-register.md).

## Phase 16.7 — Performance dependencies

Có thể tái sử dụng batch Employee, lịch sử hiệu lực, retrieval theo cửa sổ và grouping Workdays/Attendances. Contract effective dates, cross-month data, currency và Manual/closed-period vẫn cần rules đã duyệt. Payroll có thể chịu overhead của tập nhiều kỳ, query quyền, snapshot và persistence. Benchmark Payroll phải có độ lớn, role/data scope và workload riêng. Phase 17 WAITING_FOR_BUSINESS_REQUIREMENTS. [Performance review](../migration/phase-16-07-performance-audit-review.md).

## Kết luận Phase 16.8

| Nguồn | Bằng chứng UAT kỹ thuật và giới hạn |
| --- | --- |
| Employees, WorkHistories | Hồ sơ, ngày vào/nghỉ, trạng thái, archive và context hiệu lực đã đối chiếu trên fixture. Cần nguồn ghi WorkHistories, quy tắc hồi tố, Inactive và scope hồ sơ. |
| Contracts, AppendixContracts | Scope theo nhân viên/cha và giá trị tiền theo khoản được giữ. Cần quy tắc hợp đồng/phụ lục ưu tiên tại mốc hiệu lực và nghĩa NULL/0/chuỗi. |
| SalaryRanks, SalaryRankDetails, Currencies | Lookup có quan hệ ngạch/bậc và từng ID tiền. Cần chốt giá trị danh mục hay contract snapshot, mapping GUID và ID/đơn vị thật. |
| LeaveDays, Overtimes, Duty records | Đã kiểm trạng thái, ngày, mapping nguồn, precision và flags qua fixture. Cần quy tắc kỳ cắt, overlap, OT âm và Duty credits theo kỳ. |
| Workdays, Attendances | HTTP fixture giữ dấu thời gian ca qua đêm đến item, chặn tính lại ngoài gate. 25/25 Workday, 32/32 pipeline ISO. Cần precision MySQL, một writer, Manual provenance và identity/kỳ đóng. |

Các chi tiết bảng, cột, kiểu dữ liệu và ngày hiệu lực ở các bảng nguồn bên trên. **WAITING_FOR_BUSINESS_REQUIREMENTS** cho Phase 17 đến khi người dùng chốt nghiệp vụ Payroll và quyền. [Quyết định Phase 16.8](uat-pending-business-decisions.md) · [UAT review](../migration/phase-16-08-user-acceptance-testing-review.md)


## Phase 16.9 — Trạng thái bàn giao nền cho Payroll

**FOUNDATION_AVAILABLE** cho nhân sự, tổ chức, WorkHistories reader, hợp đồng/phụ lục, currency, các khoản và lịch sử, cấu hình công, phép/OT, trực, Workdays, Attendances, quyền và Common UI/Services. **DATA_PARTIALLY_VERIFIED** trên schema/source và fixture theo field. **PRODUCTION_DEPENDENCIES_BLOCKED** vì nguồn kỳ, scope, precision và currency runtime, SQL Server, Manual/ID, one writer, integrity và performance chưa được duyệt. **BUSINESS_REQUIREMENTS_PENDING** cho kỳ lương, nguồn chính thức, hiệu lực, lựa chọn khoản, vai trò và đầu ra. Phase 17 **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Release review](../migration/phase-16-09-release-candidate-review.md) · [Quyết định nghiệp vụ](uat-pending-business-decisions.md)

## 23/12/2026 — Payroll 01

Chín danh mục lương đã được triển khai theo đặc tả mới, bao gồm bảng lương, phương thức, ngạch/bậc, phụ cấp và danh mục lương sản phẩm. [Mapping, hợp đồng và kiểm chứng](../requirements/payroll-catalogs.md). Các nguồn công và hợp đồng vẫn cần chốt kỳ, snapshot, nguồn chính thức, quy tắc công thức và hiệu lực trước khi đặc tả engine tính lương. Danh mục đã có route và policy riêng, còn chờ nghiệm thu dữ liệu và cấp quyền.
