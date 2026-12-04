# Phân tích ngày công

Trang **Chấm công → Phân tích ngày công** tại `/workdays`. Tháng chọn theo lịch thông thường `YYYY-MM`. Bộ lọc từ/đến ngày thu hẹp danh sách ngày công đã lưu trong tháng, kể cả ngày kết thúc. Chọn nhân viên bằng mã hoặc tên. Cây đơn vị hiện tại mở rộng các nhánh con ở server; engine chọn ca theo lịch sử tại từng ngày.

| Hành động | Hợp đồng |
| --- | --- |
| Mở trang và tra cứu đơn vị | `GET /workdays`, `GET /workdays/get-options`. Employee Lookup dùng `GET /employees/lookup?context=workdays`. |
| Tìm kiếm, phân trang | `GET /workdays/get-list?month=YYYY-MM`, tùy chọn `employee_id`, `org_structure_ids[]`, `date_from/date_to` YYYY-MM-DD và `page` dương. Trang tối đa 100 dòng, tổng số dòng từ server. |
| Xem chi tiết | `GET /workdays/view/{id}` trả ngày, nhân viên, ca, trạng thái, phép tự động, giờ gốc/xử lý, phút và giờ thập phân. Giữ chuỗi DATETIME đến giây, NULL và 0. |
| Xem trước | `POST /workdays/analyse` nhận `month`, `employee_ids[]` và/hoặc `org_structure_ids[]`, `preview` mặc định true. Danh sách phải thu hẹp đến ít nhất một và tối đa 100 hồ sơ active. Trả kết quả tổng và theo nhân viên. |
| Chạy và lưu | Cùng POST, `preview:false`, cần cấu hình `HRM.workdayWriteEnabled === true`. Thay Machine active của người được chọn trong tháng, giữ Manual. Nút có bước xác nhận. |

Tất cả các action dùng quyền toàn cục `attendances.calculate` của V1. Org picker là bộ lọc nghiệp vụ cho người có quyền; chưa có ACL đơn vị theo tài khoản trong tác vụ V1. Tài khoản chỉ có `attendances.view` nhận 403. Bản ghi đã lưu trữ hoặc nhân viên đã xóa khỏi phạm vi hiển thị nhận 404. Nhân viên đã nghỉ việc vẫn tra được nếu hồ sơ còn active. Từ chối filter sai và tổ chức/nhân viên không khớp. Không có endpoint CRUD cho raw log, chỉnh sửa Manual, export hoặc trace nội bộ.

Khác biệt trình bày là trang riêng với phân trang, detail chỉ đọc từ Workdays đã lưu và nhãn tiếng Việt. Giữ tổng hợp preview theo nhân viên như popup V1. Khoảng phân tích là tháng, còn hai control ngày cho xem dữ liệu đã lưu. Nút ghi mặc định tắt trong web và CLI. [Spec dữ liệu](workdays.md) · [Nghiệm thu Phase 14](../migration/phase-14-workday-analysis-review.md)
