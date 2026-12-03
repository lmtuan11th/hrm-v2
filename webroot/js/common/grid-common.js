/** jqxGrid dùng chung: cấu hình, nguồn dữ liệu và tải danh sách. */
const GridCommon = {
    create(selector, config) {
        const $grid = $(selector);
        const { url, columns, datafields, options = {}, layout = null, onLoaded, onSort,
            errorMessage = 'Không thể tải danh sách.' } = config;

        const makeAdapter = rows => new $.jqx.dataAdapter({
            datatype: 'array',
            localdata: rows,
            id: 'id',
            datafields,
            ...(onSort ? { sort: onSort } : {})
        });

        $grid.jqxGrid({
            width: '100%',
            autoheight: !layout,
            pageable: true,
            pagesize: 20,
            sortable: true,
            columnsresize: true,
            altrows: true,
            theme: JqxCommon.theme,
            ...options,
            ...(layout ? { autoheight: false, height: GridLayout.getGridHeight(selector, layout) } : {}),
            columns,
            source: makeAdapter([])
        });

        const layoutHandle = layout ? GridLayout.bindAutoHeight(selector, layout) : null;
        let requestId = 0;
        let destroyed = false;

        return {
            async load(params = {}, resetPage = true) {
                if (destroyed) return false;

                const currentRequest = ++requestId;

                try {
                    const { data: response } = await axios.get(url, { params });

                    if (destroyed || currentRequest !== requestId) return false;

                    if (!response?.success || !Array.isArray(response.data)) {
                        showError(response?.message || errorMessage);
                        return false;
                    }

                    $grid.jqxGrid({ source: makeAdapter(response.data) });

                    if (resetPage && $grid.jqxGrid('pageable')) {
                        $grid.jqxGrid('gotopage', 0);
                    }
                    onLoaded?.(response);

                    return true;
                } catch (error) {
                    if (!destroyed && currentRequest === requestId) {
                        showError(error.response?.data?.message || errorMessage);
                    }

                    return false;
                }
            },

            refreshLayout() {
                layoutHandle?.refresh();
            },

            destroy() {
                if (destroyed) return;
                destroyed = true;
                requestId++;
                layoutHandle?.destroy();
                $grid.jqxGrid('destroy');
            }
        };
    },

    // Không đưa trực tiếp chuỗi từ database vào HTML renderer.
    textCell(row, column, value) {
        return $('<div>').css({ margin: '8px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' })
            .text(value ?? '')[0].outerHTML;
    },

    numberColumn(width = 55) {
        return {
            text: 'STT',
            datafield: 'stt',
            width,
            sortable: false,
            filterable: false,
            cellsrenderer(row) {
                return `<div class="text-center mt-2">${row + 1}</div>`;
            }
        };
    }
};
