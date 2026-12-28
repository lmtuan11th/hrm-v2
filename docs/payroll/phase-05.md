# Payroll Phase 05 — Tính lương tháng và bảng lương nhân viên

Ngày 27/12/2026 · Nền `e66376a` · IMPLEMENTED / UAT_PENDING

**Tiền lương → Tính lương → Bảng lương nhân viên** · `/payrolls`

Đã kiểm thử bằng fixture SQLite, MariaDB 10.4.27 cô lập và Chrome với API mô phỏng. Cấu hình ứng dụng trỏ tới `hrm_test` ngoài local. Đối chiếu [DDL](HRM_V2_Payroll_Business.sql) với metadata MariaDB đã ghi nhận ở [Phase 00](phase-00.md). Chưa kết nối datasource ứng dụng, chưa đăng ký quyền hay áp dụng DDL tại đó.

## Quy trình và nguồn

1. Policy kiểm tra quyền trước khi đọc. EmployeeProvider xác định đối tượng trong kỳ, gồm nhân viên vào hoặc nghỉ trong kỳ và người có bảng công tháng. Tài khoản thường dùng cây đơn vị của nhân viên gắn với tài khoản. Lịch sử công tác hoặc bảng công liên kết ngoài phạm vi loại toàn bộ nhân viên khỏi kết quả. Chi tiết còn kiểm tra đúng kỳ, nhân viên và lịch sử gắn với bảng lương.
2. PayrollContextService đọc tối đa 50 người mỗi trang, dùng năm provider của [Phase 04](phase-04.md). Danh sách biến, cách đối chiếu kỳ hiệu lực, nguồn phụ cấp, tiền bảo hiểm và công đã lưu dùng mapping của Phase 04. Công hưởng lương `PaidWorkDay` lấy từ `attendances.paid_work_day`. Công trực, ra trực, phép và tăng ca là đầu vào riêng khi công thức yêu cầu. Ví dụ 7 công đã gồm điều chỉnh trực và phép vẫn là 7 công.
3. Chọn công thức hoạt động dùng chung hoặc thuộc nhóm của lịch sử trong kỳ. Loại `is_bonus` khỏi lương tháng. Bộ kiểm tra Phase 03 kiểm tra mã, kiểu, cú pháp, phụ thuộc, vòng lặp và thứ tự. Biên dịch một lần mỗi nhóm trong lô. Mỗi nhân viên có bộ kết quả riêng, chỉ phần tử thành công được truyền cho phần tử sau. Số dùng BCMath, tối đa 16 chữ số nguyên và làm tròn 4 chữ số lẻ tại từng kết quả. Giữ chuỗi số, ngày ISO, văn bản, Boolean. Đầu vào thiếu, NULL, chuỗi rỗng và số 0 được phân biệt.
4. Preview trả số nhân viên trong phạm vi, số thành công, bỏ qua và lỗi của lô, lịch sử, nhóm, cảnh báo, công thức, đầu vào trực tiếp, kết quả và các khoản đánh dấu lưu tổng hợp. Không ghi nguồn hoặc bảng lương. Thiếu bảng công thì bỏ qua. Bảng công thiếu tổng công, thiếu chi tiết, xung đột hoặc thiếu biến bắt buộc thì chặn. Lỗi gắn với dòng nhân viên và mã phần tử khi xác định được.
5. Mỗi dòng hợp lệ có mã đối chiếu SHA-256 từ người thao tác, context, cấu hình áp dụng, kết quả và phiên bản bảng lương. POST lưu chỉ nhận tháng và ánh xạ ID nhân viên sang mã đối chiếu. Backend đọc lại phạm vi, cấu hình và nguồn, tính lại cả lô và đối chiếu từng dòng. Đổi dữ liệu hoặc phiên bản yêu cầu xem trước lại.
6. Mỗi nhân viên có transaction riêng. Khóa dòng nhân viên trên MariaDB, đọc lại các bảng lương đang hoạt động của nhân viên trong tháng bằng `FOR UPDATE` rồi so với phiên bản đã kiểm tra. Ghi đầy đủ ba bảng hoặc rollback riêng nhân viên đó. Khóa phối hợp các lượt ghi đi qua dịch vụ này. Nguồn được đọc lại theo lô khi bắt đầu lưu. Thay đổi nguồn từ luồng khác sau lần đọc này cần kiểm soát bằng quy trình chốt dữ liệu trước khi chạy.

