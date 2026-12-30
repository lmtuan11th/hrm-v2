<h2>Điều 1. Điều chuyển công tác</h2>
<p>Hai bên thống nhất điều chuyển công tác từ ngày <?= $value('start') ?> theo các thông tin sau.</p>
<section>
    <h2>Trước điều chuyển</h2>
    <p>Đơn vị <?= $value('beforeOrg') ?> · Chức danh <?= $value('beforeTitle') ?></p>
    <p>Vị trí <?= $value('beforePosition') ?> · Địa điểm <?= $value('beforeLocation') ?></p>
</section>
<section>
    <h2>Sau điều chuyển</h2>
    <p>Đơn vị <?= $value('afterOrg') ?> · Chức danh <?= $value('afterTitle') ?></p>
    <p>Vị trí <?= $value('afterPosition') ?> · Địa điểm <?= $value('afterLocation') ?></p>
</section>
<?php if ($fields['description']): ?>
    <p><?= $value('description') ?></p>
<?php endif; ?>
