# Backlog kỹ thuật HRM V2

| Nguồn | Mức ảnh hưởng | Hạng mục | Mốc xem lại | Trạng thái |
| --- | --- | --- | --- | --- |
| Phase 13 | Duty runtime | Kiểm quyền catalog và hai workflow, MySQL/MariaDB TIME/DECIMAL, khôi phục theo UNIQUE và khóa đồng thời giữa V1/V2 trên datasource test đã duyệt. | Trước khi mở ghi runtime | NOT_TESTED |
| Phase 13 | Quy chiếu phê duyệt | V1 ghi Users.id vào approved_by dù chú thích lịch sử có thể chỉ nhân viên. Xác nhận nguồn cũ, tie WorkHistory/AttGrade, kỳ khóa và trường hợp ra trực xung đột. | Trước khi dùng nguồn để tính lại kỳ công | NEEDS_BUSINESS_CONFIRMATION |
| Phase 13 | Nguồn log | Xác minh thiết bị, writer import, dedup và scheduler. Giữ hai cờ Duty độc lập và false khi chuẩn bị runner. | Readiness Phase 14 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 12 | Kỳ công đã chốt | Xác nhận quyền sửa sau duyệt, quy tắc khóa kỳ và xử lý phép hoặc OT chồng nhau. Xác nhận công thức, consumer và dư phép độc lập. | Trước khi bật runner tính lại | NEEDS_BUSINESS_CONFIRMATION |
| Phase 12 | Nghiệm thu runtime | Kiểm tám mã quyền, engine MySQL/MariaDB, DATETIME/DECIMAL và cập nhật đồng thời trên datasource test đã duyệt. | Trước khi mở thao tác ghi trên môi trường sử dụng | NOT_TESTED |
| Phase 11.9 | Popup cây trong Modal | Tọa độ popup lệch và bị cắt do jqx dùng tọa độ trang trong phần tử con. Đã sửa vị trí, vòng đời và reset Common. | Nghiệm thu trên trình duyệt sử dụng HRM V2 thực tế | READY_FOR_MANUAL_ACCEPTANCE |
| Phase 11 | Nghiệm thu runtime | Xác nhận schema và tám quyền trên đích được duyệt. Kiểm lưu, xóa và cạnh tranh giữa roster, Shift và OrgStructure trên MySQL/MariaDB test độc lập. | Trước khi mở ghi `hrm` | NOT_TESTED |
| Phase 11 | Lịch hồi tố và dữ liệu lịch sử | Chốt trạng thái văn bản, quy ước tuần C#, tie dữ liệu cũ, ca lưu trữ và chính sách sửa/khóa kỳ khi chạy tính lại. | Trước khi bật Workday/Attendance runtime | NEEDS_BUSINESS_CONFIRMATION |
| Phase 11 | Ghi catalog quyền | Patch dự phòng khi xác minh thiếu mã quyền. Chuẩn bị backup và phê duyệt môi trường trước khi ghi. | Khi có kết quả metadata runtime | NEEDS_APPROVAL |
| Phase 10 | Nghiệm thu runtime | Đối chiếu schema, dữ liệu giờ ca, 16 mã quyền và khóa ghi/cạnh tranh trên MySQL/MariaDB test độc lập. | Phase 10 theo môi trường đã xác minh | NOT_TESTED |
| Phase 10 | Bảo toàn kỳ cũ | Type/ca/loại nghỉ đọc cấu hình hiện tại trong engine V1, không có versioning đã xác minh. Chốt điều kiện sửa, chốt kỳ và kiểm tính lại. | Trước mở Workday/Attendance runtime | NEEDS_BUSINESS_CONFIRMATION |
| Phase 10 | Tham chiếu lịch sử | `canSoftDelete` V1 kiểm AttGrades cho type; Shifts kiểm type/lịch/Workdays. Tham chiếu type từ hồ sơ/công tác và shift từ chi tiết công/nguồn khác cần đặc tả chặn riêng nếu yêu cầu. | Trước khi duyệt ghi cấu hình dùng chung | NEEDS_APPROVAL |
| Phase 10 | Chất lượng dữ liệu | V1 đã có dữ liệu hệ số, mốc giờ và công thức. Xác minh giá trị đang dùng trước khi đặt giới hạn nghiệp vụ mới ngoài kiểu/scale và các rule đã chốt. | Nghiệm thu cấu hình và đối soát V1 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 9 | Toàn vẹn dữ liệu | Xác minh metadata local và chạy thống kê orphan, lifecycle, lịch sử, mã quyền/currency. Host cấu hình hiện ngoài loopback. | Nghiệm thu trên môi trường được duyệt | NOT_TESTED |
| Phase 9 | Rủi ro sai số công | Chốt WorkHistories writer, giờ trùng, expiry và dữ liệu nhập trước khi mở roster fallback/tính công runtime. | Phase 11/14/15 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 9 | Rủi ro mất hiệu chỉnh | V1 tính lại soft-delete cả header đã chỉnh tay cùng Employee và tháng. Xác nhận quy tắc kỳ mở, tính lại và bảo toàn thay đổi. | Phase 15 trước khi mở ghi | NEEDS_BUSINESS_CONFIRMATION |
| Phase 9 | Đồng bộ và cạnh tranh | Thiếu contract importer, scheduler, map thẻ, cursor/de-dup. Chốt một bên ghi. Kiểm phân tích Workday cạnh tranh và giữ Manual trước khi bật. | Phase 14/16 | BLOCKED ingress, NOT_TESTED cạnh tranh |
| Phase 9 | Hợp đồng API | Trường duty_analysis_enabled trong payload Workday được gán trước khi result khởi tạo lại. Thu baseline V1 để chốt phản hồi khi port. | Phase 14 | NOT_TESTED |
| Phase 9 | Bảo mật khi port | Hai action tính/phân tích V1 trả thẳng exception message ra JSON. Kiểm phân loại lỗi công khai và xử lý lỗi nội bộ bằng envelope V2 trước khi mở route. | Phase 14/15 | OPEN |
| Phase 9 | Giao diện | Một số grid danh mục cũ để cột thao tác sau dữ liệu, ví dụ RewardTypes. Chỉnh khi nghiệm thu có yêu cầu và tránh refactor hàng loạt. | Khi có feedback tương ứng | OPEN |
| Phase 6.10 | Nghiệm thu | Đi lại Employees trên browser/role thật, thiết bị và độ rộng màn hình tuần hoàn. So sánh lookup, null ngày và thao tác hồ sơ trên datasource test độc lập. | Phase 16, hoặc sớm hơn nếu phát sinh feedback chặn sử dụng | NOT_TESTED trên runtime |
| Phase 6.10 | Giao diện | Review chữ hiển thị khi chọn các danh mục Employees. jqxDropDownList dùng chữ ký `selectionRenderer(element, index, label, value)`. Các module Phase 7 đã dùng chữ ký này. | Phase 16 | OPEN |
| Phase 6.10 | Tích hợp | Địa chỉ hai cấp cần schema và mapping đã xác nhận. | Phase 16, hoặc sớm hơn nếu có schema và môi trường | BLOCKED |
| Phase 6.10 | Toàn vẹn dữ liệu | Nguồn ghi WorkHistories, thời điểm hiệu lực, quyền và quy tắc kỳ đã chốt. | Trước khi mở writer liên quan; Phase 8 chỉ nối tham chiếu đọc | NEEDS_BUSINESS_CONFIRMATION |
| Phase 7 | Nghiệm thu | Kiểm bốn màn hình trên runtime, các role thực, dữ liệu nhiều trang và cơ chế khóa đồng thời MySQL/MariaDB trên DB test độc lập. | Phase 16 và đợt nghiệm thu Phase 7 | NOT_TESTED trên runtime |
| Phase 7 | Bảo mật | Xác minh vai trò được cấp quyền xem chi tiết ngân hàng và review scope theo Employee nếu chính sách triển khai yêu cầu. | Trước khi cấp quyền trên môi trường dùng chung | OPEN |
| Phase 7 | Bảo mật và nghiệp vụ | Xác minh storage và quyền tài liệu, luồng upload/file V1, xử lý xóa file và dữ liệu lịch sử trước khi mở attachment. | Khi đặc tả nghiệp vụ file được duyệt | NEEDS_BUSINESS_CONFIRMATION |
| Phase 7 | Nghiệp vụ | Cảnh báo hết hạn chứng chỉ và quy tắc tài khoản nhận lương. | Khi có yêu cầu nghiệp vụ, Payroll theo kế hoạch | FUTURE_MODULE |
| Phase 8 | Runtime | Kiểm endpoint local và metadata, đối chiếu tám mã quyền theo role, thử luồng ghi và khóa số hợp đồng/tạo phụ lục đồng thời xóa cha trên MySQL/MariaDB test riêng. | Nghiệm thu Phase 8 | NOT_TESTED trên runtime |
| Phase 8.9 | Dữ liệu | C03_Currency đã đối chiếu. Cần số liệu runtime và bảng nối GUID nguồn sang ID tiền tệ lịch sử trước khi nạp dữ liệu. | Nghiệm thu Phase 8.9 | NEEDS_APPROVAL |
| Phase 8 | Nghiệp vụ | Chốt trạng thái/điều khoản hiệu lực theo kỳ, nhiều phụ lục, chuẩn parse VARCHAR tiền và đơn vị hệ số/phụ cấp. | Payroll Phase 17 | NEEDS_BUSINESS_CONFIRMATION |
| Phase 8 | Tệp | Xác minh nguồn tham chiếu tệp, kho lưu trữ và quyền truy cập nếu có nghiệp vụ tải tệp hợp đồng. | Trước khi đặc tả luồng tệp hợp đồng | NEEDS_BUSINESS_CONFIRMATION |

