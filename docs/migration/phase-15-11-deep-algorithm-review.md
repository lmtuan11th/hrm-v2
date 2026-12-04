# Phase 15.11 — Deep Algorithm Review & Attendance Integrity Audit

Ngày 04/12/2026. **READY_FOR_MANUAL_ACCEPTANCE**. Hồi quy ngoại tuyến đã qua. Kiểm thử toàn hệ thống gồm nguồn log, MySQL và cạnh tranh còn thiếu điều kiện nên **chưa READY_FOR_PHASE_16** cho phạm vi đầy đủ. **Ghi production BLOCKED**. Baseline `74b2940` và worktree Phase 15 đã bàn giao, PHP V1 `a762abf`. Các thay đổi Phase 15 có sẵn được bảo toàn.

| Checkpoint | Trạng thái | Kết quả |
| --- | --- | --- |
| A · kiến trúc, thuật toán | VERIFIED | Đối chiếu 26 cặp file, 119 phương thức khai báo V1 và 139 V2 trong nhóm đối chiếu trực tiếp. Tổng corpus 82 file source/config/view/tests/DDL (26 V1, 56 V2), không tính tài liệu. Bảy class thuần và 58 phương thức tương ứng trùng byte. |
| B · nghiệp vụ | VERIFIED theo PHP fixture | Date/time, công/giờ, round, phép/OT/lễ, trực, historical context. Nhận diện OT slot âm là hành vi PHP V1 có thể ảnh hưởng dữ liệu cũ. |
| C · lưu và an toàn | VERIFIED ngoại tuyến | Hai writer có lỗi stale active scope tái hiện và sửa. Kiểm Manual, rollback, ID replace, scope và repeat. MySQL concurrency còn mở. |
| D · quyền và hiệu năng | VERIFIED cho API/fixture | Policy và scope, CSRF, các gate, CLI exit và số đo hiện có. 18.722 SQL ở lượt ghi 500 × 31 do chi tiết theo từng record và recheck theo người, chưa chạy như workload runtime. |
| E · kiểm thử và đối soát | VERIFIED ngoại tuyến | 227 PHPUnit/2.810, Workday 25/25, Attendance ISO 25/25, 23 roster và sai biệt locale phân loại riêng. |
| F · nghiệm thu | READY_FOR_MANUAL_ACCEPTANCE | Báo cáo findings, kỹ thuật tồn, điều kiện Payroll và Phase 16. |

## Thuật toán và điều kiện nghiệp vụ

Source xác nhận **AttendanceLogs → Workday Analysis → Workdays → Attendance Calculation → Attendances/Items**. Attendance đọc đúng Workdays kỳ/người và không ghi vào Workdays. Ngoại lệ NoInOut khi **không có bất kỳ Workday trong kỳ** mới dựng nội bộ từ roster; không ghi kết quả trung gian tạm. Kỳ công, phép và OT dùng mốc grade riêng. Thử cả ca qua năm, update log phải chạy Workday trước, hiệu lực WorkHistory cuối kỳ và roster đầu ngày. Form chọn phạm vi theo đơn vị hiện tại; header lưu tham chiếu lịch sử. [Call graph](attendance-calculation-call-graph.md) · [Method parity](attendance-calculation-method-parity.md)

