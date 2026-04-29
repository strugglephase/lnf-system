<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$total_items      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items"))[0];
$unclaimed        = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE status='unclaimed'"))[0];
$claimed          = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE status='claimed'"))[0];
$returned         = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE status='returned'"))[0];
$pending_claims   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM claims WHERE status='pending'"))[0];
$total_users      = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE role='student'"))[0];
$pinned_items     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE pinned=1"))[0];
$pending_approval = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE approved=0"))[0];
$total_comments   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM comments"))[0];

$recent = mysqli_query($conn,
    "SELECT items.*, categories.name AS category_name, users.full_name AS reporter
     FROM items
     JOIN categories ON items.category_id = categories.id
     JOIN users ON items.reported_by = users.id
     ORDER BY items.created_at DESC LIMIT 5");

require_once 'includes/admin-header.php';
?>

<h2 style="margin-bottom:20px;">Dashboard</h2>

<div style="display:flex; flex-wrap:wrap; gap:14px; margin-bottom:32px;">

    <a href="/lnf/admin-items.php" class="stat-card" style="border-top:3px solid #007B7F;">
        <div class="stat-number"><?= $total_items ?></div>
        <div class="stat-label">Total Items</div>
    </a>

    <a href="/lnf/admin-items.php?status=unclaimed" class="stat-card" style="border-top:3px solid #ffc107;">
        <div class="stat-number"><?= $unclaimed ?></div>
        <div class="stat-label">Unclaimed</div>
    </a>

    <a href="/lnf/admin-items.php?status=claimed" class="stat-card" style="border-top:3px solid #28a745;">
        <div class="stat-number"><?= $claimed ?></div>
        <div class="stat-label">Claimed</div>
    </a>

    <a href="/lnf/admin-items.php?status=returned" class="stat-card" style="border-top:3px solid #17a2b8;">
        <div class="stat-number"><?= $returned ?></div>
        <div class="stat-label">Returned</div>
    </a>

    <a href="/lnf/admin-claims.php?status=pending" class="stat-card" style="border-top:3px solid #dc3545;">
        <div class="stat-number"><?= $pending_claims ?></div>
        <div class="stat-label">Pending Claims</div>
    </a>

    <a href="/lnf/admin-items.php" class="stat-card" style="border-top:3px solid #fd7e14;">
        <div class="stat-number"><?= $pending_approval ?></div>
        <div class="stat-label">Pending Approval</div>
    </a>

    <a href="/lnf/admin-users.php" class="stat-card" style="border-top:3px solid #6f42c1;">
        <div class="stat-number"><?= $total_users ?></div>
        <div class="stat-label">Students</div>
    </a>

    <a href="/lnf/admin-items.php" class="stat-card" style="border-top:3px solid #e83e8c;">
        <div class="stat-number"><?= $pinned_items ?></div>
        <div class="stat-label">Pinned Items</div>
    </a>

    <a href="/lnf/admin-claims.php" class="stat-card" style="border-top:3px solid #20c997;">
        <div class="stat-number"><?= $total_comments ?></div>
        <div class="stat-label">Comments</div>
    </a>

</div>

<h3 style="margin-bottom:16px;">Recent Items</h3>

<div style="background:white; border-radius:10px; border:1px solid #e8e8e8; overflow:hidden;">
    <table style="margin:0;">
        <tr>
            <th>Category</th>
            <th>Location</th>
            <th>Status</th>
            <th>Approved</th>
            <th>Pinned</th>
            <th>Reported By</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($recent)): ?>
        <tr>
            <td><?= htmlspecialchars($row['category_name']) ?></td>
            <td><?= htmlspecialchars($row['location_found']) ?></td>
            <td>
                <span class="badge badge-<?= $row['status'] ?>">
                    <?= htmlspecialchars($row['status']) ?>
                </span>
            </td>
            <td>
                <span class="badge <?= $row['approved'] ? 'badge-approved' : 'badge-pending' ?>">
                    <?= $row['approved'] ? 'Yes' : 'Pending' ?>
                </span>
            </td>
            <td><?= $row['pinned'] ? '📌' : '—' ?></td>
            <td><?= htmlspecialchars($row['reporter']) ?></td>
            <td style="font-size:13px; color:#888;"><?= htmlspecialchars($row['created_at']) ?></td>
            <td>
                <a href="/lnf/admin-items.php">
                    <button class="btn-sm">Manage</button>
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

</div>
</body>
</html>