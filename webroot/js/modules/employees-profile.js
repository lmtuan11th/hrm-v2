(() => {
    'use strict';

    const form = '#employeeProfileForm';
    const saveButton = '#saveEmployee';
    const tree = '#Employee-org_structure_id';
    const noOption = { id: '__no_employee_profile_option__', name: 'Không chọn' };
    const addressLevels = ['country', 'province', 'district', 'ward'];
    const addressGroups = ['permanent', 'temporary'];
    const deferred = new Set(['districts', 'wards']);
    const localLinks = [
        ['position_id', 'job_title_id', 'job_titles'],
        ['graduation_id', 'education_id', 'educations']
    ];
    const requests = { permanent: 0, temporary: 0 };
    const pendingAddresses = new Set();
    const childRequests = new Map();
    const savedTimes = new Map();
    let config;
    let catalogs;
    let initial;
    let binding = false;
    let saving = false;
    let leavingAfterSave = false;

    $(async function () {
        config = JSON.parse($('#employeeProfileConfig').text());
        initControls();
        try {
            const types = [...new Set([
                'org_structures',
                ...$(form).find('[data-option-type]').map(function () {
                    return this.dataset.optionType;
                }).get()
            ])].filter(type => !deferred.has(type));
            const [options, record] = await Promise.all([
                getData(config.options, { types: types.join(',') }),
                config.view ? getData(config.view) : Promise.resolve({})
            ]);
            catalogs = options;
            await bindProfile(record);

            $(form).prop('hidden', false);
            $('#employeeProfileStatus').prop('hidden', true);
            updateSummary();
            if (config.mode === 'view') showReadOnlyValues();
            initTabStrip();
            enableActions();
            if (config.mode !== 'view') {
                initial = readForm();
                updateSaveState();
            }
        } catch (error) {
            const message = error.response?.data?.message || error.message || 'Không thể tải hồ sơ.';
            $('#employeeProfileStatus').text(message);
            showError(message);
        }
    });

    function selector(field) {
        return '#Employee-' + field;
    }

    function initControls() {
        $(form).find('[data-control="jqx-dropdown"]').each(function () {
            JqxCommon.initDropdown(this, [], {
                height: 34,
                placeHolder: this.dataset.placeholder
            });
        });
        $(form).find('[data-control="jqx-date"]').each(function () {
            JqxCommon.initDate(this, {
                height: 34, showDeleteButton: config.mode !== 'view', disabled: config.mode === 'view'
            });
            const input = $(this).find('input');
            const inputId = this.id + '-input';
            input.attr({ id: inputId, 'aria-labelledby': this.id + '-label', 'aria-describedby': this.id + '-error' });
            $('#' + this.id + '-label').attr('for', inputId);
            $(this).find('.jqx-datetimeinput-delete-button').attr('title', 'Xóa ngày');
        });
        TreeDropdownSingle.init(tree, {
            treeSelector: tree + '-tree',
            searchSelector: tree + '-search',
            clearSelector: tree + '-clear',
            statusSelector: tree + '-status',
            expandSelector: tree + '-expand',
            collapseSelector: tree + '-collapse',
            height: 34,
            treeHeight: 215,
            placeholder: '-- Chọn đơn vị --'
        });
    }

    async function getData(url, params = {}) {
        const { data: response } = await axios.get(url, { params });
        if (!response?.success) {
            throw new Error(response?.message || 'Không thể tải dữ liệu hồ sơ.');
        }
        return response.data;
    }

    function setOptions(field, options, savedId = null, savedOption = null) {
        const rows = [noOption, ...options];
        const target = selector(field);
        // Enum codes include zero and must match an option exactly, even on legacy VARCHAR rows.
        if (field === 'marital_status') {
            $(target).jqxDropDownList({ source: rows });
            JqxCommon.setDropdown(target, savedId);
            return;
        }
        const numeric = Number(savedId);
        if (numeric > 0 && !options.some(option => option.id === numeric)) {
            const label = savedOption?.name || 'ID ' + numeric;
            rows.push({ id: numeric, name: label + ' (giá trị cũ)' });
        }
        $(target).jqxDropDownList({ source: rows });
        JqxCommon.setDropdown(target, numeric > 0 ? numeric : null);
    }

    function setDependent(field, options, parentId, savedId = null, savedOption = null) {
        setOptions(field, options, savedId, savedOption);
        $(selector(field)).jqxDropDownList({ disabled: config.mode === 'view' || !Number(parentId) });
    }

    function relatedOptions(type, parent) {
        return (catalogs[type] ?? []).filter(option => option.parent_id === Number(parent));
    }

    function selectedId(field) {
        return Number(JqxCommon.getDropdown(selector(field))) || null;
    }

    function getChildren(level, parent) {
        if (!parent) return Promise.resolve([]);
        if (level === 'province') return Promise.resolve(relatedOptions('provinces', parent));
        const type = level === 'district' ? 'districts' : 'wards';
        const key = type + ':' + parent;
        if (!childRequests.has(key)) {
            const request = getData(config.options, { type, parent_id: parent }).catch(error => {
                childRequests.delete(key);
                throw error;
            });
            childRequests.set(key, request);
        }
        return childRequests.get(key);
    }

    async function bindAddress(group, record) {
        let parent = null;
        for (const level of addressLevels) {
            const field = group + '_' + level + '_id';
            const rows = level === 'country' ? catalogs.countries : await getChildren(level, parent);
            const historic = record.address_options?.[field];
            if (level === 'country') {
                setOptions(field, rows, record[field], historic);
            } else {
                setDependent(field, rows, parent, record[field], historic);
            }
            parent = Number(record[field]) || null;
        }
    }

    async function bindProfile(record) {
        binding = true;
        try {
            const data = { ...record };
            $(form).find('[data-control="jqx-date"]').each(function () {
                const field = this.dataset.field;
                const time = /^\d{4}-\d{2}-\d{2} (\d{2}:\d{2}:\d{2})$/.exec(data[field])?.[1];
                if (time) savedTimes.set(field, time);
            });
            for (const field of ['is_black_list', 'is_handover', 'socical_ins_no_join']) {
                if (data[field] != null) data[field] = String(Number(data[field]));
            }
            const gender = $(selector('gender'));
            if (data.gender && !gender.find('option').toArray().some(option => option.value === data.gender)) {
                gender.append($('<option>').val(data.gender).text(data.gender + ' (giá trị cũ)'));
            }

            const orgOptions = [...catalogs.org_structures];
            const orgId = Number(data.org_structure_id);
            if (orgId > 0 && !orgOptions.some(option => option.id === orgId)) {
                orgOptions.push({ id: orgId, name: 'ID ' + orgId + ' (liên kết cũ)', parent_id: null, disabled: true });
            }
            TreeDropdownSingle.setData(tree, orgOptions);
            TreeDropdownSingle.setValue(tree, orgId);

            $(form).find('[data-option-type]').each(function () {
                const field = this.dataset.field;
                if (/^(permanent|temporary)_.+_id$/.test(field) || localLinks.some(([, child]) => child === field)) {
                    return;
                }
                setOptions(field, catalogs[this.dataset.optionType] ?? [], record[field]);
            });
            for (const [parent, child, type] of localLinks) {
                const id = Number(record[parent]) || null;
                setDependent(child, relatedOptions(type, id), id, record[child]);
            }
            await Promise.all(addressGroups.map(group => bindAddress(group, record)));

            // Catalog and tree values were bound after their sources loaded.
            const fields = Object.fromEntries(Object.entries(data).filter(([field]) =>
                $(selector(field)).is('input, textarea, select, [data-control="jqx-date"]')
            ));
            FormCommon.setData(form, fields);
            if (config.mode === 'view') {
                $(form).find('input[name], textarea[name], select[name]').prop('disabled', true);
                $(form).find('[data-control="jqx-dropdown"]').jqxDropDownList({ disabled: true });
                TreeDropdownSingle.setDisabled(tree, true);
            }
        } finally {
            binding = false;
        }
    }

    async function addressChanged(group, level) {
        if (binding) return;

        const version = ++requests[group];
        const parentId = selectedId(group + '_' + level + '_id');
        const descendants = addressLevels.slice(addressLevels.indexOf(level) + 1);
        binding = true;
        try {
            for (const child of descendants) {
                setDependent(group + '_' + child + '_id', [], null);
            }
        } finally {
            binding = false;
        }

        if (!parentId || descendants.length === 0) {
            pendingAddresses.delete(group);
            updateSaveState();
            return;
        }

        pendingAddresses.add(group);
        updateSaveState();
        try {
            const next = descendants[0];
            const rows = await getChildren(next, parentId);
            if (requests[group] !== version) return;

            binding = true;
            try {
                setDependent(group + '_' + next + '_id', rows, parentId);
            } finally {
                binding = false;
            }
        } catch (error) {
            if (requests[group] === version) {
                showError(error.response?.data?.message || error.message || 'Không thể tải địa chỉ.');
            }
        } finally {
            if (requests[group] === version) {
                pendingAddresses.delete(group);
                updateSaveState();
            }
        }
    }

    function readForm() {
        const data = FormCommon.getData(form);
        // A disabled descendant is excluded by FormCommon. Include its explicit reset
        // so a changed parent cannot leave the previously stored child attached.
        const dependents = localLinks.map(([, child]) => child);
        for (const group of addressGroups) {
            dependents.push(...addressLevels.slice(1).map(level => group + '_' + level + '_id'));
        }
        for (const field of dependents) {
            data[field] ??= JqxCommon.getDropdown(selector(field)) ?? '';
        }
        $(form).find('[data-option-type]').each(function () {
            const field = this.dataset.field;
            if (data[field] === noOption.id) data[field] = '';
        });
        if (data.marital_status != null && data.marital_status !== '') {
            data.marital_status = Number(data.marital_status);
        }
        return data;
    }

    function setErrors(errors = {}) {
        let first;
        $(form).find('[data-employee-error]').each(function () {
            const error = errors[this.dataset.employeeError];
            const message = typeof error === 'string' ? error : Object.values(error ?? {}).join(' ');
            $(this).text(message).prop('hidden', !message);
            const field = $(selector(this.dataset.employeeError));
            field.attr('aria-invalid', message ? 'true' : null);
            field.find('input').attr('aria-invalid', message ? 'true' : null);
            if (message && !first) first = field;
        });
        if (first?.length) {
            const tab = first.closest('[role="tabpanel"]').attr('id');
            $(form).find('[data-bs-target="#' + tab + '"]').tab('show');
            const input = first.is('[data-control="jqx-date"]') ? first.find('input') : first;
            input.trigger('focus');
        }
    }

    function updateSaveState() {
        $(saveButton).prop('disabled', saving || pendingAddresses.size > 0 || !initial);
        $(form).attr('aria-busy', String(saving || pendingAddresses.size > 0));
    }

    async function save() {
        if (!initial || saving || pendingAddresses.size) return;

        const values = readForm();
        const creating = config.mode === 'add';
        const payload = Object.fromEntries(Object.entries(values).filter(([field, value]) =>
            creating ? (value !== '' && value !== null) : value !== initial[field]
        ));
        if (!creating && Object.keys(payload).length === 0) {
            showWarning('Không có thay đổi cần lưu.');
            return;
        }
        for (const [field, time] of savedTimes) {
            if (payload[field]) payload[field] += ' ' + time;
        }

        setErrors();
        const saved = await CrudCommon.withButton(saveButton, async () => {
            saving = true;
            $(form).attr('aria-busy', 'true');
            $(saveButton).text('Đang lưu…');
            try {
                const { data: response } = creating
                    ? await axios.post(config.save, payload)
                    : await axios.put(config.save, payload);
                if (!response?.success) {
                    setErrors(response?.errors);
                    showError(response?.message || 'Không thể lưu hồ sơ.');
                    return false;
                }
                showSuccess(response.message || 'Đã lưu hồ sơ.');
                return true;
            } catch (error) {
                const response = error.response?.data;
                setErrors(response?.errors);
                showError(response?.message || 'Không thể lưu hồ sơ.');
                return false;
            } finally {
                saving = false;
                $(saveButton).text('Lưu hồ sơ');
            }
        });
        if (saved) {
            leavingAfterSave = true;
            window.location.assign(config.index);
        } else {
            updateSaveState();
        }
    }

    function displayValue(field) {
        const control = $(selector(field));
        if (control.is('[data-control="jqx-date"]')) return JqxCommon.getDate(control, 'DD/MM/YYYY');
        if (control.is('[data-control="jqx-dropdown"]')) {
            const item = control.jqxDropDownList('getSelectedItem');
            return item?.value === noOption.id ? '' : item?.label;
        }
        if (control.is('[data-control="tree-dropdown"]')) {
            return TreeDropdownSingle.getValue(tree) ? control.find('.tree-dropdown-selected').text() : '';
        }
        if (control.is('select')) return control.val() ? control.find('option:selected').text() : '';
        return control.val();
    }

    function showReadOnlyValues() {
        $(form).find('[data-employee-error]').each(function () {
            const field = this.dataset.employeeError;
            const value = displayValue(field);
            const text = $('<div class="employee-value">').text(value || '—');
            if (!value) text.addClass('employee-value-empty');
            $(selector(field)).prop('hidden', true).after(text);
        });
    }

    function initTabStrip() {
        const tabs = $(form).find('.employee-profile-tabs')[0];
        const buttons = $(form).find('[data-scroll-tabs]');
        const refresh = () => {
            const overflow = tabs.scrollWidth > tabs.clientWidth + 1;
            buttons.prop('hidden', !overflow);
            buttons.first().prop('disabled', tabs.scrollLeft <= 1);
            buttons.last().prop('disabled', tabs.scrollLeft + tabs.clientWidth >= tabs.scrollWidth - 1);
        };
        buttons.on('click', function () {
            tabs.scrollBy({ left: Number(this.dataset.scrollTabs) * tabs.clientWidth * 0.75, behavior: 'smooth' });
        });
        $(tabs).on('scroll', refresh).on('shown.bs.tab', event => {
            const tab = event.target;
            const left = tab.offsetLeft - tabs.scrollLeft;
            if (left < 0) tabs.scrollLeft += left;
            if (left + tab.offsetWidth > tabs.clientWidth) {
                tabs.scrollLeft += left + tab.offsetWidth - tabs.clientWidth;
            }
        });
        new ResizeObserver(refresh).observe(tabs);
        refresh();
    }

    function summaryValue(id, value) {
        $('#' + id).text(value || '').prop('hidden', !value);
    }

    function updateSummary() {
        const employee = key => $(selector(key)).val();
        summaryValue('employeeSummaryName', employee('employee_name') || 'Nhân viên mới');
        summaryValue('employeeSummaryCode', employee('code'));
        summaryValue('employeeSummaryOrg', displayValue('org_structure_id'));
        summaryValue('employeeSummaryJob', displayValue('job_title_id'));
        summaryValue('employeeSummaryPosition', displayValue('position_id'));
        summaryValue('employeeSummaryStatus', employee('status'));
        $('#employeeSummaryStatus').attr('data-status', employee('status'));
        $('#employeeSummaryDate').text(displayValue('date_employment') || '—');
        $('#employeeSummaryType').text(displayValue('employee_type_id') || '—');
        $('#employeeSummaryLocation').text(displayValue('location_id') || '—');
        $('#employeeSummaryManager').text(displayValue('direct_supervisor_id') || '—');

        const picture = String(employee('picture') ?? '').replace(/^\//, '');
        const image = $('#employeeAvatar');
        const placeholder = $('#employeeAvatarPlaceholder');
        if (/^(?:img|uploads)\/[a-z\d/_-]+\.(?:jpe?g|png|webp|gif)$/i.test(picture)) {
            const url = (config.webroot || '/') + picture;
            if (image.attr('src') !== url) {
                image.off('.employeeAvatar')
                    .one('load.employeeAvatar', () => {
                        image.prop('hidden', false);
                        placeholder.prop('hidden', true);
                    })
                    .one('error.employeeAvatar', () => {
                        image.prop('hidden', true);
                        placeholder.prop('hidden', false);
                    })
                    .attr('src', url);
            }
        } else {
            image.removeAttr('src').prop('hidden', true);
            placeholder.prop('hidden', false);
        }
    }

    function enableActions() {
        $(form).on('shown.bs.tab', () => TreeDropdownSingle.refresh(tree));
        if (config.mode === 'view') return;

        $(form).on('input change', 'input[name], select[name], [data-option-type]', updateSummary);
        $(tree + '-tree').on('select.employee', updateSummary);
        $(tree + '-clear').on('click.employee', updateSummary);
        $(selector('date_employment')).on('valueChanged.employee', updateSummary);
        for (const [parent, child, type] of localLinks) {
            $(selector(parent)).on('change.employee', () => {
                const id = selectedId(parent);
                setDependent(child, relatedOptions(type, id), id);
            });
        }
        for (const group of addressGroups) {
            for (const level of addressLevels.slice(0, -1)) {
                $(selector(group + '_' + level + '_id')).on('change.employee', () => addressChanged(group, level));
            }
        }
        $(form).on('submit.employee', event => {
            event.preventDefault();
            save();
        });
        window.addEventListener('beforeunload', event => {
            if (!leavingAfterSave && initial && Object.entries(readForm()).some(([field, value]) => value !== initial[field])) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }
})();