## Bổ sung Phase 14

| Mục | Trạng thái và bằng chứng cần có |
| --- | --- |
| Ingress SQL Server | BLOCKED. Thiếu nguồn thực thi, key nguồn/thiết bị, cursor, task đã bỏ bí mật, đồng bộ replay và lock cross-host. Đọc task không lấy được metadata. |
| Workday runtime | NEEDS_APPROVAL cho MySQL test độc lập và kế hoạch một writer, backup/cutover. Endpoint hiệu lực hiện không loopback. Bộ dữ liệu tổng hợp đã kiểm rollback và re-entry. |
| Chu kỳ và tie lịch sử | NEEDS_BUSINESS_CONFIRMATION cho tuần C#, RedExpress, bản ghi cùng effective timestamp, ca trùng ngày nghỉ và policy chốt/ghi Manual. Giữ PHP V1 trên các ca hiện tại. |
| Kỳ qua biên | LEGACY_BEHAVIOR. Log tháng trước bị cắt cả khi cửa ca đầu tháng có đệm; kỳ sau chỉ lấy ngày đầu. Xác minh dữ liệu thực trước khi đề xuất cửa truy vấn khác. |
| Data scope | Chưa có mapping tổ chức theo tài khoản từ tác vụ V1. Dùng quyền toàn cục đã xác minh, bộ lọc hiện tại không thay ACL. Vai trò live NOT_TESTED. |
| Phản hồi duty | VERIFIED fixture. `duty_analysis_enabled` không có trong payload cuối của V1. Night dates giữ định dạng Date của engine PHP theo locale. |

