# Phase 1 — Kế hoạch chuyển đổi HRM V2

Mục tiêu là đưa phần nghiệp vụ đã xác minh lên Starter v1.0.0, giữ dữ liệu và kết quả chấm công, rồi đặc tả tiền lương. Các bước sau Phase 1 là đề xuất để duyệt. Trạng thái thực tế nằm ở [migration-progress.md](migration-progress.md).

Lộ trình được giao ở Phase 4.4 dùng các mốc 5 Organization, 6 Employee Management, 7 Employee Documents, 8 Contract Management, 10 Attendance và 13 Duty. Bảng bên dưới giữ thứ tự đề xuất lịch sử của Phase 1. Phạm vi phase hiện hành theo tiến độ và hồ sơ bàn giao. [Review Phase 4.4](phase-04-04-master-data-review.md)

Phạm vi hiện hành bổ sung **Phase 7.7 — Rewards & Disciplines** sau Phase 7 và trước Phase 8 — Contract Management. Chuyển cả hai module từ Phase 9 sang Phase 7.7. Phase 9 chỉ review và hoàn thiện các nghiệp vụ Employee Records thực sự còn thiếu. [Báo cáo Phase 7.7](phase-07-07-rewards-disciplines-review.md)

Phase 9 bàn giao **Phase 10 — Attendance Configuration** gồm Shifts, AttGradeTypes và AttGrades, cùng lookup/read tối thiểu LeaveTypes và Holidays. Tiến độ hiện hành tách lịch làm việc, phép/OT, trực, log/Workday, bảng công và đối soát theo Phase 11–16. WorkHistory writer, dữ liệu đối chứng và ingress log được chốt trước mốc mở ghi tương ứng. [Lộ trình Attendance](attendance-migration-plan.md) · [Readiness Phase 10](phase-10-readiness-review.md)

## Lộ trình và tiêu chí qua từng phase

| Phase | Phạm vi và thứ tự | Tiêu chí hoàn thành |
| --- | --- | --- |
| 0 — Repository | Xác nhận host path ba source, tag Starter, composer lock và baseline V2. | Có mốc commit, baseline sẵn sàng, không đổi dependency. |
| 1 — Source analysis | Kiểm kê module/màn hình, đối chiếu Core và schema, mapping UI/quyền, đặc tả từng module, nghiệp vụ và ca hồi quy hai bước công. | Review tài liệu, danh sách bằng chứng thiếu và các quyết định trước khi tiếp tục. Kết quả runtime được theo dõi riêng. |
| 2 — Chuẩn bị ứng dụng | Điều chỉnh nhận diện và cấu hình môi trường độc lập, chuẩn bị menu theo module khi mở. Giữ Auth/Authorization, hệ thống quyền, AppController và Common của Starter. | Xác minh base path, route login/logout, session/cookie/CSRF/cache/log tách app, bộ test Core giữ kết quả. Tài liệu cấu hình dùng giá trị mẫu. |
| 3 — Existing Database Reuse | 3.1–3.3 giữ bằng chứng schema và bộ Fresh để tham chiếu. 3.4 đối chiếu read-only `hrm`, cấu hình, Core, account và quyền. 3.5 đề xuất sửa theo bằng chứng và nghiệm thu trên test DB độc lập. | Metadata local và quyền đã xác nhận, lưu kết quả tương thích. Mọi code/SQL patch, backup/restore và mở ghi có phê duyệt. [Quyết định](database-reuse-decision.md) |
| 4 — Danh mục | Ethnics trước. Nghiệm thu CRUD mẫu với field thật, options, quyền, audit, partial PUT, 0/null và unique. Sau đó địa giới, cây tổ chức, Position → JobTitle, Graduation → Education và các danh mục nhân sự. Chuẩn bị lookup chỉ có ORM và AttGradeTypes nếu form Employees cần. | DemoCategories tiếp tục qua suite. Ethnics và từng danh mục qua checklist Starter, lỗi API đúng, consumer lookup giữ payload/scope đã duyệt. |
| 5 — Hồ sơ và hợp đồng | Employees form nhiều tab → Users–Employees và WorkHistories (theo nguồn đã chốt) → Contracts → AppendixContracts. Hồ sơ mở rộng và Rewards/Disciplines triển khai sau khi có Employees và lookup của từng nhóm. | Trường/địa chỉ/null/ảnh/tệp và quyền đã đối chiếu. Hợp đồng giữ lịch sử, cấp bậc và bất biến cha. Kiểm thấy quyền dữ liệu nhạy cảm, giao dịch cạnh tranh và luồng phục hồi. |
| 6 — Chấm công | LeaveTypes, OvertimeTypes, Holidays và nguồn lịch sử → Shifts/AttGradeTypes → AttGrades, Rosters/OrgRosters, LeaveDays/Overtimes → log đọc thử → Workdays → Attendances/AttendanceItems. Chuyển Duty workflow rồi tích hợp snapshot theo hai cờ. Chuyển API/CLI nối luồng tính. Chuẩn bị writer thiết bị riêng sau khi tìm thấy nguồn và duyệt. | Baseline giả lập của PHP cũ trùng kết quả V2 theo từng ngày, từng kỳ và từng cột đã chốt. Các sai khác có ca tái lập và quyết định nghiệp vụ. Kiểm preview, ghi, chạy lại, lỗi rollback, song song và quyền. |
| 7 — Hồi quy toàn hệ thống | HTTP, browser workflow, bảo mật/quyền row & field, kiểm tra tải, import/cutover thử trên DB riêng. | Kết quả PASS/FAIL/NOT TESTED theo ca và môi trường. Không còn chênh lệch công chưa xử lý, dữ liệu/quyền được chủ nghiệp vụ duyệt. |
| 8 — Tiền lương | Xây đặc tả kỳ lương, nguồn dữ liệu hợp đồng, dữ liệu công, phê duyệt/chốt và số liệu kiểm chứng đã duyệt. | Thiết kế và kết quả kiểm thử nghiệp vụ tiền lương có phê duyệt riêng. |
| 9 — Nghiệm thu triển khai | Đối soát cuối, backup/snapshot, diễn tập rollback và lịch cutover. Chốt mốc ngừng ghi, delta nếu được duyệt, quyền CLI/scheduler và quan sát sai lệch. | Duyệt triển khai, checklist phục hồi, cơ chế theo dõi log/tổng số liệu, bàn giao và chủ sở hữu vận hành. |

