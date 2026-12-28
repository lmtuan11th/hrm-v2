<?php
declare(strict_types=1);

use Cake\Core\Configure;

$logo = (string)Configure::read('App.logo', '');
$path = WWW_ROOT . 'img' . DS . $logo;
$validLogo = preg_match('/\A[\w.-]+\.(?:png|jpg|jpeg|webp|svg)\z/i', $logo) && is_file($path);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Phiếu lương nhân viên <?= h($slip['month']) ?></title>
    <style>
        body { font: 15px/1.5 Arial, sans-serif; color: #16283b; max-width: 760px; margin: 28px auto; padding: 0 20px; }
        header { display: flex; align-items: center; gap: 16px; border-bottom: 2px solid #17344f; }
        img { max-height: 60px; max-width: 120px; }
        h1 { font-size: 21px; margin: 8px 0; }
        h2 { font-size: 16px; border-bottom: 1px solid #8b9db2; padding-bottom: 4px; }
        dl { display: grid; grid-template-columns: 1fr auto; gap: 6px 16px; }
        dd { text-align: right; margin: 0; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
        dt, dd { break-inside: avoid; }
        @media print {
            @page { size: A4; margin: 16mm; }
            body { margin: 0; padding: 0; }
            button { display: none; }
            h2 { break-after: avoid; }
        }
    </style>
</head>
<body>
    <header>
        <?php if ($validLogo && !$download) : ?>
            <?= $this->Html->image($logo, ['alt' => '']) ?>
        <?php endif; ?>
        <div>
            <strong><?= h($slip['company']) ?></strong>
            <h1>Phiếu lương nhân viên · <?= h($slip['month']) ?></h1>
        </div>
    </header>
    <p><?= h($slip['employee_code']) ?> · <?= h($slip['employee_name']) ?></p>
    <p><?= h($slip['org_structure_name']) ?> · <?= h($slip['position'] ?? '—') ?></p>
    <p><?= h($slip['status']) ?> · Bản nội bộ HR</p>
    <?php foreach ($slip['groups'] as $tab => $lines) : ?>
        <h2>Nhóm <?= h($tab) ?></h2>
        <dl>
            <?php foreach ($lines as $line) : ?>
                <dt><?= h($line['name']) ?></dt>
                <dd<?= $line['bold'] ? ' style="font-weight:bold"' : '' ?>><?= h($line['value']) ?></dd>
            <?php endforeach; ?>
        </dl>
    <?php endforeach; ?>
    <?php if (!$download) : ?>
        <button type="button" onclick="window.print()">In phiếu lương</button>
    <?php endif; ?>
</body>
</html>
