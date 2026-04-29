<?php
require_once 'config/db.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (empty($token)) {
    die('Invalid verification link.');
}

$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE verify_token = ? AND verified = 0");
mysqli_stmt_bind_param($stmt, 's', $token);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) === 0) {
    die('This link is invalid or already used.');
}

$stmt2 = mysqli_prepare($conn, "UPDATE users SET verified = 1, verify_token = NULL WHERE verify_token = ?");
mysqli_stmt_bind_param($stmt2, 's', $token);
mysqli_stmt_execute($stmt2);

header('Location: login.php?verified=1');
exit;