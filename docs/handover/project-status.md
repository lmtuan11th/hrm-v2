# HRM V2 — Project Status

## 29/12/2026 · Payroll Phase 10 — Final Review · Not ready

Nền `981774d`. [Review](../payroll/phase-10.md) · [UAT và benchmark](../payroll/phase-10-uat.md) · [Vấn đề chờ duyệt](../payroll/phase-10-findings.md). Đã hoàn tất review và kiểm thử cô lập. Ghi nhận 1 P0, 4 P1, 3 P2 và 1 P3. PHPUnit 643 test / 7.835 assertion, 34 màn hình Chrome với API mô phỏng. Chờ phê duyệt xử lý và đối chiếu môi trường đích.

## 28/12/2026 · Payroll Phase 09 — Báo cáo, Excel và phiếu lương · IMPLEMENTED / UAT_PENDING

Nền `ffd57ef`. [Phase 09](../payroll/phase-09.md) bổ sung năm báo cáo, XLSX và phiếu lương HR. [Hướng dẫn vận hành](../payroll/operations.md). 09A–D đạt 13 test / 146 assertion, regression lương 157 test / 1.799 assertion, toàn bộ 643 test / 7.835 assertion. SQLite cô lập, Chrome giả lập 6/6. Chờ đăng ký quyền thủ công, kiểm tra metadata, quy ước mẫu và UAT trên bản sao được duyệt.

## 28/12/2026 · Payroll Phase 08 — Duyệt, khóa và lịch sử · IMPLEMENTED / UAT_PENDING

Nền `b0273bc`. [Phase 08](../payroll/phase-08.md) gồm 08A chuyển trạng thái, 08B đối soát, khóa nhân viên và audit, 08C jqxGrid, quyền và xử lý hàng loạt. PHPUnit 630 test / 7.689 assertion. MariaDB cô lập kiểm tra cạnh tranh ghi. Chrome với API mô phỏng đạt. Chờ phê duyệt DDL, gán quyền và nghiệm thu. Khóa theo bảng lương nhân viên.

## 28/12/2026 · Payroll Phase 07 — Sản lượng, quỹ nhóm và thưởng · IMPLEMENTED / UAT_PENDING

Nền `f732133`. [Phase 07](../payroll/phase-07.md) gồm 07A cấu hình và sản lượng, 07B phân tích, 07C phân bổ hai quỹ và 07D thưởng, tích hợp công thức lương tháng và chính sách Phase 06. PHPUnit 620 test / 7.551 assertion, SQLite cô lập và Chrome với API giả lập 6/6. Chờ áp dụng thủ công SQL quyền, đối soát quy tắc thưởng, nguồn độc lập và UAT. C07_Operation chưa xác minh bảng đích.

## 28/12/2026 · Payroll Phase 06 — Bảo hiểm, thuế TNCN và khấu trừ · IMPLEMENTED / UAT_PENDING

Nền `feb586d`. [Phase 06](../payroll/phase-06.md) bổ sung bốn CRUD jqxGrid, chính sách theo hiệu lực, xác nhận hồ sơ và kỳ, tính bảo hiểm, thuế, khấu trừ và thực lĩnh. PHPUnit 606 test / 7.382 assertion. MariaDB cô lập và Chrome với API mô phỏng đạt. Chờ áp dụng thủ công SQL, gán quyền và xác nhận nghiệp vụ với HR.

## 27/12/2026 · Payroll Phase 05 — Bảng lương nhân viên · IMPLEMENTED / UAT_PENDING

Nền `e66376a`. [Hồ sơ Phase 05](../payroll/phase-05.md) ghi nhận preview, tính và tính lại từng nhân viên, lưu ba bảng, jqxGrid và phân quyền theo đơn vị. PHPUnit 592 test / 7.243 assertion. Chrome với API mô phỏng đạt. MariaDB cô lập xác nhận hai lượt ghi đồng thời chỉ tạo một bảng lương. [SQL quyền](../../data/payroll_monthly_permissions.sql) và [snapshot tùy chọn](../../data/payroll_detail_snapshot_optional.sql) chờ duyệt. Chờ UAT, xác nhận trạng thái nháp, phân bổ giữa kỳ và nguồn kỳ trước.

