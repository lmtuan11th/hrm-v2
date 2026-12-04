
const AttendanceConfigurationFields = (() => {
    'use strict';

    const empty = '__clear_attendance_configuration__';
    const render = (index, label) => $('<span>').text(label).prop('outerHTML');

    function init(container) {
        $(container).find('[data-att-option]').each(function () {
            JqxCommon.initDropdown(this, [], {
                placeHolder: this.dataset.placeholder, height: 38,
                renderer: render, selectionRenderer: (element, index, label) => render(index, label)
            });
            $(this).on('select', event => {
                if (event.args?.item?.value === empty) {
                    queueMicrotask(() => JqxCommon.setDropdown(this, null));
                }
            });
        });
        $(container).find('[data-control="jqx-date"]').each(function () {
            const dateTime = this.dataset.format === 'datetime';
            JqxCommon.initDate(this, {
                height: 38,
                formatString: dateTime ? 'dd/MM/yyyy HH:mm:ss' : 'dd/MM/yyyy',
                showTimeButton: dateTime,
                showDeleteButton: true
            });
            $(this).find('input').attr({
                'aria-labelledby': this.getAttribute('aria-labelledby'),
                'aria-describedby': this.getAttribute('aria-describedby')
            });
        });
    }

    function options(container, catalogs = {}, record = {}, disabled = false) {
        $(container).find('[data-att-option]').each(function () {
            const { source, choices, field, placeholder } = this.dataset;
            const rows = source
                ? (catalogs[source] ?? []).map(row => ({ id: row.id, name: row.name || row.code || 'Bản ghi #' + row.id }))
                : Object.entries(JSON.parse(choices)).map(([id, name]) => ({ id, name }));
            const value = record[field];
            if (value != null && value !== '' && !rows.some(row => String(row.id) === String(typeof value === 'boolean' ? Number(value) : value))) {
                const label = record.stored_labels?.[field] || (field === 'att_grade_type_id' ? record.grade_name : null);
                rows.unshift({ id: value, name: label ? label + ' (đã lưu)' : 'Giá trị lịch sử đã lưu' });
            }
            $(this).jqxDropDownList({
                disabled,
                source: [{ id: empty, name: placeholder }, ...rows]
            });
        });
    }

    function bind(form, catalogs, record, disabled) {
        const $form = $(form);
        $form.find('input[name], textarea').prop('disabled', disabled);
        $form.find('[data-control="jqx-date"]').each(function () {
            $(this).jqxDateTimeInput({ disabled, showDeleteButton: !disabled });
        });
        options(form, catalogs, record, disabled);
        const data = { ...record };
        $form.find('[data-att-option="boolean"]').each(function () {
            const field = this.dataset.field;
            if (typeof data[field] === 'boolean') data[field] = Number(data[field]);
        });
        $form.find('[data-shift-time]').each(function () {
            if (typeof data[this.name] === 'string' && data[this.name].length > 8) {
                data[this.name] = data[this.name].slice(11, 19);
            }
        });
        FormCommon.clear(form);
        FormCommon.setData(form, data);
    }

    function errors(form, errors = {}) {
        let first;
        $(form).find('[data-field-error]').each(function () {
            const entry = errors[this.dataset.fieldError];
            const message = typeof entry === 'string' ? entry : Object.values(entry ?? {}).join(' ');
            const controls = $(this).closest('.crud-field').find('input, textarea, [data-control]');
            $(this).text(message).prop('hidden', !message);
            controls.attr('aria-invalid', message ? 'true' : null);
            if (message && !first) first = controls.filter(':visible').first();
        });
        first?.trigger('focus');
    }

    return { init, options, bind, errors };
})();
