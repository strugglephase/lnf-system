<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config/db.php';
session_start();

$token     = trim($_GET['token'] ?? '');
$error     = '';
$success   = '';
$id        = null;
$full_name = '';

if (empty($token)) {
    header('Location: login.php');
    exit;
}

$safe_token = mysqli_real_escape_string($conn, $token);
$result     = mysqli_query($conn, "SELECT id, full_name FROM users WHERE reset_token = '$safe_token'");
$user       = mysqli_fetch_assoc($result);

if ($user) {
    $id        = $user['id'];
    $full_name = $user['full_name'];
} else {
    $error = 'このリンクは無効または期限切れです。もう一度お試しください。';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($password)) {
        $error = 'パスワードを入力してください。';
    } elseif (strlen($password) < 8) {
        $error = 'パスワードは8文字以上にしてください。';
    } elseif ($password !== $confirm) {
        $error = 'パスワードが一致しません。';
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $safe_hash     = mysqli_real_escape_string($conn, $password_hash);
        $updated = mysqli_query($conn,
            "UPDATE users SET password_hash = '$safe_hash', reset_token = NULL, reset_expires = NULL WHERE id = $id");
        if ($updated) {
            $success = 'パスワードを変更しました。ログインしてください。';
        } else {
            $error = 'エラーが発生しました。もう一度お試しください。';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <h2>パスワードリセット</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <p style="text-align:center; margin-top:16px; font-size:14px;">
            <a href="forgot-password.php">もう一度試す</a>
        </p>
    <?php elseif ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <p style="text-align:center; margin-top:16px; font-size:14px;">
            <a href="login.php">ログインする</a>
        </p>
    <?php else: ?>
        <p style="font-size:14px; color:#666; margin-bottom:20px;">
            こんにちは、<?= htmlspecialchars($full_name) ?>さん。新しいパスワードを入力してください。
        </p>
        <form method="POST">
            <label>新しいパスワード</label>
            <input type="password" name="password" required>
            <label>パスワード確認</label>
            <input type="password" name="confirm_password" required>
            <button type="submit" style="width:100%;">パスワードを変更する</button>
        </form>
    <?php endif; ?>

    <p style="text-align:center; margin-top:16px; font-size:14px;">
        <a href="login.php">← ログインに戻る</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>