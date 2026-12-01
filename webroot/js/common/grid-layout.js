/**
 * GridLayout - kích thước jqxGrid theo phần viewport còn lại.
 * Dùng chung cho các màn hình, không cần sửa jqx-controls.js.
 *
 * Lưu ý:
 * - Gọi sau khi Grid đã nằm trong DOM.
 * - jqxGrid phải đặt autoheight: false.
 * - Chỉ cập nhật chiều cao; không thay đổi data, paging hoặc scroll trái/phải.
 */
const GridLayout = {
    /**
     * Chiều cao tính bằng pixel, không phải chuỗi "500px".
     * id có thể là 'gridCategories' hoặc '#gridCategories'.
     */
    getGridHeight(id, options = {}) {
        const settings = {
            minHeight: 320,
            bottomSpacing: 24,
            fallbackHeight: 520,
            ...options
        };

        const selector = String(id).startsWith('#') ? String(id) : '#' + id;
        const element = $(selector)[0];
        const fallback = Math.max(120, Number(settings.fallbackHeight) || 520);
        const minimum = Math.max(120, Number(settings.minHeight) || 320);

        if (!element || !element.getClientRects().length) {
            return Math.max(minimum, fallback);
        }

        // Khác offset().top, rect.top đã tính cả thanh cuộn trang.
        const top = element.getBoundingClientRect().top;
        const viewportHeight = document.documentElement.clientHeight || window.innerHeight;

        if (!Number.isFinite(top) || !Number.isFinite(viewportHeight) || viewportHeight <= 0) {
            return Math.max(minimum, fallback);
        }

        const bottomSpacing = Math.max(0, Number(settings.bottomSpacing) || 0);
        const available = Math.floor(viewportHeight - top - bottomSpacing);
        let height = Math.max(minimum, available);

        if (Number.isFinite(settings.maxHeight) && settings.maxHeight > 0) {
            height = Math.min(height, Math.max(minimum, settings.maxHeight));
        }

        return height;
    },

    /**
     * Đồng bộ chiều cao khi resize cửa sổ, sidebar đổi chiều rộng,
     * hoặc khi màn hình gọi refresh() sau khi đóng/mở vùng tìm kiếm.
     * Trả về handle để dừng lắng nghe khi view bị hủy.
     */
    bindAutoHeight(id, options = {}) {
        const selector = String(id).startsWith('#') ? String(id) : '#' + id;
        const $grid = $(selector);
        let lastHeight = Number($grid.jqxGrid('height')) || 0;
        let frame = null;
        let observer = null;
        let parentWidth = null;
        let destroyed = false;

        const refreshNow = () => {
            if (destroyed || !$grid.length || !$grid[0].getClientRects().length) {
                return;
            }

            const height = this.getGridHeight(selector, options);

            if (lastHeight === height) {
                return;
            }

            $grid.jqxGrid({ height: height });
            lastHeight = height;
        };

        const refresh = () => {
            if (destroyed || frame !== null) {
                return;
            }

            frame = window.requestAnimationFrame(() => {
                frame = null;
                refreshNow();
            });
        };

        // Resize event không xảy ra khi sidebar chỉ thay đổi chiều rộng.
        $(window).on('resize', refresh);

        if (typeof ResizeObserver !== 'undefined' && $grid.parent().length) {
            observer = new ResizeObserver(entries => {
                const width = entries[0]?.contentRect?.width;

                // Bỏ qua thay đổi height của card do chính Grid gây ra.
                if (Number.isFinite(width) && width !== parentWidth) {
                    parentWidth = width;
                    refresh();
                }
            });

            observer.observe($grid.parent()[0]);
        }

        refresh();

        return {
            refresh,
            refreshNow,
            destroy() {
                destroyed = true;
                $(window).off('resize', refresh);

                if (frame !== null) {
                    window.cancelAnimationFrame(frame);
                    frame = null;
                }

                if (observer) {
                    observer.disconnect();
                }
            }
        };
    }
};
