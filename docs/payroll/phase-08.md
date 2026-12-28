# Payroll Phase 08 — Duyệt, khóa và lịch sử bảng lương

28/12/2026 · Nền `b0273bc` · [Roadmap](../handover/development-roadmap.md). Đối chiếu hồ sơ [00](phase-00.md), [01](phase-01.md), [02](phase-02.md), [03](phase-03.md), [04](phase-04.md), [05](phase-05.md), [06](phase-06.md), [07](phase-07.md) và [DDL nghiệp vụ](HRM_V2_Payroll_Business.sql). Metadata MariaDB local đã lưu ở Phase 00. Cấu hình hiện tại trỏ ra ngoài local. Kiểm thử trên dữ liệu cô lập.

## 08A · Đã triển khai và kiểm thử service

`PayrollWorkflowService` dùng trạng thái `Draft` của Phase 05 cho kết quả đã tính. Chưa tính là trạng thái hiển thị. Không chuyển đổi giá trị cũ.

| Thao tác | Từ | Đến | Điều kiện |
| --- | --- | --- | --- |
| Duyệt | Draft | Approved | Kết quả, snapshot và nguồn khớp |
| Hủy duyệt | Approved | Draft | Lý do bắt buộc |
| Khóa | Approved | Locked | Đối soát lại ngay trước khi khóa |
| Mở khóa | Locked | Approved | Lý do bắt buộc, hủy duyệt riêng nếu cần tính lại |

Mỗi dòng thuộc một nhân viên và tháng. Chọn bảng lương hoặc phạm vi lọc, xem trước và xác nhận bằng token gắn với người thao tác, phạm vi, hành động và phiên bản. Khóa nhân viên, kiểm tra tất cả bảng lương của người đó trong kỳ và xác nhận lại phạm vi trong transaction. Các trạng thái NULL, thanh toán và giá trị chưa xác nhận được bảo vệ. 3 test / 44 assertion trên SQLite. Tiếp tục 08B kiểm tra bảo vệ dữ liệu, audit và đồng thời. 08C chờ API và giao diện.

## 08B · Đã triển khai bảo vệ và ghi lịch sử

Luồng ghi duy nhất là `PayrollCalculationService` → `PayrollResultService` và `PayrollWorkflowService`. Các nhánh dùng transaction cùng khóa nhân viên, đọc lại bảng lương với FOR UPDATE trên MariaDB và kiểm tra cả kỳ, kể cả khi lịch sử khác. Không có API sửa, xóa, import hay command thay thế kết quả. Chỉ `Draft` do V2 tạo được tính lại. Mỗi lượt tính và chuyển trạng thái ghi cùng transaction vào `payroll_action_logs`. Lỗi ghi audit hoàn tác cả thay đổi. ID sự kiện mới nhất nằm trong token để vô hiệu hóa preview cũ kể cả khi trạng thái quay về ban đầu.

Không tìm thấy audit dùng chung phù hợp. [Đối chiếu chỉ đọc](../../data/payroll_phase08_preflight.sql) · [DDL bảng lịch sử](../../data/payroll_phase08_proposal.sql) · [Snapshot Phase 05](../../data/payroll_detail_snapshot_optional.sql) · [Quyền Phase 08](../../data/payroll_phase08_permissions.sql). Bảng lịch sử lưu ID bảng lương, hành động, trạng thái, lý do, người thực hiện, thời điểm và hai dấu SHA-256. Không sao chép tiền lương hoặc hồ sơ thuế. Dấu nguồn bao gồm context, cấu hình áp dụng và bước tính. Dấu kết quả bao gồm định danh kỳ, master và chi tiết theo slot cùng snapshot. Lịch sử ghi thao tác, không hỗ trợ khôi phục phiên bản cũ.

`current` khớp nguồn. `stale` cần đối soát. `invalid` có sai lệch kết quả hoặc trùng. `unverified` thiếu bằng chứng. `frozen` giữ kết quả đã khóa, chỉ kiểm tra tính toàn vẹn. Thiếu bảng lịch sử thì giữ luồng Phase 05–07 và chặn workflow. Bản Draft cũ cần tính lại sau khi có đủ snapshot và lịch sử. Khóa theo nhân viên, không đóng toàn kỳ. Khoản thưởng Monthly/Transfer được kiểm tra tại kỳ nhận, Separate độc lập. Xác nhận kỳ Phase 06 vẫn phục vụ bảo hiểm và thuế.

