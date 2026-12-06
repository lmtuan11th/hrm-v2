# Bộ ca kiểm thử Phase 16.8

Dùng dữ liệu mẫu và đối chiếu [quyền từng action](../migration/permission-mapping.md). Tiền tố với nhiều hậu tố, ví dụ `ethnics.view/create/edit`, biểu thị từng mã đã có tương ứng với thao tác. Kết quả kỹ thuật dùng phiên bản và evidence trong [báo cáo chạy](uat-execution-report.md).

## UAT-B01

**Quản trị · Đăng nhập và đăng xuất** · SA, RO, NO · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. Phiên hợp lệ.
- Dữ liệu. Tài khoản UAT đang hoạt động, sai mật khẩu, tài khoản đã vô hiệu hóa.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AdministrativeRolesTest, StarterCoreTest.
- Kết quả kỹ thuật. **PASS**. Fixture kiểm login/logout, CSRF và phiên tài khoản bị vô hiệu hóa. Hết hạn theo đồng hồ kiểm riêng.

1. Đăng nhập bằng tài khoản UAT.
2. Thử lại với mật khẩu sai.
3. Thử tài khoản đã vô hiệu hóa.
4. Thoát bằng nút Đăng xuất.

**Kỳ vọng.** Phiên hợp lệ mở trang chính. Tài khoản sai/vô hiệu hóa bị từ chối. Đăng xuất xóa phiên.

## UAT-B02

**Quản trị · Tài khoản và nhóm** · SA · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. users.view/create/edit, roles.view/create/update.
- Dữ liệu. Tài khoản và nhóm UAT01, một liên kết employee mẫu có sẵn.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AdministrativeRolesTest, StarterCoreTest, PermissionServiceTest.
- Kết quả kỹ thuật. **PARTIALLY_VERIFIED**. Routes và quyền quản trị, cập nhật liên kết và lookup đối chiếu được. Journey qua form thật và gán nhóm chờ UAT. Finding UAT-F02.

1. Mở Tài khoản và tạo tài khoản mẫu.
2. Gán nhóm UAT và lưu.
3. Sửa tên hiển thị, tải lại.
4. Mở lại tài khoản và kiểm nhóm.

**Kỳ vọng.** Chỉ có quyền phù hợp mới lưu, liên kết nhân viên cũ giữ nguyên khi sửa thông tin tài khoản.

## UAT-B03

**Quản trị · Quyền nhóm và quyền riêng** · SA, RO, NO · P0

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. permissions.view/assign, roles.view. Ethnics.view.
- Dữ liệu. Một nhóm fixture và một user fixture, quyền xem Dân tộc.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · PermissionServiceTest, AdministrativeRolesTest.
- Kết quả kỹ thuật. **PASS**. PermissionService fixture xác minh precedence, ủy quyền và từ chối hành động. Grant thật chờ DBA. Finding UAT-F02.

1. Gán quyền xem cho nhóm.
2. Đăng nhập user UAT để xem menu.
3. Áp dụng Deny riêng và mở phiên lại.
4. Thu hồi Deny, gán Allow riêng, rồi thu hồi quyền thử nghiệm.

**Kỳ vọng.** Quyền hữu hiệu phản ánh override, menu/API phù hợp. Người phân quyền chỉ gán được quyền mình nắm giữ.

## UAT-B04

**Danh mục · Dân tộc** · HR · P2

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. ethnics.view/create/edit/delete.
- Dữ liệu. Mã UAT-ETH, tên Dân tộc mẫu.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EthnicsControllerTest, EthnicsValidationTest.
- Kết quả kỹ thuật. **PASS**. CRUD/duplicate/xóa mềm kiểm trong Ethnics fixture, cancel ở browser fixture dùng Common.

1. Tìm theo mã.
2. Thêm, sửa và tải lại.
3. Thử lưu trùng mã.
4. Hủy hộp xác nhận xóa, mở lại rồi xác nhận trên bản ghi rời.

**Kỳ vọng.** Mã trùng bị từ chối. Hủy giữ dữ liệu. Xóa mềm hợp lệ và grid cập nhật.

## UAT-B05

**Danh mục · Tôn giáo, học vấn, nhân sự, hợp đồng** · HR · P2

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. religions.view/create/edit/delete, educations.view/create/edit/delete. Quyền từng danh mục theo Policy.
- Dữ liệu. Dữ liệu mẫu độc lập cho Tôn giáo, Học vấn, chức danh, vị trí, loại hợp đồng.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · MasterDataBatchOneTest, PhaseFourCatalogTest, ReferenceOptionServiceTest.
- Kết quả kỹ thuật. **PASS**. Batch One và Phase Four kiểm rules riêng, NULL/0, mã và các ràng buộc có fixture. Không chạy mọi màn hình danh mục trên browser runtime.

1. Thêm và tìm mẫu ở hai danh mục.
2. Chọn lookup tốt nghiệp và chức danh trong consumer liên quan.
3. Thử xóa danh mục còn tham chiếu.
4. Kiểm dữ liệu sau lọc theo mã 0 và reset.

