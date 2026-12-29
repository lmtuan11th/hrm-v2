# Employees · Đối chiếu giao diện trước khi chỉnh sửa

Nền `7175e2a` · [Hồ sơ](../business/employee-profile.md) · [Quyền và API](../requirements/employees.md)

Danh sách giữ `pageEmployees`, `formSearchEmployees`, `employeeAdvancedFilters`, `gridEmployees` và phân trang server. Tìm nhanh, đơn vị, địa điểm, vị trí, chức danh và trạng thái đưa ra ngoài. Mã, họ tên, điện thoại, loại nhân viên và bốn ngày giữ trong bộ lọc nâng cao. Các điều kiện dùng cùng form. Hành động theo `data-crud-action` và `data-id`. Danh sách hiện chỉ nhận mã, tên, đơn vị, địa điểm, vị trí, chức danh, ngày vào, trạng thái và ID. Hiển thị chữ viết tắt thay ảnh. Thứ tự do server quyết định.

Add, edit, profile dùng chung `employeeProfileForm`. Giữ `saveEmployee` ở header khi thêm hoặc sửa, dùng nút về danh sách và liên kết edit theo Policy ở trang xem. Thông tin nhận diện từ dữ liệu form và nhãn danh mục đã tải. Ảnh dùng preview đường dẫn `picture` hiện có. Các trường chỉ đọc hiển thị theo cặp nhãn và giá trị. Giữ điều khiển gốc để bind dữ liệu.

## Mapping tab

| ID | Cũ | Mới | Trường |
| --- | --- | --- | ---: |
| employee-section-1 | Tổng quan | Thông tin chung | 11 |
| employee-section-2 | Công việc & tổ chức | Công việc & tổ chức | 14 |
| employee-section-3 | Liên hệ & địa chỉ | Liên hệ & địa chỉ | 15 |
| employee-section-4 | Giấy tờ & học vấn | Giấy tờ & học vấn | 15 |
| employee-section-5 | Chấm công & lương | Chấm công & lương | 9 |
| employee-section-6 | Bảo hiểm & sức khỏe | Bảo hiểm & sức khỏe | 16 |
| employee-section-7 | Quá trình công tác | Quá trình công tác | 10 |
| employee-section-8 | Gia đình & hồ sơ khác | Gia đình & hồ sơ khác | 19 |
| workHistoryPage | Lịch sử công tác | Lịch sử công tác | Grid riêng |

Thứ tự giữ nguyên cho cả ba chế độ. Nút mỗi tab có hậu tố `-tab`, riêng lịch sử dùng `employee-histories-tab`. Tab lịch sử chỉ có với nhân viên đã tồn tại và quyền `work_histories.view`. `shown.bs.tab` khởi tạo grid khi mở lần đầu và tải lại khi quay lại. Modal và quyền thao tác riêng. Hợp đồng, giấy tờ chuyên môn và các hồ sơ khác quản lý từ menu riêng.

Form dùng `Employee-<field>`, `data-field`, `data-control`, `data-option-type`, `data-employee-error` và name gốc. Danh mục nạp trước, địa chỉ nạp cấp con theo cha. Giữ liên kết vị trí với chức danh, tốt nghiệp với học vấn, ngày có giờ, lỗi theo tab, cảnh báo rời trang và PUT từng trường thay đổi.

### 1. Tổng quan

`code`, `employee_name`, `nick_name`, `gender`, `dob`, `yob`, `marital_status`, `place_of_birth_id`, `place_of_birth`, `status`, `date_employment`

### 2. Công việc & tổ chức

`org_structure_id`, `location_id`, `position_id`, `job_title_id`, `employee_type_id`, `employee_group_id`, `employee_level_id`, `direct_supervisor_id`, `senior_manager_id`, `job_rotation_type`, `date_effective`, `labor_form_id`, `labor_type_id`, `cost_center_id`

### 3. Liên hệ & địa chỉ

`mobile_phone`, `business_email`, `private_email`, `home_phone`, `business_phone`, `permanent_country_id`, `permanent_province_id`, `permanent_district_id`, `permanent_ward_id`, `permanent_address`, `temporary_country_id`, `temporary_province_id`, `temporary_district_id`, `temporary_ward_id`, `temporary_address`

### 4. Giấy tờ & học vấn

`id_number`, `date_id_number`, `place_id_number_id`, `place_id_number`, `passport_no`, `date_passport`, `date_expiry_passport`, `place_passport`, `nationality_id`, `ethnic_id`, `religion_id`, `origin_id`, `origin_country`, `graduation_id`, `education_id`

### 5. Chấm công & lương

`card_code`, `date_card_code`, `att_grade_type_id`, `annual_leave_days`, `payroll_group_id`, `payroll_table_id`, `pit_code`, `date_pit_code`, `place_pit_code`

### 6. Bảo hiểm & sức khỏe

