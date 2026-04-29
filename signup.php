<?php
require_once 'config/db.php';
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
        $error = 'All fields are required.';
    } elseif (!str_ends_with($email, '@ueno.daiichi-koudai.ac.jp')) {
        $error = 'You must use your university email (@ueno.daiichi-koudai.ac.jp).';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE student_number = ?");
        mysqli_stmt_bind_param($stmt, 's', $student_number);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'That student number is already registered.';
        } else {
            $stmt2 = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt2, 's', $email);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_store_result($stmt2);

            if (mysqli_stmt_num_rows($stmt2) > 0) {
                $error = 'That email is already registered.';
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
                    $message     = "Hi $full_name,\n\nClick below to verify:\n$verify_link";
                    $headers     = "From: noreply@ueno.daiichi-koudai.ac.jp";
                    mail($email, $subject, $message, $headers);
                    $success = 'Account created! Check your email to verify your account.';
                } else {
                    $error = 'Something went wrong. Please try again.';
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