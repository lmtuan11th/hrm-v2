<?php
declare(strict_types=1);

namespace App\Controller;

class PayrollPeriodConfirmationsController extends AppController
{
    use PayrollSetupActionsTrait;
    use PayrollConfirmationActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'PayrollPeriodConfirmations';
    private const TITLE = 'Xác nhận kỳ lương';
    private const LABEL = 'xác nhận kỳ lương';
}
