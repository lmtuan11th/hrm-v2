<section aria-labelledby="<?= h($prefix) ?>-salary-rank">
    <h2 class="h6 mb-3" id="<?= h($prefix) ?>-salary-rank">Ngạch và bậc lương</h2>
    <div class="row">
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
<section class="border-top pt-3 mt-1" aria-labelledby="<?= h($prefix) ?>-salary-amount">
    <h2 class="h6 mb-3" id="<?= h($prefix) ?>-salary-amount">Thông tin tiền lương</h2>
    <div class="row">
        <?php foreach ([
            ['basic_salary', 'Lương cơ bản', 'salary_currency_id'],
            ['insurance_salary', 'Lương đóng bảo hiểm', 'ins_sal_currency_id'],
        ] as [$field, $label, $currency]): ?>
            <?= $this->element('Contracts/field', [
                'prefix' => $prefix, 'definition' => [$field, $label, 'money', false, 134],
                'currency' => $currency, 'moneyPair' => 'col-12 col-md-6 col-xl-4',
            ]) ?>
        <?php endforeach; ?>
    </div>
</section>
<section class="border-top pt-3 mt-1" aria-labelledby="<?= h($prefix) ?>-allowances">
    <h2 class="h6 mb-3" id="<?= h($prefix) ?>-allowances">Các khoản phụ cấp</h2>
    <div class="row">
        <?php for ($i = 1; $i <= 9; $i++): ?>
            <?= $this->element('Contracts/field', [
                'prefix' => $prefix, 'definition' => ['allowance_value' . $i, 'Phụ cấp ' . $i, 'money', false, 134],
                'currency' => 'allowance_currency_id' . $i, 'moneyPair' => 'col-12 col-md-6 col-xl-4 col-xxl-3',
            ]) ?>
        <?php endfor; ?>
    </div>
</section>
