<?php
// Authors: Anh Duc Nguyen, Nhan X. Nguyen, and John Shenasky
$server = getenv('CLASSEXP_DB_HOST') ?: 'cray.cs.gettysburg.edu';
$dbase = getenv('CLASSEXP_DB_NAME') ?: 'f26_nguyan06';
$user = getenv('CLASSEXP_DB_USER') ?: 'nguyan06';
$pass = getenv('CLASSEXP_DB_PASSWORD');

if ($pass === false || $pass === '') {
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
} catch (PDOException $e) {
    error_log($e->getMessage());
    $db = null;
}