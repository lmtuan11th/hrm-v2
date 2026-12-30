/** Bounded employee options for screens authorized by the consumer policy. */
const EmployeeLookup = {
    init(container, url, context) {
        const $container = $(container);
        const $picker = $container.find('[data-control="jqx-dropdown"][data-field]');
        const field = $picker.attr('data-field');
        const $search = $container.find('input[type="search"]');
        const $status = $container.find('[role="status"]');
        const empty = { id: '__clear_employee__', name: 'Bỏ chọn nhân viên' };
        const render = (index, label) => $('<span>').text(label).prop('outerHTML');
        let results = [];
        let revision = 0;
        let timer;

        JqxCommon.initDropdown($picker, [], {
            placeHolder: '-- Chọn nhân viên --',
            renderer: render,
            selectionRenderer: (element, index, label) => render(index, label)
        });
        $picker.on('select.employeeLookup', event => {
            if (event.args?.item?.value === empty.id) {
                queueMicrotask(() => JqxCommon.setDropdown($picker, null));
            }
        });

        const label = row => [row.code, row.name].filter(Boolean).join(' — ') || `Nhân viên #${row.id}`;
        const display = (id, fallback) => {
            const options = results.map(row => ({ id: row.id, name: label(row) }));
            if (id && fallback && !options.some(row => Number(row.id) === Number(id))) {
                options.unshift({ id, name: fallback });
            }
            $picker.jqxDropDownList({ source: [empty, ...options] });
            JqxCommon.setDropdown($picker, id);
        };

        const load = async (version, show) => {
            try {
                const endpoint = typeof url === 'function' ? url() : url;
                const { data } = await axios.get(endpoint, {
                    params: { context, keyword: $search.val().trim() },
                    showProgress: !show
                });
                if (version !== revision) return;
                if (!data?.success) throw new Error(data?.message || 'Không thể tra cứu nhân viên.');

                const selected = $picker.jqxDropDownList('getSelectedItem');
                const selectedId = selected?.value === empty.id ? null : selected?.value;
                results = data.data;
                display(selectedId, selected?.label);
                $status.text(results.length ? '' : 'Không có nhân viên phù hợp.').prop('hidden', results.length > 0);
                if (show && results.length && $search.is(':focus')) {
                    $picker.jqxDropDownList('open');
                }
            } catch (error) {
                if (version === revision) {
                    $status.text(error.response?.data?.message || error.message || 'Không thể tra cứu nhân viên.')
                        .prop('hidden', false);
                }
            }
        };

        $search.on('input.employeeLookup', () => {
            clearTimeout(timer);
            const version = ++revision;
            timer = setTimeout(() => load(version, true), 220);
        });
        $search.on('keydown.employeeLookup', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                clearTimeout(timer);
                load(++revision, true);
            }
        });
        const resetSearch = () => {
            clearTimeout(timer);
            $search.val('');
            load(++revision, false);
        };
        $search.closest('form').on('reset.employeeLookup', resetSearch);
        load(++revision, false);

        return {
            bind(row = {}) {
                clearTimeout(timer);
                $search.val('');
                const id = row[field];
                display(id, id ? label({ id, code: row.employee_code, name: row.employee_name }) : null);
                load(++revision, false);
            },

            resetSearch,

            setDisabled(disabled) {
                $search.prop('disabled', disabled);
                $picker.jqxDropDownList({ disabled });
            }
        };
    }
};