**Kỳ vọng.** Mỗi bảng giữ rules, liên kết, audit và kiểu số theo nghiệp vụ. Chặn xóa nếu còn tham chiếu.

## UAT-B06

**Danh mục · Vùng, địa chỉ và lookup** · HR · P2

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. regions.view, employees.view/edit.
- Dữ liệu. Vùng/địa chỉ mẫu có cả mã lịch sử.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeesTest, ReferenceOptionServiceTest.
- Kết quả kỹ thuật. **PASS**. Employees và OptionService test kiểm lookup và partial update. Địa chỉ hai cấp còn chờ quy tắc. Finding UAT-F06.

1. Mở Vùng và tra dữ liệu thử.
2. Mở hồ sơ và chọn tỉnh/huyện/xã có trong lookup.
3. Đổi cấp trên rồi kiểm lựa chọn cấp dưới.
4. Lưu thay đổi nhỏ với ID cũ hợp lệ.

**Kỳ vọng.** Lookup khớp chuỗi đang đổi. Giá trị lịch sử không bị xóa khi lưu nhóm khác.

## UAT-B07

**Cơ cấu · Cây, parent và chuyển đơn vị** · HR · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. org_structures.view/create/edit/delete.
- Dữ liệu. Cây UAT gồm đơn vị cha, hai đơn vị con, một nhân viên thuộc nhánh.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · OrgStructuresTest, EmployeesTest.
- Kết quả kỹ thuật. **PASS**. OrgStructures/Employees fixture xác minh CRUD, blocker, lọc và lookup.

1. Thêm một đơn vị cha và con.
2. Đổi parent hợp lệ.
3. Thử chọn chính nó hoặc hậu duệ làm parent.
4. Thử xóa đơn vị còn con hoặc nhân viên.
5. Lọc hồ sơ theo nhánh.

**Kỳ vọng.** Hierarchy hợp lệ, chặn chu trình/parent sai và xóa có tham chiếu. Scope lọc theo cây được giữ.

## UAT-B08

**Cơ cấu · Chọn đơn vị trên cây và modal** · HR, AT · P2

- Điều kiện. Có fixture browser cục bộ hoặc host UAT đã duyệt.
- Quyền. Quyền xem consumer, ví dụ org_rosters.view và quyền lưu tương ứng.
- Dữ liệu. Cây mẫu hai tầng, modal lịch đơn vị.
- Bằng chứng. MOCKED_BROWSER_TEST · tree-dropdown.html, tree-dropdown-modal.html.
- Kết quả kỹ thuật. **PASS**. Hai fixture Chrome báo PASS. Token/quyền và dữ liệu role thật chờ UAT.

1. Chọn một đơn vị trong form.
2. Ở bộ lọc nhiều đơn vị, thử chọn tất cả, bỏ tất cả, cascade và indeterminate.
3. Tìm rồi xóa lựa chọn.
4. Mở modal và kiểm vị trí popup/khi cuộn.

**Kỳ vọng.** Single trả một ID, multi theo nhánh, tìm/xóa hoạt động. Popup ở trong vùng thao tác của modal.

## UAT-B09

**Danh mục · Kiểm tra giá trị nhập sai** · HR · P2

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. ethnics.create/edit. Không cần phiên với unit test validator.
- Dữ liệu. Mã dài hơn 32 ký tự, tên quá dài, thứ tự âm, thứ tự bằng 0.
- Bằng chứng. UNIT_TEST · EthnicsValidationTest.
- Kết quả kỹ thuật. **PASS**. Unit test chạy trực tiếp validator với giới hạn schema, ký tự và 0. Lỗi giao diện cần kiểm trong B04/G02.

1. Mở form Dân tộc.
2. Thử lần lượt mã dài và thứ tự âm.
3. Sửa lại đúng độ dài và thứ tự 0.

**Kỳ vọng.** Từ chối giá trị sai. Giá trị 0 hợp lệ và không bị bỏ khi gửi.

## UAT-C01

**Nhân viên · Tiếp nhận và kiểm tra hồ sơ** · HR, NV · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/create/edit.
- Dữ liệu. UAT-E001, đơn vị UAT-A, ngày vào làm 01/12/2025, ngày sinh 29/02/2000.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeesTest.
- Kết quả kỹ thuật. **PASS**. EmployeesTest kiểm create/list/modal lookup đầu vào, audit và trường bảo vệ. Journey liên module ở C06.

1. Mở Nhân viên và thêm hồ sơ.
2. Nhập cá nhân, liên hệ, địa chỉ và công việc.
3. Lưu rồi tra lại theo mã, kiểm phòng ban và ngày.

**Kỳ vọng.** Hồ sơ nằm đúng đơn vị, ngày hợp lệ, audit theo tài khoản. Thiếu dữ liệu hoặc mã trùng bị từ chối.

## UAT-C02

**Nhân viên · Sửa hồ sơ và chuyển tab** · HR, RO · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/edit. RO chỉ employees.view.
- Dữ liệu. Hồ sơ UAT-E001 có nhiều nhóm thông tin, địa chỉ lịch sử.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeesTest, frontend-regression-report.md.
- Kết quả kỹ thuật. **PARTIALLY_VERIFIED**. HTTP kiểm template full-page, permission, PUT từng phần và history. Hủy/chuyển tab thật sau nhập cần người dùng. Finding UAT-F02.

