<?php
declare(strict_types=1);

use App\Enum\AppContractType;

$type = $document['type'] ?? null;
if (!isset($document['error'])) {
    $element = $type instanceof AppContractType ? 'AppContracts/Print/' . $type->value : null;
    if ($element === null || !$this->elementExists($element)) {
        $document = ['error' => 'Không tìm thấy mẫu in cho loại phụ lục này.'];
        $this->set(compact('document'));
    }
}
if (isset($document['error'])): ?>
    <p class="notice" role="alert"><?= h($document['error']) ?></p>
    <?php return; ?>
<?php endif;
$fields = $document['fields'];
$value = static fn(string $key): string => h($fields[$key]);
?>
<main>
    <article class="sheet">
        <header class="document-heading">
            <strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong>
            <div>Độc lập – Tự do – Hạnh phúc</div>
            <h1>PHỤ LỤC HỢP ĐỒNG LAO ĐỘNG</h1>
            <p><strong><?= h($type->label()) ?></strong></p>
            <p>Số <?= $value('number') ?><?= $fields['signed'] ? ' · Ngày ký ' . $value('signed') : '' ?></p>
        </header>
        <p>Căn cứ hợp đồng lao động số <strong><?= $value('parentNumber') ?></strong> ký ngày <?= $value('parentSigned') ?>, hai bên gồm</p>
        <h2>Bên sử dụng lao động (Bên A)</h2>
        <p><strong><?= $value('company') ?></strong></p>
        <p>Địa chỉ <?= $value('companyAddress') ?></p>
        <p>Người ký <?= $value('signer') ?> · Chức vụ <?= $value('signerTitle') ?></p>
        <h2>Người lao động (Bên B)</h2>
        <p><strong><?= $value('name') ?></strong><?= $fields['code'] ? ' · Mã nhân viên ' . $value('code') : '' ?></p>
        <p>Hai bên thống nhất các nội dung sau đây.</p>
        <?= $this->element($element, compact('fields', 'value')) ?>
        <h2>Điều 2. Thời gian áp dụng</h2>
        <p>Phụ lục có hiệu lực từ ngày <?= $value('start') ?><?= $fields['end'] ? ' đến hết ngày ' . $value('end') : '' ?>.</p>
        <h2>Điều 3. Điều khoản thi hành</h2>
        <p>Phụ lục là một phần của hợp đồng lao động đã nêu. Hai bên tiếp tục thực hiện các điều khoản khác của hợp đồng và các thỏa thuận còn hiệu lực. Mỗi bên giữ một bản.</p>
        <?= $this->element('Contracts/Print/signatures', compact('value')) ?>
    </article>
</main>
