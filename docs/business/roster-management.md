# Quản lý lịch làm việc

| Nguồn | Trách nhiệm |
| --- | --- |
| Rosters | Lịch cá nhân theo khoảng DATETIME, dạng Daily, Switch, Off và bảy ô ca tuần. |
| OrgRosters | Lịch đơn vị theo mốc DATETIME và 14 ô ca, chia theo tuần ISO lẻ/chẵn. |
| Shifts | Cung cấp ID, tên, giờ làm, giờ nghỉ, giờ đêm, cửa sổ log và thông số của ca. |
| Employees | Hồ sơ và liên kết nhân viên của lịch cá nhân. `employees.org_structure_id` là đơn vị hiện tại. |
| WorkHistories | Ảnh chụp đơn vị theo thời điểm. `work_histories.org_structure_id` và `date_effective` là đầu vào của nhánh chọn lịch đơn vị. |
| AttGrades và AttGradeTypes | Phân công và cấu hình tính công độc lập với chọn lịch và slot ca. |

Cả hai lịch lưu ca trong các cột của chính bản ghi. Một ngày có tối đa một slot được chọn. Chủ nhật dùng quy tắc như những ngày khác. OrgRoster liên kết trực tiếp với đơn vị và ca. Việc chọn đơn vị cha cho phép xem hoặc cấu hình lịch của đúng đơn vị đó. Bộ chọn ca lý giải dữ liệu hiện có ở tài liệu riêng. [Đặc tả Rosters](../requirements/rosters.md) · [Đặc tả OrgRosters](../requirements/org-rosters.md) · [Quy tắc chọn ca](roster-resolution-rules.md)

## Ghi và lưu dữ liệu lịch sử

`AttendanceCatalogService::validate()` kiểm mã còn hiệu lực, các tham chiếu và khóa nghiệp vụ. `canSoftDelete()` kiểm những danh mục nguồn đang được sử dụng, gồm Shifts. Đối với hai bảng lịch, xóa mềm tác động vào một bản ghi; xét cờ 0 và NULL khi đọc. V2 dùng allowlist cho hai bảng, ghi audit chuỗi, giữ field vắng trong PUT, và kiểm ca mới qua quy tắc tham chiếu. Chỉnh lịch chỉ lưu bản ghi lịch. [Service V1](../../../hrm/src/Service/AttendanceCatalogService.php) · [Mapping](../migration/roster-field-mapping.md)

Màn hình dùng tên ca/nhân viên/đơn vị, giữ các liên kết lưu trữ đã có khi mở bản ghi. Slot chưa gán có thể NULL hoặc 0 trong dữ liệu cũ. Một lựa chọn ca mới dùng ID dương còn hiệu lực; thao tác bỏ chọn ghi NULL. `status` là mã văn bản tự nhập, độc lập với cờ xóa mềm. [Lịch sử công tác](work-history-management.md) · [Cách xử lý giờ ca](shift-time-handling.md)