## 27/12/2026 · Payroll Phase 04 — Kiểm tra dữ liệu đầu vào lương · IMPLEMENTED / UAT_PENDING

Nền `09cfda1`. [Hồ sơ Phase 04](../payroll/phase-04.md) ghi nhận năm provider, context theo kỳ, kiểm tra biến bắt buộc, jqxGrid và xuất Excel. PHPUnit 578 test / 7.124 assertion, Chrome với API giả lập đạt. Trang đầu dùng 11 truy vấn cho 2 và 50 nhân viên sau khởi tạo. [SQL 4 mã quyền](../../data/payroll_context_permissions.sql) chờ duyệt. Chờ UAT MySQL, xác nhận phân bổ công và chuyển nhóm trước bước tính lương.

## 26/12/2026 · Payroll Phase 03 — Phần tử và công thức lương động · IMPLEMENTED / UAT_PENDING

Nền `3bd666c`. [Hồ sơ Phase 03](../payroll/phase-03.md) ghi nhận registry, parser, BCMath, kiểm tra dependency, màn hình jqxGrid và chạy thử bằng giá trị mẫu. PHPUnit 567 test / 6.935 assertion, Chrome với Axios giả lập đạt. [SQL 6 mã quyền](../../data/payroll_formula_permissions.sql) chờ duyệt. Chờ UAT MySQL, xác nhận enum, quy tắc làm tròn và ánh xạ dữ liệu. Chưa tính lương tháng.

## 26/12/2026 · Payroll Phase 02 — Phụ cấp nhân viên · IMPLEMENTED / UAT_PENDING

Nền `661bb42`. [Hồ sơ Phase 02](../payroll/phase-02.md) ghi nhận hai CRUD jqxGrid, chống chồng lấn phụ cấp thường xuyên, xác nhận khoản bất thường trùng, xuất Excel theo quyền và PayrollAllowanceResolver. PHPUnit 512 test / 6.775 assertion, Chrome 2/2 với Axios giả lập. [SQL 12 mã quyền](../../data/payroll_employee_allowance_permissions.sql) chờ duyệt. Chờ UAT MySQL và quy tắc nguồn phụ cấp, khoản âm, khóa kỳ.

## 26/12/2026 · Payroll Phase 01 — Thiết lập lương nhân viên · IMPLEMENTED / UAT_PENDING

Nền `c328212`. [Hồ sơ Phase 01](../payroll/phase-01.md) ghi nhận bốn CRUD jqxGrid độc lập, phân quyền theo bộ phận, xuất Excel, lịch sử công tác và PayrollSalaryResolver. PHPUnit 507 test / 6.646 assertion, Chrome 4/4 với Axios giả lập. [SQL 23 mã quyền](../../data/payroll_employee_setup_permissions.sql) chờ duyệt. Chờ UAT MySQL, xác nhận phạm vi, tỷ lệ bảo hiểm và quy tắc khóa kỳ. Thuật toán tính lương chờ đặc tả.

## 26/12/2026 · Payroll Phase 00 — Database và kiến trúc · COMPLETED

Người dùng xác nhận hoàn thành thủ công [Phase 00](../payroll/phase-00.md). Metadata chỉ đọc trên MariaDB 10.4.27 local `hrm` khớp 17 bảng, 426 cột, 66 index, 19 cột tiền DECIMAL(20,4) nullable và hai index trên work_histories. Đã chốt lưu tiền dạng số. Cấu hình sau đó trỏ tới `hrm_test` ngoài local, chưa truy cập.

## 25/12/2026 · Công nghỉ hưởng lương · IMPLEMENTED / UAT_PENDING

