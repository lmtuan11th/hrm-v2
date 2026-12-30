<?php
declare(strict_types=1);

namespace App\Service;

use App\Enum\ContractType;
use App\Exception\ApiProblemException;
use Cake\Core\Configure;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeInterface;

final class ContractPrintService
{
    public function __construct(private readonly LocatorInterface $tables)
    {
    }

    /** The controller authorizes contracts.print. Recheck the employee scope before reading personal data. */
    public function forContract(int $id, ?array $units): array
    {
        if ($units === []) {
            throw new ApiProblemException('Bạn không có quyền in hợp đồng này.', 403);
        }
        $contracts = $this->tables->get('Contracts');
        $query = $contracts->find('visible')->where(['Contracts.id' => $id])
            ->innerJoin(['Worker' => 'employees'], 'Worker.id = Contracts.employee_id')
            ->where(['Worker.is_deleted' => 0]);
        if ($units !== null) {
            $query->where(['Worker.org_structure_id IN' => $units]);
        }
        $contract = $query->enableHydration(false)->first();
        if (!$contract) {
            if (!$contracts->find('visible')->where(['Contracts.id' => $id])->count()) {
                throw new ApiProblemException('Không tìm thấy hợp đồng.', 404);
            }
            throw new ApiProblemException('Bạn không có quyền in hợp đồng này.', 403);
        }

        $type = $this->tables->get('ContractTypes')->find('visible')
            ->select(['contract_type', 'contract_type_name'])
            ->where(['ContractTypes.id' => $contract['contract_type_id']])->enableHydration(false)->first();
        $classification = $type['contract_type'] ?? null;
        if ($classification === null || $classification === '') {
            return ['error' => 'Chưa có mã phân loại hợp đồng. Vui lòng kiểm tra danh mục loại hợp đồng.'];
        }
        $contractType = ContractType::tryFrom($classification);
        if ($contractType === null) {
            return ['error' => 'Mã phân loại hợp đồng không được hỗ trợ. Vui lòng kiểm tra danh mục loại hợp đồng.'];
        }

        $employees = $this->tables->get('Employees');
        $profile = $employees->find('visible')->where(['Employees.id' => $contract['employee_id']]);
        if ($units !== null) {
            $profile->where(['Employees.org_structure_id IN' => $units]);
        }
        $profile->select([
            'code', 'employee_name', 'dob', 'gender', 'id_number', 'passport_no', 'permanent_address',
            'temporary_address', 'nationality_id',
        ]);
        foreach (EmployeeAddressValidator::GROUPS as $group) {
            foreach (EmployeeAddressValidator::LEVELS as $level => $_) {
                $profile->select([$group . '_' . $level . '_id']);
            }
        }
        $person = $profile->enableHydration(false)->first();
        if (!$person) {
            throw new ApiProblemException('Bạn không có quyền in hợp đồng này.', 403);
        }
        $db = $employees->getConnection();
        $nationality = $person['nationality_id']
            ? OptionService::findReferenceOption($db, 'nationalities', (int)$person['nationality_id'], includeDeleted: true)
            : null;
        $addressOptions = (new EmployeeAddressValidator())->savedOptions($db, $person);
        $addresses = [];
        foreach (EmployeeAddressValidator::GROUPS as $group) {
            $parts = [$person[$group . '_address']];
            foreach (array_reverse(array_keys(EmployeeAddressValidator::LEVELS)) as $level) {
                $parts[] = $addressOptions[$group . '_' . $level . '_id']['name'] ?? null;
            }
            $addresses[$group] = implode(', ', array_filter($parts));
        }

        $history = $this->work($contract);
        $signer = $this->signer($contract);
        $pay = $this->pay($contract);
        $fields = [
            'number' => $contract['contract_no'],
            'type' => $type['contract_type_name'],
            'signed' => self::date($contract['date_signed']),
            'start' => self::date($contract['date_start']),
            'end' => self::date($contract['date_end']),
            'company' => $history['company'] ?? (empty($history['company_id']) ? Configure::read('App.companyName') : ''),
            'companyAddress' => $history['companyAddress'] ?? '',
            'signer' => $signer['name'] ?? '',
            'signerTitle' => $signer['title'] ?? '',
            'name' => $person['employee_name'],
            'code' => $person['code'],
            'birth' => self::date($person['dob']),
            'gender' => match ($person['gender']) {
                'Male' => 'Nam', 'Female' => 'Nữ', 'Other' => 'Khác', default => '',
            },
            'nationality' => $nationality['name'] ?? '',
            'identity' => $person['id_number'] ? 'CCCD/CMND ' . $person['id_number']
                : ($person['passport_no'] ? 'Hộ chiếu ' . $person['passport_no'] : ''),
            'address' => $addresses['temporary'] ?: $addresses['permanent'],
            'org' => $history['org'] ?? '',
            'position' => $history['position'] ?? '',
            'title' => $history['title'] ?? '',
            'location' => $history['location'] ?? '',
            ...$pay,
        ];

        return self::document($contractType, $fields, false);
    }

