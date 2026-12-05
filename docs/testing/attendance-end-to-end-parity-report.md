# Phase 16.6 — Attendance end-to-end parity report

Hai tiến trình PHP đọc V1 a762abf và V2 968a72d, chạy với framework test V2 và hai SQLite :memory: độc lập. Đây là actual PHP execution trong phạm vi fixture, gồm cả lưu và đọc lại. Cùng schema thu gọn, cùng seed, timezone Asia/Ho_Chi_Minh và ISO DATE/TIME. V1 adapter bỏ FOR UPDATE riêng cho SQLite.

## Độ phủ và số liệu

| Bộ | Ca so | Khớp | Sai lệch | Records đối soát | Field comparisons |
| --- | --- | --- | --- | --- | --- |
| WD-ISO · selected logs và Workdays lưu | 25 | 25 | 0 | 621 | 14931 |
| AT-ISO · persisted header/item/snapshot | 25 | 25 | 0 | 46 | 2178 |
| E2E-ISO · 25 ca duy trì + 7 ca mới | 32 | 32 | 0 | 398 | 13361 |
| Resolver PHP · exact expected shift/time | 23 | 23 | 0 | So outputs per case | Không cộng vào record count |
| Attendance locale · covered 25 | 25 | 23 | 2 | Tách khỏi ISO | Không cộng vào record count |

Tổng 1065 record observations và 30470 so sánh field trong bảng ISO, bằng 871 dòng quan sát đầu ra (23620 field) và 194 dòng seed E2E. Một dòng có thể xuất hiện ở các snapshot trước/sau ghi hoặc trong golden chạy lại, vì vậy tổng trên là số lần quan sát, không phải số bản ghi duy nhất. 32 ca Attendance trong E2E bao gồm 7 mới, 25 đã port. Roster và Workday đóng các nhánh riêng. MySQL, SQL Server, C# và nghiệp vụ thật có coverage riêng ở matrix.

| Dataset | Stage | Table | Rows | Fields | Mismatches |
| --- | --- | --- | --- | --- | --- |
| WD-ISO | selected_logs | attendance_logs | 27 | 81 | 0 |
| WD-ISO | persisted | workdays | 594 | 14850 | 0 |
| AT-ISO | persisted | attendances | 18 | 1008 | 0 |
| AT-ISO | persisted | attendance_items | 26 | 1144 | 0 |
| AT-ISO | persisted | duty_daily_adjustments | 2 | 26 | 0 |
| E2E-ISO | before_attendance | workdays | 39 | 1053 | 0 |
| E2E-ISO | after_replay | workdays | 40 | 1080 | 0 |
| E2E-ISO | before_save | attendances | 25 | 519 | 0 |
| E2E-ISO | before_save | attendance_items | 34 | 875 | 0 |
| E2E-ISO | before_save | duty_daily_adjustments | 4 | 49 | 0 |
| E2E-ISO | persisted | attendances | 25 | 1400 | 0 |
| E2E-ISO | persisted | attendance_items | 34 | 1496 | 0 |
| E2E-ISO | persisted | duty_daily_adjustments | 3 | 39 | 0 |

## Khóa đối chiếu và xuất trace

Cặp Workday dùng employee, work_date đến giây, shift, status và cờ archive, giữ các ca khác nhau trong cùng ngày. Attendance header dùng employee và tháng, giữ active/archive. Item dùng khóa header tương ứng cùng attendance_date, shift và trạng thái. Source duty dùng duty_rest_id, employee và work_date. Nếu nhóm khóa trùng, giữ thứ tự xuất hiện trong fixture. ID vật lý và link được so như các field riêng. Audit actor và flags được so. created/modified/calculated_at do đồng hồ của lần chạy sinh được bỏ ở snapshot. Không áp tolerance.

Trace theo record chứa dataset, bảng, stage, Employee ID tổng hợp, ngày/kỳ, khóa, field, giá trị độc lập V1/V2 và delta. Có thể mở [field-comparison.json](../../tmp/phase-16-06/field-comparison.json), [V1 trace](../../tmp/phase-16-06/acceptance-v1.json) và [V2 trace](../../tmp/phase-16-06/acceptance-v2.json) trong workspace hiện tại. Tệp tmp sinh từ fixture và được ignore.

V1/V2 JSON ISO trùng ở cả ba bộ. SHA-256 theo file UTF-8 của workspace: WD `4635fc1424dace57532885aad16dc5bdd3f8d099d7c608e9055bc2de3e4243ba`, AT `a33f6ba1f0b060777998f436834d1a179d333de6e67a2a1306704651fd24b128`, E2E `4c81457350d9e50598a55d0562f9d4d3094bdf69250e7a768c2971a39446f550`.

## Sai lệch locale đã biết

| Ca | V1 preview | V2 preview | V1 ghi | V2 ghi |
| --- | --- | --- | --- | --- |
| 11 | success | success | skipped | success |
| 12 | skipped | success | skipped | success |

DATATYPE_DIFFERENCE đã biết từ Phase 15.11. AT-12 V1 không chuyển TIME AM/PM tương đương ISO nên skip preview/lưu. AT-11 DATE locale ở V1 làm save guard nhận dữ liệu stale, V2 chuẩn hóa object Cake Date/Time trước khi so. Các ca này khớp ở ISO. Không đổi công thức hoặc bẻ kỳ vọng. 25/25 ISO ban đầu giữ nguyên JSON sau khi thêm chế độ acceptance.

[Matrix](attendance-business-acceptance-matrix.md) · [Findings](attendance-business-acceptance-findings.md) · [Harness](../../tests/smoke/attendance-v1-parity.php).

## Phạm vi trace nguồn log

Workday Golden đối chiếu kết quả lọc employee, time_log và log_type, gồm các lượt cùng giây. Trace seed E2E có machine_no để xác nhận input tương đương, chưa kiểm key nguồn và dedup của importer SQL Server. Cả hai bộ kiểm giá trị cửa sổ và lượt được chọn qua Workday IN/OUT. Không có trace runtime chứa dữ liệu thật.
