<?php
declare(strict_types=1);

namespace App\Controller;

class InsuranceSalariesController extends AppController
{
    use PayrollSetupActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'InsuranceSalaries';
    private const TITLE = 'Lương bảo hiểm';
    private const LABEL = 'mức lương bảo hiểm';
    private const EXPORT_COLUMNS = [
        'employee_code' => 'Mã nhân viên',
        'employee_name' => 'Tên nhân viên',
        'org_structure_name' => 'Bộ phận',
        'insurance_salary' => 'Lương bảo hiểm',
        'insurance_rate' => 'Hệ số/tỷ lệ',
        'ins_sal_currency_id_label' => 'Tiền tệ',
        'date_effective' => 'Ngày hiệu lực',
        'description' => 'Ghi chú',
    ];
}
