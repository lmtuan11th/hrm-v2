# Cơ cấu tổ chức và lịch sử hiệu lực

## Cơ cấu hiện tại

OrgStructures dùng parent_id làm cây, có lookup quản lý, khu vực, địa giới, công ty và địa điểm theo metadata. Company và Department chỉ có dấu vết alias từ OptionService. Locations có Table/Entity và dùng trong hồ sơ, chưa thấy màn hình quản trị. Duy trì mã/ID thực, quy tắc root và quan hệ cha trong lúc đối chiếu dữ liệu. [OrgStructures](../requirements/org-structures.md) · [OptionService](../../../hrm/src/Service/OptionService.php)

- EmployeeMasterCatalogService::validateOrgStructure kiểm date_start/date_end đúng YYYY-MM-DD HH:mm:ss và thứ tự hai mốc. District phải thuộc Province, Ward phải thuộc District. Duyệt theo chuỗi parent để chặn node tự trỏ hoặc chu trình. [Service::validateOrgStructure](../../../hrm/src/Service/EmployeeMasterCatalogService.php#L146)
- canSoftDelete kiểm bản ghi tham chiếu dựa theo danh mục khai báo nguồn, gồm quan hệ parent. Xác minh DB thật có ràng buộc và điều kiện nếu node có lịch sử đã xóa mềm. [Service::canSoftDelete](../../../hrm/src/Service/EmployeeMasterCatalogService.php#L227)
- OrgStructureHierarchyService mở rộng cả node được chọn và cấp dưới, trên rows is_deleted=0 hoặc null. Bỏ root ID không tồn tại, duyệt với visited để tránh chu trình. Employees tìm theo hợp của nhiều nhánh; form chọn một đơn vị. [Hierarchy service](../../../hrm/src/Service/OrgStructureHierarchyService.php#L31) · [EmployeesController::getList](../../../hrm/src/Controller/EmployeesController.php#L107)

## Lịch sử và phân công

WorkHistories.employee_id và org_structure_id ghi quan hệ theo date_effective. AttendanceLegacyRoster chọn lịch sử gần nhất tính đến ngày và dùng OrgRoster theo đơn vị lịch sử nếu không có roster cá nhân. AttendanceCalculationService đưa WorkHistory có hiệu lực đến cuối kỳ vào header. DutyCatalogService còn lọc date_expiry nếu schema có cột và kiểm AttGrades theo ngày quyết định. Cây hiện tại và lịch sử tổ chức là hai nguồn khác nhau. [Roster](../../../hrm/src/Service/AttendanceLegacyRoster.php#L22) · [Calculate](../../../hrm/src/Service/AttendanceCalculationService.php#L211) · [Duty scope](../../../hrm/src/Service/DutyCatalogService.php#L299)

Phase chuyển đổi cần xác nhận writer WorkHistories, trường hợp hiệu lực cùng ngày, có expiry, root 0/null, và phân quyền tổ chức cho dữ liệu cũ. Hai nhóm phép thử gồm cây root/con/chu trình/địa giới, và điều chuyển cùng một employee có đơn vị hiện tại khác lịch sử rồi đối chiếu cả ba consumer. **NOT_TESTED**. [WorkHistories](../requirements/work-histories.md) · [Hồ sơ Employees](employee-profile.md)
