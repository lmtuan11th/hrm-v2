# Rosters — Lịch làm việc nhân viên

Màn hình độc lập tại `/rosters`, dưới nhóm Chấm công. Lưới có phân trang, trạng thái tải/trống và cột Thao tác ghim đầu. Thêm, sửa và xem dùng cùng biểu mẫu Modal. Kiểm dữ liệu trên [schema tham chiếu](../../data/reference/hrm.sql) và [mapping trường](../migration/roster-field-mapping.md).

| GET danh sách | Bộ lọc | Nội dung lưới sau cột thao tác |
| --- | --- | --- |
| `/rosters/get-list` | Mã lịch, nhân viên, loại lịch | Mã, tên nhân viên, loại lịch, ngày giờ bắt đầu/kết thúc, trạng thái |

## Biểu mẫu

Một nhân viên, loại `Daily`, `Switch` hoặc `Off`, giờ bắt đầu và kết thúc, bảy ô ca theo thứ. Bốn trường đầu bắt buộc khi tạo. Ngày giờ kết thúc phải bằng hoặc sau bắt đầu. Kiểm trùng đúng tổ hợp nhân viên, loại, bắt đầu và kết thúc. Lịch chồng lấn khác tổ hợp hợp lệ.

Employee Lookup dùng `/employees/lookup?context=rosters` và kiểm quyền `rosters.view`. Khi mở lịch đã lưu, bản ghi liên kết cũ được gắn bằng ID/tên đã có. Giá trị NULL của ngày kết thúc lịch sử giữ nguyên khi PUT bỏ qua trường.

Mã và trạng thái là chuỗi 32 ký tự. Ghi chú giới hạn 100 ký tự. Các trường này và ô ca là tùy chọn. Mã đã có hiệu lực bị từ chối nếu trùng. Ca mới phải còn hiệu lực. Xem và PUT giữ dữ liệu ca lịch sử đã lưu, kể cả ca đã xóa và ô có giá trị 0. Khi thực sự bỏ chọn, ô ca được lưu NULL. [Nghiệp vụ](../business/roster-management.md) · [Quy tắc hiệu lực](../business/roster-effective-dates.md)

## API và quyền

| Action | Method / URL | Quyền |
| --- | --- | --- |
| Màn hình | GET `/rosters` | `rosters.view` |
| Danh sách, tùy chọn | GET `/rosters/get-list`, `/rosters/get-options` | `rosters.view` |
| Chi tiết | GET `/rosters/view/{id}` | `rosters.view` |
| Thêm | POST `/rosters/add` | `rosters.create` |
| Sửa một phần | PUT `/rosters/edit/{id}` | `rosters.edit` |
| Xóa mềm | DELETE `/rosters/delete/{id}` | `rosters.delete` |

Lỗi theo hợp đồng API V2 gồm 400 cho đầu vào/ID không hợp lệ, 403 quyền, 404 bản ghi không còn hiệu lực, 405 HTTP method, 409 mã trùng và 422 lỗi trường hoặc tham chiếu. PUT chỉ đổi trường nghiệp vụ xuất hiện trong request. Khi xóa, hệ thống lưu cờ và audit của chính bản ghi lịch. [Controller V2](../../src/Controller/RostersController.php) · [Policy V1](../../../hrm/src/Policy/RostersTablePolicy.php) · [Xử lý CRUD V1](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php)

## Nghiệm thu

Kiểm quyền từng action, lọc theo mã và nhân viên/loại, xem thông tin lịch sử, sửa một trường và tải lại chi tiết. Thử trùng tổ hợp và khoảng chồng lấn khác tổ hợp, ca đã xóa, xóa mềm và lỗi lưu. Thực hiện thao tác ghi trên datasource test độc lập. [Kết quả Phase 11](../migration/phase-11-roster-management-review.md)