Phân tích các trường hợp pháp lý/số tiền của payroll nằm ngoài phạm vi tài liệu Phase 1. Thứ tự phía trên ưu tiên các bộ dữ liệu có consumer đã xác minh, nên có thể nạp danh mục dữ liệu trước một màn hình quản trị. Xem [phụ thuộc](module-dependencies.md) và [phương án database](database-comparison.md).

## Phạm vi dự kiến Phase 3.5

Sau khi người dùng review 3.4, xác minh local runtime và danh sách mã thiếu, chốt giữ liên kết Users–Employees và contract override. Ưu tiên chặn Demo khi thiếu bảng/mã và sửa chênh lệch Core đã tái hiện trên `hrm_v2_test`. Nghiệm thu các ca login, permission delegation, rollback, audit, giữ ID và quyền cũ. Nếu cần patch, duyệt ảnh hưởng lên V1/V2, backup và thử lặp trên test DB trước. Chốt ứng dụng ghi, cửa sổ cutover và phương án phục hồi. [Review Core](system-core-compatibility-review.md) · [Checklist](database-reuse-checklist.md)

## Áp dụng kiến trúc giao diện

Mỗi module quản lý có trang, routes, quyền, Controller/Policy, template, JS, đặc tả và ca kiểm riêng. Dùng tab cho dữ liệu của cùng một đối tượng. Danh mục đơn giản dùng Standard CRUD với một Bootstrap Modal chung cho thêm/sửa. Duyệt riêng cây tổ chức, Full-page Profile Employees, Master–Detail Contracts, lịch trực tháng và luồng Workday/Attendance. Chỉ mở thêm màn hình khi đã có nghiệp vụ và nguồn dữ liệu được xác nhận. [Quy chuẩn UI](../development/hrm-ui-standard.md) · [Kiểm kê](screen-inventory.md) · [Mapping màn hình](screen-mapping.md) · [Mapping quyền](permission-mapping.md)

Đợt Phase 1 mở rộng dừng ở review tài liệu. Các kết quả Foundation, database Core và Ethnics có từ các lượt trước được giữ trong tiến độ. Để tiếp tục, ưu tiên xác nhận DDL, quyền theo bản ghi/trường và fixture công. Sau review mới thực hiện những hạng mục tiếp theo đã được duyệt. [Tiến độ](migration-progress.md)

## Cách bảo toàn thuật toán

