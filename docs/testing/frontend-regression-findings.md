# Phase 16.3 — Frontend findings

| ID | Mức / loại | Phạm vi | Tái hiện và kết quả trước sửa | Root cause | Fix và bằng chứng sau sửa |
| --- | --- | --- | --- | --- | --- |
| P16-23 | P1 · FRONTEND_SECURITY_RISK | Dropdown hiển thị labels từ danh mục, lookup và record lịch sử. Hai asset jqxWidgets. | Dùng label fixture có thẻ b vô hại. Popup tạo node HTML, probe thấy cả node tạm trong mutation. Kỳ vọng label đúng nguyên văn và không tạo phần tử. | jqxDropDownList đo và đưa label/value/title qua HTML. jqxListBox dùng innerHTML cho label/value ở hiển thị và đo. Highlight cũng tạo HTML từ nhãn thô. | Dùng text setter cho label/value/title dạng dữ liệu. Highlight escape từng đoạn, chỉ chèn markup highlight đã định trước. Giữ nhánh HTML đặt chủ ý và API/phiên bản hiện có. Chrome PASS các check giữ nguyên chuỗi, không tạo DOM node và giữ ID 0. |
| P16-24 | P2 · DATA_PRESENTATION_BUG | Employees list/profile, OrgStructures, Positions, JobTitles, ContractTypes. | Employees filter location chọn ID 7. Request data giữ 7 nhưng trên control hiển thị chỉ số 1 thay nhãn Cơ sở tổng hợp. Placeholder từng hiện chỉ số -1. | Callback hai tham số dùng chung cho renderer và selectionRenderer. jqxWidgets gọi selectionRenderer(element, index, label, value). | Sáu consumer bỏ callback trùng chức năng, dùng đường render label mặc định đã sửa. Chrome xác nhận nhãn và ID 7. |
| P16-25 | P3 · GRID_BUG | Ethnics và RewardTypes, cấu hình initGrid. | Ở hai trang standard CRUD, vị trí visibleindex của Thao tác khác 0. Trên grid rộng phải cuộn đến cuối để thấy nút. | Cột được khai báo sau cột dữ liệu. | Chuyển cột lên đầu trong hai module đã tái hiện, renderer quyền, grid field, API và width giữ nguyên. Chrome xác nhận visibleindex 0. |

[P16-23 fixture](../../tests/browser/dropdown-label.html) · [Common review](common-frontend-component-review.md) · [Baseline](frontend-regression-baseline.md)

Các điều kiện test runtime còn giữ trong backlog. Các action không có workflow đã duyệt như WorkHistories writer, ingest SQL Server và quyền Production của Attendance nằm ngoài ca UI đã xác minh.
