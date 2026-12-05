# Phase 16.6 — Attendance Business Acceptance

Baseline V2 968a72d, V1 a762abf, Starter v1.0.0. Giữ thay đổi có trước ở Prompt Archive. Tái sử dụng [Workday parity](../testing/workday-analysis-parity-report.md), [Attendance parity](../testing/attendance-calculation-parity-report.md) và [Phase 15.11](phase-15-11-findings.md).

## A. Môi trường và pipeline

Probe cấu hình không kết nối. V2 default là MySQL hrm non-loopback:3306, test MySQL loopback chưa đúng hrm_v2_test. V1 default MySQL hrm non-loopback, test cấu hình SQLite. Probe có 0 alias kết nối đã đăng ký và không có SQL Server alias. V2 workdayWriteEnabled, attendanceWriteEnabled, attendanceReplaceEnabled, dutyAnalysisEnabled, dutyCreditEnabled đều false. Probe CLI hiệu lực timezone UTC · fixture cố định Asia/Ho_Chi_Minh để đối chiếu từng mốc. P16-26 tiếp tục mở. Ingress/scheduler chờ source, identity/cursor và target duyệt. Không chạy scheduler, importer hoặc kết nối runtime.

Harness V2 nạp tests/bootstrap.php, không nạp app_local.php hoặc .env. Chạy V1 và V2 ở hai tiến trình PHP, nạp các lớp gốc đúng checkout, dùng V2 vendor framework với connection SQLite :memory: mới mỗi lần. Không import seed từ dump. AttendanceFixture chỉ đọc cấu trúc, sinh seed tổng hợp. Adapter fixture V1 bỏ FOR UPDATE với SQLite. Các phiên ghi fixture chỉ bật cờ trong chính process và giữ guard implementation. Scope MySQL độc lập, metadata/runtime và concurrency tiếp tục BLOCKED.

| Bước | Input | Output | Source | Tables | Side effects | Evidence |
| --- | --- | --- | --- | --- | --- | --- |
| Attendance ingress / AttendanceLogs | Raw event, employee key, time_log, machine/log_type | MySQL log fields hợp lệ cho Workday | WorkdayAnalysisService::load, chưa xác minh importer SQL Server | attendance_logs | Read ở Workday, upstream writer chưa xác minh | SOURCE_REVIEW · ingress BLOCKED |
| Employee lifecycle | Employee IDs, active flags, employment/quit, kỳ | Tập nhân viên và ngày hợp lệ | WorkdayAnalysisService::analyse/generate · AttendanceCalculationService::calculate | employees | Read, transaction lock khi ghi | SOURCE_REVIEW + fixture |
| Historical context | WorkHistories, OrgStructures, grade effective | Org lịch sử theo ngày/WorkHistory chốt kỳ và grade theo mốc | AttendanceLegacyRoster::getShifts · WorkdayAnalysisService::gradeOnDay · AttendanceLegacyGrade | work_histories, org_structures, att_grades, att_grade_types | Read | SOURCE_REVIEW + fixture |
| Roster/Shift | Lịch cá nhân, lịch đơn vị hai tuần, shift times | Danh sách shift/day, window, break và qua đêm | AttendanceLegacyRoster::getShifts/getShiftTimes | rosters, org_rosters, shifts | Read | SOURCE_REVIEW + fixture |
| Business source for Workday | Holidays, Leave, pregnancy, maternity, trips, duty metadata khi bật gate | Workday_type, punches, công giờ và phút | WorkdayAnalysisService::generate · AttendanceLegacyWorkday | holidays, leave_days, leave_types, pregnancies, maternities, business_trips, employee_duties, duty_rests | Read, ghi thông qua writer | SOURCE_REVIEW + fixture |
| Workdays writer | Lịch, cửa sổ log, Manual và Machine | Dòng ngày/ca, raw/rounded times, buckets | WorkdayAnalysisService::replaceMachineRows | workdays | Archive Machine active theo người/tháng, giữ Manual và ngoài scope | SOURCE_REVIEW + isolated fixture |
| Attendance engine | Workdays đã lưu, grade, kỳ công/phép/OT, Leave/OT, holidays, Duty credit | Header, items, điều chỉnh snapshot và summaries | AttendanceCalculationService::calculate · AttendanceLegacyEngine · DutyCreditEngine | workdays, leave_days, overtimes, duty_* và config | Preview không ghi | SOURCE_REVIEW + fixture |
| Attendance persistence | Dữ liệu tính, ID hiện có, replace/Manual guard | Header, item và DutyDailyAdjustments | AttendanceCalculationService::saveEmployee/assertReplaceable | attendances, attendance_items, duty_daily_adjustments | Transaction từng Employee, archive bản ghi cũ, giữ cờ mặc định | SOURCE_REVIEW + isolated fixture |
| Web/CLI/report | Tháng, scope, permission, preview flag | List/detail/summary và exit codes | WorkdaysController, AttendancesController, AnalyseWorkdaysCommand, CalculateAttendancesCommand | Repository readers và service writers | Authorization web, OS boundary CLI | PHASE 16.5 + PHPUnit |

