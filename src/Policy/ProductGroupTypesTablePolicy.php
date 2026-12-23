<?php
declare(strict_types=1);

namespace App\Policy;

class ProductGroupTypesTablePolicy extends CrudTablePolicy
{
    /** Permission namespace for this independent catalog. */
    protected function getPermissionPrefix(): string
    {
        return 'product_group_types';
    }
}
