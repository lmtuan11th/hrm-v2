<?php
declare(strict_types=1);

namespace App\Policy;

class ProductGroupsTablePolicy extends ProductCalculationPolicy
{
    /** Use the permission namespace of this screen. */
    protected function getPermissionPrefix(): string
    {
        return 'product_groups';
    }
}
