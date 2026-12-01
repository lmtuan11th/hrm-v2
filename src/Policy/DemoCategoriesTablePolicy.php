<?php
declare(strict_types=1);

namespace App\Policy;

class DemoCategoriesTablePolicy extends CrudTablePolicy
{
    /** @inheritDoc */
    protected function getPermissionPrefix(): string
    {
        return 'demo_categories';
    }
}
