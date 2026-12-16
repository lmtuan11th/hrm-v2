# Hồ sơ nhân viên

## Triển khai Phase 6

V2 giữ tám tab và 109 field đã xác minh. Employees V1 lưu row hồ sơ khi add, edit hoặc soft delete. WorkHistories, tài khoản, hợp đồng và chấm công có vòng đời riêng. Điều kiện điều chuyển, khóa tài khoản khi nghỉ và các mã trạng thái còn cần xác nhận để mở workflow. [Controller V1](../../../hrm/src/Controller/EmployeesController.php) · [Field mapping](../migration/employee-field-mapping.md)

Phase 6.10 giữ profile full-page và dùng một form cho thêm, sửa và xem. Trạng thái nhân viên (`status`) cho phép nhập chuỗi và để trống. Bộ lọc danh sách lấy các trạng thái có trong hồ sơ đang hiển thị. Giới tính giữ ba giá trị nguồn `Male`, `Female`, `Other`, với nhãn Nam, Nữ, Khác. [Form V1](../../../hrm/templates/element/Employees/form.php) · [Quá trình công tác](work-history-management.md)

Tại tab Tổng quan, V2 lấy tình trạng hôn nhân qua `/employees/get-options?types=marital_statuses`. [MaritalStatus](../../src/Enum/MaritalStatus.php) quy định mã C# và nhãn tiếng Việt. Form gửi mã số nguyên, kể cả `0` (Khác). Cột `marital_status` vẫn là `VARCHAR(32) NULL DEFAULT NULL` nên API chi tiết đọc mã dạng chuỗi. Khi thêm, bỏ trống sẽ dùng mặc định NULL. Khi sửa, bỏ chọn sẽ lưu NULL và trường không thay đổi sẽ vắng trong PUT để giữ dữ liệu cũ.

List chiếu thông tin nhận diện và công việc cần thiết. Chi tiết dùng quyền theo Policy V1. Source V1 chưa cho thấy scope dòng theo đơn vị hay quyền theo field nhạy cảm của Employees. Các yêu cầu hạn chế truy cập mới cần chốt nghiệp vụ trước khi triển khai. API lưu chặn audit giả và trường mật khẩu của Employee, giữ liên kết User và dùng `date_create/date_update`. [Policy V1](../../../hrm/src/Policy/EmployeesTablePolicy.php) · [Báo cáo Phase 6](../migration/phase-06-employee-review.md)

Employees là hồ sơ nhân sự. Users là tài khoản đăng nhập. Tab và form ghi vào Employees, còn WorkHistories và AttGrades được các nghiệp vụ hiệu lực đọc riêng. [Đặc tả module](../requirements/employees.md) · [So sánh schema](../migration/database-comparison.md)

## Danh sách và điểm vào

