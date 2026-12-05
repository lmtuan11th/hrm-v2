# Phase 16.3 — Frontend & UI Regression

**READY_FOR_PHASE_16_4** cho bắt đầu kiểm tra database integrity theo schema tham chiếu. Browser nghiệm thu với quyền/dữ liệu thật **NOT_TESTED**. Ghi runtime và các ca tích hợp cần MySQL/SQL Server test vẫn **BLOCKED**.

## A. Frontend inventory

V2 b8b8d43 cộng thay đổi Phase 16.2. Kiểm kê 54 template cấp màn hình, trong đó 53 hoạt động và 1 Pages/home kế thừa. 189 template PHP tất cả, 70 JavaScript ứng dụng, 22 CSS ứng dụng, 10 Common JS và 5 CSS Common. Kiểm phiên bản jQuery, jQuery UI, Bootstrap, jqxWidgets, Axios, Moment, PNotify và SweetAlert2 từ assets cục bộ. Logo/theme Pcoded và thứ tự load hiện tại giữ nguyên. [Baseline](../testing/frontend-regression-baseline.md)

## B. UI verification

Các màn hình được kiểm CSS/JS, pattern, grid, filter, form, dependencies và quyền qua [bảng từng route](../testing/browser-regression-report.md). Smoke là kiểm mở trang và khởi tạo, interaction pass chỉ áp dụng các assertion ghi nhận. Employees giữ 8 tab và partial payload, Contracts/AppendixContracts giữ ID lịch sử, precision và route cha. WorkHistories tiếp tục là dependency đọc. Cấu hình giờ, roster, Leave/OT/Duty, Workdays và Attendances có test theo sản phẩm fixture. [Chi tiết chức năng](../testing/frontend-regression-report.md)

## C. Common

Kiểm JqxCommon, FormCommon, FormSearch, GridCommon, GridLayout, CrudCommon, CrudUI, modal, tree, Employee Lookup, notification và định dạng ngày/giờ. Ca có giá trị 0, rỗng/null, role chỉ xem, lỗi 422, double submit, race grid/lookup và stale modal được ghi riêng. [Common review](../testing/common-frontend-component-review.md)

## D. Browser

Chrome headless 158.0.8127.108. Test GET render bằng CakePHP fixture với PDO SQLite :memory: và synthetic actor. API browser qua mock loopback. Viewports 1280 × 720, 1366 × 768, 1440 × 900, 1920 × 1080 và kiểm responsive 390 × 720. Smoke được ghi riêng với test chức năng, JS exception và asset error. [Browser report](../testing/browser-regression-report.md)

## E. Findings

- **P16-23 · P1.** Sửa jqx render label mặc định của dropdown và list box đưa text vào HTML. Chrome xác nhận label nguyên văn, không tạo node HTML ngay cả tạm thời và giữ ID 0.
- **P16-24 · P2.** Sửa label hiển thị thành chỉ số do callback selectionRenderer sai chữ ký ở sáu consumer.
- **P16-25 · P3.** Đặt cột Thao tác đầu grid Ethnics và RewardTypes.
- Không quan sát P0 trong scope fixture. Browser đăng nhập thật, dữ liệu nhiều trang theo từng module, workflow ghi thực, hợp đồng/attachment lịch sử và quyền runtime tiếp tục theo checklist. [Findings](../testing/frontend-regression-findings.md) · [Backlog](technical-backlog.md)

## F. Source changes

- Renderer jqx [dropdown](../../webroot/assets/jqwidgets/js/jqxdropdownlist.js) và [list box](../../webroot/assets/jqwidgets/js/jqxlistbox.js). Giữ v14.0.0, đường explicit HTML và callback custom.
- Consumer dropdown [Employees](../../webroot/js/modules/employees.js), [Employees profile](../../webroot/js/modules/employees-profile.js), [OrgStructures](../../webroot/js/modules/org-structures.js), [Positions](../../webroot/js/modules/positions.js), [JobTitles](../../webroot/js/modules/job-titles.js), [ContractTypes](../../webroot/js/modules/contract-types.js).
- Thứ tự grid [Ethnics](../../webroot/js/modules/ethnics.js) và [RewardTypes](../../webroot/js/modules/reward-types.js). Thêm [fixture dropdown](../../tests/browser/dropdown-label.html).
- Không thay PHP, template, CSS, theme, dependencies, config, policy, route hoặc schema trong checkpoint này.

## G. Final verification

Parse JavaScript ứng dụng và hai vendor files sửa đổi. Chrome đã chạy lại những consumer chịu ảnh hưởng. PHP fixture renderer chạy trên test bootstrap với SQLite, không đổi file PHP và không chạy lại toàn bộ Phase 16.2. Git diff --check, các liên kết mới và mô tả scope đã được rà. Runtime database và hệ thống ngoài app không được dùng.

## H. Readiness

Standard CRUD, Employee UI, Contract UI, Attendance UI và Common đạt phạm vi fixture đã kiểm, trạng thái module **PARTIALLY_VERIFIED**. Các ca browser/TLS/session/role thật và thao tác ghi chỉ thực hiện với môi trường test được cấp. Bắt đầu Phase 16.4 bằng metadata, DDL và preflight scope riêng sau khi được chỉ định. Phase 16.10 chờ sau 16.9. Payroll chờ yêu cầu nghiệp vụ. [Readiness 16.4](phase-16-04-readiness-review.md) · [Checkpoints](phase-16-checkpoints.md)
