<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\ProductBonusRate;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Datasource\EntityInterface;
use Cake\Validation\Validator;

class ProductBonusRatesTable extends ProductCatalogTable
{
    public const WRITE_FIELDS = ProductBonusRate::WRITE_FIELDS;
    protected const DATE_FIELDS = ['date_effective'];
    protected const REQUIRED_DATES = self::DATE_FIELDS;
    protected const TEXT_FIELDS = ['code' => 32, 'description' => 100];
    protected const QUANTITY_FIELDS = ['quantity'];
    protected const DECIMAL_FIELDS = ['total_unit_price', 'bonus_plan'];
    protected const READ_ONLY_FIELDS = ['bonus_support', 'bonus_line_leader', 'bonus_supervisor', 'bonus_manager'];
    protected const REFERENCES = [
        'org_structure_id' => ['OrgStructures', 'org_structure_name'], 'product_id' => ['Products', 'product_name'],
    ];
    protected const REQUIRED_REFERENCES = ['org_structure_id', 'product_id'];
    protected const FILTER_FIELDS = [
        'org_structure_id' => 'reference', 'product_id' => 'reference', 'revision_no' => 'text',
        'date_from' => 'date', 'date_to' => 'date',
    ];

    /** Use existing product and unit catalogs. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('Products', ['foreignKey' => 'product_id']);
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id']);
    }

    /** A revision is explicit and zero is a valid price. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        Rules::integer($validator, 'revision_no', 0, 2147483647, true);
        $validator->requirePresence('total_unit_price', 'create')->notEmptyString('total_unit_price');

        return $validator;
    }

    /** Reject competing effective prices, including different codes for the same revision and day. */
    protected function guardUpdate(EntityInterface $row): void
    {
        parent::guardUpdate($row);
        if ($row->total_unit_price < 0 || $row->bonus_plan < 0) {
            throw new ApiProblemException('Đơn giá và định mức thưởng không được âm.', 422);
        }
        $day = $row->date_effective->format('Y-m-d');
        $query = $this->find('visible')->select('id')->where([
            'org_structure_id' => $row->org_structure_id, 'product_id' => $row->product_id,
            'revision_no' => $row->revision_no, 'date_effective >=' => $day,
            'date_effective <=' => $day . ' 23:59:59',
        ]);
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->id]);
        }
        if (Rules::locked($query, $this->getConnection())->first()) {
            throw new ApiProblemException('Trùng đơn giá cùng đơn vị, sản phẩm, phiên bản và ngày.', 409);
        }
    }
}
