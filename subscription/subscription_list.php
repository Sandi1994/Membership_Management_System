<?php
require_once __DIR__ . '/subscription_store.php';
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: subscription_view.php' . ($query !== '' ? '?' . $query : ''), true, 301);
exit;
