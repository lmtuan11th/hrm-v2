# HRM V2 — Kế hoạch triển khai production

Trạng thái NOT_EXECUTED. Vận hành cần xác nhận Windows/Linux, web server và topology bằng hồ sơ change trước khi lên lịch. Release owner phối hợp DBA, bảo mật, vận hành tích hợp và chủ nghiệp vụ để duyệt phạm vi mở, artifact và cửa sổ thực hiện. [Checklist](deployment-readiness-checklist.md) · [Gate Matrix](../migration/release-readiness-matrix.md)

## Trình tự đề xuất

1. Chốt revision và version, build artifact có lockfile, dependencies và asset local đã kiểm. Ghi hash, manifest, vị trí bản trước và danh sách cấu hình theo môi trường. Lưu code, tài liệu và evidence nội bộ theo quy định. Package public chỉ có webroot được server phục vụ. Giữ dữ liệu tham chiếu, dump, test, docs, prompt archive, config, logs, tmp và tệp hồ sơ ngoài public.
2. Xác nhận instance riêng và deployment target. Đối chiếu PHP CLI/web, vhost/rewrite, HTTPS, trust proxy theo topology, debug/cookie/salt, URL base, locale/timestamp, cache/log/session path và ACL. Thử trên staging được duyệt trước.
3. DBA xác minh reuse schema, quyền DB tối thiểu và backup nhất quán. Dùng role đọc cho audit được duyệt. Kết quả metadata và snapshot phải khớp phạm vi. Từng DDL/DML, patch permission và index có lịch và phê duyệt riêng.
4. Chốt go/no-go theo 10 gate. Mọi nội dung mở ghi yêu cầu văn bản phê duyệt theo module và môi trường. Nếu duyệt riêng phạm vi xem, bắt buộc quyền DB phù hợp cho bảng nghiệp vụ, chặn UI lẫn API/CLI ghi qua cấu hình, permission và kiểm soát môi trường. Kiểm khả năng logout/session theo nơi lưu state được duyệt.
5. Trong cửa sổ đã phê duyệt, bảo vệ tiến trình V1 và ghi trạng thái trước thay đổi. Triển khai artifact và cấu hình đã ký, kiểm health và chạy smoke chỉ đọc. Đo lỗi, latency, session, grants, assets và DB locks qua telemetry đã duyệt. Nếu có chỉ báo stop, chuyển theo kế hoạch rollback.
6. Chỉ lập change riêng cho cutover sau khi nghiệm thu source identity, replay, Manual/kỳ khóa, rollback và concurrency. Ghi ai ký, checkpoint, loại writer, phạm vi kỳ và trình tự chuyển quyền. [Backup và rollback](backup-rollback-plan.md) · [Smoke](production-smoke-test-checklist.md)

## Điều phối database chung

| Luồng | Trách nhiệm và trạng thái |
| --- | --- |
| SQL Server → attendance_logs | Ownership thực tế V1 chưa xác minh bằng task export. V2 ingress BLOCKED. Owner cần xác nhận writer hiện hữu, schema nguồn, thẻ/thiết bị, cursor, retry và replay. |
| Workday Analysis → Workdays | V1 có CLI xử lý MySQL, lịch chạy cần xác nhận. V2 chỉ verified fixture, production persistence chưa duyệt. V2 có cờ workdayWriteEnabled mặc định false. |
| CalculateAttendance → header/items/Duty | V1 có CLI xử lý MySQL. Scheduler và ownership production cần xác nhận. V2 giữ attendanceWriteEnabled và attendanceReplaceEnabled mặc định false, dutyAnalysisEnabled và dutyCreditEnabled độc lập mặc định false. |
| Ghi chung V1/V2 | Không mở hai writer cho cùng scope/kỳ. So priority, timezone, transactions, nguồn thay đổi trong lúc tính và locks InnoDB. Contract number generation cũng cần ownership vì named lock V2 chưa được chứng minh tương thích V1. |
| Quyền xem | Kiểm grants, role/field/record scope và PII độc lập với quyền tính, sửa, xóa hoặc đồng bộ. |

[Shared database compatibility](../business/shared-database-compatibility.md) · [Scheduler](attendance-sync-scheduler.md) · [CalculateAttendance CLI](attendance-calculation-command.md) · [An toàn tính lại](../business/attendance-recalculation-safety.md)
