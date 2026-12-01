<?php
$modalId = $modalId ?? 'crudModal';
$title = $title ?? 'Thông tin';
$formElement = $formElement ?? '';
?>

<div class="modal fade" id="<?= h($modalId) ?>" tabindex="-1" role="dialog" aria-labelledby="<?= h($modalId) ?>Title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="<?= h($modalId) ?>Title"><?= h($title) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <?= $formElement !== '' ? $this->element($formElement) : '' ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary btn-sm btn-crud-save">
                    <i class="feather icon-save"></i> Lưu thông tin
                </button>
            </div>
        </div>
    </div>
</div>