1. Mở hồ sơ và lần lượt chuyển tám tab.
2. Đổi duy nhất số liên hệ mẫu rồi lưu, tải lại.
3. Thử Hủy hoặc về danh sách khi đang nhập.
4. Mở bằng user chỉ đọc.

**Kỳ vọng.** Các nhóm không đổi giữ nguyên. Hủy không lưu. Tài khoản chỉ đọc không sửa được.

## UAT-C03

**Quá trình công tác · Điều chuyển và lịch hiệu lực** · HR, AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/edit, contracts.view, attendances.calculate. Lookup theo consumer.
- Dữ liệu. Nhân viên mẫu có lịch sử A→B giữa kỳ và dòng hiệu lực tương lai.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeesTest, attendance-end-to-end-parity-report.md.
- Kết quả kỹ thuật. **PARTIALLY_VERIFIED**. Reader và parity xác minh lịch sử/tie theo baseline. Chưa có writer WorkHistories đã xác nhận trong V2. Finding UAT-F06.

1. Tra lịch sử đã chuẩn bị.
2. Đổi thông tin hiện tại của hồ sơ UAT.
3. Đối chiếu ca và công trước/sau mốc, kiểm dòng tương lai.

**Kỳ vọng.** Thay thông tin hiện tại không ghi đè lịch sử. Resolver chọn theo ngày nghiệp vụ. Không tạo bước duyệt điều chuyển.

## UAT-C04

**Nhân viên · Nghỉ việc và điều kiện tính công** · HR, AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/edit, contracts.view, attendances.calculate.
- Dữ liệu. Ba hồ sơ mẫu gồm có ngày nghỉ trước kỳ, Inactive còn thời gian làm việc và archive.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeesTest, AttendancesTest, attendance-golden-dataset-coverage.md.
- Kết quả kỹ thuật. **PARTIALLY_VERIFIED**. AT-21/29/31/32 và API regression giữ eligibility. Tác động liên module của quy trình nghỉ việc thật chưa ký. Finding UAT-F06.

1. Đối chiếu hồ sơ và hợp đồng mẫu trước/sau ngày nghỉ.
2. Chạy xem trước trên phạm vi từng người.
3. So điều kiện ngày vào/nghỉ, Inactive và archive.

**Kỳ vọng.** Dùng ngày hiệu lực và archive theo quy tắc hiện hành. Hợp đồng/lịch sử còn lại. Không tự kết thúc hợp đồng.

## UAT-C05

**Hồ sơ · Bằng cấp, chứng chỉ, ngân hàng, giấy tờ** · HR, NV · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employee_qualifications.view/create/edit/delete, employee_certificates.view/create/edit/delete, employee_bank_accounts.view/create/edit/delete, employee_document_requests.view/create/edit/delete theo thao tác.
- Dữ liệu. UAT-E001, tài khoản giả có số 0 đầu, giấy tờ mẫu.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeeProfessionalRecordsTest.
- Kết quả kỹ thuật. **PASS**. Fixture kiểm CRUD, projection và quyền consumer. Scope PII theo vai trò vận hành chờ xác nhận. Finding UAT-F02.

1. Mở từng danh sách riêng.
2. Tra đúng nhân viên rồi thêm/sửa dữ liệu mẫu.
3. Lọc và xóa mẫu khi được phép.
4. Mở bằng user lookup-only để kiểm dữ liệu nhạy cảm.

**Kỳ vọng.** Dữ liệu đúng nhân viên, ngày/flags lịch sử đúng. Lookup giới hạn projection. Số ngân hàng giữ số 0 đầu.

## UAT-C06

**Liên module · Tiếp nhận nhân viên** · HR, AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employees.view/create, contracts.view/create, att_grades.view/create, rosters.view/create.
- Dữ liệu. UAT-E001, đơn vị đã chuẩn bị, WorkHistory fixture, hợp đồng và grade/ca mẫu.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeesTest, ContractManagementTest, AttendanceConfigurationTest, RosterManagementTest.
- Kết quả kỹ thuật. **PARTIALLY_VERIFIED**. Controllers liên quan qua fixture riêng. Toàn chuỗi qua UI và tạo WorkHistory từ nguồn thực còn mở. Finding UAT-F06.

1. Tra danh mục và đơn vị.
2. Tạo hồ sơ và lấy mã.
3. Tra bối cảnh công tác có sẵn theo ngày.
4. Tạo hợp đồng cho đúng hồ sơ.
5. Gán grade và lịch cá nhân.
6. Mở lại từng màn hình đối chiếu ID và ngày.

**Kỳ vọng.** Hồ sơ, hợp đồng, grade và lịch áp đúng người. WorkHistories dùng nguồn đã phê duyệt.

## UAT-C07

**Hồ sơ · Khen thưởng và kỷ luật** · HR, NV · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. rewards.view/create/edit/delete, disciplines.view/create/edit/delete.
- Dữ liệu. Quyết định giả, nhân viên/người ký mẫu, tệp phi nhạy cảm.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · EmployeeDecisionsTest.
- Kết quả kỹ thuật. **PASS**. EmployeeDecisions fixture kiểm quyền, chính xác số, ràng buộc tệp và rollback.

