# Kế hoạch kiểm thử đối soát Attendance V1/V2

Phase 9 định nghĩa fixture và kỳ vọng từ source. Các mục đầu ra chi tiết V1 được đánh dấu `NOT_TESTED` cho tới khi thu golden trên datasource thử riêng đã duyệt. Dùng SQLite và bản ghi giả cho validator và kiểm hàm thuần. Kiểm giao dịch, timezone database, kiểu DECIMAL, khóa và tính lặp lại dùng MySQL/MariaDB test riêng đã xác minh. Giữ hai bước Workday và Attendance tách biệt.

## Cách thu và so sánh

1. Mỗi fixture có mã, tháng, timezone app/source, đầu vào công thức, setting, cờ Duty, mốc ngày và ID giả ổn định giữa hai bản. Tạo snapshots cho Employees, WorkHistories, Shifts, grades, lịch và dữ liệu nghiệp vụ đúng ngày. Log và hồ sơ đều giả lập.
2. Khi tới phase triển khai, lấy đầu ra từ cùng build PHP V1 được chốt trên datasource độc lập. Chụp response preview và các hàng output đúng phạm vi fixture khi đã được phép ghi. Ghi rõ commit/phiên bản, timezone, row counts và cờ xóa trước/sau. Phân biệt CLI mặc định ghi với web preview mặc định.
3. So Workdays theo Employee/ngày/ca và số bản ghi, Attendance theo Employee/tháng và chi tiết ngày/ca. Giữ cờ xóa và Audit đủ để so vòng đời. Chuẩn hóa ID tự tăng qua map của fixture, chuẩn hóa chuỗi DATETIME theo timezone đã chốt. Đối chiếu DECIMAL theo scale lưu và các payload số thực theo biểu diễn source đã chốt, giữ khác biệt `0`, NULL và field vắng. Ghi sai lệch theo cột, stage, fixture và nguyên nhân.
4. So phản hồi success/skipped/error, số object/chunk, idempotency, rollback một Employee và không ảnh hưởng Employee tiếp theo, giữ Manual và ghi chú khi Attendance thay một header từng sửa tay. Nếu V1 tạo nhiều dòng đồng key, kiểm số dòng và thứ tự truy vấn. Với tie chưa có quy tắc, ghi kết quả V1 quan sát được trên fixture, không tự chọn expected theo ID.
5. Pipeline đối soát chặn mở ghi nếu còn sai lệch chưa duyệt. Giữ baseline PHP V1 riêng với tương đương C# nếu sau này nhận được source/golden .NET. Dữ liệu rời workspace chỉ gồm fixture giả và thống kê đã được duyệt.

## Ca tối thiểu theo nguồn

