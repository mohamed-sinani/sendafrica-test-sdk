<?php
require_once __DIR__ . '/vendor/autoload.php';

$config = [
    'sendafrica_api_key' => 'paste your api key here',
    'db_host' => 'localhost',
    'db_name' => 'sendafrica_test',
    'db_user' => 'root',
    'db_pass' => '',
];

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        global $config;
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']}",
            $config['db_user'],
            $config['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    return $pdo;
}

function client(): \SendAfrica\Client {
    static $client = null;
    if ($client === null) {
        global $config;
        $client = new \SendAfrica\Client($config['sendafrica_api_key']);
    }
    return $client;
}
