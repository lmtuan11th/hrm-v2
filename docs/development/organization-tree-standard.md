# Tiêu chuẩn cây tổ chức HRM V2

## Dữ liệu và quyền

Cây dùng danh sách cha–con theo ID thực. Mỗi consumer authorize action và áp tập ID hợp lệ trước khi gọi `OrgStructureHierarchyService`. `allowedIds: []` trả rỗng. `null` dành cho action có quyền xem toàn danh mục như OrgStructures. Node ngoài phạm vi bị loại khỏi kết quả và khỏi đường mở rộng descendants. [Hierarchy service](../../src/Service/OrgStructureHierarchyService.php)

| Dùng cho | Contract |
| --- | --- |
| Màn hình cây | `getTree($keyword, $allowedIds)` trả `id,parent_id,code,org_structure_name,order_number,date_start,date_end`. Tìm mã/tên theo collation DB, giữ tổ tiên của node khớp. |
| Dropdown | `getTreeOptions($allowedIds)` trả `id,name,code,parent_id,order_number`. Consumer gọi trong action options đã authorize. |
| Lọc theo một/nhiều nhánh | `getSelfAndDescendantIds($id, $allowedIds)` hoặc `getSelfAndDescendantIdsForMany($ids, $allowedIds)` trả hợp ID hiệu lực. Nếu input lọc hợp lệ nhưng mở rộng rỗng, consumer trả kết quả rỗng. |
| Sửa cha | `canAssignParent($parentId, $nodeId)` đọc graph từ write connection, chặn cha đã xóa/không tồn tại hoặc tạo vòng. Gọi trong transaction ghi. |

Root NULL và 0 quy về root trên projection. Node mồ côi hoặc nhánh có vòng lặp được lên root khi hiển thị. View chi tiết giữ parent_id đã lưu. Thứ tự theo order_number, NULL sau cùng, tên và ID.

## Widget dùng lại

Dùng `webroot/js/common/tree-dropdown.js` với JqxCommon, jqxDropDownButton, jqxTree và jqxCheckBox khi chọn nhiều. Load Common sau JqxCommon và trước module. Mỗi widget cần ID cố định và `treeSelector`. Có thể cấp `searchSelector`, `statusSelector`, `expandSelector`, `collapseSelector` và `clearSelector`. Multi có `checkAllSelector`. Dùng `setDisabled` và `setLoading`.

| Use case | Binding |
| --- | --- |
| Chọn một đơn vị | `TreeDropdownSingle.init` và `data-control="tree-dropdown"`, giá trị là chuỗi ID hoặc rỗng. |
| Lọc nhiều đơn vị | `TreeDropdownMulti.init` và `data-control="tree-dropdown-multi"`. jqxTree dùng three-state. Chọn/bỏ cha áp dụng cho descendants hợp lệ. Parent tự tính từ con có thể hiển thị checked hoặc indeterminate. `getValue()` trả mảng ID đầu nhánh đã chọn, loại ID lặp và parent chỉ tự đổi trạng thái. |
| Tải API và bind hồ sơ | Gọi `setData` trước `FormCommon.setData`. Bind trực tiếp theo `data-field`. `FormCommon.clear`, `FormCommon.reset` và `TreeDropdown.clear` xóa cả lựa chọn và nội dung tìm trong popup. |
| ID lịch sử | Thêm đúng option thuộc bản ghi đã authorize khi vắng trong options hiệu lực. Dùng `disabled: true` và chỉ hiển thị khi bind ID lịch sử. |
| Cập nhật cây | Nạp danh sách mới sau lưu/xóa. Chọn lại node trên cây vừa cập nhật. |

Chọn tất cả áp dụng cho mọi node hợp lệ đã nạp, kể cả node đang khuất do tìm kiếm hoặc thu gọn. Thao tác checkbox phát một `treechange` sau cập nhật của jqxTree. Search và expand/collapse giữ lựa chọn. Khi gửi bộ lọc, API mới mở rộng descendants trong phạm vi được authorize. Consumer có `allowedIds` phải áp cùng phạm vi khi cấp options và khi lọc dữ liệu. Employees hiện yêu cầu `employees.view` và dùng toàn cây hiệu lực theo V1.

OrgStructures dùng jqxTreeGrid và Common CRUD. Menu, nút và API cùng kiểm quyền. Cây chỉ đọc projection cần thiết và escape nhãn. [Template](../../templates/OrgStructures/index.php) · [Common Tree Dropdown](../../webroot/js/common/tree-dropdown.js) · [Đặc tả](../requirements/org-structures.md)

## Cây trong Bootstrap Modal

Đặt trigger và markup panel trong form như các control khác. Khởi tạo một lần theo ID. Common đưa popup của jqx thành con trực tiếp của `.modal`, giữ ô tìm và cây trong Bootstrap focus trap đồng thời tránh `overflow` của `.modal-body` và `.modal-content`. Với Search Panel và Full-page, Common dùng popup mặc định của jqx.

Common đo `getBoundingClientRect()` của trigger và Modal lúc mở. Cạnh trái bám trigger trong giới hạn viewport. Popup mở xuống khi đủ chỗ hoặc đổi hướng khi phía trên rộng hơn. Sau khi đo phần tìm kiếm, nút và thông báo, Common cấp chiều cao còn lại cho jqxTree để các node cuộn độc lập.

Common refresh trigger ở `shown.bs.modal`, đóng popup ở `hide.bs.modal` và `hidden.bs.modal`, khi cuộn vùng chứa hoặc resize. Cuộn trong chính cây giữ popup mở. Tab từ trigger đang mở đưa focus vào popup. Escape từ popup đóng cây và trả focus về trigger. Tránh gắn handler riêng để đặt tọa độ hoặc vô hiệu hóa focus trap của Bootstrap. [Fixture Modal](../../tests/browser/tree-dropdown-modal.html) · [Fixture chọn đơn và nhiều](../../tests/browser/tree-dropdown.html)
