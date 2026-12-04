# CLI tính bảng công

Command CakePHP 5 `calculate_attendances` dùng chung AttendanceCalculationService với web. Kiểm parser bằng lệnh chỉ đọc options sau.

```powershell
php bin/cake.php calculate_attendances --help
```

Ví dụ trên **datasource test độc lập đã xác nhận**, User ID 42 và Employee ID 1 là fixture.

```powershell
php bin/cake.php calculate_attendances 2025-12 --user-id 42 --employee-id 1 --preview
php bin/cake.php calculate_attendances 2025-12 --user-id 42 --all --preview
```

Tháng đúng YYYY-MM và actor dương. Chọn đúng một `--employee-id ID` hoặc `--all`; thiếu cả hai là lỗi. CLI V1 bỏ employee-id thành All, V2 yêu cầu xác nhận rõ tham số `--all`. CLI chỉ nhận 1 ID hoặc All. Chọn nhiều hoặc theo tổ chức dùng màn hình Attendances và giới hạn đúng scope. Preview không ghi. Exit 0 khi xử lý thành công, 1 khi lỗi đầu vào, lỗi runner hoặc có nhân viên skipped. Tổng output cho biết người đã tính và đã bỏ qua; dùng exit và details để phát hiện lỗi một phần.

CLI vẫn mặc định chế độ ghi như V1 khi bỏ preview, nhưng chỉ cho phép khi cấu hình boolean `HRM.attendanceWriteEnabled` đã được duyệt. Tính lại kết quả active cần quyết định riêng và `HRM.attendanceReplaceEnabled` trong môi trường đã nghiệm thu. Trước khi bỏ `--preview` phải kiểm datasource, backup/phương án rollback, scope và một writer. Không đưa vào Windows Task Scheduler/Cron khi chưa cutover. [Ghi bảng công](../business/attendance-result-persistence.md) · [Cạnh tranh](../business/attendance-concurrency.md)
