<?php

declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\TableRegistry;
use Cake\Console\ConsoleInput;
use Throwable;


/**
 * CreateAdmin command.
 */
class CreateAdminCommand extends Command
{
    public static function defaultName(): string
    {
        return 'create_admin';
    }

    public function buildOptionParser(
        ConsoleOptionParser $parser
    ): ConsoleOptionParser {
        $parser = parent::buildOptionParser($parser);

        $parser->addOption('username', [
            'help' => 'Tên tài khoản quản trị',
            'default' => 'admin',
        ]);

        return $parser;
    }

    public function execute(
        Arguments $args,
        ConsoleIo $io
    ): ?int {
        $username = trim((string)$args->getOption('username'));

        if ($username === '') {
            $io->err('Username không được để trống.');

            return static::CODE_ERROR;
        }

        $tables = $this->getTableLocator();

        $users = $tables->get('Users');
        $roles = $tables->get('Roles');

        // Kiểm tra tài khoản đã tồn tại
        $existingUser = $users->find()
            ->where(['Users.username' => $username])
            ->first();

        if ($existingUser !== null) {
            $io->warning("Tài khoản {$username} đã tồn tại.");

            return static::CODE_ERROR;
        }

        // Tìm vai trò ADMIN
        $adminRole = $roles->find()
            ->where([
                'Roles.code' => 'ADMIN',
                'Roles.is_active' => 1,
            ])
            ->first();

        if ($adminRole === null) {
            $io->err('Không tìm thấy role ADMIN.');

            return static::CODE_ERROR;
        }

        // Nhập mật khẩu không hiển thị
        $password = $io->ask('Nhập mật khẩu Admin:');
        $confirmPassword = $io->ask('Nhập lại mật khẩu:');

        if (
            !is_string($password) ||
            strlen($password) < 5
        ) {
            $io->err('Mật khẩu phải có ít nhất 5 ký tự.');

            return static::CODE_ERROR;
        }

        if ($password !== $confirmPassword) {
            $io->err('Mật khẩu xác nhận không khớp.');

            return static::CODE_ERROR;
        }

        // Tạo User Entity
        // User::_setPassword() sẽ hash mật khẩu
        $user = $users->newEntity([
            'username' => $username,
            'password' => $password,
            'full_name' => 'System Administrator',
        ]);

        // Gán role thông qua association
        // Không lấy role từ dữ liệu request
        $user->set('roles', [$adminRole]);

        $connection = $users->getConnection();

        try {
            $connection->transactional(function () use ($users, $user): void {
                $users->saveOrFail($user, [
                    'associated' => ['Roles'],
                ]);
            });

            $io->success('Tạo tài khoản Admin thành công.');
            $io->out('Username: ' . $username);
            $io->out('Role: ADMIN');

            return static::CODE_SUCCESS;
        } catch (Throwable $e) {
            $io->err('Không thể tạo tài khoản Admin.');
            $io->err($e->getMessage());

            return static::CODE_ERROR;
        }
    }
}
