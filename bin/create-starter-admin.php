<?php
declare(strict_types=1);

use App\Application;
use App\Service\PermissionService;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\TableRegistry;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$usage = 'Usage: php bin/create-starter-admin.php <database> <username> (two password lines on stdin)';
if ($argc === 2 && $argv[1] === '--help') {
    fwrite(STDOUT, $usage . PHP_EOL);
    exit(0);
}
if (
    $argc !== 3
    || !preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $argv[1])
    || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}\z/', $argv[2])
    || stream_isatty(STDIN)
) {
    fwrite(STDERR, $usage . PHP_EOL);
    exit(1);
}

// Read at most 72 bytes plus the line ending. The current password hasher uses bcrypt.
$passwordLine = fgets(STDIN, 76);
$confirmationLine = fgets(STDIN, 76);
if ($passwordLine === false || $confirmationLine === false) {
    fwrite(STDERR, 'Provide the password and confirmation through a hidden-input launcher.' . PHP_EOL);
    exit(1);
}

$password = rtrim($passwordLine, "\r\n");
$confirmation = rtrim($confirmationLine, "\r\n");
unset($passwordLine, $confirmationLine);
if (
    strlen($password) > 72 || !mb_check_encoding($password, 'UTF-8')
    || mb_strlen($password, 'UTF-8') < 12 || str_contains($password, "\0")
    || !hash_equals($password, $confirmation)
) {
    fwrite(STDERR, 'Use a matching password of at least 12 characters and at most 72 UTF-8 bytes.' . PHP_EOL);
    exit(1);
}
unset($confirmation);

try {
    require dirname(__DIR__) . '/vendor/autoload.php';
    (new Application(dirname(__DIR__) . '/config'))->bootstrap();

    $connection = ConnectionManager::get('default');
    $driver = $connection instanceof Connection ? $connection->getWriteDriver() : null;
    if (
        !$connection instanceof Connection
        || !$driver instanceof Mysql
        || $connection->getReadDriver() !== $driver
        || ($driver->config()['database'] ?? null) !== $argv[1]
    ) {
        fwrite(STDERR, 'Configure a single MySQL/MariaDB datasource matching the requested database.' . PHP_EOL);
        exit(1);
    }

    $tables = TableRegistry::getTableLocator();
    $users = $tables->get('Users', ['connection' => $connection]);
    $roles = $tables->get('Roles', ['connection' => $connection]);
    $userRoles = $tables->get('UserRoles', ['connection' => $connection]);
    $user = $users->newEntity([
        'username' => $argv[2],
        'password' => $password,
        'full_name' => 'System Administrator',
    ]);
    unset($password);
    $user->set('is_active', true);

    $created = $connection->transactional(function () use ($roles, $users, $userRoles, $user): bool {
        $role = $roles->find()
            ->where(['Roles.code' => PermissionService::ADMIN_ROLE, 'Roles.is_active' => true])
            ->useWriteRole()
            ->epilog('FOR UPDATE')
            ->first();
        if ($role === null || $userRoles->exists(['role_id' => $role->id])) {
            return false;
        }
        if ($users->exists(['username' => $user->username])) {
            return false;
        }

        $users->saveOrFail($user, ['associated' => [], 'atomic' => false]);
        $membership = $userRoles->newEntity(['user_id' => $user->id, 'role_id' => $role->id]);
        $userRoles->saveOrFail($membership, ['associated' => [], 'atomic' => false]);

        return true;
    });
} catch (Throwable) {
    fwrite(STDERR, 'Administrator creation failed. Verify the datasource, schema and seed.' . PHP_EOL);
    exit(1);
}

if (!$created) {
    fwrite(STDERR, 'Requires an active ADMIN role without members and a new username.' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'Initial administrator created.' . PHP_EOL);
