/** Chỉ chuyển thuật ngữ hiển thị. Giữ nguyên mã, biểu thức, tên danh mục và giá trị đầu vào. */
const PayrollResultTerms = (() => {
    'use strict';

    const messages = [
        ['Chưa có sản lượng của đơn vị trong kỳ.', 'Đơn vị chưa ghi nhận khối lượng công việc trong kỳ.'],
        ['Chưa có sản lượng phù hợp trong kỳ.', 'Chưa có khối lượng công việc phù hợp trong kỳ.'],
        ['Sản lượng giao dịch không hợp lệ.', 'Khối lượng công việc trong bản ghi không hợp lệ.'],
        ['Giao dịch #', 'Bản ghi #'],
        ['sai lịch sử, sản phẩm hoặc công đoạn', 'sai lịch sử công tác, công việc hoặc công đoạn'],
        ['kết quả sản lượng', 'kết quả phân tích công việc'],
        ['thiếu giờ hợp lệ hoặc có nhiều sản phẩm khác đơn vị đo', 'thiếu giờ hưởng lương hợp lệ hoặc có nhiều loại công việc'],
        ['Tiền tệ của quy trình khác sản phẩm.', 'Tiền tệ của quy trình khác tiền tệ của công việc.'],
        ['Công thức sản lượng', 'Công thức tính tiền theo khối lượng'],
        ['Sản lượng hoặc tiền sản phẩm âm.', 'Khối lượng công việc hoặc số tiền tính theo khối lượng bị âm.'],
        ['Tổng sản lượng hoặc tiền', 'Tổng khối lượng công việc hoặc số tiền'],
        ['Cấu hình hiệu suất', 'Định mức hiệu suất'],
        ['Nhập ít nhất một mức hiệu suất yêu cầu.', 'Nhập ít nhất một định mức hiệu suất.'],
        ['Trùng đơn giá cùng đơn vị, sản phẩm, phiên bản và ngày.', 'Đã có đơn giá cùng đơn vị, công việc, phiên bản và ngày hiệu lực.'],
        ['Sản phẩm cần công đoạn.', 'Công việc này yêu cầu khai báo công đoạn.'],
        ['Có sản lượng nhưng chưa lưu phân tích.', 'Đã ghi nhận khối lượng công việc nhưng chưa lưu kết quả phân tích.'],
        ['phân tích sản lượng', 'phân tích kết quả công việc'],
        ['giờ hưởng lương, sản lượng hoặc mức hiệu suất', 'giờ hưởng lương, khối lượng công việc hoặc định mức hiệu suất'],
        ['Nguồn sản phẩm', 'Nguồn dữ liệu công việc'],
        ['nguồn sản phẩm', 'nguồn dữ liệu công việc'],
        ['Các khoản sản phẩm và thưởng', 'Các khoản lương theo kết quả và thưởng'],
        ['nguồn tiền sản phẩm hoặc thưởng', 'nguồn lương theo kết quả hoặc thưởng']
    ];

    function message(text) {
        if (typeof text !== 'string') return text;
        for (const [original, display] of messages) {
            text = text.replaceAll(original, display);
        }
        return text;
    }

    const captions = {
        ProductQuantity: 'Khối lượng công việc cá nhân',
        ProductSalary: 'Lương theo khối lượng công việc',
        ProductGroupSalary: 'Phân bổ từ quỹ nhóm 1',
        ProductGroupSalary2: 'Phân bổ từ quỹ nhóm 2',
        ProductGroupType: 'Phân bổ quỹ nhóm 1',
        ProductGroup2Type: 'Phân bổ quỹ nhóm 2',
        ProductGroupPublicType: 'Quỹ chung của nhóm',
        CountProduct: 'Khối lượng công việc',
        EfficiencyRequest: 'Định mức hiệu suất'
    };

    function variable(item) {
        if (item.group !== 'Năng suất') return item;
        const caption = captions[item.name.split('_')[0]];
        const originalCaption = item.label.split(' – ')[0];
        const label = caption ? caption + item.label.slice(originalCaption.length) : item.label;
        const unit = item.unit === 'sản phẩm/giờ' ? 'đơn vị công việc/giờ' :
            item.unit === 'sản phẩm' ? 'đơn vị công việc' : item.unit;
        const source = item.source.replace('theo mã sản phẩm', 'theo mã công việc')
            .replace('V1 phân tích sản phẩm', 'V1 phân tích công việc');
        const description = item.description.replace('Tổng sản lượng cá nhân', 'Tổng khối lượng công việc cá nhân')
            .replace('Tổng tiền sản phẩm', 'Tổng tiền theo khối lượng công việc')
            .replace('Sản lượng trên giờ hưởng lương', 'Khối lượng công việc trên một giờ hưởng lương')
            .replace(originalCaption, caption ?? originalCaption).replace(item.source, source);

        return { ...item, label, unit, source, description, note: message(item.note) };
    }

    return { message, variable };
})();
