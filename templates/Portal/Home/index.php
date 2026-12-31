<?php
declare(strict_types=1);

$this->assign('title', 'Tổng quan');
$fields = [
    'code' => ['Mã nhân viên', 'hash'],
    'org_structure_name' => ['Đơn vị', 'briefcase'],
    'job_title_name' => ['Chức danh', 'award'],
    'position_name' => ['Vị trí công việc', 'layers'],
];
?>
<section class="portal-summary" aria-labelledby="portalGreeting">
    <div class="portal-heading">
        <div>
            <span class="d-lg-none">Tổng quan</span>
            <h1 id="portalGreeting">Xin chào, <?= h($employee['employee_name']) ?></h1>
        </div>
        <time datetime="<?= h($employee['today']) ?>">
            <i class="feather icon-calendar" aria-hidden="true"></i>
            <?= h(implode('/', array_reverse(explode('-', $employee['today'])))) ?>
        </time>
    </div>
    <dl class="portal-details">
        <?php foreach ($fields as $field => [$label, $icon]) : ?>
            <?php if ($employee[$field] !== null && $employee[$field] !== '') : ?>
                <div>
                    <dt><i class="feather icon-<?= h($icon) ?>" aria-hidden="true"></i><?= h($label) ?></dt>
                    <dd><?= h($employee[$field]) ?></dd>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </dl>
</section>