1. **Cố định baseline.** Trích bộ fixture giả lập nhỏ và lặp lại được từ hợp đồng mảng ở `AttendanceLegacy*` và Table/Service PHP cũ. Chốt `a762abf`, timezone, cấu hình/cờ, biểu thức, fixture DDL được duyệt và đầu ra. Tách kết quả baseline PHP khỏi bằng chứng tương đương C# và quy tắc HR được duyệt.
2. **So hai bước riêng.** Chụp Workdays gồm khóa nghiệp vụ, trạng thái, giờ vào/ra, phân loại, late/early/raw/rounded, giờ đêm/lễ và lý do bỏ qua. Chụp header/items gồm kỳ, work history, tất cả bucket, giờ công, `std_work_day/paid_work_day/real_work_day` và snapshot. Giữ phân biệt null, 0, field vắng, thứ tự có ý nghĩa và độ chính xác theo kiểu DB. Bỏ ID kỹ thuật sinh mới và thời điểm audit khỏi phép so số liệu, đối chiếu mapping và người ghi riêng.
3. **Di chuyển từng lớp.** Đầu tiên kiểm các class tính thuần trên dữ liệu đã cố định, tiếp đến mapping ORM/lưu, rồi Controller/CLI/JS. Giữ nguyên thuật toán trong PR chuyển nền. Mọi sửa hành vi tính công có bộ fixture riêng, diff đầu ra và phê duyệt nghiệp vụ.
4. **Đối soát nhiều kỳ.** Nghiệm thu trên dữ liệu thử gồm chu kỳ đủ và kỳ vắt tháng, tháng 2/năm nhuận, log ca cuối tháng, lịch xuất hiện theo ngày hiệu lực và các trường hợp ngày nghỉ. Với dữ liệu lịch sử được phép, so trước/sau trên bản sao thử, lưu chênh lệch theo nhân viên/ngày/kỳ/field và nguyên nhân. Xác định phiên bản chuẩn nếu PHP và C# khác.

### Ma trận hồi quy công tối thiểu

| Nhóm | Fixture đề xuất | Cần so |
| --- | --- | --- |
| Phương thức và kỳ | `InOut/NoInOut`, đổi grade trong kỳ, không có grade, kỳ công/phép/OT riêng, mốc bằng nhau/vắt tháng/31→28 hoặc 29. | Grade được chọn, mốc kỳ, chọn WorkHistory, mode preview và skip đúng lỗi. |
| Lịch và log | Off chặn fallback, Switch/Daily, thiếu ca ngày, hai tuần roster, lịch sử đổi đơn vị, ca ngày/đêm qua nửa đêm, đầu/cuối cửa log, một hoặc nhiều log, nhánh log không lịch. | Ca và ngày quy chiếu, first/last, Workday type, tách phần lễ/cuối tuần, log sang ngày tiếp theo. |
| Workday/Audit | `Machine/Manual`, dạng deleted 0/null, ngày vào làm/nghỉ việc, preview, chạy lặp, lỗi giữa batch và cạnh tranh ghi. | Bảo toàn Manual, preview không ghi, rollback từng nhân viên, không mất kết quả trước khi chạy thất bại. |
| Phép tự động và thời lượng | Full, hai nửa ca, MiddleShift cắt break. Cùng ngày vắng quẹt/công tác/ngày lễ/thai sản, remove_holiday, có lương/không lương, thai kỳ. | Đúng ưu tiên phép, phút/giờ và bucket. Đối chiếu null/0 và định dạng ngày. |
| OT và phép tổng hợp | Approved/Pending, timestamp cùng ngày khác giờ, bốn ô OT, giờ duyệt nhỏ/lớn hơn đăng ký, nhiều loại vượt bucket. | Mức cắt và thứ tự của ô, bucket tháng/ngày, gán đúng đơn. |
| Công thức | Addition/Subtraction, giờ trả null/0, giờ ca <=0, chuẩn tháng, night/minute rounding, công thức ngoài tập hỗ trợ. | Giá trị công thực, công hưởng lương, chuẩn, làm tròn và hành vi lỗi. |
| Trực/nghỉ bù | Cả hai cờ tắt, từng cờ bật, trực nguồn cuối tháng/nghỉ đầu tháng, rule thiếu hoặc nhiều rule, xung đột nghiệp vụ và hủy nguồn trước khi lưu. | Giữ base Workdays/Items, paid_work_day sau chênh, snapshot và rollback cùng transaction. |
| Tích hợp | HTTP preview/ghi theo quyền, CLI flags và exit code, All trên 100, limit explicit IDs, server paging, lịch sử soft delete và snapshot. | Quyền, header/status/payload, batch một phần, pagination tổng dòng và không tạo dữ liệu ngoài scope. |

Các ca Starter như 401/403/405/409/422, PUT partial, xóa mềm, 0/reset và escape HTML được thực hiện theo [checklist Starter](../development/starter-acceptance.md).

