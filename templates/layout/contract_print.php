<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($document['title'] ?? 'In hợp đồng') ?></title>
    <?= $this->Html->css('modules/contracts-print') ?>
</head>
<body>
    <header class="toolbar">
        <?php if (!isset($document['error'])): ?>
            <button type="button" onclick="window.print()">In hợp đồng</button>
        <?php endif; ?>
        <button type="button" onclick="window.close()">Đóng</button>
        <?php if (!isset($document['error'])): ?>
            <p><?= $document['sample'] ? 'Dữ liệu giả lập để xem mẫu.' : 'Bản in dùng dữ liệu đã lưu và mẫu hiện tại. Thay đổi chưa lưu trên form chỉnh sửa sẽ không xuất hiện.' ?></p>
            <ul>
                <?php foreach ($document['warnings'] as $warning): ?>
                    <li><?= h($warning) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </header>
    <?= $this->fetch('content') ?>
</body>
</html>
