<?php
session_start();
include_once "admin/config.php";
include_once "admin/database.php";

$db = new Database();
$conn = $db->link;

// === BẮT BUỘC PHẢI CÓ GIỎ HÀNG VÀ THÔNG TIN GIAO HÀNG ===
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}
if (!isset($_SESSION['delivery_info'])) {
    header("Location: delivery.php");
    exit;
}

// Tính tổng tiền
$total_all = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_all += $item['price'] * $item['qty'];
}
$shipping_fee = ($total_all >= 1000000) ? 0 : 30000;
$final_total = $total_all + $shipping_fee;

$customer = $_SESSION['customer'] ?? null;
$isLoggedIn = $customer !== null;

// === KHI NHẤN "HOÀN TẤT ĐƠN HÀNG" ===
if (isset($_POST['submit_payment'])) {

    $info = $_SESSION['delivery_info'];
    $name    = mysqli_real_escape_string($conn, $info['name']);
    $phone   = mysqli_real_escape_string($conn, $info['phone']);
    $address = mysqli_real_escape_string($conn, $info['address']);
    $note    = mysqli_real_escape_string($_POST['note'] ?? '');

    $order_id = 0;

    if ($isLoggedIn) {
        // ĐÃ ĐĂNG NHẬP
        $customer_id = $customer['customer_id'];

        $sql = "INSERT INTO tbl_order 
                (customer_id, customer_name, customer_phone, customer_address, order_total, shipping_fee, order_status, note) 
                VALUES ('$customer_id', '$name', '$phone', '$address', '$final_total', '$shipping_fee', 'pending', '$note')";

        if (mysqli_query($conn, $sql)) {
            $order_id = mysqli_insert_id($conn);

            // Lưu chi tiết đơn hàng
            foreach ($_SESSION['cart'] as $item) {
                $pname = mysqli_real_escape_string($conn, $item['name']);
                $img   = mysqli_real_escape_string($conn, $item['img'] ?? '');
                $price = $item['price'];
                $qty   = $item['qty'];

                mysqli_query($conn, "INSERT INTO tbl_order_detail 
                    (order_id, product_name, product_img, price, qty) 
                    VALUES ('$order_id', '$pname', '$img', '$price', '$qty')");
            }

            // Cộng điểm tích lũy (1 điểm = 1.000đ)
            $points = floor($total_all / 1000);
            mysqli_query($conn, "UPDATE tbl_customer SET points = points + $points WHERE customer_id = $customer_id");
            $_SESSION['customer']['points'] += $points;

            $msg = "Đặt hàng thành công! Mã đơn hàng: <strong>#" . str_pad($order_id, 5, '0', STR_PAD_LEFT) . "</strong>. Bạn được cộng <strong>$points điểm</strong>!";
        } else {
            $msg = "Có lỗi xảy ra, vui lòng thử lại!";
        }
    } 
    else {
        // KHÁCH LẺ (không đăng nhập)
        $sql = "INSERT INTO tbl_order 
                (customer_id, customer_name, customer_phone, customer_address, order_total, shipping_fee, order_status, note) 
                VALUES (NULL, '$name', '$phone', '$address', '$final_total', '$shipping_fee', 'pending', '$note')";

        if (mysqli_query($conn, $sql)) {
            $order_id = mysqli_insert_id($conn);

            foreach ($_SESSION['cart'] as $item) {
                $pname = mysqli_real_escape_string($conn, $item['name']);
                $img   = mysqli_real_escape_string($conn, $item['img'] ?? '');
                $price = $item['price'];
                $qty   = $item['qty'];

                mysqli_query($conn, "INSERT INTO tbl_order_detail 
                    (order_id, product_name, product_img, price, qty) 
                    VALUES ('$order_id', '$pname', '$img', '$price', '$qty')");
            }

            $msg = "Cảm ơn bạn đã mua hàng! Mã đơn hàng của bạn là <strong>#" . str_pad($order_id, 5, '0', STR_PAD_LEFT) . "</strong>. Chúng tôi sẽ liên hệ sớm!";
        } else {
            $msg = "Có lỗi xảy ra, vui lòng thử lại!";
        }
    }

    // Xóa giỏ hàng và thông tin giao hàng
    unset($_SESSION['cart']);
    unset($_SESSION['delivery_info']);

    // Lưu thông báo thành công rồi chuyển về trang chủ
    $_SESSION['order_success'] = $msg;
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán - TORANO</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js"></script>
    <style>
        .payment { padding: 80px 0; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 15px; }
        .payment-top { display: flex; justify-content: center; gap: 100px; position: relative; margin-bottom: 60px; }
        .payment-top::before { content: ''; position: absolute; top: 50%; left: 10%; right: 10%; height: 4px; background: #ddd; z-index: 1; }
        .payment-top-item { width: 70px; height: 70px; background: #fff; border: 4px solid #ddd; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #999; z-index: 2; }
        .payment-top-item.active { border-color: #e74c3c; color: #e74c3c; transform: scale(1.15); box-shadow: 0 0 20px rgba(231,76,60,0.4); }

        .payment-content { display: flex; gap: 40px; flex-wrap: wrap; }
        .payment-content-left, .payment-content-right { flex: 1; min-width: 350px; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }

        .payment-content-left-method-payment-item {
            display: flex; align-items: center; padding: 15px; border: 2px solid #eee; border-radius: 10px; margin: 12px 0; cursor: pointer; transition: 0.3s;
        }
        .payment-content-left-method-payment-item:hover, 
        .payment-content-left-method-payment-item.active {
            border-color: #e74c3c; background: #fff5f5;
        }

        .payment-content-right-payment button {
            width: 100%; padding: 20px; background: #e74c3c; color: white; border: none; border-radius: 50px; font-size: 20px; font-weight: bold; cursor: pointer; margin-top: 20px;
        }
        .payment-content-right-payment button:hover { background: #c0392b; }
    </style>
</head>
<body>

<?php include "header.php"; ?>

<section class="payment">
    <div class="container">
        <div class="payment-top-wrap">
            <div class="payment-top">
                <div class="payment-top-cart payment-top-item"><i class="fas fa-shopping-cart"></i></div>
                <div class="payment-top-address payment-top-item"><i class="fas fa-map-marker-alt"></i></div>
                <div class="payment-top-payment payment-top-item active"><i class="fas fa-money-check-alt"></i></div>
            </div>
        </div>

        <form method="POST">
            <div class="payment-content row">
                <div class="payment-content-left">
                    <div style="background:#f8f9fa; padding:20px; border-radius:8px; margin-bottom:30px;">
                        <h3 style="margin-top:0; color:#e74c3c;">Thông tin nhận hàng</h3>
                        <p><strong>Họ tên:</strong> <?= htmlspecialchars($_SESSION['delivery_info']['name']) ?></p>
                        <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($_SESSION['delivery_info']['phone']) ?></p>
                        <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($_SESSION['delivery_info']['address']) ?></p>
                    </div>

                    <p style="font-weight:bold; font-size:18px; margin:20px 0 15px;">Phương thức thanh toán</p>
                    <div class="payment-content-left-method-payment-item active">
                        <input type="radio" name="payment_method" value="cod" checked style="margin-right:15px;">
                        <label>Thanh toán khi nhận hàng (COD)</label>
                    </div>
                    <div class="payment-content-left-method-payment-item">
                        <input type="radio" name="payment_method" value="momo" style="margin-right:15px;">
                        <label>Thanh toán qua Momo</label>
                    </div>
                    <div class="payment-content-left-method-payment-item">
                        <input type="radio" name="payment_method" value="bank" style="margin-right:15px;">
                        <label>Chuyển khoản ngân hàng</label>
                    </div>

                    <textarea name="note" placeholder="Ghi chú cho đơn hàng (không bắt buộc)" style="width:100%; padding:15px; border-radius:8px; border:1px solid #ddd; margin-top:20px; font-family:inherit;" rows="4"></textarea>
                </div>

                <div class="payment-content-right">
                    <h3 style="margin-top:0;">Đơn hàng (<?= count($_SESSION['cart']) ?> sản phẩm)</h3>
                    <table style="width:100%; margin:20px 0; font-size:16px;">
                        <tr><td>Tạm tính</td><td style="text-align:right;"><?= number_format($total_all) ?>đ</td></tr>
                        <tr><td>Phí vận chuyển</td><td style="text-align:right; color:<?= $shipping_fee==0?'green':'inherit' ?>;">
                            <?= $shipping_fee == 0 ? 'Miễn phí' : number_format($shipping_fee).'đ' ?>
                        </td></tr>
                        <tr style="border-top:2px solid #eee; font-size:20px; font-weight:bold; color:#e74c3c;">
                            <td>Tổng cộng</td>
                            <td style="text-align:right;"><?= number_format($final_total) ?>đ</td>
                        </tr>
                    </table>

                    <div class="payment-content-right-payment">
                        <button type="submit" name="submit_payment">
                            HOÀN TẤT ĐƠN HÀNG
                        </button>
                    </div>
                    <p style="text-align:center; margin-top:20px; color:#e74c3c;">
                        <a href="delivery.php">← Sửa thông tin giao hàng</a>
                    </p>
                </div>
            </div>
        </form>
    </div>
</section>

<?php include "footer.php"; ?>
</body>
</html>