<?php 
session_start();  // THÊM DÒNG NÀY
include_once __DIR__ . "/admin/config.php";
include_once __DIR__ . "/admin/class/product_class.php";
$product = new product;

// === LẤY THAM SỐ CHÍNH XÁC ===
$cat   = isset($_GET['cat'])   ? intval($_GET['cat']) : 0;
$brand = isset($_GET['brand']) ? trim($_GET['brand']) : 'all';
$sort  = isset($_GET['sort'])  ? $_GET['sort'] : '';
$page  = isset($_GET['page'])  ? max(1, intval($_GET['page'])) : 1;

$limit  = 12;
$offset = ($page - 1) * $limit;

// XỬ LÝ ĐÚNG THAM SỐ CHO HÀM
$brand_param = ($brand === 'all' || $brand === '') ? null : $brand;

$products = $product->get_products($cat, $brand_param, $sort, $limit, $offset);
$total    = $product->count_products($cat, $brand_param);
$total_pages = $total > 0 ? ceil($total / $limit) : 1;

// Tên danh mục
$cat_name = "Tất cả sản phẩm";
if($cat > 0) {
    $tmp = $product->show_category();
    while($c = $tmp->fetch_assoc()) {
        if($c['category_id'] == $cat) {
            $cat_name = $c['category_name'];
            break;
        }
    }
}
$cat_name = htmlspecialchars($cat_name);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $cat_name ?> - TORANO</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js" crossorigin="anonymous"></script>

    <style>
        /* === SỬA LẠI ĐỂ ĐẸP NHƯ INDEX.PHP === */
        .category-right-content {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 30px;
            padding: 30px 0;
            justify-items: center;
        }
        .category-right-item {
            width: 260px;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            text-align: center;
        }
        .category-right-item:hover {
            transform: translateY(-15px);
            box-shadow: 0 25px 40px rgba(0,0,0,0.18);
        }
        .category-right-item img {
            width: 100%;
            height: 320px;
            object-fit: cover; /* QUAN TRỌNG: giữ tỷ lệ ảnh */
            border-bottom: 1px solid #eee;
        }
        .category-right-item h1 {
            font-size: 16px;
            margin: 15px 12px 8px;
            height: 50px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            color: #333;
        }
        .category-right-item p {
            font-size: 19px;
            font-weight: bold;
            color: #e74c3c;
            margin: 0 12px 18px;
        }
        .category-right-item p del {
            color: #999;
            font-weight: normal;
            font-size: 15px;
            margin-right: 8px;
        }

        /* Nút sắp xếp đẹp hơn */
        .category-right-top-item select {
            padding: 12px 20px;
            border: 2px solid #333;
            border-radius: 30px;
            background: white;
            font-size: 15px;
            min-width: 220px;
            cursor: pointer;
        }
        .category-right-top-item select:focus {
            outline: none;
            border-color: #000;
        }

        /* Phân trang */
        .pagination {
            text-align: center;
            margin: 50px 0 30px;
        }
        .page-btn {
            display: inline-block;
            padding: 10px 16px;
            margin: 0 6px;
            border: 1px solid #ddd;
            border-radius: 50px;
            background: white;
            color: #333;
            text-decoration: none;
            min-width: 44px;
            transition: 0.3s;
        }
        .page-btn:hover, .page-btn.active {
            background: black;
            color: white;
            border-color: black;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .category-right-content { grid-template-columns: repeat(2, 1fr); }
            .category-right-item { width: 100%; }
        }
        @media (max-width: 480px) {
            .category-right-content { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include "header.php"; ?>

<section class="category">
    <div class="container">
        <div class="row">

            <!-- Danh mục bên trái -->
            <div class="category-left">
                <ul>
                    <li><a href="category.php"><strong>Tất cả sản phẩm</strong></a></li>
                    <?php 
                    $all_cats = $product->show_category();
                    while($c = $all_cats->fetch_assoc()): 
                    ?>
                    <li class="<?= $cat == $c['category_id'] ? 'active' : '' ?>">
                        <a href="category.php?cat=<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></a>
                        <?php if($product->show_brand_ajax($c['category_id'])->num_rows > 0): ?>
                        <ul>
                            <li><a href="category.php?cat=<?= $c['category_id'] ?>&brand=all">Tất cả</a></li>
                            <?php 
                            $brands = $product->show_brand_ajax($c['category_id']);
                            while($b = $brands->fetch_assoc()): ?>
                            <li><a href="category.php?cat=<?= $c['category_id'] ?>&brand=<?= $b['brand_id'] ?>">
                                <?= htmlspecialchars($b['brand_name']) ?>
                            </a></li>
                            <?php endwhile; ?>
                        </ul>
                        <?php endif; ?>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <!-- Nội dung chính -->
            <div class="category-right">
                <div class="category-right-top row">
                    <div class="category-right-top-item">
                        <h2><?= $cat_name ?> (<?= $total ?> sản phẩm)</h2>
                    </div>
                    <div class="category-right-top-item">
                        <select onchange="window.location = this.value">
                            <option value="">Sắp xếp theo</option>
                            <option value="category.php?cat=<?= $cat ?>&brand=<?= $brand ?>&sort=price_asc"  <?= $sort=='price_asc' ?'selected':'' ?>>Giá: Thấp đến Cao</option>
                            <option value="category.php?cat=<?= $cat ?>&brand=<?= $brand ?>&sort=price_desc" <?= $sort=='price_desc'?'selected':'' ?>>Giá: Cao đến Thấp</option>
                            <option value="category.php?cat=<?= $cat ?>&brand=<?= $brand ?>&sort=newest"     <?= $sort=='newest'?'selected':'' ?>>Mới nhất</option>
                        </select>
                    </div>
                </div>

                <div class="category-right-content row">
                    <?php if($products && $products->num_rows > 0): ?>
                        <?php while($p = $products->fetch_assoc()): ?>
                        <div class="category-right-item">
                            <a href="product.php?id=<?= $p['product_id'] ?>">
                                <img src="admin/uploads/<?= htmlspecialchars($p['product_img']) ?>" 
                                     alt="<?= htmlspecialchars($p['product_name']) ?>">
                            </a>
                            <h1><?= htmlspecialchars($p['product_name']) ?></h1>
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
                        <p style="grid-column: 1/-1; text-align:center; padding:100px; color:#666;">
                            Chưa có sản phẩm nào trong danh mục này.
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Phân trang giữ đúng tham số -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php 
                    $base = "category.php?cat=$cat&brand=$brand";
                    if($sort) $base .= "&sort=$sort";
                    for($i=1; $i<=$total_pages; $i++): ?>
                        <a href="<?= $base ?>&page=<?= $i ?>" 
                           class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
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
</script>

</body>
</html>