## B–C. Employee context, grade, roster và thời gian

- Workday xử lý mốc hire/quit theo ngày ca. Mốc quit excluded với Workday như WD-02/24. Attendance all chọn employees còn hiệu lực cho kỳ, scope theo ID explicit có logic riêng. Hồ sơ archived bị loại trong AT-31. AT-32 status Inactive nhưng còn kỳ tuyển dụng, cờ archive 0, vẫn được tính 1 công trong cả hai phiên bản. Chốt lại ý nghĩa status nghiệp vụ trước vận hành.
- AT-26 từ WorkHistory org 11 sang org 12, shift 1 ngày 10/12, shift 2 đêm 11/12 đến 06:00 ngày 12/12. Lịch tương lai và bản ghi archived không đổi kết quả. Header dùng WorkHistory cuối kỳ. Grade đổi theo ngày ở Workday, chọn grade hiệu lực kỳ ở Attendance. Chức danh/vị trí không được dùng như một override resolver. Event cùng timestamp/tie lịch vẫn theo thứ tự legacy.
- Lịch cá nhân Off → Switch → Daily trong các hàng áp dụng, fallback OrgRoster chỉ khi không có personal assignment áp dụng. OrgRoster lấy đúng org từ lịch sử và tuần ISO lẻ/chẵn. AT-29 không có lịch sử, vẫn dùng ca cá nhân. WorkHistory hết hiệu lực, C# week và tie cần owner xác nhận trước sửa.
- Workday 25/25 và resolver 23/23 trên mỗi checkout. Bao gồm mốc đúng/sát ngưỡng, ca qua tháng/năm, 00:00 và hai máy cùng timestamp. Biên thời gian làm test tới giây. Ingress, timezone deployment và ý nghĩa log trùng từ thiết bị thật vẫn BLOCKED. [Matrix](../testing/attendance-business-acceptance-matrix.md).

## D. Workday, Leave, OT và Duty

Workday Golden khớp từng field của 594 Workday và 27 lượt log được chọn, gồm worked time, raw/root IN/OUT, late/early trước/sau formula, missing punches, loại ngày và snapshot archive. Không gom nhiều ca thành một ngày duy nhất.

AT-27 giữ Workday hours theo log 07:00–17:59:59. Đơn nghỉ giữa ca và hai OT Approved chỉ thành kết quả monthly theo rule công · OT Pending không đóng góp. AT-28 Workday có 4 giờ sáng, dutyAnalysisEnabled bổ sung metadata · dutyCreditEnabled tạo delta +0,50 công và snapshot. AT-29 phép Full qua kỳ kể cả ngày có hai lượt log và ngày lễ, hai header đều 0 công hưởng. AT-30 ngày lễ và OT 0,50 giờ, leave Pending không tham gia, công hưởng 0. Những kết quả này đối chiếu với V1, nghiệm thu nghiệp vụ thật vẫn chờ.

