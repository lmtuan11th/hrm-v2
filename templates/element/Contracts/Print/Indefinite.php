<h2>Điều 2. Loại hợp đồng và thời hạn</h2>
<p><?= h($contractType->label()) ?>. Loại hợp đồng <?= $value('type') ?>. Hiệu lực từ ngày <?= $value('start') ?>. Hai bên không ấn định ngày kết thúc hợp đồng.</p>
<?= $this->element('Contracts/Print/employment', compact('fields', 'value') + ['fixed' => false]) ?>
