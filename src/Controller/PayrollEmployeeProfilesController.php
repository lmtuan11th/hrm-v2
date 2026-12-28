<?php
declare(strict_types=1);

namespace App\Controller;

class PayrollEmployeeProfilesController extends AppController
{
    use PayrollSetupActionsTrait;
    use PayrollConfirmationActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'PayrollEmployeeProfiles';
    private const TITLE = 'Hồ sơ bảo hiểm và thuế';
    private const LABEL = 'hồ sơ';
}