[Workday conflict rules](../business/workday-analysis-conflict-rules.md) · [Field mapping](attendance-result-field-mapping.md).

## E. CalculateAttendance và precision

32/32 ca E2E ISO khớp output V1/V2. 25 ca gốc giữ nguyên JSON và 7 ca mới đi từ raw logs qua Workdays. Ba bộ ISO khớp 1.065 record observations, 30.470 field comparisons, gồm input snapshots và nhiều mốc của cùng record. V1 chạy độc lập là nguồn expected. Chạy locale riêng thấy 2 sai lệch DATE/TIME đã biết và xác định cụ thể AT-11/12.

Fixture trực tiếp kiểm 0, NULL, OT 0,25/0,75 và 0,50, ca chiều delta +0,50. WD/AT qua giây xác nhận kết quả trễ/sớm fractional không cắt giây trước khi tính. Workday của AT-27 lưu 9,9997222222222 giờ trên SQLite, tháng giữ 0,9375 công hưởng. Đây là kết quả tính/fixture đến độ chính xác tương ứng. Scale MySQL DECIMAL, hydration và rounding khi ghi thật còn P16-08. [Comparison](../testing/attendance-end-to-end-parity-report.md).

## F. Persistence, rollback, scope và guards

- E2E ISO so 25 header, 34 item, 3 snapshot sau lưu. Trước SQL so 25/34/4 lần marshalling. Workdays trước Attendance có 39 dòng và sau late log/replay 40 dòng. Ngoài Employee 20, so hai snapshot Workdays không thấy khác biệt. Kỳ January chạy scoped Employee 29.
- AT-20 check log muộn không đổi Attendance trước khi phân tích lại. Các header sau replay có [id, archive, công hưởng] `[[14,1,0],[23,0,1]]`. AT-11 duty snapshot sau chạy lại [id, attendance_id, delta] `[[1,24,1]]`. So identity như field riêng, không yêu cầu giữ mọi ID dưới replacement legacy.
- WorkdaysTest/AttendancesTest xác minh view-only, scope rỗng/không hợp lệ và HTTP/CLI gates, CSRF, manual safeguards, duplicate guard, active Employee lock, stale Workdays, partial failure rollback từng người và retry sạch. Không đảm bảo rollback toàn lô. Manual provenance/closed period chưa có đủ dữ liệu nhận diện. Không thay replace default hoặc dùng actor/audit timestamp làm nguồn phân loại Manual.
- Phase 16.6 không chạy concurrent writers ở runtime. SQLite không xác nhận khóa InnoDB đa tiến trình hoặc ảnh hưởng nguồn biến động cùng kỳ. P16-02–05 tiếp tục chặn production writes. [Recalculation safety](../business/attendance-recalculation-safety.md) · [Concurrency](../business/attendance-concurrency.md).

## G. Payroll source readiness

Chứng cứ fixture bảo toàn nghĩa công chuẩn/công thực/công hưởng, giờ phép và OT, phút trễ/sớm, ngày nghỉ/lễ và delta ra trực. Lịch sử, hiệu lực hợp đồng/phụ lục, SalaryRanks/tiền tệ, kỳ đóng và continuity của IDs chưa đủ để sử dụng trên production. Phase 17 vẫn WAITING_FOR_BUSINESS_REQUIREMENTS. [Nguồn Payroll](../business/attendance-payroll-data-readiness.md) · [Quyết định còn mở](../business/attendance-business-decision-register.md).

## H–J. Kết luận, kiểm thử và bàn giao

