<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error   = '';
$success = '';
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id   = (int)$_POST['category_id'];
    $location      = trim($_POST['location_found']);
    $date_found    = trim($_POST['date_found']);
    $description   = trim($_POST['description']);
    $hidden_detail = trim($_POST['hidden_detail']);
    $reported_by   = $_SESSION['user_id'];

    if (empty($category_id) || empty($location) || empty($date_found) || empty($description) || empty($hidden_detail)) {
        $error = '全ての項目を入力してください。';
    } else {
        $photo_path = NULL;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed   = ['image/jpeg', 'image/png', 'image/webp'];
            $file_type = $_FILES['photo']['type'];
            $file_size = $_FILES['photo']['size'];
            $max_size  = 2 * 1024 * 1024;

            if (!in_array($file_type, $allowed)) {
                $error = '写真はJPG、PNG、WebP形式のみです。';
            } elseif ($file_size > $max_size) {
                $error = '写真は2MB以下にしてください。';
            } else {
                $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('item_', true) . '.' . $ext;
                $dest     = __DIR__ . '/uploads/' . $filename;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $photo_path = 'uploads/' . $filename;
                } else {
                    $error = '写真のアップロードに失敗しました。';
                }
            }
        }

        if (empty($error)) {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO items (reported_by, category_id, location_found, date_found, description, hidden_detail, photo_path, approved)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
            mysqli_stmt_bind_param($stmt, 'iisssss',
                $reported_by, $category_id, $location, $date_found, $description, $hidden_detail, $photo_path);

            if (mysqli_stmt_execute($stmt)) {
                $success = '報告が完了しました。管理者の確認後、一覧に表示されます。';
            } else {
                $error = 'エラーが発生しました。もう一度お試しください。';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div style="max-width:600px; margin:0 auto;">
    <h2>拾得物を報告する</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">

            <label>カテゴリ (Category)</label>
            <select name="category_id" required>
                <option value="">-- 選択してください --</option>
                <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endwhile; ?>
            </select>

            <label>発見場所 (Location Found)</label>
            <input type="text" name="location_found" placeholder="例: 図書館2F、食堂" required>

            <label>発見日 (Date Found)</label>
            <input type="date" name="date_found" required>

            <label>説明 <small>（公開情報 — 色、ブランド、状態など）</small></label>
            <textarea name="description" placeholder="例: 黒いイヤホン、ケースに入っている" required></textarea>

            <label>隠れた特徴 <small>（非公開 — 本人だけが知っている特徴）</small></label>
            <textarea name="hidden_detail" placeholder="例: ケースの裏にシールが貼ってある、内側に名前が書いてある" required></textarea>

            <label>写真 <small>（任意、最大2MB）</small></label>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">

            <div style="margin-top:8px;">
                <button type="submit" style="width:100%;">報告する</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>