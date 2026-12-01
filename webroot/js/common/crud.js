/** Tiện ích thao tác CRUD, không phụ thuộc module hoặc endpoint. */
const CrudCommon = {
    async withButton(selector, callback) {
        const $button = $(selector);

        if (!$button.length || $button.prop('disabled')) {
            return false;
        }

        $button.prop('disabled', true);

        try {
            return await callback();
        } finally {
            $button.prop('disabled', false);
        }
    }
};
