<?php
declare(strict_types=1);

$this->assign('title', 'Lịch làm việc');
$path = $this->request->getPath();
?>
<div class="personal-page time-page">
    <h1>Lịch làm việc</h1>
    <form class="time-filter" method="get" action="<?= h($path) ?>">
        <a href="<?= h($path) ?>?view=<?= h($view) ?>&amp;date=<?= h($previous) ?>" aria-label="Kỳ trước">
            <i class="feather icon-chevron-left"></i>
        </a>
        <label>Ngày<input type="date" name="date" required value="<?= h($date) ?>"></label>
        <label>Hiển thị
            <select name="view">
                <option value="month" <?= $view === 'month' ? 'selected' : '' ?>>Tháng</option>
                <option value="week" <?= $view === 'week' ? 'selected' : '' ?>>Tuần</option>
            </select>
        </label>
        <a href="<?= h($path) ?>?view=<?= h($view) ?>&amp;date=<?= h($next) ?>" aria-label="Kỳ sau">
            <i class="feather icon-chevron-right"></i>
        </a>
        <button type="submit">Xem</button>
        <a href="<?= h($path) ?>?view=<?= h($view) ?>">Hôm nay</a>
    </form>
    <div class="time-calendar">
        <?php foreach ($days as $day => $entry) : ?>
            <details class="personal-card" <?= $day === $date ? 'open' : '' ?>>
                <summary>
                    <strong><?= h((new DateTimeImmutable($day))->format('d/m/Y')) ?></strong>
                    <span class="personal-badge"><?= h($entry['type']) ?></span>
                    <?php foreach ($entry['shifts'] as $shift) : ?>
                        <span><?= h($shift['name']) ?><?= $shift['source'] ? ' · ' . h($shift['source']) : '' ?></span>
                    <?php endforeach; ?>
                    <?php if ($entry['duties']) : ?><span class="personal-badge is-active">Trực / ra trực</span><?php endif; ?>
                </summary>
                <p><?= h($entry['unit'] ?: 'Chưa xác định đơn vị') ?></p>
                <?php foreach ($entry['shifts'] as $shift) : ?>
                    <?= $this->element('Portal/time_fields', [
                        'values' => $shift,
                        'labels' => ['start' => 'Bắt đầu', 'end' => 'Kết thúc', 'break_start' => 'Bắt đầu nghỉ', 'break_end' => 'Kết thúc nghỉ'],
                    ]) ?>
                <?php endforeach; ?>
                <?= $this->element('Portal/duty', ['day' => $entry['duties'], 'plansOnly' => true]) ?>
            </details>
        <?php endforeach; ?>
    </div>
</div>
