<?php 
session_start(); 
include_once __DIR__ . "/admin/config.php";
include_once __DIR__ . "/admin/database.php";  // thêm dòng này

$db = new Database();
$conn = $db->link;

if(!isset($_SESSION['customer'])) {
    header("Location: login.php");
    exit;
}
$user = $_SESSION['customer'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hồ sơ - TORANO</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .profile { max-width: 900px; margin: 50px auto; padding: 30px; background: white; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .points { background: linear-gradient(45deg,#e74c3c,#c0392b); color: white; padding: 25px; border-radius: 16px; text-align: center; font-size: 24px; margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 15px; text-align: center; border-bottom: 1px solid #eee; }
        th { background: #333; color: white; }
    </style>
</head>
<body>
<?php include "header.php"; ?>
<div class="container">
    <div class="profile">
        <h2>Xin chào, <?= htmlspecialchars($user['customer_name']) ?>!</h2>
        <div class="points">
            <h3>ĐIỂM THƯỞNG CỦA BẠN</h3>
            <h1><?= number_format($user['points']) ?> điểm</h1>
            <p>1 điểm = 1.000đ khi thanh toán</p>
        </div>

        <h3>Lịch sử đơn hàng</h3>
        <?php
        $sql = "SELECT * FROM tbl_order WHERE customer_id=".$user['customer_id']." ORDER BY order_date DESC";
        $res = mysqli_query($conn, $sql);
        if(mysqli_num_rows($res) > 0):
        ?>
        <table>
            <tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th></tr>
            <?php while($o = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td>#<?= str_pad($o['order_id'], 5, '0', STR_PAD_LEFT) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($o['order_date'])) ?></td>
                <td><?= number_format($o['order_total']) ?>₫</td>
                <td><strong style="color:#e74c3c;">
                    <?= $o['order_status']=='completed'?'Hoàn thành':($o['order_status']=='pending'?'Chờ xử lý':'Đang giao') ?>
                </strong></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php else: ?>
        <p>Chưa có đơn hàng nào.</p>
        <?php endif; ?>
        <br>
        <a href="logout.php" style="color:red;">Đăng xuất</a>
    </div>
</div>
<br><br>
<div style="text-align:center;">
    <a href="logout.php" style="background:#e74c3c; color:white; padding:15px 40px; border-radius:50px; text-decoration:none; font-weight:bold; font-size:18px;">
        ĐĂNG XUẤT
    </a>
</div>
<?php include "footer.php"; ?>
</body>
</html>