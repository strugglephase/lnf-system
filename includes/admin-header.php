<?php if (!isset($_SESSION)) session_start(); ?>
<?php if (!isset($_SESSION)) session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LNF Admin</title>
    <link rel="stylesheet" href="/lnf/css/style.css">
    <style>
        body { background: #f0f2f5; }
        nav {
            background: #1a1a2e;
            padding: 0 24px;
            display: flex;
            align-items: center;
            gap: 4px;
            height: 52px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        nav a {
            color: rgba(255,255,255,0.75);
            font-size: 14px;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            transition: background 0.15s;
        }
        nav a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            text-decoration: none;
        }
        .admin-brand {
            font-size: 16px;
            font-weight: 700;
            color: white;
            margin-right: 16px;
        }
        .nav-right {
            margin-left: auto;
            display: flex;
            gap: 4px;
        }
        .admin-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 28px 24px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px 24px;
            min-width: 150px;
            text-align: center;
            border: 1px solid #e8e8e8;
            transition: transform 0.15s, box-shadow 0.15s;
            text-decoration: none;
            display: block;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
            text-decoration: none;
        }
        .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #1a1a2e;
            line-height: 1.1;
        }
        .stat-label {
            font-size: 13px;
            color: #888;
            margin-top: 4px;
        }
    </style>
</head>
<body>

<nav>
    <span class="admin-brand">LNF Admin</span>
    <a href="/lnf/admin.php">Dashboard</a>
    <a href="/lnf/admin-items.php">Items</a>
    <a href="/lnf/admin-claims.php">Claims</a>
    <a href="/lnf/admin-users.php">Users</a>
    <a href="/lnf/admin-categories.php">Categories</a>
    <div class="nav-right">
        <a href="/lnf/index.php">View Site</a>
        <a href="/lnf/logout.php">Logout (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
    </div>
</nav>

<div class="admin-content">
