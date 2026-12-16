<?php
declare(strict_types=1);

?>
<?php foreach ($groups as $title => $definitions) : ?>
    <fieldset class="mb-2">
        <legend class="h6 mb-3"><?= h($title) ?></legend>
        <div class="row gx-3">
            <?php foreach ($definitions as $field => $definition) : ?>
                <?php if ($definition[1] === 'stored') : ?>
                    <div class="crud-field col-12 col-sm-6 col-lg-4">
                        <label for="stored-<?= h($field) ?>"><?= h($definition[0]) ?></label>
                        <input type="text" id="stored-<?= h($field) ?>" class="crud-input"
                               data-stored="<?= h($field) ?>" readonly>
                    </div>
                <?php elseif ($definition[1] === 'boolean') : ?>
                    <div class="crud-field col-12 col-sm-6 col-lg-4">
                        <div id="Input-<?= h($field) ?>" data-field="<?= h($field) ?>" data-control="jqx-checkbox">
                            <?= h($definition[0]) ?>
                        </div>
                        <small data-check-label="<?= h($field) ?>"></small>
                        <small data-field-error="<?= h($field) ?>" class="text-danger" role="alert" hidden></small>
                    </div>
                <?php else : ?>
                    <?= $this->element('AttendanceConfiguration/field', [
                        'prefix' => 'Input',
                        'field' => $field,
                        'definition' => $definition,
                    ]) ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </fieldset>
<?php endforeach; ?>
