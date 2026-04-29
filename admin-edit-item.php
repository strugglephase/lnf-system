<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$item_id = (int)($_GET['id'] ?? 0);
if (!$item_id) {
    header('Location: admin-items.php');
    exit;
}

$item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM items WHERE id = $item_id"));
if (!$item) {
    die('Item not found.');
}

$cats  = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id   = (int)$_POST['category_id'];
    $location      = trim($_POST['location_found']);
    $date_found    = trim($_POST['date_found']);
    $description   = trim($_POST['description']);
    $hidden_detail = trim($_POST['hidden_detail']);
    $status        = trim($_POST['status']);

    if (empty($category_id) || empty($location) || empty($date_found) || empty($description) || empty($hidden_detail)) {
        $error = 'All fields are required.';
    } else {
        $stmt = mysqli_prepare($conn,
            "UPDATE items SET category_id=?, location_found=?, date_found=?, description=?, hidden_detail=?, status=?
             WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'isssssi',
            $category_id, $location, $date_found, $description, $hidden_detail, $status, $item_id);

        if (mysqli_stmt_execute($stmt)) {
            $success = 'Item updated successfully.';
            $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM items WHERE id = $item_id"));
        } else {
            $error = 'Something went wrong.';
        }
    }
}

require_once 'includes/admin-header.php';
?>

<h2>Edit Item #<?= $item_id ?></h2>

<?php if ($error): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($success): ?>
    <p style="color:green;"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<form method="POST" style="max-width:500px;">

    <label>Category</label><br>
    <select name="category_id" required>
        <?php
        $cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
        while ($cat = mysqli_fetch_assoc($cats)): ?>
            <option value="<?= $cat['id'] ?>" <?= $item['category_id']==$cat['id'] ? 'selected':'' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endwhile; ?>
    </select><br><br>

    <label>Location Found</label><br>
    <input type="text" name="location_found" value="<?= htmlspecialchars($item['location_found']) ?>" required><br><br>

    <label>Date Found</label><br>
    <input type="date" name="date_found" value="<?= htmlspecialchars($item['date_found']) ?>" required><br><br>

    <label>Description</label><br>
    <textarea name="description" rows="4" cols="50" required><?= htmlspecialchars($item['description']) ?></textarea><br><br>

    <label>Hidden Detail</label><br>
    <textarea name="hidden_detail" rows="3" cols="50" required><?= htmlspecialchars($item['hidden_detail']) ?></textarea><br><br>

    <label>Status</label><br>
    <select name="status">
        <option value="unclaimed" <?= $item['status']==='unclaimed' ? 'selected':'' ?>>Unclaimed</option>
        <option value="claimed"   <?= $item['status']==='claimed'   ? 'selected':'' ?>>Claimed</option>
        <option value="returned"  <?= $item['status']==='returned'  ? 'selected':'' ?>>Returned</option>
    </select><br><br>

    <button type="submit">Save Changes</button>
    <a href="admin-items.php" style="margin-left:10px;">Cancel</a>

</form>

</div>
</body>
</html>