Nền `660b052`. [Quy tắc Addition và đối soát](../requirements/attendance-formulas.md). Tính riêng công nghỉ theo giờ ca, tỷ lệ từng loại và phạm vi thời gian hợp lệ. Duty dùng công gốc đã gồm công nghỉ, Subtraction giữ nguyên. Fixture SQLite tháng 12/2026 đạt 7 công ở preview và lưu, giữ 8 giờ phép năm, 112 giờ thiếu chấm công, 2 giờ OT và điều chỉnh trực +1. Không có DDL. Datasource ứng dụng ngoài local, chờ đối chiếu kỳ thật trên môi trường được duyệt.

## 25/12/2026 · Công thức chấm công · IMPLEMENTED / UAT_PENDING

Nền `121e776`. [Hướng dẫn và kết quả kiểm chứng](../requirements/attendance-formulas.md). Parser hỗ trợ điều kiện và hàm số, có hướng dẫn và tính thử cho sáu trường. Công ngày giới hạn ở Addition, InOut, một ca đủ log, giữ công gốc cho ngày ngoại lệ. Phép năm giữ số học. Bộ test SQLite và API đạt 490 bài/6.272 xác nhận, Chrome với Axios mô phỏng và XLSX 100 nhân viên đạt. Workday trùng baseline, Attendance chỉ đổi hai thông báo lỗi hàm không hỗ trợ. MySQL local chỉ đọc, chờ duyệt [SQL cấu hình](../../data/attendance_paid_work_day_formula.sql) và [đề xuất lưu kết quả chi tiết](../../data/attendance_paid_work_day_trace.sql) trước khi bật công thức. Chờ UAT MySQL và chính sách nhiều ca, phép hưởng lương, công tối thiểu.

## 23/12/2026 · Payroll 01 — Danh mục lương · IMPLEMENTED / UAT_PENDING

Nền `8158fd6`. [Đặc tả, mapping, checklist tuần tự và kiểm chứng](../requirements/payroll-catalogs.md). Đủ chín CRUD độc lập, server paging/sort và menu Lương. Tái sử dụng ba bảng legacy, hai Model ngạch và currency. MySQL local `hrm` xác minh schema và ORM chỉ đọc 9/9. PayrollCatalogs 11 bài/454 xác nhận, toàn suite 433 bài/6.029 xác nhận, Chrome 9/9 và hai modal 390px đạt. [Danh mục 36 mã quyền](../../data/payroll_catalog_permissions.sql) chưa chạy. Chờ UAT MySQL ghi, quyền và nguồn C07_Operation/D02_Export. Payroll calculation engine chờ đặc tả riêng.

## 23/12/2026 · Cấp phép năm lũy kế theo thời gian làm việc · IMPLEMENTED / UAT_PENDING

