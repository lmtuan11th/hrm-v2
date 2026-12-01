<form id="formRole" autocomplete="off">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label>Mã vai trò <span class="text-danger">*</span></label>
            <input type="text" id="formRoleCode" maxlength="50" class="form-control form-control-sm" placeholder="HR">
            <small class="text-danger field-error" data-field="code"></small>
        </div>

        <div class="col-md-6 mb-3">
            <label>Tên vai trò <span class="text-danger">*</span></label>
            <input type="text" id="formRoleName" maxlength="150" class="form-control form-control-sm">
            <small class="text-danger field-error" data-field="name"></small>
        </div>

        <div class="col-md-12 mb-3">
            <label>Mô tả</label>
            <textarea id="formRoleDescription" maxlength="500" rows="3" class="form-control form-control-sm"></textarea>
            <small class="text-danger field-error" data-field="description"></small>
        </div>

        <div class="col-md-6 mb-3">
            <label>Trạng thái</label>
            <div id="formRoleStatus"></div>
            <small class="text-danger field-error" data-field="is_active"></small>
        </div>
    </div>
</form>