0 P0 và không có migration bug mới đã chứng minh trên fixture. P1 còn mở ảnh hưởng production gồm ingress, Manual/replace, concurrency và datasource. Hai khác biệt locale giữ nguyên phân loại DATATYPE_DIFFERENCE V1. Kỳ mẫu chờ chủ nghiệp vụ xác nhận trạng thái/lịch sử, chồng lấn nghỉ/OT/trực, rounding và khóa kỳ. [Findings](../testing/attendance-business-acceptance-findings.md).

PHP lint 2/2 file đổi, PHPUnit 248/248 với 2.919 assertions, failed/errors/skipped 0. Actual PHP cổ điển và mở rộng đạt 25/25 Workday, 32/32 Attendance ISO và 23/23 resolver mỗi checkout. Trong E2E, 10 ca có raw logs, 9 sinh Workday và một bị loại ở lựa chọn. Dòng rerun của Employee 11 [header ID, is_deleted, công hưởng] `[[10,1,1],[24,0,1]]` có cùng công hưởng và thay ID theo replace đã cho phép trong fixture. Trạng thái tiếp nhận thủ công NOT_TESTED. [Acceptance report](../testing/attendance-business-acceptance-report.md).

**PARTIALLY_VERIFIED** cho Attendance Business Acceptance. **READY_FOR_PHASE_16_7** cho audit hiệu năng cô lập khi được chỉ định. Production write approval **BLOCKED**. Database schema changes **NONE**. Runtime data changes **NONE**. Không sửa application source, configs, V1 hoặc Starter. Phase 17 vẫn **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Phase 16.7 readiness](phase-16-07-readiness-review.md).

### File tạo mới

- [docs/migration/phase-16-06-attendance-business-acceptance-review.md](phase-16-06-attendance-business-acceptance-review.md)
- [docs/testing/attendance-business-acceptance-matrix.md](../testing/attendance-business-acceptance-matrix.md)
- [docs/testing/attendance-business-acceptance-report.md](../testing/attendance-business-acceptance-report.md)
- [docs/testing/attendance-end-to-end-parity-report.md](../testing/attendance-end-to-end-parity-report.md)
- [docs/testing/attendance-business-acceptance-findings.md](../testing/attendance-business-acceptance-findings.md)
- [docs/testing/attendance-golden-dataset-coverage.md](../testing/attendance-golden-dataset-coverage.md)
- [docs/business/attendance-business-decision-register.md](../business/attendance-business-decision-register.md)
- [docs/business/attendance-payroll-data-readiness.md](../business/attendance-payroll-data-readiness.md)
- [docs/migration/phase-16-07-readiness-review.md](phase-16-07-readiness-review.md)
- [tests/Support/AttendanceAcceptanceFixture.php](../../tests/Support/AttendanceAcceptanceFixture.php)

### File cập nhật

- [docs/migration/phase-16-checkpoints.md](phase-16-checkpoints.md)
- [docs/migration/migration-progress.md](migration-progress.md)
- [docs/migration/technical-backlog.md](technical-backlog.md)
- [docs/migration/attendance-calculation-method-parity.md](attendance-calculation-method-parity.md)
- [docs/migration/attendance-result-field-mapping.md](attendance-result-field-mapping.md)
- [docs/testing/attendance-regression-plan.md](../testing/attendance-regression-plan.md)
- [docs/testing/system-test-coverage-matrix.md](../testing/system-test-coverage-matrix.md)
- [docs/testing/master-regression-test-plan.md](../testing/master-regression-test-plan.md)
- [docs/business/payroll-source-data.md](../business/payroll-source-data.md)
- [tests/smoke/attendance-v1-parity.php](../../tests/smoke/attendance-v1-parity.php)

### Bằng chứng sinh trong workspace

[So sánh chi tiết từng field](../../tmp/phase-16-06/field-comparison.json) · [V1 ISO E2E](../../tmp/phase-16-06/acceptance-v1.json) · [V2 ISO E2E](../../tmp/phase-16-06/acceptance-v2.json). Tệp trong tmp được ignore và chỉ chứa fixture tổng hợp.
