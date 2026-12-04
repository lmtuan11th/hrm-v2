<div class="row">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null],
        'roster_type' => ['Loại lịch cá nhân', 'enum', \App\Model\Table\RostersTable::TYPES],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'RosterFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
