<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\ContractInputService;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AppendixContractsTable extends Table
{
    public const DATE_FIELDS = ['date_effect', 'date_end', 'date_signed'];
    private const REQUIRED_FIELDS = ['appendix_contract_type_id', 'date_effect'];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('appendix_contracts');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('AppContractTypes', ['foreignKey' => 'appendix_contract_type_id']);
        $this->belongsTo('Signers', ['className' => 'Employees', 'foreignKey' => 'employee_signed_id']);
        $this->belongsTo('WorkHistories', ['foreignKey' => 'work_history_id']);
        $this->belongsTo('SalaryRanks', ['foreignKey' => 'salary_rank_id']);
        $this->belongsTo('SalaryRankDetails', ['foreignKey' => 'salary_rank_detail_id']);
        $this->belongsTo('Contracts', ['foreignKey' => 'contract_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['AppendixContracts.is_deleted' => 0]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = AppendixContracts.employee_id')
            ->leftJoin(['AppContractTypes' => 'app_contract_types'], 'AppContractTypes.id = AppendixContracts.appendix_contract_type_id')
            ->leftJoin(['Signers' => 'employees'], 'Signers.id = AppendixContracts.employee_signed_id')
            ->leftJoin(['WorkHistories' => 'work_histories'], 'WorkHistories.id = AppendixContracts.work_history_id')
            ->leftJoin(['SalaryRanks' => 'salary_ranks'], 'SalaryRanks.id = AppendixContracts.salary_rank_id')
            ->leftJoin(['SalaryRankDetails' => 'salary_rank_details'], 'SalaryRankDetails.id = AppendixContracts.salary_rank_detail_id')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'app_contract_type_name' => 'AppContractTypes.app_contract_type_name',
                'signed_employee_code' => 'Signers.code',
                'signed_employee_name' => 'Signers.employee_name',
                'work_history_code' => 'WorkHistories.code',
                'salary_rank_name' => 'SalaryRanks.salary_rank_name',
                'salary_rank_detail_name' => 'SalaryRankDetails.salary_rank_detail_name',
            ]);
    }

    public function findForContract(int $contractId, int $id, bool $lock = false): ?\App\Model\Entity\AppendixContract
    {
        $query = $this->find('visible')->where([
            'AppendixContracts.contract_id' => $contractId, 'AppendixContracts.id' => $id,
        ]);
        if ($lock) {
            $query->useWriteRole();
            if ($this->getConnection()->getDriver() instanceof Mysql) {
                $query->epilog('FOR UPDATE');
            }
        }

        return $query->first();
    }

    public function validationDefault(Validator $validator): Validator
    {
        return ContractInputService::validation(
            $validator,
            ['code' => 32, 'description' => 100, 'file_attached' => 500],
            self::REQUIRED_FIELDS,
            self::DATE_FIELDS,
            ['appendix_contract_type_id', 'employee_signed_id', 'salary_rank_id', 'work_history_id', 'salary_rank_detail_id']
        );
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        ContractInputService::linkRules($rules, $this, self::REQUIRED_FIELDS, [
            'appendix_contract_type_id' => 'AppContractTypes',
            'employee_signed_id' => 'Signers',
            'salary_rank_id' => 'SalaryRanks',
        ]);
        $rules->add(static function (EntityInterface $record): bool {
            if (!$record->isNew() && !$record->isDirty('date_effect') && !$record->isDirty('date_end')) {
                return true;
            }
            $start = $record->date_effect;
            $end = $record->date_end;

            return $start === null || $end === null || $end->format('Y-m-d') >= $start->format('Y-m-d');
        }, 'validPeriod', ['errorField' => 'date_end', 'message' => 'Ngày kết thúc không được trước ngày hiệu lực.']);

        return $rules;
    }
}