[Review Phase 14](phase-14-workday-analysis-review.md) · [Đối soát](../testing/workday-analysis-parity-report.md)

## Phase 15

| Mục | Trạng thái |
| --- | --- |
| Runtime và tính lại | NEEDS_APPROVAL. Test MySQL cô lập, one writer, backup và quyết định scope thay thế. `attendanceWriteEnabled` và `attendanceReplaceEnabled` mặc định false. |
| Header không có provenance/khóa kỳ | NEEDS_BUSINESS_CONFIRMATION. Công chuẩn/thực/hưởng có thể sửa tay mà không để lại mã/note. Cần quy trình xác nhận bảng đã chỉnh/chốt trước cấp quyền replace. |
| Date trong Duty V1 PHP | FRAMEWORK_ADAPTATION. Trường DATE từ ORM có thể convert locale khi cast string. Giữ ISO DATE tại adapter V2 để so sánh cùng schema, không đổi công thức. |
| Cấu hình legacy và dữ liệu lịch sử | NEEDS_BUSINESS_CONFIRMATION cho RedExpress ngoài grammar, tie same-date và dữ liệu thật đã ẩn danh. |
| Ingress SQL Server | BLOCKED như Phase 14; runner Attendance dùng trung gian Workdays, không đồng bộ thiết bị. |

[Review Phase 15](phase-15-attendance-calculation-review.md)

## Phase 15.11

- F01 đã sửa và có test. Ghi Attendance/Workday chỉ tiếp tục khi khóa được Employee còn active trên cùng write connection.
- Giữ BLOCKED ghi runtime đến khi kiểm MySQL độc lập, mô hình một writer và dữ liệu/phiên bản đầu vào trong các kỳ bị ghi lại.
- NEEDS_BUSINESS_CONFIRMATION cho OT Approved có slot âm, provenance Manual, tie hiệu lực và quy tắc giữ kỳ đã dùng trong Payroll. Hành vi slot âm được tái hiện trong PHP V1; chưa có bằng chứng dữ liệu live chứa case này. [Findings](phase-15-11-findings.md)

