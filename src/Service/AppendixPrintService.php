<?php
declare(strict_types=1);

namespace App\Service;

use App\Enum\AppContractType;
use App\Exception\ApiProblemException;
use Cake\ORM\Locator\LocatorInterface;

final class AppendixPrintService
{
    private readonly ContractPrintService $print;

    public function __construct(private readonly LocatorInterface $tables)
    {
        $this->print = new ContractPrintService($tables);
    }

    public function forAppendix(int $id, ?array $units, bool $canPrintSalary): array
    {
        if ($units === []) {
            throw new ApiProblemException('Bạn không có quyền in phụ lục này.', 403);
        }
        $appendices = $this->tables->get('AppendixContracts');
        $appendix = $appendices->find('visible')->where(['AppendixContracts.id' => $id])
            ->select(['id', 'contract_id', 'employee_id', 'appendix_contract_type_id', 'work_history_id',
                'code', 'date_signed', 'date_effect', 'date_end', 'employee_signed_id', 'description'])
            ->enableHydration(false)->first();
        if (!$appendix) {
            throw new ApiProblemException('Không tìm thấy phụ lục hợp đồng.', 404);
        }
        $contract = $this->tables->get('Contracts')->find('visible')
            ->where(['Contracts.id' => $appendix['contract_id']])
            ->select(['id', 'employee_id', 'work_history_id', 'contract_no', 'date_signed', 'date_start'])
            ->enableHydration(false)->first();
        if (!$contract) {
            throw new ApiProblemException('Không tìm thấy hợp đồng gốc.', 404);
        }
        if (!$appendix['employee_id'] || (int)$contract['employee_id'] !== (int)$appendix['employee_id']) {
            throw new ApiProblemException('Nhân viên của phụ lục không khớp với hợp đồng gốc.', 409);
        }

        $worker = $this->tables->get('Employees')->find('visible')
            ->where(['Employees.id' => $contract['employee_id']]);
        if ($units !== null) {
            $worker->where(['Employees.org_structure_id IN' => $units]);
        }
        $person = $worker->select(['code', 'employee_name'])->enableHydration(false)->first();
        if (!$person) {
            throw new ApiProblemException('Bạn không có quyền in phụ lục này.', 403);
        }
        $catalog = $this->tables->get('AppContractTypes')->find('visible')
            ->where(['AppContractTypes.id' => $appendix['appendix_contract_type_id']])
            ->enableHydration(false)->first();
        $classification = $catalog['app_contract_type'] ?? null;
        if ($classification === null || $classification === '') {
            return ['error' => 'Loại phụ lục hợp đồng chưa được cấu hình phân loại.'];
        }
        $type = AppContractType::tryFrom($classification);
        if ($type === null) {
            return ['error' => 'Phân loại phụ lục hợp đồng không được hỗ trợ.'];
        }
        if ($type === AppContractType::SalPromotion && !$canPrintSalary) {
            throw new ApiProblemException('Bạn không có quyền in thông tin lương.', 403);
        }

        $before = $this->print->work($contract);
        $signer = $this->print->signer($appendix);
        $fields = [
            'number' => $appendix['code'],
            'signed' => ContractPrintService::date($appendix['date_signed']),
            'parentNumber' => $contract['contract_no'],
            'parentSigned' => ContractPrintService::date($contract['date_signed']),
            'start' => ContractPrintService::date($appendix['date_effect']),
            'end' => ContractPrintService::date($appendix['date_end']),
            'description' => $appendix['description'],
            'company' => $before['company'] ?? '',
            'companyAddress' => $before['companyAddress'] ?? '',
            'signer' => $signer['name'] ?? '',
            'signerTitle' => $signer['title'] ?? '',
            'name' => $person['employee_name'],
            'code' => $person['code'],
        ];
        if ($type === AppContractType::Transfer) {
            $after = $this->print->work($appendix + ['date_start' => $appendix['date_effect']]);
            if (!$before || !$after || (int)$appendix['work_history_id'] === (int)$contract['work_history_id']) {
                return ['error' => 'Thiếu hai lịch sử công tác riêng biệt, đúng nhân viên và ngày hiệu lực điều chuyển.'];
            }
            foreach (['org', 'title', 'position', 'location'] as $field) {
                $fields['before' . ucfirst($field)] = $before[$field];
                $fields['after' . ucfirst($field)] = $after[$field];
            }
        }
        if ($type === AppContractType::SalPromotion) {
            $fields += $this->salaryChanges((int)$contract['id'], $id);
        }

        return self::document($type, $fields, false);
    }

    private function salaryChanges(int $contractId, int $id): array
    {
        $old = $this->tables->get('Contracts')->find('visible')
            ->where(['Contracts.id' => $contractId])->enableHydration(false)->firstOrFail();
        $new = $this->tables->get('AppendixContracts')->find('visible')
            ->where(['AppendixContracts.contract_id' => $contractId, 'AppendixContracts.id' => $id])
            ->enableHydration(false)->firstOrFail();
        $before = $this->print->pay($old);
        $after = $this->print->pay($new);

        return [
            'beforeSalary' => $before['salary'], 'afterSalary' => $after['salary'],
            'beforeAllowances' => $before['allowances'], 'afterAllowances' => $after['allowances'],
        ];
    }

