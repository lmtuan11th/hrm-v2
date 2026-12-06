# Phase 16.8 — UAT và kiểm chứng luồng nghiệp vụ

**TECHNICAL_UAT_COMPLETE** trong phạm vi fixture và mock. **READY_FOR_MANUAL_UAT** với checklist và dữ liệu đề xuất. **PENDING_USER_ACCEPTANCE** với 38 mục chưa có kết quả do người dùng xác nhận. **READY_FOR_PHASE_16_9** cho bước chuẩn bị Release Candidate khi có chỉ định. Production vẫn **BLOCKED**.

## A. Phạm vi và môi trường

Ngày báo cáo 05/12/2026. HRM V2 nền `a194847`, đối chiếu HRM V1 `a762abf`, Application Starter tag `v1.0.0` và `data/reference/hrm.sql`. Giữ thay đổi có sẵn ở prompt IDE. Kiểm bằng PHPUnit/SQLite trong bộ nhớ, fixture parity V1/V2 ở tiến trình tách biệt, Chrome fixture cục bộ và rà tĩnh dữ liệu/nguồn. Personas gồm quản trị hệ thống, quản trị HR, HR tác nghiệp, vận hành công, người duyệt trực theo quyền, user chỉ đọc và user thiếu quyền. [Kế hoạch và grant](../testing/master-uat-plan.md)

Probe cấu hình xác minh MySQL `default` cổng 3306 trỏ `hrm` non-loopback, alias `test` loopback trỏ database khác `hrm_v2_test`, không có alias SQL Server. Không đăng ký connection trong probe. Các dịch vụ giữ mặc định false khi thiếu cờ ghi Workday, ghi/thay thế Attendance, phân tích trực và credit trực. Bật cờ có mục tiêu trong progress test chỉ có hiệu lực bên trong SQLite fixture.

## B. Xác minh theo nghiệp vụ

| Nhóm | Bằng chứng và giới hạn |
| --- | --- |
| Quản trị hệ thống | Core và PermissionService kiểm login/logout, CSRF, active/inactive, phiên invalid hoặc bị thu hồi, menu/API, precedence và giới hạn delegated admin. Tạo/cập nhật account, gán nhóm và cấp/thu hồi quyền qua UI với role triển khai chờ nghiệm thu. |
| Danh mục | Ethnics kiểm CRUD, mã trùng và xóa mềm. Batch 1/Phase 4 fixture giữ rules, audit, reference constraints, region/address lookup, danh mục hợp đồng và nhóm liên quan. Kiểm hủy xóa bằng Common fixture và kế thừa mock handler Phase 16.3.1. |
| Tổ chức | CRUD, parent hợp lệ, cycle và dependency xóa qua HTTP fixture. Hai browser fixture xác minh single/multi, tìm, cascade và modal. OrgRosters dùng lịch theo scope hiện hành. |
| Nhân viên | Code, trạng thái, phân trang/lọc đơn vị, ngày, audit, địa chỉ, bảo toàn field ngoài PUT và WorkHistories. Tám tab được xác minh qua template/evidence Phase 16.3. Lần chạy người dùng cần kiểm chuyển tab, bỏ thay đổi, reload và đúng nhóm quyền. |
| Hồ sơ nhân sự | Bằng cấp, chứng chỉ, ngân hàng, giấy tờ, khen thưởng, kỷ luật. Có kiểm quyền lookup/record, dữ liệu liên kết, số ngân hàng với 0 đầu và tệp nội bộ đã giả lập. PII và grant thực chờ chốt. |
| Hợp đồng/phụ lục | Kiểm quyền riêng, ngày/định dạng số, duplicate theo quy tắc, lookup ngạch/bậc, mỗi khoản tiền với currency riêng, ID lịch sử, cha/con, chặn xóa cha có phụ lục và bảo toàn terms gốc. GUID crosswalk và ưu tiên điều khoản theo kỳ chưa được ký. |
| Cấu hình công và lịch | Grades, shifts, roster cá nhân/đơn vị, lịch hai tuần, ngày hiệu lực, giữ ca qua đêm và trạng thái lịch sử. Holidays là input đã xác minh trong engine. |
| Phép, OT, trực/ra trực | Kiểm thời lượng/ngày, bốn OT slot và giờ duyệt, quyền/trạng thái trực, gợi ý Draft ra trực qua tháng, rollback và độc lập hai cờ Duty. Các xung đột ngày lễ/phép, OT âm, khoản công trực cần chủ nghiệp vụ quyết định. |
| Attendance processing/calculation | Reader log, xử lý ngày công, xem trước, lưu và đọc lại Attendances trên SQLite. Parity mới so ISO exact. Browser runtime, ingress SQL Server, kỳ thật và concurrency MySQL đang chờ. |