## Phase 16.1 — Kiểm kê theo source ngày 2026-12-05

Không quan sát P0. Bảng dưới hợp nhất các mục cũ theo root cause và giữ nguyên bằng chứng lịch sử phía trên. P16-01 cập nhật nhận định gate mặc định của Phase 15/15.11 theo b8b8d43. Mức ảnh hưởng theo đường dữ liệu thực tế, chưa quan sát mutation runtime.

| ID | Mức | Module | Trạng thái | Nguồn | Bằng chứng / mô tả | Ảnh hưởng nghiệp vụ, dữ liệu, bảo mật, Payroll | Hướng xử lý | Mốc |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| P16-01 | P1 | Attendance gate | RESOLVED ngoại tuyến | b8b8d43, AttendanceCalculationService::writesEnabled, Phase 16.2 | Test đỏ tái hiện 4 HTTP 200 và CLI exit 0 khi thiếu cờ. Khôi phục fallback false, 5/5 PASS và không đổi row fixture. Probe config-only thiếu key trả false. | Bảo vệ ghi bảng công khi thiếu config. Các điều kiện thay thế và runtime khác vẫn mở | Xác minh cấu hình hiệu lực khi triển khai trên môi trường đã phê duyệt | 16.5 / 16.6 / 16.9 |
| P16-02 | P1 | SQL Server ingress | BLOCKED | Phase 14, 15.11, attendance-sync-scheduler.md | Writer/task/cursor/key/thẻ/thiết bị chưa có, query task cũ CimException | Thiếu/trùng raw logs, replay lệch công; tránh mở dữ liệu thiết bị hoặc bí mật | Owner cung cấp source/task export đã bỏ bí mật, snapshot, one writer và replay test | 16.4 / 16.6 / 16.7 |
| P16-03 | P1 | Attendance replacement | NEEDS_BUSINESS_CONFIRMATION | F02, AttendanceCalculationService::assertReplaceable | V1 archive rồi thay ID. Gate replace V2 mặc định false, thiếu provenance và khóa kỳ | Manual/ID lịch sử và downstream Payroll có thể mất liên tục | Chốt phạm vi replace, closed period/Manual, reference strategy và backup | 16.6 / 16.8 |
| P16-04 | P1 | Concurrency và kỳ chốt | BLOCKED | F03, Workday/Attendance writers, V1 lock pattern | Transaction theo Employee, kiểm lại một số nguồn; V1 không theo cùng lock contract, chưa có InnoDB concurrency | Hai writer, thay lịch/grade/OT giữa đọc/ghi, snapshot không nhất quán ảnh hưởng kỳ công | Mô hình một writer, chốt nguồn kỳ và hai tiến trình MySQL test cô lập | 16.4 / 16.6 / 16.7 |
| P16-05 | P1 | Môi trường datasource | BLOCKED · NEEDS_APPROVAL | Phase 3 database reuse, config-only probe 16.1 | MySQL default hrm non-loopback; test alias chưa trỏ hrm_v2_test | Chạy nhầm target ghi dữ liệu thật; runtime coverage và phát hành bị chặn | DBA xác nhận test endpoint tách biệt, charset/TZ/sql_mode, credentials, backup và DB guard | 16.4 / 16.9 |
| P16-06 | P1 | Scope/PII và grants | NOT_TESTED | Phase 6/7/12–15, Employees.lookup, permission mapping | Role thực, bank/ID/tài liệu, data scope tổ chức/employee, grants runtime chưa xác minh | Lộ PII, phạm vi đọc/ghi quá rộng, xuyên parent | Role matrix positive/negative/API direct. Owner chốt scope khi cần; kiểm storage và no-store | 16.5 / 16.8 |
| P16-07 | P2 | OT Approved slot âm | NEEDS_BUSINESS_CONFIRMATION | F04, AttendanceLegacyEngine, OvertimesTable | Approved 1 h, slot -1 và 2 cho bucket 2 h trên PHP V1 và V2 | Có thể tăng giờ Payroll; mức hiện diện live chưa biết | Kiểm mẫu đã ẩn danh, chốt giữ/loại/chặn fixture | 16.6 |
| P16-08 | P2 | Precision và lịch sử null | NOT_TESTED | F05, Phase 8/10/12/13 DDL | SQLite không ép DECIMAL scale/MySQL; DATE/TIME/DATETIME, audit chuỗi và NULL/0 cần xác minh | Giờ/tiền sai ở biên, audit, ID cũ và tương thích lịch sử | Round trip MySQL, sát biên 0, ±scale và phiên bản driver | 16.4 / 16.6 |
| P16-09 | P2 | Hiệu lực/roster/grade | NEEDS_BUSINESS_CONFIRMATION | Phase 9/10/11 và F06 | Cùng effective timestamp, RedExpress/C# ngoài grammar PHP, cắt Workday đầu tháng | Chọn sai context/ca hoặc bỏ ca qua biên, sai công | Thu dữ liệu ẩn danh, chốt tie và hồi tố, week/RedExpress, chồng ca/ngày nghỉ | 16.6 |
| P16-10 | P2 | Hiệu năng writer | OPEN | F07, reports performance 14/15 | SQLite 500×31 ghi 18.722 SQL, 11,79 s; thiếu lock/writers trên MySQL | Timeout và khóa kéo dài; công tháng có thể xử lý dở theo từng người | Budget với owner, đo 500/1000+, p95/lock/memory/query, thử lỗi không đổi công thức | 16.7 |
| P16-11 | P2 | Nhân sự / WorkHistories | NEEDS_BUSINESS_CONFIRMATION | Phase 6.10, 9, resolver | V2 đọc lookup/bối cảnh lịch sử; writer, thời điểm hiệu lực và địa chỉ hai cấp chưa chốt | Di chuyển/phương thức tính công có thể thiếu lịch sử, ảnh hưởng Payroll | Owner chốt luồng, địa chỉ/schema và lưu lịch sử trước khi mở writer | 16.4 / 16.8 |
| P16-12 | P2 | Hợp đồng / Currency | NEEDS_APPROVAL · NEEDS_BUSINESS_CONFIRMATION | Phase 8/8.9 và contract field mapping | Map GUID C03_Currency → ID lịch sử chưa xác nhận; string amounts, nhiều phụ lục trùng ngày | Sai currency hoặc điều khoản hiệu lực của kỳ, orphan | Xác minh schema/ID theo môi trường, yêu cầu đối soát mẫu ẩn danh, chốt parse/ưu tiên | 16.4 / 16.8 |
| P16-13 | P2 | Documents / ảnh / tệp | NEEDS_BUSINESS_CONFIRMATION | Phase 6.10/7/7.7/8, attachment service | Quyền ngân hàng, upload/storage, dữ liệu file cũ, expiry và tài khoản nhận lương cần owner | Rủi ro dữ liệu cá nhân, tệp lạc tham chiếu và nghiệp vụ profile thiếu | Chốt scope storage, test ownership/file download và dữ liệu do test tự tạo | 16.3 / 16.5 / 16.8 |
| P16-14 | P2 | Duty/Leave/OT workflow | NEEDS_BUSINESS_CONFIRMATION | Phase 12/13, source mapping | Approved_by V1 Users.id, sửa sau duyệt, overlap, kỳ khóa; một số action trait V1 không port qua catalog | Giờ công/phép, approval audit và snapshot thiếu nhất quán | Chốt người duyệt, enum, phase/role transition, negative OT liên hệ P16-07 | 16.5 / 16.6 / 16.8 |
| P16-15 | P2 | Master Data lịch sử | NOT_TESTED · NEEDS_APPROVAL | Phase 4/10/11/12 permission patches và schema | Grant/precision/lock/xóa tham chiếu runtime nhiều module chưa chạy, unique khác theo bảng | Mã tham chiếu orphan hoặc sai rule .create; chặn thao tác hợp lệ | Đọc metadata đích được duyệt, test role và archive với DB test; patch nếu có code thiếu được duyệt | 16.4 / 16.5 |
| P16-16 | P3 | UI và Common | READY_FOR_MANUAL_ACCEPTANCE | Phases 6.10, 9, 11.9; tree modal fixtures | Selection renderer/label và thứ tự thao tác cũ; kiểm tree popup/reset, responsive, loading | Sai hiểu label/ID kỹ thuật hoặc thao tác, không có chứng cứ mất dữ liệu | Browser checklist theo role/test DB; ghi finding riêng theo màn hình, tránh refactor rộng | 16.3 |
| P16-17 | P3 | Legacy API | PARTIALLY_VERIFIED | Phase 9/14, API route manifest và audit | V1 raw exception ở analysis/calculate; duty_analysis_enabled bị mất từ payload cuối V1 đã xác minh, V2 dùng envelope | API/payload đổi qua migration, lỗi cần kiểm để không lộ stack/SQL | Verify ApiErrorMiddleware opt-in, fallback, status/headers, add tests cho mọi shape trực tiếp | 16.2 / 16.5 |
| P16-18 | P2 | Employee archived giữa read và lock | RESOLVED ngoại tuyến | F01 hai test trước FAIL/sau PASS, DutyFields::lockEmployee(activeOnly: true) | Cần InnoDB multi-connection ở P16-04 | Hai writer bỏ qua người đã archive trên fixture; giữ header/item và Machine cũ | Replay cả Workday và Attendance trên MySQL test | 16.4 / 16.7 |
| P16-19 | P2 | Payroll readiness | DEFERRED · NEEDS_BUSINESS_CONFIRMATION | Phase 8/9/15.11, payroll-source-data.md | Thiếu source kỳ đã chốt, policy Manual/replace, currency/allowance và completeness | Số công hoặc base salary bị diễn giải sai khi tính lương | Chốt effective dating, precision và provenance dữ liệu rồi mới đặc tả Phase 17 | 16.8 / 16.9 |
| P16-20 | P3 | Baselines Core / instance | PARTIALLY_VERIFIED offline | Phase 0–3.5, starter-version.md, ApplicationConfigurationTest | Kiểm instance isolation, quyền DemoCategories, session và cache/log sau migration | Lẫn phiên hoặc cấu hình test/runtime; lỗi hợp đồng API | Offline config + integration theo role; xác minh biến không lộ giá trị bí mật | 16.2 / 16.5 |

