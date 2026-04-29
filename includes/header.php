<?php if (!isset($_SESSION)) session_start(); ?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>落とし物・忘れ物システム | 第一工科大学</title>
    <link rel="stylesheet" href="/lnf/css/style.css">
    <link rel="icon" type="image/x-icon" href="/lnf/favicon.ico">
</head>
<body>

<nav>
    <a href="/lnf/index.php" class="nav-brand">落とし物システム</a>
    <a href="/lnf/browse.php">拾得物一覧</a>

    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="/lnf/report.php">拾得物を報告</a>
        <a href="/lnf/dashboard.php">マイアカウント</a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="/lnf/admin.php">管理者</a>
        <?php endif; ?>
        <div class="nav-right">
            <a href="/lnf/logout.php">ログアウト (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
        </div>
    <?php else: ?>
        <div class="nav-right">
            <a href="/lnf/login.php">ログイン</a>
            <a href="/lnf/signup.php">新規登録</a>
        </div>
    <?php endif; ?>
</nav>

<div class="page">