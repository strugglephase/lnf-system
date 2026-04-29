<?php
require_once 'config/db.php';
require_once 'config/mail.php';
session_start();

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error = 'メールアドレスを入力してください。';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, full_name FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            mysqli_stmt_bind_result($stmt, $id, $full_name);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_free_result($stmt);
            mysqli_stmt_close($stmt);

        if (!$id) {
            $success = 'メールを送信しました。受信トレイを確認してください。';
        } else {
            $reset_token   = bin2hex(random_bytes(32));
            $reset_expires = date('Y-m-d H:i:s', strtotime('+24 hour'));

            $stmt2 = mysqli_prepare($conn,
                "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, 'ssi', $reset_token, $reset_expires, $id);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);

            $reset_link = "https://lnf.struggleage.com/reset-password.php?token=" . $reset_token;
            $subject    = "【落とし物システム】パスワードリセット";
            $message    = "こんにちは、{$full_name}さん\n\n以下のリンクからパスワードをリセットしてください：\n\n{$reset_link}\n\nこのリンクは1時間有効です。\n\nこのメールに心当たりがない場合は無視してください。\n\n第一工科大学 落とし物システム";
            sendMail($email, $subject, $message);

            $success = 'メールを送信しました。受信トレイを確認してください。';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <h2>パスワードを忘れた方</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <p style="font-size:14px; color:#666; margin-bottom:20px;">
        登録したメールアドレスを入力してください。パスワードリセット用のリンクを送信します。
    </p>
    <form method="POST">
        <label>大学メール (University Email)</label>
        <input type="email" name="email" placeholder="25TE424@ueno.daiichi-koudai.ac.jp" required>
        <button type="submit" style="width:100%;">リセットリンクを送信</button>
    </form>
    <?php endif; ?>

    <p style="text-align:center; margin-top:16px; font-size:14px;">
        <a href="login.php">← ログインに戻る</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>