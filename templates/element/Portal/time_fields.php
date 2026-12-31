<?php
declare(strict_types=1);
?>
<dl class="time-values">
    <?php foreach ($labels as $key => $label) : ?>
        <?php $value = $values[$key] ?? null; ?>
        <div>
            <dt><?= h($label) ?></dt>
            <dd><?= h($value === null || $value === '' ? '—' : $value) ?></dd>
        </div>
    <?php endforeach; ?>
</dl>
