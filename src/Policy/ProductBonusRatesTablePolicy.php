<?php
declare(strict_types=1);

namespace App\Policy;

class ProductBonusRatesTablePolicy extends PayrollProductPolicy
{
    /** Use the permission namespace of this screen. */
    protected function getPermissionPrefix(): string
    {
        return 'product_bonus_rates';
    }
}
