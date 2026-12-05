# Phase 16.6 — Attendance Business Acceptance Matrix

**Expected độc lập:** PHP V1 a762abf, chạy trên SQLite :memory: riêng với cùng seed/config/ISO locale. Kết quả V2 968a72d chạy ở tiến trình khác. Bảng hiển thị cohorts, ca và kết quả actual của V1/V2. Chi tiết mã synthetic, lịch, grade/history, business inputs, logs, kỳ và từng field có trong [so sánh JSON](../../tmp/phase-16-06/field-comparison.json) và [raw evidence/report](attendance-end-to-end-parity-report.md). Mỗi dòng MATCHED chỉ có ý nghĩa trong phạm vi fixture.

## Workday Golden — ACTUAL_V1_V2_PARITY + ISOLATED_DATABASE_INTEGRATION

| Test ID | Business scenario | Priority | Fixture/selected logs | Bối cảnh/policy | V1 actual | V2 actual | Dòng lưu | Parity |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| WD-01 | Ca qua năm, log đúng biên và ngày nghỉ việc | P1 | WD-1 · 4 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 1 | MATCHED |
| WD-02 | Ngày vào làm, giờ cùng timestamp từ hai máy, ngày quit exclusive | P1 | WD-2 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 1 | MATCHED |
| WD-03 | Chuyển đơn vị giữa ngày, grade đổi đầu ngày và không dùng đơn vị hiện tại | P1 | WD-3 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-04 | Manual active NULL và Machine cũ cùng ngày | P1 | WD-4 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 33 | MATCHED |
| WD-05 | Cá nhân Off chặn lịch đơn vị, có cặp log ngày nghỉ | P2 | WD-5 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-06 | Không có WorkHistory và roster | P2 | WD-6 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-07 | Một log Out trước giữa ca | P2 | WD-7 · 1 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-08 | Một log từ giữa ca, thiếu IN | P2 | WD-8 · 1 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-09 | Không có log, ngày lễ có lịch | P2 | WD-9 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-10 | Nửa ngày phép kèm phút trễ và công thức số học | P2 | WD-10 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-11 | Nghỉ theo giờ MiddleShift trừ khoảng giao, Thai kỳ | P2 | WD-11 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-12 | Hai nửa ngày Approved thành nghỉ Full và vẫn có log | P2 | WD-12 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-13 | NoInOut, phép không Approved không áp dụng | P2 | WD-13 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-14 | WDeposit điền mốc thiếu sau khi gán root | P2 | WD-14 · 1 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-15 | Ngày lễ không ca, loại phép remove_holiday | P2 | WD-15 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-16 | Ca lưu trữ hoặc thiếu tham chiếu trả skipped | P1 | WD-16 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | skipped | skipped | 0 | MATCHED |
| WD-17 | Không có assignment grade nào trả skipped | P1 | WD-17 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | skipped | skipped | 0 | MATCHED |
| WD-18 | Grade type đã xóa, không có phương thức fallback | P1 | WD-18 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-19 | Duty/Rest approved chỉ đóng góp metadata | P1 | WD-19 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-20 | Đơn công tác Approved và thai sản qua ngày | P2 | WD-20 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-21 | Roster Switch thắng Daily, dùng ca rồi phát hiện log ngoài lịch | P1 | WD-21 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-22 | Assignment trùng mốc hiệu lực giữ thứ tự nguồn | P2 | WD-22 · 0 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |
| WD-23 | Hai ca khớp giờ không phân biệt được, skipped | P2 | WD-23 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | skipped | skipped | 0 | MATCHED |
| WD-24 | Ngày bắt đầu tháng, cửa truy vấn chặn log từ tháng trước | P1 | WD-24 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 1 | MATCHED |
| WD-25 | Off ngày sau ca đêm, phân bổ giờ ngày nghỉ | P1 | WD-25 · 2 logs chọn | Context, grade, lịch/ca và nghiệp vụ trong Golden Workday | success | success | 31 | MATCHED |

## Attendance Golden và chuỗi đầu cuối — ACTUAL_V1_V2_PARITY + ISOLATED_DATABASE_INTEGRATION

