/** UI dùng chung cho màn hình CRUD; không xử lý nghiệp vụ hoặc HTTP. */
const CrudUI = {
    bind(pageSelector, searchSelector, onResize) {
        const $page = $(pageSelector);
        const $form = $(searchSelector);
        const $toggle = $form.find('[data-crud-action="filters"]');
        const $panel = $form.find('.crud-advanced');

        const updateCount = () => {
            let count = 0;
            if ($panel.length) {
                const data = FormCommon.getData($panel);
                count = Object.values(data).filter(value => Array.isArray(value) ? value.length > 0 : value !== '' && value !== null && value !== undefined).length;
            }
            $form.find('[data-crud-filter-count]').text(count).prop('hidden', count === 0);
        };

        $toggle.on('click.crudUi', () => {
            const expanded = $toggle.attr('aria-expanded') !== 'true';
            $toggle.attr('aria-expanded', String(expanded));
            $panel.prop('hidden', !expanded);
            onResize?.();
        });
        $panel.on('change.crudUi input.crudUi', updateCount);
        // FormSearch đăng ký reset trước CrudUI; đếm lại sau reset.
        $form.on('click.crudUi', '[data-action="reset-search"]', updateCount);
        updateCount();

        return {
            summary(count) {
                $page.find('[data-crud-count]').text(count);
                $page.find('[data-crud-summary]').text(`· ${count} ${$page.attr('data-entity-label') || 'bản ghi'}`);
            },
            loading() {
                $page.find('[data-crud-summary]').text('· Đang tải...');
            },
            failed() {
                $page.find('[data-crud-summary]').text('· Không tải được dữ liệu mới.');
            }
        };
    },

    actionButtons(id, permissions = {}) {
        const numericId = Number(id);
        if (!Number.isSafeInteger(numericId) || numericId <= 0) {
            return '';
        }
        const actions = [
            ['view', 'icon-eye', 'Xem chi tiết'],
            ['edit', 'icon-edit-2', 'Chỉnh sửa'],
            ['delete', 'icon-trash-2', 'Xóa'],
        ];
        return '<div class="crud-actions">' + actions.filter(([action]) => permissions[action]).map(([action, icon, title]) =>
            `<button type="button" class="crud-icon-btn crud-icon-${action}" data-crud-action="${action}" data-id="${numericId}" title="${title}" aria-label="${title}"><i class="feather ${icon}" aria-hidden="true"></i></button>`
        ).join('') + '</div>';
    },

    dateCell(row, column, value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''));
        return GridCommon.textCell(row, column, match ? `${match[3]}/${match[2]}/${match[1]}` : '');
    }
};
