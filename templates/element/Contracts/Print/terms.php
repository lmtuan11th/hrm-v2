<h2>Điều 3. Thời giờ làm việc, nghỉ ngơi và an toàn</h2>
<p>Thời gian làm việc, lịch ca, nghỉ giữa ca và nghỉ hằng tuần [Cần bổ sung thỏa thuận]. Hai bên thực hiện các quy định về thời gian nghỉ và giới hạn làm việc áp dụng cho công việc này.</p>
<p>Bên A hướng dẫn quy trình an toàn, thông báo nguy cơ tại nơi làm việc và cấp phương tiện bảo hộ phù hợp. Danh mục và cách cấp phát [Cần xác nhận theo công việc]. Bên B sử dụng đúng hướng dẫn và báo ngay khi phát hiện nguy cơ.</p>
<h2>Điều 4. Tiền lương và phương thức chi trả</h2>
<p><?= $probation ? 'Mức lương thử việc' : 'Mức lương theo công việc hoặc chức danh' ?> <strong><?= $value('salary') ?></strong></p>
<p>Hình thức trả lương [Cần bổ sung]. Kỳ hạn và thời điểm thanh toán [Cần bổ sung]. Bên A trả đủ và đúng hạn theo thỏa thuận và quy định áp dụng.</p>
<?php if ($fields['allowances'] !== ''): ?>
    <p>Phụ cấp ghi trên hợp đồng <?= $value('allowances') ?></p>
<?php endif; ?>
