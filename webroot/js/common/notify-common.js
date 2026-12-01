/**
 * ============================================================
 * PNOTIFY COMMON
 * Thông báo dùng chung cho hệ thống
 * ============================================================
 */

// Thông báo thành công
function showSuccess(message, delay = 2000) {
    return new PNotify({
        title: 'Thành công',
        text: message,
        text_escape: true,
        icon: 'icofont icofont-check-circled',
        type: 'success',
        delay: delay,
        styling: 'bootstrap3'
    });
}

// Thông báo lỗi
function showError(message, delay = 3000) {
    return new PNotify({
        title: 'Lỗi',
        text: message,
        text_escape: true,
        icon: 'icofont icofont-info-circle',
        type: 'error',
        delay: delay,
        styling: 'bootstrap3'
    });
}

// Thông báo cảnh báo
function showWarning(message, delay = 3000) {
    return new PNotify({
        title: 'Cảnh báo',
        text: message,
        text_escape: true,
        icon: 'icofont icofont-info-circle',
        type: 'warning',
        delay: delay,
        styling: 'bootstrap3'
    });
}

// Thông báo thông tin
function showInfo(message, delay = 3000) {
    return new PNotify({
        title: 'Thông báo',
        text: message,
        text_escape: true,
        icon: 'icofont icofont-info-circle',
        type: 'info',
        delay: delay,
        styling: 'bootstrap3'
    });
}
