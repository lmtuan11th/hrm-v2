<?php
declare(strict_types=1);

?>
<div id="groupMembers" class="modal fade crud-modal" tabindex="-1" aria-labelledby="groupMembersTitle">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="groupMembersTitle">Phân bổ lương thưởng nhóm</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p data-funds role="status"></p>
                <div id="memberGrid"></div>
                <?php if ($crudPermissions['edit']) : ?>
                    <form id="groupMemberForm" class="mt-3">
                        <div class="row g-3">
                            <?= $this->element('AttendanceConfiguration/field', [
                                'prefix' => 'GroupMember', 'field' => 'employee_id',
                                'definition' => ['Nhân viên', 'employee', null, true],
                            ]) ?>
                            <div class="col-6 col-md-3 crud-field">
                                <label for="memberRate">Hệ số cá nhân</label>
                                <input id="memberRate" name="rate" class="crud-input" inputmode="decimal">
                            </div>
                            <div class="col-6 col-md-3 crud-field">
                                <label for="memberKpi">Điểm KPI</label>
                                <input id="memberKpi" name="kpi" class="crud-input" inputmode="decimal">
                            </div>
                        </div>
                        <button type="submit" class="crud-btn crud-btn-outline">Thêm hoặc cập nhật thành viên</button>
                        <button type="button" data-populate class="crud-btn crud-btn-outline">Bổ sung thành viên theo đơn vị</button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <?php if ($canPreview) : ?>
                    <button type="button" class="crud-btn crud-btn-outline" data-preview>Xem trước phân bổ</button>
                <?php endif; ?>
                <?php if ($canCalculate) : ?>
                    <button type="button" class="crud-btn crud-btn-primary" data-save disabled>Lưu phân bổ</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
