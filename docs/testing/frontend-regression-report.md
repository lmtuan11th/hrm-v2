# Phase 16.3 — Frontend regression report

## A–B — Baseline và Common

60 lượt HTML fixture từ CakePHP đã render, 53 template hoạt động. Chrome baseline 1366 × 768 không quan sát tài nguyên cục bộ thiếu hoặc exception JS trong smoke grid rỗng. Common probe xác minh 0/NULL, leap day, DATETIME/TIME có giây, partial binding, disabled/readonly, reset, chống double submit, bỏ phản hồi grid cũ và destroy. P16-23 tái hiện label vô hại thành node HTML ở dropdown. Sau sửa cả label hiển thị và mutation probe đều PASS. [Baseline](frontend-regression-baseline.md) · [Common](common-frontend-component-review.md) · [Findings](frontend-regression-findings.md)

## C — Standard CRUD, Core và layout

Ethnics và RewardTypes hiển thị cột Thao tác đầu grid. Ethnics fixture role chỉ xem không có add/edit/delete. Các ca Ethnics còn gồm đúng record edit, nút busy, một PUT cho hai submit, 422 giữ form và gọi lại Add sạch dữ liệu/lỗi. Roles giữ cả code và trạng thái "0"; quyền backend dựa trên bằng chứng Phase 16.2. Các màn hình catalog còn lại đã smoke-load. Trạng thái vòng đời, thao tác chi tiết trên từng catalog và browser login thật được theo dõi trong checklist.

## D — Employees, hợp đồng và hồ sơ

Employees edit chạy trên Chrome. 8 tab, org ID, DATE, chuyển tab giữ dữ liệu, một payload chỉ field đã đổi và hiện đúng lỗi field 422. Bộ lọc Employees sau sửa hiện đúng nhãn với ID không đổi. WorkHistories là lookup/reader, chưa có UI writer. Phần hồ sơ con smoke-load với API mock. Hợp đồng/phụ lục kiểm theo cấu trúc full-page và parent route. Kết quả tương tác theo từng ca tại [browser report](browser-regression-report.md).

## E — Attendance configuration và pipeline

Shifts edit giữ giờ qua ngày, 00:00 có giây và giá trị thập phân ở form fixture. Workdays và Attendances khi thiếu cờ chỉ có preview hoặc view, không hiện nút lưu của actor fixture. Trạng thái Approved/Pending, lookup, lịch và đơn vị giờ/phút cần đi lại trên dữ liệu có đại diện cho từng nghiệp vụ. [Browser report](browser-regression-report.md)


## Kết quả tương tác xác nhận

- Employees edit tại 1366 × 768 xác nhận 8 tab, tổ chức, DATE, partial update một field và giữ form khi 422. Hợp đồng edit tại 1440 × 900 xác nhận 3 tab, giữ currency ID lịch sử, số tiền dạng chuỗi có 4 số lẻ, lỗi tab lương và mở đúng phụ lục theo route cha.
- Ethnics modal dùng sự kiện shown/hidden để đo trạng thái. Edit đúng ID, một request khi submit lặp, lỗi 422 giữ form, lần Add kế tiếp sạch và backdrop biến mất tại hidden.
- Workdays 17/17 tại 1280 × 720, ca read/preview với cờ ghi vắng. Attendances 20/20 tại 1920 × 1080, mock cho preview, xác nhận, chặn gửi lặp, lỗi/rỗng và ghi một phần. Role view-only và cờ vắng kiểm trên bản render riêng. OrgRosters 3/3 cho popup ngoài vùng cuộn, căn cạnh và đóng khi cuộn.
- LeaveDays kiểm đơn nghỉ qua năm và ID nhân viên/loại nghỉ. Overtimes kiểm ca, nhóm OT, 0/decimal và 00:00 có giây. Duty kiểm ID người/loại trực, DATE và nhãn trạng thái. Tất cả dùng mock data.

Không có thay đổi PHP, backend, CSS, theme hoặc business rule. Source sửa gồm hai renderer phía vendor, sáu consumer dropdown cục bộ và hai grid catalog. Chi tiết [Findings](frontend-regression-findings.md).
