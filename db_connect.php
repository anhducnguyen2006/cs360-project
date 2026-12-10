<?php
// Authors: Anh Duc Nguyen, Nhan X. Nguyen, and John Shenasky
$readSetting = static function ($name, $default = '') {
    $value = getenv($name);
    if ($value === false || $value === '') {
        $value = $_SERVER[$name] ?? $default;
    }
    return is_string($value) && $value !== '' ? $value : $default;
};

$server = $readSetting('CLASSEXP_DB_HOST', 'cray.cs.gettysburg.edu');
$dbase = $readSetting('CLASSEXP_DB_NAME', 'f26_nguyan06');
$user = $readSetting('CLASSEXP_DB_USER', 'nguyan06');
$pass = $readSetting('CLASSEXP_DB_PASSWORD');

if ($pass === false || $pass === '') {
    $dbError = 'password_missing';
    error_log('ClassExp database password is not configured.');
    $db = null;
    return;
}

$dsn = "mysql:host=$server;dbname=$dbase;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

try {
    $db = new PDO($dsn, $user, $pass, $options);
    $dbError = null;
} catch (PDOException $e) {
    $dbError = 'connection_failed';
    error_log($e->getMessage());
    $db = null;
}