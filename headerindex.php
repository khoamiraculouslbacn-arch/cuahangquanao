<?php 
session_start(); 
include_once "admin/config.php";
include_once "admin/class/product_class.php";
$product = new product;

// Đếm số lượng giỏ hàng
$cart_count = 0;
if(isset($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) $cart_count += $item['qty'];
}
?>

<header>
    <div class="container">
        <div class="logo">
            <a href="index.php"><img src="project/images/promo/torano.png" alt="TORANO"></a>
        </div>

        <ul class="menu">
            <?php $cats = $product->show_category(); while($c = $cats->fetch_assoc()): ?>
            <li>
                <a href="category.php?cat=<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></a>
                <?php 
                $brands = $product->show_brand_ajax($c['category_id']);
                if($brands && $brands->num_rows > 0): ?>
                <ul class="sub-menu">
                    <?php while($b = $brands->fetch_assoc()): ?>
                    <li><a href="category.php?cat=<?= $c['category_id'] ?>&brand=<?= $b['brand_id'] ?>">
                        <?= htmlspecialchars($b['brand_name']) ?>
                    </a></li>
                    <?php endwhile; ?>
                </ul>
                <?php endif; ?>
            </li>
            <?php endwhile; ?>
        </ul>

        <div class="others">
            <li style="list-style:none;position:relative;">
                <input type="text" placeholder="Tìm kiếm sản phẩm...">
                <i class="fas fa-search" style="position:absolute;right:15px;top:12px;color:#999;"></i>
            </li>

            <!-- NÚT ĐĂNG NHẬP / TÀI KHOẢN -->
            <li>
                <?php if(isset($_SESSION['customer'])): 
                    $user = $_SESSION['customer'];
                ?>
                    <a href="profile.php" class="fa fa-user" title="Tài khoản"></a>
                    <span style="font-size:14px;margin-left:8px;color:#e74c3c;font-weight:bold;">
                        <?= htmlspecialchars($user['customer_name']) ?> (<?= $user['points'] ?>đ)
                    </span>
                <?php else: ?>
                    <a href="login.php" class="fa fa-user" title="Đăng nhập / Đăng ký"></a>
                <?php endif; ?>
            </li>

            <!-- GIỎ HÀNG -->
            <li class="cart-icon">
                <a href="cart.php" class="fa fa-shopping-bag" title="Giỏ hàng"></a>
                <?php if($cart_count > 0): ?>
                    <span><?= $cart_count ?></span>
                <?php endif; ?>
            </li>
        </div>
    </div>
</header>

<style>
    header { background:white; padding:15px 0; position:sticky; top:0; z-index:1000; box-shadow:0 2px 15px rgba(0,0,0,0.1); }
    .container { max-width:1200px; margin:auto; padding:0 20px; display:flex; justify-content:space-between; align-items:center; }
    .logo img { height:60px; }
    .menu { display:flex; gap:40px; list-style:none; margin:0; padding:0; }
    .menu > li { position:relative; }
    .menu a { color:#333; font-weight:600; text-decoration:none; font-size:16px; }
    .menu a:hover { color:#e74c3c; }
    .sub-menu { display:none; position:absolute; top:100%; left:0; background:white; min-width:200px; 
                box-shadow:0 10px 30px rgba(0,0,0,0.15); border-radius:10px; padding:10px 0; }
    .menu li:hover > .sub-menu { display:block; }
    .sub-menu a { padding:10px 20px; display:block; font-weight:normal; }
    .sub-menu a:hover { background:#f8f8f8; color:#e74c3c; }

    .others { display:flex; align-items:center; gap:25px; list-style:none; margin:0; padding:0; }
    .others input { padding:10px 40px 10px 15px; border:1px solid #ddd; border-radius:30px; width:220px; }
    .others a { color:#333; font-size:22px; text-decoration:none; position:relative; }
    .cart-icon span { position:absolute; top:-10px; right:-10px; background:#e74c3c; color:white; 
                      font-size:12px; width:20px; height:20px; border-radius:50%; display:flex; 
                      align-items:center; justify-content:center; }
    .sticky { box-shadow:0 5px 20px rgba(0,0,0,0.15); }
</style>

<script>
    window.addEventListener('scroll', () => {
        document.querySelector('header').classList.toggle('sticky', window.scrollY > 0);
    });
</script>