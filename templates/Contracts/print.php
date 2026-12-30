<?php
declare(strict_types=1);

use App\Enum\ContractType;

$contractType = $document['type'] ?? null;
if (!isset($document['error'])) {
    $element = $contractType instanceof ContractType ? 'Contracts/Print/' . $contractType->value : null;
    if ($element === null || !$this->elementExists($element)) {
        $document = ['error' => 'Không tìm thấy mẫu in cho loại hợp đồng này.'];
        $this->set(compact('document'));
    }
}

if (isset($document['error'])): ?>
    <p class="notice" role="alert"><?= h($document['error']) ?></p>
    <?php return; ?>
<?php endif;
$fields = $document['fields'];
$value = static fn(string $field): string => h(trim((string)$fields[$field]) === '' ? '[Cần bổ sung]' : $fields[$field]);
?>
<main>
    <article class="sheet">
        <header class="document-heading">
            <strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong>
            <div>Độc lập – Tự do – Hạnh phúc</div>
            <h1><?= h(mb_strtoupper($document['title'])) ?></h1>
            <p>Số <?= $value('number') ?> · Ngày ký <?= $value('signed') ?></p>
        </header>
        <h2>Bên sử dụng lao động (Bên A)</h2>
        <p><strong><?= $value('company') ?></strong></p>
        <p>Địa chỉ <?= $value('companyAddress') ?></p>
        <p>Người ký <?= $value('signer') ?> · Chức vụ <?= $value('signerTitle') ?></p>
        <h2>Người lao động (Bên B)</h2>
        <p><strong><?= $value('name') ?></strong> · Mã nhân viên <?= $value('code') ?></p>
        <p>Ngày sinh <?= $value('birth') ?> · Giới tính <?= $value('gender') ?> · Quốc tịch <?= $value('nationality') ?></p>
        <p>Giấy tờ định danh <?= $value('identity') ?></p>
        <p>Nơi cư trú <?= $value('address') ?></p>
        <p>Hai bên thống nhất giao kết hợp đồng với các nội dung dưới đây.</p>
        <h2>Điều 1. Công việc và địa điểm làm việc</h2>
        <p>Chức danh <?= $value('title') ?> · Vị trí <?= $value('position') ?> · Đơn vị <?= $value('org') ?></p>
        <p>Địa điểm làm việc <?= $value('location') ?></p>
        <p>Nhiệm vụ và phạm vi trách nhiệm [Cần bổ sung mô tả công việc đã thỏa thuận].</p>
        <?= $this->element($element, compact('fields', 'value', 'contractType')) ?>
    </article>
</main>
