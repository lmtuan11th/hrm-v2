<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\PayrollEmployeeProfile;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\Payroll\PayrollPolicyRules;
use Cake\Datasource\EntityInterface;
use Cake\Validation\Validator;
use InvalidArgumentException;

class PayrollEmployeeProfilesTable extends PayrollEmployeeRecordTable
{
    public const WRITE_FIELDS = PayrollEmployeeProfile::WRITE_FIELDS;
    protected const TEXT_FIELDS = [
        'insurance_scope' => 64, 'tax_scope' => 64, 'residency' => 32, 'withholding_method' => 32,
    ];
    protected const REQUIRED_TEXT = ['insurance_scope', 'tax_scope', 'residency', 'withholding_method'];
    protected const BOOLEAN_FIELDS = ['social_insured', 'health_insured', 'unemployment_insured'];

    /** Check the contract ID without exposing contracts outside the employee scope. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        Rules::integer($validator, 'contract_id', 1, self::MAX_ID, true);
        $validator->inList('residency', PayrollPolicyRules::RESIDENCY);
        $validator->inList('withholding_method', PayrollPolicyRules::METHODS);

        return $validator;
    }

    /** Confirm participation independently of the flags on the contract type. */
    protected function validateRecord(EntityInterface $row): void
    {
        $contract = $this->getConnection()->selectQuery()->from('contracts')->select(['id', 'date_start', 'date_end'])
            ->where(['id' => $row->contract_id, 'employee_id' => $row->employee_id] + Rules::active('contracts'))
            ->useWriteRole()->execute()->fetch('assoc');
        $start = $row->date_effective->format('Y-m-d');
        if (
            !$contract || !$contract['date_start'] || substr($contract['date_start'], 0, 10) > $start
            || ($contract['date_end'] && substr($contract['date_end'], 0, 10) < $start)
        ) {
            throw new InvalidArgumentException('Hợp đồng không thuộc nhân viên hoặc sai ngày hiệu lực.');
        }
        foreach (['insurance_scope', 'tax_scope'] as $field) {
            if (!preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $row->get($field))) {
                throw new InvalidArgumentException('Mã phạm vi không hợp lệ.');
            }
        }
        if ($this->confirmingActor !== null) {
            foreach (self::BOOLEAN_FIELDS as $field) {
                if ($row->get($field) === null) {
                    throw new InvalidArgumentException('Chưa xác nhận đủ ba loại bảo hiểm.');
                }
            }
        }
    }
}
