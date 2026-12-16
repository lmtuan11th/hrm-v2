(() => {
    'use strict';

    $(function () {
        AttendanceInputs.init([
            ['code', 'Mã chuyến', 115], ...AttendanceInputs.employeeColumns,
            ['business_trip_name', 'Tên chuyến công tác', 200], ['status', 'Trạng thái', 130],
            ['date_start_actual', 'Bắt đầu thực tế', 178], ['date_end_actual', 'Kết thúc thực tế', 178],
            ['date_from_plan', 'Bắt đầu dự kiến', 178], ['date_end_plan', 'Kết thúc dự kiến', 178],
            ['address', 'Địa điểm', 180], ['current_approver_name', 'Người duyệt', 160]
        ], ({ form, labels, api, request, report }) => {
            const levels = ['countries', 'provinces', 'districts', 'wards'];
            const dropdown = type => $(form).find('[data-source="' + type + '"]');
            let generation = 0;
            let binding = false;

            async function children(type, parent) {
                if (!parent || Number(parent) <= 0 || Number(parent) > 2147483647 || !Number.isInteger(Number(parent))) return [];
                return (await request(axios.get(api.addressOptions, { params: { type, parent_id: parent } }))).data;
            }

            levels.slice(0, -1).forEach((type, index) => {
                dropdown(type).on('change', async () => {
                    if (binding) return;
                    const token = ++generation;
                    const next = levels[index + 1];
                    const parent = JqxCommon.getDropdown(dropdown(type));
                    binding = true;
                    for (const child of levels.slice(index + 1)) {
                        JqxCommon.setDropdown(dropdown(child), null);
                        AttendanceConfigurationFields.options(dropdown(child).parent(), {});
                    }
                    binding = false;
                    try {
                        const rows = await children(next, parent);
                        if (generation === token) AttendanceConfigurationFields.options(dropdown(next).parent(), { [next]: rows });
                    } catch (error) {
                        if (generation === token) report(error);
                    }
                });
            });
            return {
                access(record, permissions) {
                    const approved = Object.keys(labels.status).some(value =>
                        value.toLowerCase() === record?.status?.trim().toLowerCase());
                    const locked = approved && !permissions.approve;
                    return {
                        ...permissions, approve: permissions.approve && !record?.status,
                        edit: permissions.edit && !locked, delete: permissions.delete && !locked
                    };
                },
                async prepare(record) {
                    ++generation;
                    const [provinces, districts, wards] = await Promise.all([
                        children('provinces', record.country_id), children('districts', record.province_id),
                        children('wards', record.district_id)
                    ]);
                    binding = true;
                    return { provinces, districts, wards };
                },
                bound() { binding = false; }
            };
        });
    });
})();