### Luồng xuyên module

| Luồng | Kết quả kỹ thuật | Phần chờ nghiệm thu |
| --- | --- | --- |
| A. Tiếp nhận nhân viên | CRUD và lookup qua database fixture ở danh mục, tổ chức, nhân viên, hợp đồng, grade và lịch. WorkHistory đã chuẩn bị làm input. | C06 mô tả journey qua từng màn hình. Nguồn ghi WorkHistory chưa được chủ nghiệp vụ duyệt. Không có một lần chạy qua toàn bộ UI. |
| B. Điều chuyển | Partial edit giữ nguyên history. Golden fixture kiểm effective date và resolver WorkHistory → đơn vị/lịch → công trước/sau thay đổi. | C03, UAT-D04. Writer, hồi tố, cùng mốc và quyền thực. |
| C. Sửa đổi hợp đồng | Parent/child fixture qua HTTP. Phụ lục có scope riêng và giữ điều khoản contract. | D02/D03. Giải quyết hiệu lực phụ lục theo kỳ và runtime currencies. |
| D. Công theo tháng | F05 nối logs ca đêm → Phân tích ngày công → Workdays → CalculateAttendance → chi tiết. Scope một nhân viên. Guard và bảo toàn ID đã kiểm. Parity 32 ca mở rộng kiểm thêm dữ liệu lịch sử, phép, OT, Duty. | F02/F07. Kỳ doanh nghiệp, dữ liệu thiết bị, MySQL độc lập, lock và ký kết quả. |
| E. Nghỉ việc | Fixture lọc theo ngày vào/nghỉ, archive và lịch sử. Inactive còn trong thời gian hợp lệ có thể được chọn. Không phát sinh thay đổi hợp đồng trong phép tính. | C04. Quy trình HR, mốc hợp đồng và lịch sử cần chốt cùng kế hoạch Payroll. |

## C. Kết quả ma trận

39 ca, 34 đã đánh giá. 26 PASS, 0 FAIL, 6 PARTIALLY_VERIFIED, 2 BLOCKED, 1 NOT_TESTED, 2 PENDING_USER_ACCEPTANCE, 1 NEEDS_BUSINESS_CONFIRMATION và 1 NOT_APPLICABLE. Có 28 ca isolated integration, 1 unit, 3 mocked browser và 2 static review trong 34 ca đã đánh giá. Actual end-to-end trên host đã duyệt và manual user acceptance chưa thực hiện. [Ma trận](../testing/uat-business-workflow-matrix.md) · [Báo cáo chạy](../testing/uat-execution-report.md)

## D. Findings và thay đổi

0 lỗi P0 mới, không có P1 mới được tái hiện trong phạm vi đã chạy. Theo dõi 4 P1, 4 P2 và 1 P3 về môi trường, grants, ingress, tính lại, dữ liệu lịch sử và UX. Thêm regression test cho đường liên kết hai Controller. Không có sửa production source hoặc thay đổi nghiệp vụ phát sinh. Không có bản ghi phản hồi người dùng. [Sổ findings](../testing/uat-findings.md) · [Technical backlog](technical-backlog.md)

## E. Trải nghiệm

Chrome xác minh 4/4 fixture, gồm vị trí popup, single/multi và cascade, nhãn dropdown, xác nhận/hủy, giữ focus/draft, backdrop và PNotify. Evidence 16.3/16.3.1 bổ sung navigation, grid/filter và thao tác quyền trong mock. Loading, empty, search/reset, đổi tab, thông báo lỗi API/mạng, double submit và quyền của từng vai trò trên trình duyệt thật có ca checklist riêng. [Checklist](../testing/manual-uat-checklist.md) · [Browser regression](../testing/browser-regression-report.md)

## F. An toàn chấm công