`social_ins_no`, `social_ins_register_date`, `social_ins_issued_date`, `social_ins_issued_place`, `socical_ins_no_join`, `status_book_social`, `unemployment_ins_register_date`, `union_joined_date`, `health_type`, `blood_group`, `description_health`, `height`, `weight`, `shoe_size`, `pant_size`, `coat_size`

### 7. Quá trình công tác

`date_end_probation`, `date_quit_request`, `date_quit`, `termination_type`, `reason_resign_id`, `other_reason_resign`, `is_handover`, `date_handover`, `is_black_list`, `back_list_reason`

### 8. Gia đình & hồ sơ khác

`emergency_contact_name`, `emergency_relation_type`, `emergency_contact_phone`, `emergency_contact_adress`, `emergency_contact_tem_adress`, `household_name`, `household_phone`, `household_book_no`, `household_papers_type`, `household_id_number`, `house_hold_date_of_birth`, `house_holder_relation_type`, `house_hold_code`, `original_employee_id`, `candidate_id`, `picture`, `file_attached`, `file_attached1`, `description`

## Bàn giao · 29/12/2026

Giao diện danh sách dùng header có số lượng và nút Thêm nhân viên, bộ lọc chính, jqxGrid với chữ viết tắt, nhãn trạng thái theo giá trị nguồn, icon thao tác và phân trang. Form chung dùng khối nhận diện và bốn thông tin công việc. Các tab cuộn ngang, nhóm trường có tiêu đề và khoảng cách riêng, textarea toàn chiều rộng. Trang xem hiển thị giá trị văn bản từ control đã bind. Chỉ hiển thị liên kết sửa khi Identity cho phép edit trên Employees.

- `templates/Employees/index.php`, `templates/Employees/profile.php` cập nhật đầu trang, thao tác và tóm tắt.
- `templates/element/Employees/search.php`, `filters.php`, `form.php`, `field.php` bố trí bộ lọc, tab, nhóm trường.
- `webroot/css/employees-profile.css` dùng scope Employees, màu teal, chữ, khoảng cách, trạng thái, grid và responsive theo chiều rộng nội dung.
- `webroot/js/modules/employees.js` cập nhật cách trình bày cột và kích thước widget. `employees-profile.js` hiển thị thông tin tóm tắt, giá trị chỉ đọc và điều hướng cuộn tab.

### Kiểm tra

- PHP lint 6 template, V8 kiểm tra cú pháp 2 JS, git diff --check đạt. PHPUnit `--filter "Employee|WorkHistories"` đạt 54 test / 915 assertion. So sánh markup bốn màn hình không mất các ID, name, data-field, data-control, data-option-type, data-bs-target, data-employee-error và các selector hành động ban đầu.
- SQLite cô lập, 42 hồ sơ giả lập. So sánh 13 response JSON trước và sau trên cùng dữ liệu bằng SHA-256, kết quả trùng. Chrome dùng HTML từ CakePHP và Axios mô phỏng theo fixture. Kiểm tra query lọc trạng thái 0, đơn vị, ngày và vị trí, reset, phân trang, chọn dòng, mở cả tám tab, lịch sử và modal, dropdown, ngày, ảnh hợp lệ và dự phòng, lỗi trả về đúng tab, PUT giữ giờ và POST thêm mới. Request ghi kiểm tra trong trình duyệt, kiểm tra lưu thực tế bằng integration test. Không có lỗi JS trong các lượt đạt.
- Cả bốn màn hình qua kiểm tra ở kích thước cửa sổ 768, 1024 và 1366 px. Chrome báo chiều rộng nội dung tương ứng 750, 1006 và 1348 px. Cửa sổ yêu cầu 390 px thực tế báo 504 px. Ảnh 1440 px được chụp trước lần tinh chỉnh chiều cao widget và độ rộng cột. Lượt kiểm tra bổ sung 390 px và 1920 px bị từ chối. Cần xác minh hai độ rộng này và kiểm tra lại ảnh ở bản cuối.
- Thư mục đính kèm chỉ có văn bản. Thiết kế theo mô tả và theme hiện hành. Bản hiện tại dùng đường dẫn ảnh nội bộ, không có upload file. Danh sách dùng thứ tự server, jqxGrid danh sách không bật sort. Lịch sử công tác có sort riêng. Chưa kiểm tra trên database ứng dụng.

### Ảnh đối chiếu tại workspace

| Màn hình | Trước | Sau |
| --- | --- | --- |
| Danh sách | [Ảnh trước](../../tmp/emp-before-list.png) | [Ảnh sau](../../tmp/emp-after-list.png) |
| Chỉnh sửa | [Ảnh trước](../../tmp/emp-before-edit.png) | [Ảnh sau](../../tmp/emp-after-edit.png) |
| Hồ sơ | [Ảnh trước](../../tmp/emp-before-view.png) | [Ảnh sau](../../tmp/emp-after-view.png) |
| Thêm mới | [Ảnh trước](../../tmp/emp-before-add.png) | [Ảnh sau](../../tmp/emp-after-add.png) |
