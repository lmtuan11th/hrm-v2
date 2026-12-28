<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\PayrollPolicy;
use App\Service\Payroll\PayrollPolicyRules;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use InvalidArgumentException;

class PayrollPoliciesTable extends PayrollCatalogTable
{
    use PayrollConfirmationTrait;

    public const WRITE_FIELDS = PayrollPolicy::WRITE_FIELDS;
    protected const CONFIRM_FIELD = 'approved_by';
    protected const CONFIRM_DATE = 'approved_at';
    protected const CONFIRM_STATUS = 'Approved';
    protected const READ_ONLY_FIELDS = ['status', 'approved_by', 'approved_at'];
    protected const REFERENCES = ['payroll_group_id' => ['PayrollGroups', 'payroll_group_name']];
    protected const REQUIRED_REFERENCES = ['payroll_group_id'];
    protected const DATE_FIELDS = ['date_effective', 'date_expiry'];
    protected const REQUIRED_DATES = ['date_effective'];
    protected const TEXT_FIELDS = [
        'policy_kind' => 16, 'scope_code' => 64, 'legal_reference' => 500, 'rules_json' => 32000,
    ];
    protected const REQUIRED_TEXT = ['policy_kind', 'scope_code', 'legal_reference', 'rules_json'];
    protected const FILTER_FIELDS = [
        'payroll_group_id' => 'reference', 'policy_kind' => 'text', 'status' => 'text',
        'date_from' => 'date', 'date_to' => 'date',
    ];
    protected const CODE_SCOPE = [];

    /** Bind the existing payroll group and keep policy scope independent of payslip configuration. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('PayrollGroups', ['foreignKey' => 'payroll_group_id']);
    }

    /** Only return configuration documents on the detail endpoint. */
    protected function listFields(): array
    {
        return array_values(array_diff(parent::listFields(), ['rules_json']));
    }

    /** Search by scope and legal reference, never by monetary values. */
    protected function applyKeyword(SelectQuery $query, string $pattern): void
    {
        $query->where(['OR' => ['scope_code LIKE' => $pattern, 'legal_reference LIKE' => $pattern]]);
    }

    /** Check the full document and the inclusive effective range on every write and confirmation. */
    protected function validateRecord(EntityInterface $row): void
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $row->scope_code)) {
            throw new InvalidArgumentException('Mã phạm vi chỉ dùng chữ, số, gạch ngang hoặc gạch dưới.');
        }
        $rules = PayrollPolicyRules::policy($row->policy_kind, $row->rules_json);
        $this->checkInterval($row, [
            'payroll_group_id' => $row->payroll_group_id, 'policy_kind' => $row->policy_kind,
            'scope_code' => $row->scope_code,
        ]);
        if ($this->confirmingActor !== null) {
            $db = $this->getConnection();
            $currency = $db->selectQuery()->from('currencies')->select('id')
                ->where(['id' => $rules['currency_id'], 'is_deleted' => 0])->useWriteRole()->execute()->fetch('assoc');
            if (!$currency) {
                throw new InvalidArgumentException('Tiền tệ của chính sách không còn hiệu lực.');
            }
        }
    }
}
