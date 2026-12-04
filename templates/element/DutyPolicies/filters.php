<div class="row">
    <?php foreach ([
        'org_structure_id' => ['Đơn vị áp dụng', 'organization', 'org_structures'],
    ] as $field => $definition): ?>
        <?php if ($definition[1] === 'organization'): ?>
            <?= $this->element('DutyPolicies/unit', ['id' => 'DutyPolicyFilter-' . $field, 'filter' => true]) ?>
        <?php else: ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'DutyPolicyFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
