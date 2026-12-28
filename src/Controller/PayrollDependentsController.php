<?php
declare(strict_types=1);

namespace App\Controller;

class PayrollDependentsController extends AppController
{
    use PayrollSetupActionsTrait;
    use PayrollConfirmationActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'PayrollDependents';
    private const TITLE = 'Người phụ thuộc';
    private const LABEL = 'đăng ký người phụ thuộc';
}
