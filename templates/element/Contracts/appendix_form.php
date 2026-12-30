<div class="employee-fields contract-pair mb-3">
    <?php foreach ([
        ['code', 'Mã phụ lục', 'text', false, 32],
        ['appendix_contract_type_id', 'Loại phụ lục', 'app_contract_types', true],
        ['date_effect', 'Ngày hiệu lực', 'date', true],
        ['date_end', 'Ngày kết thúc', 'date'],
        ['date_signed', 'Ngày ký', 'date'],
        ['employee_signed_id', 'Người ký', 'employee'],
        ['description', 'Ghi chú', 'textarea', false, 100],
        ['file_attached', 'Tệp đính kèm (tham chiếu)', 'text', false, 500],
    ] as $definition): ?>
        <?= $this->element('Contracts/field', ['prefix' => 'Appendix', 'definition' => $definition]) ?>
    <?php endforeach; ?>
</div>
<?= $this->element('Contracts/salary', ['prefix' => 'Appendix']) ?>
