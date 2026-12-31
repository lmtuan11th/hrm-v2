<?php

/** @var array<string, mixed>|null $account */
if ($account === null) {
    return;
}

$displayName = (string)$account['name'];
$username = (string)($account['username'] ?? '');
$email = (string)($account['email'] ?? '');
$avatarPath = $account['avatar_path'];
$firstLetter = mb_strtoupper(mb_substr($displayName, 0, 1, 'UTF-8'), 'UTF-8');
?>
<ul class="nav-right">
    <li class="user-profile header-notification">
        <div class="dropdown-primary dropdown">
            <a class="dropdown-toggle d-flex align-items-center"
                href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <?php if ($avatarPath !== null): ?>
                    <img src="<?= h($this->Url->build('/' . $avatarPath)) ?>" class="img-radius header-account-avatar" alt="Ảnh đại diện">
                <?php else: ?>
                    <span class="img-radius header-account-avatar header-account-avatar-text" aria-hidden="true"><?= h($firstLetter) ?></span>
                <?php endif; ?>

                <span class="header-account-name"><?= h($displayName) ?></span>
                <i class="feather icon-chevron-down" aria-hidden="true"></i>
            </a>

            <ul class="show-notification profile-notification dropdown-menu dropdown-menu-right" data-dropdown-in="fadeIn" data-dropdown-out="fadeOut">
                <li class="header-account-summary">
                    <strong><?= h($displayName) ?></strong>
                    <?php if ($username !== ''): ?>
                        <small class="d-block text-muted">@<?= h($username) ?></small>
                    <?php endif; ?>
                    <?php if ($email !== ''): ?>
                        <small class="d-block text-muted"><?= h($email) ?></small>
                    <?php endif; ?>
                </li>
                <?php if ($account['can_portal']): ?>
                    <li>
                        <a href="<?= h($this->Url->build(['_name' => 'portal_home'])) ?>">
                            <i class="feather icon-home" aria-hidden="true"></i> Cổng nhân viên
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <?= $this->Form->postLink(
                        '<i class="feather icon-log-out" aria-hidden="true"></i> Đăng xuất',
                        ['_name' => 'logout'],
                        ['escape' => false]
                    ) ?>
                </li>
            </ul>
        </div>
    </li>
</ul>