Cột giá trị kỳ là paid_work_day. AT-01/02/20 và AT-26–32 đi qua Workday từ raw logs (AT-31 bị loại có chủ đích). Các ca còn lại kiểm Attendance bằng dòng Workday đầu vào tổng hợp. Hai lần chạy lại và hai kỳ giữ trường dữ liệu lịch sử để kiểm identity, không chỉ tổng cuối kỳ.

| Test ID | Business scenario | Priority | Fixture/business inputs | V1 actual (công hưởng) | V2 actual (công hưởng) | Headers lưu | Parity | Finding |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| AT-01 | Workday phase 14 thật từ log: tới trễ 1 giây, về sớm 1 giây, hai máy cùng timestamp | P1 | 3 raw logs đã seed · WD-1 | success · 2025-12: 0.99989583333333 | success · 2025-12: 0.99989583333333 | 1 | MATCHED | — |
| AT-02 | Workday phase 14 thật: ca qua năm, log ở hai cửa sổ, holiday spill | P1 | 4 raw logs đã seed · WD-2 | success · 2025-12: 0.26666666666667 | success · 2025-12: 0.26666666666667 | 1 | MATCHED | — |
| AT-03 | Kỳ công, kỳ phép và OT lệch nhau, lấy grade/hồ sơ hiệu lực cuối kỳ | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-3 | success · 2025-12: 3 | success · 2025-12: 3 | 1 | MATCHED | — |
| AT-04 | Nửa ngày hưởng lương và nghỉ giờ giao thời gian nghỉ trưa | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-4 | success · 2025-12: 1.3489583333333 | success · 2025-12: 1.3489583333333 | 1 | MATCHED | — |
| AT-05 | Subtraction và phép không hưởng lương cả ngày | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-5 | success · 2025-12: 20 | success · 2025-12: 20 | 1 | MATCHED | — |
| AT-06 | Thiếu lượt ra, gán loại nghỉ mặc định | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-6 | success · 2025-12: 0 | success · 2025-12: 0 | 1 | MATCHED | — |
| AT-07 | Lễ và phép bỏ lễ, ngày lễ có timestamp lệch nửa đêm | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-7 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | — |
| AT-08 | OT Approved được chặn theo tổng, bỏ Pending, bỏ timestamp không trùng | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-8 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | — |
| AT-09 | NoInOut fallback từ lịch đơn vị và chuyển lịch sử giữa kỳ | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-9 | success · 2025-12: 3 | success · 2025-12: 3 | 1 | MATCHED | P16-09 |
| AT-10 | Thiếu Workday trên InOut | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-10 | skipped | skipped | 0 | MATCHED | — |
| AT-11 | Ra trực toàn ngày, nguồn trực từ cuối tháng trước, lưu snapshot | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-11 | success · 2025-12: 1 (archive) · 2025-12: 1 | success · 2025-12: 1 (archive) · 2025-12: 1 | 2 | MATCHED | P16-14 |
| AT-12 | Ra trực chiều, xác nhận ca sáng, chỉnh tổng công | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-12 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | P16-14 |
| AT-13 | Giao ra trực với OT được duyệt, skip | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-13 | skipped | skipped | 0 | MATCHED | P16-14 |
| AT-14 | Nhiều đăng ký ra trực Approved cùng ngày, skip | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-14 | skipped | skipped | 0 | MATCHED | P16-14 |
| AT-15 | Công tác và thai sản thay loại phép theo ngày | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-15 | success · 2025-12: 0 | success · 2025-12: 0 | 1 | MATCHED | — |
| AT-16 | Công thức ngoài baseline parser, skip | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-16 | skipped | skipped | 0 | MATCHED | — |
| AT-17 | Bốn nhóm nghỉ vượt ba slot chi tiết, skip | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-17 | skipped | skipped | 0 | MATCHED | — |
| AT-18 | Hai ca cùng nhân viên và ngày, giữ hai chi tiết | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-18 | success · 2025-12: 2 | success · 2025-12: 2 | 1 | MATCHED | — |
| AT-19 | Thiếu assignment grade, skip | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-19 | skipped | skipped | 0 | MATCHED | — |
| AT-20 | Late raw log chỉ có hiệu lực khi chạy lại Workday · tính công lại | P1 | 1 raw logs đã seed · WD-20 | success · 2025-12: 0 (archive) · 2025-12: 1 | success · 2025-12: 0 (archive) · 2025-12: 1 | 2 | MATCHED | P16-03 |
| AT-21 | Nhân viên đã nghỉ trước kỳ, scope all loại | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-21 | Excluded | Excluded | 0 | MATCHED | — |
| AT-22 | Workday Manual còn hiệu lực và dòng deleted không tham gia | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-22 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | — |
| AT-23 | Phương thức tính công chưa hỗ trợ, skip | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-23 | skipped | skipped | 0 | MATCHED | — |
| AT-24 | Ra trực với Workday Manual, skip | P1 | Workday/nguồn nghiệp vụ tổng hợp · WD-24 | skipped | skipped | 0 | MATCHED | P16-14 |
| AT-25 | Ca bắt đầu nửa đêm, giờ vào/ra ngày giữ đến giây | P2 | Workday/nguồn nghiệp vụ tổng hợp · WD-25 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | — |
| AT-26 | Chuyển đơn vị và đổi grade giữa kỳ, bỏ lịch sử tương lai và đã lưu trữ | P1 | 4 raw logs đã seed · WD-26 | success · 2025-12: 2 | success · 2025-12: 2 | 1 | MATCHED | P16-09 |
| AT-27 | Nghỉ theo giờ và nhiều đăng ký tăng ca trong ngày có log đã phân tích | P1 | 2 raw logs đã seed · WD-27 | success · 2025-12: 0.9375 | success · 2025-12: 0.9375 | 1 | MATCHED | P16-08 |
| AT-28 | Trực đêm và ra trực buổi chiều, log ca sáng sinh Workday | P1 | 2 raw logs đã seed · WD-28 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | P16-14 |
| AT-29 | Nghỉ qua tháng, không có WorkHistory, dùng lịch cá nhân ở hai kỳ | P1 | 4 raw logs đã seed · WD-29 | success · 2025-12: 0 · 2026-01: 0 | success · 2025-12: 0 · 2026-01: 0 | 2 | MATCHED | P16-39 |
| AT-30 | Ngày lễ có log, nghỉ chưa duyệt và tăng ca được duyệt | P1 | 2 raw logs đã seed · WD-30 | success · 2025-12: 0 | success · 2025-12: 0 | 1 | MATCHED | P16-08 |
| AT-31 | Hồ sơ đã lưu trữ bị loại ở hai bước dù có log | P1 | 2 raw logs đã seed · WD-31 | Excluded | Excluded | 0 | MATCHED | — |
| AT-32 | Trạng thái hồ sơ Inactive khi vẫn thuộc khoảng làm việc và chưa lưu trữ | P1 | 2 raw logs đã seed · WD-32 | success · 2025-12: 1 | success · 2025-12: 1 | 1 | MATCHED | P16-38 |