1. Mở từng module, tạo quyết định có loại/ngày/người ký.
2. Đính kèm và tải tệp mẫu.
3. Đổi nội dung và kiểm lịch sử liên kết.
4. Thử tệp sai định dạng hoặc thao tác với user chỉ xem.

**Kỳ vọng.** Kiểm quyền lưu/tải, dữ liệu giữ đúng quyết định, rollback khi lưu tệp lỗi.

## UAT-D01

**Hợp đồng · Điều khoản, tiền và ngày** · HR · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. contracts.view/create/edit. Currencies.view nếu mở danh mục riêng.
- Dữ liệu. UAT-E001, số UAT-HD01, ngày có hiệu lực và một khoản lương chuỗi chính xác.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · ContractManagementTest.
- Kết quả kỹ thuật. **PASS**. ContractManagement fixture kiểm số/ngày/precision, whitelist và ID riêng theo khoản. Không kiểm mapping GUID live. Finding UAT-F07.

1. Mở hợp đồng mới.
2. Chọn nhân viên, loại, ngày, ngạch/bậc và từng tiền tệ cần dùng.
3. Nhập số hợp đồng thủ công và số tiền.
4. Lưu, sửa một trường và tra lại.
5. Thử ngày sai hoặc số trùng theo quy tắc.

**Kỳ vọng.** Kiểm khoảng ngày, số hợp đồng, audit, quyền. Lưu đúng khoản và ID tiền tệ, không tự áp lương từ ngạch/bậc.

## UAT-D02

**Phụ lục · Sửa đổi hợp đồng** · HR, RO · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. contracts.view/delete, appendix_contracts.view/create/edit/delete theo thao tác.
- Dữ liệu. Hai hợp đồng mẫu, phụ lục chỉ của UAT-HD01.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · ContractManagementTest.
- Kết quả kỹ thuật. **PASS**. Fixture HTTP xác minh scope, dữ liệu cha, chặn xóa và các trường tiền độc lập.

1. Mở UAT-HD01 và thêm phụ lục có hiệu lực, khoản tiền riêng.
2. Sửa, refresh và mở hợp đồng thứ hai.
3. So điều khoản cha trước/sau.
4. Thử xóa cha khi phụ lục còn hiệu lực rồi thử xóa riêng phụ lục.

**Kỳ vọng.** Phụ lục theo đúng cha và quyền riêng. Terms cha nguyên vẹn. Chặn mismatch và xóa cha còn phụ lục.

## UAT-D03

**Tiền tệ, ngạch và bậc · Tham chiếu** · HR · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. currencies.view/create/edit/delete. Contracts.view hoặc appendix_contracts.view khi lấy lookup qua consumer.
- Dữ liệu. Hai currency mẫu và một ID lịch sử, một bậc thuộc ngạch khác.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · ContractManagementTest, payroll-source-data.md.
- Kết quả kỹ thuật. **PASS**. Fixture xác minh default rõ ràng và ID lịch sử. DDL Currency ngoài snapshot chính và mapping runtime chưa kiểm. Finding UAT-F07.

1. Tra danh mục tiền tệ.
2. Đổi tiền tệ các khoản độc lập.
3. Chọn ngạch/bậc đúng, thử bậc sai ngạch.
4. Mở hợp đồng lịch sử có ID cũ rồi lưu thay đổi khác.

**Kỳ vọng.** Số tiền giữ nguyên, ID lịch sử được bảo toàn. SalaryRanks/Details chỉ đọc qua lookup trong phạm vi này.

## UAT-E01

**Chấm công · Phương thức và ngày hiệu lực** · AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. att_grade_types.view/create/edit, att_grades.view/create/edit.
- Dữ liệu. Hai grade mẫu, hai mốc DATETIME, nhân viên UAT-E001.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AttendanceConfigurationTest, attendance-end-to-end-parity-report.md.
- Kết quả kỹ thuật. **PASS**. Fixture HTTP và resolver 23/23 theo Phase 16.7. Tie, công thức ngoài grammar và kỳ cắt còn chờ nghiệp vụ. Finding UAT-F06.

1. Tạo phương thức theo cấu hình mẫu đã duyệt.
2. Gán grade cho nhân viên tại mốc giữa kỳ.
3. Tra lại trước/sau ngày hiệu lực.

**Kỳ vọng.** Giữ ngày giờ, lịch sử và lookup phù hợp. Công dùng grade đã giải đúng theo kỳ.

## UAT-E02

**Chấm công · Ca ngày, ca qua đêm, loại nghỉ** · AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. shifts.view/create/edit, leave_types.view/create/edit.
- Dữ liệu. Ca 08:00–17:00, ca 22:00–06:00, loại nghỉ mẫu.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AttendanceConfigurationTest, attendance-golden-dataset-coverage.md.
- Kết quả kỹ thuật. **PASS**. Fixture kiểm khoảng ca, ràng buộc và loại nghỉ. Holidays là input, không có CRUD độc lập trong phạm vi.

