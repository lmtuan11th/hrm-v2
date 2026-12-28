<?php
declare(strict_types=1);

namespace App\Policy;

class ProductAnalysesTablePolicy extends ProductCalculationPolicy
{
    /** Restrict analysis access separately from source entry. */
    protected function getPermissionPrefix(): string
    {
        return 'product_analyses';
    }
}
