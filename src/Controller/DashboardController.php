<?php
declare(strict_types=1);

namespace App\Controller;

class DashboardController extends AppController
{
    /** Render the landing page for the authenticated account. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $this->set('pageTitle', 'Tổng quan');
    }
}
