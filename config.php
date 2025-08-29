<?php
$DB_HOST = 'sql306.infinityfree.com';
$DB_NAME = 'if0_39818727_init_db';
$DB_USER = 'if0_39818727';
$DB_PASS = 'leaderwolf5357';

$MANAGER_KEY = 'Sultanus@MovieClub5357';

// PDO connection
$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
];
try {
  $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS, $options);
} catch (Exception $e) {
  http_response_code(500);
  echo '<h1>Database connection failed</h1>';
  echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
  exit;
}
?>
