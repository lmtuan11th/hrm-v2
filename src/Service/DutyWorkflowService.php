<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Entity\EmployeeDuty;
use App\Model\Table\DutyRestsTable;
use App\Model\Table\EmployeeDutiesTable;
use DateTimeImmutable;

final class DutyWorkflowService
{
    public function transition(EmployeeDutiesTable|DutyRestsTable $table, int $id, string $action, int $actor): void
    {
        [$from, $to] = DutyFields::TRANSITIONS[$action];
        if ($actor < 1 || ($to === 'Approved' && $actor > AttendanceConfigurationRules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('Tài khoản hiện tại không hợp lệ cho thao tác này.', 422);
        }
        $connection = $table->getConnection();
        AttendanceConfigurationRules::write($connection, function () use ($table, $id, $from, $to, $actor, $connection): void {
            $record = $table->find('visible')->useWriteRole()->where([$table->aliasField('id') => $id])->first()
                ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
            DutyFields::lockEmployee($connection, (int)$record->get('employee_id'));

            $query = $table->find('visible')->where([$table->aliasField('id') => $id]);
            $current = AttendanceConfigurationRules::locked($query, $connection)->first()
                ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
            if ($current->get('employee_id') !== $record->get('employee_id')) {
                throw new ApiProblemException('Bản ghi đã thay đổi. Vui lòng tải lại.', 409);
            }
            if (!in_array($current->get('status'), $from, true)) {
                throw new ApiProblemException('Trạng thái hiện tại không cho phép thao tác.', 422);
            }
            if ($to === 'Approved' && $table instanceof DutyRestsTable) {
                $duties = $table->getAssociation('EmployeeDuties')->getTarget();
                $source = $duties->find('visible')->useWriteRole()->select(['id'])->where([
                    'EmployeeDuties.id' => (int)$current->get('employee_duty_id'),
                    'EmployeeDuties.status' => 'Approved',
                ])->first();
                if ($source === null) {
                    throw new ApiProblemException('Lịch trực nguồn không còn được duyệt.', 422);
                }
            }
            $current->set('status', $to);
            $current->set('modified_by', (string)$actor);
            if ($to === 'Approved') {
                // V1 stores the authenticated user ID in the approval columns.
                $current->set('approved_by', $actor);
                $current->set('approved_at', new DateTimeImmutable());
            }
            if (!$table->save($current, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                throw new ApiProblemException('Không thể cập nhật trạng thái duyệt.', 422);
            }
            if ($to === 'Approved' && $table instanceof EmployeeDutiesTable) {
                $this->suggestRest($table, $current, $actor);
            }
        });
    }

    private function suggestRest(EmployeeDutiesTable $duties, EmployeeDuty $duty, int $actor): void
    {
        $policy = $duties->getAssociation('DutyPolicies')->getTarget()->find('visible')->useWriteRole()
            ->where(['DutyPolicies.id' => $duty->get('duty_policy_id')])->first();
        $type = $duties->getAssociation('DutyTypes')->getTarget()->find('visible')->useWriteRole()
            ->where(['DutyTypes.id' => $duty->get('duty_type_id')])->first();
        if ($policy === null || $type === null || !$policy->get('auto_suggest_rest')
            || (((int)$type->get('period_mask') & DutyFields::NIGHT) === 0)) {
            return;
        }

        /** @var \App\Model\Table\DutyRestsTable $rests */
        $rests = $duties->getAssociation('DutyRests')->getTarget();
        if ($rests->getConnection() !== $duties->getConnection()) {
            throw new ApiProblemException('Không thể tạo đề xuất ra trực trong cùng giao dịch.', 422);
        }
        $employeeId = (int)$duty->get('employee_id');
        $day = DutyFields::nextDay($duty->get('duty_date'));
        $dutyId = (int)$duty->get('id');
        if ($rests->hasRequest($dutyId, $employeeId, $day)) {
            return;
        }

        $rest = $rests->newEntity([
            'employee_duty_id' => $dutyId,
            'rest_type' => $policy->get('default_rest_type') ?? 3,
        ]);
        $rest->patch([
            'employee_id' => $employeeId,
            'rest_date' => $day,
            'status' => 'Draft',
            'is_suggested' => true,
            'is_deleted' => false,
            'created_by' => (string)$actor,
            'modified_by' => (string)$actor,
        ], ['guard' => false]);
        if ($rest->hasErrors() || !$rests->save($rest, ['atomic' => false, 'associated' => []])) {
            throw new ApiProblemException('Không thể tạo đề xuất ra trực. Trạng thái trực chưa được cập nhật.', 422);
        }
    }
}
