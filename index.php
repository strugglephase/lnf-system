<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'config/db.php';
session_start();
require_once 'includes/header.php';

$total_items   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE status='unclaimed' AND approved=1"))[0];
$total_returned = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM items WHERE status='returned'"))[0];
$total_users   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE role='student'"))[0];
?>

<div style="text-align:center; padding:48px 20px 32px;">
    <h1 style="font-size:36px; margin-bottom:12px;">落とし物・忘れ物システム</h1>
    <p style="font-size:16px; color:#555; margin-bottom:8px;">Lost & Found — Daiichi Institute of Technology, Tokyo</p>
    <p style="color:#777; max-width:600px; margin:0 auto 32px;">
        学内で拾得物を見つけた方は報告してください。紛失した物を探している方は一覧をご確認ください。
    </p>
    <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
        <a href="browse.php"><button class="btn-accent" style="padding:12px 28px; font-size:15px;">拾得物を見る</button></a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="report.php"><button style="padding:12px 28px; font-size:15px;">拾得物を報告する</button></a>
        <?php else: ?>
            <a href="login.php"><button style="padding:12px 28px; font-size:15px;">ログイン</button></a>
        <?php endif; ?>
    </div>
</div>

<div style="display:flex; justify-content:center; gap:20px; flex-wrap:wrap; margin-bottom:48px;">
    <a href="browse.php" style="text-decoration:none;">
        <div style="background:white; border:1px solid #e0e0e0; border-radius:10px; padding:24px 36px; text-align:center; min-width:160px; transition: box-shadow 0.15s, transform 0.15s;" onmouseover="this.style.boxShadow='0 4px 16px rgba(0,0,0,0.1)';this.style.transform='translateY(-2px)'" onmouseout="this.style.boxShadow='none';this.style.transform='translateY(0)'">
            <div style="font-size:36px; font-weight:700; color:#007B7F;"><?= $total_items ?></div>
            <div style="color:#555; font-size:14px;">未返還の拾得物</div>
        </div>
    </a>
    <a href="browse.php" style="text-decoration:none;">
        <div style="background:white; border:1px solid #e0e0e0; border-radius:10px; padding:24px 36px; text-align:center; min-width:160px; transition: box-shadow 0.15s, transform 0.15s;" onmouseover="this.style.boxShadow='0 4px 16px rgba(0,0,0,0.1)';this.style.transform='translateY(-2px)'" onmouseout="this.style.boxShadow='none';this.style.transform='translateY(0)'">
            <div style="font-size:36px; font-weight:700; color:#007B7F;"><?= $total_returned ?></div>
            <div style="color:#555; font-size:14px;">返還済み</div>
        </div>
    </a>
    <a href="signup.php" style="text-decoration:none;">
        <div style="background:white; border:1px solid #e0e0e0; border-radius:10px; padding:24px 36px; text-align:center; min-width:160px; transition: box-shadow 0.15s, transform 0.15s;" onmouseover="this.style.boxShadow='0 4px 16px rgba(0,0,0,0.1)';this.style.transform='translateY(-2px)'" onmouseout="this.style.boxShadow='none';this.style.transform='translateY(0)'">
            <div style="font-size:36px; font-weight:700; color:#007B7F;"><?= $total_users ?></div>
            <div style="color:#555; font-size:14px;">登録学生数</div>
        </div>
    </a>
</div>

<div style="max-width:700px; margin:0 auto; background:white; border:1px solid #e0e0e0; border-radius:10px; padding:28px 32px;">
    <h3 style="color:#007B7F; margin-bottom:16px;">ご利用方法</h3>
    <ol style="padding-left:20px; line-height:2;">
        <li>大学メールでアカウントを作成してください</li>
        <li>拾得物を見つけた場合は「拾得物を報告する」から登録</li>
        <li>管理者が確認後、一覧に公開されます</li>
        <li>自分の物を見つけたら「これは私のものです」から申請</li>
        <li>管理者が確認し、返還手続きを行います</li>
    </ol>
</div>

<?php require_once 'includes/footer.php'; ?>