1. Tạo hai ca và điền giờ nghỉ.
2. Chọn ca qua ngày cho lịch mẫu.
3. Tạo loại nghỉ và kiểm lookup trong đơn phép.
4. Kiểm ngày lễ mẫu đã cấu hình sẵn.

**Kỳ vọng.** Ca qua ngày giữ giờ theo thiết kế và loại nghỉ được dùng. Ngày lễ đọc từ dữ liệu hiện có.

## UAT-E03

**Lịch làm việc · Cá nhân và đơn vị** · AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. rosters.view/create/edit/delete, org_rosters.view/create/edit/delete.
- Dữ liệu. Một lịch cá nhân, lịch đơn vị hai tuần, ca mẫu, hai mốc hiệu lực.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · RosterManagementTest, attendance-golden-dataset-coverage.md.
- Kết quả kỹ thuật. **PASS**. Fixture kiểm scope, overlap, open-end và slots. Tie cần xác nhận nếu dữ liệu trùng. Finding UAT-F06.

1. Gán lịch cá nhân rồi lịch đơn vị.
2. Kiểm bảy ô ca cá nhân và hai tuần đơn vị.
3. Thử khoảng trùng nhánh/người.
4. Đổi mốc và đối chiếu ca được chọn.

**Kỳ vọng.** Giữ quy tắc overlap và lịch sử, exact slots. Workday chọn theo resolver hiện hành.

## UAT-E04

**Nghỉ phép · Khoảng nghỉ và ảnh hưởng công** · HR, AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. leave_days.view/create/edit/delete, attendances.calculate khi xem Workday.
- Dữ liệu. Đơn nguyên/nửa ngày, một khoảng nhiều ngày, paid/unpaid và ngày giao với lễ/log.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · LeaveOvertimeManagementTest, attendance-golden-dataset-coverage.md.
- Kết quả kỹ thuật. **PASS**. Fixture form và parity kiểm ngày/half-day, duration, trạng thái, conflict kỹ thuật. Các ngoại lệ cần chủ nghiệp vụ xác nhận. Finding UAT-F06.

1. Tạo đơn phép mẫu và chọn trạng thái hỗ trợ.
2. Sửa, lọc ngày bắt đầu, xóa mẫu rời.
3. Đối chiếu Workday với đơn Approved, đơn ngoài khoảng và trường hợp chồng.

**Kỳ vọng.** Giữ thời lượng/ngày/trạng thái. Workday dùng input đã xác minh. Không tự trừ số dư phép.

## UAT-E05

**Tăng ca · Bốn loại, giờ duyệt và kỳ công** · HR, AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. overtimes.view/create/edit/delete, attendances.calculate.
- Dữ liệu. OT mẫu bốn slot, giờ duyệt và số lẻ. Fixture lịch sử có một slot âm.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · LeaveOvertimeManagementTest, AttendancesTest, attendance-golden-dataset-coverage.md.
- Kết quả kỹ thuật. **PASS**. Fixture HTTP kiểm thời điểm/precision/reference. Parity xác nhận OT âm có thể tăng bucket dương. Finding UAT-F06.

1. Tạo đơn với ngày công/ca/loại, lưu giờ đăng ký và giờ duyệt.
2. Lọc, sửa một trường và đọc lại.
3. So kết quả tính công cho đơn Approved.

**Kỳ vọng.** Giữ 4 slot và precision. Công dùng giờ duyệt theo engine hiện hành.

## UAT-E06

**Trực và ra trực · Trạng thái và snapshot** · AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. employee_duties.view/create/edit/submit/approve, duty_rests.view/create/edit/submit/approve theo thao tác.
- Dữ liệu. Trực đêm cuối tháng, gợi ý nghỉ bù đầu tháng, một ca không phải đêm.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · DutyManagementTest, attendance-end-to-end-parity-report.md.
- Kết quả kỹ thuật. **PASS**. Fixture xác minh workflow, rollback, snapshot chỉ đọc, độc lập 2 cờ. Quy định trả công trực chưa ký. Finding UAT-F06.

1. Tạo lịch trực mẫu.
2. Gửi và duyệt bằng vai trò có quyền.
3. Đối chiếu gợi ý nghỉ bù Draft.
4. Kiểm nghỉ đã duyệt và bảng công theo cấu hình fixture.

**Kỳ vọng.** Giữ trạng thái, liên kết trực gốc và rollback. Duty Analysis và Duty Credit độc lập.

## UAT-F01

**Log máy công · Reader, giờ và scope** · AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate qua Workday. Không có attendance_logs.*.
- Dữ liệu. Hai log cùng timestamp khác nguồn, một xóa mềm, log đúng biên và ngoài biên.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · WorkdaysTest, attendance-end-to-end-parity-report.md.
- Kết quả kỹ thuật. **PASS**. WorkdaysTest xác minh reader và timestamp. Không kiểm định danh ingress hoặc replay thật. Finding UAT-F03.

1. Dùng bộ log mẫu đã chuẩn bị.
2. Đối chiếu mã nhân viên, thời điểm và thiết bị.
3. Xem số dòng đọc và đối chiếu ngày công.

