<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']  ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($user_id === $_SESSION['user_id']) {
        $error = "You cannot modify your own account.";
    } elseif ($action === 'deactivate' && $user_id) {
        mysqli_query($conn, "UPDATE users SET verified = 0 WHERE id = $user_id");
    } elseif ($action === 'activate' && $user_id) {
        mysqli_query($conn, "UPDATE users SET verified = 1 WHERE id = $user_id");
    } elseif ($action === 'make_admin' && $user_id) {
        mysqli_query($conn, "UPDATE users SET role = 'admin' WHERE id = $user_id");
    } elseif ($action === 'make_student' && $user_id) {
        mysqli_query($conn, "UPDATE users SET role = 'student' WHERE id = $user_id");
    } elseif ($action === 'delete' && $user_id) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");
    }

    header('Location: admin-users.php');
    exit;
}

$search = $_GET['search'] ?? '';
$role   = $_GET['role']   ?? '';

$sql = "SELECT users.*,
        (SELECT COUNT(*) FROM items WHERE reported_by = users.id) AS total_items,
        (SELECT COUNT(*) FROM claims WHERE claimed_by = users.id) AS total_claims
        FROM users WHERE 1=1";

if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (users.full_name LIKE '%$safe%' OR users.student_number LIKE '%$safe%' OR users.email LIKE '%$safe%')";
}
if (!empty($role)) {
    $safe = mysqli_real_escape_string($conn, $role);
    $sql .= " AND users.role = '$safe'";
}

$sql .= " ORDER BY users.created_at DESC";
$result = mysqli_query($conn, $sql);

require_once 'includes/admin-header.php';
?>

<h2>Manage Users</h2>

<form method="GET" style="margin-bottom:16px; display:flex; gap:10px;">
    <input type="text" name="search" placeholder="Search name, student number, email..."
           value="<?= htmlspecialchars($search) ?>">
    <select name="role">
        <option value="">All Roles</option>
        <option value="student" <?= $role==='student' ? 'selected':'' ?>>Student</option>
        <option value="admin"   <?= $role==='admin'   ? 'selected':'' ?>>Admin</option>
    </select>
    <button type="submit">Filter</button>
    <a href="admin-users.php">Clear</a>
</form>

<p>Showing <?= mysqli_num_rows($result) ?> users</p>

<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
    <tr style="background:#f5f5f5;">
        <th>ID</th>
        <th>Student Number</th>
        <th>Full Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Verified</th>
        <th>Items</th>
        <th>Claims</th>
        <th>Joined</th>
        <th>Actions</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['student_number']) ?></td>
        <td><?= htmlspecialchars($row['full_name']) ?></td>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td>
            <span style="padding:2px 8px; border-radius:4px; font-size:12px;
                <?= $row['role']==='admin' ? 'background:#cce5ff; color:#004085;' : 'background:#e2e3e5; color:#383d41;' ?>">
                <?= htmlspecialchars($row['role']) ?>
            </span>
        </td>
        <td>
            <span style="padding:2px 8px; border-radius:4px; font-size:12px;
                <?= $row['verified'] ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;' ?>">
                <?= $row['verified'] ? 'Yes' : 'No' ?>
            </span>
        </td>
        <td style="text-align:center;"><?= $row['total_items'] ?></td>
        <td style="text-align:center;"><?= $row['total_claims'] ?></td>
        <td><?= htmlspecialchars($row['created_at']) ?></td>
        <td>
            <?php if ($row['id'] !== $_SESSION['user_id']): ?>
            <div style="display:flex; gap:4px; flex-wrap:wrap;">

                <?php if ($row['verified']): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="deactivate">
                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                    <button style="background:#ffc107; color:#000; padding:3px 8px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Deactivate
                    </button>
                </form>
                <?php else: ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="activate">
                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                    <button style="background:#28a745; color:white; padding:3px 8px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Activate
                    </button>
                </form>
                <?php endif; ?>

                <?php if ($row['role'] === 'student'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="make_admin">
                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                    <button style="background:#17a2b8; color:white; padding:3px 8px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Make Admin
                    </button>
                </form>
                <?php else: ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="make_student">
                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                    <button style="background:#6c757d; color:white; padding:3px 8px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Make Student
                    </button>
                </form>
                <?php endif; ?>

                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="delete">
                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                    <button style="background:#dc3545; color:white; padding:3px 8px; border:none; border-radius:4px; cursor:pointer; font-size:12px;"
                            onclick="return confirm('Delete this user and all their data?')">
                        Delete
                    </button>
                </form>

            </div>
            <?php else: ?>
                <span style="color:#aaa; font-size:12px;">Current user</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</div>
</body>
</html>