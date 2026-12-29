<?php
$sections = [
    'Thông tin chung' => [
        ['code', 'Mã nhân viên', 'text', null, 32, true],
        ['employee_name', 'Họ và tên nhân viên', 'text', null, 100, true],
        ['nick_name', 'Tên gọi khác', 'text', null, 50, false],
        ['gender', 'Giới tính', 'dropdown', 'genders', 32, false],
        ['dob', 'Ngày sinh', 'date', null, null, false],
        ['yob', 'Năm sinh', 'number', null, null, false],
        ['marital_status', 'Tình trạng hôn nhân', 'dropdown', 'marital_statuses', null, false],
        ['place_of_birth_id', 'Tỉnh thành nơi sinh', 'dropdown', 'provinces', null, false],
        ['place_of_birth', 'Nơi sinh dạng văn bản', 'text', null, 200, false],
        ['status', 'Trạng thái nhân viên', 'text', null, 32, false],
        ['date_employment', 'Ngày vào làm việc', 'date', null, null, false],
    ],
    'Công việc & tổ chức' => [
        ['org_structure_id', 'Đơn vị tổ chức', 'treeSingle', 'org_structures', null, false],
        ['location_id', 'Địa điểm làm việc', 'dropdown', 'locations', null, false],
        ['position_id', 'Vị trí công việc', 'dropdown', 'positions', null, false],
        ['job_title_id', 'Chức danh công việc', 'dropdown', 'job_titles', null, false],
        ['employee_type_id', 'Loại nhân viên', 'dropdown', 'employee_types', null, false],
        ['employee_group_id', 'Nhóm nhân viên', 'dropdown', 'employee_groups', null, false],
        ['employee_level_id', 'Cấp bậc nhân viên', 'dropdown', 'employee_levels', null, false],
        ['direct_supervisor_id', 'Người quản lý trực tiếp', 'dropdown', 'employees', null, false],
        ['senior_manager_id', 'Quản lý cấp cao', 'dropdown', 'employees', null, false],
        ['job_rotation_type', 'ID loại điều chuyển công việc', 'number', null, null, false],
        ['date_effective', 'Ngày bắt đầu có hiệu lực', 'date', null, null, false],
        ['labor_form_id', 'Hình thức lao động', 'dropdown', 'labor_forms', null, false],
        ['labor_type_id', 'Loại lao động', 'dropdown', 'labor_types', null, false],
        ['cost_center_id', 'Trung tâm chi phí', 'dropdown', 'cost_centers', null, false],
    ],
    'Liên hệ & địa chỉ' => [
        ['mobile_phone', 'Số điện thoại di động', 'text', null, 32, false],
        ['business_email', 'Email công ty', 'text', null, 50, false],
        ['private_email', 'Email cá nhân', 'text', null, 50, false],
        ['home_phone', 'Số điện thoại nhà', 'text', null, 32, false],
        ['business_phone', 'Số điện thoại công việc', 'text', null, 32, false],
        ['permanent_country_id', 'Quốc gia thường trú', 'dropdown', 'countries', null, false],
        ['permanent_province_id', 'Tỉnh thành thường trú', 'dropdown', 'provinces', null, false],
        ['permanent_district_id', 'Quận huyện thường trú', 'dropdown', 'districts', null, false],
        ['permanent_ward_id', 'Phường xã thường trú', 'dropdown', 'wards', null, false],
        ['permanent_address', 'Địa chỉ thường trú chi tiết', 'textarea', null, 500, false],
        ['temporary_country_id', 'Quốc gia tạm trú', 'dropdown', 'countries', null, false],
        ['temporary_province_id', 'Tỉnh thành tạm trú', 'dropdown', 'provinces', null, false],
        ['temporary_district_id', 'Quận huyện tạm trú', 'dropdown', 'districts', null, false],
        ['temporary_ward_id', 'Phường xã tạm trú', 'dropdown', 'wards', null, false],
        ['temporary_address', 'Địa chỉ tạm trú chi tiết', 'textarea', null, 500, false],
    ],
    'Giấy tờ & học vấn' => [
        ['id_number', 'Số CCCD hoặc giấy tờ định danh', 'text', null, 32, false],
        ['date_id_number', 'Ngày cấp giấy tờ định danh', 'date', null, null, false],
        ['place_id_number_id', 'Tỉnh thành nơi cấp giấy tờ', 'dropdown', 'provinces', null, false],
        ['place_id_number', 'Nơi cấp giấy tờ định danh', 'text', null, 50, false],
        ['passport_no', 'Số hộ chiếu', 'text', null, 32, false],
        ['date_passport', 'Ngày cấp hộ chiếu', 'date', null, null, false],
        ['date_expiry_passport', 'Ngày hết hạn hộ chiếu', 'date', null, null, false],
        ['place_passport', 'Nơi cấp hộ chiếu', 'text', null, 50, false],
        ['nationality_id', 'Quốc tịch', 'dropdown', 'nationalities', null, false],
        ['ethnic_id', 'Dân tộc', 'dropdown', 'ethnics', null, false],
        ['religion_id', 'Tôn giáo', 'dropdown', 'religions', null, false],
        ['origin_id', 'Tỉnh thành nguyên quán', 'dropdown', 'provinces', null, false],
        ['origin_country', 'Quốc gia nguyên quán', 'text', null, 200, false],
        ['graduation_id', 'Trình độ tốt nghiệp', 'dropdown', 'graduations', null, false],
        ['education_id', 'Trình độ học vấn', 'dropdown', 'educations', null, false],
    ],
    'Chấm công & lương' => [
        ['card_code', 'Mã chấm công', 'text', null, 32, false],
        ['date_card_code', 'Ngày cấp MCC', 'date', null, null, false],
        ['att_grade_type_id', 'Loại cấp bậc chấm công', 'dropdown', 'att_grade_types', null, false],
        ['annual_leave_days', 'Số ngày phép năm', 'number', null, null, false],
        ['payroll_group_id', 'Nhóm tính lương', 'dropdown', 'payroll_groups', null, false],
        ['payroll_table_id', 'Bảng lương', 'dropdown', 'payroll_tables', null, false],
        ['pit_code', 'Mã số thuế thu nhập cá nhân', 'text', null, 32, false],
        ['date_pit_code', 'Ngày cấp mã số thuế', 'date', null, null, false],
        ['place_pit_code', 'Nơi cấp mã số thuế', 'text', null, 50, false],
    ],
    'Bảo hiểm & sức khỏe' => [
        ['social_ins_no', 'Số bảo hiểm xã hội', 'text', null, 200, false],
        ['social_ins_register_date', 'Ngày đăng ký bảo hiểm xã hội', 'date', null, null, false],
        ['social_ins_issued_date', 'Ngày cấp bảo hiểm xã hội', 'date', null, null, false],
        ['social_ins_issued_place', 'Nơi cấp bảo hiểm xã hội', 'text', null, 300, false],
        ['socical_ins_no_join', 'Đánh dấu không tham gia bảo hiểm xã hội', 'checkbox', null, null, false],
        ['status_book_social', 'Trạng thái sổ bảo hiểm xã hội', 'text', null, 100, false],
        ['unemployment_ins_register_date', 'Ngày đăng ký bảo hiểm thất nghiệp', 'date', null, null, false],
        ['union_joined_date', 'Ngày gia nhập công đoàn', 'date', null, null, false],
        ['health_type', 'Phân loại sức khỏe', 'text', null, 100, false],
        ['blood_group', 'Nhóm máu', 'text', null, 50, false],
        ['description_health', 'Ghi chú tình trạng sức khỏe', 'text', null, 200, false],
        ['height', 'Chiều cao nhân viên', 'number', null, null, false],
        ['weight', 'Cân nặng nhân viên', 'number', null, null, false],
        ['shoe_size', 'Cỡ giày', 'text', null, 100, false],
        ['pant_size', 'Cỡ quần', 'text', null, 100, false],
        ['coat_size', 'Cỡ áo', 'text', null, 100, false],
    ],
    'Quá trình công tác' => [
        ['date_end_probation', 'Ngày kết thúc thử việc', 'date', null, null, false],
        ['date_quit_request', 'Ngày đề nghị nghỉ việc', 'date', null, null, false],
        ['date_quit', 'Ngày nghỉ việc', 'date', null, null, false],
        ['termination_type', 'Loại chấm dứt lao động', 'text', null, 32, false],
        ['reason_resign_id', 'Lý do nghỉ việc', 'dropdown', 'reason_resigns', null, false],
        ['other_reason_resign', 'Lý do nghỉ việc khác', 'textarea', null, 500, false],
        ['is_handover', 'Đã bàn giao hay chưa', 'checkbox', null, null, false],
        ['date_handover', 'Ngày bàn giao', 'date', null, null, false],
        ['is_black_list', 'Có thuộc danh sách hạn chế hay không', 'checkbox', null, null, false],
        ['back_list_reason', 'Lý do đưa vào danh sách hạn chế', 'textarea', null, 500, false],
    ],
    'Gia đình & hồ sơ khác' => [
        ['emergency_contact_name', 'Họ tên người liên hệ khẩn cấp', 'text', null, 50, false],
        ['emergency_relation_type', 'Mối quan hệ với người liên hệ khẩn cấp', 'text', null, 32, false],
        ['emergency_contact_phone', 'Điện thoại liên hệ khẩn cấp', 'text', null, 50, false],
        ['emergency_contact_adress', 'Địa chỉ người liên hệ khẩn cấp', 'textarea', null, 500, false],
        ['emergency_contact_tem_adress', 'Địa chỉ tạm trú của người liên hệ khẩn cấp', 'textarea', null, 500, false],
        ['household_name', 'Họ tên chủ hộ', 'text', null, 100, false],
        ['household_phone', 'Số điện thoại hộ gia đình', 'text', null, 32, false],
        ['household_book_no', 'Số sổ hộ khẩu', 'text', null, 50, false],
        ['household_papers_type', 'Loại giấy tờ hộ gia đình', 'text', null, 100, false],
        ['household_id_number', 'Số giấy tờ định danh chủ hộ', 'text', null, 32, false],
        ['house_hold_date_of_birth', 'Ngày sinh chủ hộ', 'text', null, 32, false],
        ['house_holder_relation_type', 'Quan hệ với chủ hộ', 'text', null, 32, false],
        ['house_hold_code', 'Mã hộ gia đình', 'text', null, 50, false],
        ['original_employee_id', 'Hồ sơ nhân viên gốc', 'dropdown', 'employees', null, false],
        ['candidate_id', 'Ứng viên liên quan', 'dropdown', 'candidates', null, false],
        ['picture', 'Đường dẫn ảnh nhân viên', 'text', null, 200, false],
        ['file_attached', 'Tệp đính kèm', 'textarea', null, 500, false],
        ['file_attached1', 'Tệp đính kèm bổ sung', 'textarea', null, 500, false],
        ['description', 'Ghi chú nhân viên', 'textarea', null, 100, false],
    ],
];
$tabIcons = [
    ['user', 'teal'],
    ['briefcase', 'green'],
    ['map-pin', 'blue'],
    ['file-text', 'violet'],
    ['clock', 'amber'],
    ['heart', 'pink'],
    ['flag', 'indigo'],
    ['users', 'orange'],
];
$fieldIcons = [
    'code' => ['hash', 'teal'],
    'employee_name' => ['user', 'teal'],
    'nick_name' => ['tag', 'blue'],
    'gender' => ['users', 'indigo'],
    'dob' => ['calendar', 'pink'],
    'yob' => ['clock', 'amber'],
    'marital_status' => ['heart', 'pink'],
    'place_of_birth_id' => ['map-pin', 'green'],
    'place_of_birth' => ['map', 'blue'],
    'status' => ['activity', 'green'],
    'date_employment' => ['calendar', 'indigo'],
    'org_structure_id' => ['layers', 'blue'],
    'location_id' => ['map-pin', 'green'],
    'position_id' => ['briefcase', 'orange'],
    'job_title_id' => ['award', 'blue'],
    'employee_type_id' => ['user-check', 'teal'],
    'employee_group_id' => ['users', 'red'],
    'employee_level_id' => ['star', 'amber'],
    'direct_supervisor_id' => ['user', 'indigo'],
    'senior_manager_id' => ['user-check', 'indigo'],
    'job_rotation_type' => ['repeat', 'violet'],
    'date_effective' => ['calendar', 'pink'],
    'labor_form_id' => ['clipboard', 'cyan'],
    'labor_type_id' => ['file-text', 'cyan'],
    'cost_center_id' => ['pie-chart', 'amber'],
    'mobile_phone' => ['smartphone', 'teal'],
    'business_email' => ['mail', 'blue'],
    'private_email' => ['mail', 'violet'],
    'home_phone' => ['phone', 'green'],
    'business_phone' => ['phone-call', 'blue'],
    'nationality_id' => ['globe', 'blue'],
    'ethnic_id' => ['users', 'indigo'],
    'religion_id' => ['book', 'violet'],
    'graduation_id' => ['award', 'violet'],
    'education_id' => ['book', 'blue'],
    'card_code' => ['credit-card', 'amber'],
    'att_grade_type_id' => ['clock', 'blue'],
    'annual_leave_days' => ['sun', 'green'],
    'payroll_group_id' => ['users', 'teal'],
    'payroll_table_id' => ['list', 'amber'],
    'pit_code' => ['hash', 'indigo'],
    'social_ins_no' => ['shield', 'pink'],
    'socical_ins_no_join' => ['shield', 'pink'],
    'health_type' => ['activity', 'pink'],
    'blood_group' => ['droplet', 'red'],
    'description_health' => ['heart', 'pink'],
    'height' => ['arrow-up', 'violet'],
    'weight' => ['activity', 'green'],
    'is_handover' => ['check-circle', 'green'],
    'is_black_list' => ['alert-circle', 'red'],
    'emergency_contact_name' => ['user', 'orange'],
    'emergency_relation_type' => ['users', 'orange'],
    'emergency_contact_phone' => ['phone-call', 'red'],
    'household_name' => ['home', 'orange'],
    'household_phone' => ['phone', 'green'],
    'picture' => ['camera', 'blue'],
    'file_attached' => ['paperclip', 'violet'],
    'file_attached1' => ['paperclip', 'violet'],
    'description' => ['edit-2', 'teal'],
];
$groups = [
    'code' => 'Thông tin cá nhân',
    'marital_status' => 'Hôn nhân và nơi sinh',
    'status' => 'Thông tin làm việc',
    'org_structure_id' => 'Đơn vị và chức vụ',
    'employee_type_id' => 'Phân loại nhân viên',
    'direct_supervisor_id' => 'Quản lý',
    'job_rotation_type' => 'Thông tin lao động',
    'mobile_phone' => 'Thông tin liên hệ',
    'permanent_country_id' => 'Địa chỉ thường trú',
    'temporary_country_id' => 'Địa chỉ tạm trú',
    'id_number' => 'Giấy tờ định danh',
    'passport_no' => 'Hộ chiếu',
    'nationality_id' => 'Quốc tịch và nguyên quán',
    'graduation_id' => 'Học vấn',
    'card_code' => 'Chấm công',
    'payroll_group_id' => 'Thông tin lương và thuế',
    'social_ins_no' => 'Bảo hiểm và công đoàn',
    'health_type' => 'Sức khỏe',
    'shoe_size' => 'Trang phục',
    'date_end_probation' => 'Thử việc và nghỉ việc',
    'is_handover' => 'Bàn giao và hạn chế',
    'emergency_contact_name' => 'Liên hệ khẩn cấp',
    'household_name' => 'Hộ gia đình',
    'original_employee_id' => 'Hồ sơ liên quan',
];
?>
<div>
    <div class="employee-tab-strip">
        <button type="button" class="employee-tab-scroll" data-scroll-tabs="-1" aria-label="Các tab trước" hidden>
            <i class="feather icon-chevron-left" aria-hidden="true"></i>
        </button>
        <nav class="nav nav-tabs employee-profile-tabs" role="tablist" aria-label="Thông tin hồ sơ">
            <?php $tab = 0; ?>
            <?php foreach ($sections as $label => $fields): ?>
                <?php $tab++; ?>
                <button type="button" class="nav-link<?= $tab === 1 ? ' active' : '' ?>" id="employee-section-<?= $tab ?>-tab"
                    data-bs-toggle="tab" data-bs-target="#employee-section-<?= $tab ?>" role="tab"
                    aria-controls="employee-section-<?= $tab ?>" aria-selected="<?= $tab === 1 ? 'true' : 'false' ?>">
                    <i class="feather icon-<?= h($tabIcons[$tab - 1][0]) ?> employee-tone-<?= h($tabIcons[$tab - 1][1]) ?>" aria-hidden="true"></i>
                    <?= h($label) ?>
                </button>
            <?php endforeach; ?>
            <?php if (!empty($historyPermissions['view'])): ?>
                <button type="button" class="nav-link" id="employee-histories-tab" data-bs-toggle="tab"
                    data-bs-target="#workHistoryPage" role="tab" aria-controls="workHistoryPage"
                    aria-selected="false">
                    <i class="feather icon-layers employee-tone-indigo" aria-hidden="true"></i> Lịch sử công tác
                </button>
            <?php endif; ?>
        </nav>
        <button type="button" class="employee-tab-scroll" data-scroll-tabs="1" aria-label="Các tab tiếp theo" hidden>
            <i class="feather icon-chevron-right" aria-hidden="true"></i>
        </button>
    </div>
    <div class="tab-content">
        <?php $tab = 0; ?>
        <?php foreach ($sections as $fields): ?>
            <?php
            $tab++;
            $sectionsByGroup = [];
            $group = '';
            foreach ($fields as $definition) {
                $group = $groups[$definition[0]] ?? $group;
                $sectionsByGroup[$group][] = $definition;
            }
            ?>
            <section class="tab-pane<?= $tab === 1 ? ' show active' : '' ?>" id="employee-section-<?= $tab ?>"
                role="tabpanel" aria-labelledby="employee-section-<?= $tab ?>-tab">
                <?php foreach ($sectionsByGroup as $heading => $definitions): ?>
                    <section class="employee-field-group">
                        <h3><?= h($heading) ?></h3>
                        <div class="employee-fields">
                            <?php foreach ($definitions as [$field, $caption, $kind, $source, $length, $required]): ?>
                                <?php
                                [$icon, $tone] = $fieldIcons[$field] ?? $tabIcons[$tab - 1];
                                if ($kind === 'date') {
                                    $icon = 'calendar';
                                }
                                ?>
                                <?= $this->element('Employees/field', compact(
                                    'field', 'caption', 'kind', 'source', 'length', 'required', 'icon', 'tone',
                                )) ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
        <?php if (!empty($historyPermissions['view'])): ?>
            <section class="tab-pane" id="workHistoryPage" role="tabpanel" aria-labelledby="employee-histories-tab"
                data-entity-label="lịch sử công tác">
                <?= $this->element('WorkHistories/list') ?>
            </section>
        <?php endif; ?>
    </div>
</div>