| ID & mốc | Input synthetic | Kỳ vọng có căn cứ và trường cần so |
| --- | --- | --- |
| CFG-01 · 10 | Ca ngày, qua nửa đêm, start=end, thiếu break và break qua ngày | End <= start dời ngày, thiếu break đặt hai mốc giữa ca. So sáu mốc resolver; lỗi thiếu start/end. |
| CFG-02 · 10 | Kỳ công toàn tháng và vắt tháng, ngày 31 trong tháng 28/29/30, phép/OT có một mốc rỗng và cùng hai mốc | Cặp phép/OT riêng cần cả hai mốc dương. So giới hạn kỳ qua `AttendanceLegacyPeriod`, clamp, biên 23:59:59, ngày bằng nhau. |
| CFG-03 · 10 | Nhân viên có grade từ hôm trước, đúng 00:00, sau 00:00, tương lai, đã xóa và các loại thiếu | So grade theo từng ngày và đầu/cuối kỳ. Tách trường hợp nhân viên hoàn toàn không có tập grade và ngày không có kiểu phù hợp. |
| RST-01 · 11 | Kết hợp Off/Switch/Daily, lịch cá nhân có hiệu lực nhưng thiếu ca, hết lịch cá nhân và có OrgRoster | Off rỗng, ưu tiên Switch/Daily, lịch cá nhân thiếu ca giữ rỗng. Khi vắng lịch cá nhân, so ID đơn vị lịch sử và ca lẻ/chẵn. |
| RST-02 · 11 | Employees đang ở B, hai lịch sử A/B đổi lúc 13:30, WorkHistory tương lai/hết hạn/trùng hiệu lực | Roster vẫn A ở ngày đổi và B đầu ngày sau. Đo đường chọn đến cuối kỳ Attendance và expiry của Duty riêng. Tie chờ output V1 đã thu. |
| LE-01 · 12/14 | Holiday nửa đêm và sai giờ, nghỉ full/nửa/giữa ca, kiểu phép remove_holiday, Approved/Pending | Chỉ record lễ ở 00:00 được nạp. Đối chiếu ca phép, giờ bị trừ, day type, loại phép và raw/round từ source. |
| OT-01 · 12/15 | Bốn slot OT, OT ở mốc WorkDate khác giờ, Approved/Pending, lệch kỳ | Chỉ Approved và match WorkDate chính xác khi engine ghép với Workday. So bucket theo ID, giờ, OT period và overflow giới hạn cột. |
| DU-01 · 13–15 | Trực/ra trực Approved và Draft, mask và cờ duty analysis/credit bật độc lập | Cờ analysis chỉ ảnh hưởng thống kê, so payload thiếu/có metadata. Cờ credit mới ảnh hưởng Adjustment và công hưởng, recheck Approved và tính lặp. |
| WD-01 · 14 | Shift có log ở hai biên, 0/1/nhiều log, một log đúng midpoint/loại Out, log trùng | So IN/OUT và root, data_type, giờ làm. Giữ thứ tự V1 và phát hiện log trùng; chưa áp policy de-dup khi chưa có nguồn. |
| WD-02 · 14 | Ca đêm vắt tháng, log ngày đầu tháng kế tiếp, lễ qua ngày | So cửa log và giờ thường/đêm/lễ. Workday lấy log thêm một ngày sau tháng; so cả breakdown. |
| WD-03 · 14 | NoInOut, phép, công tác/thai sản, thai kỳ Late/Early/ShiftLateEarly, WDeposit | So mốc gán theo ca, giữ raw/root trước lấp và các trường được gán theo nhánh. Không tự gán hiện tại khi field nullable. |
| WD-04 · 14 | Không có roster, không log hoặc log đủ một ca, hai ca đồng hạng | V1 tạo dòng Weekend/Holiday. So phát hiện ca từ log và skipped khi đồng hạng theo tolerance source. |
| WD-05 · 14 | Ngày vào/ra, Employee status, cờ xóa 0/NULL/1, Manual, chạy lại, lỗi giữa lô | Bắt đầu từ ngày vào, bỏ từ ngày nghỉ. Manual giữ nguyên; thay Machine trong phạm vi tháng. So kết quả sau rollback và chunk 100/101. |
| AT-01 · 15 | Có Workdays, không Workday trong InOut hoặc NoInOut, có một phần Workdays | Chỉ NoInOut hoàn toàn thiếu mới dựng tạm. So skipped, công chuẩn/thực/hưởng và header WorkHistory cuối kỳ. |
| AT-02 · 15 | Nhiều loại phép/OT, công thức hợp lệ/lỗi, phút trễ sớm, giờ đêm/lễ, đồng hồ 0 và NULL | So output từng cột của header/detail, loại/trình tự bucket và precision. Parse/lỗi giữ behavior PHP V1. |
| AT-03 · 15–16 | Chạy lại, header từng chỉnh tay, dữ liệu đã xóa, lỗi lưu detail, hai writer cùng Employee/tháng | Source thay header/detail cũ trong transaction dưới row lock. So rollback, tác động tới chỉnh tay, approve lại Duty khi bật. |
| SYNC-01 · 14/16 | Nguồn log synthetic, bản ghi đến trễ, thẻ đổi chủ, retry sau lỗi, hai writer | **BLOCKED expected nghiệp vụ** cho tới khi có hợp đồng importer, cursor và khóa de-dup nguồn. Đối soát theo số lượng và loại lỗi, tránh dùng dữ liệu thật. |