- Trang danh sách dùng grid với mã, tên, đơn vị, địa điểm, vị trí, chức danh, điện thoại, ngày vào làm và trạng thái. Thao tác theo quyền gồm mở hồ sơ, thêm/sửa Full-page, xóa mềm và refresh. API list GET trả projection. JSON view trả dữ liệu hồ sơ hiện hữu, cần projection và quyền theo field khi chuyển. [Grid V1](../../../hrm/webroot/js/modules/employees.js#L475) · [Controller list/view](../../../hrm/src/Controller/EmployeesController.php#L43)
- Lọc chứa chuỗi với code, employee_name, mobile_phone. Status so chính xác và giữ chuỗi 0. Lọc ID dương theo employee_id, location_id, position_id, job_title_id và employee_type_id. Ngày vào làm dùng date_from/date_to, ngày có hiệu lực dùng date_effective_from/date_effective_to. Giữ hai nghĩa ngày riêng. [EmployeesController::getList](../../../hrm/src/Controller/EmployeesController.php#L43)
- org_structure_ids nhận chuỗi ID phân tách dấu phẩy, tối đa 200 phần tử trước khi bỏ trùng. ID phải dương. Hệ thống mở rộng từ đơn vị được chọn đến cấp con và hợp nhất các nhánh. org_structure_id vẫn được dùng khi không có tham số danh sách. ID chọn mà không có đơn vị hợp lệ đặt điều kiện org_structure_id=0 theo V1. [EmployeesController::getList](../../../hrm/src/Controller/EmployeesController.php#L107) · [HierarchyService](../../../hrm/src/Service/OrgStructureHierarchyService.php#L31)
- Trang thêm và sửa dùng cùng form element. Profile JS cập nhật tóm tắt và preview ảnh. Search tree chọn nhiều, form tree chọn một. JS giữ option lịch sử khi hydrate và nạp danh mục trước binding. [Form page](../../../hrm/templates/element/Employees/form_page.php) · [employees.js](../../../hrm/webroot/js/modules/employees.js) · [employees-profile.js](../../../hrm/webroot/js/modules/employees-profile.js) · [tree-dropdown.js](../../../hrm/webroot/js/common/tree-dropdown.js)

## Tám tab hồ sơ

Các bảng liệt kê 109 trường do HrmFieldHelper khai báo trong V1. Trên V2, 16 trường ngày dùng JqxCommon hiển thị `dd/MM/yyyy`. DDL của 16 trường đều là `DATETIME NULL DEFAULT NULL`. Khi sửa ngày, giữ giờ đã lưu. Khi xóa ngày, gửi rỗng để lưu NULL. Khi để trống lúc thêm hoặc giữ nguyên lúc sửa, bỏ field khỏi payload. Các chuỗi ngày tự do như ngày sinh chủ hộ vẫn là chuỗi theo schema. [Mapping V2](../migration/employee-field-mapping.md) · [Validator V1](../../../hrm/src/Model/Table/EmployeesTable.php#L164)

### 1. Tổng quan

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `code` | text | `string\|null` | — | Có | 32 | — | scalar L167, maxLength 32 L168, allowEmptyString L169 | [templates/element/Employees/form.php:104](../../../hrm/templates/element/Employees/form.php#L104) |
| `employee_name` | text | `string\|null` | — | Có | 100 | — | scalar L172, maxLength 100 L173, allowEmptyString L174 | [templates/element/Employees/form.php:105](../../../hrm/templates/element/Employees/form.php#L105) |
| `nick_name` | text | `string\|null` | — | — | 50 | — | scalar L177, maxLength 50 L178, allowEmptyString L179 | [templates/element/Employees/form.php:106](../../../hrm/templates/element/Employees/form.php#L106) |
| `gender` | dropdown | `string\|null` | `genders` | — | — | — | scalar L208, maxLength 32 L209, allowEmptyString L210 | [templates/element/Employees/form.php:107](../../../hrm/templates/element/Employees/form.php#L107) |
| `dob` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L191, allowEmptyDateTime L192 | [templates/element/Employees/form.php:108](../../../hrm/templates/element/Employees/form.php#L108) |
| `yob` | number | `int\|null` | — | — | — | — | integer L195, allowEmptyString L196 | [templates/element/Employees/form.php:109](../../../hrm/templates/element/Employees/form.php#L109) |
| `marital_status` | text | `string\|null` | — | — | 32 | — | scalar L213, maxLength 32 L214, allowEmptyString L215 | [templates/element/Employees/form.php:110](../../../hrm/templates/element/Employees/form.php#L110) |
| `place_of_birth_id` | dropdown | `int\|null` | `provinces` | — | — | — | integer L199, allowEmptyString L200 | [templates/element/Employees/form.php:136](../../../hrm/templates/element/Employees/form.php#L136) |
| `place_of_birth` | text | `string\|null` | — | — | 200 | — | scalar L203, maxLength 200 L204, allowEmptyString L205 | [templates/element/Employees/form.php:137](../../../hrm/templates/element/Employees/form.php#L137) |
| `status` | text | `string\|null` | — | — | 32 | — | scalar L623, maxLength 32 L624, allowEmptyString L625 | [templates/element/Employees/form.php:138](../../../hrm/templates/element/Employees/form.php#L138) |
| `date_employment` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L336, allowEmptyDateTime L337 | [templates/element/Employees/form.php:139](../../../hrm/templates/element/Employees/form.php#L139) |

Ảnh chọn từ file JPG/PNG tối đa 2 MB được xem trước trong trình duyệt. Trường picture dạng đường dẫn nằm ở tab 8; nguồn form không chứng minh luồng upload. [webroot/js/modules/employees-profile.js:121](../../../hrm/webroot/js/modules/employees-profile.js#L121)

### 2. Công việc & tổ chức

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `org_structure_id` | treeSingle | `int\|null` | `org_structures` | — | — | — | integer L230, allowEmptyString L231 | [templates/element/Employees/form.php:160](../../../hrm/templates/element/Employees/form.php#L160) |
| `location_id` | dropdown | `int\|null` | `locations` | — | — | — | integer L234, allowEmptyString L235 | [templates/element/Employees/form.php:161](../../../hrm/templates/element/Employees/form.php#L161) |
| `position_id` | dropdown | `int\|null` | `positions` | — | — | — | integer L238, allowEmptyString L239 | [templates/element/Employees/form.php:162](../../../hrm/templates/element/Employees/form.php#L162) |
| `job_title_id` | dropdown | `int\|null` | `job_titles` | — | — | — | integer L242, allowEmptyString L243 | [templates/element/Employees/form.php:163](../../../hrm/templates/element/Employees/form.php#L163) |
| `employee_type_id` | dropdown | `int\|null` | `employee_types` | — | — | — | integer L218, allowEmptyString L219 | [templates/element/Employees/form.php:164](../../../hrm/templates/element/Employees/form.php#L164) |
| `employee_group_id` | dropdown | `int\|null` | `employee_groups` | — | — | — | integer L222, allowEmptyString L223 | [templates/element/Employees/form.php:165](../../../hrm/templates/element/Employees/form.php#L165) |
| `employee_level_id` | dropdown | `int\|null` | `employee_levels` | — | — | — | integer L226, allowEmptyString L227 | [templates/element/Employees/form.php:166](../../../hrm/templates/element/Employees/form.php#L166) |
| `direct_supervisor_id` | dropdown | `int\|null` | `employees` | — | — | — | integer L246, allowEmptyString L247 | [templates/element/Employees/form.php:178](../../../hrm/templates/element/Employees/form.php#L178) |
| `senior_manager_id` | dropdown | `int\|null` | `employees` | — | — | — | integer L250, allowEmptyString L251 | [templates/element/Employees/form.php:179](../../../hrm/templates/element/Employees/form.php#L179) |
| `job_rotation_type` | number | `int\|null` | — | — | — | — | integer L278, allowEmptyString L279 | [templates/element/Employees/form.php:180](../../../hrm/templates/element/Employees/form.php#L180) |
| `date_effective` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L282, allowEmptyDateTime L283 | [templates/element/Employees/form.php:181](../../../hrm/templates/element/Employees/form.php#L181) |
| `labor_form_id` | dropdown | `int\|null` | `labor_forms` | — | — | — | integer L254, allowEmptyString L255 | [templates/element/Employees/form.php:193](../../../hrm/templates/element/Employees/form.php#L193) |
| `labor_type_id` | dropdown | `int\|null` | `labor_types` | — | — | — | integer L258, allowEmptyString L259 | [templates/element/Employees/form.php:194](../../../hrm/templates/element/Employees/form.php#L194) |
| `cost_center_id` | dropdown | `int\|null` | `cost_centers` | — | — | — | integer L262, allowEmptyString L263 | [templates/element/Employees/form.php:195](../../../hrm/templates/element/Employees/form.php#L195) |

### 3. Liên hệ & địa chỉ

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `mobile_phone` | text | `string\|null` | — | — | 32 | — | scalar L291, maxLength 32 L292, allowEmptyString L293 | [templates/element/Employees/form.php:216](../../../hrm/templates/element/Employees/form.php#L216) |
| `business_email` | text | `string\|null` | — | — | 50 | — | scalar L301, maxLength 50 L302, allowEmptyString L303 | [templates/element/Employees/form.php:217](../../../hrm/templates/element/Employees/form.php#L217) |
| `private_email` | text | `string\|null` | — | — | 50 | — | scalar L306, maxLength 50 L307, allowEmptyString L308 | [templates/element/Employees/form.php:218](../../../hrm/templates/element/Employees/form.php#L218) |
| `home_phone` | text | `string\|null` | — | — | 32 | — | scalar L296, maxLength 32 L297, allowEmptyString L298 | [templates/element/Employees/form.php:219](../../../hrm/templates/element/Employees/form.php#L219) |
| `business_phone` | text | `string\|null` | — | — | 32 | — | scalar L286, maxLength 32 L287, allowEmptyString L288 | [templates/element/Employees/form.php:220](../../../hrm/templates/element/Employees/form.php#L220) |
| `permanent_country_id` | dropdown | `int\|null` | `countries` | — | — | — | integer L479, allowEmptyString L480 | [templates/element/Employees/form.php:232](../../../hrm/templates/element/Employees/form.php#L232) |
| `permanent_province_id` | dropdown | `int\|null` | `provinces` | — | — | — | integer L483, allowEmptyString L484 | [templates/element/Employees/form.php:233](../../../hrm/templates/element/Employees/form.php#L233) |
| `permanent_district_id` | dropdown | `int\|null` | `districts` | — | — | — | integer L487, allowEmptyString L488 | [templates/element/Employees/form.php:234](../../../hrm/templates/element/Employees/form.php#L234) |
| `permanent_ward_id` | dropdown | `int\|null` | `wards` | — | — | — | integer L491, allowEmptyString L492 | [templates/element/Employees/form.php:235](../../../hrm/templates/element/Employees/form.php#L235) |
| `permanent_address` | textarea | `string\|null` | — | — | 500 | — | scalar L495, maxLength 500 L496, allowEmptyString L497 | [templates/element/Employees/form.php:236](../../../hrm/templates/element/Employees/form.php#L236) |
| `temporary_country_id` | dropdown | `int\|null` | `countries` | — | — | — | integer L458, allowEmptyString L459 | [templates/element/Employees/form.php:248](../../../hrm/templates/element/Employees/form.php#L248) |
| `temporary_province_id` | dropdown | `int\|null` | `provinces` | — | — | — | integer L462, allowEmptyString L463 | [templates/element/Employees/form.php:249](../../../hrm/templates/element/Employees/form.php#L249) |
| `temporary_district_id` | dropdown | `int\|null` | `districts` | — | — | — | integer L466, allowEmptyString L467 | [templates/element/Employees/form.php:250](../../../hrm/templates/element/Employees/form.php#L250) |
| `temporary_ward_id` | dropdown | `int\|null` | `wards` | — | — | — | integer L470, allowEmptyString L471 | [templates/element/Employees/form.php:251](../../../hrm/templates/element/Employees/form.php#L251) |
| `temporary_address` | textarea | `string\|null` | — | — | 500 | — | scalar L474, maxLength 500 L475, allowEmptyString L476 | [templates/element/Employees/form.php:252](../../../hrm/templates/element/Employees/form.php#L252) |

### 4. Giấy tờ & học vấn

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `id_number` | text | `string\|null` | — | — | 32 | — | scalar L375, maxLength 32 L376, allowEmptyString L377 | [templates/element/Employees/form.php:273](../../../hrm/templates/element/Employees/form.php#L273) |
| `date_id_number` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L380, allowEmptyDateTime L381 | [templates/element/Employees/form.php:274](../../../hrm/templates/element/Employees/form.php#L274) |
| `place_id_number_id` | dropdown | `int\|null` | `provinces` | — | — | — | integer L384, allowEmptyString L385 | [templates/element/Employees/form.php:275](../../../hrm/templates/element/Employees/form.php#L275) |
| `place_id_number` | text | `string\|null` | — | — | 50 | — | scalar L388, maxLength 50 L389, allowEmptyString L390 | [templates/element/Employees/form.php:276](../../../hrm/templates/element/Employees/form.php#L276) |
| `passport_no` | text | `string\|null` | — | — | 32 | — | scalar L393, maxLength 32 L394, allowEmptyString L395 | [templates/element/Employees/form.php:288](../../../hrm/templates/element/Employees/form.php#L288) |
| `date_passport` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L398, allowEmptyDateTime L399 | [templates/element/Employees/form.php:289](../../../hrm/templates/element/Employees/form.php#L289) |
| `date_expiry_passport` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L407, allowEmptyDateTime L408 | [templates/element/Employees/form.php:290](../../../hrm/templates/element/Employees/form.php#L290) |
| `place_passport` | text | `string\|null` | — | — | 50 | — | scalar L402, maxLength 50 L403, allowEmptyString L404 | [templates/element/Employees/form.php:291](../../../hrm/templates/element/Employees/form.php#L291) |
| `nationality_id` | dropdown | `int\|null` | `nationalities` | — | — | — | integer L415, allowEmptyString L416 | [templates/element/Employees/form.php:303](../../../hrm/templates/element/Employees/form.php#L303) |
| `ethnic_id` | dropdown | `int\|null` | `ethnics` | — | — | — | integer L442, allowEmptyString L443 | [templates/element/Employees/form.php:304](../../../hrm/templates/element/Employees/form.php#L304) |
| `religion_id` | dropdown | `int\|null` | `religions` | — | — | — | integer L446, allowEmptyString L447 | [templates/element/Employees/form.php:305](../../../hrm/templates/element/Employees/form.php#L305) |
| `origin_id` | dropdown | `int\|null` | `provinces` | — | — | — | integer L419, allowEmptyString L420 | [templates/element/Employees/form.php:306](../../../hrm/templates/element/Employees/form.php#L306) |
| `origin_country` | text | `string\|null` | — | — | 200 | — | scalar L423, maxLength 200 L424, allowEmptyString L425 | [templates/element/Employees/form.php:307](../../../hrm/templates/element/Employees/form.php#L307) |
| `graduation_id` | dropdown | `int\|null` | `graduations` | — | — | — | integer L450, allowEmptyString L451 | [templates/element/Employees/form.php:319](../../../hrm/templates/element/Employees/form.php#L319) |
| `education_id` | dropdown | `int\|null` | `educations` | — | — | — | integer L454, allowEmptyString L455 | [templates/element/Employees/form.php:320](../../../hrm/templates/element/Employees/form.php#L320) |

### 5. Chấm công & lương

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `card_code` | text | `string\|null` | — | — | 32 | — | scalar L182, maxLength 32 L183, allowEmptyString L184 | [templates/element/Employees/form.php:342](../../../hrm/templates/element/Employees/form.php#L342) |
| `date_card_code` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L187, allowEmptyDateTime L188 | [templates/element/Employees/form.php:343](../../../hrm/templates/element/Employees/form.php#L343) |
| `att_grade_type_id` | dropdown | `int\|null` | `att_grade_types` | — | — | — | integer L270, allowEmptyString L271 | [templates/element/Employees/form.php:344](../../../hrm/templates/element/Employees/form.php#L344) |
| `annual_leave_days` | number | `float\|null` | — | — | — | — | numeric L411, allowEmptyString L412 | [templates/element/Employees/form.php:345](../../../hrm/templates/element/Employees/form.php#L345) |
| `payroll_group_id` | dropdown | `int\|null` | `payroll_groups` | — | — | — | integer L266, allowEmptyString L267 | [templates/element/Employees/form.php:357](../../../hrm/templates/element/Employees/form.php#L357) |
| `payroll_table_id` | dropdown | `int\|null` | `payroll_tables` | — | — | — | integer L274, allowEmptyString L275 | [templates/element/Employees/form.php:358](../../../hrm/templates/element/Employees/form.php#L358) |
| `pit_code` | text | `string\|null` | — | — | 32 | — | scalar L428, maxLength 32 L429, allowEmptyString L430 | [templates/element/Employees/form.php:370](../../../hrm/templates/element/Employees/form.php#L370) |
| `date_pit_code` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L433, allowEmptyDateTime L434 | [templates/element/Employees/form.php:371](../../../hrm/templates/element/Employees/form.php#L371) |
| `place_pit_code` | text | `string\|null` | — | — | 50 | — | scalar L437, maxLength 50 L438, allowEmptyString L439 | [templates/element/Employees/form.php:372](../../../hrm/templates/element/Employees/form.php#L372) |

### 6. Bảo hiểm & sức khỏe

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `social_ins_no` | text | `string\|null` | — | — | 200 | — | scalar L540, maxLength 200 L541, allowEmptyString L542 | [templates/element/Employees/form.php:393](../../../hrm/templates/element/Employees/form.php#L393) |
| `social_ins_register_date` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L545, allowEmptyDateTime L546 | [templates/element/Employees/form.php:394](../../../hrm/templates/element/Employees/form.php#L394) |
| `social_ins_issued_date` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L549, allowEmptyDateTime L550 | [templates/element/Employees/form.php:395](../../../hrm/templates/element/Employees/form.php#L395) |
| `social_ins_issued_place` | text | `string\|null` | — | — | 300 | — | scalar L553, maxLength 300 L554, allowEmptyString L555 | [templates/element/Employees/form.php:396](../../../hrm/templates/element/Employees/form.php#L396) |
| `socical_ins_no_join` | checkbox | `bool\|null` | — | — | — | null | boolean L558, allowEmptyString L559 | [templates/element/Employees/form.php:397](../../../hrm/templates/element/Employees/form.php#L397) |
| `status_book_social` | text | `string\|null` | — | — | 100 | — | scalar L562, maxLength 100 L563, allowEmptyString L564 | [templates/element/Employees/form.php:398](../../../hrm/templates/element/Employees/form.php#L398) |
| `unemployment_ins_register_date` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L567, allowEmptyDateTime L568 | [templates/element/Employees/form.php:399](../../../hrm/templates/element/Employees/form.php#L399) |
| `union_joined_date` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L571, allowEmptyDateTime L572 | [templates/element/Employees/form.php:400](../../../hrm/templates/element/Employees/form.php#L400) |
| `health_type` | text | `string\|null` | — | — | 100 | — | scalar L575, maxLength 100 L576, allowEmptyString L577 | [templates/element/Employees/form.php:412](../../../hrm/templates/element/Employees/form.php#L412) |
| `blood_group` | text | `string\|null` | — | — | 50 | — | scalar L580, maxLength 50 L581, allowEmptyString L582 | [templates/element/Employees/form.php:413](../../../hrm/templates/element/Employees/form.php#L413) |
| `description_health` | text | `string\|null` | — | — | 200 | — | scalar L585, maxLength 200 L586, allowEmptyString L587 | [templates/element/Employees/form.php:414](../../../hrm/templates/element/Employees/form.php#L414) |
| `height` | number | `float\|null` | — | — | — | — | numeric L590, allowEmptyString L591 | [templates/element/Employees/form.php:415](../../../hrm/templates/element/Employees/form.php#L415) |
| `weight` | number | `float\|null` | — | — | — | — | numeric L594, allowEmptyString L595 | [templates/element/Employees/form.php:416](../../../hrm/templates/element/Employees/form.php#L416) |
| `shoe_size` | text | `string\|null` | — | — | 100 | — | scalar L598, maxLength 100 L599, allowEmptyString L600 | [templates/element/Employees/form.php:428](../../../hrm/templates/element/Employees/form.php#L428) |
| `pant_size` | text | `string\|null` | — | — | 100 | — | scalar L603, maxLength 100 L604, allowEmptyString L605 | [templates/element/Employees/form.php:429](../../../hrm/templates/element/Employees/form.php#L429) |
| `coat_size` | text | `string\|null` | — | — | 100 | — | scalar L608, maxLength 100 L609, allowEmptyString L610 | [templates/element/Employees/form.php:430](../../../hrm/templates/element/Employees/form.php#L430) |

### 7. Quá trình công tác

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `date_end_probation` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L340, allowEmptyDateTime L341 | [templates/element/Employees/form.php:452](../../../hrm/templates/element/Employees/form.php#L452) |
| `date_quit_request` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L348, allowEmptyDateTime L349 | [templates/element/Employees/form.php:464](../../../hrm/templates/element/Employees/form.php#L464) |
| `date_quit` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L344, allowEmptyDateTime L345 | [templates/element/Employees/form.php:465](../../../hrm/templates/element/Employees/form.php#L465) |
| `termination_type` | text | `string\|null` | — | — | 32 | — | scalar L352, maxLength 32 L353, allowEmptyString L354 | [templates/element/Employees/form.php:466](../../../hrm/templates/element/Employees/form.php#L466) |
| `reason_resign_id` | dropdown | `int\|null` | `reason_resigns` | — | — | — | integer L357, allowEmptyString L358 | [templates/element/Employees/form.php:467](../../../hrm/templates/element/Employees/form.php#L467) |
| `other_reason_resign` | textarea | `string\|null` | — | — | 500 | — | scalar L361, maxLength 500 L362, allowEmptyString L363 | [templates/element/Employees/form.php:468](../../../hrm/templates/element/Employees/form.php#L468) |
| `is_handover` | checkbox | `bool\|null` | — | — | — | null | boolean L637, allowEmptyString L638 | [templates/element/Employees/form.php:480](../../../hrm/templates/element/Employees/form.php#L480) |
| `date_handover` | date | `\Cake\I18n\DateTime\|null` | — | — | — | — | dateTime L641, allowEmptyDateTime L642 | [templates/element/Employees/form.php:481](../../../hrm/templates/element/Employees/form.php#L481) |
| `is_black_list` | checkbox | `bool\|null` | — | — | — | null | boolean L366, allowEmptyString L367 | [templates/element/Employees/form.php:493](../../../hrm/templates/element/Employees/form.php#L493) |
| `back_list_reason` | textarea | `string\|null` | — | — | 500 | — | scalar L370, maxLength 500 L371, allowEmptyString L372 | [templates/element/Employees/form.php:494](../../../hrm/templates/element/Employees/form.php#L494) |

### 8. Gia đình & hồ sơ khác

| Field | Control | Kiểu Entity | Options | Bắt buộc UI | Maxlength UI | Mặc định UI | Validator EmployeesTable | Nguồn form |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `emergency_contact_name` | text | `string\|null` | — | — | 50 | — | scalar L321, maxLength 50 L322, allowEmptyString L323 | [templates/element/Employees/form.php:515](../../../hrm/templates/element/Employees/form.php#L515) |
| `emergency_relation_type` | text | `string\|null` | — | — | 32 | — | scalar L326, maxLength 32 L327, allowEmptyString L328 | [templates/element/Employees/form.php:516](../../../hrm/templates/element/Employees/form.php#L516) |
| `emergency_contact_phone` | text | `string\|null` | — | — | 50 | — | scalar L331, maxLength 50 L332, allowEmptyString L333 | [templates/element/Employees/form.php:517](../../../hrm/templates/element/Employees/form.php#L517) |
| `emergency_contact_adress` | textarea | `string\|null` | — | — | 500 | — | scalar L316, maxLength 500 L317, allowEmptyString L318 | [templates/element/Employees/form.php:518](../../../hrm/templates/element/Employees/form.php#L518) |
| `emergency_contact_tem_adress` | textarea | `string\|null` | — | — | 500 | — | scalar L311, maxLength 500 L312, allowEmptyString L313 | [templates/element/Employees/form.php:519](../../../hrm/templates/element/Employees/form.php#L519) |
| `household_name` | text | `string\|null` | — | — | 100 | — | scalar L500, maxLength 100 L501, allowEmptyString L502 | [templates/element/Employees/form.php:531](../../../hrm/templates/element/Employees/form.php#L531) |
| `household_phone` | text | `string\|null` | — | — | 32 | — | scalar L505, maxLength 32 L506, allowEmptyString L507 | [templates/element/Employees/form.php:532](../../../hrm/templates/element/Employees/form.php#L532) |
| `household_book_no` | text | `string\|null` | — | — | 50 | — | scalar L510, maxLength 50 L511, allowEmptyString L512 | [templates/element/Employees/form.php:533](../../../hrm/templates/element/Employees/form.php#L533) |
| `household_papers_type` | text | `string\|null` | — | — | 100 | — | scalar L515, maxLength 100 L516, allowEmptyString L517 | [templates/element/Employees/form.php:534](../../../hrm/templates/element/Employees/form.php#L534) |
| `household_id_number` | text | `string\|null` | — | — | 32 | — | scalar L520, maxLength 32 L521, allowEmptyString L522 | [templates/element/Employees/form.php:535](../../../hrm/templates/element/Employees/form.php#L535) |
| `house_hold_date_of_birth` | text | `string\|null` | — | — | 32 | — | scalar L525, maxLength 32 L526, allowEmptyString L527 | [templates/element/Employees/form.php:536](../../../hrm/templates/element/Employees/form.php#L536) |
| `house_holder_relation_type` | text | `string\|null` | — | — | 32 | — | scalar L530, maxLength 32 L531, allowEmptyString L532 | [templates/element/Employees/form.php:537](../../../hrm/templates/element/Employees/form.php#L537) |
| `house_hold_code` | text | `string\|null` | — | — | 50 | — | scalar L535, maxLength 50 L536, allowEmptyString L537 | [templates/element/Employees/form.php:538](../../../hrm/templates/element/Employees/form.php#L538) |
| `original_employee_id` | dropdown | `int\|null` | `employees` | — | — | — | integer L628, allowEmptyString L629 | [templates/element/Employees/form.php:550](../../../hrm/templates/element/Employees/form.php#L550) |
| `candidate_id` | dropdown | `int\|null` | `candidates` | — | — | — | integer L677, allowEmptyString L678 | [templates/element/Employees/form.php:551](../../../hrm/templates/element/Employees/form.php#L551) |
| `picture` | text | `string\|null` | — | — | 200 | — | scalar L618, maxLength 200 L619, allowEmptyString L620 | [templates/element/Employees/form.php:552](../../../hrm/templates/element/Employees/form.php#L552) |
| `file_attached` | textarea | `string\|null` | — | — | 500 | — | scalar L632, maxLength 500 L633, allowEmptyString L634 | [templates/element/Employees/form.php:553](../../../hrm/templates/element/Employees/form.php#L553) |
| `file_attached1` | textarea | `string\|null` | — | — | 500 | — | scalar L645, maxLength 500 L646, allowEmptyString L647 | [templates/element/Employees/form.php:554](../../../hrm/templates/element/Employees/form.php#L554) |
| `description` | textarea | `string\|null` | — | — | 100 | — | scalar L650, maxLength 100 L651, allowEmptyString L652 | [templates/element/Employees/form.php:555](../../../hrm/templates/element/Employees/form.php#L555) |

## Nạp danh mục, kiểm địa chỉ và lưu

1. **Options.** EmployeesController::getOptions authorize index. Query types nhận chuỗi phân tách dấu phẩy gồm 1–40 loại sau bỏ trùng. type/parent_id chỉ cho provinces, districts, wards và yêu cầu ID cha dương. OptionService áp dụng allowlist, metadata và điều kiện khả dụng. [Controller](../../../hrm/src/Controller/EmployeesController.php#L368) · [OptionService::getList](../../../hrm/src/Service/OptionService.php#L172)
2. **Cascades.** JS quản hai chuỗi thường trú và tạm trú độc lập. Country → province → district → ward. Đổi cha xóa lựa chọn cấp dưới; giữ điều kiện chống phản hồi cũ ghi vào cha mới. Position → job title và graduation → education được JS lọc cục bộ theo parent_id. Server kiểm cấp cha của hai địa chỉ. Mức enforce server cho hai cặp dropdown cục bộ cần duyệt riêng. [JS địa chỉ và local cascade](../../../hrm/webroot/js/modules/employees.js#L716) · [EmployeeAddressValidator::validate](../../../hrm/src/Service/EmployeeAddressValidator.php#L40)
3. **Whitelist.** EmployeeInputService::filter nhận cột có trong schema, entity accessible và scalar hoặc null. Chặn id, password, user_create, user_update, date_create, date_update, is_deleted. Trường *_id chuỗi rỗng thành null. Controller chuyển chuỗi rỗng khác ngoài mã/tên thành null. [EmployeeInputService::filter](../../../hrm/src/Service/EmployeeInputService.php#L27) · [EmployeesController::saveEmployee](../../../hrm/src/Controller/EmployeesController.php#L429)
4. **Validation.** Code và employee_name trim và bắt buộc. V1 trả 422 theo field khi mã trùng bản ghi is_deleted=0. Khi PUT thiếu cấp địa chỉ, ghép giá trị đang lưu rồi kiểm ID dương, cha tồn tại và thuộc đúng chuỗi. Mỗi bản ghi cha/con có is_deleted thì validator yêu cầu 0. Sau đó patchEntity, chạy Validator và RulesChecker theo các association đã khai báo. [saveEmployee](../../../hrm/src/Controller/EmployeesController.php#L451) · [EmployeesTable::buildRules](../../../hrm/src/Model/Table/EmployeesTable.php#L690)
5. **Ghi.** Transaction cập nhật date_update; thêm mới gán date_create và is_deleted=0. Thất bại rollback và trả lỗi field hoặc ném lỗi cho middleware. Delete truy vấn bản ghi hiện hành, đặt is_deleted=1 và date_update. Chốt quy tắc actor, mã trùng dòng đã xóa, ràng buộc liên quan và áp dụng nhất quán ở V2 sau DDL. [saveEmployee](../../../hrm/src/Controller/EmployeesController.php#L538) · [EmployeesController::delete](../../../hrm/src/Controller/EmployeesController.php#L334)

## Nghiệm thu

- Kiểm đủ tám tab, tên field, ngày, 0/null, checkbox ba trạng thái và edit payload một phần. Đổi cha và thử phản hồi options ngược thứ tự. Kiểm ảnh chỉ preview và các trường tệp theo nghiệp vụ đã duyệt.
- Kiểm từ chối cấp địa chỉ sai, thiếu cha, cấp đã xóa, input lồng array, audit/system field, nút/route ngoài quyền và các dòng qua filter nhiều đơn vị trùng nhánh.
- Kiểm soft delete, quyền nhìn các field tài khoản/PII, audit kiểu vật lý và hành vi quan hệ với WorkHistories, Users, bảng công. Ca V1/V2 DB và browser **NOT_TESTED**. [Đặc tả Employees](../requirements/employees.md) · [Checklist Starter](../development/starter-acceptance.md)
