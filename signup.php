<?php
require_once 'config/db.php';
require_once 'config/mail.php';
session_start();

$error   = '';
$success = '';
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_number = trim($_POST['student_number']);
    $full_name      = trim($_POST['full_name']);
    $email          = trim($_POST['email']);
    $password       = $_POST['password'];
    $confirm        = $_POST['confirm_password'];

    if (empty($student_number) || empty($full_name) || empty($email) || empty($password)) {
        $error = '全ての項目を入力してください。';
   // } elseif (!str_ends_with($email, '@ueno.daiichi-koudai.ac.jp')) {
    //    $error = '大学メール（@ueno.daiichi-koudai.ac.jp）を使用してください。';
    } elseif ($password !== $confirm) {
        $error = 'パスワードが一致しません。';
    } elseif (strlen($password) < 8) {
        $error = 'パスワードは8文字以上にしてください。';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE student_number = ?");
        mysqli_stmt_bind_param($stmt, 's', $student_number);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'この学籍番号はすでに登録されています。';
        } else {
            $stmt2 = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt2, 's', $email);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_store_result($stmt2);

            if (mysqli_stmt_num_rows($stmt2) > 0) {
                $error = 'このメールアドレスはすでに登録されています。';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $verify_token  = bin2hex(random_bytes(32));

                $stmt3 = mysqli_prepare($conn,
                    "INSERT INTO users (student_number, email, password_hash, full_name, verify_token)
                     VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt3, 'sssss',
                    $student_number, $email, $password_hash, $full_name, $verify_token);

                if (mysqli_stmt_execute($stmt3)) {
                    $verify_link = "https://lnf.struggleage.com/verify.php?token=" . $verify_token;
                    $subject     = "【落とし物システム】メール認証";
                    $message     = "こんにちは、{$full_name}さん\n\n以下のリンクをクリックしてアカウントを認証してください：\n\n{$verify_link}\n\nこのメールに心当たりがない場合は無視してください。\n\n第一工科大学 落とし物システム";
                    sendMail($email, $subject, $message);
                    $success = '登録完了！メールを確認して認証リンクをクリックしてください。';
                } else {
                    $error = 'エラーが発生しました。もう一度お試しください。';
                }
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <h2>アカウント作成</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>学籍番号 (Student Number)</label>
        <input type="text" name="student_number" placeholder="例: 25TE424" required>

        <label>氏名 (Full Name)</label>
        <input type="text" name="full_name" required>

        <label>大学メール (University Email)</label>
        <input type="email" name="email" placeholder="25TE424@ueno.daiichi-koudai.ac.jp" required>

        <label>パスワード (Password)</label>
        <input type="password" name="password" required>

        <label>パスワード確認 (Confirm Password)</label>
        <input type="password" name="confirm_password" required>

        <button type="submit" style="width:100%;">アカウント作成</button>
    </form>

    <p style="text-align:center; margin-top:16px; font-size:14px;">
        アカウントをお持ちの方は <a href="login.php">ログイン</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>