## Mapping, trạng thái và lịch sử

| Bảng | Cách lưu |
| --- | --- |
| payrolls | Một bản ghi hoạt động cho nhân viên và tháng. `payroll_month` là ngày đầu tháng. Gắn `work_history_id` hợp lệ, trạng thái `Draft`, mã ngẫu nhiên 32 ký tự, `description` chứa tiền tố `HRM_V2_PHASE05:` và phiên bản mới mỗi lượt lưu. Ghi audit tạo và sửa. Chỉ phần tử `is_save_payroll` vào `element1…30/value1…30` theo thứ tự tính. Xóa giá trị các cặp dư bằng NULL khi tính lại. |
| payroll_details | Nhóm chi tiết theo thứ tự ID, tên Chi tiết 1, Chi tiết 2… Mỗi nhóm tối đa 200 vị trí. Dùng lại nhóm khi tính lại. |
| payroll_detail_items | Mọi kết quả thành công, gồm 0, chuỗi rỗng và phần tử trung gian. `slot_no` từ 1 đến 200, `element` tối đa 50 ký tự, `value` tối đa 100 ký tự. Boolean lưu 1/0. Cập nhật hoặc khôi phục slot theo khóa duy nhất, xóa mềm slot và nhóm dư. |

Vượt 30 khoản tổng hợp chặn toàn bộ dòng. Giảm số khoản bật lưu tổng hợp để giữ đầy đủ chi tiết. Vượt 200 phần tử mở nhóm kế tiếp. Chặn giá trị quá dài trước khi ghi. Thao tác **Tính lương** chỉ tạo mới. **Tính lại** yêu cầu đúng một bản nháp do Phase 05 tạo và cùng lịch sử. Khóa, duyệt, thanh toán, trạng thái chưa xác nhận, bản nháp cũ, trùng bản ghi hoặc đổi lịch sử đều bị chặn. Cần xác nhận quy ước trạng thái với chủ nghiệp vụ trước UAT.

Danh sách đọc giá trị master đã lưu và hợp nhất mã giữa các nhóm. Tên, kiểu và thứ tự lấy từ cấu hình tổng hợp hiện tại. Nếu thiếu hoặc khác metadata giữa nhóm, dùng mã và giá trị gốc. Cột số hiển thị tối đa 4 chữ số lẻ. Sắp xếp trong trang, giữ chuỗi tiền chính xác. Dấu — biểu thị thiếu giá trị. Các tùy chọn phiếu lương không quyết định cột danh sách.

Chi tiết đọc trực tiếp các slot đã lưu. Schema gốc chỉ lưu mã và kết quả. [SQL snapshot tùy chọn](../../data/payroll_detail_snapshot_optional.sql) bổ sung năm cột nullable cho tên, kiểu, biểu thức, thứ tự và JSON đầu vào. Dữ liệu cũ giữ NULL. Chỉ các lượt lưu sau khi có đủ năm cột mới có thông tin đối soát. Cần DBA đánh giá dung lượng, khóa DDL, sao lưu và phê duyệt trước khi chạy. Bảo vệ dữ liệu đầu vào theo cùng phạm vi với chi tiết lương.

## Quyền và API

[SQL đăng ký sáu mã](../../data/payroll_monthly_permissions.sql) bổ sung mã còn thiếu. Quản trị viên gán quyền theo vai trò sau khi duyệt. Mỗi quyền thao tác cần `payrolls.view`. Quyền `payrolls.scope_all` chỉ mở rộng phạm vi.

