<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;
use Authentication\PasswordHasher\DefaultPasswordHasher;

/**
 * User Entity
 *
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string|null $email
 * @property string $full_name
 * @property bool $is_active
 * @property \Cake\I18n\DateTime|null $last_login
 * @property \Cake\I18n\DateTime|null $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\UserRole[] $user_roles
 */
class User extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */

    protected array $_accessible = [
        'username' => true,
        'password' => true,
        'email' => true,
        'full_name' => true,

        // Các trường nhạy cảm không cho mass assignment mặc định
        'is_active' => false,
        'last_login' => false,

        'created' => false,
        'modified' => false,

        // Không cho phép tự gán vai trò từ request
        'user_roles' => false,
        'roles' => false,
    ];

    protected array $_hidden = [
        'password',
    ];

    protected function _setPassword(?string $password): ?string
    {
        if ($password === null || $password === '') {
            return $password;
        }

        return (new DefaultPasswordHasher())->hash($password);
    }
}
