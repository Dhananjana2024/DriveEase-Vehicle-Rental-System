<?php
date_default_timezone_set('Asia/Colombo');
try {
    $db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=DriveEase_DB;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    exit('Start MySQL, import DriveEase_DB.sql once and check your settings in config.php.');
}
