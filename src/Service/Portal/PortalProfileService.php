<?php
declare(strict_types=1);

namespace App\Service\Portal;

use App\Enum\AppContractType;
use App\Enum\ContractType;
use App\Model\Entity\PortalAccess;
use App\Model\Table\EmployeesTable;
use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules;
use App\Service\EmployeeAddressValidator;
use App\Service\Report\HrReportSource;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;
use DateTimeImmutable;

final class PortalProfileService
{
    use LocatorAwareTrait;

    private const WORK_FIELDS = [
        'org_structure' => 'org_structure_id',
        'location' => 'location_id',
        'position' => 'position_id',
        'job_title' => 'job_title_id',
        'employee_type' => 'employee_type_id',
        'employee_group' => 'employee_group_id',
        'direct_supervisor' => 'direct_supervisor_id',
        'senior_manager' => 'senior_manager_id',
    ];

    public function profile(PortalAccess $access): array
    {
        $employeeId = $access->employeeId;
        $employees = $this->fetchTable('Employees');
        $query = $employees->find('visible')->useWriteRole()
            ->where(['Employees.id' => $employeeId])
            ->select([
                'nick_name', 'gender', 'dob', 'status', 'mobile_phone', 'business_phone', 'home_phone',
                'business_email', 'private_email', 'permanent_address', 'temporary_address',
                'date_employment', 'date_end_probation', 'social_ins_no', 'social_ins_register_date',
                'social_ins_issued_date', 'social_ins_issued_place', 'status_book_social',
                'unemployment_ins_register_date',
            ])->enableHydration(false);
        $this->workLabels($query, 'Employees');
        $employees->selectExportFields($query, ['nationality_id', 'education_id', 'graduation_id'], null);
        $this->addressLabels($query);
        $row = $query->firstOrFail();
        $history = $this->history($employeeId);
        $current = array_values(array_filter($history, fn(array $entry): bool => $entry['status'] === 'active'));
        $work = array_intersect_key($row, self::WORK_FIELDS);
        if (count($current) === 1) {
            $work = $current[0]['work'];
        } elseif (count($current) > 1) {
            $work = array_fill_keys(array_keys(self::WORK_FIELDS), null);
        }

        $number = trim((string)$row['social_ins_no']);
        $documents = $this->documents($employeeId);
        $submitted = count(array_filter(array_column($documents, 'submitted')));

        return [
            'personal' => [
                'avatar' => $access->employee['avatar'],
                'code' => $access->employee['code'],
                'employee_name' => $access->employee['employee_name'],
                'nick_name' => $row['nick_name'],
                'gender' => match ($row['gender']) {
                    'Male' => 'Nam',
                    'Female' => 'Nữ',
                    'Other' => 'Khác',
                    default => $row['gender'],
                },
                'dob' => HrReportSource::day($row['dob']),
                'status' => $row['status'] === null ? null : EmployeesTable::statusLabel($row['status']),
                'nationality' => $row['nationality_id'],
            ],
            'contact' => [
                'mobile_phone' => $row['mobile_phone'],
                'business_phone' => $row['business_phone'],
                'home_phone' => $row['home_phone'],
                'business_email' => $row['business_email'],
                'private_email' => $row['private_email'],
                'permanent_address' => $this->address($row, 'permanent'),
                'temporary_address' => $this->address($row, 'temporary'),
            ],
            'work' => [
                'date_employment' => HrReportSource::day($row['date_employment']),
                'date_end_probation' => HrReportSource::day($row['date_end_probation']),
            ] + $work,
            'history_conflict' => count($current) > 1,
            'history' => $history,
            'education' => ['education' => $row['education_id'], 'graduation' => $row['graduation_id']],
            'qualifications' => $this->qualifications($employeeId),
            'certificates' => $this->certificates($employeeId),
            'documents' => $documents,
            'document_counts' => [
                'total' => count($documents),
                'submitted' => $submitted,
                'missing' => count($documents) - $submitted,
            ],
            'insurance' => [
                'social_ins_no' => $number === '' ? null : '••••' . (mb_strlen($number) > 4 ? mb_substr($number, -4) : ''),
                'social_ins_register_date' => HrReportSource::day($row['social_ins_register_date']),
                'social_ins_issued_date' => HrReportSource::day($row['social_ins_issued_date']),
                'social_ins_issued_place' => $row['social_ins_issued_place'],
                'status_book_social' => $row['status_book_social'],
                'unemployment_ins_register_date' => HrReportSource::day($row['unemployment_ins_register_date']),
            ],
        ];
    }

