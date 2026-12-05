# Phase 16.7 — Đề xuất index

Kế hoạch dưới đây thu bằng EXPLAIN QUERY PLAN trên SQLite :memory:. WorkdayFixture có bộ index rút gọn. AttendanceFixture dựng index từ DDL tham chiếu. Các kết quả về access path chưa phản ánh estimated rows, selectivity, lock hoặc kế hoạch của MySQL thật.

| Truy vấn | Kế hoạch quan sát được | Đối chiếu snapshot và xử lý |
| --- | --- | --- |
| Employees lọc active và sắp ngày vào làm DESC, ID DESC | SCAN employees và TEMP B-TREE cho ORDER BY trong fixture | Snapshot chỉ có PK. Đề xuất kiểm một composite không unique bên dưới |
| WorkHistory theo nhóm Employee và cờ xóa | SEARCH bằng idx_work_histories_1 khi dùng schema AttendanceFixture | WorkdayFixture thiếu index này nên thấy SCAN. Giữ index hiện có |
| AttendanceLogs và Workdays theo nhân viên và khoảng | SEARCH COVERING idx_attendance_logs_1 và idx_workdays_emp_date trong mô hình select ID | Giữ cửa sổ xuyên ca và index hiện có. Query thật lấy nhiều cột hơn |
| Attendance header theo nhân viên và tháng | SEARCH idx_attendances_1 | Giữ index hiện có và không đổi khóa nghiệp vụ |
| Rosters, OrgRosters theo lô | SEARCH idx_rosters_employee_dates và idx_org_rosters_org_effective | Đúng cột đầu theo scope. Giữ thứ tự dữ liệu resolver |
| LeaveDays giao khoảng, Overtimes theo ngày | SQLite chọn index status trên fixture rỗng | Snapshot có các index scope. Chưa đủ căn cứ để đề xuất thêm index khi chưa đo dữ liệu có phân bố thực |
| Contracts và AppendixContracts | SOURCE_REVIEW | Snapshot có index employee/start và contract/effect. Chưa chạy plan MySQL với bộ lọc thực |

## IDX-01 — Employees

**NEEDS_APPROVAL.** Thử ứng viên không unique `(is_deleted, date_employment, id)` cho danh sách Employees active sắp theo ngày vào làm và ID. So với PK hiện có bằng EXPLAIN trên bản sao MySQL đã duyệt. Kiểm riêng truy vấn theo đơn vị, từ khóa có wildcard đầu, COUNT và nhiều trường lọc. Chưa biết độ chọn lọc, số hàng đọc và mức cải thiện.

Mục tiêu là cân nhắc dùng thứ tự index cho đường đọc thường gặp. Index thêm dung lượng, chi phí INSERT/UPDATE trên cả V1 và V2 và khả năng chờ DDL khi triển khai. Cần chốt bản sao, kích thước, cửa sổ và backup trước phê duyệt. Phương án hoàn nguyên là bỏ đúng index mới bằng thủ tục đã duyệt nếu plan hoặc chi phí ghi xấu hơn. Phase này không cung cấp patch tự chạy và không áp DDL.

[Index inventory](database-table-inventory.md) · [Core plans](../../tmp/phase-16-07/common.json) · [Fixture plans](../../tmp/phase-16-07/plans.json).
