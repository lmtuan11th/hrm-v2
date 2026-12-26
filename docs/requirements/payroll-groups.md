# PayrollGroups

## Phạm vi

**IMPLEMENTED / UAT_PENDING**. Ngày 26/12/2026, `hrm` local đã có bảng `payroll_groups`. Employees và WorkHistories dùng tham chiếu danh mục hiện có. [Payroll Phase 01](../payroll/phase-01.md)

## Dữ liệu và quy tắc

- PK `id INT UNSIGNED AUTO_INCREMENT`, `code VARCHAR(32)`, `payroll_group_name VARCHAR(100)`, `description VARCHAR(100)`. Audit tài khoản VARCHAR(32), `created` và `modified` DATETIME. Cờ `is_deleted` nullable, hoạt động khi 0 hoặc NULL.
- Index thường cho `code` và `is_deleted`. Áp dụng mã bắt buộc, trim, kiểm trùng nhóm hoạt động bằng `Rules::uniqueActive` và khóa ghi chung của danh mục lương. Chặn xóa mềm khi có tham chiếu hoạt động.
- Các liên kết logic dùng `payroll_group_id` trên `employees`, `job_titles`, `positions`, `work_histories` và `payroll_formulas`. Nguồn nhóm theo kỳ là lịch sử công tác được xác nhận. Cần DDL gốc C07_PayrollGroup trước khi khẳng định tương đương.

## Kiểm chứng và nghiệm thu

1. Đã đối chiếu schema local, không có nhóm hoạt động, mã trùng hoặc tham chiếu nhóm mồ côi trên lịch sử đang hoạt động. Bốn lịch sử đều thiếu nhóm.
2. PayrollSetupTest kiểm tra tạo, sửa, mã trùng, xóa mềm, tham chiếu, audit và quyền. Chrome đã kiểm tra giao diện với Axios giả lập. Chờ UAT MySQL và đăng ký quyền.

[Nguồn WorkHistories](../../src/Model/Table/WorkHistoriesTable.php) · [Nguồn Employees](../../src/Model/Table/EmployeesTable.php) · [Quy chuẩn danh mục](../../src/Model/Table/PayrollCatalogTable.php) · [Tham chiếu V1](../../../hrm/src/Model/Table/PayrollGroupsTable.php)