P16-02 đến P16-06 là các mục P1 còn mở. P16-01 và P16-18 đã có chứng cứ sửa ngoại tuyến. Ghi dùng chung treo đến khi clear P16-01–05, quyền đã xác minh và chủ nghiệp vụ phê duyệt. [Readiness](phase-16-02-readiness-review.md)

## Phase 16.2 — Regression findings

| ID | Mức | Module | Trạng thái | Nguồn và bằng chứng | Tác động | Bước tiếp |
| --- | --- | --- | --- | --- | --- | --- |
| P16-21 | P2 | Roles và Permissions | RESOLVED ngoại tuyến | Controllers dùng empty() bỏ chuỗi "0". AdministrativeRolesTest 3/3 đỏ trước sửa và 3/3 xanh sau khi tái sử dụng helper lọc chuỗi. | Danh sách quản trị trả thêm role, quyền API và bản ghi giữ hợp đồng hiện hành. | Browser filter và reset tại 16.3. |
| P16-22 | P3 | Harness PHPUnit | RESOLVED môi trường | Bật pdo_mysql chỉ cho các ca SQL compile sau khi rà call sites. Baseline chạy lại 227/227. | Lượt sàng lọc driver tắt gây 12 lỗi constructor. | Ghi yêu cầu driver compiler trong [baseline](../testing/backend-regression-baseline.md). |

