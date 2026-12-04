# OrgRosters — Lịch làm việc đơn vị

Màn hình độc lập tại `/org-rosters`, dưới nhóm Chấm công. Lưới có phân trang, trạng thái tải/trống và cột Thao tác ghim đầu. Thêm, sửa và xem dùng cùng biểu mẫu Modal. Kiểm dữ liệu trên [schema tham chiếu](../../data/reference/hrm.sql) và [mapping trường](../migration/roster-field-mapping.md).

| GET danh sách | Bộ lọc | Nội dung lưới sau cột thao tác |
| --- | --- | --- |
| `/org-rosters/get-list` | Mã lịch và một đơn vị chính xác qua cây | Mã, tên đơn vị, ngày giờ hiệu lực, trạng thái |

## Biểu mẫu

Một đơn vị được chọn bằng TreeDropdownSingle và một ngày giờ hiệu lực. Hai trường bắt buộc. Mỗi bản ghi chứa 14 ô: bảy thứ cho tuần ISO lẻ, bảy thứ cho tuần ISO chẵn. Hai lịch cùng đơn vị và cùng DATETIME bị từ chối. Đơn vị khác có thể dùng cùng thời điểm, và cùng đơn vị có thể có mốc khác trong cùng ngày.

Cây dùng chung cho form và filter, với một ID cho mỗi thao tác. Quyền xem lịch đơn vị cho phép lấy cây tên/ID để chọn và xem tên đơn vị lưu trữ của bản ghi. Cách chọn ca từ WorkHistory được đặc tả riêng.

Mã và trạng thái là chuỗi 32 ký tự. Ghi chú giới hạn 100 ký tự. Các trường này và ô ca là tùy chọn. Mã đã có hiệu lực bị từ chối nếu trùng. Ca mới phải còn hiệu lực. Xem và PUT giữ dữ liệu ca lịch sử đã lưu, kể cả ca đã xóa và ô có giá trị 0. Khi thực sự bỏ chọn, ô ca được lưu NULL. [Nghiệp vụ](../business/roster-management.md) · [Quy tắc hiệu lực](../business/roster-effective-dates.md)

## API và quyền

| Action | Method / URL | Quyền |
| --- | --- | --- |
| Màn hình | GET `/org-rosters` | `org_rosters.view` |
| Danh sách, tùy chọn | GET `/org-rosters/get-list`, `/org-rosters/get-options` | `org_rosters.view` |
| Chi tiết | GET `/org-rosters/view/{id}` | `org_rosters.view` |
| Thêm | POST `/org-rosters/add` | `org_rosters.create` |
| Sửa một phần | PUT `/org-rosters/edit/{id}` | `org_rosters.edit` |
| Xóa mềm | DELETE `/org-rosters/delete/{id}` | `org_rosters.delete` |

Lỗi theo hợp đồng API V2 gồm 400 cho đầu vào/ID không hợp lệ, 403 quyền, 404 bản ghi không còn hiệu lực, 405 HTTP method, 409 mã trùng và 422 lỗi trường hoặc tham chiếu. PUT chỉ đổi trường nghiệp vụ xuất hiện trong request. Khi xóa, hệ thống lưu cờ và audit của chính bản ghi lịch. [Controller V2](../../src/Controller/OrgRostersController.php) · [Policy V1](../../../hrm/src/Policy/OrgRostersTablePolicy.php) · [Xử lý CRUD V1](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php)

## Nghiệm thu

Kiểm quyền từng action, lọc theo mã và một đơn vị cha hoặc con, xem thông tin lịch sử, sửa một trường và tải lại chi tiết. Thử trùng đơn vị/thời điểm và hai đơn vị cùng thời điểm, ca đã xóa, xóa mềm và lỗi lưu. Thực hiện thao tác ghi trên datasource test độc lập. [Kết quả Phase 11](../migration/phase-11-roster-management-review.md)