    /** Use stored amounts and currency labels for either a contract or an appendix. */
    public function pay(array $contract): array
    {
        $currencies = OptionService::getStoredCurrencies($this->tables->get('Currencies'), $contract);
        $labels = [];
        foreach ($currencies as $currency) {
            $labels[$currency['id']] = $currency['code'] ?: $currency['currency_name'];
        }
        $money = static function (string $field, string $currency) use ($contract, $labels): string {
            $value = (string)$contract[$field];
            if ($value === '') {
                return '';
            }
            $unit = $labels[$contract[$currency]] ?? '';

            return $value . ' ' . ($unit ?: '[Chưa xác định tiền tệ]');
        };
        $allowances = [];
        for ($i = 1; $i <= 9; $i++) {
            $amount = $money('allowance_value' . $i, 'allowance_currency_id' . $i);
            if ($amount !== '') {
                $allowances[] = 'Khoản ' . $i . ' · ' . $amount;
            }
        }

        return [
            'salary' => $money('basic_salary', 'salary_currency_id'),
            'insurance' => $money('insurance_salary', 'ins_sal_currency_id'),
            'allowances' => implode(' · ', $allowances),
        ];
    }

    public function work(array $contract): array
    {
        if (!$contract['work_history_id'] || !$contract['date_start']) {
            return [];
        }
        $day = $contract['date_start']->format('Y-m-d');
        $history = $this->tables->get('WorkHistories')->find('visible')
            ->find('intersecting', employeeId: (int)$contract['employee_id'], from: $day, to: $day)
            ->where(['WorkHistories.id' => $contract['work_history_id']])
            ->leftJoin(['Unit' => 'org_structures'], 'Unit.id = WorkHistories.org_structure_id')
            ->leftJoin(['Office' => 'locations'], 'Office.id = WorkHistories.location_id')
            ->leftJoin(['Position' => 'positions'], 'Position.id = WorkHistories.position_id')
            ->leftJoin(['Title' => 'job_titles'], 'Title.id = WorkHistories.job_title_id')
            ->leftJoin(['Company' => 'companies'], 'Company.id = Unit.company_id')
            ->select([
                'org' => 'Unit.org_structure_name', 'company_id' => 'Unit.company_id',
                'company' => 'Company.company_name', 'companyAddress' => 'Company.address',
                'office' => 'Office.location_name', 'officeAddress' => 'Office.address',
                'position' => 'Position.position_name', 'title' => 'Title.job_title_name',
            ])->enableHydration(false)->first();
        if (!$history) {
            return [];
        }
        $history['location'] = implode(' — ', array_filter([$history['office'], $history['officeAddress']]));

        return $history;
    }

    public function signer(array $contract): array
    {
        if (!$contract['employee_signed_id']) {
            return [];
        }
        $signer = $this->tables->get('Employees')->find('visible')
            ->select(['name' => 'Employees.employee_name'])->where(['Employees.id' => $contract['employee_signed_id']])
            ->enableHydration(false)->first();
        if (!$signer || !$contract['date_signed']) {
            return $signer ?? [];
        }
        $day = $contract['date_signed']->format('Y-m-d');
        $roles = $this->tables->get('WorkHistories')->find('visible')
            ->find('intersecting', employeeId: (int)$contract['employee_signed_id'], from: $day, to: $day)
            ->leftJoin(['Title' => 'job_titles'], 'Title.id = WorkHistories.job_title_id')
            ->select(['title' => 'Title.job_title_name'])->enableHydration(false)->limit(2)->toArray();
        if (count($roles) === 1) {
            $signer['title'] = $roles[0]['title'];
        }

        return $signer;
    }

