<?php
// Reuse the group session and account validation. Buffer accidental whitespace.
ob_start();
require_once __DIR__ . '/account-auth.php';
ob_end_clean();
function requireAdmin() {
    global $conn;
    $user = currentUser($conn);
    if (!$user) { header('Location: ../../login.html'); exit; }
    if ($user['Account_Role'] !== 'Admin') { http_response_code(403); exit('Access denied.'); }
}
function e($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url); exit; }
function verifyCsrfToken() {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) { http_response_code(403); exit('Invalid security token.'); }
}
// Use the same database configuration as the group MySQLi connection.
try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Database connection failed.'); }
