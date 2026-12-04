(() => {
    'use strict';

    const form = '#formDutyCalendar';
    let request = 0;

    $(function () {
        const config = JSON.parse($('#DutyCalendarConfig').text());
        EmployeeLookup.init($(form).find('[data-employee-lookup]'), config.lookupUrl, 'employee-duties');
        FormSearch.bind(form, () => load(config));
        load(config);
    });

    async function load(config) {
        const version = ++request;
        $('#dutyCalendarStatus').text('Đang tải lịch…');
        $('#dutyCalendarTable').prop('hidden', true);
        try {
            const { data } = await axios.get(config.dataUrl, { params: FormSearch.getData(form) });
            if (version !== request) return;
            if (!data?.success) throw new Error(data?.message || 'Không thể tải lịch trực.');
            render(data, config);
            $('#dutyCalendarStatus').text(data.data.length ? 'Tháng ' + data.month : 'Không có lịch trực phù hợp.');
        } catch (error) {
            if (version === request) {
                $('#dutyCalendarStatus').text(error.response?.data?.message || error.message || 'Không thể tải lịch trực.');
            }
        }
    }

    function render(data, config) {
        const days = Array.from({ length: data.days }, (_, index) => index + 1);
        const employees = new Map();
        for (const row of data.data) {
            if (!employees.has(row.employee_id)) {
                const name = [row.employee_code, row.employee_name].filter(Boolean).join(' · ');
                employees.set(row.employee_id, { name: name || 'Nhân viên lịch sử', dates: new Map() });
            }
            const dates = employees.get(row.employee_id).dates;
            const day = Number(row.duty_date.slice(-2));
            const entries = dates.get(day) ?? [];
            entries.push(row);
            dates.set(day, entries);
        }

        const $header = $('<tr>').append($('<th scope="col">').text('Nhân viên'));
        for (const day of days) {
            $header.append($('<th scope="col">').text(String(day).padStart(2, '0')));
        }
        const $body = $('#dutyCalendarTable tbody').empty();
        for (const { name, dates } of employees.values()) {
            const $row = $('<tr>').append($('<th scope="row">').text(name));
            for (const day of days) {
                const $cell = $('<td>');
                for (const row of dates.get(day) ?? []) {
                    const status = Object.hasOwn(config.statuses, row.status) ? config.statuses[row.status] : '';
                    const url = new URL(config.listUrl, window.location.href);
                    url.searchParams.set('duty_id', row.id);
                    $cell.append($('<a>', { class: 'd-block', href: url.href })
                        .text([row.duty_type_name || 'Lịch trực', status].filter(Boolean).join(' · ')));
                }
                $row.append($cell);
            }
            $body.append($row);
        }
        $('#dutyCalendarTable thead').empty().append($header);
        $('#dutyCalendarTable').prop('hidden', employees.size === 0);
    }
})();