| Endpoint dưới /payrolls | Quyền |
| --- | --- |
| GET trang, get-list, get-options, employee-lookup | payrolls.view |
| GET detail/{id}?payroll_month=YYYY-MM | payrolls.detail |
| POST preview | payrolls.preview |
| POST calculate | payrolls.preview và payrolls.calculate |
| POST recalculate | payrolls.preview và payrolls.recalculate |

Bộ lọc dùng `payroll_month`, `org_structure_id`, `payroll_group_id`, `keyword`, `employee_id` hoặc `employee_ids` tối đa 500 người, `payroll_status` và `page`. Trạng thái `new` chọn người chưa có bảng lương cho preview. Danh sách chỉ hiển thị kết quả đã lưu. Thiếu quyền trả 403, chi tiết ngoài phạm vi trả 404, tham số sai trả 422. Kết quả từng người trả riêng trong lô. Không ghi tiền hoặc đầu vào cá nhân vào log ứng dụng.

## Trường hợp cần xác nhận

- Nhiều lịch sử công tác trong kỳ, gồm chuyển nhóm, chức vụ hoặc đơn vị, bị chặn vì chưa thể phân bổ công tháng theo lịch sử. Với nhiều khoảng lương, chặn công thức dùng `BasicSalaryNew` hoặc `BasicSalaryOld` cho cả kỳ. Chỉ dùng biến theo khoảng đã được Phase 04 cung cấp khi có công thức rõ ràng. Không tự chia theo ngày hoặc tỷ lệ.
- Legacy `D07_PayrollService.cs` dùng `IsSavePayroll` cho master và chia chi tiết theo 200 slot. Phase 05 giữ cả giá trị 0. Cách lấy dòng kỳ trước của legacy chưa đủ để xác định trạng thái, lịch sử và trường hợp nhiều bản ghi. `is_get_back` và `month_get_back` giữ nguyên cấu hình, báo thiếu nguồn kỳ trước và chặn lưu.
- Chờ quy tắc khóa kỳ, trạng thái hợp lệ của dữ liệu cũ, tỷ giá, phụ cấp một phần kỳ, phân bổ lương khi thay đổi giữa kỳ và quy tắc làm tròn nghiệp vụ. Thuế, bảo hiểm chuyên biệt, sản phẩm, thưởng, duyệt, phiếu lương và báo cáo nâng cao nằm ngoài Phase 05.

## Kiểm thử thủ công

1. Trên môi trường test được duyệt, gán quyền và chuẩn bị một nhân viên có lịch sử duy nhất, nhóm và mẫu lương hợp lệ. Tạo mức lương cơ bản 15.000.000 hiệu lực trước tháng, bảng công đã lưu với 27 công chuẩn, 12 công thực tế, 7 công hưởng lương, có chi tiết ngày. Chuẩn bị thêm nhân viên thiếu công, nhân viên chuyển nhóm và nhân viên ngoài cây đơn vị.
2. Trong bộ công thức nhóm tạo `F` kiểu Number, thứ tự 10, biểu thức `BasicSalaryNew * PaidWorkDay / StdWorkDay`. Bật lưu tổng hợp. Tạo `G` thứ tự 20, biểu thức `IF(PaidWorkDay > 0, F + 1, 0)`. Thêm phần tử `ZERO` thứ tự 30 với biểu thức `0`, tắt lưu tổng hợp. Kiểm tra đầu vào ở màn hình Phase 04.
3. Vào bảng lương, chọn tháng, đơn vị, nhóm và nhân viên. Nhấn **Tính lương**, sau đó **Xem trước**. Chọn dòng nhân viên để kiểm tra công thức và đầu vào. Kỳ vọng F = 3888888.8889, G = 3888889.8889, ZERO = 0. Kiểm tra số dòng ba bảng trước và sau preview. Nhân viên thiếu công bị bỏ qua, chuyển nhóm báo lỗi, ngoài phạm vi không xuất hiện.
4. Xác nhận **Lưu kết quả lô này**. Kiểm tra bảng lương nháp, cột động, cuộn ngang, sắp xếp, lọc trạng thái và chi tiết. So sánh ID, lịch sử, audit và giá trị với preview. Với hơn 50 nhân viên, dùng **Lô tiếp theo** hoặc dừng sau lô hiện tại. Khi lọc chưa tính, cập nhật lô sau khi lưu để tránh bỏ sót.
5. Đổi cấu hình giữa preview và lưu để kiểm tra từ chối phiên bản cũ. Mở lại chi tiết và đối chiếu kết quả đã lưu. Dùng **Tính lại** sau preview mới, kiểm tra giữ ID, dọn slot dư. Kiểm tra bản ghi đã khóa bằng fixture và thử tài khoản chỉ xem, thiếu quyền chi tiết hoặc ngoài phạm vi. Kiểm tra hai lượt lưu cùng nhân viên trên hai phiên độc lập.

