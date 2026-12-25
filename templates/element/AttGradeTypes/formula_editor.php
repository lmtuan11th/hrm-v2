<section id="attendanceFormulaEditor" class="col-12 mb-3" aria-labelledby="formulaTitle" hidden>
    <div class="border rounded p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 id="formulaTitle" class="mb-0"></h6>
            <button type="button" class="crud-btn crud-btn-outline" data-formula="close">Đóng hướng dẫn</button>
        </div>
        <p class="my-2" data-formula="description"></p>
        <p class="text-muted mb-3" data-formula="scope"></p>
        <div class="d-flex flex-wrap gap-2 mb-2">
            <button type="button" class="crud-btn crud-btn-primary" data-formula="validate">Kiểm tra công thức</button>
            <button type="button" class="crud-btn crud-btn-outline" data-formula="test" hidden>Tính thử</button>
        </div>
        <div data-formula="status" role="status" aria-live="polite"></div>
        <div data-formula="inputs" class="row mt-2"></div>
        <div data-formula="result" class="fw-bold mb-3" role="status"></div>
        <h6>Biến</h6>
        <div class="d-flex flex-wrap gap-2 mb-2">
            <input type="search" class="crud-input flex-fill w-auto" data-formula="search"
                   placeholder="Tìm biến…" aria-label="Tìm biến">
            <button type="button" class="crud-btn crud-btn-outline" data-formula="insert">Chèn biến</button>
            <button type="button" class="crud-btn crud-btn-outline" data-formula="copy">Sao chép tên biến</button>
        </div>
        <div id="attendanceFormulaVariables"></div>
        <div data-formula="functions" class="mt-3">
            <h6>Hàm</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Hàm</th><th>Cú pháp</th><th>Ý nghĩa</th><th>Ví dụ</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <h6 class="mt-3">Công thức mẫu</h6>
        <div data-formula="samples"></div>
    </div>
</section>
