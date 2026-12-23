<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\SalaryRankDetail;
use Cake\Datasource\EntityInterface;

class SalaryRankDetailsTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = SalaryRankDetail::WRITE_FIELDS;
    protected const NAME_FIELD = 'salary_rank_detail_name';
    protected const TEXT_FIELDS = [
        'code' => 32,
        'salary_rank_detail_name' => 100,
        'rank_type' => 50,
        'description' => 100,
    ];
    protected const DECIMAL_FIELDS = ['amount', 'amount2', 'amount_ins'];
    protected const DOUBLE_FIELDS = ['rate_amount', 'rate_amount_ins'];
    protected const REFERENCES = [
        'salary_rank_id' => ['SalaryRanks', 'salary_rank_name'],
    ];
    protected const REQUIRED_REFERENCES = ['salary_rank_id'];
    protected const FILTER_FIELDS = [
        'salary_rank_id' => 'reference',
        'rank_type' => 'text',
    ];
    protected const USED_BY = [
        'positions' => 'salary_rank_detail_id',
        'contracts' => 'salary_rank_detail_id',
        'appendix_contracts' => 'salary_rank_detail_id',
    ];
    protected const CODE_SCOPE = ['salary_rank_id', 'code'];
    protected const RANK_AUDIT = true;

    /** Map the verified catalog schema and its associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('salary_rank_details');
        $this->setDisplayField('salary_rank_detail_name');
        $this->setPrimaryKey('id');
        $this->belongsTo('SalaryRanks', ['foreignKey' => 'salary_rank_id']);
    }

    /** Moving a referenced level would invalidate its stored parent on historical documents. */
    protected function guardUpdate(EntityInterface $row): void
    {
        if (!$row->isNew() && $row->isDirty('salary_rank_id') && $this->isReferenced((int)$row->id, true)) {
            throw new ApiProblemException('Không thể chuyển ngạch của bậc lương đang được tham chiếu.', 409);
        }
    }
}
