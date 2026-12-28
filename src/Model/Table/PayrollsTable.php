<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/** Monthly payroll results are written exclusively through PayrollCalculationService. */
class PayrollsTable extends Table
{
    public const MASTER_SLOTS = 30;
    public const DETAIL_SLOTS = 200;
    public const DRAFT = 'Draft';
    public const APPROVED = 'Approved';
    public const LOCKED = 'Locked';

    /** Map the existing monthly result and its employee and assignment. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('payrolls');
        $this->setPrimaryKey('id');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('WorkHistories', ['foreignKey' => 'work_history_id']);
    }
}
