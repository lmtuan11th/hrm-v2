<div class="card mb-3">
    <div class="card-block">
        <form id="formSearchUsers" autocomplete="off">
            <div class="row align-items-end">
                <div class="col-md-3 mb-2">
                    <label class="form-label">Tên đăng nhập</label>
                    <input type="text" id="txtSearchUsername" name="username" class="form-control form-control-sm" placeholder="Nhập tên đăng nhập">
                </div>

                <div class="col-md-3 mb-2">
                    <label class="form-label">Họ tên</label>
                    <input type="text" id="txtSearchFullName" name="full_name" class="form-control form-control-sm" placeholder="Nhập họ tên">
                </div>

                <div class="col-md-2 mb-2">
                    <label class="form-label">Trạng thái</label>
                    <select id="filterUserStatus" name="is_active" class="form-control form-control-sm">
                        <option value="">Tất cả</option>
                        <option value="1">Hoạt động</option>
                        <option value="0">Đã khóa</option>
                    </select>
                </div>

                <div class="col-md-2 mb-2">
                    <label class="form-label">Vai trò</label>
                    <div id="filterUserRole" data-field="role_id" data-control="jqx-dropdown"></div>
                </div>

                <div class="col-md-2 mb-2">
                    <button type="submit" id="btnSearchUser" class="btn btn-primary btn-sm">
                        <i class="feather icon-search"></i> Tìm kiếm
                    </button>
                    <button type="button" id="btnResetUser" data-action="reset-search" class="btn btn-secondary btn-sm" title="Xóa bộ lọc">
                        <i class="feather icon-refresh-cw"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