| Nhóm | Kết quả chi tiết |
| --- | --- |
| Lifecycle, mốc ngày, grade | Ngày vào làm inclusive, ngày nghỉ việc exclusive khi dựng Workday; stored rows cắt theo kỳ inclusive và không tính lại lifecycle từng item. All dùng ngày nghỉ ≥ đầu tháng, explicit giữ hồ sơ lịch sử active. Grade xét tối đa một dòng trước cửa sổ và WorkHistory latest ≤ cuối kỳ. Roster cá nhân Off/Switch/Daily trước OrgRoster theo đúng WorkHistory, không kế thừa phòng ban cha. Tie hiệu lực chưa có thứ tự nghiệp vụ. |
| DATETIME, ca và giờ | Workday lấy log trong cửa ca gồm hai biên, tháng tới tối đa ngày đầu tháng; đủ giây và không khử trùng hai máy. Shift end ≤ start sang ngày sau; start=end tạo ca 24 giờ theo PHP V1. Break/night resolve riêng. 00:00 là giá trị hợp lệ. DDL DATE/TIME/DATETIME không đổi; adapter ISO cho Duty khắc phục lệch locale. |
| Giờ/công chuẩn, thực, hưởng | Công chuẩn dùng formula từ ngày/kỳ, ngày lễ đếm rows theo V1. Công thực theo mỗi item có giờ >0. Addition cộng giờ hưởng/paidHours, Subtraction trừ giờ nghỉ không hưởng/shiftHours. paidHours NULL fallback nhưng 0 gây lỗi, thiếu IN/OUT vẫn có nhánh work_paid_hours. NULL, 0, negative sentinel của dữ liệu trống xử lý theo từng điều kiện PHP; 0 cho số dư và giờ không tự skip. |
| Trễ/sớm và precision | Workday round trước, Attendance lấy late/early round /60 rồi tổng hợp. Không thêm round ở header/item. Duty round ở đúng các bước base/target/delta và paid header theo legacy. SQLite và bài assert dùng số nghiệp vụ trước SQL; DECIMAL MySQL chưa đối chứng. |
| Phép, lễ, OT | Approved và active, giữ phép Full/FirstHalf/LastHalf/MiddleShift và vị trí ca/break. Thứ tự thiếu lượt → công tác → lễ → thai sản. OT khớp DATETIME chính xác và chia slot theo approved, không tính lại từ logs. Slot âm có thể vượt approved trên dữ liệu legacy. |
| Trực và ra trực | Cờ riêng với Workday. D+1 từ ca trực đêm, policy/rule, dữ liệu item/workday, nghỉ và OT chồng bị skip. Cộng chênh vào paid header, lưu snapshot theo duty_rest_id trong transaction. ISO DATE/TIME bảo toàn dữ liệu thời gian trong adapter. |

[Quy tắc công](../business/attendance-calculation-rules.md) · [Rounding](../business/attendance-rounding-rules.md) · [Field mapping](attendance-result-field-mapping.md)

## Findings, persistence và quyền

Không phát hiện P0. Có **3 P1** (1 đã sửa, 2 cần quyết định/kiểm môi trường) và **4 P2** còn theo dõi. F01 sửa race theo thứ tự đã tái hiện: nếu Employee đã archive trước khóa, Attendance và Workday bỏ qua và không làm mất kết quả cũ. ID kết quả V1 đổi khi thay, dữ liệu active và manual guard của V2 giữ. Gate ghi và replace mặc định false. Mỗi người/kỳ được lưu atomically, rollback một người, partial failure báo riêng. Workday stale check và Duty source recheck không phải snapshot toàn bộ kỳ, chưa có bằng chứng khóa cùng nguyên tắc cho mọi writer. [Findings](phase-15-11-findings.md) · [Phương án tính lại](../business/attendance-recalculation-safety.md)

API dùng quyền phân tách view/calculate và manual create/edit/delete, CSRF cho POST và scope Employee/organization rõ. Quyền V1 là toàn cục, bộ lọc tổ chức không cấp quyền theo nhánh. CLI dùng cùng service và gate phát sinh ghi; --all tường minh. Vai trò live và ACL riêng theo tổ chức cần mapping nếu yêu cầu. Snapshot quyền hiện đã đủ. [Đặc tả](../requirements/attendance-calculation.md)

## Nghiệm thu, tệp chỉnh và readiness

**227 tests / 2.810 assertions**, 25/25 Workday, 25/25 Attendance ISO, 23/23 resolver. Hai ca locale V1 không khớp đã ghi nhận. Không rerun Chrome trong audit vì không chỉnh UI; bộ 40 checks là bằng chứng Phase 15. [Audit test](../testing/attendance-algorithm-audit-report.md) · [Parity](../testing/attendance-parity-review.md)

Các thay đổi code của Phase 15.11 gồm `src/Service/AttendanceCalculationService.php`, `src/Service/WorkdayAnalysisService.php`, `src/Service/DutyFields.php`, `tests/TestCase/Controller/AttendancesTest.php` và `tests/TestCase/Controller/WorkdaysTest.php`. Không sửa rule engine, schema, quyền thật hoặc dữ liệu thật.

Nghiệm thu thủ công mở **Chấm công → Bảng công nhân viên**, chọn tháng và một nhân viên/nhánh đã xác minh rồi **Xem trước**. So chi tiết theo ngày, giây mốc ca, phút round, loại phép và OT với fixture. Thử phép ghi/replace chỉ khi đã xác minh MySQL test độc lập. Payroll chỉ có input tiềm năng, cần chốt nguồn kỳ đã dùng, scale và quy tắc giữ kết quả sửa/chốt trước Phase 17. Trước Phase 16 đầy đủ cần khóa test MySQL/chứng từ backup, scope và nguồn SQL Server, và phân loại các case legacy ảnh hưởng kết quả. [Readiness 16](phase-16-readiness-review.md) · [Payroll input](../business/payroll-source-data.md)