## Mã nguồn và kiểm thử

- Mới trong `src/` gồm `Controller/PayrollsController.php`, `Model/Table/PayrollsTable.php`, `Policy/PayrollsTablePolicy.php`, `Service/Payroll/PayrollCalculationService.php` và `Service/Payroll/PayrollResultService.php`.
- Mới trong giao diện gồm `templates/Payrolls/index.php`, `templates/element/Payrolls/calculation.php`, `templates/element/Payrolls/detail.php`, `webroot/js/modules/payrolls.js`. Hai SQL riêng trong `data/` được liên kết ở trên.
- Sửa `config/api.php`, `config/menu.php`, `config/routes.php`, `templates/element/PayrollContexts/filters.php`, `src/Service/Payroll/PayrollContextService.php`, `PayrollFormulaService.php` và `Provider/EmployeeProvider.php`.
- Kiểm thử mới `tests/TestCase/Controller/PayrollsTest.php` và `tests/TestCase/Service/Payroll/PayrollResultServiceTest.php`. Tách bộ dữ liệu từ `PayrollContextsTest.php` sang `tests/Support/PayrollContextFixtureTrait.php` để dùng chung, giữ các ca hồi quy Phase 04.
- Cập nhật hồ sơ này, `docs/handover/development-roadmap.md`, `docs/handover/project-status.md`, `docs/migration/migration-progress.md` và `docs/migration/phase-17-readiness-review.md`.

| Kiểm tra | Kết quả |
| --- | --- |
| PHPUnit Phase 05 | 14 test, 119 assertion. Kiểm tra giá trị hỗn hợp, công thức, phụ cấp, công đã lưu, thiếu dữ liệu, quyền, thay đổi nguồn, rollback và giới hạn lưu. |
| PHPUnit Payroll gồm hồi quy Phase 01–04 | 106 test, 1.207 assertion. |
| PHPUnit toàn dự án | 592 test, 7.243 assertion. |
| Truy vấn preview | Fixture 2 và 50 nhân viên có cùng số truy vấn sau khởi tạo. 52 người chia thành 50 và 2. |
| MariaDB 10.4.27 cô lập | DDL gốc, hai lần đăng ký quyền vẫn đủ 6 mã. Hai tiến trình cùng chờ khóa nhân viên, một thành công và một bị từ chối, chỉ một master. Tính lại giữ ID. SQL snapshot giữ giá trị cũ và lưu công thức, đầu vào mới khi tính lại. |
| Chrome headless | jqxGrid, số tiền, 0, sắp xếp cột động, lọc, reset, chi tiết, preview và gửi mã đối chiếu với Axios mô phỏng. |
| Kiểm tra tĩnh | PHP lint 19 file, JS syntax, PHPCS và git diff --check đạt. |

UAT còn mở với dữ liệu lương thực tế, quyền thật, thiết bị người dùng, tải lớn và các quy tắc chưa xác nhận.