Nền `3675298`. [AccruedBudget, ví dụ 12 tháng và ca kiểm chứng](../requirements/leave-budgets.md#cấp-lũy-kế-theo-thời-gian-làm-việc-ngày-23122026). Dùng đoạn hạn mức hiện có và cắt tại cuối tháng, giữ ý nghĩa Budget và MonthNumber. Bộ LeaveBudgets đạt 40 bài/272 xác nhận, toàn suite 422 bài/5.575 xác nhận. Kiểm tra preview, ghi lại 12 tháng trên SQLite, đọc Web và XLSX đạt. Chờ cấu hình công thức được HR duyệt và nghiệm thu MySQL. Chính sách thử việc, thâm niên, ứng trước và chia grade theo hiệu lực có đề xuất review riêng.

## 23/12/2026 · Chuẩn hóa bảy báo cáo chấm công · IMPLEMENTED / UAT_PENDING

Nền `7e5d21b`. [Kiến trúc jqxGrid và kiểm chứng](../development/hrm-reporting-architecture.md#chuẩn-hóa-jqxgrid-ngày-23122026). Sáu báo cáo dùng pager jqxGrid virtual mode. Bảng chấm công dùng cột ngày động, nhóm và tổng từ API, điều hướng theo trang nhân viên. Giữ định dạng Excel dọc/ngang và các giới hạn xuất hiện có. PHPUnit 408 bài, 5.507 xác nhận, Chrome với bảy template thực tế và API mô phỏng đạt. Chờ nghiệm thu HR trên MySQL và phiên đăng nhập thực tế.

## 22/12/2026 · Chuẩn hóa giao diện phép năm · IMPLEMENTED / UAT_PENDING

Nền `8a70a66`. Hai grid jqxWidgets dùng Common và phân trang server theo Workdays, modal trong scope .crud-page, hạn dùng JqxCommon Date. [Hợp đồng và kiểm chứng](../requirements/leave-budgets.md#chuẩn-hóa-jqxgrid-ngày-22122026). PHPUnit đạt 408 bài, 5.507 xác nhận. Chrome với API mô phỏng đạt ở desktop, tablet và viewport 390px. Nghiệm thu giao diện trên phiên đăng nhập HR còn mở.

## 22/12/2026 · Phân tích phép năm · IMPLEMENTED / UAT_PENDING

Nền `ca0d01c`. Module `/leave-budgets` có carry/expiry, preview, ghi theo lô, chi tiết 12 tháng, snapshot tháng và Excel. [Đặc tả, công thức, tệp bàn giao](../requirements/leave-budgets.md). MySQL local `hrm` đã có hai bảng đúng schema. Metadata xác nhận 0 công thức hoạt động và 0/4 mã quyền mới. PHPUnit đạt 407 bài, 5.473 xác nhận trên fixture cô lập. Chờ duyệt danh mục quyền, công thức thực tế, đối chiếu source D06 gốc và nghiệm thu ghi MySQL. Cờ ghi mặc định false.

## 22/12/2026 · Tăng ca, nghỉ phép, trực và ra trực · IMPLEMENTED / UAT_PENDING

Nền `57366a6` cùng phần báo cáo thiếu chấm công đang có trong workspace. [Hướng dẫn, kiến trúc, kiểm thử và danh sách file](../reports/attendance-reports.md). Có ba màn hình, mười sheet Excel và sáu quyền độc lập theo báo cáo. PHPUnit đạt 382 bài với 5.303 xác nhận. Chờ duyệt [danh mục quyền](../../data/attendance_activity_permissions.sql), kiểm tra trên MySQL và nghiệm thu HR. Quyền xem áp dụng toàn tổ chức. Chưa chạy SQL hay triển khai.

## 21/12/2026 · Báo cáo thiếu chấm công · IMPLEMENTED / UAT_PENDING

Nền `57366a6`. [Báo cáo thiếu chấm công](../business/attendance-missing-logs-report.md) đọc Workday, lịch, nghỉ, công tác và xác nhận trực. Có chi tiết log máy, KPI toàn kỳ lọc và hai sheet. PHPUnit đạt 370 bài, 5.048 xác nhận. Đã kiểm tra Chrome headless với API mô phỏng. Chờ duyệt [danh mục quyền toàn tổ chức](../../data/attendance_missing_logs_permissions.sql), thử trên MySQL và nghiệm thu HR. Chưa ghi database dùng chung hay triển khai.

## 21/12/2026 · Báo cáo đi trễ, về sớm · IMPLEMENTED / UAT_PENDING

Nền `1ce5730`. [Báo cáo theo phút đã lưu](../business/attendance-late-early-report.md) hỗ trợ đối chiếu trước và sau làm tròn, KPI xuyên trang và hai sheet Excel. PHPUnit đạt 360 bài, 4.905 xác nhận. Đã thử Chrome headless trên giao diện dùng API mô phỏng. Chờ duyệt [danh mục quyền](../../data/attendance_late_early_permissions.sql), kiểm tra MySQL và nghiệm thu HR với dữ liệu thiếu mốc. Chưa sửa dữ liệu dùng chung hoặc triển khai.

## 21/12/2026 · Báo cáo giờ vào/ra · IMPLEMENTED / UAT_PENDING

Nền `a6395c4`. [Báo cáo theo Workday](../business/attendance-in-out-report.md) đọc lịch sử theo ngày, phân trang, tổng hợp và xuất Excel dọc hoặc ngang. Đã chạy 352 bài PHPUnit với 4.699 xác nhận, thử Chrome headless bằng API mô phỏng. Chờ duyệt [danh mục hai quyền](../../data/attendance_in_out_permissions.sql), gán quyền theo phạm vi toàn đơn vị, thử tải MySQL và nghiệm thu HR. Chưa sửa cơ sở dữ liệu hoặc triển khai.

## 20/12/2026 · Xác nhận ca trực theo chính sách và báo cáo

Nền `57a72a1`. Đã triển khai [xác nhận theo lịch, snapshot và thống kê](../business/duty-verification-reporting.md). PHPUnit trên SQLite đạt 344 bài, 4.533 xác nhận. Đã thử công tắc bằng Chrome headless. Đích local đã có phương án B, còn chờ duyệt [nâng cấp xác nhận trực](../../data/duty_attendance_verification.sql), thử ghi đồng thời trên bản sao MySQL và nghiệm thu HR. Giữ các bảo vệ ghi, chưa tính lại kỳ thật.

## 19/12/2026 · Công thực hiện trực và ra trực

Nền `e3a9c62`. Đã triển khai phương án B tại HRM V2, giữ Duty độc lập với OT. [Hướng dẫn cấu hình và đối soát](../architecture/duty-calculation-guide.md) và [kết quả thử nghiệm](../migration/migration-progress.md). Đã kiểm tra trên SQLite, chưa áp dụng [SQL hai bảng Duty](../../data/duty_direct_credit.sql), chưa thêm quy tắc hoặc ký hiệu vào MySQL. Cần nghiệm thu trên bản sao được duyệt trước khi mở tính công trực ở môi trường thật.

## 19/12/2026 · Loại tăng ca và báo cáo giờ OT

Nền `0bb5dec`. Đã triển khai [danh mục](../requirements/overtime-types.md), [đối soát ngày và tổng kỳ Web/XLSX](../architecture/overtime-calculation-guide.md). Mỗi đơn chỉ phân bổ một lần khi nhiều dòng Workday trùng mốc. Giữ nguyên Duty và các cờ ghi. [Kiểm thử](../testing/attendance-timesheet-report.md) trên SQLite và Chrome. Chưa chạy [SQL danh mục quyền](../../data/overtime_types_permissions.sql), chưa cấp quyền, chưa tính lại dữ liệu thật.

## 18/12/2026 · Nhật ký chấm công

Nền `1fc8a67`. Đã triển khai [CRUD và tải log thủ công](../architecture/attendance-log-sync-guide.md) với năm quyền riêng. Đã kiểm thử PHPUnit và Chrome với nguồn, đích SQLite độc lập. [Phạm vi nghiệm thu](../requirements/attendance-logs.md). Chưa chạy seed, chưa cấp quyền hoặc mở scheduler. Cần nghiệm thu máy, badge, múi giờ, ID nguồn, khóa MySQL và writer bên ngoài trên môi trường được duyệt trước khi sử dụng dữ liệu thật.

## 18/12/2026 · Attendance, Duty, Reporting · Đã rà soát

Nền `7e688e8`. [Kiến trúc và nguồn Payroll](../architecture/attendance-reporting-architecture.md) · [Hướng dẫn cấu hình](../architecture/duty-calculation-guide.md). Sửa duy nhất cách chọn đơn nguồn khi thống kê ngày ra trực có dữ liệu cũ trùng ngày. Không đổi cách tính, chính sách, quyền, Excel hoặc schema. Kiểm tra tự động trên SQLite. Payroll và định mức theo loại ngày chờ đặc tả.

## 18/12/2026 · Trực đêm và bảng chấm công · IMPLEMENTED / UAT_PENDING

Nền `9607532`. Đã tích hợp [xác nhận trực](../business/duty-management.md) và [báo cáo Web, Excel](../business/attendance-timesheet-report.md). Không thay schema, dữ liệu dùng chung hoặc hệ số. Cờ điều chỉnh công mặc định tắt. Chờ HR đối soát ngày có log trùng đơn nghỉ và nghiệm thu trên kỳ được phép ghi.

## 18/12/2026 · LeaveDays · IMPLEMENTED / UAT_PENDING

Nền 3da6155. [Hình thức nghỉ](../requirements/leave-days.md) dùng PHP string-backed enum và dropdown. Giữ VARCHAR(32) nullable, không cần migration. Đối chiếu chỉ đọc trên MySQL local phát hiện một mã lịch sử `1` chưa rõ nghĩa. Giữ nguyên để HR xác minh. Kiểm thử HTTP với SQLite tách biệt cho cả bốn mã, lỗi 422, bỏ chọn và sửa đơn có mã cũ.

PHP 8.2 và CakePHP 5.4.3. Toàn bộ 299 test PHPUnit đạt với 3.871 kiểm tra. Chrome headless đã kiểm tra danh sách, chi tiết, thêm, sửa, mở lại và reset form trên PHP-CGI với SQLite, tắt debug ứng dụng riêng cho lần chạy thử. Có lần tiến trình PHP thử nghiệm tự dừng khi bật debug, chưa xác định nguyên nhân.

## 18/12/2026 · RP · IMPLEMENTED / UAT_PENDING

Trên nền 8f15013, [Bảng chấm công](../business/attendance-timesheet-report.md) dùng danh mục ký hiệu theo hiệu lực và hiển thị mã nghỉ từ chi tiết hoặc đơn đã duyệt. Đã kiểm tra trên dữ liệu giả lập và đối chiếu chỉ đọc tại local. [Mức kiểm chứng và UAT](../testing/attendance-timesheet-report.md).

## 17/12/2026 · RP.1–RP.7 · IMPLEMENTED / UAT_PENDING

Đã triển khai [Bảng chấm công](../business/attendance-timesheet-report.md) và xuất XLSX trên nền a439a7a. Đã mở thử bằng Microsoft Excel 16.0. Chưa chạy SQL quyền hay gán quyền. Chờ HR xác nhận ký hiệu, dữ liệu lịch sử, nghiệp vụ phép, bản in và phân quyền toàn tổ chức. [Kết quả, giới hạn và cảnh báo Composer](../testing/attendance-timesheet-report.md). Không mở Phase 17.

## Attendance Enhancement · 16/12/2026 · `d4749d5` và working tree

Đã triển khai Pregnancies, Maternities, BusinessTrips và Holidays. [Báo cáo AE.1–AE.7](../migration/attendance-inputs-review.md) ghi schema, điều kiện tính công, phân quyền và kiểm thử. Snapshot đã có trong lần kiểm tra này. PHPUnit đạt 270 test với 3.397 assertions, gồm 8 test riêng và Workday preview trên SQLite. Bốn màn hình đã kiểm bằng Chrome với API mô phỏng. Chưa áp dụng danh mục 17 quyền, ghi MySQL hay UAT tài khoản thật. Chưa có cơ chế khóa kỳ chung. Không thay đổi thuật toán tính công hoặc mở Phase 17.

## Cập nhật 16/12/2026 trên nền `4f24b8a`

[Lịch sử công tác](../requirements/work-histories.md) đã có module độc lập và tab theo nhân viên. Đã kiểm 8 test chuyên biệt với 103 assertions, hai tiến trình SQLite, hai giao diện Chrome với API mô phỏng và MySQL local chỉ đọc. Regression đạt 262 test với 3.150 assertions khi dùng schema tạm. Checkout thiếu snapshot `data/reference/hrm.sql` để chạy 18 test Attendance mặc định. Chưa ghi MySQL, chưa áp dụng [bốn mã quyền](../../data/work_histories_permissions.sql), chưa UAT với quyền thật. Không đổi luồng tính công, trạng thái phát hành hay Phase 17.

## Mốc bàn giao Phase 16.10

Lần rà 2026-12-06 (Asia/Bangkok). Nhánh `main`, HEAD `2ffa674b8cf2379b9f618733e44f8feec4f68a17` chứa Phase 16.9, trước `origin/main` 2 commit theo ref local, chưa có tag V2. Lúc đầu working tree có thay đổi prompt Phase 16.10 của người dùng. Thay đổi bàn giao Phase 16.10 là Markdown. Các kết quả test kế thừa gắn revision ban đầu của report. [Phase 16.10 review](../migration/phase-16-10-project-knowledge-base-review.md)

| Hạng mục | Trạng thái hiện tại và provenance |
| --- | --- |
| Phase | Phase 16.10 PROJECT_KNOWLEDGE_BASE_COMPLETE, AI_HANDOVER_READY, PHASE_16_DOCUMENTATION_COMPLETE. Phạm vi từng phase cũ trong roadmap/checkpoint. |
| Implementation | 55 IMPLEMENTED, 6 PARTIALLY_IMPLEMENTED, 2 NOT_IMPLEMENTED, 1 DEFERRED theo 64 mục RC. Dùng release matrix để tra module. |
| Verification | 249/249 PHPUnit, 2.945 assertions, 13/13 HTTP renders, 4/4 Chrome fixtures, parity 25/25 và 32/32 ISO synthetic tại Phase 16.9. Production MySQL/SQL Server, scope/grant/PII, tải thật và runtime browser vẫn cần xác minh. |
| UAT | TECHNICAL_UAT_COMPLETE, READY_FOR_MANUAL_UAT ở mức checklist/kế hoạch, PENDING_USER_ACCEPTANCE. 38 mục chưa có biên bản kết quả và sign-off toàn scope. |
| RC và production | RELEASE_REVIEW_COMPLETE, RELEASE_CANDIDATE_BLOCKED, production BLOCKED, PRODUCTION_WRITE_NOT_APPROVED. Gate 1 PASS, 4 PARTIAL, 4 BLOCKED, 1 NEEDS_APPROVAL. |
| Version và package | `v1.0.0-rc.1` đề xuất, app config mặc định `2.0.0-dev`. P16-46 có 15 asset tracked ở 2ffa674. Việc pin artifact sạch và smoke còn mở. |
| Findings | 46 ID Phase 16 gồm 0 P0, 9 P1, 28 P2, 9 P3. Trừ 10 đã xử lý trong fixture/harness, còn 0 P0, 7 P1, 22 P2, 7 P3 theo sổ Phase 16.9. P16-46 đang mở ở bước xác minh artifact. |
| Payroll | Phase 00 COMPLETED. Chín danh mục và [thiết lập lương nhân viên](../payroll/phase-01.md) cùng [phụ cấp nhân viên](../payroll/phase-02.md) và [công thức động](../payroll/phase-03.md) và [kiểm tra dữ liệu lương](../payroll/phase-04.md) và [tính lương tháng](../payroll/phase-05.md) và [bảo hiểm, thuế, khấu trừ](../payroll/phase-06.md) IMPLEMENTED / UAT_PENDING. Chờ SQL, quyền, quy tắc và UAT. |
| Phase 18 | Production Release PLANNED. Topology, môi trường, approvals và cửa sổ thay đổi cần quyết định sau. |

[Release matrix](../migration/release-feature-matrix.md) · [Gate Matrix](../migration/release-readiness-matrix.md) · [Final regression](../testing/final-regression-report.md) · [Roadmap](development-roadmap.md) · [Blocker register](../migration/release-blocker-register.md)

## Bàn giao theo owner

- Release owner xác minh bundle revision, smoke checkout/artifact sạch, version và go/no-go. Ops xác nhận topology, vhost/private storage, TLS/session/logs và data-source isolation cùng DBA. Bảo mật hoàn tất advisory, role/grant và PII scope.
- DBA và owner nghiệp vụ công chốt môi trường MySQL độc lập, source/cursor SQL Server, ownership và một writer, Manual/kỳ chốt, ID và test rollback/concurrency. Chủ module hoàn tất UAT với persona và dữ liệu đã duyệt.
- HR và DBA nghiệm thu thiết lập lương, quyền và phạm vi trên bản sao được duyệt. Chủ nghiệp vụ chốt kỳ, đầu vào, quy tắc, quyền và đầu ra trước khi mở bước tính lương.

[Quyết định UAT](../business/uat-pending-business-decisions.md) · [Payroll readiness](../migration/phase-17-readiness-review.md) · [Deployment checklist](../setup/deployment-readiness-checklist.md)
