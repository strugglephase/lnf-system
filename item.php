<?php
require_once 'config/db.php';
session_start();

$item_id = (int)($_GET['id'] ?? 0);
if (!$item_id) {
    header('Location: browse.php');
    exit;
}

$item = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT items.*, categories.name AS category_name, users.full_name AS reporter
     FROM items
     JOIN categories ON items.category_id = categories.id
     JOIN users ON items.reported_by = users.id
     WHERE items.id = $item_id AND items.approved = 1"));

if (!$item) die('Item not found.');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $comment = trim($_POST['comment']);
    if (empty($comment)) {
        $error = 'コメントを入力してください。';
    } elseif (strlen($comment) > 500) {
        $error = 'コメントは500文字以内にしてください。';
    } else {
        $user_id = $_SESSION['user_id'];
        $stmt = mysqli_prepare($conn, "INSERT INTO comments (item_id, user_id, comment) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iis', $item_id, $user_id, $comment);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'コメントを投稿しました。';
        } else {
            $error = 'エラーが発生しました。';
        }
    }
}

$comments = mysqli_query($conn,
    "SELECT comments.*, users.full_name, users.student_number
     FROM comments
     JOIN users ON comments.user_id = users.id
     WHERE comments.item_id = $item_id
     ORDER BY comments.created_at ASC");

require_once 'includes/header.php';
?>

<a href="browse.php" style="font-size:14px; color:#007B7F;">← 一覧に戻る</a>

<div style="max-width:700px; margin:20px auto 0;">

    <div class="card" style="margin-bottom:24px;">
        <?php if ($item['photo_path']): ?>
            <img src="<?= htmlspecialchars($item['photo_path']) ?>"
                 style="width:100%; max-height:320px; object-fit:cover; border-radius:8px; margin-bottom:16px;">
        <?php endif; ?>

        <?php if ($item['pinned']): ?>
            <span class="badge badge-pinned" style="margin-bottom:12px; display:inline-block;">📌 ピン留め</span>
        <?php endif; ?>

        <h2 style="margin-bottom:12px;"><?= htmlspecialchars($item['category_name']) ?></h2>
        <p>📍 <?= htmlspecialchars($item['location_found']) ?></p>
        <p>📅 <?= htmlspecialchars($item['date_found']) ?></p>
        <p style="margin-top:12px; line-height:1.7;"><?= nl2br(htmlspecialchars($item['description'])) ?></p>
        <p style="font-size:13px; color:#aaa; margin-top:12px;">
            報告者: <?= htmlspecialchars($item['reporter']) ?> |
            <?= htmlspecialchars($item['created_at']) ?>
        </p>

        <?php if (isset($_SESSION['user_id']) && $item['reported_by'] != $_SESSION['user_id']): ?>
            <div style="margin-top:16px;">
                <a href="claim.php?item_id=<?= $item['id'] ?>">
                    <button class="btn-success">これは私のものです</button>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <h3>コメント (<?= mysqli_num_rows($comments) ?>)</h3>

    <?php if (mysqli_num_rows($comments) === 0): ?>
        <p style="color:#aaa; font-size:14px;">まだコメントはありません。</p>
    <?php else: ?>
        <?php while ($row = mysqli_fetch_assoc($comments)): ?>
        <div class="comment">
            <div class="comment-meta">
                <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                (<?= htmlspecialchars($row['student_number']) ?>)
                — <?= htmlspecialchars($row['created_at']) ?>
            </div>
            <p style="margin:0; font-size:14px;"><?= nl2br(htmlspecialchars($row['comment'])) ?></p>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="card" style="margin-top:20px;">
            <h4 style="margin-bottom:12px;">コメントを追加</h4>
            <p style="font-size:13px; color:#888; margin-bottom:12px;">
                有用な情報をお持ちの方はコメントしてください（目撃情報、心当たりなど）
            </p>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <form method="POST">
                <textarea name="comment"
                          placeholder="例: 3階のトイレ付近で見かけました..."
                          required maxlength="500"></textarea>
                <button type="submit">コメントを投稿</button>
            </form>
        </div>
    <?php else: ?>
        <p style="margin-top:16px;"><a href="login.php">ログインしてコメントする</a></p>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>