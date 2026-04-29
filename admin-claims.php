<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']   ?? '';
    $claim_id = (int)($_POST['claim_id'] ?? 0);
    $item_id  = (int)($_POST['item_id']  ?? 0);

    if ($action === 'approve' && $claim_id && $item_id) {
        mysqli_query($conn, "UPDATE claims SET status = 'approved' WHERE id = $claim_id");
        mysqli_query($conn, "UPDATE claims SET status = 'rejected' WHERE item_id = $item_id AND id != $claim_id");
        mysqli_query($conn, "UPDATE items SET status = 'claimed' WHERE id = $item_id");
    } elseif ($action === 'reject' && $claim_id) {
        mysqli_query($conn, "UPDATE claims SET status = 'rejected' WHERE id = $claim_id");
    } elseif ($action === 'returned' && $item_id) {
        mysqli_query($conn, "UPDATE items SET status = 'returned' WHERE id = $item_id");
    }

    header('Location: admin-claims.php');
    exit;
}

$status_filter = $_GET['status'] ?? '';
$search        = $_GET['search'] ?? '';

$sql = "SELECT 
    claims.id AS claim_id,
    claims.claimant_desc,
    claims.status AS claim_status,
    claims.created_at AS claim_date,
    items.id AS item_id,
    items.category_id,
    items.location_found,
    items.date_found,
    items.description,
    items.hidden_detail,
    items.photo_path,
    items.status AS item_status,
    categories.name AS category_name,
    u1.full_name AS claimant_name,
    u1.student_number,
    u2.full_name AS reporter_name
FROM claims
JOIN items ON claims.item_id = items.id
JOIN categories ON items.category_id = categories.id
JOIN users u1 ON claims.claimed_by = u1.id
JOIN users u2 ON items.reported_by = u2.id
WHERE 1=1";

if (!empty($status_filter)) {
    $safe = mysqli_real_escape_string($conn, $status_filter);
    $sql .= " AND claims.status = '$safe'";
}
if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (u1.full_name LIKE '%$safe%' OR u1.student_number LIKE '%$safe%' OR items.location_found LIKE '%$safe%')";
}

$sql .= " ORDER BY claims.created_at DESC";
$result = mysqli_query($conn, $sql);

require_once 'includes/admin-header.php';
?>

<h2>Manage Claims</h2>

<form method="GET" style="margin-bottom:16px; display:flex; gap:10px;">
    <input type="text" name="search" placeholder="Search claimant, student number, location..."
           value="<?= htmlspecialchars($search) ?>">
    <select name="status">
        <option value="">All Status</option>
        <option value="pending"  <?= $status_filter==='pending'  ? 'selected':'' ?>>Pending</option>
        <option value="approved" <?= $status_filter==='approved' ? 'selected':'' ?>>Approved</option>
        <option value="rejected" <?= $status_filter==='rejected' ? 'selected':'' ?>>Rejected</option>
    </select>
    <button type="submit">Filter</button>
    <a href="admin-claims.php">Clear</a>
</form>

<p>Showing <?= mysqli_num_rows($result) ?> claims</p>

<?php if (mysqli_num_rows($result) === 0): ?>
    <p>No claims found.</p>
<?php else: ?>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <div style="border:1px solid #ddd; padding:16px; margin-bottom:16px; border-radius:8px; max-width:750px;
                <?= $row['claim_status']==='pending' ? 'border-left:4px solid #ffc107;' : '' ?>
                <?= $row['claim_status']==='approved' ? 'border-left:4px solid #28a745;' : '' ?>
                <?= $row['claim_status']==='rejected' ? 'border-left:4px solid #dc3545;' : '' ?>">

        <div style="display:flex; gap:16px;">
            <?php if ($row['photo_path']): ?>
                <img src="<?= htmlspecialchars($row['photo_path']) ?>"
                     style="width:100px; height:100px; object-fit:cover; border-radius:4px; flex-shrink:0;">
            <?php endif; ?>
            <div style="flex:1;">
                <p style="margin:0 0 6px;">
                    <strong><?= htmlspecialchars($row['category_name']) ?></strong>
                    — <?= htmlspecialchars($row['location_found']) ?>
                    (<?= htmlspecialchars($row['date_found']) ?>)
                </p>
                <p style="margin:0 0 6px;">
                    <strong>Public:</strong> <?= htmlspecialchars(substr($row['description'], 0, 100)) ?>...
                </p>
                <p style="margin:0 0 6px; background:#fff3cd; padding:6px 10px; border-radius:4px;">
                    <strong>Hidden detail:</strong> <?= htmlspecialchars($row['hidden_detail']) ?>
                </p>
                <p style="margin:0 0 6px; background:#d4edda; padding:6px 10px; border-radius:4px;">
                    <strong>Claimant says:</strong> <?= htmlspecialchars($row['claimant_desc']) ?>
                </p>
                <p style="margin:0 0 6px; font-size:13px; color:#555;">
                    <strong>Claimant:</strong> <?= htmlspecialchars($row['claimant_name']) ?>
                    (<?= htmlspecialchars($row['student_number']) ?>)
                    &nbsp;|&nbsp;
                    <strong>Reporter:</strong> <?= htmlspecialchars($row['reporter_name']) ?>
                    &nbsp;|&nbsp;
                    <strong>Submitted:</strong> <?= htmlspecialchars($row['claim_date']) ?>
                </p>
                <p style="margin:0; font-size:13px;">
                    <strong>Claim status:</strong>
                    <span style="
                        padding:2px 8px; border-radius:4px; font-size:12px;
                        <?= $row['claim_status']==='pending'  ? 'background:#fff3cd; color:#856404;' : '' ?>
                        <?= $row['claim_status']==='approved' ? 'background:#d4edda; color:#155724;' : '' ?>
                        <?= $row['claim_status']==='rejected' ? 'background:#f8d7da; color:#721c24;' : '' ?>
                    ">
                        <?= htmlspecialchars($row['claim_status']) ?>
                    </span>
                    &nbsp;|&nbsp;
                    <strong>Item status:</strong> <?= htmlspecialchars($row['item_status']) ?>
                </p>
            </div>
        </div>

        <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ($row['claim_status'] === 'pending'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"   value="approve">
                    <input type="hidden" name="claim_id" value="<?= $row['claim_id'] ?>">
                    <input type="hidden" name="item_id"  value="<?= $row['item_id'] ?>">
                    <button style="background:#28a745; color:white; padding:5px 14px; border:none; border-radius:4px; cursor:pointer;">
                        Approve
                    </button>
                </form>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"   value="reject">
                    <input type="hidden" name="claim_id" value="<?= $row['claim_id'] ?>">
                    <button style="background:#dc3545; color:white; padding:5px 14px; border:none; border-radius:4px; cursor:pointer;">
                        Reject
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($row['item_status'] === 'claimed'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action"  value="returned">
                    <input type="hidden" name="item_id" value="<?= $row['item_id'] ?>">
                    <button style="background:#17a2b8; color:white; padding:5px 14px; border:none; border-radius:4px; cursor:pointer;">
                        Mark as Returned
                    </button>
                </form>
            <?php endif; ?>
        </div>

    </div>
    <?php endwhile; ?>
<?php endif; ?>

</div>
</body>
</html>