**Kỳ vọng.** Reader giữ dòng hợp lệ kể cả trùng timestamp, lọc xóa mềm và biên thời gian theo quy tắc.

## UAT-F02

**Log máy công · Đồng bộ, checkpoint và replay** · AT · P1

- Điều kiện. Có môi trường và cửa sổ thao tác do DBA và chủ nghiệp vụ duyệt.
- Quyền. Quyền tác vụ tích hợp cần xác nhận riêng.
- Dữ liệu. Bộ mẫu thiết bị, thẻ/employee mapping, checkpoint đầu/cuối, lỗi nguồn mô phỏng.
- Bằng chứng. ACTUAL_END_TO_END_TEST · attendance-sync-scheduler.md, technical-backlog.md.
- Kết quả kỹ thuật. **BLOCKED**. Không có SQL Server alias và chưa có cấu hình task/cursor, identity đã xác minh. Finding UAT-F03.

1. Khi có harness tích hợp duyệt, kiểm thử nhập mới và replay cùng tập mẫu.
2. Ngắt nguồn mô phỏng rồi xác minh resume và trạng thái.

**Kỳ vọng.** Một writer, khóa định danh và retry/replay theo hợp đồng đã duyệt.

## UAT-F03

**Ngày công · Xem trước, lọc, trạng thái thiếu log** · AT, RO · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate. Attendances.view một mình không mở Workdays.
- Dữ liệu. Kỳ 12/2025, cùng nhân viên/đơn vị, một ca thiếu lượt, một ca đêm và nghỉ phép.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · WorkdaysTest, attendance-end-to-end-parity-report.md.
- Kết quả kỹ thuật. **PASS**. API + parity xác minh lọc, UTC/local adapter đã nêu và kết quả theo kỳ. UX loading/empty chờ thực tế. Finding UAT-F05.

1. Chọn tháng và một nhân viên/đơn vị.
2. Xem trước và kiểm không thay số dòng lưu.
3. Tra dòng ca đêm và ngày thiếu log từ fixture đã chuẩn bị.
4. Thử chọn phạm vi rỗng hoặc không khớp.

**Kỳ vọng.** Xem trước không ghi. Kiểm hiện tượng thiếu log, trễ/sớm, nghỉ/phép/OT/duty đúng fixture. Validation rõ.

## UAT-F04

**Bảng công · Xem trước, chi tiết và quyền** · AT, RO · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.view, attendances.calculate theo thao tác.
- Dữ liệu. Kỳ 12/2025, có/không Workdays, ba scope đã hỗ trợ.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AttendancesTest.
- Kết quả kỹ thuật. **PASS**. AttendancesTest xác minh pagination, permission, guard, scope và dữ liệu lịch sử.

1. Lọc danh sách theo kỳ, đơn vị, người.
2. Mở chi tiết từng ngày và tổng hợp.
3. Chạy xem trước với quyền tính công.
4. Thử lại với user chỉ đọc và scope không hợp lệ.

**Kỳ vọng.** Detail đúng người/ngày, preview không ghi. Quyền xem không cho phép tính/sửa. Scope sai bị từ chối.

## UAT-F05

**Liên module · Từ ca và log qua bảng công tháng** · AT · P1

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate, attendances.view.
- Dữ liệu. Ca 22:00–06:00, 22:00:11 ngày 17 và 06:00:22 ngày 18/12/2025, ID riêng trong SQLite.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AttendancesTest::testMonthlyWorkflowCarriesAnOvernightLogIntoAttendanceAndProtectsTheExistingResult, attendance-end-to-end-parity-report.md.
- Kết quả kỹ thuật. **PASS**. Test HTTP mới qua cả hai writer SQLite có 26 assertions. Parity 32/32 ca ISO có cả các input nghỉ, OT, trực và dữ liệu lịch sử. Finding UAT-F01.

1. Xem trước Phân tích ngày công.
2. Đối chiếu kết quả đã lưu trong môi trường được duyệt.
3. Xem trước tính công rồi mở bảng công chi tiết.
4. So thời điểm qua ngày, tổng công và số log nguồn.

**Kỳ vọng.** Ngày công 17 chứa timestamp thô hai ngày. Item bảng công mang giờ từ Workday. Preview không ghi. Tính lại giữ header cũ khi gate đóng.

## UAT-F06

**Tính lại · Manual, identity và rollback** · AT · P0

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. attendances.calculate. Quyền sửa/xóa riêng và gate phù hợp.
- Dữ liệu. Bảng công fixture đã lưu có một row Manual/không rõ hoặc trùng. Một nhân viên mô phỏng lỗi.
- Bằng chứng. ISOLATED_INTEGRATION_TEST · AttendancesTest, WorkdaysTest.
- Kết quả kỹ thuật. **PASS**. Fixture kiểm thay thế, chặn Manual/ambiguous, protected snapshots, stale reads và rollback từng người. Không xác minh hai writer MySQL. Finding UAT-F04.

1. Xem đề xuất tính lại.
2. Kiểm thông báo bị chặn.
3. Tải lại và đối chiếu ID/header/items, audit và bản ghi Manual.
4. Đối chiếu fixture rollback do lỗi.

