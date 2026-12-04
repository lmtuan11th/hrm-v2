# Kiểm tra lại đối soát Workday và Attendance

Đọc trực tiếp PHP V1 và V2, sau đó chạy lại hai harness được bàn giao trên các tiến trình PHP độc lập, cùng SQLite synthetic và timezone Asia/Ho_Chi_Minh của fixture. Baseline V1 dùng code thật, chỉ adapter bỏ FOR UPDATE không được SQLite hỗ trợ. Không sửa hay ghi database của V1/V2 runtime.

| Lớp đối soát | Kết quả Phase 15.11 |
| --- | --- |
| Workday | **25/25 khớp**, cùng 27 raw log được chọn và 594 rows trong kho. So timestamp, ca, loại, giờ, trạng thái và các ngoại lệ. SHA-256 `3B12B91B0CB7BD87E287E20453F8E967DA12A6017D4C0B2D08FAD4EE1B709F80`. |
| Roster | **23/23 PASS** source resolver V1. Hàm Roster V2 trùng byte. |
| Attendance ISO | **25/25 khớp**, 24 được chọn, 16 calculated, 8 skipped. So payload, rows trước SQL/rows lưu theo header và theo ngày/ca, cả Duty. 18 header, 26 item, 2 snapshot cuối cùng. SHA-256 `FA0D9BBCC17F10D4245D0A68BA1604AC736924F08512B320DEB8CA1937A63021`. |
| Attendance locale | V1 15/9 preview và 14/10 write; V2 16/8 cho cả hai. Hai ca Duty sai biệt trên locale do V1 cast DATE/TIME thành chuỗi trình bày; V2 chuẩn hóa ISO. Công thức giữ nguyên. |
| Ngoài golden chính | Slot OT âm ở V1 và V2 đều tạo 2 giờ dương dù approved 1 trong ca bổ sung. Hai tests bảo vệ record mới chỉ thay kết quả theo hướng chặn lưu ngoài scope active, không đổi golden bình thường. |

Hai harness dùng cùng seed và so nhiều kết quả từng ngày, không dùng tổng tháng làm chứng cứ duy nhất. Một số ngữ cảnh, như grade/WorkHistory effective window, được chứng minh bằng trường persisted và case sentinel; fixture không thu trace toàn bộ source rows cho mỗi trường trong mọi ca. SQLite bỏ giới hạn scale và không thử FOR UPDATE thật. Có case trước/sau Workday cho late log và qua năm; cần thêm case dữ liệu thực đã ẩn danh và MySQL độc lập. [Workday baseline](workday-analysis-parity-report.md) · [Attendance baseline](attendance-calculation-parity-report.md) · [Audit test](attendance-algorithm-audit-report.md)
