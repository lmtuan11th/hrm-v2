<fieldset class="mb-3">
    <legend class="h6">Đơn vị tổ chức</legend>
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-code-label" for="OrgStructure-code">Mã <span class="text-danger">*</span></label>
            <input id="OrgStructure-code" name="code" class="crud-input" type="text" maxlength="32" aria-describedby="OrgStructure-code-error" required>
            <small id="OrgStructure-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-org_structure_name-label" for="OrgStructure-org_structure_name">Tên đơn vị tổ chức <span class="text-danger">*</span></label>
            <input id="OrgStructure-org_structure_name" name="org_structure_name" class="crud-input" type="text" maxlength="100" aria-describedby="OrgStructure-org_structure_name-error" required>
            <small id="OrgStructure-org_structure_name-error" class="text-danger" data-field-error="org_structure_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-org_structure_name_en-label" for="OrgStructure-org_structure_name_en">Tên tiếng Anh</label>
            <input id="OrgStructure-org_structure_name_en" name="org_structure_name_en" class="crud-input" type="text" maxlength="100" aria-describedby="OrgStructure-org_structure_name_en-error">
            <small id="OrgStructure-org_structure_name_en-error" class="text-danger" data-field-error="org_structure_name_en" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-parent_id-label" for="OrgStructure-parent_id">Đơn vị cấp trên</label>
            <div id="OrgStructure-parent_id" class="tree-dropdown-single" data-field="parent_id" data-control="tree-dropdown"
                 aria-labelledby="OrgStructure-parent_id-label" aria-describedby="OrgStructure-parent_id-error">
                <div class="tree-dropdown-panel">
                    <input id="OrgParentSearch" type="search" class="crud-input mb-2" aria-label="Tìm đơn vị cấp trên">
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="OrgParentExpand">Mở rộng</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="OrgParentCollapse">Thu gọn</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="OrgParentClear">Bỏ chọn đơn vị cha</button>
                    </div>
                    <p id="OrgParentStatus" role="status" hidden></p>
                    <div id="OrgParentTree"></div>
                </div>
            </div>
            <small id="OrgStructure-parent_id-error" class="text-danger" data-field-error="parent_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-org_structure_level-label" for="OrgStructure-org_structure_level">Cấp tổ chức</label>
            <input id="OrgStructure-org_structure_level" name="org_structure_level" class="crud-input" type="text" maxlength="32" aria-describedby="OrgStructure-org_structure_level-error">
            <small id="OrgStructure-org_structure_level-error" class="text-danger" data-field-error="org_structure_level" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-order_number-label" for="OrgStructure-order_number">Thứ tự hiển thị</label>
            <input id="OrgStructure-order_number" name="order_number" class="crud-input" type="text" inputmode="numeric" aria-describedby="OrgStructure-order_number-error">
            <small id="OrgStructure-order_number-error" class="text-danger" data-field-error="order_number" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="OrgStructure-description-label" for="OrgStructure-description">Ghi chú</label>
            <textarea id="OrgStructure-description" name="description" class="crud-input h-auto" rows="2" maxlength="100" aria-describedby="OrgStructure-description-error"></textarea>
            <small id="OrgStructure-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</fieldset>
<fieldset class="mb-3">
    <legend class="h6">Quản lý và địa chỉ</legend>
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-manager_id-label" for="OrgStructure-manager_id">Người quản lý</label>
            <div id="OrgStructure-manager_id" data-field="manager_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-manager_id-label" aria-describedby="OrgStructure-manager_id-error"></div>
            <small id="OrgStructure-manager_id-error" class="text-danger" data-field-error="manager_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-senior_manager_id-label" for="OrgStructure-senior_manager_id">Quản lý cấp cao</label>
            <div id="OrgStructure-senior_manager_id" data-field="senior_manager_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-senior_manager_id-label" aria-describedby="OrgStructure-senior_manager_id-error"></div>
            <small id="OrgStructure-senior_manager_id-error" class="text-danger" data-field-error="senior_manager_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-region_id-label" for="OrgStructure-region_id">Vùng</label>
            <div id="OrgStructure-region_id" data-field="region_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-region_id-label" aria-describedby="OrgStructure-region_id-error"></div>
            <small id="OrgStructure-region_id-error" class="text-danger" data-field-error="region_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-province_id-label" for="OrgStructure-province_id">Tỉnh thành</label>
            <div id="OrgStructure-province_id" data-field="province_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-province_id-label" aria-describedby="OrgStructure-province_id-error"></div>
            <small id="OrgStructure-province_id-error" class="text-danger" data-field-error="province_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-district_id-label" for="OrgStructure-district_id">Quận huyện</label>
            <div id="OrgStructure-district_id" data-field="district_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-district_id-label" aria-describedby="OrgStructure-district_id-error"></div>
            <small id="OrgStructure-district_id-error" class="text-danger" data-field-error="district_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-ward_id-label" for="OrgStructure-ward_id">Phường xã</label>
            <div id="OrgStructure-ward_id" data-field="ward_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-ward_id-label" aria-describedby="OrgStructure-ward_id-error"></div>
            <small id="OrgStructure-ward_id-error" class="text-danger" data-field-error="ward_id" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="OrgStructure-address-label" for="OrgStructure-address">Địa chỉ</label>
            <textarea id="OrgStructure-address" name="address" class="crud-input h-auto" rows="2" maxlength="100" aria-describedby="OrgStructure-address-error"></textarea>
            <small id="OrgStructure-address-error" class="text-danger" data-field-error="address" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-company_id-label" for="OrgStructure-company_id">Công ty</label>
            <div id="OrgStructure-company_id" data-field="company_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-company_id-label" aria-describedby="OrgStructure-company_id-error"></div>
            <small id="OrgStructure-company_id-error" class="text-danger" data-field-error="company_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-location_id-label" for="OrgStructure-location_id">Địa điểm làm việc</label>
            <div id="OrgStructure-location_id" data-field="location_id" data-control="jqx-dropdown"
                 aria-labelledby="OrgStructure-location_id-label" aria-describedby="OrgStructure-location_id-error"></div>
            <small id="OrgStructure-location_id-error" class="text-danger" data-field-error="location_id" hidden></small>
        </div>
    </div>
</fieldset>
<fieldset class="mb-3">
    <legend class="h6">Nhân sự và thời gian</legend>
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-headcount_plan-label" for="OrgStructure-headcount_plan">Biên chế dự kiến</label>
            <input id="OrgStructure-headcount_plan" name="headcount_plan" class="crud-input" type="text" inputmode="decimal" aria-describedby="OrgStructure-headcount_plan-error">
            <small id="OrgStructure-headcount_plan-error" class="text-danger" data-field-error="headcount_plan" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-date_start-label" for="OrgStructure-date_start">Ngày bắt đầu</label>
            <input id="OrgStructure-date_start" name="date_start" class="crud-input" type="text" maxlength="19" placeholder="YYYY-MM-DD HH:mm:ss" aria-describedby="OrgStructure-date_start-error">
            <small id="OrgStructure-date_start-error" class="text-danger" data-field-error="date_start" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="OrgStructure-date_end-label" for="OrgStructure-date_end">Ngày kết thúc</label>
            <input id="OrgStructure-date_end" name="date_end" class="crud-input" type="text" maxlength="19" placeholder="YYYY-MM-DD HH:mm:ss" aria-describedby="OrgStructure-date_end-error">
            <small id="OrgStructure-date_end-error" class="text-danger" data-field-error="date_end" hidden></small>
        </div>
    </div>
</fieldset>
