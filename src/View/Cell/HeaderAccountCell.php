<?php

declare(strict_types=1);

namespace App\View\Cell;

use App\Service\Portal\PortalIdentity;
use Authorization\IdentityInterface;
use Cake\Log\Log;
use Cake\View\Cell;
use Throwable;

/**
 * Thong tin tai khoan dang nhap o header.
 * Khong truy cap session tuy bien / khong hien du lieu mau.
 * Moi trang chi doc user ID da duoc Authentication xac minh.
 */
final class HeaderAccountCell extends Cell
{
    public function display(): void
    {
        $identity = $this->request->getAttribute('identity');

        if (!is_object($identity) || !method_exists($identity, 'getIdentifier')) {
            $this->set('account', null);

            return;
        }

        $identifier = $identity->getIdentifier();
        $userId = (is_int($identifier) || (is_string($identifier) && ctype_digit($identifier)))
            ? (int)$identifier
            : 0;

        if ($userId <= 0) {
            $this->set('account', null);

            return;
        }

        $account = [
            'id' => $userId,
            'username' => $this->identityField($identity, 'username'),
            'name' => $this->firstNonEmpty([
                $this->identityField($identity, 'full_name'),
                $this->identityField($identity, 'display_name'),
                $this->identityField($identity, 'name'),
                $this->identityField($identity, 'username'),
            ]),
            'email' => $this->identityField($identity, 'email'),
            'avatar_path' => null,
            'can_portal' => false,
        ];

        // Luon kiem tra bang Users theo ID thuc su dang dang nhap.
        // Khong lay ID tu query string, request body hay ten dang nhap client.
        try {
            $usersTable = $this->fetchTable('Users');
            $userColumns = $usersTable->getSchema();
            $wanted = [
                'id',
                'username',
                'employee_id',
                'full_name',
                'display_name',
                'name',
                'email',
                'picture',
                'avatar',
                'avatar_url',
            ];
            $select = array_values(array_filter(
                $wanted,
                static fn(string $name): bool => $userColumns->hasColumn($name)
            ));

            if (in_array('id', $select, true)) {
                $user = $usersTable
                    ->find()
                    ->select($select)
                    ->where(['Users.id' => $userId])
                    ->enableHydration(false)
                    ->first();

                if (is_array($user)) {
                    if (!empty($user['employee_id']) && $identity instanceof IdentityInterface) {
                        $account['can_portal'] = $identity->can('access', (new PortalIdentity())->resolve($userId));
                    }
                    $account['username'] = $this->firstNonEmpty([
                        $user['username'] ?? null,
                        $account['username'],
                    ]);
                    $account['name'] = $this->firstNonEmpty([
                        $user['full_name'] ?? null,
                        $user['display_name'] ?? null,
                        $user['name'] ?? null,
                        $account['name'],
                    ]);
                    $account['email'] = $this->firstNonEmpty([
                        $user['email'] ?? null,
                        $account['email'],
                    ]);
                    $account['avatar_path'] = $this->publicAvatarPath(
                        $this->firstNonEmpty([
                            $user['picture'] ?? null,
                            $user['avatar'] ?? null,
                            $user['avatar_url'] ?? null,
                        ])
                    );
                }
            }
        } catch (Throwable) {
            // Header khong duoc lam hong toan bo trang khi profile DB co su co.
            // Thong tin session da xac thuc van duoc su dung de hien ten.
            Log::warning('HeaderAccountCell: Unable to load profile for signed-in user.');
        }

        $account['name'] = $this->firstNonEmpty([
            $account['name'],
            $account['username'],
            'Tài khoản #' . $userId,
        ]);

        $this->set('account', $account);
    }

    private function identityField(object $identity, string $field): ?string
    {
        if (!is_callable([$identity, 'get'])) {
            return null;
        }

        return $this->firstNonEmpty([$identity->get($field)]);
    }

    private function firstNonEmpty(array $values): ?string
    {
        foreach ($values as $value) {
            if (!is_scalar($value)) {
                continue;
            }

            $text = trim((string)$value);
            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    /**
     * Chi nhan avatar dang file noi bo trong webroot; khong tin URL tu DB.
     * Neu khong tim thay anh se hien chu cai dai dien (khong gay 404).
     */
    private function publicAvatarPath(?string $picture): ?string
    {
        if ($picture === null) {
            return null;
        }

        $path = str_replace('\\', '/', trim($picture));
        $path = ltrim($path, '/');
        $path = preg_replace('~^webroot/~i', '', $path) ?? '';

        if (
            $path === '' ||
            preg_match('~(^|/)\.\.(/|$)~', $path) ||
            preg_match('~(^|/)\.~', $path) ||
            str_contains($path, ':') ||
            str_contains($path, '?') ||
            str_contains($path, '#')
        ) {
            return null;
        }

        $localFile = WWW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (!is_file($localFile)) {
            return null;
        }

        return $path;
    }
}
