/** Tiện ích thao tác CRUD, không phụ thuộc module hoặc endpoint. */
const CrudCommon = {
    confirmAction: (() => {
        let confirming = false;

        return async function (message, {
            title = 'Xác nhận thực hiện',
            icon = 'question',
            confirmButtonText = 'Đồng ý',
            cancelButtonText = 'Hủy bỏ',
            confirmButtonColor = '#3085d6',
            cancelButtonColor = '#6c757d',
            focusCancel = false
        } = {}) {
            if (confirming) return false;
            confirming = true;

            try {
                // Keep the dialog in Bootstrap's focus trap and handle Escape before the modal.
                const modal = document.activeElement?.closest('.modal.show')
                    ?? [...document.querySelectorAll('.modal.show')].at(-1);
                let finishClose;
                const closed = new Promise(resolve => { finishClose = resolve; });
                const result = await Swal.fire({
                    target: modal ?? document.body,
                    titleText: title,
                    text: message,
                    icon,
                    confirmButtonText,
                    cancelButtonText,
                    confirmButtonColor,
                    cancelButtonColor,
                    showCancelButton: true,
                    focusCancel,
                    keydownListenerCapture: true,
                    heightAuto: false,
                    didClose: finishClose,
                    didDestroy: finishClose
                });

                // Swal resolves on the decision, before the exit animation and focus restoration.
                await closed;
                return result.isConfirmed;
            } finally {
                confirming = false;
            }
        };
    })(),

    confirmDelete(message = 'Bạn có chắc chắn muốn xóa bản ghi này không?', options = {}) {
        return this.confirmAction(message, {
            title: 'Xác nhận xóa',
            icon: 'warning',
            confirmButtonText: 'Đồng ý xóa',
            confirmButtonColor: '#dc3545',
            focusCancel: true,
            ...options
        });
    },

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
