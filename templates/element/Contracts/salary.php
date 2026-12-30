<section class="employee-field-group" aria-labelledby="<?= h($prefix) ?>-salary-rank">
    <h3 id="<?= h($prefix) ?>-salary-rank">Ngạch và bậc lương</h3>
    <div class="employee-fields">
        <?php foreach ([
            ['salary_rank_id', 'Ngạch lương', 'salary_ranks'],
            ['salary_rank_detail_id', 'Bậc lương', 'salary_rank_details'],
            ['personal_rate', 'Hệ số cá nhân', 'decimal', false, 24],
        ] as $definition): ?>
            <?= $this->element('Contracts/field', compact('prefix', 'definition')) ?>
        <?php endforeach; ?>
    </div>
</section>
<p class="alert alert-warning py-2 small" data-currency-unavailable role="status" hidden>
    Danh mục tiền tệ chưa được cài đặt. Các lựa chọn tiền tệ hiện có được giữ nguyên.
</p>
<section class="employee-field-group" aria-labelledby="<?= h($prefix) ?>-salary-amount">
    <h3 id="<?= h($prefix) ?>-salary-amount">Thông tin tiền lương</h3>
    <div class="employee-fields contract-pair">
        <?php foreach ([
            ['basic_salary', 'Lương cơ bản', 'salary_currency_id'],
            ['insurance_salary', 'Lương đóng bảo hiểm', 'ins_sal_currency_id'],
        ] as [$field, $label, $currency]): ?>
            <?= $this->element('Contracts/field', [
                'prefix' => $prefix, 'definition' => [$field, $label, 'money', false, 134],
                'currency' => $currency,
            ]) ?>
        <?php endforeach; ?>
    </div>
</section>
<section class="employee-field-group" aria-labelledby="<?= h($prefix) ?>-allowances">
    <h3 id="<?= h($prefix) ?>-allowances">Các khoản phụ cấp</h3>
    <div class="employee-fields">
        <?php for ($i = 1; $i <= 9; $i++): ?>
            <?= $this->element('Contracts/field', [
                'prefix' => $prefix, 'definition' => ['allowance_value' . $i, 'Phụ cấp ' . $i, 'money', false, 134],
                'currency' => 'allowance_currency_id' . $i,
            ]) ?>
        <?php endfor; ?>
    </div>
</section>
