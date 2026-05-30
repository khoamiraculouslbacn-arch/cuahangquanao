<?php 
session_start();
include_once "admin/config.php";
include_once "admin/database.php";

$db = new Database();
$conn = $db->link;

// Kiểm tra giỏ hàng
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

// Tính tổng tiền (chưa VAT)
$total_all = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_all += $item['price'] * $item['qty'];
}

$customer = $_SESSION['customer'] ?? null;
$isLoggedIn = $customer !== null;

// Nếu chưa đăng nhập → bắt buộc login
if (!$isLoggedIn) {
    // Không làm gì cả, chỉ hiển thị thông báo ở dưới
} else {
    // ĐÃ ĐĂNG NHẬP - Xử lý đặt hàng
    $error = '';

    if (isset($_POST['submit_delivery'])) {
        $customer_id = (int)$_SESSION['customer']['customer_id'];
        $name = trim($_SESSION['customer']['customer_name']);
        $phone = trim($_SESSION['customer']['customer_phone']);
        $address = trim($_SESSION['customer']['customer_address']);

        if (empty($name) || empty($phone) || empty($address)) {
            $error = "Vui lòng cập nhật đầy đủ thông tin cá nhân trước khi đặt hàng!";
        } elseif (!preg_match('/^(0|\+84)[0-9]{9,10}$|^[0-9]{10,11}$/', $phone)) {
            $error = "Số điện thoại trong tài khoản không hợp lệ!";
        } else {
            mysqli_begin_transaction($conn);
            try {
                $vat = $total_all * 0.1;
                $grand_total = $total_all + $vat;

                // Tạo đơn hàng
                $order_sql = "INSERT INTO tbl_order (customer_id, order_total, order_status, order_date) 
                              VALUES (?, ?, 'pending', NOW())";
                $stmt = mysqli_prepare($conn, $order_sql);
                mysqli_stmt_bind_param($stmt, "id", $customer_id, $grand_total);
                mysqli_stmt_execute($stmt);
                $order_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                // Thêm chi tiết + trừ kho
                $detail_sql = "INSERT INTO tbl_order_detail (order_id, product_name, product_img, price, qty) 
                               VALUES (?, ?, ?, ?, ?)";
                $stmt_detail = mysqli_prepare($conn, $detail_sql);

                $stock_sql = "UPDATE tbl_product 
                              SET product_quantity = product_quantity - ? 
                              WHERE product_id = ? AND product_quantity >= ?";
                $stmt_stock = mysqli_prepare($conn, $stock_sql);

                foreach ($_SESSION['cart'] as $item) {
                    $product_id = (int)$item['id'];
                    $qty = (int)$item['qty'];
                    $price = (float)$item['price'];
                    $name_sp = $item['name'];
                    $img = $item['img'] ?? '';

                    mysqli_stmt_bind_param($stmt_detail, "issdi", $order_id, $name_sp, $img, $price, $qty);
                    mysqli_stmt_execute($stmt_detail);

                    mysqli_stmt_bind_param($stmt_stock, "iii", $qty, $product_id, $qty);
                    mysqli_stmt_execute($stmt_stock);
                    if (mysqli_stmt_affected_rows($stmt_stock) == 0) {
                        throw new Exception("Sản phẩm '$name_sp' đã hết hàng!");
                    }
                }

                mysqli_stmt_close($stmt_detail);
                mysqli_stmt_close($stmt_stock);

                // Cộng điểm tích lũy
                $points = floor($grand_total / 1000);
                if ($points > 0) {
                    $upd = "UPDATE tbl_customer SET points = points + ? WHERE customer_id = ?";
                    $stmt = mysqli_prepare($conn, $upd);
                    mysqli_stmt_bind_param($stmt, "ii", $points, $customer_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $_SESSION['customer']['points'] = ($_SESSION['customer']['points'] ?? 0) + $points;
                }

                unset($_SESSION['cart']);
                mysqli_commit($conn);

                header("Location: index.php?order_success=1&order_id=$order_id");
                exit;

            } catch (Exception $e) {
                mysqli_rollback($conn);
                $error = "Đặt hàng thất bại: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông tin giao hàng - TORANO</title>
    <script src="https://kit.fontawesome.com/1147679ae7.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .delivery { padding: 80px 0; background: #f9f9fa; }
        .container { max-width: 1200px; margin: auto; padding: 0 15px; }
        .delivery-content { display: flex; gap: 50px; flex-wrap: wrap; }
        .box { flex: 1; min-width: 350px; background: white; padding: 35px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .not-login { text-align: center; padding: 60px 20px; font-size: 18px; }
        .not-login i { font-size: 60px; color: #e74c3c; margin-bottom: 20px; }
        .not-login a { display: inline-block; margin-top: 25px; padding: 15px 40px; background: #e74c3c; color: white; text-decoration: none; border-radius: 50px; font-weight: bold; }
        .error { color: #e74c3c; background: #ffe6e6; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table th, table td { padding: 14px; text-align: left; border-bottom: 1px solid #eee; }
        table th { background: #f8f9fa; }
        .btn-order { padding: 16px 50px; background: #e74c3c; color: white; border: none; border-radius: 50px; font-size: 17px; font-weight: bold; cursor: pointer; margin-top: 30px; width: 100%; }
        .text-center { text-align: center; }
        .address-box { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; font-size: 16px; }
    </style>
</head>
<body>

<?php include "header.php"; ?>

<section class="delivery">
    <div class="container">
        <?php if (isset($error) && $isLoggedIn): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="delivery-content">

            <?php if (!$isLoggedIn): ?>
                <!-- CHƯA ĐĂNG NHẬP -->
                <div class="box not-login">
                    <i class="fas fa-user-lock"></i>
                    <h2>Bạn cần đăng nhập để tiếp tục thanh toán</h2>
                    <p>Chỉ thành viên TORANO mới được phép đặt hàng.</p>
                    <a href="login.php?return=delivery.php">ĐĂNG NHẬP NGAY</a>
                    <div style="margin-top: 20px; color: #666;">
                        Chưa có tài khoản? <a href="login.php?return=delivery.php">Đăng ký tại đây</a>
                    </div>
                </div>

            <?php else: ?>
                <!-- ĐÃ ĐĂNG NHẬP -->
                <div class="box">
                    <h3>Thông tin giao hàng</h3>
                    <div class="address-box">
                        <strong><?= htmlspecialchars($customer['customer_name']) ?></strong><br>
                        <?= htmlspecialchars($customer['customer_phone']) ?><br>
                        <?= htmlspecialchars($customer['customer_address']) ?>
                        <div style="margin-top: 15px;">
                            <small>Thay đổi thông tin? → <a href="profile.php">Chỉnh sửa hồ sơ</a></small>
                        </div>
                    </div>

                    <form method="POST">
                        <button type="submit" name="submit_delivery" class="btn-order">
                            XÁC NHẬN ĐẶT HÀNG
                        </button>
                    </form>
                </div>

                <!-- Bảng tổng tiền -->
                <div class="box">
                    <h3>Đơn hàng của bạn</h3>
                    <table>
                        <tr><th>Sản phẩm</th><th>SL</th><th>Thành tiền</th></tr>
                        <?php foreach($_SESSION['cart'] as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['name']) ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td><?= number_format($item['price'] * $item['qty']) ?>đ</td>
                        </tr>
                        <?php endforeach; ?>
                        <tr><td colspan="3"><hr></td></tr>
                        <tr><td colspan="2"><strong>Tổng tiền hàng</strong></td><td><strong><?= number_format($total_all) ?>đ</strong></td></tr>
                        <tr><td colspan="2">Thuế VAT (10%)</td><td><?= number_format($total_all * 0.1) ?>đ</td></tr>
                        <tr><td colspan="2"><strong style="font-size:20px;color:#e74c3c;">Tổng thanh toán</strong></td>
                            <td style="font-size:20px;color:#e74c3c;"><strong><?= number_format($total_all * 1.1) ?>đ</strong></td></tr>
                    </table>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php include "footer.php"; ?>
</body>
</html>