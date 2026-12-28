<?php
declare(strict_types=1);

namespace App\Controller;

class ProductPersonalsController extends AppController
{
    use PayrollSetupActionsTrait;
    use SalaryHistoryActionsTrait;

    private const MODEL = 'ProductPersonals';
    private const TITLE = 'Sản lượng cá nhân';
    private const LABEL = 'giao dịch sản lượng';

}
