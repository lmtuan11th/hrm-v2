# Bàn giao trước Phase 9 và Phase 10

Tài liệu ghi các điều kiện bàn giao sau Phase 8. Kết quả rà soát hiện hành nằm trong báo cáo Phase 9 và readiness Phase 10. [Phase 9](phase-09-employee-records-review.md) · [Phase 10](phase-10-readiness-review.md)

## Phase 9 — Employee Records còn lại

- Dùng danh mục hồ sơ, phân quyền và dependency đã xác nhận từ Phase 6.10, 7 và 7.7. Rewards và Disciplines đã triển khai ở Phase 7.7. Chốt nghiệp vụ hồ sơ thực sự còn thiếu bằng source V1 và DDL trước khi mở module hoặc menu.
- Dùng ID nhân viên, ID hồ sơ chuyên môn và liên kết hợp đồng/phụ lục hiện hành. Xác nhận scope bản ghi, quyền field nhạy cảm, nguồn tệp và luồng WorkHistories nếu yêu cầu hồ sơ mới có ghi công tác.
- Khi nghiệm thu runtime, kiểm metadata local, patch quyền có điều kiện, role thử nghiệm và datasource ghi độc lập. [Phase 7](phase-07-employee-documents-review.md) · [Phase 7.7](phase-07-07-rewards-disciplines-review.md) · [Phase 8](phase-08-contract-management-review.md)

## Phase 10 — Attendance

- Trước khi port, chốt WorkHistories/AttGrades, nguồn log thiết bị, kỳ, cấu hình, mốc hiệu lực và snapshot dữ liệu tối thiểu.
- Chuẩn bị fixture và kết quả so sánh V1 cho hai bước Workday và Attendance. Bao gồm InOut, NoInOut, chuyển grade hoặc thiếu grade, kỳ lệch tháng, ngày công vắt tháng, log lặp và luồng Manual đã xác minh. Các khóa cấu hình phân tích trực và quy đổi trực tiếp tục mặc định false, độc lập nhau.
- Chốt môi trường test riêng, dữ liệu đối chứng, quyền thao tác, tiêu chí sai lệch và cách nhận diện giao dịch dở dang. Giữ các câu hỏi thời điểm hiệu lực/phụ lục/Payroll trong tài liệu nguồn của phase liên quan. [Kế hoạch](migration-plan.md) · [Backlog](technical-backlog.md) · [Nguồn Payroll](../business/payroll-source-data.md)
