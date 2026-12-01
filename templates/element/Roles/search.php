<div class="card mb-3">
    <div class="card-block">
        <div class="row align-items-end">
            <div class="col-md-3 mb-2">
                <label>Mã vai trò</label>
                <input type="text" id="txtSearchRoleCode" class="form-control form-control-sm" placeholder="Nhập mã vai trò">
            </div>

            <div class="col-md-3 mb-2">
                <label>Tên vai trò</label>
                <input type="text" id="txtSearchRoleName" class="form-control form-control-sm" placeholder="Nhập tên vai trò">
            </div>

            <div class="col-md-3 mb-2">
                <label>Trạng thái</label>
                <div id="filterRoleStatus"></div>
            </div>

            <div class="col-md-3 mb-2">
                <button type="button" id="btnSearchRole" class="btn btn-primary btn-sm">
                    <i class="feather icon-search"></i> Tìm kiếm
                </button>
                <button type="button" id="btnResetRole" class="btn btn-secondary btn-sm" title="Làm mới">
                    <i class="feather icon-refresh-cw"></i>
                </button>
            </div>
        </div>
    </div>
</div>
