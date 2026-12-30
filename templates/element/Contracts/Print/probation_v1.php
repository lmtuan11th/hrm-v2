<h2>Điều 2. Thời gian thử việc</h2>
<p>Loại hợp đồng <?= $value('type') ?>. Thời gian thử việc từ ngày <?= $value('start') ?> đến hết ngày <?= $value('end') ?>.</p>
<p>Hai bên đối chiếu thời gian này với yêu cầu chuyên môn và giới hạn áp dụng cho công việc theo Điều 25 Bộ luật Lao động. Mỗi công việc chỉ được thử việc một lần.</p>
<?= $this->element('Contracts/Print/terms', ['fields' => $fields, 'value' => $value, 'probation' => true]) ?>
<section class="continuation">
    <p class="reference"><?= h($reference) ?></p>
    <h2>Điều 5. Quyền và nghĩa vụ trong thời gian thử việc</h2>
    <p>Bên A bố trí công việc tại địa điểm đã thỏa thuận, cung cấp thông tin, phương tiện và hướng dẫn cần thiết. Bên A giải thích yêu cầu của từng nhiệm vụ, phản hồi kết quả và bảo đảm điều kiện làm việc an toàn.</p>
    <p>Bên B thực hiện nhiệm vụ được giao trong phạm vi công việc thử việc, tuân thủ quy trình an toàn và báo cáo khó khăn ảnh hưởng đến kết quả. Bên B có quyền yêu cầu hướng dẫn, nhận tiền lương và được nghỉ theo thỏa thuận.</p>
    <h2>Điều 6. Đánh giá và kết thúc thử việc</h2>
    <p>Tiêu chí đánh giá và người phụ trách [Cần bổ sung]. Bên A đối chiếu kết quả với tiêu chí đã thống nhất và thông báo kết quả cho Bên B khi hết thời gian thử việc.</p>
    <p>Nếu đạt yêu cầu, hai bên giao kết hợp đồng lao động. Nếu không đạt, hợp đồng thử việc kết thúc. Trong thời gian thử việc, mỗi bên có thể hủy hợp đồng mà không phải báo trước hoặc bồi thường theo Điều 27 Bộ luật Lao động.</p>
    <h2>Điều 7. Thi hành</h2>
    <p>Hai bên kiểm tra nội dung, thống nhất các thông tin còn thiếu trước khi ký và giữ mỗi bên một bản. Việc thực hiện hợp đồng và giải quyết bất đồng tuân theo pháp luật lao động.</p>
    <?= $this->element('Contracts/Print/signatures', compact('value', 'reference')) ?>
</section>
