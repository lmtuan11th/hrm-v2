<?php
declare(strict_types=1);

namespace App\Controller;

class SalGradesController extends AppController
{
    use PayrollSetupActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'SalGrades';
    private const TITLE = 'Phương thức lương nhân viên';
    private const LABEL = 'phương thức lương nhân viên';
    private const EXPORT_COLUMNS = [
        'employee_code' => 'Mã nhân viên',
        'employee_name' => 'Tên nhân viên',
        'org_structure_name' => 'Bộ phận',
        'sal_grade_type_id_label' => 'Phương thức lương',
        'date_effective' => 'Ngày hiệu lực',
        'description' => 'Ghi chú',
    ];
}
