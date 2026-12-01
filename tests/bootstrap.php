<?php
declare(strict_types=1);

use Cake\Cache\Cache;
use Cake\Cache\Engine\ArrayEngine;
use Cake\Core\Configure;
use Cake\Utility\Security;

// Use explicit test configuration. Never load .env, app_local.php or a datasource.
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/paths.php';
require_once CORE_PATH . 'config/bootstrap.php';
require_once CAKE . 'functions.php';

Configure::write([
    'App' => [
        'encoding' => 'UTF-8',
        'namespace' => 'App',
        'fullBaseUrl' => 'http://localhost',
        'imageBaseUrl' => 'img/',
        'cssBaseUrl' => 'css/',
        'jsBaseUrl' => 'js/',
        'paths' => ['templates' => [ROOT . DS . 'templates' . DS]],
    ],
    'Api.errorActions' => require CONFIG . 'api.php',
    'Asset.cacheTime' => '+1 day',
    'Error' => ['log' => false],
    'Session' => [
        'defaults' => 'php',
        'ini' => ['session.save_path' => TMP],
    ],
]);
Cache::setConfig('_cake_translations_', ['className' => ArrayEngine::class]);
Security::setSalt('starter-tests-only');
session_id('cli');
