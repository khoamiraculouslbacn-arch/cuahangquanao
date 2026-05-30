<?php
session_start();
include_once "admin/config.php";
include_once "admin/database.php";

$db = new Database();
$conn = $db->link;

$customer = $_SESSION['customer'] ?? null;
$isLoggedIn = $customer !== null;

$total_price = 0;
$total_items = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total_price += $item['price'] * $item['qty'];
        $total_items += $item['qty'];
    }
}

// Xóa sản phẩm
if (isset($_GET['del'])) {
    unset($_SESSION['cart'][$_GET['del']]);
    header("Location: cart.php");
    exit;
}

// Cập nhật số lượng và size
if (isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $id => $qty) {
        $qty = (int)$qty;
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id]['qty'] = $qty;
            // Cập nhật size nếu có
            if (isset($_POST['size'][$id])) {
                $_SESSION['cart'][$id]['size'] = $_POST['size'][$id];
            }
        }
    }
    header("Location: cart.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - TORANO</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js" crossorigin="anonymous"></script>
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .cart-wrapper { display: flex; gap: 30px; flex-wrap: wrap; margin-top: 30px; }
        .cart-left { flex: 2; min-width: 300px; }
        .cart-right { flex: 1; min-width: 320px; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.08); position: sticky; top: 20px; align-self: flex-start; }

        /* Bảng sản phẩm đẹp */
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }
        .cart-table th {
            background: #333;
            color: white;
            padding: 18px 10px;
            text-align: center;
            font-weight: 600;
            font-size: 15px;
        }
        .cart-table td {
            padding: 20px 10px;
            text-align: center;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        .cart-table tr:last-child td { border-bottom: none; }

        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        .product-name {
            font-weight: 500;
            color: #333;
            text-align: left !important;
        }
        .size-text { color: #666; font-size: 14px; }
        .price { color: #e74c3c; font-weight: bold; }
        .qty-input {
            width: 70px;
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        .delete-btn {
            color: #e74c3c;
            font-weight: bold;
            text-decoration: none;
        }
        .delete-btn:hover { text-decoration: underline; }

        .update-btn {
            margin: 20px 0;
            padding: 12px 30px;
            background: #333;
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 16px;
        }
        .update-btn:hover { background: #000; }

        /* Phần tóm tắt */
        .summary-title { font-size: 20px; font-weight: bold; margin-bottom: 15px; }
        .summary-line { display: flex; justify-content: space-between; margin: 12px 0; font-size: 16px; }
        .total-price {
            font-size: 24px;
            color: #e74c3c;
            font-weight: bold;
            padding: 15px 0;
            border-top: 2px solid #eee;
            margin-top: 10px;
        }
        .free-ship {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            margin: 15px 0;
        }
        .btn-continue {
            display: block;
            width: 100%;
            padding: 16px;
            background: #6c757d;
            color: white;
            text-align: center;
            border-radius: 50px;
            text-decoration: none;
            margin: 15px 0;
            font-weight: bold;
        }
        .btn-checkout {
            display: block;
            width: 100%;
            padding: 18px;
            background: #e74c3c;
            color: white;
            text-align: center;
            border-radius: 50px;
            font-size: 20px;
            font-weight: bold;
            text-decoration: none;
        }
        .btn-continue:hover, .btn-checkout:hover { opacity: 0.9; transform: translateY(-2px); }

        .login-notice {
            background: #e3f2fd;
            padding: 18px;
            border-radius: 10px;
            text-align: center;
            margin-top: 20px;
            font-size: 15px;
        }
        .login-notice a {
            color: #e74c3c;
            font-weight: bold;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .cart-wrapper { flex-direction: column; }
            .cart-table th, .cart-table td { font-size: 14px; padding: 12px 6px; }
            .product-name { font-size: 14px; }
        }
    </style>
</head>
<body>

<?php include "header.php"; ?>

<div class="container">
    <h2 style="text-align:center; margin:40px 0; font-size:28px;">Giỏ hàng của bạn</h2>

    <div class="cart-wrapper">
        <!-- BẢNG SẢN PHẨM -->
        <div class="cart-left">
            <?php if (empty($_SESSION['cart'])): ?>
                <div style="text-align:center; padding:100px; background:white; border-radius:12px; box-shadow:0 5px 20px rgba(0,0,0,0.08);">
                    <h3>Giỏ hàng trống</h3>
                    <p style="margin:20px 0;"><a href="index.php" style="color:#e74c3c; font-weight:bold;">Tiếp tục mua sắm</a></p>
                </div>
            <?php else: ?>
                <form method="POST">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th width="12%">Hình ảnh</th>
                                <th width="30%">Sản phẩm</th>
                                <th width="12%">Size</th>
                                <th width="15%">Số lượng</th>
                                <th width="18%">Thành tiền</th>
                                <th width="8%">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['cart'] as $id => $item): 
                                $img_path = !empty($item['img']) ? 'admin/uploads/' . $item['img'] : 'images/no-image.jpg';
                                $thanh_tien = $item['price'] * $item['qty'];
                            ?>
                                <tr>
                                    <td>
                                        <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="product-img">
                                    </td>
                                    <td class="product-name">
                                        <?= htmlspecialchars($item['name']) ?>
                                        <div class="size-text">Giá: <?= number_format($item['price']) ?>đ</div>
                                    </td>
                                    <td>
                                        <select name="size[<?= $id ?>]" style="padding:6px 12px;border-radius:6px;">
                                            <?php
                                            $sizes = ['S','M','L','XL'];
                                            $currentSize = $item['size'] ?? 'Freesize';
                                            foreach ($sizes as $sz):
                                            ?>
                                                <option value="<?= $sz ?>" <?= $sz == $currentSize ? 'selected' : '' ?>><?= $sz ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="qty[<?= $id ?>]" value="<?= $item['qty'] ?>" min="1" class="qty-input">
                                    </td>
                                    <td class="price"><?= number_format($thanh_tien) ?><sup>đ</sup></td>
                                    <td>
                                        <a href="cart.php?del=<?= $id ?>" class="delete-btn" onclick="return confirm('Xóa sản phẩm này khỏi giỏ hàng?')">X</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <button type="submit" name="update_cart" class="update-btn">
                        Cập nhật giỏ hàng
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- TÓM TẮT ĐƠN HÀNG -->
        <div class="cart-right">
            <div class="summary-title">Tóm tắt đơn hàng</div>
            <div class="summary-line">
                <span>Tổng sản phẩm:</span>
                <strong><?= $total_items ?> sản phẩm</strong>
            </div>
            <div class="summary-line">
                <span>Tổng tiền hàng:</span>
                <strong><?= number_format($total_price) ?>đ</strong>
            </div>

            <?php if ($total_price >= 1000000): ?>
                <div class="free-ship">
                    Chúc mừng! Bạn được <strong>MIỄN PHÍ SHIP</strong> cho đơn từ 1.000.000đ
                </div>
            <?php endif; ?>

            <div class="total-price">
                Tạm tính: <?= number_format($total_price) ?>đ
            </div>

            <a href="index.php" class="btn-continue">TIẾP TỤC MUA SẮM</a>
            <a href="delivery.php" class="btn-checkout">THANH TOÁN NGAY</a>

            <?php if (!$isLoggedIn): ?>
                <div class="login-notice">
                    Đăng nhập để tích điểm thưởng!<br>
                    <a href="login.php">Đăng nhập ngay</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
</body>
</html>