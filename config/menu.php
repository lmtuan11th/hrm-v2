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
                'title' => 'Danh mục',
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
                'title' => 'Nghiệp vụ nhân sự',
                'icon' => 'feather icon-users',
                'children' => [
                    [
                        'title' => 'Nhân viên',
                        'url' => ['controller' => 'Employees', 'action' => 'index'],
                        'permission' => 'employees.view',
                    ],
                    [
                        'title' => 'Lịch sử công tác',
                        'url' => ['controller' => 'WorkHistories', 'action' => 'index'],
                        'permission' => 'work_histories.view',
                    ],
                    [
                        'title' => 'Hợp đồng lao động',
                        'url' => ['controller' => 'Contracts', 'action' => 'index'],
                        'permission' => 'contracts.view',
                    ],
                    [
                        'title' => 'Hồ sơ và giấy tờ',
                        'children' => [
                            [
                                'title' => 'Trình độ chuyên môn',
                                'url' => ['controller' => 'EmployeeQualifications', 'action' => 'index'],
                                'permission' => 'employee_qualifications.view',
                            ],
                            [
                                'title' => 'Chứng chỉ nhân viên',
                                'url' => ['controller' => 'EmployeeCertificates', 'action' => 'index'],
                                'permission' => 'employee_certificates.view',
                            ],
                            [
                                'title' => 'Tài khoản ngân hàng',
                                'url' => ['controller' => 'EmployeeBankAccounts', 'action' => 'index'],
                                'permission' => 'employee_bank_accounts.view',
                            ],
                            [
                                'title' => 'Yêu cầu giấy tờ',
                                'url' => ['controller' => 'EmployeeDocumentRequests', 'action' => 'index'],
                                'permission' => 'employee_document_requests.view',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Khen thưởng và kỷ luật',
                        'children' => [
                            [
                                'title' => 'Khen thưởng',
                                'url' => ['controller' => 'Rewards', 'action' => 'index'],
                                'permission' => 'rewards.view',
                            ],
                            [
                                'title' => 'Kỷ luật',
                                'url' => ['controller' => 'Disciplines', 'action' => 'index'],
                                'permission' => 'disciplines.view',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Danh mục',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Hồ sơ',
                        'children' => [
                            [
                                'title' => 'Dân tộc',
                                'url' => ['controller' => 'Ethnics', 'action' => 'index'],
                                'permission' => 'ethnics.view',
                            ],
                            [
                                'title' => 'Tôn giáo',
                                'url' => ['controller' => 'Religions', 'action' => 'index'],
                                'permission' => 'religions.view',
                            ],
                            [
                                'title' => 'Trình độ học vấn',
                                'url' => ['controller' => 'Educations', 'action' => 'index'],
                                'permission' => 'educations.view',
                            ],
                            [
                                'title' => 'Trình độ tốt nghiệp',
                                'url' => ['controller' => 'Graduations', 'action' => 'index'],
                                'permission' => 'graduations.view',
                            ],
                        ],
                    ],

                    [
                        'title' => 'Lao động',
                        'children' => [
                            [
                                'title' => 'Cấp bậc nhân viên',
                                'url' => ['controller' => 'EmployeeLevels', 'action' => 'index'],
                                'permission' => 'employee_levels.view',
                            ],
                            [
                                'title' => 'Nhóm nhân viên',
                                'url' => ['controller' => 'EmployeeGroups', 'action' => 'index'],
                                'permission' => 'employee_groups.view',
                            ],
                            [
                                'title' => 'Loại nhân viên',
                                'url' => ['controller' => 'EmployeeTypes', 'action' => 'index'],
                                'permission' => 'employee_types.view',
                            ],
                            [
                                'title' => 'Loại lao động',
                                'url' => ['controller' => 'LaborTypes', 'action' => 'index'],
                                'permission' => 'labor_types.view',
                            ],
                            [
                                'title' => 'Hình thức lao động',
                                'url' => ['controller' => 'LaborForms', 'action' => 'index'],
                                'permission' => 'labor_forms.view',
                            ],
                            [
                                'title' => 'Lý do nghỉ việc',
                                'url' => ['controller' => 'ReasonResigns', 'action' => 'index'],
                                'permission' => 'reason_resigns.view',
                            ],
                        ],
                    ],

                    [
                        'title' => 'Hợp đồng',
                        'children' => [
                            [
                                'title' => 'Loại hợp đồng',
                                'url' => ['controller' => 'ContractTypes', 'action' => 'index'],
                                'permission' => 'contract_types.view',
                            ],
                            [
                                'title' => 'Loại phụ lục hợp đồng',
                                'url' => ['controller' => 'AppContractTypes', 'action' => 'index'],
                                'permission' => 'app_contract_types.view',
                            ],
                            [
                                'title' => 'Tiền tệ',
                                'url' => ['controller' => 'Currencies', 'action' => 'index'],
                                'permission' => 'currencies.view',
                            ],
                        ],
                    ],

                    [
                        'title' => 'Khen thưởng và kỷ luật',
                        'children' => [
                            [
                                'title' => 'Loại khen thưởng',
                                'url' => ['controller' => 'RewardTypes', 'action' => 'index'],
                                'permission' => 'reward_types.view',
                            ],
                            [
                                'title' => 'Loại kỷ luật',
                                'url' => ['controller' => 'DisciplineTypes', 'action' => 'index'],
                                'permission' => 'discipline_types.view',
                            ],
                            [
                                'title' => 'Loại vi phạm',
                                'url' => ['controller' => 'FaultTypes', 'action' => 'index'],
                                'permission' => 'fault_types.view',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],

    [
        'label' => 'CHẤM CÔNG',
        'items' => [
            [
                'title' => 'Nghiệp vụ chấm công',
                'icon' => 'feather icon-clock',
                'children' => [
                    [
                        'title' => 'Dữ liệu máy chấm công',
                        'url' => ['controller' => 'AttendanceLogs', 'action' => 'index'],
                        'permission' => 'attendance_logs.view',
                    ],
                    [
                        'title' => 'Phân tích ngày công',
                        'url' => ['controller' => 'Workdays', 'action' => 'index'],
                        'permission' => 'attendances.calculate',
                    ],
                    [
                        'title' => 'Bảng công nhân viên',
                        'url' => ['controller' => 'Attendances', 'action' => 'index'],
                        'permission' => 'attendances.view',
                    ],
                    [
                        'title' => 'Lịch và phân ca',
                        'children' => [
                            [
                                'title' => 'Lịch làm việc',
                                'url' => ['controller' => 'Rosters', 'action' => 'index'],
                                'permission' => 'rosters.view',
                            ],
                            [
                                'title' => 'Lịch làm việc đơn vị',
                                'url' => ['controller' => 'OrgRosters', 'action' => 'index'],
                                'permission' => 'org_rosters.view',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Nghỉ phép và tăng ca',
                        'children' => [
                            [
                                'title' => 'Ngày nghỉ',
                                'url' => ['controller' => 'LeaveDays', 'action' => 'index'],
                                'permission' => 'leave_days.view',
                            ],
                            [
                                'title' => 'Phân tích phép năm',
                                'url' => ['controller' => 'LeaveBudgets', 'action' => 'index'],
                                'permission' => 'leave_budgets.view',
                            ],
                            [
                                'title' => 'Tăng ca',
                                'url' => ['controller' => 'Overtimes', 'action' => 'index'],
                                'permission' => 'overtimes.view',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Chế độ và công tác',
                        'children' => [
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
                        'title' => 'Trực và ra trực',
                        'children' => [
                            [
                                'title' => 'Phân công trực nhân viên',
                                'url' => ['controller' => 'EmployeeDuties', 'action' => 'index'],
                                'permission' => 'employee_duties.view',
                            ],
                            [
                                'title' => 'Đăng ký ra trực',
                                'url' => ['controller' => 'DutyRests', 'action' => 'index'],
                                'permission' => 'duty_rests.view',
                            ],
                            [
                                'title' => 'Đối soát công trực',
                                'url' => ['controller' => 'DutyDailyAdjustments', 'action' => 'index'],
                                'permission' => 'duty_daily_adjustments.view',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Danh mục và cấu hình',
                'icon' => 'feather icon-settings',
                'children' => [
                    [
                        'title' => 'Chấm công',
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
                                'title' => 'Ký hiệu công',
                                'url' => ['controller' => 'AttendanceSymbols', 'action' => 'index'],
                                'permission' => 'attendance_symbols.view',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Nghỉ phép và tăng ca',
                        'children' => [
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
                        ],
                    ],
                    [
                        'title' => 'Trực và ra trực',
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
        ],
    ],

    [
        'label' => 'TIỀN LƯƠNG',
        'items' => [
            [
                'title' => 'Danh mục và cấu hình',
                'icon' => 'feather icon-list',
                'children' => [
                    [
                        'title' => 'Danh mục lương',
                        'children' => [
                            [
                                'title' => 'Nhóm lương',
                                'url' => ['controller' => 'PayrollGroups', 'action' => 'index'],
                                'permission' => 'payroll_groups.view',
                            ],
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
            [
                'title' => 'Thiết lập lương nhân viên',
                'icon' => 'feather icon-user-check',
                'children' => [
                    [
                        'title' => 'Phương thức lương nhân viên',
                        'url' => ['controller' => 'SalGrades', 'action' => 'index'],
                        'permission' => 'sal_grades.view',
                    ],
                    [
                        'title' => 'Lương cơ bản',
                        'url' => ['controller' => 'BasicSalaries', 'action' => 'index'],
                        'permission' => 'basic_salaries.view',
                    ],
                    [
                        'title' => 'Lương bảo hiểm',
                        'url' => ['controller' => 'InsuranceSalaries', 'action' => 'index'],
                        'permission' => 'insurance_salaries.view',
                    ],
                    [
                        'title' => 'Hồ sơ bảo hiểm và thuế',
                        'url' => ['controller' => 'PayrollEmployeeProfiles', 'action' => 'index'],
                        'permission' => 'payroll_employee_profiles.view',
                    ],
                    [
                        'title' => 'Người phụ thuộc',
                        'url' => ['controller' => 'PayrollDependents', 'action' => 'index'],
                        'permission' => 'payroll_dependents.view',
                    ],
                    [
                        'title' => 'Xác nhận kỳ lương',
                        'url' => ['controller' => 'PayrollPeriodConfirmations', 'action' => 'index'],
                        'permission' => 'payroll_period_confirmations.view',
                    ],
                    [
                        'title' => 'Phụ cấp thường xuyên',
                        'url' => ['controller' => 'EmployeeUsualAllowances', 'action' => 'index'],
                        'permission' => 'employee_usual_allowances.view',
                    ],
                    [
                        'title' => 'Phụ cấp bất thường',
                        'url' => ['controller' => 'EmployeeUnusualAllowances', 'action' => 'index'],
                        'permission' => 'employee_unusual_allowances.view',
                    ],
                ],
            ],
            [
                'title' => 'Cấu hình tính lương',
                'icon' => 'feather icon-settings',
                'children' => [
                    [
                        'title' => 'Công thức lương',
                        'url' => ['controller' => 'PayrollFormulas', 'action' => 'index'],
                        'permission' => 'payroll_formulas.view',
                    ],
                    [
                        'title' => 'Chính sách bảo hiểm và thuế',
                        'url' => ['controller' => 'PayrollPolicies', 'action' => 'index'],
                        'permission' => 'payroll_policies.view',
                    ],
                ],
            ],
            [
                'title' => 'Tính lương',
                'icon' => 'feather icon-check-square',
                'children' => [
                    [
                        'title' => 'Kiểm tra dữ liệu lương',
                        'url' => ['controller' => 'PayrollContexts', 'action' => 'index'],
                        'permission' => 'payroll_contexts.view',
                    ],
                    [
                        'title' => 'Bảng lương nhân viên',
                        'url' => ['controller' => 'Payrolls', 'action' => 'index'],
                        'permission' => 'payrolls.view',
                    ],
                    [
                        'title' => 'Bảng thưởng nhân viên',
                        'url' => ['controller' => 'PayrollBonuses', 'action' => 'index'],
                        'permission' => 'payroll_bonuses.view',
                    ],
                    [
                        'title' => 'Lương sản phẩm nhóm',
                        'url' => ['controller' => 'ProductGroups', 'action' => 'index'],
                        'permission' => 'product_groups.view',
                    ],
                    [
                        'title' => 'Phân tích sản lượng',
                        'url' => ['controller' => 'ProductAnalyses', 'action' => 'index'],
                        'permission' => 'product_analyses.view',
                    ],
                    [
                        'title' => 'Cấu hình hiệu suất',
                        'url' => ['controller' => 'Efficiencies', 'action' => 'index'],
                        'permission' => 'efficiencies.view',
                    ],
                    [
                        'title' => 'Đơn giá thưởng sản phẩm',
                        'url' => ['controller' => 'ProductBonusRates', 'action' => 'index'],
                        'permission' => 'product_bonus_rates.view',
                    ],
                    [
                        'title' => 'Sản lượng cá nhân',
                        'url' => ['controller' => 'ProductPersonals', 'action' => 'index'],
                        'permission' => 'product_personals.view',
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
                        'title' => 'BC giờ vào/ra',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceInOut'],
                        'permission' => 'reports.attendance_in_out.view',
                    ],
                    [
                        'title' => 'BC đi trễ, về sớm',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceLateEarly'],
                        'permission' => 'reports.attendance_late_early.view',
                    ],
                    [
                        'title' => 'BC thiếu chấm công',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceMissingLogs'],
                        'permission' => 'reports.attendance_missing_logs.view',
                    ],
                    [
                        'title' => 'BC tăng ca',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceOvertime'],
                        'permission' => 'reports.attendance_overtime.view',
                    ],
                    [
                        'title' => 'BC nghỉ phép',
                        'url' => ['controller' => 'Reports', 'action' => 'attendanceLeaves'],
                        'permission' => 'reports.attendance_leaves.view',
                    ],
                    [
                        'title' => 'BC trực và ra trực',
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
