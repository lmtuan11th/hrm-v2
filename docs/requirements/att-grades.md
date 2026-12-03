# AttGrades — Phân công phương thức tính công

## Phase 10 V2

**READY_FOR_MANUAL_ACCEPTANCE**. Danh sách riêng tại `/att-grades`, Modal dù form V1 là trang độc lập. Employee Lookup và loại phương thức là đầu vào. DATETIME bắt buộc và chống trùng đúng Employee + DATETIME, không gộp các thời điểm khác giờ cùng ngày. Code tùy chọn nhưng kiểm trùng active khi có. Vai trò của module là phân công, thông số kỳ và công thức ở AttGradeTypes. [Field mapping](../migration/attendance-configuration-field-mapping.md) · [Báo cáo Phase 10](../migration/phase-10-attendance-configuration-review.md)


## Phạm vi

**VERIFIED_FROM_SOURCE**. Template V1 `add`, `edit`, `index`. Gán grade theo cặp nhân viên/ngày hiệu lực. Kiểm trùng cặp và cả nhánh chọn theo ngày và theo kỳ.

Trang riêng, form Modal theo quy chuẩn Starter. [Nghiệp vụ](../business/roster-management.md) [Quy chuẩn giao diện](../development/hrm-ui-standard.md)

## Action, URL và permission V1

| Action | URL qua route V1 | HTTP | Authorization | Nguồn |
| --- | --- | --- | --- | --- |
| `index` | `/att-grades` | GET theo caller nếu là màn hình/lookup, action chưa khóa method | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:82](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L82) |
| `getList` | `/att-grades/get-list` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:89](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L89) |
| `view` | `/att-grades/view/{id}` | GET | view | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:131](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L131) |
| `add` | `/att-grades/add` | GET, POST | add | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:141](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L141) |
| `edit` | `/att-grades/edit/{id}` | GET, POST, PUT, PATCH | edit | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:153](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L153) |
| `delete` | `/att-grades/delete/{id}` | DELETE | delete | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:166](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L166) |
| `getOptions` | `/att-grades/get-options` | GET | index | [src/Controller/Concern/AttendanceCatalogCrudTrait.php:202](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L202) |

Mã quyền trong Policy hoặc Controller `att_grades.view`, `att_grades.create`, `att_grades.edit`, `att_grades.delete`. [Mapping quyền](../migration/permission-mapping.md)

## Danh sách và thao tác

- **Tìm kiếm** `employee_id`, `att_grade_type_id`.
- **Cột grid** `code`, `employee_id`, `att_grade_type_id`, `date_effective`.
- **Nút** Tìm/làm mới, thêm/sửa/xóa theo quyền.
- **Trang con** `add`, `edit`. Thêm/sửa V1 Full-page, dự kiến V2 Modal.

## Form và lookup

Cấu hình khai báo từng nhóm control. Dấu — ở cột mặc định chỉ trạng thái chưa khai báo ở control. Default vật lý cần DDL. [src/Service/AttendanceCatalogConfig.php](../../../hrm/src/Service/AttendanceCatalogConfig.php)

### Thông tin áp dụng

| Field | Control | Options | Bắt buộc | Giới hạn | Mặc định UI |
| --- | --- | --- | --- | --- | --- |
| `code` | text | — | — | 32 | — |
| `employee_id` | dropdown | `employees` | Có | — | — |
| `att_grade_type_id` | dropdown | `att_grade_types` | Có | — | — |
| `date_effective` | datetime | — | Có | — | — |
| `description` | textarea | — | — | 100 | — |

## Dữ liệu, validation và associations

- **Bảng** [att_grades](../migration/database-schema-evidence.md#att_grades). NEEDS_DATABASE_SCHEMA cho kiểu vật lý, default, nullable, indexes và FK.
- **Audit và cờ lưu trữ** —. Áp dụng điều kiện đọc/ghi tại action hoặc service nguồn.
- **Associations ORM** belongsTo `Employee` className `Employees`, foreignKey `employee_id`, joinType `LEFT` L17<br>belongsTo `AttGradeType` className `AttGradeTypes`, foreignKey `att_grade_type_id`, joinType `LEFT` L22.

| Field | Validator trong Table |
| --- | --- |
| `date_effective` | notEmptyString L31 |

Nguồn [src/Model/Table/AttGradesTable.php](../../../hrm/src/Model/Table/AttGradesTable.php).

## Quy tắc ghi, transaction và lỗi

Input và validation dựa vào metadata và Service, sau đó qua ORM. Kiểm trường bắt buộc, kiểu, liên kết còn hiệu lực và trùng theo rule ở nguồn. Trait thực thi ghi/xóa theo cấu hình. Gán grade theo cặp nhân viên/ngày hiệu lực. Kiểm trùng cặp và cả nhánh chọn theo ngày và theo kỳ.

Điểm kiểm dữ liệu `findActiveOrFail` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:44](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L44) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:237](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L237).

Các điểm gọi transaction/khóa `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:180](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L180) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:186](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L186) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:194](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L194) · `delete` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:196](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L196) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:269](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L269) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:280](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L280) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:288](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L288) · `saveCatalog` [src/Controller/Concern/AttendanceCatalogCrudTrait.php:290](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L290).

Status ghi tại nguồn 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:175](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L175) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:191](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L191) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:253](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L253) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:265](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L265) · 422 [src/Controller/Concern/AttendanceCatalogCrudTrait.php:285](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php#L285).

Service liên quan [src/Service/AttendanceCatalogService.php](../../../hrm/src/Service/AttendanceCatalogService.php).

## Ca kiểm thử và nghiệm thu

1. Thử từng quyền và action, thiếu/sai kiểu, lỗi lookup, bản ghi hết hiệu lực và lỗi ghi/xóa theo nguồn.
2. Thử danh sách, chi tiết, giữ trạng thái khi refresh và thông tin cũ trong dữ liệu liên kết.

Ca nghiệp vụ, DB và trình duyệt **NOT_TESTED** trong đợt phân tích này. Nghiệm thu theo action, dữ liệu và quyền trong tài liệu này, cùng checklist Starter. Có [tests/TestCase/Model/Table/AttGradesTableTest.php](../../../hrm/tests/TestCase/Model/Table/AttGradesTableTest.php) để rà độ phủ, kiểm nội dung trước khi dùng làm bằng chứng. [Checklist](../development/starter-acceptance.md)

## File tham chiếu

[src/Controller/AttGradesController.php](../../../hrm/src/Controller/AttGradesController.php) · [src/Controller/Concern/AttendanceCatalogCrudTrait.php](../../../hrm/src/Controller/Concern/AttendanceCatalogCrudTrait.php) · [src/Policy/AttGradesTablePolicy.php](../../../hrm/src/Policy/AttGradesTablePolicy.php) · [templates/AttGrades/add.php](../../../hrm/templates/AttGrades/add.php) · [templates/AttGrades/edit.php](../../../hrm/templates/AttGrades/edit.php) · [templates/AttGrades/index.php](../../../hrm/templates/AttGrades/index.php) · [webroot/js/modules/attendance-catalog.js](../../../hrm/webroot/js/modules/attendance-catalog.js) · [src/Model/Table/AttGradesTable.php](../../../hrm/src/Model/Table/AttGradesTable.php) · [src/Model/Entity/AttGrade.php](../../../hrm/src/Model/Entity/AttGrade.php) · [tests/Fixture/AttGradesFixture.php](../../../hrm/tests/Fixture/AttGradesFixture.php)
