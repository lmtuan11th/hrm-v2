# Quản lý địa chỉ hành chính

## Áp dụng cho Employees Phase 6

Hai nhóm địa chỉ có cascade độc lập và bỏ response cũ khi người dùng đổi cha. View tra nhãn lịch sử theo ID đang lưu trên hồ sơ đã authorize. Server kiểm cả chuỗi khi một ID trong nhóm thay đổi. PUT ngoài địa chỉ giữ NULL, 0 và ID lịch sử. Chrome fixture đã kiểm độ trễ và reset. Luồng hai cấp vẫn BLOCKED vì chưa có nguồn xác minh. [EmployeeAddressValidator](../../src/Service/EmployeeAddressValidator.php) · [Nghiệm thu](../migration/phase-06-employee-review.md)

## Cách HRM V1 lưu và tra địa chỉ

Employees lưu riêng thường trú `permanent_*` và tạm trú `temporary_*`. Mỗi nhóm có `country_id`, `province_id`, `district_id`, `ward_id` và `address` chi tiết. Bốn ID là INT signed nullable, địa chỉ chi tiết là VARCHAR(500) nullable. Nơi sinh, nơi cấp giấy tờ và nguyên quán có ID tỉnh riêng qua `place_of_birth_id`, `place_id_number_id` và `origin_id`. OrgStructures giữ tỉnh/huyện/xã và địa chỉ, còn Locations có cả ID quốc gia. Candidates dùng tên field riêng cho hai nhóm. [Employees Table](../../../hrm/src/Model/Table/EmployeesTable.php) · [Form V1](../../../hrm/templates/element/Employees/form.php) · [DDL](../migration/database-schema-evidence.md)

| Bảng | Khóa cha | Nguồn nhãn | Dữ liệu cần giữ |
| --- | --- | --- | --- |
| `countries` | Gốc | `name` | ID, code, ins_code, tax_code, default và thứ tự |
| `provinces` | `country_id` nullable | `name` | ID, code, ins_code, tax_code, map_code và region_id |
| `districts` | `province_id` nullable | `name` | ID, code, ins_code, tax_code và thứ tự |
| `wards` | `district_id` nullable | `name` | ID, code, ins_code, tax_code, thứ tự và full_address |

