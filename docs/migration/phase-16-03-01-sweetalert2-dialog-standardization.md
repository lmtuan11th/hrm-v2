# Phase 16.3.1 — SweetAlert2 Dialog Standardization

**COMPLETE** ngày 2026-12-05. Phạm vi là các native dialog của ứng dụng HRM V2. Kết quả và checkpoint Phase 16.3 được giữ riêng.

## Tích hợp SweetAlert2

SweetAlert2 **11.26.25** đã có sẵn tại [asset cục bộ](../../webroot/assets/sweetalert2/sweetalert2.js) và được nạp một lần trong [layout mặc định](../../templates/layout/default.php) trước Common và JS từng module. Bundle hiện tại có style dialog. Browser xác nhận một lượt khai báo asset và không báo lỗi Swal. Giữ phiên bản, asset, layout, CSS và Pcoded. [PNotify](../../webroot/js/common/notify-common.js) tiếp tục xử lý thông báo thông thường.

- [CrudCommon](../../webroot/js/common/crud.js) thêm confirmDelete và confirmAction. Helper dùng Swal.fire với titleText và text, trả Promise<boolean> theo result.isConfirmed. Cancel, Escape hoặc click ngoài trả false. Việc chờ hoàn tất đóng dialog giúp khôi phục focus trước khi chuyển sang xử lý kết quả.
- Xóa dùng warning, “Xác nhận xóa”, “Đồng ý xóa” màu #dc3545, “Hủy bỏ” màu #6c757d và focus Cancel. Nội dung đặc thù giữ nguyên. Xác nhận nghiệp vụ dùng “Xác nhận thực hiện”, “Đồng ý” màu #3085d6, question hoặc warning và nội dung cụ thể.
- Dialog dùng modal đang mở làm target khi phù hợp. Phím Escape được xử lý tại SweetAlert2 trước Bootstrap. Giữ focus trap, scroll và dữ liệu form.
- Khóa theo ID/URL hoặc trạng thái bận được giữ qua thời gian chờ và xử lý request. Attendance giữ bản preview theo đúng phạm vi và kiểm lại hiệu lực trước khi gửi lưu. Workdays giữ scope và cảnh báo giữ dữ liệu Manual. Endpoint, phương thức, payload, xử lý lỗi và refresh theo luồng hiện hành.

## Inventory và phạm vi source

| Chỉ số | Trước | Sau |
| --- | --- | --- |
| Native alert() trong mã ứng dụng | 0 | 0 |
| Native confirm() | 47 | 0 |
| Xác nhận xóa qua helper | 0 | 44 |
| Xác nhận nghiệp vụ qua helper | 0 | 3 |
| Vị trí còn chờ chuyển | — | 0 |

Đã rà webroot/js, Common, templates, elements, layout, inline onclick/onsubmit và FormHelper. HeaderAccount có postLink Đăng xuất với POST và không cấu hình confirm. Kiểm kê ứng dụng loại trừ thư viện vendor. Không có native alert() cần thêm helper một nút. Email, import, reset password và chuyển workflow chưa có xác nhận sẵn giữ luồng cũ.

Các hàng dưới đây liệt kê **46 file module**. Contracts dùng chung một vị trí cho Hợp đồng và Phụ lục. Attendances có hai vị trí. Tất cả vị trí trước đó dùng boolean đồng bộ và hiện chỉ đi tiếp khi Promise trả true.

