<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$my_items = mysqli_query($conn,
    "SELECT items.*, categories.name AS category_name
     FROM items
     JOIN categories ON items.category_id = categories.id
     WHERE items.reported_by = $user_id
     ORDER BY items.created_at DESC");

$my_claims = mysqli_query($conn,
    "SELECT claims.*, categories.name AS category_name,
            items.location_found, items.description, items.status AS item_status
     FROM claims
     JOIN items ON claims.item_id = items.id
     JOIN categories ON items.category_id = categories.id
     WHERE claims.claimed_by = $user_id
     ORDER BY claims.created_at DESC");

require_once 'includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h2 style="margin:0;">マイアカウント</h2>
        <p style="color:#777; margin:4px 0 0;">ようこそ、<?= htmlspecialchars($_SESSION['full_name']) ?>さん</p>
    </div>
    <a href="report.php"><button>＋ 拾得物を報告</button></a>
</div>

<hr>

<h3>報告した拾得物 (<?= mysqli_num_rows($my_items) ?>件)</h3>

<?php if (mysqli_num_rows($my_items) === 0): ?>
    <div class="alert alert-info">まだ拾得物を報告していません。 <a href="report.php">報告する</a></div>
<?php else: ?>
    <div style="overflow-x:auto; margin-bottom:32px;">
        <table>
            <tr>
                <th>カテゴリ</th>
                <th>発見場所</th>
                <th>発見日</th>
                <th>状態</th>
                <th>承認</th>
                <th>報告日時</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($my_items)): ?>
            <tr style="cursor:pointer;" onclick="window.location='item.php?id=<?= $row['id'] ?>'">

                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td><?= htmlspecialchars($row['location_found']) ?></td>
                <td><?= htmlspecialchars($row['date_found']) ?></td>
                <td><span class="badge badge-<?= $row['status'] ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                <td>
                    <span class="badge <?= $row['approved'] ? 'badge-approved' : 'badge-pending' ?>">
                        <?= $row['approved'] ? '承認済み' : '確認中' ?>
                    </span>
                </td>
                <td style="font-size:13px; color:#888;"><?= htmlspecialchars($row['created_at']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
<?php endif; ?>

<hr>

<h3>申請した返還 (<?= mysqli_num_rows($my_claims) ?>件)</h3>

<?php if (mysqli_num_rows($my_claims) === 0): ?>
    <div class="alert alert-info">まだ申請はありません。 <a href="browse.php">拾得物を見る</a></div>
<?php else: ?>
    <div style="overflow-x:auto;">
        <table>
            <tr>
                <th>カテゴリ</th>
                <th>発見場所</th>
                <th>申請状態</th>
                <th>物品状態</th>
                <th>申請日時</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($my_claims)): ?>
            <tr>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td><?= htmlspecialchars($row['location_found']) ?></td>
                <td>
                    <span class="badge badge-<?= $row['status'] ?>">
                        <?= htmlspecialchars($row['status']) ?>
                    </span>
                </td>
                <td>
                    <span class="badge badge-<?= $row['item_status'] ?>">
                        <?= htmlspecialchars($row['item_status']) ?>
                    </span>
                </td>
                <td style="font-size:13px; color:#888;"><?= htmlspecialchars($row['created_at']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>