    public static function sample(string $classification): array
    {
        $type = AppContractType::tryFrom($classification);
        if (!$type) {
            return ['error' => 'Phân loại phụ lục hợp đồng không được hỗ trợ.'];
        }
        $fields = [
            'number' => 'XEM-TRUOC-PL', 'signed' => '25/03/2026',
            'parentNumber' => 'XEM-TRUOC-HD', 'parentSigned' => '01/01/2026',
            'start' => '01/04/2026', 'end' => '31/12/2026',
            'company' => 'Doanh nghiệp A', 'companyAddress' => 'Địa chỉ A',
            'signer' => 'Đại diện A', 'signerTitle' => 'Giám đốc',
            'name' => 'Người lao động B', 'code' => 'NV-B',
            'description' => 'Nội dung tại Điều 2 của phụ lục.',
        ];
        if ($type === AppContractType::Extend) {
            $fields['description'] = 'Gia hạn thời gian áp dụng thỏa thuận về lịch làm việc tại Điều 3 của hợp đồng.';
        } elseif ($type === AppContractType::SalPromotion) {
            $fields += [
                'beforeSalary' => '10000000 VND', 'afterSalary' => '12000000 VND',
                'beforeAllowances' => 'Khoản 1 · 500000 VND', 'afterAllowances' => 'Khoản 1 · 700000 VND',
            ];
        } else {
            $fields += [
                'beforeOrg' => 'Đơn vị A', 'afterOrg' => 'Đơn vị B',
                'beforeTitle' => 'Chuyên viên A', 'afterTitle' => 'Chuyên viên B',
                'beforePosition' => 'Vị trí A', 'afterPosition' => 'Vị trí B',
                'beforeLocation' => 'Cơ sở A', 'afterLocation' => 'Cơ sở B',
            ];
        }

        return self::document($type, $fields, true);
    }

    private static function document(AppContractType $type, array $fields, bool $sample): array
    {
        $required = [
            'number' => 'số phụ lục', 'parentNumber' => 'số hợp đồng gốc',
            'parentSigned' => 'ngày ký hợp đồng gốc', 'start' => 'ngày hiệu lực phụ lục',
            'company' => 'tên doanh nghiệp theo lịch sử công tác', 'companyAddress' => 'địa chỉ doanh nghiệp',
            'signer' => 'người ký phụ lục', 'signerTitle' => 'chức danh người ký tại ngày ký',
            'name' => 'họ tên người lao động',
        ];
        $warnings = [];
        if ($type === AppContractType::Extend) {
            $required['description'] = 'nội dung gia hạn';
            $required['end'] = 'ngày kết thúc áp dụng';
            $warnings[] = 'Chỉ gia hạn nội dung thỏa thuận. Phụ lục không sửa thời hạn hợp đồng lao động.';
        } elseif ($type === AppContractType::SalPromotion) {
            $required['beforeSalary'] = 'lương trong hợp đồng gốc';
            $required['afterSalary'] = 'lương trong phụ lục';
            $warnings[] = 'Đối chiếu mức lương trong hợp đồng gốc với các phụ lục đã ký trước ngày áp dụng.';
            foreach (['beforeSalary', 'afterSalary', 'beforeAllowances', 'afterAllowances'] as $field) {
                if (str_contains($fields[$field], '[Chưa xác định tiền tệ]')) {
                    return ['error' => 'Chưa xác định được tiền tệ của khoản lương hoặc phụ cấp.'];
                }
            }
        } else {
            foreach (['Org' => 'đơn vị', 'Title' => 'chức danh', 'Position' => 'vị trí', 'Location' => 'địa điểm'] as $field => $label) {
                $required['before' . $field] = $label . ' trước điều chuyển';
                $required['after' . $field] = $label . ' sau điều chuyển';
            }
        }
        $missing = [];
        foreach ($required as $field => $label) {
            if (trim((string)$fields[$field]) === '') {
                $missing[] = $label;
            }
        }
        if ($missing) {
            return ['error' => 'Thiếu dữ liệu để in phụ lục. Vui lòng kiểm tra ' . implode(', ', $missing) . '.'];
        }
        if (!$fields['signed']) {
            $warnings[] = 'Chưa có ngày ký phụ lục.';
        }
        $warnings[] = 'Kiểm tra điều khoản thay đổi và thời điểm áp dụng trước khi ký.';

        return [
            'type' => $type, 'title' => 'Phụ lục hợp đồng · ' . $type->label(),
            'fields' => $fields, 'sample' => $sample, 'warnings' => $warnings,
        ];
    }
}