[Findings và issue đang mở](../testing/backend-regression-findings.md). Quyền thật, concurrency, Manual/closed period, ingress và môi trường MySQL vẫn xử lý tại gate tương ứng.


## Phase 16.3 — Frontend findings

| ID | Mức | Trạng thái | Bằng chứng và mốc tiếp |
| --- | --- | --- | --- |
| P16-16 | P3 | PARTIALLY_VERIFIED | Popup OrgRosters, date/time, role mock, reset modal và nhãn dropdown có chứng cứ Chrome. Nghiệm thu real browser profile, vai trò và dữ liệu trên môi trường test vẫn mở. |
| P16-23 | P1 | RESOLVED fixture | Nhãn plain text từng tạo node HTML ở jqxDropDownList/jqxListBox. Hai renderer v14 đã sửa tối thiểu, fixture Chrome PASS. Audit quyền và các HTML sink khác ở 16.5. |
| P16-24 | P2 | RESOLVED fixture | Callback selectionRenderer nhận sai tham số. Bỏ callback trùng ở sáu consumer, Chrome giữ label, ID và placeholder. |
| P16-25 | P3 | RESOLVED fixture | Cột Thao tác Ethnics và RewardTypes đặt đầu. Grid contracts giữ nguyên. |

[Form và browser evidence](../testing/browser-regression-report.md) · [Findings](../testing/frontend-regression-findings.md)

## Phase 16.4 — Database integrity