## Các nhóm bằng chứng khác

| Test ID | Nghiệp vụ | Evidence | Kết quả | Hạng mục mở |
| --- | --- | --- | --- | --- |
| RES-01–23 | Lịch, shift, ngày hiệu lực và ngày qua tháng | ACTUAL_V1_V2_PARITY / UNIT_TEST standalone | 23/23 trên mỗi checkout | Tuần C# gốc và RedExpress NOT_TESTED |
| LOC-11/12 | Chuỗi Date/Time theo locale | ACTUAL_V1_V2_PARITY | MISMATCHED known adapter behavior | P16-08, lặp với MySQL approved |
| PER-01–06 | Gate, quyền, phục hồi, Manual, out-of-scope | MOCKED_INTEGRATION / ISOLATED_DATABASE_INTEGRATION | VERIFIED SQLite/HTTP fixture | Concurrency thực, kỳ khóa và policy lại công P16-03/04 |
| ING-01 | SQL Server identity/cursor/order và replay | SOURCE_REVIEW | BLOCKED | P16-02 |
| DB-01 | InnoDB lock, precision/cast và giờ runtime | SOURCE_REVIEW | BLOCKED | P16-04/05/08/26 |
| MAN-01 | Kỳ thực đã ẩn danh và chốt nghiệp vụ | MANUAL_BUSINESS_ACCEPTANCE | NOT_TESTED | Chờ bộ mẫu và người nghiệm thu |
