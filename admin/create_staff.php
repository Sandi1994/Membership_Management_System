<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/account.php';
$roles = ['manager' => MANAGER, 'staff' => STAFF];
$role = $roles[$argv[1] ?? ''] ?? null;
if ($argc !== 5 || !$role) {
    fwrite(STDERR, "Usage: php scripts/create_staff.php manager|staff <email> <first-name> <last-name>\n");
    exit(1);
}

require_once __DIR__ . '/../config/config.php';
[, , $email, $first, $last] = $argv;
fwrite(STDOUT, 'Enter a password with at least 8 characters, including upper and lower case, a digit and a symbol: ');
$password = rtrim((string)fgets(STDIN), "\r\n");
try {
    validate_account_details($first, $last, $email, $password);
    $user = create_account($conn, $first, $last, $email, $password, $role);
    fwrite(STDOUT, "Account created. User number {$user['user_no']}.\n");
} catch (DomainException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (mysqli_sql_exception $error) {
    fwrite(STDERR, $error->getCode() === 1062
        ? "The email address is already registered.\n" : "Could not create the staff account. Check the PHP error log.\n");
    error_log($error->getMessage());
    exit(1);
}

