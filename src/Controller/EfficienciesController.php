<?php
declare(strict_types=1);

namespace App\Controller;

class EfficienciesController extends AppController
{
    use PayrollSetupActionsTrait;

    private const MODEL = 'Efficiencies';
    private const TITLE = 'Cấu hình hiệu suất';
    private const LABEL = 'mức hiệu suất';

}
