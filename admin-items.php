<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action']  ?? '';
    $item_id = (int)($_POST['item_id'] ?? 0);

    if ($action === 'pin' && $item_id) {
        mysqli_query($conn, "UPDATE items SET pinned = 1 WHERE id = $item_id");
    } elseif ($action === 'unpin' && $item_id) {
        mysqli_query($conn, "UPDATE items SET pinned = 0 WHERE id = $item_id");
    } elseif ($action === 'approve' && $item_id) {
        mysqli_query($conn, "UPDATE items SET approved = 1 WHERE id = $item_id");
    } elseif ($action === 'delete' && $item_id) {
        $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT photo_path FROM items WHERE id = $item_id"));
        if ($row['photo_path'] && file_exists(__DIR__ . '/' . $row['photo_path'])) {
            unlink(__DIR__ . '/' . $row['photo_path']);
        }
        mysqli_query($conn, "DELETE FROM items WHERE id = $item_id");
    } elseif ($action === 'expire') {
        mysqli_query($conn, "UPDATE items SET status = 'returned' WHERE status = 'unclaimed' AND date_found < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    }

    header('Location: admin-items.php');
    exit;
}

$status_filter   = $_GET['status']   ?? '';
$category_filter = (int)($_GET['category'] ?? 0);
$search          = $_GET['search']   ?? '';

$sql = "SELECT items.*, categories.name AS category_name, users.full_name AS reporter
        FROM items
        JOIN categories ON items.category_id = categories.id
        JOIN users ON items.reported_by = users.id
        WHERE 1=1";

if (!empty($status_filter)) {
    $safe = mysqli_real_escape_string($conn, $status_filter);
    $sql .= " AND items.status = '$safe'";
}
if (!empty($category_filter)) {
    $sql .= " AND items.category_id = $category_filter";
}
if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (items.description LIKE '%$safe%' OR items.location_found LIKE '%$safe%')";
}

$sql .= " ORDER BY items.approved ASC, items.pinned DESC, items.created_at DESC";
$result = mysqli_query($conn, $sql);
$cats   = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

require_once 'includes/admin-header.php';
?>

<h2>Manage Items</h2>

<div style="margin-bottom:16px; display:flex; gap:10px;">
    <a href="admin-export.php?type=items">
        <button style="background:#28a745; color:white; padding:6px 16px; border:none; border-radius:4px; cursor:pointer;">
            Export Items CSV
        </button>
    </a>
    <a href="admin-export.php?type=claims">
        <button style="background:#17a2b8; color:white; padding:6px 16px; border:none; border-radius:4px; cursor:pointer;">
            Export Claims CSV
        </button>
    </a>
    <a href="admin-export.php?type=users">
        <button style="background:#6c757d; color:white; padding:6px 16px; border:none; border-radius:4px; cursor:pointer;">
            Export Users CSV
        </button>
    </a>
</div>

<form method="GET" style="margin-bottom:16px; display:flex; gap:10px; flex-wrap:wrap;">
    <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
    <select name="status">
        <option value="">All Status</option>
        <option value="unclaimed" <?= $status_filter==='unclaimed' ? 'selected':'' ?>>Unclaimed</option>
        <option value="claimed"   <?= $status_filter==='claimed'   ? 'selected':'' ?>>Claimed</option>
        <option value="returned"  <?= $status_filter==='returned'  ? 'selected':'' ?>>Returned</option>
    </select>
    <select name="category">
        <option value="">All Categories</option>
        <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
            <option value="<?= $cat['id'] ?>" <?= $category_filter==$cat['id'] ? 'selected':'' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
    <button type="submit">Filter</button>
    <a href="admin-items.php">Clear</a>
</form>

<form method="POST" style="margin-bottom:20px;">
    <input type="hidden" name="action" value="expire">
    <button type="submit"
            style="background:#dc3545; color:white; padding:6px 16px; border:none; border-radius:4px; cursor:pointer;"
            onclick="return confirm('Mark all items older than 30 days as returned?')">
        Expire Items Older Than 30 Days
    </button>
</form>

<p>Showing <?= mysqli_num_rows($result) ?> items</p>

<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
    <tr style="background:#f5f5f5;">
        <th>ID</th>
        <th>Photo</th>
        <th>Category</th>
        <th>Location</th>
        <th>Date Found</th>
        <th>Description</th>
        <th>Status</th>
        <th>Approved</th>
        <th>Pinned</th>
        <th>Reporter</th>
        <th>Actions</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr style="<?= !$row['approved'] ? 'background:#fff8f8;' : '' ?><?= $row['pinned'] ? 'background:#fffbea;' : '' ?>">
        <td><?= $row['id'] ?></td>
        <td>
            <?php if ($row['photo_path']): ?>
                <img src="<?= htmlspecialchars($row['photo_path']) ?>"
                     style="width:60px; height:60px; object-fit:cover; border-radius:4px;">
            <?php else: ?>
                <span style="color:#aaa;">No photo</span>
            <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($row['category_name']) ?></td>
        <td><?= htmlspecialchars($row['location_found']) ?></td>
        <td><?= htmlspecialchars($row['date_found']) ?></td>
        <td><?= htmlspecialchars(substr($row['description'], 0, 60)) ?>...</td>
        <td><?= htmlspecialchars($row['status']) ?></td>
        <td>
            <span style="padding:2px 8px; border-radius:4px; font-size:12px;
                <?= $row['approved'] ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;' ?>">
                <?= $row['approved'] ? 'Yes' : 'Pending' ?>
            </span>
        </td>
        <td><?= $row['pinned'] ? 'Yes' : 'No' ?></td>
        <td><?= htmlspecialchars($row['reporter']) ?></td>
        <td>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">

                <?php if (!$row['approved']): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="approve">
                    <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                    <button style="background:#28a745; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Approve
                    </button>
                </form>
                <?php endif; ?>

                <?php if ($row['pinned']): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="unpin">
                    <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                    <button style="background:#856404; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Unpin
                    </button>
                </form>
                <?php else: ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="pin">
                    <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                    <button style="background:#d4a017; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Pin
                    </button>
                </form>
                <?php endif; ?>

                <a href="admin-edit-item.php?id=<?= $row['id'] ?>">
                    <button style="background:#17a2b8; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                        Edit
                    </button>
                </a>

                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="delete">
                    <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                    <button style="background:#dc3545; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;"
                            onclick="return confirm('Delete this item? This cannot be undone.')">
                        Delete
                    </button>
                </form>

            </div>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</div>
</body>
</html>