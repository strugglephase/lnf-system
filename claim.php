<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$item_id = (int)($_GET['item_id'] ?? 0);
if (!$item_id) {
    header('Location: browse.php');
    exit;
}

$stmt = mysqli_prepare($conn,
    "SELECT items.*, categories.name AS category_name, users.full_name AS reporter
     FROM items JOIN categories ON items.category_id = categories.id
     JOIN users ON items.reported_by = users.id
     WHERE items.id = ? AND items.status = 'unclaimed'");
mysqli_stmt_bind_param($stmt, 'i', $item_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$item   = mysqli_fetch_assoc($result);

if (!$item) die('拾得物が見つからないか、すでに返還されています。');
if ($item['reported_by'] == $_SESSION['user_id']) die('自分が報告した拾得物は申請できません。');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claimant_desc = trim($_POST['claimant_desc']);

    if (empty($claimant_desc)) {
        $error = '特徴を入力してください。';
    } else {
        $stmt2 = mysqli_prepare($conn, "SELECT id FROM claims WHERE item_id = ? AND claimed_by = ?");
        mysqli_stmt_bind_param($stmt2, 'ii', $item_id, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt2);
        mysqli_stmt_store_result($stmt2);

        if (mysqli_stmt_num_rows($stmt2) > 0) {
            $error = 'すでにこの拾得物に申請済みです。';
        } else {
            $stmt3 = mysqli_prepare($conn,
                "INSERT INTO claims (item_id, claimed_by, claimant_desc) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt3, 'iis', $item_id, $_SESSION['user_id'], $claimant_desc);

            if (mysqli_stmt_execute($stmt3)) {
                $success = '申請を受け付けました。管理者が確認次第、ご連絡いたします。';
            } else {
                $error = 'エラーが発生しました。もう一度お試しください。';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div style="max-width:600px; margin:0 auto;">
    <a href="browse.php" style="font-size:14px; color:#007B7F;">← 一覧に戻る</a>

    <h2 style="margin-top:16px;">返還申請</h2>

    <div class="card" style="margin-bottom:24px;">
        <?php if ($item['photo_path']): ?>
            <img src="<?= htmlspecialchars($item['photo_path']) ?>"
                 style="width:100%; height:220px; object-fit:cover; border-radius:8px; margin-bottom:16px;">
        <?php endif; ?>
        <p><strong><?= htmlspecialchars($item['category_name']) ?></strong></p>
        <p>📍 <?= htmlspecialchars($item['location_found']) ?></p>
        <p>📅 <?= htmlspecialchars($item['date_found']) ?></p>
        <p style="margin-top:8px;"><?= htmlspecialchars($item['description']) ?></p>
        <p style="font-size:12px; color:#aaa; margin-top:8px;">
            報告者: <?= htmlspecialchars($item['reporter']) ?>
        </p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php else: ?>
        <div class="card">
            <h3 style="margin-bottom:8px;">本人確認</h3>
            <p style="font-size:14px; color:#555; margin-bottom:16px;">
                本当に所有者であることを確認するため、この拾得物の<strong>隠れた特徴</strong>を教えてください。
                公開情報には表示されていない詳細を記入してください。
            </p>
            <div class="alert alert-info" style="font-size:13px;">
                ⚠️ 虚偽の申請は禁止されています。本当に自分のものである場合のみ申請してください。
            </div>
            <form method="POST">
                <label>この拾得物の隠れた特徴</label>
                <textarea name="claimant_desc"
                          placeholder="例: ケースの底に亀裂がある、内側にマジックで名前が書いてある..."
                          required></textarea>
                <button type="submit" style="width:100%;" class="btn-success">申請する</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>