    private function workLabels(SelectQuery $query, string $source): void
    {
        foreach (self::WORK_FIELDS as $name => $field) {
            [$table, $label] = WorkHistoriesTable::REFERENCES[$field];
            $alias = 'Ref_' . $name;
            $on = ["$alias.id = $source.$field"];
            if ($table === 'employees') {
                $on["$alias.is_deleted"] = 0;
            }
            $query->leftJoin([$alias => $table], $on)->select([$name => "$alias.$label"]);
        }
    }

    private function addressLabels(SelectQuery $query): void
    {
        foreach (EmployeeAddressValidator::GROUPS as $group) {
            $parent = null;
            foreach (EmployeeAddressValidator::LEVELS as $level => [$table, $parentField]) {
                $alias = $group . '_' . $level;
                $on = ["$alias.id = Employees.{$alias}_id"];
                if ($parentField !== null) {
                    $on[] = "$alias.$parentField = $parent.id";
                }
                $query->leftJoin([$alias => $table], $on)->select([$alias => "$alias.name"]);
                $parent = $alias;
            }
        }
    }

    private function address(array $row, string $group): ?string
    {
        $parts = [$row[$group . '_address']];
        foreach (array_reverse(array_keys(EmployeeAddressValidator::LEVELS)) as $level) {
            $parts[] = $row[$group . '_' . $level];
        }

        return implode(', ', array_filter($parts, static fn($value): bool => trim((string)$value) !== '')) ?: null;
    }

    private function history(int $employeeId): array
    {
        // Reuse the work history finder for inclusive dates, quit dates and stable descending order.
        $query = $this->fetchTable('WorkHistories')->find('visible')->useWriteRole()
            ->select(['date_effective', 'date_expiry', 'job_rotation_type'])
            ->find('filtered', filters: [
                'employee_id' => (string)$employeeId, 'keyword' => '', 'at' => '', 'status' => '',
                'org_structure_id' => '', 'location_id' => '', 'position_id' => '', 'att_grade_type_id' => '',
                'sort_by' => 'date_effective', 'sort_direction' => 'desc',
            ])->enableHydration(false);
        $this->workLabels($query, 'WorkHistories');
        $rows = [];
        foreach ($query as $row) {
            $rows[] = [
                'date_effective' => HrReportSource::day($row['date_effective']),
                'date_expiry' => HrReportSource::day($row['date_expiry']),
                'rotation' => $row['job_rotation_type'],
                'status' => $row['status'],
                'work' => array_intersect_key($row, self::WORK_FIELDS),
            ];
        }

        return $rows;
    }

    private function qualifications(int $employeeId): array
    {
        return $this->fetchTable('EmployeeQualifications')->find('visible')->useWriteRole()
            ->where(['EmployeeQualifications.employee_id' => $employeeId])
            ->leftJoin(['Graduation' => 'graduations'], 'Graduation.id = EmployeeQualifications.graduation_id')
            ->select(['graduation' => 'Graduation.graduation_name', 'subject', 'academy', 'grade', 'year'])
            ->orderByDesc('EmployeeQualifications.year')->orderByDesc('EmployeeQualifications.id')
            ->enableHydration(false)->toArray();
    }

    private function certificates(int $employeeId): array
    {
        $query = $this->fetchTable('EmployeeCertificates')->find('visible')->useWriteRole()
            ->where(['employee_id' => $employeeId])
            ->select(['code', 'speciality', 'place_issue', 'date_issue', 'date_expired', 'is_practicing'])
            ->orderByDesc('date_issue')->orderByDesc('id')->enableHydration(false);
        $rows = [];
        foreach ($query as $row) {
            $row['date_issue'] = HrReportSource::day($row['date_issue']);
            $row['date_expired'] = HrReportSource::day($row['date_expired']);
            $row['expired'] = $row['date_expired'] !== null && $row['date_expired'] < date('Y-m-d');
            $rows[] = $row;
        }

        return $rows;
    }

