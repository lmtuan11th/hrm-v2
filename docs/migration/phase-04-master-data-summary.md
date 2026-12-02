# Tổng kết Phase 4 — Master Data

| Phase | Module | Trạng thái |
| --- | --- | --- |
| 4.1 | Ethnics (1) | Người dùng đã nghiệm thu giao diện và tổ chức màn hình. CRUD MySQL/MariaDB và quyền live còn chờ xác minh. |
| 4.2 | Religions, Educations, Graduations, LaborTypes, LaborForms, ReasonResigns, EmployeeLevels, EmployeeGroups, EmployeeTypes (9) | READY_FOR_MANUAL_ACCEPTANCE. Kết quả riêng 122 test, 923 assertion và Chrome với API mô phỏng. |
| 4.3 | JobTitles, Positions, Regions, RewardTypes, DisciplineTypes, FaultTypes, ContractTypes, AppContractTypes (8) | READY_FOR_MANUAL_ACCEPTANCE. Bằng chứng source, kiểm thử và catalog quyền ở báo cáo Batch 2. |
| 4.4 | Lookup địa chỉ, quốc tịch, ngân hàng, loại giấy tờ và ngạch/bậc lương (0 màn hình mới) | READY_FOR_MANUAL_ACCEPTANCE. Hồi quy 158 test, 1.411 assertion. Lookup ba cấp đã kiểm ngoại tuyến, địa chỉ hai cấp chờ nguồn. |

Tổng cộng **18 danh mục** có màn hình độc lập, quy tắc quyền ở server và modal dùng chung trong từng màn hình. Phase 4 dựa trên các bảng hiện có của `hrm`. Những nhóm khác nhau về kiểu ID/audit, cờ xóa, unique và tham chiếu được giữ theo DDL và V1. [Ethnics](phase-04-01-ethnics-review.md) · [Batch 1](phase-04-02-master-data-review.md) · [Batch 2](phase-04-03-master-data-review.md)

## Điều kiện để bắt đầu Phase 5

1. Xác minh schema và permission catalog trên endpoint đã duyệt. Ghi kết quả nghiệm thu danh mục liên quan và vòng đời CRUD trên datasource độc lập trước khi mở ghi.
2. Chốt lookup theo scope của Companies, Locations và OrgStructures, gồm tree, người quản lý, công ty, địa điểm và địa chỉ.
3. Chốt nguồn và mapping địa chỉ hai cấp nếu thuộc phạm vi cần ghi. Lập fixture lưu địa chỉ lịch sử trước khi chuyển Organization/Employees. [Readiness Phase 5](phase-05-readiness-review.md) · [Nghiệp vụ địa chỉ](../business/address-management.md)

Phase 6 nhận checklist hồ sơ. Phase 7 và 8 nhận dependencies giấy tờ và hợp đồng. Các phase tiếp tục theo phê duyệt riêng. [Review 4.4](phase-04-04-master-data-review.md) · [Checklist Phase 6](phase-06-dependency-checklist.md) · [Phụ thuộc Phase 7/8](module-dependencies.md#dependencies-phase-7-và-8)
