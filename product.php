<?php 
session_start();
include_once "admin/config.php";
include_once "admin/class/product_class.php";

$product = new product;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$detail = $product->get_product_by_id($id);
$images = $product->get_product_images($id);

if(!$detail || $detail->num_rows == 0) {
    echo "<h2 style='text-align:center; padding:100px;'>Sản phẩm không tồn tại!</h2>";
    exit;
}
$p = $detail->fetch_assoc();

// Thêm vào giỏ hàng
if(isset($_POST['add_to_cart'])) {
    $qty = max(1, intval($_POST['quantity']));
    $size = $_POST['size'] ?? 'M';

    if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $cart_key = $id . '_' . $size;

    if(isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$cart_key] = [
            'id' => $id,
            'name' => $p['product_name'],
            'price' => $p['product_price_new'] > 0 ? $p['product_price_new'] : $p['product_price'],
            'img' => $p['product_img'],
            'qty' => $qty,
            'size' => $size
        ];
    }
}

$cart_count = 0;
if(isset($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) $cart_count += $item['qty'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($p['product_name']) ?> - Torano</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js" crossorigin="anonymous"></script>
    <style>
        .size-option { 
            display: inline-block; padding: 8px 12px; border: 1px solid #ddd; margin: 0 8px 8px 0; cursor: pointer; transition: all 0.3s; 
        }
        .size-option.active { 
            background: black; color: white; border-color: black; 
        }
        .quantity-input { width: 60px; height: 40px; text-align:center; border:1px solid #ddd; }
        .quantity-btn { width:40px; height:40px; border:1px solid #ddd; background:#f9f9f9; cursor:pointer; font-weight:bold; }
        .cart-icon { position:relative; display:inline-block; }
        .cart-icon span { 
            position:absolute; top:-10px; right:-10px; background:red; color:white; 
            font-size:11px; width:20px; height:20px; border-radius:50%; 
            display:flex; align-items:center; justify-content:center; 
        }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <a href="index.php"><img src="project/images/promo/torano.png" alt="Logo"></a>
    </div>
    <div class="menu">
        <?php $cats = $product->show_category(); while($c = $cats->fetch_assoc()): ?>
        <li>
            <a href="category.php?cat=<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></a>
            <?php 
            $brands = $product->show_brand_ajax($c['category_id']);
            if($brands && $brands->num_rows > 0): ?>
                <ul class="sub-menu">
                    <?php while($b = $brands->fetch_assoc()): ?>
                    <li><a href="category.php?cat=<?= $c['category_id'] ?>&brand=<?= $b['brand_id'] ?>"><?= htmlspecialchars($b['brand_name']) ?></a></li>
                    <?php endwhile; ?>
                </ul>
            <?php endif; ?>
        </li>
        <?php endwhile; ?>
    </div>
    <div class="others">
        <li><a class="fa fa-user" href="#"></a></li>
        <li class="cart-icon">
            <a class="fa fa-shopping-bag" href="cart.php"></a>
            <?php if($cart_count > 0): ?><span><?= $cart_count ?></span><?php endif; ?>
        </li>
    </div>
</header>

<section class="product">
    <div class="container">
        <div class="product-top row">
            <span><a href="index.php">Trang chủ</a></span> → 
            <span><a href="category.php?cat=<?= $p['category_id'] ?>"><?= htmlspecialchars($p['category_name']) ?></a></span> → 
            <span><a href="category.php?cat=<?= $p['category_id'] ?>&brand=<?= $p['brand_id'] ?>"><?= htmlspecialchars($p['brand_name']) ?></a></span> → 
            <span><?= htmlspecialchars($p['product_name']) ?></span>
        </div>

        <div class="product-content row">
            <!-- Ảnh sản phẩm -->
            <div class="product-content-left row">
                <div class="product-content-left-big-img">
                    <img id="bigImg" src="admin/uploads/<?= htmlspecialchars($p['product_img']) ?>" alt="">
                </div>
                <div class="product-content-left-small-img">
                    <img src="admin/uploads/<?= htmlspecialchars($p['product_img']) ?>" class="small-img active" alt="">
                    <?php if($images): while($img = $images->fetch_assoc()): ?>
                        <img src="admin/uploads/<?= htmlspecialchars($img['product_img_desc']) ?>" class="small-img" alt="">
                    <?php endwhile; endif; ?>
                </div>
            </div>

            <!-- Thông tin sản phẩm -->
            <div class="product-content-right">
                <h1><?= htmlspecialchars($p['product_name']) ?></h1>

                <div class="product-content-right-product-price">
                    <?php if($p['product_price_new'] > 0): ?>
                        <del><?= number_format($p['product_price']) ?>đ</del>
                        <span style="color:red;font-size:28px;font-weight:bold;margin-left:10px;">
                            <?= number_format($p['product_price_new']) ?>đ
                        </span>
                    <?php else: ?>
                        <span style="font-size:28px;font-weight:bold;"><?= number_format($p['product_price']) ?>đ</span>
                    <?php endif; ?>
                </div>

                <form method="POST">
                    <div class="product-content-right-product-size">
                        <p style="font-weight:bold;margin:20px 0 10px;">Chọn size:</p>
                        <div class="size">
                            <span class="size-option active" data-size="S">S</span>
                            <span class="size-option" data-size="M">M</span>
                            <span class="size-option" data-size="L">L</span>
                            <span class="size-option" data-size="XL">XL</span>
                        </div>
                        <input type="hidden" name="size" id="selectedSize" value="S">
                    </div>

                    <div class="quantity" style="align-items:center;margin:20px 0;">
                        <p style="font-weight:bold;margin-right:15px;">Số lượng:</p>
                        <button type="button" class="quantity-btn" onclick="changeQty(-1)">-</button>
                        <input type="text" name="quantity" class="quantity-input" value="1" readonly>
                        <button type="button" class="quantity-btn" onclick="changeQty(1)">+</button>
                    </div>

                    <div class="product-content-right-product-button">
                        <button type="submit" name="add_to_cart" style="background:black;color:white;height:50px;padding:0 20px;font-size:16px;">
                            <i class="fas fa-shopping-cart"></i> THÊM VÀO GIỎ HÀNG
                        </button>
                        <a href="category.php?cat=<?= $p['category_id'] ?>&brand=<?= $p['brand_id'] ?>" style="border:2px solid #ff4500;color:#ff4500;height:50px;padding:0 20px;margin-left:10px;display:inline-block;line-height:46px;text-align:center;text-decoration:none;font-weight:bold;">
                            TÌM TẠI CỬA HÀNG
                        </a>
                    </div>
                </form>

                <div class="product-content-right-product-icon row" style="margin:30px 0;justify-content:center;">
                    <div class="product-content-right-product-icon-item"><i class="fas fa-phone-alt"></i><p>Hotline</p></div>
                    <div class="product-content-right-product-icon-item"><i class="far fa-comments"></i><p>Chat</p></div>
                    <div class="product-content-right-product-icon-item"><i class="far fa-envelope"></i><p>Mail</p></div>
                </div>

                <!-- CHỈ CÒN TAB CHI TIẾT -->
                <div class="product-content-right-bottom">
                    <div class="product-content-right-bottom-top">↓</div>
                    <div class="product-content-right-bottom-content-big" style="transition: max-height 0.4s ease; overflow:hidden; max-height:0;">
                        <div class="product-content-right-bottom-content-title" style="border-bottom:2px solid #ddd;padding-bottom:10px;margin-bottom:15px;">
                            <p style="font-weight:bold;font-size:18px;">Chi tiết sản phẩm</p>
                        </div>
                        <div class="product-content-right-bottom-content-chitiet">
                            <?= nl2br(htmlspecialchars($p['product_desc'] ?? 'Chưa có mô tả chi tiết cho sản phẩm này.')) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="footer-top">
        <li><a href="">Liên hệ</a></li>
        <li><a href="">Tuyển dụng</a></li>
        <li><a href="">Giới thiệu</a></li>
        <li>
            <a href="" class="fab fa-facebook-f"></a>
            <a href="" class="fab fa-twitter"></a>
            <a href="" class="fab fa-youtube"></a>
        </li>
    </div>
    <div class="footer-bottom">
        <p><b>Đề tài: Website cửa hàng thời trang nam</b><br>
        Thành viên: Nguyễn Đăng Khoa - 22103100102</p>
    </div>
</footer>

<script>
// Sticky header
window.addEventListener('scroll', () => {
    document.querySelector('header').classList.toggle('sticky', window.scrollY > 0);
});

// Đổi ảnh lớn
document.querySelectorAll('.small-img').forEach(img => {
    img.onclick = function() {
        document.querySelectorAll('.small-img').forEach(i => i.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('bigImg').src = this.src;
    }
});

// Chọn size
document.querySelectorAll('.size-option').forEach(el => {
    el.onclick = function() {
        document.querySelectorAll('.size-option').forEach(s => s.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('selectedSize').value = this.getAttribute('data-size');
    }
});

// Tăng giảm số lượng
function changeQty(n) {
    let input = document.querySelector('.quantity-input');
    let val = parseInt(input.value) + n;
    if(val < 1) val = 1;
    input.value = val;
}

// Mở/đóng phần chi tiết
document.querySelector('.product-content-right-bottom-top').onclick = function() {
    const content = document.querySelector('.product-content-right-bottom-content-big');
    if(content.style.maxHeight && content.style.maxHeight !== '0px') {
        content.style.maxHeight = '0';
        this.innerHTML = '↓';
    } else {
        content.style.maxHeight = content.scrollHeight + 'px';
        this.innerHTML = '↑';
    }
};
</script>

</body>
</html>