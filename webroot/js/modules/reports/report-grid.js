/** Presentation adapter for the paginated report APIs. */
const ReportGrid = (() => {
    'use strict';

    const date = value => value ? value.slice(0, 10).split('-').reverse().join('/') : '—';
    const time = (value, day) => {
        if (!value) return '—';
        const offset = moment(value.slice(0, 10)).diff(moment(day), 'days');
        return value.slice(11, 16) + (offset ? ' (' + (offset > 0 ? '+' : '') + offset + ')' : '');
    };

    function column(field, label, options = {}) {
        const widths = {
            number: 55, employee_code: 105, employee_name: 190, org_structure_name: 185,
            work_date: 110, note: 300, contract_status_label: 145
        };
        return {
            datafield: field, text: $('<span>').text(label).html(),
            width: widths[field] || Math.max(150, Math.min(280, label.length * 7 + 30)),
            pinned: ['number', 'employee_code', 'employee_name'].includes(field)
                && window.innerWidth >= 768,
            cellsalign: field === 'number' ? 'right' : 'left',
            align: 'center', sortable: false, ...options
        };
    }

    function cell(value, options = {}) {
        const { className = '', title = value, align = 'left', action, attributes = {} } = options;
        const content = $(GridCommon.textCell(0, '', value))
            .addClass('report-cell ' + className).css({ margin: 0, textAlign: align })
            .attr('title', title ?? '').attr(attributes);
        if (action) {
            content.empty().append($('<button type="button" class="report-cell-link">')
                .attr(action).text(value ?? ''));
        }
        return content[0].outerHTML;
    }

    function create(host, { onPage, onSort, pageable = true } = {}) {
        const id = host.attr('id') + 'Widget';
        let widget;
        let layout;
        let schema;
        let source;
        let records = new Map();
        let totals = null;
        let binding = false;
        let boundPage = 1;

        function render(columns, rows, pagination, options = {}) {
            const { groups = [], footer = null, sort, direction } = options;
            totals = footer;
            boundPage = pagination.page;
            const signature = JSON.stringify([columns.map(c => [c.datafield, c.text, c.columngroup]), groups, !!footer]);
            records = new Map(rows.map((row, index) => [String(index), row]));
            const localdata = rows.map((row, index) => Object.fromEntries([
                ['report_key', String(index)],
                ...columns.map(c => [c.datafield, row[c.datafield] ?? '—'])
            ]));
            binding = true;
            try {
                if (schema !== signature) {
                    if (widget) {
                        layout.destroy();
                        widget.off('.reportGrid');
                        widget.jqxGrid('destroy');
                    }
                    widget = $('<div class="crud-grid attendance-report-grid">').attr('id', id).appendTo(host.empty());
                    const datafields = [{ name: 'report_key', type: 'string' },
                        ...columns.map(c => ({ name: c.datafield, type: 'string' }))];
                    source = {
                        datatype: 'array', localdata, datafields,
                        totalrecords: pageable ? pagination.total : rows.length,
                        ...(onSort ? { sort(field, order) {
                            if (!binding && order != null) onSort(field, order === true || /^(a|asc|ascending)$/i.test(order) ? 'ASC' : 'DESC');
                        } } : {})
                    };
                    widget.jqxGrid({
                        theme: JqxCommon.theme, width: '100%',
                        height: GridLayout.getGridHeight(id, { minHeight: 300, bottomSpacing: 75 }),
                        autoheight: false, editable: false, filterable: false,
                        columnsresize: true, sortable: !!onSort, sortmode: 'one',
                        selectionmode: 'none', altrows: true, enabletooltips: false,
                        pageable, virtualmode: pageable,
                        pagesize: pagination.page_size, pagesizeoptions: [String(pagination.page_size)],
                        rendergridrows: params => params.data,
                        localization: {
                            emptydatastring: 'Không có dữ liệu phù hợp.',
                            pagergotopagestring: 'Đến trang:', pagershowrowsstring: 'Số dòng:',
                            pagerrangestring: ' của ', pagerpreviousbuttonstring: 'Trước',
                            pagernextbuttonstring: 'Sau', loadtext: 'Đang tải…'
                        },
                        columngroups: groups.length ? groups : null, columnsheight: groups.length ? 64 : 48,
                        rowsheight: pageable ? 38 : 44,
                        showstatusbar: !!footer, showaggregates: !!footer,
                        statusbarheight: 36,
                        columns: columns.map(({ render: renderCell, ...config }, index) => ({
                            ...config,
                            cellsrenderer(rowIndex, field, value, html, settings, data) {
                                const row = records.get(String(data?.report_key));
                                if (!row) return cell(value, { align: config.cellsalign });
                                return renderCell ? renderCell(row, value) : cell(value, { align: config.cellsalign });
                            },
                            ...(footer ? {
                                // jqxGrid invokes the footer renderer through its aggregates API.
                                // The displayed value is supplied by the report, across all pages.
                                aggregates: ['count'],
                                aggregatesrenderer() {
                                    const value = index === 0 ? 'Tổng cộng' : totals?.[config.datafield] ?? '';
                                    return cell(value, { className: 'report-total', align: index === 0 ? 'left' : 'right' });
                                }
                            } : {})
                        })),
                        source: new $.jqx.dataAdapter(source)
                    });
                    widget.on('pagechanged.reportGrid', event => {
                        const next = event.args.pagenum + 1;
                        if (!binding && next !== boundPage) onPage?.(next);
                    });
                    layout = GridLayout.bindAutoHeight(id, { minHeight: 300, bottomSpacing: 75 });
                    schema = signature;
                } else {
                    source.localdata = localdata;
                    source.totalrecords = pageable ? pagination.total : rows.length;
                    widget.jqxGrid('updatebounddata', 'data');
                }
                if (pageable && widget.jqxGrid('getpaginginformation').pagenum !== pagination.page - 1) {
                    widget.jqxGrid('gotopage', pagination.page - 1);
                }
                if (sort) widget.jqxGrid('sortby', sort, direction.toLowerCase());
                widget.jqxGrid('scrolloffset', 0, 0);
                layout.refresh();
            } finally {
                binding = false;
            }
        }

        function showColumns(fields, visible) {
            if (!widget) return;
            for (const field of fields) {
                if (widget.jqxGrid('iscolumnvisible', field) !== visible) {
                    widget.jqxGrid(visible ? 'showcolumn' : 'hidecolumn', field);
                }
            }
        }

        function setEnabled(enabled) {
            host.prop('inert', !enabled).attr('aria-disabled', String(!enabled));
        }

        return { render, showColumns, setEnabled };
    }

    return { create, column, cell, date, time };
})();
