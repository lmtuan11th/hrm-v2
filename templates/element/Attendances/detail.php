<div class="modal fade" id="modalAttendanceDetail" tabindex="-1" aria-labelledby="attendanceDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="attendanceDetailTitle">Chi tiết bảng công</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <dl class="row" data-attendance-summary></dl>
                <div class="row" data-attendance-breakdown></div>
                <div class="table-responsive" data-duty-results hidden>
                    <table class="table table-sm text-nowrap align-middle">
                        <caption class="caption-top">Trực và ra trực · Mỗi dòng thể hiện một khoản điều chỉnh, kể cả 0.</caption>
                        <thead><tr>
                            <?php foreach ([
                                'Ngày', 'Loại ngày', 'Mã và loại trực', 'Khung giờ theo lịch', 'Chính sách',
                                'Quy tắc', 'Yêu cầu chấm công', 'Xác nhận', 'Gốc', 'Điều chỉnh', 'Sau điều chỉnh', 'Tổng công ngày',
                            ] as $label): ?>
                                <th scope="col"><?= h($label) ?></th>
                            <?php endforeach; ?>
                        </tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-striped text-nowrap">
                        <caption class="caption-top">Chi tiết theo ngày và ca</caption>
                        <thead>
                            <tr>
                                <?php foreach ([
                                    'Ngày', 'Ca', 'Loại ngày', 'Giờ vào', 'Giờ ra', 'Giờ làm', 'Giờ hưởng lương',
                                    'Công sau công thức ngày', 'Trễ (phút)', 'Sớm (phút)',
                                    'Nghỉ có lương (giờ)', 'Nghỉ không lương (giờ)',
                                ] as $label): ?>
                                    <th scope="col"><?= h($label) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody data-attendance-detail></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
