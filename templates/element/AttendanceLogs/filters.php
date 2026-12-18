<div class="row">
    <?php foreach (['date_from' => 'Từ ngày', 'date_to' => 'Đến ngày'] as $field => $label): ?>
        <div class="col-12 col-sm-6 col-lg-3 crud-field">
            <label id="<?= h($prefix . '-' . $field) ?>-label"><?= h($label) ?></label>
            <div id="<?= h($prefix . '-' . $field) ?>" data-control="jqx-date" data-field="<?= h($field) ?>"
                 aria-labelledby="<?= h($prefix . '-' . $field) ?>-label"></div>
        </div>
    <?php endforeach; ?>
    <div class="col-12 col-lg-6 crud-field">
        <label id="<?= h($prefix) ?>-org-label">Đơn vị hiện tại</label>
        <?= $this->element('Employees/organization_picker', [
            'id' => $prefix . '-org', 'field' => 'org_structure_ids', 'multiple' => true,
        ]) ?>
    </div>
    <div class="col-12 col-lg-6 crud-field">
        <label id="<?= h($prefix) ?>-employee-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', [
            'id' => $prefix . '-employee', 'field' => 'employee_id', 'required' => false,
        ]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-3 crud-field">
        <label id="<?= h($prefix) ?>-location-label"><?= $sync ? 'Địa điểm đặt máy' : 'Nơi làm việc hiện tại' ?></label>
        <div id="<?= h($prefix) ?>-location" data-control="jqx-dropdown" data-field="location_id"
             aria-labelledby="<?= h($prefix) ?>-location-label"></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3 crud-field">
        <label for="<?= h($prefix) ?>-machine">Máy chấm công (serial)</label>
        <?php if ($sync): ?>
            <select id="<?= h($prefix) ?>-machine" class="crud-input" name="machine_no">
                <option value="">Tất cả máy</option>
            </select>
        <?php else: ?>
            <input id="<?= h($prefix) ?>-machine" class="crud-input" name="machine_no" maxlength="32" placeholder="Số máy">
        <?php endif; ?>
    </div>
    <?php if (!$sync): ?>
        <div class="col-12 col-lg-6 crud-field">
            <label for="logKeyword">Từ khóa</label>
            <input id="logKeyword" class="crud-input" name="keyword" maxlength="100" placeholder="Mã NV, họ tên hoặc mã chấm công">
        </div>
        <div class="col-12 col-sm-6 col-lg-3 crud-field">
            <label for="logType">Loại</label>
            <select id="logType" class="crud-input" name="log_type">
                <option value="">Tất cả</option>
                <option value="In">Vào</option>
                <option value="Out">Ra</option>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3 crud-field">
            <label for="logOrigin">Nguồn</label>
            <select id="logOrigin" class="crud-input" name="origin">
                <option value="">Tất cả</option>
                <option value="machine">Máy chấm công</option>
                <option value="manual">Nhập thủ công</option>
                <option value="legacy">Chưa phân loại</option>
            </select>
        </div>
    <?php endif; ?>
</div>
