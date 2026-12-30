<?= $this->element('Contracts/Print/terms', ['fields' => $fields, 'value' => $value, 'probation' => false]) ?>
<p>Các khoản bổ sung, điều kiện hưởng phụ cấp và chế độ nâng bậc, nâng lương [Cần bổ sung thỏa thuận].</p>
<section class="continuation">
    <p class="reference"><?= h($reference) ?></p>
    <h2>Điều 5. Bảo hiểm, phúc lợi và đào tạo</h2>
    <?php if ($fields['insurance'] !== ''): ?>
        <p>Mức lương đóng bảo hiểm đã ghi trên hợp đồng <?= $value('insurance') ?></p>
    <?php endif; ?>
    <p>Hai bên thực hiện nghĩa vụ về bảo hiểm xã hội, bảo hiểm y tế và bảo hiểm thất nghiệp theo quy định áp dụng. Phạm vi tham gia và phúc lợi [Cần xác nhận theo hồ sơ và thỏa thuận].</p>
    <p>Nội dung đào tạo, thời gian bồi dưỡng và điều kiện tham gia [Cần bổ sung]. Hai bên thống nhất cách tổ chức và ghi nhận kết quả nâng cao kỹ năng nghề.</p>
    <h2>Điều 6. Quyền và nghĩa vụ của các bên</h2>
    <p>Bên A bố trí công việc, cung cấp phương tiện và thông tin cần thiết, bảo đảm an toàn, chi trả các khoản đã thỏa thuận và thực hiện nghĩa vụ đối với người lao động. Bên A có quyền tổ chức, hướng dẫn và đánh giá công việc trong phạm vi hợp đồng.</p>
    <p>Bên B thực hiện nhiệm vụ đã nhận, chấp hành quy trình làm việc và an toàn, bảo quản phương tiện được giao. Bên B có quyền yêu cầu bảo đảm điều kiện làm việc, nhận đủ tiền lương và thực hiện các quyền nghỉ ngơi, bảo hiểm theo quy định.</p>
    <h2>Điều 7. Sửa đổi và chấm dứt hợp đồng</h2>
    <p>Bên đề nghị sửa đổi thông báo nội dung cần thay đổi cho bên kia. Khi thống nhất, hai bên lập phụ lục hoặc giao kết hợp đồng mới theo quy định. Nếu chưa thống nhất, hai bên tiếp tục thực hiện hợp đồng hiện hành.</p>
    <?php if ($fixed): ?>
        <p>Khi hết hạn mà Bên B tiếp tục làm việc, hai bên thực hiện quy định về giao kết tiếp theo tại Điều 20 Bộ luật Lao động. Việc chấm dứt do hết hạn tuân theo các trường hợp và ngoại lệ luật định.</p>
    <?php else: ?>
        <p>Hợp đồng có hiệu lực đến khi chấm dứt theo thỏa thuận hoặc căn cứ luật định. Việc đơn phương chấm dứt áp dụng quy định dành cho hợp đồng không xác định thời hạn.</p>
    <?php endif; ?>
    <p>Mỗi bên thực hiện quyền chấm dứt theo căn cứ, thủ tục và thời hạn báo trước áp dụng cho trường hợp cụ thể, kể cả các ngoại lệ theo luật. Khi chấm dứt, hai bên đối chiếu quyền lợi, thanh toán và bàn giao theo quy định.</p>
    <h2>Điều 8. Thi hành</h2>
    <p>Hai bên rà soát và hoàn thiện các nội dung còn thiếu trước khi ký. Mỗi bên giữ một bản và thực hiện các điều khoản đã thống nhất. Bất đồng được giải quyết theo quy định về tranh chấp lao động.</p>
    <?= $this->element('Contracts/Print/signatures', compact('value', 'reference')) ?>
</section>
