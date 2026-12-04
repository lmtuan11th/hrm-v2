<div class="row">
    <?php foreach ([
        'duty_policy_id' => ['Chính sách', 'reference', 'duty_policies'],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'DutyCreditRuleFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