SQLite đạt 6 test / 64 assertion. MariaDB 10.4.27 cô lập trên bản sao fixture Phase 05 kiểm tra DDL, chạy SQL quyền hai lần giữ 11 mã tổng cộng. Hai lượt duyệt đồng thời chỉ ghi một lần. Duyệt cạnh tranh với tính lại chỉ một lượt thành công. Khi khóa cùng yêu cầu tính lại, yêu cầu tính lại bị chặn ngay từ trạng thái Approved. Cả ba lần giữ một header. Tiếp tục 08C với màn hình, quyền và regression.

## 08C · API, phân quyền và giao diện

Màn hình **Tiền lương → Tính lương → Bảng lương nhân viên** tại `/payrolls`. Lọc theo tháng, từ khóa, nhân viên, bộ phận theo kỳ, nhóm lương và trạng thái. `new` lấy nhân viên chưa có bảng lương. `stale` lọc các bản Draft có thể tính lại nhưng lệch nguồn hoặc thiếu bằng chứng. Các cột tiền giữ chuỗi số. Lịch sử jqxGrid sắp theo thời gian và ID giảm dần, gồm thời gian, người thực hiện, hành động, trước, sau và lý do. Người thực hiện lấy tên hiển thị hiện tại hoặc ID nếu tài khoản không còn.

| Quyền bổ sung | API | Ý nghĩa |
| --- | --- | --- |
| payrolls.approve | POST /payrolls/approve | Duyệt |
| payrolls.revoke_approval | POST /payrolls/revoke-approval | Hủy duyệt |
| payrolls.lock | POST /payrolls/lock | Khóa |
| payrolls.unlock | POST /payrolls/unlock | Mở khóa |
| payrolls.audit_view | GET /payrolls/audit/{id}?payroll_month=YYYY-MM | Xem lịch sử |

Tất cả yêu cầu `payrolls.view`. Dùng lại `payrolls.detail`, `payrolls.preview`, `payrolls.calculate`, `payrolls.recalculate` và `payrolls.scope_all` theo Phase 05. Mỗi thao tác có quyền riêng. POST `/payrolls/workflow-preview` kiểm tra quyền của hành động tương ứng. Gửi `action`, `filters` và `payroll_ids` dạng danh sách. Danh sách rỗng dùng toàn bộ kết quả đã lưu theo bộ lọc. Khi xác nhận, gửi cùng `filters`, `tokens` theo ID bảng lương và `reason`. Token null là dòng bỏ qua. Mỗi bảng lương được xác nhận lại riêng. Dòng mới phát sinh sau preview không thuộc tập đã chọn. Hết quyền, thay đổi nguồn hay trạng thái làm token mất hiệu lực. Kết quả báo số thành công, bỏ qua và thất bại, kèm lý do từng dòng.

### Điều kiện triển khai và kiểm thử thủ công

1. Chọn môi trường được phép, sao lưu, chạy SQL đối chiếu chỉ đọc. Xác minh InnoDB, kiểu ID, trạng thái cũ, bản ghi trùng, quyền hiện có và năm cột snapshot. Nếu chưa có cả năm cột, dùng SQL Phase 05 sau phê duyệt. Nếu thiếu một phần, đối chiếu trước khi áp dụng. DDL lịch sử chỉ chạy một lần khi chưa có bảng. Đăng ký năm quyền mới, sau đó gán thủ công theo vai trò. Chưa áp dụng SQL trên database ứng dụng.
2. Tạo bảng lương mẫu có ít nhất một phần tử lưu tổng hợp, ví dụ `PaidWorkDay`, kiểm tra chi tiết và đối soát. Với bản Draft cũ, tính lại để tạo snapshot và dấu đối soát. Xác minh trạng thái Chưa tính không tạo bản ghi.
3. Chọn một hoặc nhiều dòng, mở Thao tác → Duyệt lương. Bỏ chọn để thử theo toàn bộ bộ lọc. Kiểm tra tháng, đơn vị, nhóm, số được chọn, điều kiện và kết quả từng dòng. Thử gửi lại token, dùng tài khoản thiếu quyền hoặc đổi đơn vị trước khi xác nhận.
4. Thay đổi nguồn trước khi duyệt và sau khi duyệt. Kiểm tra cảnh báo, thử khóa, hủy duyệt có lý do và tính lại. Đối chiếu master, chi tiết và snapshot. Khóa một phần nhóm, thử tạo hoặc tính lại cùng nhân viên, sau đó kiểm tra người khác vẫn tính được.
5. Thử mở khóa bằng tài khoản thiếu quyền, lý do trống, rồi bằng tài khoản có quyền và lý do hợp lệ. Xác minh trở về Approved. Hủy duyệt để về Draft. Mở lịch sử bằng biểu tượng đồng hồ, kiểm tra thứ tự và người thao tác. Thử tải trực tiếp lịch sử ngoài phạm vi.
6. Kiểm tra thưởng chuyển kỳ tại tháng nhận đã khóa. Thử ghi thưởng riêng và xác minh bảng lương không đổi. Kiểm tra mức thuế, bảo hiểm, phiếu công và phụ cấp từ nguồn thử nghiệm đã xác nhận.

