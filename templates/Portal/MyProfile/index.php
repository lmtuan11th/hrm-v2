<?php
declare(strict_types=1);

$this->assign('title', 'Thông tin cá nhân');
$person = $profile['personal'];
$work = $profile['work'];
$groups = [
    'personal' => ['Thông tin cơ bản', 'user', 'teal', [
        'nick_name' => 'Tên thường gọi', 'gender' => 'Giới tính', 'dob' => 'Ngày sinh',
        'nationality' => 'Quốc tịch', 'status' => 'Tình trạng làm việc',
    ]],
    'contact' => ['Liên hệ và địa chỉ', 'phone', 'blue', [
        'mobile_phone' => 'Di động', 'business_phone' => 'Điện thoại công việc', 'home_phone' => 'Điện thoại nhà',
        'business_email' => 'Email công việc', 'private_email' => 'Email cá nhân',
        'permanent_address' => 'Thường trú', 'temporary_address' => 'Tạm trú',
    ]],
    'work' => ['Công việc và tổ chức', 'briefcase', 'green', [
        'date_employment' => 'Ngày vào làm', 'date_end_probation' => 'Kết thúc thử việc',
        'org_structure' => 'Đơn vị', 'location' => 'Địa điểm làm việc', 'position' => 'Vị trí',
        'job_title' => 'Chức danh', 'employee_type' => 'Loại nhân viên', 'employee_group' => 'Nhóm nhân viên',
        'direct_supervisor' => 'Quản lý trực tiếp', 'senior_manager' => 'Quản lý cấp cao',
    ]],
    'insurance' => ['Bảo hiểm cá nhân', 'shield', 'pink', [
        'social_ins_no' => 'Mã BHXH', 'status_book_social' => 'Trạng thái sổ BHXH',
        'social_ins_register_date' => 'Đăng ký BHXH', 'unemployment_ins_register_date' => 'Đăng ký BHTN',
        'social_ins_issued_date' => 'Ngày cấp sổ', 'social_ins_issued_place' => 'Nơi cấp',
    ]],
];
?>
<div class="personal-page">
    <header class="personal-card personal-header">
        <span class="portal-avatar" aria-hidden="true">
            <?php if ($person['avatar']) : ?>
                <?= $this->Html->image('/' . $person['avatar'], ['alt' => '']) ?>
            <?php else : ?>
                <?= h(mb_strtoupper(mb_substr(trim((string)$person['employee_name']), 0, 1))) ?>
            <?php endif; ?>
        </span>
        <div>
            <h1><?= h($person['employee_name'] ?: '—') ?></h1>
            <span><?= h(implode(' · ', array_filter([$person['code'], $work['job_title'], $work['org_structure']]))) ?></span>
        </div>
    </header>
    <div class="personal-grid">
        <?php foreach ($groups as $key => [$title, $icon, $color, $labels]) : ?>
            <section class="personal-card">
                <h2><i class="feather icon-<?= h($icon) ?> <?= h($color) ?>" aria-hidden="true"></i><?= h($title) ?></h2>
                <?php if ($key === 'work' && $profile['history_conflict']) : ?>
                    <p class="personal-warning">Có nhiều giai đoạn cùng hiệu lực. Vui lòng liên hệ nhân sự để đối chiếu.</p>
                <?php endif; ?>
                <?= $this->element('Portal/fields', ['values' => $profile[$key], 'labels' => $labels]) ?>
            </section>
        <?php endforeach; ?>
        <section class="personal-card">
            <h2><i class="feather icon-clock blue" aria-hidden="true"></i>Quá trình công tác</h2>
            <?php if (!$profile['history']) : ?>
                <p>Chưa có lịch sử công tác.</p>
            <?php endif; ?>
            <ol class="personal-timeline">
                <?php foreach ($profile['history'] as $entry) : ?>
                    <li class="is-<?= h($entry['status']) ?>">
                        <?= $this->element('Portal/status', ['status' => $entry['status']]) ?>
                        <?= $this->element('Portal/fields', [
                            'values' => $entry + $entry['work'],
                            'labels' => [
                                'date_effective' => 'Từ ngày', 'date_expiry' => 'Đến ngày',
                                'org_structure' => 'Đơn vị', 'location' => 'Địa điểm',
                                'position' => 'Vị trí', 'job_title' => 'Chức danh',
                                'rotation' => 'Mã loại điều chuyển',
                            ],
                        ]) ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
        <section class="personal-card">
            <h2><i class="feather icon-file-text orange" aria-hidden="true"></i>Hồ sơ giấy tờ</h2>
            <?php $counts = $profile['document_counts']; ?>
            <p><?= h($counts['total']) ?> yêu cầu · <?= h($counts['submitted']) ?> đã nộp · <?= h($counts['missing']) ?> còn thiếu</p>
            <?php foreach ($profile['documents'] as $document) : ?>
                <div class="personal-document">
                    <span><?= h($document['name'] ?: '—') ?></span>
                    <?= $this->element('Portal/status', ['status' => $document['submitted'] ? 'submitted' : 'missing']) ?>
                </div>
            <?php endforeach; ?>
        </section>
        <section class="personal-card">
            <h2><i class="feather icon-book-open purple" aria-hidden="true"></i>Học vấn và văn bằng</h2>
            <?= $this->element('Portal/fields', [
                'values' => $profile['education'],
                'labels' => ['education' => 'Trình độ học vấn', 'graduation' => 'Văn bằng'],
            ]) ?>
            <?php foreach ($profile['qualifications'] as $qualification) : ?>
                <div class="personal-record">
                    <?= $this->element('Portal/fields', [
                        'values' => $qualification,
                        'labels' => ['graduation' => 'Văn bằng', 'subject' => 'Chuyên ngành', 'academy' => 'Cơ sở đào tạo',
                            'year' => 'Năm tốt nghiệp', 'grade' => 'Xếp loại'],
                    ]) ?>
                </div>
            <?php endforeach; ?>
        </section>
        <section class="personal-card">
            <h2><i class="feather icon-award orange" aria-hidden="true"></i>Chứng chỉ</h2>
            <?php if (!$profile['certificates']) : ?>
                <p>Chưa có chứng chỉ.</p>
            <?php endif; ?>
            <?php foreach ($profile['certificates'] as $certificate) : ?>
                <div class="personal-record">
                    <?php if ($certificate['expired']) : ?>
                        <?= $this->element('Portal/status', ['status' => 'expired']) ?>
                    <?php endif; ?>
                    <?= $this->element('Portal/fields', [
                        'values' => $certificate + ['kind' => $certificate['is_practicing'] ? 'Chứng chỉ hành nghề' : null],
                        'labels' => ['code' => 'Mã chứng chỉ', 'kind' => 'Loại', 'speciality' => 'Chuyên môn',
                            'place_issue' => 'Nơi cấp', 'date_issue' => 'Ngày cấp', 'date_expired' => 'Ngày hết hạn'],
                    ]) ?>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>
