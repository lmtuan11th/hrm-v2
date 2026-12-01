/**
 * TREE DROPDOWN - dùng chung cho (CakePHP 5.4).
 * 1 file xử lý jqxDropDownButton + jqxTree.
 * Dữ liệu: [{ id, parent_id, name, order_number }].
 * Không sử dụng hidden input.
 *
 * Single: TreeDropdownSingle.init(...); getValue() -> string ID hoặc ''.
 * Multi:  TreeDropdownMulti.init(...);  getValue() -> number[] ID nhánh gốc được chọn.
 *
 * Yêu cầu: jQuery, jqxcore, jqxbuttons, jqxscrollbar,
 * jqxdropdownbutton, jqxtree, JqxCommon; multi cần jqxcheckbox.
 */
const TreeDropdown = {
    instances: new Map(),

    toId(value) {
        const id = Number(value);
        return value !== null && value !== undefined && value !== '' &&
            Number.isSafeInteger(id) && id > 0 ? id : null;
    },

    escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[character]));
    },

    /** API trả danh sách phẳng; jqxTree cần cấu trúc items cha/con. */
    buildTree(rows) {
        const nodes = new Map();
        const parentIds = new Map();
        const orders = new Map();

        (Array.isArray(rows) ? rows : []).forEach(row => {
            const id = this.toId(row.id);

            if (id === null || nodes.has(id)) {
                return;
            }

            nodes.set(id, {
                label: this.escapeHtml(row.name || `Đơn vị #${id}`),
                value: id,
                items: []
            });
            parentIds.set(id, this.toId(row.parent_id));
            orders.set(id, row.order_number == null ? null : Number(row.order_number));
        });

        const roots = [];

        nodes.forEach((node, id) => {
            const parentId = parentIds.get(id);
            const visited = new Set([id]);
            let ancestor = parentId;
            let isCycle = false;

            // Ngăn cây có vòng lặp nếu dữ liệu parent_id bị sai.
            while (ancestor !== null && nodes.has(ancestor)) {
                if (visited.has(ancestor)) {
                    isCycle = true;
                    break;
                }

                visited.add(ancestor);
                ancestor = parentIds.get(ancestor) ?? null;
            }

            if (!isCycle && nodes.has(parentId)) {
                nodes.get(parentId).items.push(node);
            } else {
                roots.push(node);
            }
        });

        const collator = new Intl.Collator('vi', { numeric: true });
        const sortNodes = items => {
            items.sort((a, b) => {
                const aOrder = orders.get(a.value) ?? Number.MAX_SAFE_INTEGER;
                const bOrder = orders.get(b.value) ?? Number.MAX_SAFE_INTEGER;

                return aOrder === bOrder
                    ? collator.compare(a.label, b.label)
                    : aOrder - bOrder;
            });

            items.forEach(item => sortNodes(item.items));
        };

        sortNodes(roots);
        return roots;
    },

    init(selector, options = {}) {
        if (this.instances.has(selector)) {
            return;
        }

        if (typeof JqxCommon === 'undefined') {
            throw new Error('Thiếu JqxCommon trước khi khởi tạo TreeDropdown.');
        }

        const $dropdown = $(selector);
        const $tree = $(options.treeSelector);

        if (!$dropdown.length || !$tree.length) {
            throw new Error(`Không tìm thấy TreeDropdown: ${selector}`);
        }

        const multiple = options.multiple === true;
        const state = {
            dropdown: $dropdown,
            tree: $tree,
            multiple: multiple,
            placeholder: options.placeholder || 'Chọn đơn vị/Bộ phận',
            expandAll: options.expandAll !== false,
            selectedId: null,
            labels: new Map(),
            parents: new Map(),
            silent: false,
            updating: false
        };

        $dropdown.jqxDropDownButton({
            theme: JqxCommon.theme,
            width: '100%',
            height: options.height || 34,
            dropDownWidth: options.dropDownWidth || 420,
            dropDownHeight: options.dropDownHeight || 340,
            popupZIndex: 999999
        });

        $tree.jqxTree({
            theme: JqxCommon.theme,
            width: '100%',
            height: options.treeHeight || 300,
            source: [],
            checkboxes: multiple,
            ...(multiple ? { hasThreeStates: true } : {}),
            toggleMode: 'dblclick'
        });

        this.instances.set(selector, state);
        this.renderContent(selector);

        $tree.on('select', event => {
            if (multiple || state.silent || !event.args?.element) {
                return;
            }

            const item = $tree.jqxTree('getItem', event.args.element);
            const id = this.toId(item?.value);

            if (id === null || !state.labels.has(id)) {
                return;
            }

            state.selectedId = id;
            this.renderContent(selector);
            $dropdown.jqxDropDownButton('close');
        });

        $tree.on('checkChange', () => {
            if (!multiple || state.silent || state.updating) {
                return;
            }

            // Gộp nhiều sự kiện checkbox khi tick cả một nhánh.
            state.updating = true;
            requestAnimationFrame(() => {
                state.updating = false;
                this.renderContent(selector);
                $dropdown.trigger('treechange', [this.getValue(selector)]);
            });
        });

        $dropdown.on('open', () => {
            $tree.jqxTree('refresh');
        });

        if (options.clearSelector) {
            $(options.clearSelector).on('click', event => {
                event.preventDefault();
                event.stopPropagation();
                this.clear(selector);
            });
        }

        if (options.closeSelector) {
            $(options.closeSelector).on('click', event => {
                event.preventDefault();
                event.stopPropagation();
                $dropdown.jqxDropDownButton('close');
            });
        }
    },

    setData(selector, rows) {
        const state = this.instances.get(selector);

        if (!state) {
            throw new Error(`TreeDropdown chưa khởi tạo: ${selector}`);
        }

        const previous = this.getValue(selector);
        state.labels.clear();
        state.parents.clear();

        (Array.isArray(rows) ? rows : []).forEach(row => {
            const id = this.toId(row.id);

            if (id !== null) {
                state.labels.set(id, String(row.name || `Đơn vị #${id}`));
                state.parents.set(id, this.toId(row.parent_id));
            }
        });

        state.silent = true;

        try {
            state.tree.jqxTree({ source: this.buildTree(rows) });

            if (state.expandAll) {
                state.tree.jqxTree('expandAll');
            }
        } finally {
            state.silent = false;
        }

        this.setValue(selector, previous);
    },

    getValue(selector) {
        const state = this.instances.get(selector);

        if (!state) {
            return '';
        }

        if (!state.multiple) {
            return state.selectedId === null ? '' : String(state.selectedId);
        }

        const checked = state.tree.jqxTree('getCheckedItems') || [];
        const selected = new Set(checked.map(item => this.toId(item.value)).filter(id => id !== null));

        // Nếu đã chọn cả cha và con thì chỉ trả ID cha.
        return [...selected].filter(id => {
            let parent = state.parents.get(id);
            const visited = new Set([id]);

            while (parent !== null && parent !== undefined && !visited.has(parent)) {
                if (selected.has(parent)) {
                    return false;
                }

                visited.add(parent);
                parent = state.parents.get(parent);
            }

            return true;
        });
    },

    setValue(selector, value) {
        const state = this.instances.get(selector);

        if (!state) {
            return;
        }

        const items = state.tree.jqxTree('getItems') || [];
        const byId = new Map(items.map(item => [this.toId(item.value), item]));
        state.silent = true;

        try {
            if (state.multiple) {
                const values = Array.isArray(value)
                    ? value
                    : (typeof value === 'string' ? value.split(',') : []);

                state.tree.jqxTree('uncheckAll');

                [...new Set(values.map(id => this.toId(id)).filter(id => id !== null))].forEach(id => {
                    const item = byId.get(id);

                    if (item) {
                        state.tree.jqxTree('checkItem', item.element, true);
                    }
                });
            } else {
                const id = this.toId(value);
                const item = byId.get(id);

                state.tree.jqxTree('selectItem', item?.element ?? null);
                state.selectedId = item ? id : null;
            }
        } finally {
            state.silent = false;
        }

        this.renderContent(selector);
    },

    clear(selector) {
        const state = this.instances.get(selector);

        if (!state) {
            return;
        }

        this.setValue(selector, state.multiple ? [] : null);
        state.dropdown.jqxDropDownButton('close');
    },

    renderContent(selector) {
        const state = this.instances.get(selector);

        if (!state) {
            return;
        }

        const value = this.getValue(selector);
        let label = state.placeholder;

        if (state.multiple && value.length === 1) {
            label = state.labels.get(value[0]) || label;
        } else if (state.multiple && value.length > 1) {
            label = `Đã chọn ${value.length} đơn vị/nhánh`;
        } else if (!state.multiple && value !== '') {
            label = state.labels.get(Number(value)) || label;
        }

        const text = this.escapeHtml(label);
        state.dropdown.jqxDropDownButton('setContent',
            `<span class="tree-dropdown-selected" title="${text}">${text}</span>`
        );
    },

    setDisabled(selector, disabled = true) {
        const state = this.instances.get(selector);

        if (state) {
            state.dropdown.jqxDropDownButton({ disabled: !!disabled });
        }
    },

    refresh(selector) {
        const state = this.instances.get(selector);

        if (state) {
            state.dropdown.jqxDropDownButton({ width: '100%' });
        }
    }
};

// Tên cũ và tên tường minh đều sử dụng được cho form Thêm/Sửa.
const TreeDropdownSingle = TreeDropdown;

/**
 * Chế độ tìm kiếm nhiều đơn vị.
 * Đặt CÙNG FILE với TreeDropdown để tránh lỗi tải thiếu / sai thứ tự.
 * Không nạp lại tree-dropdown-multi.js cũ.
 */
const TreeDropdownMulti = {
    init(selector, options = {}) {
        TreeDropdown.init(selector, { ...options, multiple: true });
    },

    setData(selector, rows) {
        TreeDropdown.setData(selector, rows);
    },

    getValue(selector) {
        const value = TreeDropdown.getValue(selector);
        return Array.isArray(value) ? value : [];
    },

    setValue(selector, values) {
        TreeDropdown.setValue(selector, values);
    },

    clear(selector) {
        TreeDropdown.clear(selector);
    },

    setDisabled(selector, disabled = true) {
        TreeDropdown.setDisabled(selector, disabled);
    },

    refresh(selector) {
        TreeDropdown.refresh(selector);
    }
};
