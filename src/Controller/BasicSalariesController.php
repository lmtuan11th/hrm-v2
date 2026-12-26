<?php
declare(strict_types=1);

namespace App\Controller;

class BasicSalariesController extends AppController
{
    use PayrollSetupActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'BasicSalaries';
    private const TITLE = 'Lương cơ bản';
    private const LABEL = 'mức lương cơ bản';
    private const EXPORT_COLUMNS = [
        'employee_code' => 'Mã nhân viên',
        'employee_name' => 'Tên nhân viên',
        'org_structure_name' => 'Bộ phận',
        'basic_salary' => 'Lương cơ bản',
        'salary_currency_id_label' => 'Tiền tệ',
        'personal_rate' => 'Hệ số cá nhân',
        'date_effective' => 'Ngày hiệu lực',
        'description' => 'Ghi chú',
    ];
}
