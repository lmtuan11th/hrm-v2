<section class="signatures">
    <div>
        <strong>Đại diện bên sử dụng lao động</strong>
        <div>(Ký, ghi rõ họ tên và đóng dấu nếu có)</div>
        <strong><?= $value('signer') ?></strong>
    </div>
    <div>
        <strong>Người lao động</strong>
        <div>(Ký và ghi rõ họ tên)</div>
        <strong><?= $value('name') ?></strong>
    </div>
</section>
<footer><?= h($reference) ?> · Số <?= $value('number') ?></footer>
