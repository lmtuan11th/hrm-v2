<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use Cake\Database\Connection;
use InvalidArgumentException;

/** Descriptions and sample data only. No payroll or employee records are read. */
final class PayrollFormulaRegistry
{
    private const CATALOGS = [
        'leave_types' => ['name', 'Nghỉ phép', [
            'LeaveHours' => ['Giờ nghỉ', 'giờ', 'attendances.leave_hours1…6 theo leave_type_id'],
            'LeaveCount' => ['Số lượt nghỉ', 'lượt', 'Đếm dòng nghỉ theo loại, cần xác nhận cách đếm'],
        ]],
        'overtime_types' => ['overtime_type_name', 'Tăng ca', [
            'OvertimeHours' => ['Giờ tăng ca theo loại', 'giờ', 'attendances.overtime_hours1…8 theo overtime_type_id'],
            'OvertimeHoursItem' => ['Giờ tăng ca chi tiết', 'giờ', 'attendance_items.overtime_hours1…4 theo loại'],
        ]],
        'usual_allowances' => ['usual_allowance_name', 'Phụ cấp', [
            'UsualAllowance' => ['Phụ cấp thường xuyên', 'tiền', 'PayrollAllowanceResolver theo loại và kỳ'],
        ]],
        'unusual_allowances' => ['unusual_allowance_name', 'Phụ cấp', [
            'UnusualAllowance' => ['Phụ cấp bất thường', 'tiền', 'PayrollAllowanceResolver theo từng khoản phát sinh'],
        ]],
        'product_group_types' => ['product_group_type_name', 'Năng suất', [
            'ProductGroupType' => ['Lương nhóm sản phẩm', 'tiền', 'product_group_details.amount_salary'],
            'ProductGroup2Type' => ['Lương nhóm sản phẩm thứ hai', 'tiền', 'product_group_details.amount_salary2'],
            'ProductGroupPublicType' => ['Lương nhóm sản phẩm chung', 'tiền', 'D07_PayrollService, chờ Phase 07'],
            'TotalAmoutSalaryTransfer' => ['Tổng tiền lương chuyển', 'tiền', 'product_groups.month_transfer và hai quỹ đã lưu'],
        ]],
        'shifts' => ['shift_name', 'Chấm công', [
            'CountShiftType' => ['Số ca đạt ngưỡng giờ', 'ca', 'V1 WorkPaidHours theo mã ca và ngưỡng giờ'],
        ]],
        'products' => ['product_name', 'Năng suất', [
            'CountProduct' => ['Số sản phẩm', 'sản phẩm', 'product_personals.quantity theo mã sản phẩm'],
        ]],
    ];
    private const HISTORY = [
        'BasicSalary' => ['Lương cơ bản', 'tiền', 'basic_salaries.basic_salary'],
        'WorkHours' => ['Giờ làm việc', 'giờ', 'attendance_items.work_hours'],
        'WorkPaidHours' => ['Giờ hưởng lương', 'giờ', 'attendance_items.work_paid_hours'],
        'PaidLeaveHours' => ['Giờ nghỉ hưởng lương', 'giờ', 'attendance_items.paid_leave_hours'],
        'UnPaidLeaveHours' => ['Giờ nghỉ không lương', 'giờ', 'attendance_items.un_paid_leave_hours'],
        'LateMinRound' => ['Phút trễ sau xử lý', 'phút', 'attendance_items.late_min_round'],
        'EarlyMinRound' => ['Phút sớm sau xử lý', 'phút', 'attendance_items.early_min_round'],
        'LateEarlyCount' => ['Số lượt trễ/sớm', 'lượt', 'attendance_items, cần xác nhận cách đếm'],
        'NightShiftHours' => ['Giờ ca đêm', 'giờ', 'attendance_items.night_shift_hours'],
    ];
    private const FIXED = [
        'Nhân sự' => [
            'EmployeeCode' => ['Mã nhân viên', 'Text', 'mã', 'employees.code', 'NV001'],
            'Gender' => ['Giới tính', 'Text', 'mã', 'employees.gender', 'M'],
            'DOB' => ['Ngày sinh', 'Date', 'ngày', 'employees.dob', '1990-01-01'],
            'DateQuit' => ['Ngày nghỉ việc', 'Date', 'ngày', 'work_histories.date_quit', '2027-02-28'],
            'OrgStructureCode' => ['Mã đơn vị', 'Text', 'mã', 'org_structures.code', 'DV01'],
            'JobTitleCode' => ['Mã chức danh', 'Text', 'mã', 'job_titles.code', 'CD01'],
            'PositionCode' => ['Mã vị trí', 'Text', 'mã', 'positions.code', 'VT01'],
            'LaborFormCode' => ['Mã hình thức lao động', 'Text', 'mã', 'labor_forms.code', 'LD01'],
            'LocationCode' => ['Mã địa điểm', 'Text', 'mã', 'locations.code', 'CS01'],
            'PayrollGroupCode' => ['Mã nhóm lương', 'Text', 'mã', 'payroll_groups.code', 'G01'],
            'PayrollTableCode' => ['Mã mẫu bảng lương', 'Text', 'mã', 'payroll_tables.code', 'BL01'],
            'DateEmployment' => ['Ngày vào làm', 'Date', 'ngày', 'V1 DateEmployment', '2025-01-01', 'sample'],
            'DateEndProbation' => ['Ngày hết thử việc', 'Date', 'ngày', 'V1 DateEndProbation', '2025-03-01', 'sample'],
            'IsProbation' => ['Trạng thái thử việc', 'Number', 'mã', 'V1 DateEndProbation', '2', 'sample',
                'V1 dùng 2 khi kết thúc từ đầu kỳ đến giữa tháng, 1 khi muộn hơn, 0 trong trường hợp còn lại.'],
            'IsFirstMonth' => ['Tháng đầu làm việc', 'Number', 'cờ', 'V1 DateEmployment', '1', 'sample',
                'Cờ theo ngày bắt đầu và ngày nghỉ đầu tháng, cần đối chiếu quy tắc V2.'],
            'IsTerminal' => ['Nghỉ việc trong kỳ', 'Number', 'cờ', 'V1 DateQuit', '0', 'sample'],
            'SeniorityMonth' => ['Thâm niên', 'Number', 'tháng', 'V1 DateEmployment', '25', 'sample',
                'Chênh lệch tháng giữa kỳ và ngày vào làm, tính cả tháng đầu.'],
            'DependantCount' => ['Số người phụ thuộc', 'Number', 'người', 'Đăng ký đã xác nhận', '1', 'service'],
            'IsAfter15Terminal' => ['Nghỉ việc sau giữa tháng', 'Number', 'cờ', 'V1 DateQuit', '0', 'sample'],
            'IsNextWFromTerminal' => ['Nghỉ ngày sau cuối kỳ', 'Number', 'cờ', 'V1 DateQuit', '0', 'sample'],
            'ChildrenCount' => ['Số con', 'Number', 'người', 'V1 hồ sơ gia đình', '1', 'sample'],
            'ChildrenSupportCount' => ['Số con được hỗ trợ', 'Number', 'người', 'V1 hỗ trợ con', '1', 'sample'],
            'EmpLevelCode' => ['Mã cấp nhân viên', 'Text', 'mã', 'V1 EmpLevelCode', 'L1', 'sample'],
            'IsBirth' => ['Sinh nhật trong kỳ', 'Boolean', 'cờ', 'V1 DOB', false, 'sample'],
        ],
        'Lương' => [
            'BasicSalaryNew' => ['Mức lương cơ bản mới', 'Number', 'tiền', 'basic_salaries.basic_salary', '15000000',
                'source', 'Mức gần nhất đến cuối kỳ theo thứ tự hiệu lực giảm dần.'],
            'BasicSalaryOld' => ['Mức lương cơ bản cũ', 'Number', 'tiền', 'basic_salaries.basic_salary', '12000000',
                'source', 'Mức liền trước mức mới, cần dữ liệu lịch sử.'],
            'PersonalRateNew' => ['Hệ số cá nhân mới', 'Number', 'hệ số', 'basic_salaries.personal_rate', '1.2'],
            'PersonalRateOld' => ['Hệ số cá nhân cũ', 'Number', 'hệ số', 'basic_salaries.personal_rate', '1.1'],
        ],
        'Chấm công' => [
            'StdWorkDay' => ['Công chuẩn', 'Number', 'công', 'attendances.std_work_day', '27'],
            'RealWorkDay' => ['Công thực tế', 'Number', 'công', 'attendances.real_work_day', '20'],
            'PaidWorkDay' => ['Công hưởng lương', 'Number', 'công', 'attendances.paid_work_day', '20', 'source',
                'Công hưởng lương cuối cùng sau quy tắc công, phép và điều chỉnh trực. Không cộng trực lần hai.'],
            'PaidLeaveHours' => ['Giờ nghỉ hưởng lương', 'Number', 'giờ', 'attendances.paid_leave_hours', '8'],
            'UnPaidLeaveHours' => ['Giờ nghỉ không lương', 'Number', 'giờ', 'attendances.un_paid_leave_hours', '4'],
            'LateHours' => ['Giờ đi trễ', 'Number', 'giờ', 'attendances.late_hours', '0.5'],
            'EarlyHours' => ['Giờ về sớm', 'Number', 'giờ', 'attendances.early_hours', '0.25'],
            'LateEarlyCount' => ['Lượt trễ/sớm', 'Number', 'lượt', 'attendances.late_early_count', '0'],
            'NightShiftHours' => ['Giờ ca đêm', 'Number', 'giờ', 'attendances.night_shift_hours', '8'],
            'WeekendHours' => ['Giờ ngày nghỉ', 'Number', 'giờ', 'attendances.weekend_hours', '8'],
            'WeekendNightHours' => ['Giờ đêm ngày nghỉ', 'Number', 'giờ', 'attendances.weekend_night_hours', '4'],
            'HolidayHours' => ['Giờ ngày lễ', 'Number', 'giờ', 'attendances.holiday_hours', '8'],
            'HolidayNightHours' => ['Giờ đêm ngày lễ', 'Number', 'giờ', 'attendances.holiday_night_hours', '4'],
            'PregnancyHours' => ['Giờ thai sản', 'Number', 'giờ', 'attendance_items.pregnancy_hours', '1'],
            'WorkingProbationHours' => ['Giờ làm thử việc', 'Number', 'giờ', 'V1 chi tiết công', '8', 'sample'],
            'TrainingHours' => ['Giờ đào tạo', 'Number', 'giờ', 'V1 đào tạo', '8', 'sample'],
            'CountShift' => ['Số ca', 'Number', 'ca', 'V1 chi tiết công', '20', 'sample'],
        ],
        'Trực' => [
            'DutyDays' => ['Số ngày trực', 'Number', 'ngày', 'DutySnapshot.duty_days', '2'],
            'DutyCount' => ['Số lượt trực', 'Number', 'lượt', 'DutySnapshot.duty_turns', '2'],
            'DutyAdjustmentDays' => ['Chênh lệch công trực', 'Number', 'công', 'DutySnapshot.duty_adjustment', '1',
                'source', 'Chỉ dùng đối soát nếu PaidWorkDay đã bao gồm điều chỉnh trực.'],
        ],
        'Nghỉ phép' => [
            'SickDayTaken' => ['Nghỉ ốm đã dùng', 'Number', 'ngày', 'attendances.sick_day_taken', '1'],
            'SickDayRemain' => ['Nghỉ ốm còn lại', 'Number', 'ngày', 'attendances.sick_day_remain', '2'],
            'AnlDayAvailable' => ['Phép năm khả dụng', 'Number', 'ngày', 'attendances.anl_day_available', '12'],
            'AnlDayAddin' => ['Phép năm bổ sung', 'Number', 'ngày', 'attendances.anl_day_addin', '1'],
            'AnlDayUsing' => ['Phép năm đã dùng', 'Number', 'ngày', 'attendances.anl_day_using', '2'],
            'AnlDayRemain' => ['Phép năm còn lại', 'Number', 'ngày', 'attendances.anl_day_remain', '10'],
        ],
        'Phụ cấp' => [
            'UnAllowanceAllDescription' => [
                'Ghi chú phụ cấp bất thường', 'Text', 'văn bản', 'V1 mô tả các khoản phát sinh', 'Thưởng', 'sample',
            ],
        ],
        'Bảo hiểm' => [
            'SalaryInsurance' => ['Lương bảo hiểm', 'Number', 'tiền', 'insurance_salaries.insurance_salary', '8000000'],
            'InsuranceRate' => ['Hệ số/tỷ lệ bảo hiểm', 'Number', 'giá trị gốc', 'insurance_salaries.insurance_rate',
                '1', 'source', 'Giá trị lưu gốc, chưa xác định đơn vị tỷ lệ.'],
            'EmpSocialInsAmount' => ['BHXH nhân viên', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'EmpHealthInsAmount' => ['BHYT nhân viên', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'EmpUnemployAmount' => ['BHTN nhân viên', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'ComSocialInsAmount' => ['BHXH công ty', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'ComHealthInsAmount' => ['BHYT công ty', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'ComUnemployAmount' => ['BHTN công ty', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'MaxInsSocial' => ['Trần BHXH', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'MaxInsHealth' => ['Trần BHYT', 'Number', 'tiền', 'Chính sách bảo hiểm', '100', 'service'],
            'MaxInsUnemployment' => ['Trần BHTN', 'Number', 'tiền', 'Chính sách bảo hiểm', '0', 'service'],
            'EmployeeInsuranceTotal' => ['Tổng bảo hiểm nhân viên', 'Number', 'tiền', 'Bảo hiểm', '0', 'service',
                'Chỉ trừ phần nhân viên đóng một lần khi tính thực lĩnh.'],
            'EmployerInsuranceTotal' => ['Tổng bảo hiểm công ty', 'Number', 'tiền', 'Bảo hiểm', '0', 'service',
                'Chi phí doanh nghiệp, không trừ vào thực lĩnh.'],
        ],
        'Thuế TNCN' => [
            'TaxableIncome' => ['Thu nhập chịu thuế', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'TaxExemptIncome' => ['Thu nhập miễn thuế', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'PersonalDeduction' => ['Giảm trừ bản thân', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'DependentDeduction' => ['Giảm trừ người phụ thuộc', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'TaxDeductibleInsurance' => ['Bảo hiểm được giảm trừ', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'OtherTaxDeductions' => ['Giảm trừ khác', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'TaxableAssessableIncome' => ['Thu nhập tính thuế', 'Number', 'tiền', 'Chính sách thuế', '0', 'service'],
            'PersonalIncomeTax' => ['Thuế TNCN khấu trừ', 'Number', 'tiền', 'Chính sách thuế', '0', 'service',
                'Thuế tính theo phương pháp đã xác nhận tại ngày chi trả.'],
        ],
        'Khấu trừ' => [
            'SalaryAdvance' => ['Tạm ứng lương', 'Number', 'tiền', 'Phụ cấp bất thường đã xác nhận', '0', 'service'],
            'OtherDeductions' => ['Khấu trừ khác', 'Number', 'tiền', 'Khoản bất thường', '0', 'service',
                'Gồm thu hồi và các khoản trước hoặc sau thuế, không gồm tạm ứng và phần doanh nghiệp chịu.'],
        ],
        'Thời gian' => [
            'PayrollMonth' => ['Tháng lương', 'Date', 'ngày', 'Kỳ lương', '2027-01-01', 'sample'],
            'LastMonth' => ['Ngày cuối kỳ', 'Date', 'ngày', 'V1 toDate', '2027-01-31', 'sample'],
            'CountDay' => ['Số ngày lịch', 'Number', 'ngày', 'V1 fromDate…toDate', '31', 'sample',
                'Số ngày lịch tính cả hai đầu kỳ, khác công chuẩn.'],
            'CountSat' => ['Số thứ Bảy', 'Number', 'ngày', 'V1 lịch kỳ', '5', 'sample'],
            'CountSun' => ['Số Chủ nhật', 'Number', 'ngày', 'V1 lịch kỳ', '5', 'sample'],
            'CountHLDInMonth' => ['Số ngày lễ', 'Number', 'ngày', 'V1 HolidayType.Holiday', '1', 'sample'],
        ],
        'Năng suất' => [
            'ProductQuantity' => ['Sản lượng cá nhân', 'Number', 'sản phẩm', 'product_analyses.amount2', '10',
                'source', 'Tổng sản lượng cá nhân đã phân tích. Ví dụ: ProductQuantity * 2000.'],
            'ProductSalary' => ['Lương sản phẩm cá nhân', 'Number', 'tiền', 'product_analyses.amount1', '500000',
                'source', 'Tổng tiền sản phẩm đã lưu theo lịch sử. Ví dụ: ProductSalary + [LUONG_CONG].'],
            'ProductGroupSalary' => ['Lương nhóm quỹ 1', 'Number', 'tiền', 'product_group_details.amount_salary',
                '500000', 'source', 'Tổng quỹ 1 trong kỳ gốc. Ví dụ: ProductGroupSalary * 0.9.'],
            'ProductGroupSalary2' => ['Lương nhóm quỹ 2', 'Number', 'tiền', 'product_group_details.amount_salary2',
                '100000', 'source', 'Tổng quỹ 2 trong kỳ gốc. Ví dụ: ProductGroupSalary + ProductGroupSalary2.'],
            'ProductBonus' => ['Thưởng nhận trong kỳ', 'Number', 'tiền', 'payroll_bonuses.value1', '100000',
                'source', 'Thưởng tháng và chuyển kỳ đã lưu. Ví dụ: [LUONG_CONG] + ProductBonus.'],
            'Efficiency' => ['Hiệu suất', 'Number', 'sản phẩm/giờ', 'product_analyses.efficiency', '1',
                'source', 'Sản lượng trên giờ hưởng lương. Ví dụ: IF(Efficiency >= 1, 50000, 0).'],
            'EfficiencyRequest' => ['Hiệu suất yêu cầu', 'Number', 'sản phẩm/giờ', 'product_analyses.efficiency_request',
                '1', 'source', 'Mức theo thâm niên, tháng. Ví dụ: IF(Efficiency >= EfficiencyRequest, 50000, 0).'],
            'GSDMain' => ['GSD chính', 'Number', 'GSD', 'V1 phân tích sản phẩm', '100', 'future'],
            'GSDSupport' => ['GSD hỗ trợ', 'Number', 'GSD', 'V1 phân tích sản phẩm', '50', 'future'],
            'FinalResult' => ['Kết quả cuối', 'Number', 'giá trị gốc', 'V1 KPI', '1', 'future'],
            'KPIMonthFinalResult' => ['KPI tháng cá nhân', 'Number', 'điểm', 'product_group_details.kpi / điểm nhập khi tính thưởng',
                '1', 'source', 'Điểm cá nhân duy nhất trong kỳ. Ví dụ: KPIMonthFinalResult * 100000.'],
            'DeptKPIsMonthFinalResult' => ['KPI tháng đơn vị', 'Number', 'giá trị gốc', 'V1 KPI', '1', 'future'],
            'BonusAmountOrg' => ['Thưởng đơn vị', 'Number', 'tiền', 'V1 quỹ thưởng', '100', 'future'],
        ],
    ];

    private array $variables = [];
    private array $warnings = [];

    /** Build a fresh registry for each operation, including only active catalog records. */
    public function __construct(?Connection $db = null)
    {
        foreach (self::FIXED as $group => $definitions) {
            foreach ($definitions as $name => $definition) {
                $this->variables[$name] = $this->describe($name, $group, ...$definition);
            }
        }
        foreach (range(1, 9) as $slot) {
            foreach (['' => 'mới', 'Old' => 'cũ'] as $suffix => $label) {
                $name = "AllowanceValue$slot$suffix";
                $this->variables[$name] = $this->describe(
                    $name,
                    'Lương',
                    "Phụ cấp vị trí $slot của mức lương $label",
                    'Number',
                    'tiền',
                    "basic_salaries.allowance_value$slot",
                    '100000',
                    'source',
                    'Vị trí trên mức lương cơ bản, độc lập với khoản phụ cấp theo loại.',
                );
            }
        }
        foreach (range(1, 4) as $region) {
            $name = "MinSalaryRegion$region";
            $this->variables[$name] = $this->describe(
                $name,
                'Bảo hiểm',
                "Lương tối thiểu vùng $region",
                'Number',
                'tiền',
                'V1 theo vùng',
                '100',
                'future',
            );
        }
        if ($db !== null) {
            $this->loadCatalogs($db);
        }
    }

    /** Return metadata for an exact identifier, including indexed history beyond the first two rows. */
    public function variable(string $name): ?array
    {
        if (isset($this->variables[$name])) {
            return $this->variables[$name];
        }
        if (preg_match('/\A(CountShiftType_[A-Za-z0-9_]+)_(\d{1,4})\z/', $name, $shift)) {
            $sample = $this->variables[$shift[1] . '_8'] ?? null;
            if ($sample !== null) {
                $sample['name'] = $name;
                $sample['description'] = 'Đếm ca có giờ hưởng lương từ ' . $shift[2] . ' giờ theo mã ca.';
            }

            return $sample;
        }
        if (
            !preg_match('/\A([A-Za-z]+)_([1-9]\d{0,9})\z/', $name, $match)
            || !isset(self::HISTORY[$match[1]]) || (int)$match[2] > 2147483647
        ) {
            return null;
        }
        [$label, $unit, $source] = self::HISTORY[$match[1]];

        return $this->describe(
            $name,
            'Lương',
            "$label theo mốc {$match[2]}",
            'Number',
            $unit,
            $source,
            $unit === 'tiền' ? '15000000' : '8',
            'sample',
            'Mốc lịch sử đánh số từ 1. Việc ghép chi tiết công với từng mức lương chờ Phase 04.',
        );
    }

    /** Reserve input names even if a catalog code is temporarily unavailable. */
    public function reserved(string $code): bool
    {
        foreach (array_keys($this->variables) as $name) {
            if (strcasecmp($name, $code) === 0) {
                return true;
            }
        }
        foreach (array_keys(self::HISTORY) as $prefix) {
            if (strcasecmp($prefix, $code) === 0) {
                return true;
            }
        }
        foreach (self::CATALOGS as [, , $definitions]) {
            foreach (array_keys($definitions) as $prefix) {
                if (strcasecmp($code, $prefix) === 0 || str_starts_with(strtoupper($code), strtoupper($prefix) . '_')) {
                    return true;
                }
            }
        }

        return PayrollFormulaParser::reserved($code)
            || preg_match('/\A(?:' . implode('|', array_keys(self::HISTORY)) . ')_\d+\z/i', $code) === 1;
    }

    /** Expose the complete input list plus a selectable example for each indexed family. */
    public function metadata(int $index = 1): array
    {
        if ($index < 1 || $index > 2147483647) {
            throw new InvalidArgumentException('Chỉ số lịch sử không hợp lệ.');
        }
        $variables = array_values($this->variables);
        foreach (array_unique([1, 2, $index]) as $position) {
            foreach (array_keys(self::HISTORY) as $prefix) {
                $variables[] = $this->variable($prefix . '_' . $position);
            }
        }
        $functions = [
            ['IF', 'IF(điều_kiện, đúng, sai)', 'Chỉ tính nhánh được chọn.', 'IF(PaidWorkDay >= StdWorkDay, 500000, 0)'],
            ['MIN', 'MIN(a, b, …)', 'Giá trị nhỏ nhất.', 'MIN(RealWorkDay, StdWorkDay)'],
            ['MAX', 'MAX(a, b, …)', 'Giá trị lớn nhất.', 'MAX(0, PaidWorkDay)'],
            ['ROUND', 'ROUND(số, chữ_số_lẻ)', 'Làm tròn nửa ra xa 0.', 'ROUND(BasicSalaryNew, 0)'],
            ['ABS', 'ABS(số)', 'Giá trị tuyệt đối.', 'ABS(DutyAdjustmentDays)'],
            ['CEIL', 'CEIL(số)', 'Số nguyên nhỏ nhất không nhỏ hơn đối số.', 'CEIL(LateHours)'],
            ['FLOOR', 'FLOOR(số)', 'Số nguyên lớn nhất không lớn hơn đối số.', 'FLOOR(RealWorkDay)'],
        ];
        $samples = [
            'Lương theo công' => 'IF(StdWorkDay > 0, ROUND(BasicSalaryNew / StdWorkDay * PaidWorkDay, 0), 0)',
            'Thưởng đủ công' => 'IF(PaidWorkDay >= StdWorkDay, 500000, 0)',
            'Thưởng hiệu suất' => 'IF(Efficiency >= EfficiencyRequest, ProductSalary * 0.1, 0)',
            'Thưởng KPI' => 'KPIMonthFinalResult * 100000',
            'Hai quỹ nhóm' => 'ProductGroupSalary + ProductGroupSalary2',
            'Điều kiện kết hợp' => 'IF(PaidWorkDay >= StdWorkDay AND LateEarlyCount == 0, 1000000, 0)',
            'Liên kết công thức' => '[LUONG_CONG] + [PC_DT] + [PC_TRACH_NHIEM]',
            'Tổng khấu trừ' => 'EmployeeInsuranceTotal + PersonalIncomeTax + SalaryAdvance + OtherDeductions',
            'Thực lĩnh (mã ví dụ)' => '[GrossSalary] - [TotalDeductions]',
        ];
        foreach ($this->variables as $name => $meta) {
            if (str_starts_with($name, 'UsualAllowance_')) {
                $samples['Phụ cấp theo danh mục'] = "[$name]";
                break;
            }
        }

        return [
            'variables' => $variables,
            'functions' => $functions,
            'samples' => $samples,
            'warnings' => $this->warnings,
        ];
    }

    /** Use only code and label fields. Ambiguous active codes are omitted with an explicit warning. */
    private function loadCatalogs(Connection $db): void
    {
        $tables = $db->getSchemaCollection()->listTables();
        foreach (self::CATALOGS as $table => [$label, $group, $definitions]) {
            if (!in_array($table, $tables, true)) {
                $this->warnings[] = "Chưa có danh mục $table.";
                continue;
            }
            $active = in_array($table, ['leave_types', 'overtime_types'], true)
                ? ['is_deleted' => 0] : ['OR' => ['is_deleted' => 0, 'is_deleted IS' => null]];
            $rows = $db->selectQuery()->from($table)->select(['code', 'name' => $label])
                ->where($active)
                ->orderBy(['code' => 'ASC'])->execute()->fetchAll('assoc');
            $codes = array_map(static fn(array $row): string => strtoupper((string)$row['code']), $rows);
            $counts = array_count_values($codes);
            foreach ($rows as $row) {
                $code = (string)$row['code'];
                if (!preg_match('/\A[A-Za-z0-9_]{1,32}\z/', $code) || $counts[strtoupper($code)] !== 1) {
                    $this->warnings[] = "Mã danh mục $table không hợp lệ hoặc trùng: $code.";
                    continue;
                }
                foreach ($definitions as $prefix => [$caption, $unit, $source]) {
                    $name = $prefix . '_' . $code;
                    if ($prefix === 'CountShiftType') {
                        $name .= '_8';
                        $caption .= ' (mẫu 8 giờ)';
                    }
                    $availability = match ($table) {
                        'product_group_types' => $prefix === 'ProductGroupPublicType' ? 'future' : 'source',
                        'shifts' => 'sample',
                        default => $prefix === 'LeaveCount' ? 'sample' : 'source',
                    };
                    $this->variables[$name] = $this->describe(
                        $name,
                        $group,
                        $caption . ' – ' . $row['name'],
                        'Number',
                        $unit,
                        $source,
                        $unit === 'tiền' ? '500000' : '2',
                        $availability,
                        $group === 'Năng suất' ? "$caption theo mã $code. Ví dụ: $name * 1." : null,
                    );
                }
            }
        }
        $this->warnings = array_values(array_unique($this->warnings));
    }

    /** Supply a consistent metadata contract for both the editor and sample validation. */
    private function describe(
        string $name,
        string $group,
        string $label,
        string $type,
        string $unit,
        string $source,
        string|bool $example,
        string $availability = 'source',
        ?string $description = null,
    ): array {
        $description ??= "$label. Nguồn tham chiếu: $source.";

        return compact('name', 'group', 'label', 'type', 'unit', 'source', 'example', 'availability', 'description');
    }
}
