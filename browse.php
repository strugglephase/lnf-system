<?php
require_once 'config/db.php';
session_start();

$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search   = isset($_GET['search'])   ? trim($_GET['search'])  : '';

$sql = "SELECT items.*, categories.name AS category_name, users.full_name AS reporter
        FROM items
        JOIN categories ON items.category_id = categories.id
        JOIN users ON items.reported_by = users.id
        WHERE items.status = 'unclaimed' AND items.approved = 1";

if (!empty($category)) {
    $sql .= " AND items.category_id = $category";
}
if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (items.description LIKE '%$safe%' OR items.location_found LIKE '%$safe%')";
}

$sql .= " ORDER BY items.pinned DESC, items.created_at DESC";
$result = mysqli_query($conn, $sql);
$cats   = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

require_once 'includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
    <h2 style="margin:0;">拾得物一覧</h2>
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="report.php"><button>＋ 拾得物を報告</button></a>
    <?php endif; ?>
</div>

<div class="filter-bar">
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; width:100%; margin:0;">
        <input type="text" name="search" placeholder="説明・場所で検索..."
               value="<?= htmlspecialchars($search) ?>" style="margin:0;">
        <select name="category" style="margin:0;">
            <option value="">全カテゴリ</option>
            <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit">検索</button>
        <a href="browse.php" style="display:flex; align-items:center;"><button type="button" style="background:#888;">クリア</button></a>
    </form>
</div>

<?php if (mysqli_num_rows($result) === 0): ?>
    <div class="alert alert-info">拾得物が見つかりませんでした。</div>
<?php else: ?>
    <p style="color:#777; font-size:14px; margin-bottom:16px;"><?= mysqli_num_rows($result) ?>件の拾得物</p>
    <div class="item-grid">
    <?php while ($item = mysqli_fetch_assoc($result)): ?>
        <div class="item-card">
            <?php if ($item['photo_path']): ?>
                <img src="<?= htmlspecialchars($item['photo_path']) ?>" alt="拾得物の写真">
            <?php else: ?>
                <div class="item-card-no-photo">写真なし</div>
            <?php endif; ?>

            <div class="item-card-body">
                <?php if ($item['pinned']): ?>
                    <span class="badge badge-pinned" style="margin-bottom:8px; display:inline-block;">📌 ピン留め</span>
                <?php endif; ?>
                <p><strong><?= htmlspecialchars($item['category_name']) ?></strong></p>
                <p>📍 <?= htmlspecialchars($item['location_found']) ?></p>
                <p>📅 <?= htmlspecialchars($item['date_found']) ?></p>
                <p style="color:#555;"><?= htmlspecialchars(substr($item['description'], 0, 80)) ?>...</p>
                <p style="font-size:12px; color:#aaa;">報告者: <?= htmlspecialchars($item['reporter']) ?></p>
            </div>

           <div class="item-card-actions">
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="item.php?id=<?= $item['id'] ?>" style="flex:1;">
            <button class="btn-info" style="width:100%; white-space:nowrap;">詳細・コメント</button>
        </a>
        <a href="claim.php?item_id=<?= $item['id'] ?>" style="flex:1;">
            <button class="btn-success" style="width:100%; white-space:nowrap;">私のものです</button>
        </a>
    <?php else: ?>
        <a href="login.php" style="width:100%;">
            <button style="width:100%; white-space:nowrap;">ログインして確認</button>
        </a>
    <?php endif; ?>
</div>
        </div>
    <?php endwhile; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>