| ID | Mức | Trạng thái | Bằng chứng và việc còn lại |
| --- | --- | --- | --- |
| P16-02–05 | P1 | BLOCKED hoặc NEEDS_BUSINESS_CONFIRMATION | SQL Server identity, provenance/kỳ, InnoDB/concurrent writers và endpoint test vẫn mở. Phase 16.4 rà config và 240 quan hệ tĩnh. |
| P16-07–09, P16-11–12, P16-15, P16-19 | P2 | PARTIALLY_VERIFIED | Source/DDL và SQLite đã audit. Cần MySQL độc lập, hoàn chỉnh history, actor, currency crosswalk, OT âm và collation/scale. 16.6/16.7/16.8. |
| P16-26 | P2 | NEEDS_APPROVAL | App.defaultTimezone config CLI UTC, mặc định nghiệp vụ Asia/Ho_Chi_Minh. Xác nhận web/CLI/scheduler, timezone DB và biên kỳ với fixture trước đổi cấu hình. |
| P16-27 | P2 | NEEDS_BUSINESS_CONFIRMATION | V2 guard contract_no dùng named lock theo schema, V1 Controller không cùng lock. Chỉ mục contract_no thường. Chốt one writer hoặc guard phù hợp trước shared write. |
| P16-28 | P3 | NOT_TESTED | user_permissions table collation 0900 ai ci trong snapshot, khác các bảng còn lại. Kiểm runtime metadata và portability · pivot hiện dùng khóa số. |

[Findings](../testing/database-integrity-findings.md) · [Remediation](database-remediation-proposals.md).

## Phase 16.5 — Permission & Security

| Finding | Mức | Trạng thái | Tiếp theo |
| --- | --- | --- | --- |
| P16-06 | P1 | NEEDS_BUSINESS_CONFIRMATION | Chốt data scope và field access PII/lương/ngân hàng trước release |
| P16-29 | P2 | RESOLVED synthetic | Validation filter Users/Permissions, giữ 0 và data projection |
| P16-30 | P2 | RESOLVED synthetic | CreateAdmin báo loại lỗi, loại message persistence thô |
| P16-31–32 | P2 | NEEDS_APPROVAL | Login abuse controls, secure cookies và timeout trong effective production config |
| P16-33 | P1 | BLOCKED deployment | Xác minh effective webroot/rewrite cho dữ liệu tham chiếu, nội bộ và vùng private |
| P16-34 | P2 | NEEDS_APPROVAL | Duyệt dependency advisory sweep và remediation CakePHP/Axios theo applicability |
| P16-35 | P2 | NEEDS_APPROVAL | Duyệt echo và độ dài mật khẩu CLI setup |
| P16-36 | P3 | OPEN | Route legacy Pages không có controller, kiểm consumer trước dọn |
| P16-37 | P2 | NEEDS_BUSINESS_CONFIRMATION | Revocation khi quản trị reset mật khẩu |

[Findings và nguồn](../testing/security-audit-findings.md). P16-02–05, P16-13, P16-17 và P16-20 vẫn mở theo phạm vi cũ.

## Phase 16.6 — Attendance business acceptance

| ID | Trạng thái | Bằng chứng và bước tiếp theo |
| --- | --- | --- |
| P16-02–05 | BLOCKED production · NEEDS_APPROVAL / BUSINESS_CONFIRMATION | Phần fixture đã kiểm lineage và rollback. Chờ ingress source, approved MySQL, Manual/closed period và một writer |
| P16-07–09, P16-11/14/26 | PARTIALLY_VERIFIED fixtures | Giữ legacy OT âm và tie. V1 locale lệch ca 11/12, đồng hồ hiệu lực CLI UTC. Case grade/history, precision và payroll cần nghiệm thu kỳ ẩn danh, SQL engine riêng |
| P16-38 | P2 · NEEDS_BUSINESS_CONFIRMATION | AT-32 status Inactive, is_deleted=0, còn kỳ thì được chọn và tính 1 công cả V1/V2. Chốt ý nghĩa status/lifecycle ở AB-03 |
| P16-39 | P2 · NEEDS_BUSINESS_CONFIRMATION | AT-29 nghỉ Full có log qua tháng và AT-30 lễ có OT. Kết quả khớp V1, chờ chốt quy tắc kỳ và conflict AB-05 |
| P16-19 | BLOCKED_FOR_PRODUCTION_USE | Chưa đủ quy tắc Payroll hoặc dữ liệu nghiệm thu thật. Phase 17 WAITING_FOR_BUSINESS_REQUIREMENTS |

[Findings](../testing/attendance-business-acceptance-findings.md) · [Decision register](../business/attendance-business-decision-register.md).

## Phase 16.7 — Performance audit