    public static function date(?DateTimeInterface $date): string
    {
        return $date?->format('d/m/Y') ?? '';
    }

    public static function sample(string $classification): array
    {
        $type = ContractType::tryFrom($classification);
        if ($type === null) {
            return ['error' => 'Mã phân loại hợp đồng không được hỗ trợ.'];
        }
        $fields = [
            'number' => 'XEM-TRUOC-01', 'type' => $type->label(), 'signed' => '28/12/2026',
            'start' => '01/01/2027', 'end' => match ($type) {
                ContractType::Probation => '28/02/2027',
                ContractType::FixedTerm => '31/12/2027',
                ContractType::Indefinite => '',
            },
            'company' => 'Doanh nghiệp A', 'companyAddress' => 'Địa chỉ A',
            'signer' => 'Đại diện A', 'signerTitle' => 'Giám đốc',
            'name' => 'Người lao động B', 'code' => 'NV-B', 'birth' => '01/01/1995', 'gender' => 'Nữ',
            'nationality' => 'Việt Nam', 'identity' => 'CCCD/CMND 000000000000',
            'address' => 'Địa chỉ B', 'org' => 'Phòng dịch vụ',
            'position' => 'Chuyên viên', 'title' => 'Chuyên viên hỗ trợ khách hàng',
            'location' => 'Cơ sở A', 'salary' => '12000000 VND',
            'insurance' => '', 'allowances' => '',
        ];

        return self::document($type, $fields, true);
    }

    private static function document(ContractType $type, array $fields, bool $sample): array
    {
        $required = [
            'number' => 'Số hợp đồng', 'type' => 'Loại hợp đồng', 'signed' => 'Ngày ký',
            'start' => 'Ngày hiệu lực', 'company' => 'Tên pháp nhân', 'companyAddress' => 'Địa chỉ doanh nghiệp',
            'signer' => 'Người ký', 'signerTitle' => 'Chức vụ người ký', 'name' => 'Họ tên người lao động',
            'birth' => 'Ngày sinh', 'gender' => 'Giới tính', 'identity' => 'CCCD/CMND hoặc hộ chiếu',
            'address' => 'Nơi cư trú', 'location' => 'Địa điểm làm việc', 'salary' => 'Mức lương',
        ];
        $warnings = [];
        if ($type !== ContractType::Indefinite) {
            $required['end'] = 'Ngày kết thúc';
        } elseif ($fields['end'] !== '') {
            $warnings[] = 'Hợp đồng có ngày kết thúc đã lưu. Kiểm tra lại việc chọn mẫu không xác định thời hạn.';
        }
        foreach ($required as $field => $label) {
            if (trim((string)$fields[$field]) === '') {
                $warnings[] = 'Thiếu ' . mb_strtolower($label) . '.';
            }
        }
        if (!$fields['title'] && !$fields['position']) {
            $warnings[] = 'Chưa xác định chức danh hoặc vị trí theo lịch sử công tác.';
        }
        foreach (['salary', 'insurance', 'allowances'] as $field) {
            if (str_contains($fields[$field], '[Chưa xác định tiền tệ]')) {
                $warnings[] = 'Có khoản tiền chưa xác định được đơn vị tiền tệ.';
                break;
            }
        }
        $warnings[] = 'Cần đối chiếu mô tả công việc, hình thức và kỳ trả lương, thời giờ làm việc, nghỉ ngơi và bảo hộ.';
        $warnings[] = $type === ContractType::Probation
            ? 'Xác nhận thời hạn, mức lương thử việc và tiêu chí đánh giá theo công việc.'
            : 'Xác nhận phụ cấp, khoản bổ sung, nâng lương, bảo hiểm, phúc lợi và đào tạo.';
        if (!$sample) {
            $warnings[] = 'Thông tin cá nhân và tên danh mục lấy từ hồ sơ hiện tại. Kiểm tra lại với hồ sơ lúc ký.';
        }

        return [
            'type' => $type, 'title' => $type->label(), 'fields' => $fields,
            'sample' => $sample, 'warnings' => $warnings,
        ];
    }
}
