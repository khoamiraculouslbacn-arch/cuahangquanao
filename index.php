<?php 
session_start();  // THÊM DÒNG NÀY
include_once __DIR__ . "/admin/config.php";
include_once __DIR__ . "/admin/class/product_class.php";
$product = new product;
$new_products = $product->get_products(null, null, null, 12, 0);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thời trang nam TORANO - Chất lượng & Phong cách</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js" crossorigin="anonymous"></script>
    <style>
        /* ------------------- SẢN PHẨM MỚI ------------------- */
        .app-container {
            padding: 80px 0 50px;
            background: #f8f8f8;
        }
        .section-title {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 50px;
            color: #1a1a1a;
            position: relative;
        }
        .section-title::after {
            content: "";
            width: 100px;
            height: 4px;
            background: black;
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
        }

        .product-content {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 25px;
            padding: 0 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .product-item {
            width: 280px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.4s ease;
            text-align: center;
        }

        .product-item:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 35px rgba(0,0,0,0.15);
        }

        .product-item img {
            width: 100%;
            height: 320px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-item:hover img {
            transform: scale(1.08);
        }

        .product-item h3 {
            font-size: 17px;
            margin: 15px 10px 8px;
            color: #333;
            height: 50px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .product-item p {
            font-size: 18px;
            font-weight: bold;
            margin: 10px 0 20px;
            color: #e74c3c;
        }

        .product-item p del {
            color: #999;
            font-weight: normal;
            font-size: 15px;
            margin-right: 8px;
        }

        .view-more {
            text-align: center;
            margin: 60px 0 30px;
        }

        .view-more a {
            display: inline-block;
            padding: 14px 40px;
            background: black;
            color: white;
            font-size: 16px;
            font-weight: bold;
            border-radius: 30px;
            transition: 0.3s;
        }

        .view-more a:hover {
            background: #333;
            transform: scale(1.05);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .product-item { width: 45%; }
            .product-item img { height: 280px; }
        }
        @media (max-width: 480px) {
            .product-item { width: 90%; }
            .section-title { font-size: 26px; }
        }
    </style>
</head>
<body>

<?php include "header.php"; ?>
<?php if(isset($_GET['msg'])): ?>
        <div style="text-align:center; padding:20px; background:#d4edda; color:green; font-size:18px; margin:20px auto; max-width:1200px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
            <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>
<!-- Slider -->
<section id="Slider">
    <div class="aspect-ratio-169">
        <img src="project/images/promo/promo1.jpg" alt="Khuyến mãi">
        <img src="project/images/promo/promo2.avif" alt="Sale">
        <img src="project/images/promo/promo3.avif" alt="New collection">
    </div>
    <div class="dot-container">
        <div class="dot active"></div>
        <div class="dot"></div>
        <div class="dot"></div>
    </div>
</section>

<!-- SẢN PHẨM MỚI NHẤT -->
<section class="app-container">
    <h2 class="section-title">SẢN PHẨM MỚI NHẤT</h2>
    
    <div class="product-content row">
        <?php if($new_products && $new_products->num_rows > 0): ?>
            <?php while($p = $new_products->fetch_assoc()): ?>
            <div class="product-item">
                <a href="product.php?id=<?= $p['product_id'] ?>">
                    <img src="admin/uploads/<?= htmlspecialchars($p['product_img']) ?>" 
                         alt="<?= htmlspecialchars($p['product_name']) ?>">
                </a>
                <h3><?= htmlspecialchars($p['product_name']) ?></h3>
                <p>
                    <?php if($p['product_price_new'] > 0): ?>
                        <del><?= number_format($p['product_price']) ?>đ</del>
                        <strong><?= number_format($p['product_price_new']) ?>đ</strong>
                    <?php else: ?>
                        <strong><?= number_format($p['product_price']) ?>đ</strong>
                    <?php endif; ?>
                </p>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align:center; width:100%; font-size:18px; color:#666;">Chưa có sản phẩm nào!</p>
        <?php endif; ?>
    </div>

    <div class="view-more">
        <a href="category.php">XEM TẤT CẢ SẢN PHẨM</a>
    </div>
</section>

<!-- Footer -->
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
    // Sticky Header
    window.addEventListener("scroll", function() {
        document.querySelector("header").classList.toggle("sticky", window.pageYOffset > 0);
    });

    // Slider tự động
    const imgPosition = document.querySelectorAll(".aspect-ratio-169 img");
    const imgContainer = document.querySelector('.aspect-ratio-169');
    const dotItem = document.querySelectorAll(".dot");
    let index = 0;

    imgPosition.forEach((img, i) => {
        img.style.left = i * 100 + "%";
        dotItem[i].addEventListener("click", () => slider(i));
    });

    function slider(i) {
        imgContainer.style.left = "-" + i * 100 + "%";
        document.querySelector(".dot.active").classList.remove("active");
        dotItem[i].classList.add("active");
        index = i;
    }

    function nextSlide() {
        index++;
        if (index >= imgPosition.length) index = 0;
        slider(index);
    }

    setInterval(nextSlide, 5000);
</script>

</body>
</html>

