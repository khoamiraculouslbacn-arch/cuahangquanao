<?php
session_start();
include_once "admin/config.php";
include_once "admin/database.php";
include_once "admin/class/product_class.php";

$product = new product();
$db = new Database();
$conn = $db->link;

// Lấy ID sản phẩm từ URL
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$product_id = intval($_GET['id']);

// Lấy thông tin sản phẩm
$result = $product->get_product_by_id($product_id);
if(!$result || $result->num_rows == 0) {
    echo "<h2 style='text-align:center;padding:100px;'>Sản phẩm không tồn tại!</h2>";
    exit;
}
$row = $result->fetch_assoc();

// Lấy ảnh phụ (nếu có)
$img_desc = $product->get_product_images($product_id);

// Xử lý thêm vào giỏ hàng
if(isset($_POST['add_to_cart'])) {
    $qty = intval($_POST['qty'] ?? 1);
    $size = $_POST['size'] ?? 'Freesize';

    if($qty < 1) $qty = 1;

    $_SESSION['cart'][$product_id] = [
        'name'  => $row['product_name'],
        'price' => $row['product_price_new'] > 0 ? $row['product_price_new'] : $row['product_price'],
        'qty'   => $qty,
        'size'  => $size,
        'img'   => $row['product_img'] ?? null
    ];

    // Tùy chọn: hiện thông báo đẹp
    echo "<script>alert('Đã thêm vào giỏ hàng!'); location.href='cart.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($row['product_name']) ?> - TORANO</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js"></script>
    <style>
        .product-detail { padding: 60px 0; background: #f8f9fa; }
        .container { max-width: 1200px; margin: auto; padding: 0 15px; }
        .product-content { display: flex; gap: 50px; flex-wrap: wrap; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
        .product-gallery { flex: 1; min-width: 300px; }
        .main-img { width: 100%; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .thumb-images { display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap; }
        .thumb-images img { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid #eee; transition: 0.3s; }
        .thumb-images img:hover, .thumb-images img.active { border-color: #e74c3c; }

        .product-info { flex: 1; min-width: 300px; }
        .product-name { font-size: 28px; font-weight: bold; margin-bottom: 10px; }
        .product-brand { color: #666; font-size: 16px; margin-bottom: 15px; }
        .product-price { font-size: 32px; color: #e74c3c; font-weight: bold; margin: 20px 0; }
        .old-price { font-size: 20px; color: #999; text-decoration: line-through; margin-left: 15px; }
        .product-desc { line-height: 1.8; color: #444; margin: 25px 0; padding: 20px; background: #f9f9f9; border-radius: 10px; }

        .size-select { margin: 20px 0; }
        .size-select label { font-weight: bold; display: block; margin-bottom: 10px; }
        .size-options { display: flex; gap: 12px; flex-wrap: wrap; }
        .size-btn { padding: 12px 20px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: 0.3s; }
        .size-btn:hover, .size-btn.active { border-color: #e74c3c; background: #e74c3c; color: white; }

        .quantity { display: flex; align-items: center; gap: 15px; margin: 20px 0; }
        .quantity input { width: 80px; padding: 12px; text-align: center; border: 1px solid #ddd; border-radius: 8px; font-size: 18px; }

        .btn-add-cart {
            display: block; width: 100%; padding: 18px; background: #e74c3c; color: white; 
            border: none; border-radius: 50px; font-size: 20px; font-weight: bold; cursor: pointer; margin-top: 20px;
            transition: 0.3s;
        }
        .btn-add-cart:hover { background: #c0392b; }
    </style>
</head>
<body>

<?php include "header.php"; ?>

<section class="product-detail">
    <div class="container">
        <div class="product-content">
            <!-- Ảnh sản phẩm -->
            <div class="product-gallery">
                <img src="uploads/<?= htmlspecialchars($row['product_img'] ?: 'no-image.jpg') ?>" 
                     alt="<?= htmlspecialchars($row['product_name']) ?>" class="main-img" id="mainImg">

                <div class="thumb-images">
                    <img src="uploads/<?= htmlspecialchars($row['product_img'] ?: 'no-image.jpg') ?>" 
                         onclick="changeImg(this)" class="active">
                    <?php if($img_desc && $img_desc->num_rows > 0): 
                        while($img = $img_desc->fetch_assoc()): ?>
                        <img src="uploads/<?= htmlspecialchars($img['product_img_desc']) ?>" 
                             onclick="changeImg(this)">
                        <?php endwhile; endif; ?>
                </div>
            </div>

            <!-- Thông tin sản phẩm -->
            <div class="product-info">
                <h1 class="product-name"><?= htmlspecialchars($row['product_name']) ?></h1>
                <div class="product-brand">Thương hiệu: <?= htmlspecialchars($row['brand_name'] ?? 'TORANO') ?></div>

                <div class="product-price">
                    <?= number_format($row['product_price_new'] > 0 ? $row['product_price_new'] : $row['product_price']) ?>đ
                    <?php if($row['product_price_new'] > 0): ?>
                        <span class="old-price"><?= number_format($row['product_price']) ?>đ</span>
                    <?php endif; ?>
                </div>

                <form method="POST">
                    <!-- Chọn size -->
                    <div class="size-select">
                        <label>Chọn size:</label>
                        <div class="size-options">
                            <div class="size-btn active" onclick="selectSize('S')">S</div>
                            <div class="size-btn" onclick="selectSize('M')">M</div>
                            <div class="size-btn" onclick="selectSize('L')">L</div>
                            <div class="size-btn" onclick="selectSize('XL')">XL</div>
                            <div class="size-btn" onclick="selectSize('XXL')">XXL</div>
                        </div>
                        <input type="hidden" name="size" id="selectedSize" value="S">
                    </div>

                    <!-- Số lượng -->
                    <div class="quantity">
                        <label>Số lượng:</label>
                        <input type="number" name="qty" value="1" min="1" max="99">
                    </div>

                    <button type="submit" name="add_to_cart" class="btn-add-cart">
                        THÊM VÀO GIỎ HÀNG
                    </button>
                </form>

                <div class="product-desc">
                    <strong>Mô tả sản phẩm:</strong><br>
                    <?= nl2br(htmlspecialchars($row['product_desc'] ?: 'Sản phẩm chất lượng cao, form dáng chuẩn, phù hợp mọi phong cách.')) ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "footer.php"; ?>

<script>
// Đổi ảnh chính
function changeImg(img) {
    document.getElementById('mainImg').src = img.src;
    document.querySelectorAll('.thumb-images img').forEach(i => i.classList.remove('active'));
    img.classList.add('active');
}

// Chọn size
function selectSize(size) {
    document.querySelectorAll('.size-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('selectedSize').value = size;
}
</script>

</body>
</html>