HTTP xem trước không ghi. Ghi Workday và Attendance kiểm qua gate riêng trên fixture. Thu hồi hoặc thiếu quyền, scope sai, thiếu CSRF và request tính lại khi cờ replace tắt bị từ chối. Các fixture có thêm bảo toàn Manual/ambiguous, snapshot, concurrent-source-change simulation và rollback theo người. Thay thế hợp lệ có thể đổi ID. Giải pháp truy nguyên Manual, kỳ khóa và một writer cần phê duyệt trước cutover. MySQL, kết nối SQL Server, Scheduler, actual E2E và ghi `hrm` không được chạy. [Quy trình bảo vệ tính lại](../business/attendance-recalculation-safety.md) · [AB-01–08](../business/attendance-business-decision-register.md)

## G. Hướng dẫn nghiệm thu

Người phụ trách mở checklist, đi theo nhóm chức năng được giao, dùng dữ liệu thử và tài khoản/permission đã duyệt. Ghi kết quả thực tế, bằng chứng không có PII, người nghiệm thu, ngày và finding ID. Nếu môi trường hoặc nghiệp vụ chưa được duyệt thì ghi BLOCKED. Chỉ điền mẫu ký ở phạm vi người dùng đã thực hiện và xác nhận. [Kế hoạch](../testing/master-uat-plan.md) · [Checklist](../testing/manual-uat-checklist.md) · [Sổ phản hồi](../testing/uat-feedback-register.md) · [Mẫu ký](../testing/uat-sign-off-template.md)

## H. Payroll

Employees/WorkHistories, Contracts/phụ lục, ngạch/bậc, tiền tệ, phép, OT, trực, Workdays và Attendances có mapping ở mức source/schema và evidence fixture phù hợp. Còn thiếu mapping dữ liệu runtime, mốc hiệu lực, lựa chọn nguồn nghiệp vụ cho mỗi kỳ, identity/precision và rule của Payroll. Phase 17 **WAITING_FOR_BUSINESS_REQUIREMENTS**. [Payroll source](../business/payroll-source-data.md) · [Quyết định cần chủ sở hữu](../business/uat-pending-business-decisions.md)

## I. Regression cuối

249/249 PHPUnit, 2.945 assertions, 0 fail/error/skipped. Bài test mới 26 assertions. Fixture Chrome 4/4, SweetAlert2 16/16 với animations thời gian thực. Golden V1/V2 Workday 25/25, 594 rows. Attendance 25/25 ISO. Parity pipeline mở rộng 32/32 ISO, 25 headers, 34 items và 3 duty snapshots. Hai khác biệt locale V1 đã biết được giữ như evidence lịch sử. Lint PHP và diff kiểm cuối. [Cách chạy lại và giới hạn](../testing/uat-execution-report.md)

## J. Bàn giao và phạm vi file

| Loại | File |
| --- | --- |
| Tạo ở migration | [Review Phase 16.8](phase-16-08-user-acceptance-testing-review.md), [Phase 16.9 readiness](phase-16-09-readiness-review.md) |
| Tạo ở testing | [Master plan](../testing/master-uat-plan.md), [Workflow matrix](../testing/uat-business-workflow-matrix.md), [Test cases](../testing/uat-test-cases.md), [Execution report](../testing/uat-execution-report.md), [Findings](../testing/uat-findings.md), [Feedback register](../testing/uat-feedback-register.md), [Checklist](../testing/manual-uat-checklist.md), [Acceptance criteria](../testing/uat-acceptance-criteria.md), [Sign-off template](../testing/uat-sign-off-template.md) |
| Tạo ở business | [UAT pending decisions](../business/uat-pending-business-decisions.md) |
| Cập nhật ở migration | [Checkpoints](phase-16-checkpoints.md), [Migration progress](migration-progress.md), [Technical backlog](technical-backlog.md), [Feature parity](system-feature-parity-matrix.md) |
| Cập nhật ở testing/business | [Master regression plan](../testing/master-regression-test-plan.md), [Coverage matrix](../testing/system-test-coverage-matrix.md), [System acceptance](../testing/system-acceptance-criteria.md), [Payroll source](../business/payroll-source-data.md) |
| Cập nhật test | [AttendancesTest](../../tests/TestCase/Controller/AttendancesTest.php) |

Phase 16.9 đủ điều kiện chuẩn bị khi được chỉ định. UAT người dùng, phê duyệt môi trường và các blocker production giữ nguyên. Không có thao tác commit, push, chạy patch, cập nhật schema, dữ liệu runtime hay thay repository tham chiếu.
