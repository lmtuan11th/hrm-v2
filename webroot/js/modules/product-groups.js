(() => {
    'use strict';

    $(function () {
        PayrollCatalogUI.init('ProductGroups');
        const { api, permissions } = JSON.parse($('#ProductGroupsConfig').text());
        const modal = $('#groupMembers');
        const form = $('#groupMemberForm');
        const save = modal.find('[data-save]');
        let group;
        let token;
        let pending = false;
        const sources = { Manual: 'Nhập tay', AddNew: 'Thêm thành viên', Machine: 'Tự động' };
        const fields = [
            ['employee_code', 'Mã nhân viên'], ['employee_name', 'Họ tên'], ['paid_days', 'Công hưởng lương'],
            ['rate', 'Hệ số cá nhân'], ['kpi', 'Điểm KPI'], ['conversed_work_hours', 'Công quy đổi'],
            ['amount_salary', 'Nhận từ quỹ 1'], ['amount_salary2', 'Nhận từ quỹ 2'], ['status', 'Nguồn dữ liệu']
        ];
        if (form.length) {
            EmployeeLookup.init(form.find('[data-employee-lookup]'), () => {
                const url = new URL(api.employeeLookup, location.href);
                url.searchParams.set('payroll_month', group.month_year.slice(0, 10));
                return url.href;
            }, 'ProductGroups');
        }

        function render(data) {
            group = data.group;
            token = data.token;
            save.prop('disabled', !token);
            const notes = ['Nhóm ' + group.code, 'Quỹ lương thưởng 1 ' + group.salary_budget,
                'Quỹ lương thưởng 2 ' + (group.salary_budget2 ?? '—'),
                data.members.length + ' thành viên'];
            if (data.total) notes.push('Tổng công quy đổi ' + data.total);
            for (const [key, fund] of Object.entries(data.funds || {})) {
                if (!fund) continue;
                notes.push('Quỹ ' + key + ' đã phân bổ ' + fund.total + ', chênh lệch ' + fund.balance);
                for (const [employee, amount] of Object.entries(fund.adjustments)) {
                    notes.push('Điều chỉnh làm tròn #' + employee + ' ' + amount);
                }
            }
            modal.find('[data-funds]').text([...notes, ...(data.warnings || [])].join(' · '));
            const grid = $('#memberGrid');
            const source = new $.jqx.dataAdapter({
                datatype: 'array', localdata: data.members, id: 'employee_id',
                datafields: [...fields.map(([name]) => ({ name, type: 'string' })), { name: 'employee_id', type: 'number' }]
            });
            if (grid.hasClass('jqx-grid')) {
                grid.jqxGrid({ source });
                return;
            }
            const columns = fields.map(([datafield, text]) => ({
                datafield, text, width: 140,
                cellsrenderer(row, key, value) {
                    const label = key === 'status' ? sources[value] ?? value : value;
                    return GridCommon.textCell(row, key, label ?? '—');
                }
            }));
            if (permissions.edit) {
                columns.unshift({
                    text: 'Thao tác', datafield: 'actions', pinned: true, width: 85, sortable: false,
                    cellsrenderer(row) {
                        const item = grid.jqxGrid('getrowdata', row);
                        return CrudUI.actionButtons(item?.employee_id, { delete: item?.status !== 'Manual' });
                    }
                });
            }
            grid.jqxGrid({ width: '100%', height: 300, theme: JqxCommon.theme, source, columns,
                pageable: true, pagesize: 10, columnsresize: true, sortable: true });
        }

        async function request(action, body = {}) {
            if (pending) return;
            pending = true;
            save.prop('disabled', true);
            try {
                const payload = { product_group_id: group.id, ...body };
                const { data } = await axios.post(api[action], payload);
                if (action === 'preview') {
                    render(data.data);
                } else {
                    const result = await axios.get(api.detail + '/' + group.id);
                    render(result.data.data);
                    $('#formSearchProductGroups').trigger('submit');
                    if (data.data.warnings?.length) showWarning(data.data.warnings.join(' · '));
                    else showSuccess(action === 'calculate' ? 'Đã lưu phân bổ lương thưởng nhóm.' : 'Đã cập nhật thành viên.');
                }
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể xử lý phân bổ lương thưởng nhóm.');
            } finally {
                pending = false;
            }
        }

        $('#gridProductGroups').on('click', '[data-members]', async function () {
            try {
                const { data } = await axios.get(api.detail + '/' + this.dataset.members);
                group = data.data.group;
                FormCommon.clear(form);
                modal.one('shown.bs.modal', () => render(data.data));
                modal.modal('show');
            } catch (error) {
                showError(error.response?.data?.message || 'Không thể tải thành viên.');
            }
        });
        form.on('submit', event => {
            event.preventDefault();
            request('member', FormCommon.getData(form));
        });
        modal.on('click', '[data-populate]', () => request('populate'));
        modal.on('click', '[data-preview]', () => request('preview'));
        modal.on('click', '[data-crud-action=delete]', async function () {
            if (await CrudCommon.confirmDelete()) request('removeMember', { employee_id: this.dataset.id });
        });
        save.on('click', async () => {
            if (token && await CrudCommon.confirmAction('Lưu phân bổ lương thưởng cho toàn nhóm?')) {
                request('calculate', { token });
            }
        });
    });
})();
