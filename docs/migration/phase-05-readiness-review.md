# Phase 5 — Readiness Review cho Organization Management

Phase 4.4 đã chuẩn bị lookup chỉ đọc trên các bảng đã xác minh và hồi quy 18 danh mục. **Sẵn sàng cho đặc tả và phát triển ngoại tuyến của Phase 5 khi được duyệt.** Kết nối, quyền hữu hiệu, ghi và nghiệm thu runtime còn mở. Phạm vi Phase 5 gồm Companies, Locations và OrgStructures. [Báo cáo Phase 4.4](phase-04-04-master-data-review.md)

| Consumer / field | Nguồn và nhãn | Điều kiện, cha và thứ tự | Trạng thái |
| --- | --- | --- | --- |
| OrgStructures.`parent_id` | `org_structures.org_structure_name` | Tree projection ID/tên/mã/parent_id. Hiệu lực 0/NULL. V1 hierarchy mở rộng cấp con bằng tập ID đã thăm. Chốt scope nhánh và xử lý mồ côi/chu trình. | Cây và endpoint chờ Phase 5. |
| OrgStructures.`manager_id`, `senior_manager_id` | `employees.employee_name` | Sắp tên/ID sau lọc phạm vi người quản lý và hiệu lực, theo Policy tương ứng. | NEEDS_REVIEW về scope và dữ liệu nhân viên tối thiểu trước Phase 6. |
| OrgStructures.`region_id` | `regions.region_name` | 0/NULL, tên/ID, qua OptionService trên Table đã có. | Nguồn Batch 2 sẵn sàng ngoại tuyến. |
| OrgStructures.`company_id` | `companies.company_name` | 0/NULL, tên/ID, chỉ projection tối thiểu sau scope công ty. | DDL xác nhận. Định danh, quyền và endpoint chờ Phase 5. |
| OrgStructures.`location_id`, Employees.`location_id` | `locations.location_name` | 0/NULL, tên/ID theo phạm vi địa điểm được duyệt. | DDL xác nhận. Consumer chờ Phase 5/6. |
| OrgStructures.`province_id/district_id/ward_id` | `provinces/districts/wards.name` | 0, tên/ID, tỉnh độc lập, huyện thuộc tỉnh, xã thuộc huyện. | Backend lookup PASS ngoại tuyến. |
| Locations.`country_id/province_id/district_id/ward_id` | Bốn bảng địa chỉ, dùng `name` | 0, tên/ID, quốc gia → tỉnh → huyện → xã. Chốt cách bind ID lưu và địa chỉ chi tiết. | Backend lookup PASS ngoại tuyến. |
| Companies.`insurance_unit_id` | Quan hệ logic ghi trong snapshot | Chưa đủ bằng chứng cho nguồn lựa chọn hoặc quyền. | NEEDS_REVIEW trước khi thêm dropdown. |

Nguồn [OrgStructuresController V1](../../../hrm/src/Controller/OrgStructuresController.php) · [OrgStructuresTable V1](../../../hrm/src/Model/Table/OrgStructuresTable.php) · [OrgStructureHierarchyService V1](../../../hrm/src/Service/OrgStructureHierarchyService.php) · [Catalog V1](../../../hrm/src/Service/EmployeeMasterCatalogConfig.php).

## Điều kiện tích hợp và nghiệm thu

1. Xác minh hostname/port, driver và schema hiệu lực. Đối chiếu schema/permissions chỉ đọc trên endpoint được phép. Xác minh datasource độc lập trước khi test lưu/xóa và khóa. Hoàn tất các hạng mục nghiệm thu Phase 4 liên quan đến consumer Organization. [Tổng kết Phase 4](phase-04-master-data-summary.md)
2. Chốt ai xem nhánh nào, ai gán người quản lý, quyền công ty/địa điểm và phân quyền các trường công ty như tài khoản và bảo hiểm. Quyền `org_structures.*` có đối chiếu V1, quyền Companies/Locations cần chốt theo use case và catalog thật. Lookup theo consumer giữ projection tối thiểu. [Mapping quyền](permission-mapping.md)
3. Nghiệm thu cây qua nhánh con, node thiếu cha, chu trình, reparent và cấm xóa nhánh còn tham chiếu. Kiểm dropdown địa chỉ đủ ba cấp, địa chỉ cũ và đổi cha. Nếu Phase 5 yêu cầu ghi hai cấp, xác minh nguồn và phiên bản trước khi triển khai luồng đó. [Nghiệp vụ địa chỉ](../business/address-management.md)
4. Bàn giao contract chọn công ty/địa điểm/đơn vị theo scope, dữ liệu nguồn đã xác minh và hành vi giữ ID cũ cho Phase 6. [Checklist Phase 6](phase-06-dependency-checklist.md)