**Kỳ vọng.** Guard giữ dữ liệu cũ, reject khi không đủ điều kiện, không có phần ghi dở cho người lỗi.

## UAT-F07

**Chấm công · Kỳ thật và ghi dùng chung** · AT · P1

- Điều kiện. Có môi trường và cửa sổ thao tác do DBA và chủ nghiệp vụ duyệt.
- Quyền. attendances.calculate và phê duyệt kết nối/cutover.
- Dữ liệu. Môi trường MySQL UAT đã được DBA duyệt, một writer, snapshot synthetic.
- Bằng chứng. ACTUAL_END_TO_END_TEST · phase-16-09-readiness-review.md, attendance-recalculation-safety.md.
- Kết quả kỹ thuật. **BLOCKED**. Chưa có datasource MySQL UAT phù hợp và quyết định một writer, Manual/kỳ đóng. Finding UAT-F01.

1. Xác nhận môi trường và nguồn kỳ.
2. Đối chiếu kết quả hai bước với bộ mẫu nghiệp vụ.
3. Kiểm đồng thời, precision, khóa và phục hồi trong UAT độc lập.

**Kỳ vọng.** Round trip và lock đáp ứng phê duyệt, xác định rõ Manual/kỳ đóng, không chạy trên hrm.

## UAT-F08

**Báo cáo · Export chấm công/Payroll** · AT, HR · P3

- Điều kiện. Có tài liệu nguồn và kết quả đối chiếu đúng phiên bản.
- Quyền. Phạm vi export chưa được xác nhận.
- Dữ liệu. Kỳ mẫu 12/2025.
- Bằng chứng. STATIC_REVIEW · system-feature-parity-matrix.md, payroll-source-data.md.
- Kết quả kỹ thuật. **NOT_APPLICABLE**. Inventory và parity matrix chưa xác nhận export chấm công/Payroll trong phạm vi. Finding UAT-F09.

1. Kiểm kê màn hình bảng công và báo cáo phạm vi hiện tại.

**Kỳ vọng.** Chỉ nghiệm thu chức năng export khi có consumer và quy tắc đã duyệt.

## UAT-G01

**Trải nghiệm · Xác nhận xóa/tác vụ và thông báo** · HR, AT · P2

- Điều kiện. Có fixture browser cục bộ hoặc host UAT đã duyệt.
- Quyền. Theo màn hình dùng modal. Browser fixture không có auth.
- Dữ liệu. Modal form với nội dung chưa lưu, hộp SweetAlert2 và thông báo mẫu.
- Bằng chứng. MOCKED_BROWSER_TEST · sweetalert-dialog.html, phase-16-03-01-sweetalert2-dialog-standardization.md.
- Kết quả kỹ thuật. **PASS**. Chrome fixture SweetAlert2 16/16. Hủy có phát request hay không theo evidence Phase 16.3.1, chưa chạy module runtime.

1. Mở xác nhận rồi chọn Hủy, Esc và click ngoài.
2. Kiểm nội dung form, focus và backdrop.
3. Thử Confirm rồi kiểm PNotify theo kết quả mock.

**Kỳ vọng.** Hủy trả false, giữ dữ liệu/focus, không báo thành công sai. Dialog đúng nhãn, backdrop sạch.

## UAT-G02

**Trải nghiệm · Menu, grid, dropdown, lỗi mạng** · RO, HR, AT, NO · P2

- Điều kiện. Có fixture browser cục bộ hoặc host UAT đã duyệt.
- Quyền. Quyền xem theo module. Ghi cần quyền riêng.
- Dữ liệu. Một vai trò chỉ đọc, một người có quyền, một danh mục trống, kết nối mock lỗi.
- Bằng chứng. MOCKED_BROWSER_TEST · dropdown-label.html, browser-regression-report.md.
- Kết quả kỹ thuật. **PARTIALLY_VERIFIED**. Chrome dropdown-label PASS, Phase 16.3 có bằng chứng mock về form/grid. Mạng, double submit và UX xuyên các hành trình mới chưa kiểm live. Finding UAT-F08.

1. Mở danh sách từ menu, kiểm nút, cột thao tác và bộ lọc.
2. Thử loading/empty, giá trị ngày/dropdown, lỗi lưu.
3. Ngắt mạng mô phỏng và bấm Lưu hai lần ở môi trường test.
4. Kết nối lại và kiểm dữ liệu nháp đang nhập.

**Kỳ vọng.** Đủ chỉ dẫn, đúng trạng thái, giữ dữ liệu khi lỗi, không báo success sai hoặc gửi ghi trùng.

## UAT-G03

**Phân quyền · Ma trận vai trò UAT thực tế** · SA, HR, NV, AT, RO, NO · P1

- Điều kiện. Có người chịu trách nhiệm, môi trường và tài khoản thử đã duyệt.
- Quyền. Grant đã phê duyệt theo Policy, không suy từ tên vai trò.
- Dữ liệu. Các tài khoản UAT thật đã được phê duyệt trên môi trường cách ly, dữ liệu không nhạy cảm.
- Bằng chứng. MANUAL_USER_ACCEPTANCE · master-uat-plan.md, permission-mapping.md.
- Kết quả kỹ thuật. **PENDING_USER_ACCEPTANCE**. Vận hành chưa cung cấp tài khoản và quyền UAT đã phê duyệt. Bộ persona hiện là fixture. Finding UAT-F02.

