(() => {
    'use strict';

    if (window.HttpProgress) return;

    const bar = document.getElementById('http-progress');
    const clients = new WeakSet();
    const pending = new Set();
    const showDelay = 120;
    const minimumVisible = 250;
    const finishDuration = 200;
    const errorDuration = 1200;
    let timer;
    let shownAt = null;
    let failed = false;

    function show() {
        shownAt = performance.now();
        bar.dataset.state = 'loading';
    }

    function reset() {
        clearTimeout(timer);
        pending.clear();
        shownAt = null;
        failed = false;
        delete bar.dataset.state;
    }

    function start(request = {}) {
        if (request.showProgress === false || pending.has(request)) return request;
        pending.add(request);
        if (pending.size === 1) {
            clearTimeout(timer);
            failed = false;
            if (shownAt === null) {
                timer = setTimeout(show, showDelay);
            } else {
                show();
            }
        }
        return request;
    }

    function settle(request, hasError) {
        if (!pending.delete(request)) return;
        failed ||= hasError;
        if (pending.size) return;

        clearTimeout(timer);
        if (failed) {
            bar.dataset.state = 'error';
            shownAt = performance.now();
            timer = setTimeout(reset, errorDuration);
        } else if (shownAt !== null) {
            bar.dataset.state = 'complete';
            const elapsed = performance.now() - shownAt;
            timer = setTimeout(reset, Math.max(finishDuration, minimumVisible - elapsed));
        }
    }

    function finish(request) {
        settle(request, false);
    }

    function error(request) {
        settle(request, true);
    }

    function install(client) {
        if (clients.has(client)) return;
        clients.add(client);

        // Axios creates a distinct config per dispatch and returns it on the response or error.
        client.interceptors.request.use(start);
        client.interceptors.response.use(response => {
            finish(response.config);
            return response;
        }, reason => {
            const request = reason?.config ?? reason?.response?.config;
            const status = reason?.response?.status;
            const failedRequest = !client.isCancel?.(reason) && reason?.code !== 'ERR_CANCELED'
                && (status >= 500 || ['ERR_NETWORK', 'ECONNABORTED', 'ETIMEDOUT'].includes(reason?.code));
            if (failedRequest) error(request);
            else finish(request);
            return Promise.reject(reason);
        });
    }

    window.addEventListener('pagehide', reset);
    window.HttpProgress = Object.freeze({ start, finish, error, reset, install });
})();
