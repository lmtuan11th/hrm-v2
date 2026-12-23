<?php

return [
    [
        'label' => 'TỔNG QUAN',
        'items' => [
            [
                'title' => 'Tổng quan',
                'icon' => 'feather icon-home',
                'url' => ['controller' => 'Dashboard', 'action' => 'index'],
                'permission' => null,
            ],
        ],
    ],
    [
        'label' => 'CƠ CẤU TỔ CHỨC',
        'items' => [
            [
                'title' => 'Cơ cấu tổ chức',
                'icon' => 'icofont icofont-company',
                'url' => ['controller' => 'OrgStructures', 'action' => 'index'],
                'permission' => 'org_structures.view',
            ],
            [
                'title' => 'DM tổ chức',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Vùng',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'Regions', 'action' => 'index'],
                        'permission' => 'regions.view',
                    ],
                    [
                        'title' => 'Chức danh công việc',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'JobTitles', 'action' => 'index'],
                        'permission' => 'job_titles.view',
                    ],
                    [
                        'title' => 'Vị trí công việc',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'Positions', 'action' => 'index'],
                        'permission' => 'positions.view',
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'QUẢN LÝ NHÂN SỰ',
        'items' => [
            [
                'title' => 'Nhân viên',
                'icon' => 'feather icon-users',
                'url' => ['controller' => 'Employees', 'action' => 'index'],
                'permission' => 'employees.view',
            ],
            [
                'title' => 'Lịch sử công tác',
                'icon' => 'feather icon-clock',
                'url' => ['controller' => 'WorkHistories', 'action' => 'index'],
                'permission' => 'work_histories.view',
            ],
            [
                'title' => 'Hồ sơ và giấy tờ',
                'icon' => 'feather icon-folder',
                'children' => [
                    [
                        'title' => 'Trình độ chuyên môn',
                        'icon' => 'feather icon-award',
                        'url' => ['controller' => 'EmployeeQualifications', 'action' => 'index'],
                        'permission' => 'employee_qualifications.view',
                    ],
                    [
                        'title' => 'Chứng chỉ nhân viên',
                        'icon' => 'feather icon-file-text',
                        'url' => ['controller' => 'EmployeeCertificates', 'action' => 'index'],
                        'permission' => 'employee_certificates.view',
                    ],
                    [
                        'title' => 'Tài khoản ngân hàng',
                        'icon' => 'feather icon-credit-card',
                        'url' => ['controller' => 'EmployeeBankAccounts', 'action' => 'index'],
                        'permission' => 'employee_bank_accounts.view',
                    ],
                    [
                        'title' => 'Yêu cầu giấy tờ',
                        'icon' => 'feather icon-clipboard',
                        'url' => ['controller' => 'EmployeeDocumentRequests', 'action' => 'index'],
                        'permission' => 'employee_document_requests.view',
                    ],
                ],
            ],
            [
                'title' => 'Khen thưởng kỷ luật',
                'icon' => 'feather icon-award',
                'children' => [
                    [
                        'title' => 'Khen thưởng',
                        'icon' => 'feather icon-award',
                        'url' => ['controller' => 'Rewards', 'action' => 'index'],
                        'permission' => 'rewards.view',
                    ],
                    [
                        'title' => 'Kỷ luật',
                        'icon' => 'feather icon-alert-circle',
                        'url' => ['controller' => 'Disciplines', 'action' => 'index'],
                        'permission' => 'disciplines.view',
                    ],
                ],
            ],
            [
                'title' => 'DM hồ sơ',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Dân tộc',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'Ethnics', 'action' => 'index'],
                        'permission' => 'ethnics.view',
                    ],
                    [
                        'title' => 'Tôn giáo',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'Religions', 'action' => 'index'],
                        'permission' => 'religions.view',
                    ],
                    [
                        'title' => 'Trình độ học vấn',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'Educations', 'action' => 'index'],
                        'permission' => 'educations.view',
                    ],
                    [
                        'title' => 'Trình độ tốt nghiệp',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'Graduations', 'action' => 'index'],
                        'permission' => 'graduations.view',
                    ],
                ],
            ],
            [
                'title' => 'DM lao động',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Cấp bậc nhân viên',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'EmployeeLevels', 'action' => 'index'],
                        'permission' => 'employee_levels.view',
                    ],
                    [
                        'title' => 'Nhóm nhân viên',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'EmployeeGroups', 'action' => 'index'],
                        'permission' => 'employee_groups.view',
                    ],
                    [
                        'title' => 'Loại nhân viên',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'EmployeeTypes', 'action' => 'index'],
                        'permission' => 'employee_types.view',
                    ],
                    [
                        'title' => 'Loại lao động',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'LaborTypes', 'action' => 'index'],
                        'permission' => 'labor_types.view',
                    ],
                    [
                        'title' => 'Hình thức lao động',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'LaborForms', 'action' => 'index'],
                        'permission' => 'labor_forms.view',
                    ],
                    [
                        'title' => 'Lý do nghỉ việc',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'ReasonResigns', 'action' => 'index'],
                        'permission' => 'reason_resigns.view',
                    ],
                ],
            ],
            [
                'title' => 'DM KhThưởng KLuật',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Loại khen thưởng',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'RewardTypes', 'action' => 'index'],
                        'permission' => 'reward_types.view',
                    ],
                    [
                        'title' => 'Loại kỷ luật',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'DisciplineTypes', 'action' => 'index'],
                        'permission' => 'discipline_types.view',
                    ],
                    [
                        'title' => 'Loại vi phạm',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'FaultTypes', 'action' => 'index'],
                        'permission' => 'fault_types.view',
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'HỢP ĐỒNG',
        'items' => [
            [
                'title' => 'Danh sách hợp đồng',
                'icon' => 'feather icon-file-text',
                'url' => ['controller' => 'Contracts', 'action' => 'index'],
                'permission' => 'contracts.view',
            ],
            [
                'title' => 'DM hợp đồng',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Loại hợp đồng',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'ContractTypes', 'action' => 'index'],
                        'permission' => 'contract_types.view',
                    ],
                    [
                        'title' => 'Loại PL hợp đồng',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'AppContractTypes', 'action' => 'index'],
                        'permission' => 'app_contract_types.view',
                    ],
                    [
                        'title' => 'Tiền tệ',
                        'icon' => 'icofont icofont-cur-dollar',
                        'url' => ['controller' => 'Currencies', 'action' => 'index'],
                        'permission' => 'currencies.view',
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'CHẤM CÔNG',
        'items' => [
            [
                'title' => 'Dữ liệu chấm công',
                'icon' => 'feather icon-clock',
                'children' => [
                    [
                        'title' => 'Dữ liệu MCC',
                        'url' => ['controller' => 'AttendanceLogs', 'action' => 'index'],
                        'permission' => 'attendance_logs.view',
                    ],
                ],
            ],
            [
                'title' => 'Phân tích ngày công',
                'icon' => 'feather icon-clock',
                'url' => ['controller' => 'Workdays', 'action' => 'index'],
                'permission' => 'attendances.calculate',
            ],
            [
                'title' => 'Bảng công nhân viên',
                'icon' => 'feather icon-grid',
                'url' => ['controller' => 'Attendances', 'action' => 'index'],
                'permission' => 'attendances.view',
            ],
            [
                'title' => 'Lịch và phân ca',
                'icon' => 'feather icon-calendar',
                'children' => [
                    [
                        'title' => 'Lịch làm việc',
                        'icon' => 'feather icon-calendar',
                        'url' => ['controller' => 'Rosters', 'action' => 'index'],
                        'permission' => 'rosters.view',
                    ],
                    [
                        'title' => 'Lịch làm việc đơn vị',
                        'icon' => 'feather icon-calendar',
                        'url' => ['controller' => 'OrgRosters', 'action' => 'index'],
                        'permission' => 'org_rosters.view',
                    ],
                ],
            ],
            [
                'title' => 'Nghiệp vụ chấm công',
                'icon' => 'feather icon-clock',
                'children' => [
                    [
                        'title' => 'Ngày nghỉ',
                        'icon' => 'feather icon-calendar',
                        'url' => ['controller' => 'LeaveDays', 'action' => 'index'],
                        'permission' => 'leave_days.view',
                    ],
                    [
                        'title' => 'Phân tích phép năm',
                        'icon' => 'feather icon-calendar',
                        'url' => ['controller' => 'LeaveBudgets', 'action' => 'index'],
                        'permission' => 'leave_budgets.view',
                    ],
                    [
                        'title' => 'Tăng ca',
                        'icon' => 'feather icon-clock',
                        'url' => ['controller' => 'Overtimes', 'action' => 'index'],
                        'permission' => 'overtimes.view',
                    ],
                    [
                        'title' => 'Quản lý thai kỳ',
                        'url' => ['controller' => 'Pregnancies', 'action' => 'index'],
                        'permission' => 'pregnancies.view',
                    ],
                    [
                        'title' => 'Quản lý thai sản',
                        'url' => ['controller' => 'Maternities', 'action' => 'index'],
                        'permission' => 'maternities.view',
                    ],
                    [
                        'title' => 'Quản lý công tác',
                        'url' => ['controller' => 'BusinessTrips', 'action' => 'index'],
                        'permission' => 'business_trips.view',
                    ],
                ],
            ],
            [
                'title' => 'Cấu hình chấm công',
                'icon' => 'feather icon-settings',
                'children' => [
                    [
                        'title' => 'Ca làm việc',
                        'url' => ['controller' => 'Shifts', 'action' => 'index'],
                        'permission' => 'shifts.view',
                    ],
                    [
                        'title' => 'Loại phương thức tính công',
                        'url' => ['controller' => 'AttGradeTypes', 'action' => 'index'],
                        'permission' => 'att_grade_types.view',
                    ],
                    [
                        'title' => 'Phân công phương thức tính công',
                        'url' => ['controller' => 'AttGrades', 'action' => 'index'],
                        'permission' => 'att_grades.view',
                    ],
                    [
                        'title' => 'Loại nghỉ phép',
                        'url' => ['controller' => 'LeaveTypes', 'action' => 'index'],
                        'permission' => 'leave_types.view',
                    ],
                    [
                        'title' => 'Loại tăng ca',
                        'url' => ['controller' => 'OvertimeTypes', 'action' => 'index'],
                        'permission' => 'overtime_types.view',
                    ],
                    [
                        'title' => 'Ngày lễ, ngày nghỉ',
                        'url' => ['controller' => 'Holidays', 'action' => 'index'],
                        'permission' => 'holidays.view',
                    ],
                    [
                        'title' => 'Ký hiệu công',
                        'url' => ['controller' => 'AttendanceSymbols', 'action' => 'index'],
                        'permission' => 'attendance_symbols.view',
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'TRỰC VÀ RA TRỰC',
        'items' => [
            [
                'title' => 'Phân công trực NV',
                'url' => ['controller' => 'EmployeeDuties', 'action' => 'index'],
                'permission' => 'employee_duties.view',
                'icon' => 'feather icon-calendar',
            ],
            [
                'title' => 'Đăng ký ra trực',
                'url' => ['controller' => 'DutyRests', 'action' => 'index'],
                'permission' => 'duty_rests.view',
                'icon' => 'feather icon-clock',
            ],
            [
                'title' => 'Đối soát công trực',
                'url' => ['controller' => 'DutyDailyAdjustments', 'action' => 'index'],
                'permission' => 'duty_daily_adjustments.view',
                'icon' => 'feather icon-check-square',
            ],
            [
                'title' => 'Cấu hình trực',
                'icon' => 'feather icon-settings',
                'children' => [
                    [
                        'title' => 'Loại trực',
                        'url' => ['controller' => 'DutyTypes', 'action' => 'index'],
                        'permission' => 'duty_types.view',
                    ],
                    [
                        'title' => 'Chính sách trực và ra trực',
                        'url' => ['controller' => 'DutyPolicies', 'action' => 'index'],
                        'permission' => 'duty_policies.view',
                    ],
                    [
                        'title' => 'Quy tắc công trực và ra trực',
                        'url' => ['controller' => 'DutyCreditRules', 'action' => 'index'],
                        'permission' => 'duty_credit_rules.view',
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'LƯƠNG',
        'items' => [
            [
                'title' => 'Danh mục',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Cấu hình lương',
                        'children' => [
                            [
                                'title' => 'Bảng lương',
                                'url' => ['controller' => 'PayrollTables', 'action' => 'index'],
                                'permission' => 'payroll_tables.view',
                            ],
                            [
                                'title' => 'Phương thức tính lương',
                                'url' => ['controller' => 'SalGradeTypes', 'action' => 'index'],
                                'permission' => 'sal_grade_types.view',
                            ],
                            [
                                'title' => 'Ngạch lương',
                                'url' => ['controller' => 'SalaryRanks', 'action' => 'index'],
                                'permission' => 'salary_ranks.view',
                            ],
                            [
                                'title' => 'Chi tiết ngạch lương',
                                'url' => ['controller' => 'SalaryRankDetails', 'action' => 'index'],
                                'permission' => 'salary_rank_details.view',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Phụ cấp',
                        'children' => [
                            [
                                'title' => 'Phụ cấp thường xuyên',
                                'url' => ['controller' => 'UsualAllowances', 'action' => 'index'],
                                'permission' => 'usual_allowances.view',
                            ],
                            [
                                'title' => 'Phụ cấp không thường xuyên',
                                'url' => ['controller' => 'UnusualAllowances', 'action' => 'index'],
                                'permission' => 'unusual_allowances.view',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Lương sản phẩm',
                        'children' => [
                            [
                                'title' => 'Loại nhóm sản phẩm',
                                'url' => ['controller' => 'ProductGroupTypes', 'action' => 'index'],
                                'permission' => 'product_group_types.view',
                            ],
                            [
                                'title' => 'Sản phẩm',
                                'url' => ['controller' => 'Products', 'action' => 'index'],
                                'permission' => 'products.view',
                            ],
                            [
                                'title' => 'Đơn giá sản phẩm/công đoạn',
                                'url' => ['controller' => 'Procedures', 'action' => 'index'],
                                'permission' => 'procedures.view',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'BÁO CÁO',
        'items' => [
            [
                'title' => 'Báo cáo chấm công',
                'icon' => 'feather icon-bar-chart-2',
                'children' => [
                    [
                        'title' => 'Bảng chấm công',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceTimesheet'],
                        'permission' => 'reports.attendance_timesheet.view',
                    ],
                    [
                        'title' => 'Báo cáo giờ vào/ra',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceInOut'],
                        'permission' => 'reports.attendance_in_out.view',
                    ],
                    [
                        'title' => 'Báo cáo đi trễ, về sớm',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceLateEarly'],
                        'permission' => 'reports.attendance_late_early.view',
                    ],
                    [
                        'title' => 'Báo cáo thiếu chấm công',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceMissingLogs'],
                        'permission' => 'reports.attendance_missing_logs.view',
                    ],
                    [
                        'title' => 'Báo cáo tăng ca',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceOvertime'],
                        'permission' => 'reports.attendance_overtime.view',
                    ],
                    [
                        'title' => 'Báo cáo nghỉ phép',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceLeaves'],
                        'permission' => 'reports.attendance_leaves.view',
                    ],
                    [
                        'title' => 'Báo cáo trực và ra trực',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceDuties'],
                        'permission' => 'reports.attendance_duties.view',
                    ],
                ],
            ],
        ],
    ],
    [
        'label' => 'QUẢN TRỊ HỆ THỐNG',
        'items' => [
            [
                'title' => 'Tài khoản-phân quyền',
                'icon' => 'feather icon-users',
                'children' => [
                    [
                        'title' => 'Người dùng',
                        'url' => ['controller' => 'Users', 'action' => 'index'],
                        'permission' => 'users.view',
                    ],
                    [
                        'title' => 'Vai trò',
                        'url' => ['controller' => 'Roles', 'action' => 'index'],
                        'permission' => 'roles.view',
                    ],
                    [
                        'title' => 'Phân quyền',
                        'url' => ['controller' => 'Permissions', 'action' => 'index'],
                        'permission' => 'permissions.view',
                    ],
                ],
            ],
            [
                'title' => 'Mẫu phát triển',
                'icon' => 'feather icon-code',
                'children' => [
                    [
                        'title' => 'Danh Demo',
                        'icon' => 'feather icon-list',
                        'url' => ['controller' => 'DemoCategories', 'action' => 'index'],
                        'permission' => 'demo_categories.view',
                        'requiresTable' => 'DemoCategories',
                    ],
                ],
            ],
        ],
    ],
];