1. Mở từng vai trò theo kịch bản được giao.
2. Kiểm menu, toolbar, ghi và xem trường nhạy cảm theo phạm vi được duyệt.
3. Ghi role, kết quả và finding.

**Kỳ vọng.** Quyền hữu hiệu phù hợp vai trò và phạm vi do owner chốt.

## UAT-G04

**Quản trị · Hết hạn phiên theo thời gian triển khai** · RO, NO · P2

- Điều kiện. Có hồ sơ mẫu và tài khoản UAT với quyền phù hợp trên môi trường độc lập.
- Quyền. Phiên hợp lệ ban đầu.
- Dữ liệu. Thời hạn session đã xác nhận trên host UAT.
- Bằng chứng. ACTUAL_END_TO_END_TEST · EthnicsControllerTest, StarterCoreTest, phase-16-05-permission-security-review.md.
- Kết quả kỹ thuật. **NOT_TESTED**. Fixture Ethnics kiểm mô phỏng session expiry. Revoked/invalid session ở B01. Thời hạn theo đồng hồ host chưa chạy. Finding UAT-F02.

1. Mở trang với tài khoản thử.
2. Chờ đúng thời hạn, thao tác lại.
3. Kiểm thông báo và yêu cầu đăng nhập lại.

**Kỳ vọng.** Phiên hết hạn mất quyền, hành vi page/API theo cấu hình.

## UAT-G05

**Payroll · Điều khoản hiệu lực và dữ liệu nguồn** · HR, AT · P1

- Điều kiện. Có tài liệu nguồn và kết quả đối chiếu đúng phiên bản.
- Quyền. Quyền đọc được phê duyệt theo từng nguồn.
- Dữ liệu. Bộ mẫu entity/ngày/tiền/giờ và điều khoản thay đổi giữa kỳ.
- Bằng chứng. STATIC_REVIEW · payroll-source-data.md, uat-pending-business-decisions.md.
- Kết quả kỹ thuật. **NEEDS_BUSINESS_CONFIRMATION**. Đã đối chiếu source/schema và evidence fixture. Chưa có mapping runtime/đặc tả tính lương. Finding UAT-F09.

1. Đối chiếu bảng nguồn và giới hạn theo tài liệu Payroll.
2. Ghi nhận quy tắc chưa chốt và chủ quyết định.
3. Khi có đặc tả, xác nhận kỳ và ưu tiên với người phụ trách.

**Kỳ vọng.** Các nguồn được nhận diện với type, precision, hiệu lực và giới hạn. Chốt nghiệp vụ trước Phase 17.

## UAT-G06

**Chứng nhận · Ghi nhận nghiệm thu nghiệp vụ** · SA, HR, AT, RO · P1

- Điều kiện. Có người chịu trách nhiệm, môi trường và tài khoản thử đã duyệt.
- Quyền. Vai trò nghiệp vụ đã được chỉ định.
- Dữ liệu. Checklist trống, kết quả test và sổ finding.
- Bằng chứng. MANUAL_USER_ACCEPTANCE · manual-uat-checklist.md, uat-sign-off-template.md.
- Kết quả kỹ thuật. **PENDING_USER_ACCEPTANCE**. Chưa nhận feedback, chưa có chữ ký người dùng.

1. Chạy checklist theo phạm vi.
2. Đính kèm bằng chứng phi nhạy cảm và đánh giá findings.
3. Ghi quyết định và chữ ký nếu có thẩm quyền.

**Kỳ vọng.** Kết luận gắn với phiên bản, vai trò, môi trường, phạm vi, ngoại lệ và chữ ký.

## Ca âm

| Điều kiện | UAT | Điểm cần đối soát |
| --- | --- | --- |
| Thiếu required, ID không tồn tại, trùng mã và ngày sai | B04, B09, C01, D01, F04 | Phản hồi 422 hoặc 409 khi quy tắc trùng áp dụng. Dữ liệu cũ nguyên vẹn. |
| Parent sai, chu trình, phụ lục sai cha, bản ghi còn tham chiếu | B05, B07, D02 | Chặn thao tác và tải lại để kiểm dữ liệu theo cha. |
| Thiếu grade/lịch/log/Workdays và phạm vi sai | E01–E03, F03–F05 | Validation hoặc skipped tùy input và mô-đun. Đối chiếu ngày và scope. |
| Thiếu quyền, thu hồi phiên, CSRF và hết thời hạn | B01–B03, F04, G03–G04 | Kiểm redirect, 403/JSON theo route, phản hồi và dữ liệu còn nguyên. |
| Tính lại, Manual, stale input và lỗi khi ghi | F05–F07 | Đối chiếu header, chi tiết, audit, ID, rollback theo người. |
| Hủy, lỗi API/mạng và bấm Lưu lặp | B04, G01–G02 | Đếm request mock, kiểm draft/loading và thông báo. Phần xuyên module chờ UAT. |