[Giờ ca và lịch](../../../hrm/src/Service/AttendanceLegacyRoster.php#L22) · [Kỳ](../../../hrm/src/Service/AttendanceLegacyPeriod.php#L13) · [Grade](../../../hrm/src/Service/AttendanceLegacyGrade.php#L14) · [Luồng Workday](../business/workday-analysis.md) · [Luồng Attendance](../business/attendance-calculation.md) · [Trực](../business/duty-management.md)


## Fixture Phase 11

- `tests/TestCase/Controller/RosterManagementTest.php` chạy routes, middleware và controller với SQLite trong bộ nhớ. Kiểm CRUD, quyền, mốc DATETIME, chồng lấn và trùng khóa, cây đơn vị chọn đơn, 7/14 ô ca, dữ liệu lịch sử, lỗi ghi và kiểm xóa Shift đang dùng.
- `php tests/smoke/roster-v1-parity.php ../hrm` nạp class PHP V1 với đầu vào tổng hợp. Các ca gồm Off/Switch/Daily, ca thiếu, biên inclusive, WorkHistory chuyển đơn vị và hiệu lực tương lai, đơn vị cha, mốc trùng, ISO giao năm và ca qua tháng.
- Ca runtime MySQL/MariaDB, kết quả Workday/Attendance và quy ước tuần C# giữ `NOT_TESTED`. [Báo cáo Phase 11](../migration/phase-11-roster-management-review.md)


## Fixture Phase 12

- `LeaveOvertimeManagementTest` dùng SQLite trong bộ nhớ. Kiểm ngày bắt đầu nghỉ và ngày công OT, phép qua ngày, OT nửa đêm, decimal, trạng thái, quyền CRUD và giữ lịch sử. Browser chạy trên HTML render từ CakePHP và API giả lập.
- Khi thu golden runner, thử Approved/Pending, hai nửa ca, MiddleShift giao break, loại nghỉ có lương, remove_holiday, nhiều đơn cùng ngày công, lệch giây, giờ duyệt thấp/hơn đăng ký và dữ liệu đã xóa. Expected theo từng consumer. [Mapping](../business/leave-overtime-attendance-dependencies.md)


## Phase 13 — Fixture Duty

IntegrationTestTrait với SQLite trong bộ nhớ kiểm policy và scope lịch sử, mask, thời điểm 00:00, audit, quyền CRUD/workflow, giữ field và transaction duyệt/gợi ý. Browser kiểm các màn hình V2 và cây chính sách Modal. Các golden Workday/Attendance dùng approved sources, nghỉ lễ, overlap, ca giao tháng và hai cờ độc lập vẫn chờ các phase runner. [Mapping Duty](../business/duty-attendance-dependencies.md)

## Phase 14 — Workday và raw log

[Golden dataset WD-01…WD-25](workday-analysis-test-cases.md) được chạy qua PHP V1 và V2 trên hai SQLite in-memory. Đối chiếu raw selection, summary và từng kết quả Workday. [Parity](workday-analysis-parity-report.md) · [Hiệu năng](workday-analysis-performance-report.md)

PHPUnit dùng datasource được cấu hình trực tiếp trong fixture, không nạp runtime. Test thêm route/menu quyền, dữ liệu 0/NULL, vòng đời, cửa truy vấn, ghi cô lập, lỗi insert, rollback một nhân viên, chạy lại và cờ trực. Chỉ tiêu MySQL, C# / cấu hình RedExpress, runtime khóa chéo tiến trình và sync còn mở. Attendance Calculation sẽ tiêu thụ fixture này và thêm kỳ grade, OT đã duyệt, snapshot và các ca tổng hợp Workdays riêng. [Readiness 15](../migration/phase-15-readiness-review.md)

## Phase 15 — calculate, persistence và Duty

Thêm coverage engine theo kỳ công, so đúng raw/round, trả công, bucket giờ, nguồn Approved và snapshot. Test tính lại dùng Workdays đã lưu hoặc đi qua cả workflow Workday bằng fixture, kiểm giữ dữ liệu ngoài kỳ/phạm vi. Cạnh tranh MySQL và nguồn thiết bị tách khỏi kết quả SQLite. [Test cases](attendance-calculation-test-cases.md) · [Parity](attendance-calculation-parity-report.md) · [Concurrency](attendance-calculation-concurrency-report.md)

## Phase 16.6 — Nghiệm thu thực thi

Scope synthetic gồm Workday 25 ca, Attendance 32 ca ISO và resolver 23 ca mỗi checkout. 7 ca bổ sung kiểm lifecycle/grade history/leave/OT/rest hai kỳ. 248 PHPUnit và 2.919 assertions. Runtime data, SQL Server, InnoDB concurrent writes và bảng chốt thủ công chờ approved target và business decisions. [Acceptance matrix](attendance-business-acceptance-matrix.md).
