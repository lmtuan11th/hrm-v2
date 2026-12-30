<h2>Điều 1. Điều chỉnh tiền lương</h2>
<p>Mức lương trước điều chỉnh theo hợp đồng gốc <strong><?= $value('beforeSalary') ?></strong></p>
<p>Mức lương sau điều chỉnh theo phụ lục <strong><?= $value('afterSalary') ?></strong></p>
<?php if ($fields['beforeAllowances'] !== ''): ?>
    <p>Phụ cấp trước điều chỉnh <?= $value('beforeAllowances') ?></p>
<?php endif; ?>
<?php if ($fields['afterAllowances'] !== ''): ?>
    <p>Phụ cấp sau điều chỉnh <?= $value('afterAllowances') ?></p>
<?php endif; ?>
<p>Mức lương mới áp dụng từ ngày <?= $value('start') ?>. Việc trả lương thực hiện theo hình thức và kỳ hạn đã thỏa thuận.</p>
<?php if ($fields['description']): ?>
    <p><?= $value('description') ?></p>
<?php endif; ?>