| File | Hàm | Loại | Nghiệp vụ trước | Thay thế |
| --- | --- | --- | --- | --- |
| [app-contract-types.js](../../webroot/js/modules/app-contract-types.js) | remove | Xóa | Xóa loại phụ lục hợp đồng này | await CrudCommon.confirmDelete |
| [att-grade-types.js](../../webroot/js/modules/att-grade-types.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [att-grades.js](../../webroot/js/modules/att-grades.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [attendances.js](../../webroot/js/modules/attendances.js) | deleteAttendance | Xóa | Xóa mềm bảng công và chi tiết | await CrudCommon.confirmDelete |
| [attendances.js](../../webroot/js/modules/attendances.js) | runCalculation | Thao tác | Lưu kết quả tính công đã xem trước | await CrudCommon.confirmAction |
| [contract-types.js](../../webroot/js/modules/contract-types.js) | remove | Xóa | Xóa loại hợp đồng này | await CrudCommon.confirmDelete |
| [contracts.js](../../webroot/js/modules/contracts.js) | remove | Xóa | Xóa hợp đồng hoặc phụ lục theo parent | await CrudCommon.confirmDelete |
| [currencies.js](../../webroot/js/modules/currencies.js) | remove | Xóa | Xóa tiền tệ này | await CrudCommon.confirmDelete |
| [demo-categories.js](../../webroot/js/modules/demo-categories.js) | remove | Xóa | Xóa mềm danh mục mẫu này | await CrudCommon.confirmDelete |
| [discipline-types.js](../../webroot/js/modules/discipline-types.js) | remove | Xóa | Xóa loại kỷ luật này | await CrudCommon.confirmDelete |
| [disciplines.js](../../webroot/js/modules/disciplines.js) | remove | Xóa | Xóa hồ sơ này | await CrudCommon.confirmDelete |
| [duty-credit-rules.js](../../webroot/js/modules/duty-credit-rules.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [duty-policies.js](../../webroot/js/modules/duty-policies.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [duty-rests.js](../../webroot/js/modules/duty-rests.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [duty-types.js](../../webroot/js/modules/duty-types.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [educations.js](../../webroot/js/modules/educations.js) | remove | Xóa | Xóa trình độ học vấn này | await CrudCommon.confirmDelete |
| [employee-bank-accounts.js](../../webroot/js/modules/employee-bank-accounts.js) | remove | Xóa | Xóa hồ sơ này | await CrudCommon.confirmDelete |
| [employee-certificates.js](../../webroot/js/modules/employee-certificates.js) | remove | Xóa | Xóa hồ sơ này | await CrudCommon.confirmDelete |
| [employee-document-requests.js](../../webroot/js/modules/employee-document-requests.js) | remove | Xóa | Xóa hồ sơ này | await CrudCommon.confirmDelete |
| [employee-duties.js](../../webroot/js/modules/employee-duties.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [employee-groups.js](../../webroot/js/modules/employee-groups.js) | remove | Xóa | Xóa nhóm nhân viên này | await CrudCommon.confirmDelete |
| [employee-levels.js](../../webroot/js/modules/employee-levels.js) | remove | Xóa | Xóa cấp bậc nhân viên này | await CrudCommon.confirmDelete |
| [employee-qualifications.js](../../webroot/js/modules/employee-qualifications.js) | remove | Xóa | Xóa hồ sơ này | await CrudCommon.confirmDelete |
| [employee-types.js](../../webroot/js/modules/employee-types.js) | remove | Xóa | Xóa loại nhân viên này | await CrudCommon.confirmDelete |
| [employees.js](../../webroot/js/modules/employees.js) | deleteEmployee | Xóa | Xóa hồ sơ nhân viên này | await CrudCommon.confirmDelete |
| [ethnics.js](../../webroot/js/modules/ethnics.js) | remove | Xóa | Xóa dân tộc này | await CrudCommon.confirmDelete |
| [fault-types.js](../../webroot/js/modules/fault-types.js) | remove | Xóa | Xóa loại vi phạm này | await CrudCommon.confirmDelete |
| [graduations.js](../../webroot/js/modules/graduations.js) | remove | Xóa | Xóa trình độ tốt nghiệp này | await CrudCommon.confirmDelete |
| [job-titles.js](../../webroot/js/modules/job-titles.js) | remove | Xóa | Xóa chức danh công việc này | await CrudCommon.confirmDelete |
| [labor-forms.js](../../webroot/js/modules/labor-forms.js) | remove | Xóa | Xóa hình thức lao động này | await CrudCommon.confirmDelete |
| [labor-types.js](../../webroot/js/modules/labor-types.js) | remove | Xóa | Xóa loại lao động này | await CrudCommon.confirmDelete |
| [leave-days.js](../../webroot/js/modules/leave-days.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [leave-types.js](../../webroot/js/modules/leave-types.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [org-rosters.js](../../webroot/js/modules/org-rosters.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [org-structures.js](../../webroot/js/modules/org-structures.js) | remove | Xóa | Xóa đơn vị này | await CrudCommon.confirmDelete |
| [overtimes.js](../../webroot/js/modules/overtimes.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [positions.js](../../webroot/js/modules/positions.js) | remove | Xóa | Xóa vị trí công việc này | await CrudCommon.confirmDelete |
| [reason-resigns.js](../../webroot/js/modules/reason-resigns.js) | remove | Xóa | Xóa lý do nghỉ việc này | await CrudCommon.confirmDelete |
| [regions.js](../../webroot/js/modules/regions.js) | remove | Xóa | Xóa vùng này | await CrudCommon.confirmDelete |
| [religions.js](../../webroot/js/modules/religions.js) | remove | Xóa | Xóa tôn giáo này | await CrudCommon.confirmDelete |
| [reward-types.js](../../webroot/js/modules/reward-types.js) | remove | Xóa | Xóa loại khen thưởng này | await CrudCommon.confirmDelete |
| [rewards.js](../../webroot/js/modules/rewards.js) | remove | Xóa | Xóa hồ sơ này | await CrudCommon.confirmDelete |
| [roles.js](../../webroot/js/modules/roles.js) | deleteRole | Xóa | Xóa vai trò này | await CrudCommon.confirmDelete |
| [rosters.js](../../webroot/js/modules/rosters.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [shifts.js](../../webroot/js/modules/shifts.js) | remove | Xóa | Xóa bản ghi này | await CrudCommon.confirmDelete |
| [users.js](../../webroot/js/modules/users.js) | changeUserStatus | Thao tác | Khóa hoặc mở khóa tài khoản | await CrudCommon.confirmAction |
| [workdays.js](../../webroot/js/modules/workdays.js) | analyse | Thao tác | Chạy và lưu Workdays từ máy | await CrudCommon.confirmAction |

## Bằng chứng kiểm thử

- Browser Chrome headless 158.0.8127.108 chạy real-time với animations và các asset thật trên loopback. Module dùng lại HTML Cake render từ fixture SQLite của Phase 16.3, cập nhật source JavaScript và mock các request. Máy chủ fixture chặn ghi ngoài mock. Không chạy HTTP app runtime, không xóa hoặc tính công thật.
- **10 lượt Chrome, 69/69 assertions**, không lỗi console hoặc resource theo harness. Gồm 37 assertions module và 16 assertions Common trên mỗi viewport. Mỗi lượt nạp đúng một SweetAlert2 asset.
- **42/42** luồng xóa chuẩn được kiểm trực tiếp hàm module trong Node VM với Promise xác nhận điều khiển và Axios mock. So URL/payload với baseline, kiểm Cancel, chặn gửi lặp trong lúc xác nhận và chờ request, giữ phản hồi lỗi 409 và giải phóng khóa.
- Parse 70 file JavaScript trong webroot/js và script inline của fixture mới. Rà lại mã ứng dụng không còn native alert/confirm. Git diff --check đạt.

| Browser fixture | Assertions PASS | Bằng chứng |
| --- | --- | --- |
| common #1 | 16 | Popup trên Bootstrap Modal, text an toàn, focus Cancel, Confirm/Cancel/Escape/dismiss, dọn backdrop và PNotify. Viewport CSS 1348 px. |
| common #2 | 16 | Popup trên Bootstrap Modal, text an toàn, focus Cancel, Confirm/Cancel/Escape/dismiss, dọn backdrop và PNotify. Viewport CSS 504 px. |
| ethnics | 9 | Hộp thoại cancel, Không gửi API cancel, Hộp thoại esc, Không gửi API esc, Hộp thoại outside, Không gửi API outside, Một DELETE đúng ID, không đổi tham số, Một refresh và PNotify thành công, 409 giữ xử lý lỗi và không refresh |
| roles | 3 | Khóa vai trò trong lúc chờ xác nhận, Cancel vai trò không ghi, Vai trò đúng route sau xác nhận |
| appendices | 3 | Copy xác nhận riêng cho phụ lục, Cancel giữ grid phụ lục, Xóa đúng parent và ID phụ lục |
| users | 5 | Hiện câu hỏi khóa tài khoản và giữ loading, Cancel không PATCH và không tải lại, PATCH đúng ID và payload khóa, Hiện câu hỏi mở khóa, PATCH đúng ID và payload mở khóa |
| workdays | 5 | Nội dung giữ Workdays thủ công, Chờ xác nhận không gửi và không bật loading, Escape giữ filter và không ghi, Workdays đúng endpoint và phạm vi, Nút preview được khôi phục |
| attendances | 10 | Giữ nội dung xóa bảng công và chi tiết, Hủy xóa bảng công không gọi API, Một DELETE bảng công, đúng ID, Vẫn yêu cầu preview trước lưu, Preview không mở xác nhận ghi, Nội dung lưu có tháng, số nhân viên và cảnh báo thay thế, Dialog tính công nằm trong Bootstrap Modal, Escape giữ preview, không ghi, Preview hết hiệu lực thì xác nhận cũng không ghi, Một lần lưu, đúng endpoint và phạm vi đã xem trước |
| attendance-write-off | 1 | Thiếu cờ chỉ có xem trước và không ghi |
| workdays-write-off | 1 | Thiếu cờ Workdays chỉ có xem trước |

### Phần chưa thực hiện

Browser đăng nhập thật, grant thật, storage runtime và ghi MySQL/SQL Server **NOT_TESTED** hoặc **BLOCKED** theo checkpoint. Hiện có browser suite có mục tiêu và test mock cho phạm vi thay đổi. Không chạy lại Phase 16.3 diện rộng hoặc PHPUnit toàn suite vì patch chỉ thay JavaScript, fixture HTML và tài liệu. Không có finding ngoài phạm vi mới cần sửa.

## File trong checkpoint

- Tạo [fixture modal](../../tests/browser/sweetalert-dialog.html) và báo cáo này.
- Sửa [CrudCommon](../../webroot/js/common/crud.js) và 46 file module trong bảng inventory. Các thay đổi frontend Phase 16.3 đã có từ trước được giữ nguyên.
- Cập nhật [quy chuẩn UI](../development/hrm-ui-standard.md), [Master Requirements](../requirements/phase-16.md), [checkpoints](phase-16-checkpoints.md), [tiến độ](migration-progress.md), [checklist](../testing/ui-regression-checklist.md) và [prompt hiện có](../prompts/prompt-phase-hrm-v2.md).
- Backend, API, nghiệp vụ, permission, runtime flags, database và dữ liệu giữ nguyên. Không commit hoặc push.

## Bàn giao

Có thể bắt đầu rà schema và tính toàn vẹn dữ liệu ở Phase 16.4 khi được chỉ định. Các ca tích hợp có ghi cần datasource MySQL/MariaDB test cô lập đã duyệt. Ghi vào hrm, ghi đè Attendance, Scheduler và SQL Server còn BLOCKED. Phase 16.10 sau Phase 16.9. Phase 17 chờ yêu cầu nghiệp vụ. [Readiness Phase 16.4](phase-16-04-readiness-review.md)