### Giới hạn

Phạm vi khóa là các bảng lương đã chọn. Nếu cần đóng kỳ để chặn cả nhân viên chưa có bảng lương, cần đặc tả riêng cho khóa theo tháng và phạm vi, chẳng hạn một bảng quản lý kỳ có khóa duy nhất theo tháng và phạm vi, trạng thái, người khóa và thời điểm. Chưa bổ sung cấu trúc này. Dấu đối soát kiểm tra dữ liệu khi đọc và khi duyệt/khóa, không khóa nguồn dùng chung. Chưa có thanh toán, phục hồi phiên bản, duyệt nhiều cấp hoặc Phase 09. Dữ liệu legacy cần chủ nghiệp vụ xác nhận trước khi xử lý. UAT, áp dụng DDL và phân quyền ứng dụng chờ phê duyệt.

### Kiểm thử 08C và bàn giao

- Phase 08 đạt 10 test / 138 assertion. Bao gồm ma trận chuyển trạng thái, quyền trực tiếp, phạm vi, lý do bắt buộc, token cũ, giao dịch lỗi, nhiều lịch sử, nguồn thay đổi và bảo vệ thưởng.
- Payroll đạt 144 test / 1.653 assertion. Toàn bộ PHPUnit đạt 630 test / 7.689 assertion trên PHP 8.2.0. Kiểm tra cú pháp 12 file PHP, JavaScript với V8 và `git diff --check` đạt.
- Chrome headless với API mô phỏng kiểm tra jqxGrid, chọn dòng, giới hạn theo trạng thái, lịch sử, xem trước, xác nhận duyệt và yêu cầu lý do khi hủy duyệt. Đã sửa biến bộ lọc trùng tên với tập lựa chọn.
- SQL thử nghiệm trên MariaDB cô lập. Chưa kiểm tra quyền, dữ liệu hay tải đồng thời của ứng dụng thực.

**Thêm mới (9 file)**

- `data/payroll_phase08_permissions.sql`
- `data/payroll_phase08_preflight.sql`
- `data/payroll_phase08_proposal.sql`
- `docs/payroll/phase-08.md`
- `src/Service/Payroll/PayrollActionHistory.php`
- `src/Service/Payroll/PayrollWorkflowService.php`
- `templates/element/Payrolls/workflow.php`
- `tests/TestCase/Controller/PayrollPhase08Test.php`
- `tests/TestCase/Service/PayrollWorkflowTest.php`

**Chỉnh sửa (13 file)**

- `config/api.php`
- `docs/handover/ai-project-context.md`
- `docs/handover/development-roadmap.md`
- `docs/handover/project-status.md`
- `docs/migration/migration-progress.md`
- `docs/migration/phase-17-readiness-review.md`
- `src/Controller/PayrollsController.php`
- `src/Model/Table/PayrollsTable.php`
- `src/Policy/PayrollsTablePolicy.php`
- `src/Service/Payroll/PayrollCalculationService.php`
- `src/Service/Payroll/PayrollResultService.php`
- `templates/Payrolls/index.php`
- `webroot/js/modules/payrolls.js`
