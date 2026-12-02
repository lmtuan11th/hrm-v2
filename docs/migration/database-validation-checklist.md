# Phase 3 — Checklist xác minh database

## Existing Database Reuse

Dùng [checklist tích hợp](database-reuse-checklist.md) cho `hrm`. Xác minh đích local, metadata, account, mã quyền và bảng cần thiết chỉ đọc. So sáu bảng Core với snapshot, giữ `users.employee_id` và grant, kiểm rủi ro INT/NULL/audit. Mọi test ghi dùng datasource độc lập được duyệt. [Review Core](system-core-compatibility-review.md)

| Nhóm test | Nguồn và điều kiện |
| --- | --- |
| Offline unit/HTTP | PHPUnit bootstrap dùng ORM mô phỏng. Không nạp datasource. |
| Read-only compatibility | XAMPP local và DB user SELECT cho hrm. Chỉ đọc metadata, mã quyền và số đếm, kiểm login account hiện có khi quyền và module đã xác nhận. |
| Integration/CRUD | Datasource test độc lập. Kiểm allowlist, audit, validation, phân quyền, liên kết, transaction/rollback và ghi đồng thời. |
| Regression nghiệp vụ | Fixture test được duyệt, giữ Workday, Attendance, Manual, snapshot duty, kiểu/0/null. Ngừng nếu còn sai khác chưa có quyết định. |

## Fresh Database Installation

Bộ verify `hrm_v2_dev_*.sql` và số seed mặc định chỉ thuộc phương án Fresh hoặc test dựng mới. Giữ nguyên file cho phương án tương lai. [Hồ sơ Fresh](phase-03-04-installation-review.md)

## Bằng chứng nghiệm thu

Lưu version, hash file, nhãn kiểm và số đếm, ngoại lệ theo lô, chỉ số plan và kết quả PASS/FAIL/NOT_TESTED. Số đếm và metadata cần đi cùng kết quả nghiệp vụ và phục hồi. Giữ dữ liệu định danh, credential, hash và mapping thật ngoài Git. [Checklist Starter](../development/starter-acceptance.md) · [Workday](../business/workday-analysis.md) · [Attendance](../business/attendance-calculation.md)
