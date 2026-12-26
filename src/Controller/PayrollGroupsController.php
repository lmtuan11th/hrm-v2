<?php
declare(strict_types=1);

namespace App\Controller;

class PayrollGroupsController extends AppController
{
    use PayrollSetupActionsTrait;

    private const MODEL = 'PayrollGroups';
    private const TITLE = 'Nhóm lương';
    private const LABEL = 'nhóm lương';
    private const EXPORT_COLUMNS = [
        'code' => 'Mã nhóm lương',
        'payroll_group_name' => 'Tên nhóm lương',
        'description' => 'Ghi chú',
    ];
}
