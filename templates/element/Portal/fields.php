<?php
declare(strict_types=1);
?>
<dl class="personal-fields">
    <?php foreach ($labels as $field => $label) : ?>
        <?php
        $value = $values[$field];
        if ($value !== null && ($field === 'dob' || str_ends_with($field, '_date') || str_starts_with($field, 'date_'))) {
            $value = implode('/', array_reverse(explode('-', $value)));
        }
        ?>
        <div>
            <dt><?= h($label) ?></dt>
            <dd><?= h($value === null || $value === '' ? '—' : $value) ?></dd>
        </div>
    <?php endforeach; ?>
</dl>