Bộ WD-01…WD-12 và AC-01…AC-15 bổ sung ca riêng cho hai giai đoạn, cùng các ca DU kiểm trực và snapshot. Dùng baseline PHP đã cố định, seed giả lập được duyệt và cùng timezone/cờ để đối chiếu. [Workday](../business/workday-analysis.md#hồi-quy-workday) · [Attendance](../business/attendance-calculation.md#hồi-quy-attendance) · [Duty](../business/duty-management.md#ca-kiểm)

## Rủi ro và quyết định cần xác nhận

| Ưu tiên | Điểm chưa rõ hoặc rủi ro | Cần ai hoặc bằng chứng gì | Chặn |
| --- | --- | --- | --- |
| Cao | Có snapshot DDL 78 bảng, host hiệu lực chưa xác nhận local và schema runtime có thể lệch snapshot. | Xác minh endpoint XAMPP, metadata chỉ đọc, ID, account/mã quyền và contract override. Đối chiếu thêm fixture trên test DB độc lập. | Kết thúc kiểm runtime Phase 3.4 và mở ghi. |
| Cao | Chưa thấy nguồn nhập AttendanceLogs, lịch chạy, danh tính máy, timezone, khóa dedup hoặc watermark. | Chủ tích hợp cung cấp repo/command/service hoặc runbook, mapping thẻ/nhân viên/thiết bị, định dạng và bộ log mẫu giả lập, quy ước replay. | Chuyển writer và bật đồng bộ. |
| Cao | PHP là port từng phần từ C#, tuần ISO là mặc định, parser hỗ trợ tập số học, có comment cũ lệch implementation. | Chủ nghiệp vụ cung cấp mã/hợp đồng C# được phép, tập công thức, case biên và số liệu chuẩn đã duyệt. | Kết luận parity C# và nghiệm thu công. |
| Cao | WorkHistory thay đổi tổ chức/grade ảnh hưởng roster. Nguồn tạo và quy tắc cùng ngày chưa rõ. | Chủ nghiệp vụ xác nhận nguồn nhập/ghi, quan hệ hồ sơ hiện tại và lịch sử, phân giải trùng ngày và vai trò thao tác. | Contracts options, roster fallback và số liệu công. |
| Cao | Phạm vi theo tổ chức/cá nhân và quyền xem lương, PII, tài khoản ngân hàng, logs, tải tệp và toàn công ty chưa chốt. | Ma trận quyền theo action/row/field, gồm lookup, CLI, self-service và tài khoản admin. | Mở quyền/menu/route và nhập tài khoản. |
| Cao | LeaveDays/Overtimes nhận status/giờ duyệt qua CRUD, chưa có workflow riêng. Chưa có quy tắc khóa/chốt bảng công đã xác nhận. | HR xác nhận trạng thái được phép, người duyệt, chồng đơn, sửa sau duyệt, bảo toàn nhập tay và tính bù. | Chốt use case ghi và chạy lại. |
| Cao | Sửa/xóa/tính lại đồng thời có thể lệch snapshot, thay Workdays hoặc tạo phụ lục sau khi cha mất hiệu lực. | Chốt chính sách cạnh tranh và các ca test 2 worker, rollback, repeat-run. Bảo toàn các transaction và khóa hiện có đã kiểm thử. | Ghi trên dữ liệu thực. |
| Trung bình | Hai lookup theo cha Contracts thiếu mapping trong OptionService. Alias/bảng lookup có thể thiếu. Endpoint tổng skip Authorization. | Chốt allowlist theo consumer, schema và lỗi khi thiếu nguồn, parent filter, quyền record scope và nhu cầu tương thích route cũ. | Form Contracts và lookup dùng chung. |
| Trung bình | Quy ước soft delete/audit/duplicate khác giữa CRUD và chấm công. | Chốt delete theo lịch sử, mã được tái sử dụng hay giữ, quy tắc 0/null và dữ liệu đã xóa. | DDL và chuẩn hóa finder. |
| Trung bình | Trực/nghỉ bù có hai cờ opt-in, snapshot và tác động số công. | Chốt lịch/cách quy đổi, ai duyệt, kết quả khi đã hạch toán, thời điểm bật mỗi cờ. | Bật chức năng trực trong tính công. |
| Trung bình | Rewards/Disciplines giữ tệp. Hình ảnh Employees có nhánh xem trước. Quy trình hồ sơ phụ chỉ mới có source. | Xác định nơi lưu, cách đối soát tệp/ảnh, giới hạn dữ liệu, danh mục nguồn và quyền truy cập. | Cutover hồ sơ liên quan. |
| Trung bình | Quy mô dữ liệu/log chưa đo. List chấm công có server paging, batch All có thể kéo dài. | Đo trên DB test được duyệt và chốt SLA dữ liệu/độ trễ, batch log và cơ chế vận hành. | Nghiệm thu hiệu năng và lộ trình vận hành. |

Hồ sơ bước tiếp theo cần ưu tiên xác minh schema runtime, mẫu công đã xác nhận và tài liệu tích hợp thiết bị. Tài liệu migration từng module phải ghi phạm vi, contract dữ liệu, quyền, điều kiện nghiệm thu và mọi khác biệt đã được duyệt.