    private function documents(int $employeeId): array
    {
        $query = $this->fetchTable('EmployeeDocumentRequests')->find('visible')->useWriteRole()
            ->where(['EmployeeDocumentRequests.employee_id' => $employeeId])
            ->leftJoin(['DocumentType' => 'document_requests'], 'DocumentType.id = EmployeeDocumentRequests.document_request_id')
            ->select(['name' => 'DocumentType.paper_type_name', 'is_submit'])
            ->orderByAsc('DocumentType.paper_type_name')->orderByAsc('EmployeeDocumentRequests.id')
            ->enableHydration(false);
        $rows = [];
        foreach ($query as $row) {
            $rows[] = ['name' => $row['name'], 'submitted' => (int)$row['is_submit'] === 1];
        }

        return $rows;
    }

    public function contracts(PortalAccess $access, ?int $id = null): array
    {
        $query = $this->fetchTable('Contracts')->find('visible')->useWriteRole()
            ->where(['Contracts.employee_id' => $access->employeeId])
            ->leftJoin(['T' => 'contract_types'], 'T.id = Contracts.contract_type_id')
            ->select([
                'id', 'contract_no', 'date_signed', 'date_start', 'date_end',
                'type' => 'T.contract_type', 'type_name' => 'T.contract_type_name',
                'duration_month' => 'T.duration_month', 'warning' => 'T.day_expire_warning',
            ])->orderByDesc('Contracts.date_start')->orderByDesc('Contracts.id')->enableHydration(false);
        if ($id !== null) {
            $query->where(['Contracts.id' => $id]);
        }
        $contracts = [];
        foreach ($query as $row) {
            $type = ContractType::tryFrom((string)$row['type']);
            $start = HrReportSource::day($row['date_start']);
            $end = HrReportSource::day($row['date_end']);
            $indefinite = $type === ContractType::Indefinite;
            $contracts[$row['id']] = [
                'id' => $row['id'],
                'contract_no' => $row['contract_no'],
                'type' => $type?->label(),
                'type_name' => $row['type_name'],
                'date_signed' => HrReportSource::day($row['date_signed']),
                'date_start' => $start,
                'date_end' => $end,
                'duration_month' => $indefinite ? null : $row['duration_month'],
                'indefinite' => $indefinite,
                'status' => $this->periodStatus($start, $end, $indefinite, $row['warning'] ?? 30),
                'appendices' => [],
            ];
        }
        if ($contracts) {
            $this->appendices($contracts, $access->employeeId);
        }

        return array_values($contracts);
    }

    private function appendices(array &$contracts, int $employeeId): void
    {
        $query = $this->fetchTable('AppendixContracts')->find('visible')->useWriteRole()
            ->where(['AppendixContracts.employee_id' => $employeeId, 'contract_id IN' => array_keys($contracts)])
            ->leftJoin(['T' => 'app_contract_types'], 'T.id = AppendixContracts.appendix_contract_type_id')
            ->select(['contract_id', 'code', 'date_signed', 'date_effect', 'date_end', 'type_name' => 'T.app_contract_type_name'])
            ->orderByDesc('AppendixContracts.date_effect')->orderByDesc('AppendixContracts.id')->enableHydration(false);
        if ($this->fetchTable('AppContractTypes')->hasClassification()) {
            $query->select(['type' => 'T.app_contract_type']);
        }
        foreach ($query as $row) {
            $type = AppContractType::tryFrom((string)($row['type'] ?? ''));
            $start = HrReportSource::day($row['date_effect']);
            $end = HrReportSource::day($row['date_end']);
            $contracts[$row['contract_id']]['appendices'][] = [
                'code' => $row['code'],
                'type' => $type?->label(),
                'type_name' => $row['type_name'],
                'date_signed' => HrReportSource::day($row['date_signed']),
                'date_effect' => $start,
                'date_end' => $end,
                'status' => $this->periodStatus($start, $end, true),
            ];
        }
    }

    private function periodStatus(?string $start, ?string $end, bool $openEnd, ?int $warning = null): string
    {
        $today = date('Y-m-d');
        return match (true) {
            $start === null, $end !== null && $end < $start => 'unknown',
            $start > $today => 'pending',
            $end === null => $openEnd ? 'active' : 'unknown',
            $end < $today => 'expired',
            $end === $today => 'today',
            $warning !== null && (new DateTimeImmutable($today))->diff(new DateTimeImmutable($end))->days <= $warning => 'soon',
            default => 'active',
        };
    }
}