| ID | Trạng thái | Bằng chứng và bước tiếp theo |
| --- | --- | --- |
| P16-40 | RESOLVED isolated | OPT-01 nhóm dữ liệu Attendance. Median preview 500 × 31 giảm 15,81% và 1000 × 31 giảm 18,54%. Field parity giữ nguyên |
| P16-41 / P16-42 | VERIFIED fixture, proposal | Permission 192 SQL với 48 mã và 94 câu lặp. 10k Ethnics trả 1.285.577 bytes. Scope cache/paging cần owner xác nhận |
| P16-43 | NEEDS_APPROVAL | IDX-01 cho Employees status/date/id, không chạy DDL |
| P16-44 / P16-45 | NOT_TESTED live | Trace duplicate request, PHP web/OPcache và logging cần đo trên target duyệt |
| P16-02/03/04/05/10 | BLOCKED production | Batch load đã đo. InnoDB, source identity/cursor, lock budget, thời gian commit và một writer vẫn mở |

[Findings](../testing/performance-audit-findings.md) · [Index](database-index-proposals.md).

## Cập nhật bằng chứng Phase 16.8

Các trạng thái có sẵn được giữ theo bằng chứng tương ứng. Không có defect mới cần sửa production source. [UAT findings](../testing/uat-findings.md) · [Quyết định mở](../business/uat-pending-business-decisions.md)

| Mục hiện tại | Bằng chứng mới và phần còn mở |
| --- | --- |
| P16-02–05 | Chuỗi HTTP trên SQLite kiểm guard và persist, chứng minh lineage với ca qua đêm. SQL Server ingress, MySQL độc lập, Manual/kỳ khóa, concurrency và cutover vẫn chờ. |
| P16-06/37 | Rerun Core và AuthN/AuthZ. Chờ grants/người dùng thật, role, PII, phạm vi và quy định thu hồi phiên. |
| P16-07–09/11/12/26/38/39 | Khớp fixtures V1/V2, giữ lịch sử và precision trong tập tổng hợp. Cần quyết định lịch sử, nghỉ việc, ngoại lệ phép/OT/duty, currency và timezone. |
| P16-33/34, P16-10/40–42, IDX-01 | Kế thừa audit và performance Phase 16.5/16.7. Release còn cần kiểm vhost/advisory theo target và phê duyệt nếu triển khai index hoặc các đề xuất có tác động hệ thống. |


## Phase 16.9 — Release disposition

| Mã | Mức | Trạng thái | Bằng chứng và việc còn lại |
| --- | --- | --- | --- |
| P16-46 | P1 | Sửa quy tắc ignore trong working tree · BLOCKS_RELEASE ở HEAD/artifact | Main layout tham chiếu 3 bộ icon local bị ignore bởi quy tắc Icon. Ngoại lệ hẹp đưa 15 CSS/font files vào danh sách file có thể nhận. 49 đường dẫn layout và 12 font references đủ trên working tree. Chờ release owner pin revision gồm asset và xác minh package sạch. |
| P16-05/06/33/34 | Xem mức theo ID | BLOCKED hoặc NEEDS_APPROVAL | Probe xác nhận MySQL test chưa cấu hình. Scope PII/grants, webroot và advisory cần security/DBA xác minh. Composer audit bị chặn mạng. |
| P16-02/03/04/10/26/27 | Xem mức theo ID | BLOCKS_PRODUCTION_WRITE hoặc BLOCKS_SPECIFIC_MODULE | Xác nhận timezone hiệu lực CLI UTC, provenance/Manual, contract lock và một writer trước cutover. Parity fixture không thay các điều kiện này. |
| P16-16/44, UAT manual | Xem mức theo ID | BLOCKS_MANUAL_ACCEPTANCE | 38 mục chưa có kết quả thực thi, chờ personas và môi trường được duyệt. |

[Release blocker register theo ID](release-blocker-register.md) · [Release gates](release-readiness-matrix.md) · [Smoke assets](../testing/release-smoke-test-report.md)

## Phase 16.10 — Đối chiếu hồ sơ bàn giao

P16-46 có 15 asset tracked tại revision 2ffa674. Việc xác nhận bản đóng gói sạch và smoke còn mở. P16-02 tiếp tục NEEDS_VERIFICATION về owner và writer ingress thật. CLI V1 xử lý dữ liệu chấm công MySQL đã có bằng chứng, nhưng câu về writer nguồn trong AB-07 cần đối chiếu runbook thật trước khi kết luận hoặc chuyển job. Các gate và approvals giữ theo [Project Status](../handover/project-status.md).
