<?php

// Default connection for a local Oracle MySQL Server. Environment variables can override it.
$host = getenv('MEMBERSHIP_DB_HOST') ?: '127.0.0.1';
$username = getenv('MEMBERSHIP_DB_USER') ?: 'root';
$password = getenv('MEMBERSHIP_DB_PASSWORD') ?: '';
$database = getenv('MEMBERSHIP_DB_NAME') ?: 'membership_management';
$port = (int)(getenv('MEMBERSHIP_DB_PORT') ?: 3306);
$mailFrom = getenv('MEMBERSHIP_MAIL_FROM') ?: '';

date_default_timezone_set('Asia/Colombo');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $username, $password, $database, $port);
    $conn->set_charset('utf8mb4');
    $conn->execute_query('SET time_zone = ?', [date('P')]);
} catch (mysqli_sql_exception $error) {
    error_log('Membership database: ' . $error->getMessage());
    http_response_code(503);
    exit('Database unavailable. Start MySQL and check config/config.php and the database import.');
}

