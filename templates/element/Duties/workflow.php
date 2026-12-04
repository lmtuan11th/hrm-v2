<div class="mb-3" data-duty-workflow hidden>
    <p class="mb-2" data-duty-status></p>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ([
            'submit' => 'Gửi duyệt',
            'approve' => 'Duyệt',
            'reject' => 'Từ chối',
            'cancel' => 'Hủy',
        ] as $action => $label): ?>
            <button type="button" class="crud-btn crud-btn-outline" data-duty-transition="<?= h($action) ?>" hidden>
                <?= h($label) ?>
            </button>
        <?php endforeach; ?>
    </div>
</div>
