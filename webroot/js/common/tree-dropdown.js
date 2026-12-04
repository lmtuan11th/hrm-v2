/**
 * TREE DROPDOWN - dùng chung cho (CakePHP 5.4).
 * 1 file xử lý jqxDropDownButton + jqxTree.
 * Dữ liệu: [{ id, parent_id, name, order_number }].
 * Không sử dụng hidden input.
 *
 * Single: TreeDropdownSingle.init(...); getValue() -> string ID hoặc ''.
 * Multi:  TreeDropdownMulti.init(...); getValue() -> number[] ID gốc của các nhánh được chọn.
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
                disabled: row.disabled === true,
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
        const $panel = $dropdown.find('.tree-dropdown-panel');

        if (!$dropdown.length || !$tree.length) {
            throw new Error(`Không tìm thấy TreeDropdown: ${selector}`);
        }

        const multiple = options.multiple === true;
        const $modal = $dropdown.closest('.modal');
        const insideModal = $modal.length > 0;
        const preferredWidth = options.dropDownWidth || 320;
        const treeHeight = options.treeHeight || 300;
        const state = {
            dropdown: $dropdown,
            tree: $tree,
            multiple: multiple,
            placeholder: options.placeholder || 'Chọn đơn vị/Bộ phận',
            expandAll: options.expandAll !== false,
            selectedId: null,
            labels: new Map(),
            parents: new Map(),
            covered: new Set(),
            search: $(options.searchSelector || []),
            status: $(options.statusSelector || []),
            loading: false,
            disabled: false,
            silent: false,
            updating: false
        };

        $dropdown.jqxDropDownButton({
            theme: JqxCommon.theme,
            width: '100%',
            height: options.height || 34,
            dropDownWidth: preferredWidth,
            dropDownHeight: insideModal ? null : options.dropDownHeight ?? null,
            dropDownContainer: insideModal ? 'element' : 'default',
            animationType: 'none',
            enableBrowserBoundsDetection: !insideModal,
            popupZIndex: 999999
        });

        $tree.jqxTree({
            theme: JqxCommon.theme,
            width: '100%',
            height: treeHeight,
            source: [],
            checkboxes: multiple,
            ...(multiple ? { hasThreeStates: true } : {}),
            toggleMode: 'dblclick'
        });

        this.instances.set(selector, state);
        this.renderContent(selector);

        const $popup = $panel.closest('.jqx-listbox-container').addClass('tree-dropdown-popup');
        if (insideModal) {
            this.bindModalPopup(selector, state, $modal, $popup, {
                preferredWidth, treeHeight, maxHeight: options.dropDownHeight ?? Infinity
            });
        } else {
            $dropdown.on('opening.treeDropdown', () => {
                const maxWidth = document.documentElement.clientWidth - 24;
                const width = Math.min(maxWidth, Math.max(preferredWidth, $dropdown.outerWidth()));
                $dropdown.jqxDropDownButton({ dropDownWidth: width });
            });
        }

        $tree.on('select', event => {
            if (multiple || state.silent || !event.args?.element) {
                return;
            }

            const item = $tree.jqxTree('getItem', event.args.element);
            const id = this.toId(item?.value);

            if (id === null || item.disabled || !state.labels.has(id)) {
                return;
            }

            state.selectedId = id;
            this.renderContent(selector);
            $dropdown.jqxDropDownButton('close');
        });

        $tree.on('checkChange.treeDropdown', event => {
            if (!multiple || state.silent || state.updating) {
                return;
            }

            // jqxTree emits the requested item first, then updates relatives synchronously.
            const item = $tree.jqxTree('getItem', event.args?.element);
            this.markCoverage(state, item, event.args?.checked === true);
            state.updating = true;
            queueMicrotask(() => {
                state.updating = false;
                this.renderContent(selector);
                $dropdown.trigger('treechange', [this.getValue(selector)]);
            });
        });

        $dropdown.on('open.treeDropdown', () => {
            state.positionPopup?.();
            $tree.jqxTree('refresh');
        });
        state.search.on('input.treeDropdown', () => this.filter(selector));
        $(options.expandSelector || []).on('click.treeDropdown', () => $tree.jqxTree('expandAll'));
        $(options.collapseSelector || []).on('click.treeDropdown', () => $tree.jqxTree('collapseAll'));
        if (multiple && options.checkAllSelector) {
            $(options.checkAllSelector).on('click.treeDropdown', () => {
                if (!state.disabled && !state.loading) $tree.jqxTree('checkAll');
            });
        }

        if (options.clearSelector) {
            $(options.clearSelector).on('click', event => {
                event.preventDefault();
                event.stopPropagation();
                if (multiple) {
                    if (!state.disabled && !state.loading) $tree.jqxTree('uncheckAll');
                } else {
                    this.clear(selector);
                }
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

    bindModalPopup(selector, state, $modal, $popup, size) {
        const modal = $modal[0];
        const popup = $popup[0];
        const $dropdown = state.dropdown;

        // jqx writes document coordinates even with dropDownContainer='element'.
        // Keep its popup within the Bootstrap focus trap, outside the clipped dialog.
        $popup.addClass('tree-dropdown-popup-in-modal').appendTo($modal);
        const isOpen = () => $dropdown.jqxDropDownButton('isOpened');
        const close = () => {
            if (isOpen()) $dropdown.jqxDropDownButton('close');
        };
        state.positionPopup = () => this.positionModalPopup(state, modal, $popup, size);
        $modal.on('shown.bs.modal.treeDropdown', () => this.refresh(selector));
        $modal.on('hide.bs.modal.treeDropdown hidden.bs.modal.treeDropdown', close);
        modal.addEventListener('scroll', event => {
            if (!popup.contains(event.target)) close();
        }, true);

        const focusTrigger = () => $dropdown.find('[tabindex="0"]').first().trigger('focus');
        $dropdown.on('open.treeDropdown', () => window.addEventListener('resize', close));
        $dropdown.on('close.treeDropdown', () => {
            window.removeEventListener('resize', close);
            if (popup.contains(document.activeElement) && $modal.hasClass('show')) focusTrigger();
        });
        $dropdown.on('keydown.treeDropdown', event => {
            // The portal sits after the dialog in DOM order. Enter it before tabbing to the next field.
            if (event.key === 'Tab' && !event.shiftKey && isOpen()) {
                event.preventDefault();
                (state.search.length ? state.search : state.tree).trigger('focus');
            }
        });
        $popup.on('keydown.treeDropdown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                close();
            }
        });
    },

    positionModalPopup(state, modal, $popup, { preferredWidth, treeHeight, maxHeight }) {
        const trigger = state.dropdown[0].getBoundingClientRect();
        const modalBounds = modal.getBoundingClientRect();
        const viewport = document.documentElement;
        const originX = modalBounds.left + modal.clientLeft;
        const originY = modalBounds.top + modal.clientTop;
        const left = Math.max(originX, 0, trigger.left);
        const right = Math.min(originX + modal.clientWidth, viewport.clientWidth);
        const width = Math.min(Math.max(preferredWidth, trigger.width), right - left);
        $popup.css({ maxHeight: '', width });

        // Measure the search, buttons and status after any wrapping at the fitted width.
        const controlsHeight = Math.ceil($popup.outerHeight() - state.tree.outerHeight());
        const preferredHeight = Math.min(controlsHeight + treeHeight, maxHeight);
        const roomAbove = trigger.top - Math.max(originY, 0);
        const roomBelow = Math.min(originY + modal.clientHeight, viewport.clientHeight) - trigger.bottom;
        const opensAbove = roomBelow < preferredHeight && roomAbove > roomBelow;
        const height = Math.max(0, Math.floor(Math.min(preferredHeight, opensAbove ? roomAbove : roomBelow)));
        state.tree.jqxTree({ height: Math.max(1, height - controlsHeight) });
        $popup.css('maxHeight', height);

        const top = opensAbove ? trigger.top - $popup.outerHeight() : trigger.bottom;
        $popup.css({ top: top - originY + modal.scrollTop, left: left - originX + modal.scrollLeft });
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
            }
        });

        state.silent = true;

        try {
            state.tree.jqxTree({ source: this.buildTree(rows) });
            const items = state.tree.jqxTree('getItems') || [];
            const ids = new Map(items.map(item => [item.element, this.toId(item.value)]));
            for (const item of items) {
                state.parents.set(ids.get(item.element), ids.get(item.parentElement) ?? null);
            }

            if (state.expandAll) {
                state.tree.jqxTree('expandAll');
            }
        } finally {
            state.silent = false;
        }

        this.setValue(selector, previous);
        this.filter(selector);
    },

    getValue(selector) {
        const state = this.instances.get(selector);

        if (!state) {
            return '';
        }

        if (!state.multiple) {
            return state.selectedId === null ? '' : String(state.selectedId);
        }

        const checked = (state.tree.jqxTree('getCheckedItems') || []).filter(item => !item.disabled);
        // An auto-checked ancestor must not expand the scope of an explicitly selected child.
        const selected = new Set(checked.map(item => this.toId(item.value)).filter(id => state.covered.has(id)));

        // The consumer expands these branches on the server within its authorized scope.
        return [...selected].filter(id => {
            const visited = new Set([id]);
            for (let parent = state.parents.get(id); parent != null && !visited.has(parent);
                parent = state.parents.get(parent)) {
                if (selected.has(parent)) return false;
                visited.add(parent);
            }
            return true;
        });
    },

    markCoverage(state, branch, checked) {
        const items = state.tree.jqxTree('getItems') || [];
        for (const item of items) {
            if (item.disabled || (branch && !branch.element.contains(item.element))) continue;

            const id = this.toId(item.value);
            if (id === null) continue;
            if (checked) state.covered.add(id);
            else state.covered.delete(id);
        }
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

                state.covered.clear();
                state.tree.jqxTree('uncheckAll');

                [...new Set(values.map(id => this.toId(id)).filter(id => id !== null))].forEach(id => {
                    const item = byId.get(id);

                    if (item && !item.disabled) {
                        this.markCoverage(state, item, true);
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
        state.search.val('');
        this.filter(selector);
        state.dropdown.jqxDropDownButton('close');
    },

    filter(selector) {
        const state = this.instances.get(selector);
        if (!state) return;

        const keyword = String(state.search.val() ?? '').trim().toLocaleLowerCase('vi');
        const visible = new Set();
        if (keyword) {
            state.labels.forEach((name, id) => {
                if (!name.toLocaleLowerCase('vi').includes(keyword)) return;

                for (let cursor = id; cursor != null && state.labels.has(cursor) && !visible.has(cursor);
                    cursor = state.parents.get(cursor)) {
                    visible.add(cursor);
                }
            });
        }
        const items = state.tree.jqxTree('getItems') || [];
        items.forEach(item => {
            $(item.element).toggle(!keyword || visible.has(this.toId(item.value)));
        });
        if (keyword && visible.size) {
            state.tree.jqxTree('expandAll');
        }
        state.tree.jqxTree('refresh');
        const empty = keyword ? !visible.size : !state.labels.size;
        state.status.text(state.loading ? 'Đang tải…' : empty ? 'Không có đơn vị phù hợp.' : '')
            .prop('hidden', !state.loading && !empty);
        if (state.positionPopup && state.dropdown.jqxDropDownButton('isOpened')) state.positionPopup();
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

        const text = this.escapeHtml(state.loading ? 'Đang tải…' : label);
        state.dropdown.jqxDropDownButton('setContent',
            `<span class="tree-dropdown-selected" title="${text}">${text}</span>`
        );
    },

    setDisabled(selector, disabled = true) {
        const state = this.instances.get(selector);

        if (state) {
            state.disabled = Boolean(disabled);
            state.dropdown.jqxDropDownButton({ disabled: state.disabled || state.loading });
        }
    },

    setLoading(selector, loading = true) {
        const state = this.instances.get(selector);
        if (!state) return;

        state.loading = Boolean(loading);
        state.dropdown.jqxDropDownButton({ disabled: state.disabled || state.loading });
        this.renderContent(selector);
        this.filter(selector);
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

    setLoading(selector, loading = true) {
        TreeDropdown.setLoading(selector, loading);
    },

    refresh(selector) {
        TreeDropdown.refresh(selector);
    }
};
