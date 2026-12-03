<?php
declare(strict_types=1);

namespace App\Policy;

class AppendixContractsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'appendix_contracts';
    }
}