Bốn bảng có PK INT signed tự tăng, audit actor INT nullable, timestamp nullable, cờ xóa NOT NULL mặc định 0 và index mã thường. Các cột cha có index. Table V1 xác minh khóa cha về mặt ORM. V1 OptionService sắp theo tên và ID. Địa chỉ thuộc luồng ba cấp **tỉnh → huyện → xã**, với quốc gia là điều kiện áp dụng ở form Employees và Locations. Các trường chỉ chọn tỉnh có thể nạp danh sách tỉnh không lọc quốc gia. [OptionService V1](../../../hrm/src/Service/OptionService.php) · [Validator V1](../../../hrm/src/Service/EmployeeAddressValidator.php) · [DDL](../migration/database-schema-evidence.md#countries)

Khi lưu, EmployeeInputService chuẩn hóa dropdown trống về NULL. Controller V1 ghép dữ liệu gửi lên với địa chỉ đang lưu rồi validator kiểm quan hệ và hiệu lực. Phường/xã có ID nhưng thiếu huyện sẽ báo thiếu cấp trên. V1 JS nạp tỉnh theo quốc gia, huyện theo tỉnh và xã theo huyện. Mỗi nhóm địa chỉ có bộ đếm request riêng để ngăn kết quả cũ ghi đè lựa chọn mới. Khi sửa, JS thêm nhãn dự phòng cho ID lịch sử vắng trong options. [Employees Controller](../../../hrm/src/Controller/EmployeesController.php) · [EmployeeInputService](../../../hrm/src/Service/EmployeeInputService.php) · [Employees JS](../../../hrm/webroot/js/modules/employees.js)

## Hợp đồng lookup khi triển khai form

| Tình huống | Dữ liệu server | Hành vi form |
| --- | --- | --- |
| Mở mới | `getReferenceList('countries')` | Khởi tạo JqxCommon, để các cấp con rỗng và disabled |
| Chọn cha | `provinces(country_id)`, `districts(province_id)`, `wards(district_id)` | Xóa giá trị mọi cấp dưới trước khi tải. Dùng request version theo từng nhóm. Chỉ gán kết quả nếu cha vẫn là ID gửi đi. |
| Bỏ chọn cha | Huyện và xã thiếu cha trả danh sách rỗng | Tỉnh theo địa chỉ cũng phải xóa ngay. Chỉ dùng danh sách tỉnh không lọc ở trường tỉnh độc lập. |
| Bind hồ sơ đã lưu | ID, tên, code, parent_id, nạp theo thứ tự cha → con | Đợi nạp source trước `JqxCommon.setDropdown`. Khóa sự kiện reset trong khi bind. Dùng FormCommon đọc field trực tiếp và giữ NULL. |
| ID lịch sử | `findReferenceOption` theo đúng ID đang lưu trên hồ sơ đã authorize, cho phép đọc đã xóa ở lần hiển thị đó | Hiển thị nhãn lịch sử trong đúng hồ sơ. Nếu hàng đã mất, hiển thị ID lưu và ghi nhận cần đối chiếu. Tách nhãn lịch sử khỏi lựa chọn ghi mới. |
| PUT địa chỉ | Dùng ID hiện hữu và ID thay đổi để kiểm đúng cha, dải ID, trạng thái và quyền | Khi sửa địa chỉ, kiểm giá trị đang chọn. PUT field khác cần giữ nguyên các ID cũ và nội dung địa chỉ. |

Các lời gọi trên dùng cùng connection đã xác minh của consumer. Service trả projection `id/name/code/parent_id` và sắp theo name/ID. Consumer authorize theo hồ sơ và truyền ID lịch sử từ bản ghi đã đọc. Phần form, route và nghiệm thu JqxCommon ở Phase 5/6 theo màn hình sử dụng. [OptionService V2](../../src/Service/OptionService.php) · [Kế hoạch lookup](../development/option-service-plan.md)

## Địa chỉ hai cấp và quy đổi lịch sử

Snapshot và luồng V1 được đối chiếu chỉ xác nhận `wards.district_id`. Chưa tìm được `wards.province_id`, bảng ánh xạ cũ–mới, cột phiên bản địa giới hoặc đường chọn xã trực tiếp theo tỉnh trong các nguồn này. `provinces.map_code` và `wards.full_address` có giá trị lưu trữ riêng, chưa đủ bằng chứng dùng để quy đổi ID. Bản ghi xã thiếu huyện không xác định được tỉnh qua hợp đồng hiện tại. Dữ liệu thực tế có mã phiên bản hoặc đơn vị mới vẫn chờ đối soát chỉ đọc trên endpoint đã xác minh.

| Hạng mục | Trạng thái | Điều kiện |
| --- | --- | --- |
| Tạo/sửa và binding địa chỉ ba cấp | Lookup PASS ngoại tuyến. Smoke JqxCommon PASS với fixture, form thực tế NOT_TESTED. | Nghiệm thu với consumer, đối chiếu hai địa chỉ độc lập, đổi cha nhanh, dữ liệu lịch sử và quyền sửa. |
| Tạo/sửa và binding địa chỉ hai cấp | BLOCKED | Xác minh nguồn có quan hệ tỉnh → xã, ID và phiên bản hiệu lực. |
| Mapping cũ → mới | BLOCKED | Cần bảng đối chiếu hoặc quy tắc do nghiệp vụ xác nhận và fixture một–nhiều/nhiều–một nếu có. |
| Cập nhật nguồn hoặc thay đổi schema | NEEDS_APPROVAL nếu phát sinh | Đề xuất riêng về phiên bản, cách giữ lịch sử, backup và tác động lên hai app. |

Giữ `district_id` và các ID lịch sử trong cả hai địa chỉ. Ghi nhận Phase 4.4 dựa trên source và schema-only. Lịch sử và dữ liệu đang dùng cần xác nhận trong quy trình thực tế trước khi mở viết hai cấp. [Báo cáo Phase 4.4](../migration/phase-04-04-master-data-review.md)
