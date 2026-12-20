<?php
declare(strict_types=1);

?>
<div class="modal fade" id="tsLegend" tabindex="-1" aria-labelledby="tsLegendTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="tsLegendTitle" class="modal-title">Ký hiệu công</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <input type="search" class="crud-input mb-3"
                       placeholder="Tìm ký hiệu hoặc diễn giải" aria-label="Tìm ký hiệu">
                <p>Giá trị tham chiếu dùng để đối soát. OFF là nghỉ theo lịch. Nn chưa xác định.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead><tr>
                            <th>STT</th><th>Nhóm</th><th>Ký hiệu</th><th>Diễn giải</th><th>Công</th>
                            <th>Phép</th><th>Nghỉ lễ</th><th>Làm lễ</th>
                            <th>Hiệu lực từ</th><th>Đến hết</th>
                        </tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
