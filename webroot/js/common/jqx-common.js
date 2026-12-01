/**
 * ============================================================
 * JQX COMMON
 * Dùng chung các control jqxWidgets cho hệ thống
 * ============================================================
 */

const JqxCommon = {
    theme: 'metro',
    credits: '44CE8878-FCD1-4EC7-9249-BA0F153A5DE8',

    /**
     * ============================================================
     * KHỞI TẠO CONTROLS
     * ============================================================
     */

    // Dropdown / MultiDropdown
    initDropdown(selector, data = [], options = {}) {
        $(selector).jqxDropDownList({
            theme: this.theme,
            width: '100%',
            height: 34,
            source: data,
            displayMember: 'name',
            valueMember: 'id',
            placeHolder: 'Chọn dữ liệu',
            autoDropDownHeight: false,
            checkboxes: false,
            popupZIndex: 9999999999,
            ...options
        });
    },

    // DateTimeInput
    initDate(selector, options = {}) {
        $(selector).jqxDateTimeInput({
            theme: this.theme,
            width: '100%',
            height: 34,
            formatString: 'dd/MM/yyyy',
            culture: 'vi-VN',
            value: null,
            allowNullDate: true,
            popupZIndex: 9999999999,
            ...options
        });
    },

    // Checkbox
    initCheckbox(selector, options = {}) {
        $(selector).jqxCheckBox({
            theme: this.theme,
            width: '100%',
            height: 25,
            checked: false,
            ...options
        });
    },

    /**
     * ============================================================
     * DROPDOWN
     * ============================================================
     */

    // Lấy giá trị Dropdown
    getDropdown(selector) {
        const item = $(selector).jqxDropDownList('getSelectedItem');
        return item ? item.value : null;
    },

    // Gán giá trị Dropdown
    setDropdown(selector, value) {
        const $dropdown = $(selector);

        if (value === null || value === undefined || value === '') {
            $dropdown.jqxDropDownList('clearSelection');
            return;
        }

        const items = $dropdown.jqxDropDownList('getItems') || [];
        const item = items.find(item => String(item.value) === String(value));

        if (item) {
            $dropdown.jqxDropDownList('selectItem', item);
        } else {
            $dropdown.jqxDropDownList('clearSelection');
        }
    },

    /**
     * ============================================================
     * MULTI DROPDOWN
     * ============================================================
     */

    // Lấy danh sách giá trị đã chọn
    getMultiDropdown(selector) {
        const items = $(selector).jqxDropDownList('getCheckedItems') || [];
        return items.map(item => item.value);
    },

    // Gán danh sách giá trị
    setMultiDropdown(selector, values = []) {
        const $dropdown = $(selector);
        const selectedValues = new Set(Array.isArray(values) ? values.map(String) : []);

        $dropdown.jqxDropDownList('uncheckAll');

        const items = $dropdown.jqxDropDownList('getItems') || [];

        items.forEach(item => {
            if (selectedValues.has(String(item.value))) {
                $dropdown.jqxDropDownList('checkItem', item);
            }
        });
    },

    /**
     * ============================================================
     * DATETIME INPUT
     * ============================================================
     */

    // Lấy ngày, mặc định trả về YYYY-MM-DD
    getDate(selector, format = 'YYYY-MM-DD') {
        const date = $(selector).jqxDateTimeInput('getDate');
        return date instanceof Date && !isNaN(date.getTime()) ? moment(date).format(format) : null;
    },

    // Gán ngày, hỗ trợ nhiều định dạng
    setDate(selector, value, format = 'YYYY-MM-DD') {
        if (value === null || value === undefined || value === '') {
            $(selector).jqxDateTimeInput('setDate', null);
            return;
        }

        const date = value instanceof Date
            ? moment(value)
            : moment(value, [format, 'YYYY-MM-DD', 'YYYY-MM-DD HH:mm:ss', 'DD/MM/YYYY', 'DD/MM/YYYY HH:mm:ss'], true);

        $(selector).jqxDateTimeInput('setDate', date.isValid() ? date.toDate() : null);
    },

    /**
     * ============================================================
     * CHECKBOX
     * ============================================================
     */

    // Lấy trạng thái Checkbox
    getCheckbox(selector) {
        return $(selector).jqxCheckBox('checked') === true;
    },

    // Gán trạng thái Checkbox
    setCheckbox(selector, value) {
        const checked = value === true || value === 1 || value === '1' || value === 'true';
        $(selector).jqxCheckBox({ checked });
    },

    /**
     * ============================================================
     * CLEAR CONTROL
     * ============================================================
     */

    clear(selector, type = 'input') {
        switch (type) {
            case 'dropdown':
                this.setDropdown(selector, null);
                break;

            case 'multidropdown':
                this.setMultiDropdown(selector, []);
                break;

            case 'date':
                this.setDate(selector, null);
                break;

            case 'checkbox':
                this.setCheckbox(selector, false);
                break;

            default:
                $(selector).val('');
                break;
        }
    },

    /**
     * ============================================================
     * FORM - GET DATA (legacy; module mới dùng FormCommon)
     * ============================================================
     */

    getFormData(fields) {
        const data = {};

        Object.entries(fields).forEach(([name, config]) => {
            const selector = config.selector;
            const type = config.type || 'input';

            switch (type) {
                case 'dropdown':
                    data[name] = this.getDropdown(selector);
                    break;

                case 'multidropdown':
                    data[name] = this.getMultiDropdown(selector);
                    break;

                case 'date':
                    data[name] = this.getDate(selector, config.format || 'YYYY-MM-DD');
                    break;

                case 'checkbox':
                    data[name] = this.getCheckbox(selector);
                    break;

                default:
                    data[name] = $(selector).val();
                    break;
            }
        });

        return data;
    },

    /**
     * ============================================================
     * FORM - SET DATA
     * ============================================================
     */

    setFormData(fields, data = {}) {
        Object.entries(fields).forEach(([name, config]) => {
            const selector = config.selector;
            const type = config.type || 'input';
            const value = data[name] ?? null;

            switch (type) {
                case 'dropdown':
                    this.setDropdown(selector, value);
                    break;

                case 'multidropdown':
                    this.setMultiDropdown(selector, value || []);
                    break;

                case 'date':
                    this.setDate(selector, value, config.format || 'YYYY-MM-DD');
                    break;

                case 'checkbox':
                    this.setCheckbox(selector, value);
                    break;

                default:
                    $(selector).val(value ?? '');
                    break;
            }
        });
    },

    /**
     * ============================================================
     * FORM - RESET
     * ============================================================
     */

    resetForm(fields) {
        Object.values(fields).forEach(config => {
            this.clear(config.selector, config.type || 'input');
        });
    }
};

// Khai báo license đúng một lần tại đây, sau khi đã nạp jqxWidgets.
$.jqx.credits = JqxCommon.credits;
