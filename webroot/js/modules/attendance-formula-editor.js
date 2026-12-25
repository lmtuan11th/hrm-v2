const AttendanceFormulaEditor = (() => {
    'use strict';

    return function (form, api, available) {
        const $panel = $('#attendanceFormulaEditor');
        const $grid = $('#attendanceFormulaVariables');
        const element = name => $panel.find('[data-formula="' + name + '"]');
        const $inputs = element('inputs');
        const $fields = $(form).find('textarea[name]').not('[name="description"]');
        const $daily = $fields.filter('[name="paid_work_day_formula"]');
        let metadata;
        let group;
        let field;
        let generation = 0;
        let selected;
        let gridReady = false;

        function clearTrial() {
            generation++;
            element('status').empty();
            element('result').empty();
            $inputs.empty();
            element('test').prop('hidden', true);
        }

        function close() {
            clearTrial();
            field = null;
            $panel.prop('hidden', true);
            $(form).find('[data-formula-help]').attr('aria-expanded', 'false');
        }

        function reset() {
            close();
            $daily.prop('disabled', !available || $daily.prop('disabled'));
        }

        function insert(value) {
            if (!field || field.disabled || !value) return;
            const start = field.selectionStart;
            const end = field.selectionEnd;
            if (field.value.length - (end - start) + value.length > field.maxLength) {
                showWarning('Công thức vượt quá ' + field.maxLength + ' ký tự.');
                return;
            }
            field.setRangeText(value, start, end, 'end');
            $(field).trigger('input').trigger('focus');
        }

        function showVariables() {
            const keyword = element('search').val().trim().toLocaleLowerCase('vi');
            const rows = group.variables.filter(variable =>
                Object.values(variable).some(value => String(value).toLocaleLowerCase('vi').includes(keyword))
            );
            const source = new $.jqx.dataAdapter({
                datatype: 'array',
                localdata: rows,
                id: 'name',
                datafields: ['name', 'label', 'description', 'unit', 'example'].map(name => ({ name, type: 'string' }))
            });
            selected = null;
            if (!gridReady) {
                $grid.jqxGrid({
                    source,
                    theme: JqxCommon.theme,
                    width: '100%',
                    height: 215,
                    rowsheight: 36,
                    altrows: true,
                    columnsresize: true,
                    columns: [
                        ['name', 'Biến', 155], ['label', 'Tên hiển thị', 170], ['description', 'Ý nghĩa', 340],
                        ['unit', 'Đơn vị', 90], ['example', 'Ví dụ', 110]
                    ].map(([datafield, text, width]) => ({ datafield, text, width, cellsrenderer: GridCommon.textCell }))
                });
                gridReady = true;
            } else {
                $grid.jqxGrid({ source });
            }
            $grid.jqxGrid('clearselection');
        }

        function showExamples() {
            const $functions = element('functions').prop('hidden', !group.functions.length).find('tbody').empty();
            for (const fn of group.functions) {
                const $button = $('<button type="button" class="crud-btn crud-btn-outline">')
                    .text(fn.name).prop('disabled', field.disabled).on('click', () => insert(fn.example));
                $functions.append($('<tr>').append($('<td>').append($button),
                    ...[fn.syntax, fn.description, fn.example].map(text => $('<td>').text(text))));
            }
            const $samples = element('samples').empty();
            for (const sample of group.samples) {
                const $use = $('<button type="button" class="crud-btn crud-btn-outline">')
                    .text('Sử dụng').prop('disabled', field.disabled).on('click', async () => {
                        const target = field;
                        if (target.value.trim() && !await CrudCommon.confirmAction('Thay thế nội dung công thức hiện tại?')) {
                            return;
                        }
                        if (target !== field || target.disabled) return;
                        target.select();
                        insert(sample.expression);
                    });
                $samples.append($('<div class="border-top py-2">').append(
                    $('<strong>').text(sample.name),
                    $('<div class="text-break">').text(sample.expression),
                    $('<p class="mb-2">').text('Kết quả mẫu · ' + sample.result + ' ' + group.unit),
                    $use
                ));
            }
        }

        async function open(target, $button) {
            if (field === target) {
                close();
                return;
            }
            close();
            const request = generation;
            try {
                if (!metadata) {
                    const { data } = await axios.get(api.formulaMetadata);
                    if (!data.success) throw new Error(data.message);
                    metadata = data.data;
                }
                if (request !== generation) return;
                group = metadata[target.name];
                field = target;
                $button.attr('aria-expanded', 'true');
                $panel.insertAfter($(target).closest('.crud-field')).prop('hidden', false);
                $('#formulaTitle').text(group.name);
                element('description').text(group.description);
                element('scope').text(group.scope);
                element('insert').prop('disabled', field.disabled);
                element('search').val('');
                showVariables();
                showExamples();
                $panel[0].scrollIntoView({ block: 'nearest' });
            } catch (error) {
                showError(error.response?.data?.message || error.message || 'Không thể tải hướng dẫn công thức.');
            }
        }

        function showInputs(names) {
            for (const name of names) {
                const variable = group.variables.find(item => item.name === name);
                const $input = $('<input type="text" inputmode="decimal" class="crud-input">')
                    .attr('data-variable', name).val(variable.example);
                $inputs.append($('<label class="col-12 col-sm-6 col-lg-4 mb-2">')
                    .text(name + ' (' + variable.unit + ')').append($input));
            }
            element('test').prop('hidden', false);
        }

        async function check(test) {
            if (!test) clearTrial();
            const request = ++generation;
            const payload = { field: field.name, expression: field.value };
            if (test) {
                payload.values = Object.fromEntries($inputs.find('input').toArray().map(input =>
                    [input.dataset.variable, input.value.trim()]
                ));
            }
            element('result').empty();
            try {
                const { data } = await axios.post(api.testFormula, payload);
                if (request !== generation) return;
                if (!data.success) throw new Error(data.message);
                const { variables, result, unit } = data.data;
                element('status').removeClass('text-danger').text(
                    data.message + ' ' + (variables.length ? 'Biến sử dụng · ' + variables.join(', ') : 'Biểu thức hằng.')
                );
                if (test) {
                    element('result').text('Kết quả · ' + result + ' ' + unit);
                } else {
                    showInputs(variables);
                }
            } catch (error) {
                if (request !== generation) return;
                element('status').addClass('text-danger').text(
                    error.response?.data?.message || error.message || 'Không thể kiểm tra công thức.'
                );
            }
        }

        $fields.each(function () {
            const $button = $('<button type="button" class="crud-btn crud-btn-outline mt-2">')
                .attr({ 'data-formula-help': this.name, 'aria-controls': $panel.attr('id'), 'aria-expanded': 'false' })
                .text('Hướng dẫn và tính thử').on('click', () => CrudCommon.withButton($button, () => open(this, $button)));
            $(this).after($button);
        }).on('input', function () {
            if (field === this) clearTrial();
        });
        $daily.before($('<small class="text-muted mb-2">').text(available
            ? 'Chỉ áp dụng cho Addition, một ca InOut đủ giờ vào/ra. Subtraction giữ nguyên.'
            : 'Cần cập nhật schema cấu hình và chi tiết công để bật công thức ngày. Có thể xem hướng dẫn và tính thử.'));
        $grid.on('rowselect', event => {
            selected = event.args.row?.name;
        }).on('rowdoubleclick', event => insert($grid.jqxGrid('getrowdata', event.args.rowindex)?.name));
        element('search').on('input', showVariables);
        element('insert').on('click', () => {
            if (selected) insert(selected);
            else showWarning('Vui lòng chọn một biến.');
        });
        element('copy').on('click', async () => {
            if (!selected) return showWarning('Vui lòng chọn một biến.');
            try {
                await navigator.clipboard.writeText(selected);
                showSuccess('Đã sao chép tên biến.');
            } catch {
                showWarning('Không thể sao chép. Tên biến · ' + selected);
            }
        });
        element('close').on('click', close);
        element('validate').on('click', () => CrudCommon.withButton(element('validate'), () => check(false)));
        element('test').on('click', () => CrudCommon.withButton(element('test'), () => check(true)));
        $inputs.on('input', () => {
            generation++;
            element('result').empty();
        });

        return { reset, available };
    };
})();
