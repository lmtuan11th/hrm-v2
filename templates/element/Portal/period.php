<?php
declare(strict_types=1);

$start = new DateTimeImmutable($month . '-01');
$path = $this->request->getPath();
?>
<form class="time-filter" action="<?= h($path) ?>" method="get">
    <a href="<?= h($path) ?>?month=<?= h($start->modify('-1 month')->format('Y-m')) ?>" aria-label="Tháng trước">
        <i class="feather icon-chevron-left"></i>
    </a>
    <label>Tháng và năm<input name="month" type="month" value="<?= h($month) ?>" required></label>
    <a href="<?= h($path) ?>?month=<?= h($start->modify('+1 month')->format('Y-m')) ?>" aria-label="Tháng sau">
        <i class="feather icon-chevron-right"></i>
    </a>
    <button type="submit">Xem</button>
    <a href="<?= h($path) ?>">Tháng này</a>
</form>
