# Kế hoạch UAT HRM V2

Phase 16.8 bao gồm Core, danh mục, tổ chức, hồ sơ, hợp đồng/phụ lục, cấu hình công và các input chấm công, từ log qua Workdays đến Attendances. [Ma trận](uat-business-workflow-matrix.md) giữ danh sách ca chính thức, [bộ ca](uat-test-cases.md) giữ điều kiện và thao tác, [báo cáo kỹ thuật](../migration/phase-16-08-user-acceptance-testing-review.md) giải thích luồng liên module.

## Môi trường và fixture

- HRM V2 tại `C:/xampp8_2/htdocs/hrm-v2`, commit nền `a194847`. V1 tại `C:/xampp8_2/htdocs/hrm`, commit `a762abf`. Starter `C:/xampp8_2/htdocs/cakephp-app-starter` tag `v1.0.0`. DDL tham chiếu `data/reference/hrm.sql`. Hai repo tham chiếu chỉ đọc.
- Probe cấu hình nhận diện driver MySQL cổng 3306, `default` trỏ `hrm` non-loopback, `test` loopback trỏ tên database khác `hrm_v2_test`. Không có alias SQL Server và probe đăng ký 0 connection.
- PHPUnit và parity sử dụng TableLocator riêng, SQLite `:memory:` và mock, với mã nhân viên, chức danh, tệp, log và tài khoản tổng hợp. Tài khoản 42 chỉ xuất hiện trong tiến trình fixture chấm công. Browser Chrome dùng profile tạm và fixture cục bộ. API runtime, scheduler và MySQL nằm ngoài phiên kiểm thử.
- Trước lần nghiệm thu có ghi, DBA xác nhận alias, host/port, driver, tên database test độc lập, backup và lịch chạy. Chủ nghiệp vụ chốt quyền từng vai trò, phạm vi dữ liệu và cách ghi nhận kết quả. [Điều kiện môi trường](../migration/phase-16-09-readiness-review.md)

## Persona thử nghiệm

Tên persona mô tả trách nhiệm kiểm thử. Effective grants phụ thuộc account active, administrator, override và role. Phạm vi lọc theo đơn vị và nhân viên đi theo từng consumer. Phạm vi từng bản ghi và quyền PII cần xác nhận cho môi trường thực. [Review phân quyền](../migration/phase-16-05-permission-security-review.md) · [Mapping action](../migration/permission-mapping.md)

| Mã | Trách nhiệm | Quyền ví dụ theo từng action | Scope và hành vi kỳ vọng | Fixture |
| --- | --- | --- | --- | --- |
| SA | System Administrator, quản trị tài khoản, nhóm và quyền | `users.view/create/edit/change_status/reset_password`, `roles.view/create/update/delete`, `permissions.view/assign` | Chỉ được quản trị theo effective grant. Delegated actor chịu giới hạn cấp và thu hồi. | Admin/delegated actor, role active/inactive, Allow/Deny riêng |
| HR | HR Administrator, danh mục, tổ chức, hồ sơ và hợp đồng | `ethnics.view/create/edit/delete`, `org_structures.view/create/edit/delete`, `employees.view/create/edit`, `contracts.view/create/edit`, `appendix_contracts.view/create/edit` | Lookup theo consumer, phụ lục theo cha. Chỉ thao tác quản trị và tính công khi có quyền riêng. | UAT-E001/UAT-A/UAT-HD01 và phụ lục tổng hợp |
| NV | HR Employee, nhập và tra hồ sơ được giao | `employees.view`, quyền từng action của `employee_qualifications`, `employee_certificates`, `employee_bank_accounts`, `employee_document_requests`, `rewards`, `disciplines` | Kiểm lookup tối thiểu và từ chối ghi khi thiếu quyền. Banking/PII theo quyết định scope. | Hai nhân viên giả, một tài liệu và tài khoản ngân hàng giả |
| AT | Attendance Operator, chuẩn bị cấu hình và đối soát tháng | `attendances.view/calculate`. Quyền từng action của `att_grades`, `att_grade_types`, `shifts`, `rosters`, `org_rosters`, `leave_days`, `overtimes`, `employee_duties`, `duty_rests` | Workdays cần `attendances.calculate`, còn ghi và thay thế cần gate. Kiểm scope được chọn và kỳ. | Kỳ 12/2025, các ca, lịch, logs, phép, OT và trực mẫu |
| QL | Manager, người duyệt trực/ra trực khi được phân công | `employee_duties.view/approve/reject`, `duty_rests.view/approve/reject` theo nhiệm vụ | Workflow trạng thái theo quyền. Không suy ra scope đơn vị từ tên persona. | Actor có quyền duyệt và actor bị từ chối |
| RO | Read-only User, tra cứu | Ví dụ `employees.view`, `contracts.view`, `attendances.view`, `ethnics.view` | Có menu/list/detail được grant, không ghi, không truy cập Workdays nếu chỉ có `attendances.view`. | Actor đã đăng nhập chỉ có quyền xem từng module |
| NO | Unauthorized User, phiên không hợp lệ hoặc thiếu quyền | Không có grant liên quan | Redirect với page cần đăng nhập, lỗi JSON theo route opt-in, 403 khi phiên active thiếu quyền. | Phiên trống, revoked/invalid session, actor active thiếu grant |

## Trình tự

1. Xác minh môi trường, phiên bản và personas. Xác định tập dữ liệu mẫu và đầu mối quyết định từng phần.
2. Qua B–F, chuẩn bị quản trị và dữ liệu tham chiếu, sau đó thử hồ sơ, hợp đồng và chấm công theo ngày hiệu lực. Đối chiếu quyền, precision, số dòng và nội dung trước/sau.
3. Qua G, dùng checklist để thử navigation, form, grid, modal, phản hồi nghiệp vụ và ca âm. Ghi từng quan sát vào sổ phản hồi.
4. Qua H, chốt bằng chứng kỹ thuật, chuyển bộ checklist và template trống cho người dùng. [Checkpoints](../migration/phase-16-checkpoints.md)

[Checklist](manual-uat-checklist.md) · [Tiêu chí](uat-acceptance-criteria.md) · [Sổ phản hồi](uat-feedback-register.md) · [Mẫu ký](uat-sign-off-template.md)
