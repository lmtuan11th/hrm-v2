<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class DutyDailyAdjustmentsTablePolicy extends BasePolicy
{
    public function canIndex(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table);
    }

    public function canView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'duty_daily_adjustments.view');
    }
}
