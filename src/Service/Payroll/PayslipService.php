<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\Report\PayrollReportService;
use Cake\Core\Configure;
use Cake\ORM\Locator\LocatorInterface;

/** Only allowlisted, historically identifiable results may leave this service. */
final class PayslipService
{
    private readonly PayrollReportService $reports;

    public function __construct(private readonly LocatorInterface $tables, int $actor, bool $all)
    {
        $this->reports = new PayrollReportService($tables, $actor, $all);
    }

    /** The management list contains no formula, amount or underlying input. */
    public function listing(array $filters): array
    {
        $rows = [];
        foreach ($this->reports->records($filters) as $record) {
            $rows[] = $this->identity($record) + ['id' => $record['id']];
        }
        $total = count($rows);
        $size = PayrollReportService::PAGE_SIZE;
        $page = min($filters['page'] ?? 1, max(1, (int)ceil($total / $size)));
        $rows = array_slice($rows, ($page - 1) * $size, $size);
        foreach ($rows as $index => &$row) {
            $row['number'] = ($page - 1) * $size + $index + 1;
        }
        unset($row);
        $columns = [];
        foreach ([
            'number' => 'STT', 'employee_code' => 'Mã nhân viên', 'employee_name' => 'Họ tên',
            'org_structure_name' => 'Đơn vị', 'position' => 'Chức vụ', 'payroll_group_name' => 'Nhóm lương',
            'month' => 'Tháng lương', 'status' => 'Trạng thái', 'availability' => 'Phiếu lương',
        ] as $field => $label) {
            $columns[$field] = ['label' => $label, 'type' => 'Text'];
        }

        return compact('rows', 'columns', 'total', 'page') + ['page_size' => $size, 'totals' => [], 'warnings' => []];
    }

    private function identity(array $record): array
    {
        $row = array_intersect_key($record, array_flip([
            'employee_code', 'employee_name', 'org_structure_name', 'position', 'payroll_group_name', 'month',
        ]));
        $row['status'] = PayrollReportService::STATUSES[$record['status']];
        $row['availability'] = $record['status'] === 'Locked' ? 'HR kiểm tra' : 'Chỉ xem trước';

        return $row;
    }

    /** A locked payroll may be printed by HR. Publication is a separate, unsupported workflow. */
    public function slip(int $id, string $month, string $status): array
    {
        $filters = ['from' => $month, 'to' => $month, 'payroll_id' => $id, 'status' => $status];
        foreach ($this->reports->records($filters) as $record) {
            return $this->project($record);
        }

        throw new ApiProblemException('Không tìm thấy phiếu lương trong phạm vi được phép.', 404);
    }

    /** A template can restrict visibility further. Ambiguous or unknown overrides hide the entry. */
    private function project(array $record): array
    {
        if (!$record['snapshot'] || !$record['payroll_table_id'] || !$record['payroll_group_id']) {
            throw new ApiProblemException('Thiếu mẫu hoặc snapshot phiếu lương. Cần đối soát.', 409);
        }
        $db = $this->tables->get('Payrolls')->getConnection();
        $template = $db->selectQuery()->from('payroll_tables')->select('id')
            ->where(['id' => $record['payroll_table_id'], 'is_deleted' => 0])->execute()->fetch('assoc');
        if (!$template) {
            throw new ApiProblemException('Mẫu phiếu lương không còn hiệu lực.', 409);
        }
        $rules = $db->selectQuery()->from('payslip_visibilities')->useWriteRole()
            ->select(['formula_id', 'payslip_is_visible'])
            ->where(['payroll_table_id' => $record['payroll_table_id'], 'is_deleted' => 0])
            ->execute()->fetchAll('assoc');
        $allowed = [];
        foreach ($rules as $rule) {
            $id = $rule['formula_id'];
            $allowed[$id] = !isset($allowed[$id])
                && in_array(strtolower(trim((string)$rule['payslip_is_visible'])), ['1', 'true'], true);
        }
        $lines = [];
        foreach ($this->tables->get('PayrollFormulas')->configuration() as $formula) {
            $code = $formula['code'];
            $step = $record['items'][$code] ?? null;
            if (!$step || !$formula['payslip_is_visible'] || $formula['is_bonus']
                || (!$formula['is_all_payroll_group'] && $formula['payroll_group_id'] != $record['payroll_group_id'])
                || ($rules && empty($allowed[$formula['id']]))
                || ($step['meta']['formula_id'] ?? $formula['id']) != $formula['id']
                || $step['formula'] !== $formula['formula'] || $step['type'] !== $formula['formula_type']
                || $step['result'] === null) {
                continue;
            }
            $lines[] = [
                'tab' => (int)($formula['payslip_tab_index'] ?? 0),
                'order' => (int)($formula['payslip_order_no'] ?? $step['order_no'] ?? 0),
                'name' => $step['name'], 'value' => $step['result'], 'type' => $step['type'],
                'bold' => (bool)$formula['payslip_is_bold'],
            ];
        }
        if (!$lines) {
            throw new ApiProblemException('Chưa có phần tử được phép hiển thị trên phiếu lương.', 409);
        }
        usort($lines, static fn($a, $b) => [$a['tab'], $a['order'], $a['name']] <=> [$b['tab'], $b['order'], $b['name']]);
        $groups = [];
        foreach ($lines as $line) {
            $tab = $line['tab'];
            unset($line['tab'], $line['order']);
            $groups[$tab][] = $line;
        }

        return $this->identity($record) + [
            'company' => (string)Configure::read('App.companyName', Configure::read('App.name', 'HRM')),
            'groups' => $groups, 'preview' => $record['status'] !== 'Locked', 'published' => false,
        ];
    }
}
