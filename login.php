<?php

require_once 'config/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $student_number = trim($_POST['student_number']);
    $password       = $_POST['password'];

    if (empty($student_number) || empty($password)) {
        $error = 'All fields are required.';
    } else {

        $stmt = mysqli_prepare($conn, "SELECT id, password_hash, verified, role, full_name FROM users WHERE student_number = ?");
        mysqli_stmt_bind_param($stmt, 's', $student_number);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $id, $password_hash, $verified, $role, $full_name);
        mysqli_stmt_fetch($stmt);

        if (!$id) {
            $error = 'Student number not found.';
        } elseif (!password_verify($password, $password_hash)) {
            $error = 'Incorrect password.';
        } elseif ($verified == 0) {
            $error = 'Please verify your email before logging in.';
        } else {
            $_SESSION['user_id']   = $id;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role']      = $role;

            if ($role === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        }
    }
}
require_once 'includes/header.php';
?>

<div class="auth-container">
    <h2>ログイン</h2>

    <?php if (isset($_GET['verified'])): ?>
        <div class="alert alert-success">メール認証が完了しました。ログインしてください。</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>学籍番号 (Student Number)</label>
        <input type="text" name="student_number" placeholder="例: 25TE424" required>

        <label>パスワード (Password)</label>
        <input type="password" name="password" required>

        <button type="submit" style="width:100%;">ログイン</button>
    </form>

    <p style="text-align:center; margin-top:16px; font-size:14px;">
        アカウントをお持ちでない方は <a href="signup.php">新規登録</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>