<div class="row" id="formUser">
    <div class="col-md-6 mb-3">
        <label class="form-label">Tên đăng nhập <span class="text-danger">*</span></label>
        <input type="text" id="formUserUsername" name="username" class="form-control form-control-sm" maxlength="100">
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Họ tên <span class="text-danger">*</span></label>
        <input type="text" id="formUserFullName" name="full_name" class="form-control form-control-sm" maxlength="255">
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Email</label>
        <input type="email" id="formUserEmail" name="email" class="form-control form-control-sm" maxlength="255">
    </div>

    <div class="col-md-12 mb-3">
        <label class="form-label">Vai trò <span class="text-danger">*</span></label>
        <div id="formUserRoles" data-field="role_ids" data-control="jqx-multi-dropdown"></div>
        <small class="text-muted">Có thể chọn nhiều vai trò.</small>
    </div>

    <div class="col-md-12 mb-3" id="divUserPassword">
        <label class="form-label">Mật khẩu <span class="text-danger">*</span></label>
        <input type="password" id="formUserPassword" name="password" class="form-control form-control-sm" autocomplete="new-password">
        <small class="text-muted">Tối thiểu 12 ký tự. Chỉ nhập khi tạo tài khoản.</small>
    </div>
</div>
