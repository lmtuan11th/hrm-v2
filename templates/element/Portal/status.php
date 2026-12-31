<?php
declare(strict_types=1);

use App\Model\Table\WorkHistoriesTable;

$label = match ($status) {
    'today' => 'Hết hạn hôm nay',
    'soon' => 'Sắp hết hạn',
    'submitted' => 'Đã nộp',
    'missing' => 'Chưa nộp',
    default => WorkHistoriesTable::STATUSES[$status],
};
?>
<span class="personal-badge is-<?= h($status) ?>"><?= h($label) ?></span>
