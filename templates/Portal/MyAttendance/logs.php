<?php
declare(strict_types=1);

$this->assign('title', 'Giờ vào ra');
$origins = ['manual' => 'Thủ công', 'machine' => 'Máy chấm công', 'legacy' => 'Dữ liệu cũ'];
$types = ['In' => 'IN', 'Out' => 'OUT'];
?>
<div class="personal-page time-page">
    <h1>Giờ vào ra</h1>
    <form class="time-filter" method="get" action="<?= h($this->request->getPath()) ?>">
        <label>Từ ngày<input type="date" name="from" required value="<?= h($from) ?>"></label>
        <label>Đến ngày<input type="date" name="to" required value="<?= h($to) ?>"></label>
        <label>Loại
            <select name="type">
                <option value="">Tất cả</option>
                <?php foreach ($types as $key => $label) : ?>
                    <option value="<?= h($key) ?>" <?= $key === $type ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Xem</button>
    </form>
    <section class="personal-card">
        <h2><i class="feather icon-clock blue"></i>Nhật ký gốc</h2>
        <p>Giờ vào và ra đã xử lý nằm trong chi tiết ngày của bảng công.</p>
        <?php if (!$logs) : ?><p>Chưa có nhật ký trong khoảng ngày này.</p><?php endif; ?>
        <?php if ($logs) : ?>
            <div class="time-table">
                <table>
                    <thead><tr><th>Ngày</th><th>Thời gian</th><th>Loại</th><th>Nguồn</th></tr></thead>
                    <tbody>
                    <?php foreach ($logs as $log) : ?>
                        <tr>
                            <td><?= h(substr($log['time'], 0, 10)) ?></td>
                            <td><?= h(substr($log['time'], 11)) ?></td>
                            <td><span class="personal-badge"><?= h($types[$log['type']] ?? '—') ?></span></td>
                            <td><?= h($origins[$log['origin']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
