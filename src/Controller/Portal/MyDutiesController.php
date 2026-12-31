<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Service\Portal\PortalDutyService;

final class MyDutiesController extends PortalController
{
    public function index(): void
    {
        $access = $this->attendancePage('portal.duties.view', ['month']);
        $start = $this->month();
        $this->set('duties', (new PortalDutyService($access))->duties($start, $start->modify('last day of this month')));
    }
}
