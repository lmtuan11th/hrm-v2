<h2>Điều 2. Loại hợp đồng và thời hạn</h2>
<p>Hợp đồng lao động xác định thời hạn. Loại hợp đồng <?= $value('type') ?>. Hiệu lực từ ngày <?= $value('start') ?> đến hết ngày <?= $value('end') ?>.</p>
<?= $this->element('Contracts/Print/employment', compact('fields', 'value', 'reference') + ['fixed' => true]) ?>
