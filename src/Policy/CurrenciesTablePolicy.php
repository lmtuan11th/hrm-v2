<?php
declare(strict_types=1);

namespace App\Policy;

class CurrenciesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'currencies';
    }
}
