<div class="row">
    <?= $this->element('Contracts/field', [
        'prefix' => 'ContractFilter', 'definition' => ['employee_id', 'Nhân viên', 'employee'],
    ]) ?>
    <?= $this->element('Contracts/field', [
        'prefix' => 'ContractFilter', 'definition' => ['contract_type_id', 'Loại hợp đồng', 'contract_types'],
    ]) ?>
    <?= $this->element('Contracts/field', [
        'prefix' => 'ContractFilter', 'definition' => ['status', 'Trạng thái', 'statuses'],
    ]) ?>
    <?= $this->element('Contracts/field', [
        'prefix' => 'ContractFilter', 'definition' => ['date_from', 'Hiệu lực từ', 'date'],
    ]) ?>
    <?= $this->element('Contracts/field', [
        'prefix' => 'ContractFilter', 'definition' => ['date_to', 'Hiệu lực đến', 'date'],
    ]) ?>
</div>
