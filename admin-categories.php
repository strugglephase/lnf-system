<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action']      ?? '';
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name        = trim($_POST['name']   ?? '');

    if ($action === 'add') {
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (name) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 's', $name);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Category added.';
            } else {
                $error = 'Category already exists or something went wrong.';
            }
        }

    } elseif ($action === 'edit' && $category_id) {
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE categories SET name = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $name, $category_id);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Category updated.';
            } else {
                $error = 'Something went wrong.';
            }
        }

    } elseif ($action === 'delete' && $category_id) {
        $in_use = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM items WHERE category_id = $category_id"))[0];
        if ($in_use > 0) {
            $error = "Cannot delete — $in_use item(s) are using this category.";
        } else {
            mysqli_query($conn, "DELETE FROM categories WHERE id = $category_id");
            $success = 'Category deleted.';
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $editing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM categories WHERE id = $edit_id"));
}

$categories = mysqli_query($conn,
    "SELECT categories.*, COUNT(items.id) AS item_count
     FROM categories
     LEFT JOIN items ON categories.id = items.category_id
     GROUP BY categories.id
     ORDER BY categories.name ASC");

require_once 'includes/admin-header.php';
?>

<h2>Manage Categories</h2>

<?php if ($error): ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($success): ?>
    <p style="color:green;"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<div style="display:flex; gap:40px; flex-wrap:wrap;">

    <div style="min-width:300px;">
        <h3><?= $editing ? 'Edit Category' : 'Add New Category' ?></h3>
        <form method="POST">
            <input type="hidden" name="action"      value="<?= $editing ? 'edit' : 'add' ?>">
            <input type="hidden" name="category_id" value="<?= $editing ? $editing['id'] : '' ?>">
            <input type="text" name="name"
                   value="<?= $editing ? htmlspecialchars($editing['name']) : '' ?>"
                   placeholder="Category name" required>
            <button type="submit" style="background:#28a745; color:white; padding:6px 16px; border:none; border-radius:4px; cursor:pointer;">
                <?= $editing ? 'Save Changes' : 'Add Category' ?>
            </button>
            <?php if ($editing): ?>
                <a href="admin-categories.php" style="margin-left:8px;">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div style="flex:1; min-width:300px;">
        <h3>All Categories</h3>
        <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
            <tr style="background:#f5f5f5;">
                <th>ID</th>
                <th>Name</th>
                <th>Items Using</th>
                <th>Actions</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($categories)): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td style="text-align:center;"><?= $row['item_count'] ?></td>
                <td>
                    <a href="admin-categories.php?edit=<?= $row['id'] ?>">
                        <button style="background:#17a2b8; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;">
                            Edit
                        </button>
                    </a>
                    <?php if ($row['item_count'] == 0): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action"      value="delete">
                        <input type="hidden" name="category_id" value="<?= $row['id'] ?>">
                        <button style="background:#dc3545; color:white; padding:3px 10px; border:none; border-radius:4px; cursor:pointer; font-size:12px;"
                                onclick="return confirm('Delete this category?')">
                            Delete
                        </button>
                    </form>
                    <?php else: ?>
                        <span style="color:#aaa; font-size:12px;">In use</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

</div>
</body>
</html>