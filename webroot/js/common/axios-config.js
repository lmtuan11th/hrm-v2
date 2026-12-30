axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.timeout = 30000;

const csrfToken = document.querySelector('meta[name="csrfToken"]')?.content;

if (csrfToken) axios.defaults.headers.common['X-CSRF-Token'] = csrfToken;

HttpProgress.install(axios);
