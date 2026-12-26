<?php
declare(strict_types=1);

namespace App\Controller;

class EmployeeUnusualAllowancesController extends AppController
{
    use PayrollSetupActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'EmployeeUnusualAllowances';
    private const TITLE = 'Phụ cấp bất thường';
    private const LABEL = 'phụ cấp bất thường';
    private const EXPORT_COLUMNS = [
        'employee_code' => 'Mã nhân viên',
        'employee_name' => 'Tên nhân viên',
        'org_structure_name' => 'Bộ phận',
        'unusual_allowance_id_label' => 'Loại phụ cấp',
        'amount' => 'Số tiền',
        'amount_currency_id_label' => 'Tiền tệ',
        'date_start' => 'Ngày bắt đầu',
        'date_end' => 'Ngày kết thúc',
        'description' => 'Ghi chú',
    ];
}
