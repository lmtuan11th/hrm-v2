<?php
declare(strict_types=1);

namespace App\Test\TestCase\Config;

use PHPUnit\Framework\TestCase;

class ApplicationConfigurationTest extends TestCase
{
    public function testInstanceConfigIsolatesCookiesAuthCacheAndLogs(): void
    {
        $original = $_SERVER['APP_INSTANCE_KEY'] ?? null;
        try {
            $_SERVER['APP_INSTANCE_KEY'] = 'hrm_v2_dev';
            $first = require CONFIG . 'app.php';
            $_SERVER['APP_INSTANCE_KEY'] = 'hrm_v2';
            $second = require CONFIG . 'app.php';
        } finally {
            if ($original === null) {
                unset($_SERVER['APP_INSTANCE_KEY']);
            } else {
                $_SERVER['APP_INSTANCE_KEY'] = $original;
            }
        }

        self::assertSame('HRM_V2_SESSION', $first['Session']['cookie']);
        self::assertNotSame($first['Session']['cookie'], $second['Session']['cookie']);
        self::assertNotSame($first['Security']['csrf']['cookieName'], $second['Security']['csrf']['cookieName']);
        self::assertNotSame($first['Authentication']['sessionKey'], $second['Authentication']['sessionKey']);
        self::assertNotSame($first['Log']['error']['file'], $second['Log']['error']['file']);
        foreach ($first['Cache'] as $key => $settings) {
            self::assertStringStartsWith('hrm_v2_', $settings['prefix']);
            self::assertNotSame($settings['prefix'], $second['Cache'][$key]['prefix']);
        }
    }
}
