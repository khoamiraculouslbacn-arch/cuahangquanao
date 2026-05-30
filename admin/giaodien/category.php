<?php 
include "admin/config.php";
include "admin/class/product_class.php";
$product = new product;

// Lấy tham số từ URL
$category_id = isset($_GET['cat']) ? intval($_GET['cat']) : 1;
$brand_id    = isset($_GET['brand']) ? intval($_GET['brand']) : 'all';
$sort        = isset($_GET['sort']) ? $_GET['sort'] : '';
$page        = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit       = 12;
$offset      = ($page - 1) * $limit;

// Lấy tên danh mục
$cat_name = "Sản phẩm";
$all_cats = $product->show_category();
while($c = $all_cats->fetch_assoc()) {
    if($c['category_id'] == $category_id) {
        $cat_name = $c['category_name'];
        break;
    }
}

// Lấy sản phẩm
$products = $product->get_products_by_category($category_id, $brand_id, $sort, $limit, $offset);
$total_products = $product->count_products_by_category($category_id, $brand_id);
$total_pages = ceil($total_products / $limit);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($cat_name) ?> - Torano</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js"></script>
</head>
<body>

<?php include "header.php"; // hoặc dán header cũ vào đây ?>

<section class="category">
    <div class="container">
        <div class="category-top row">
            <p>Trang chủ</p> → <p><?= htmlspecialchars($cat_name) ?></p>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Menu trái -->
            <div class="category-left">
                <ul>
                    <?php
                    $cats = $product->show_category();
                    while($cat = $cats->fetch_assoc()):
                    ?>
                    <li class="category-left-li">
                        <a href="category.php?cat=<?= $cat['category_id'] ?>"><?= $cat['category_name'] ?></a>
                        <?php
                        $brands = $product->show_brand_ajax($cat['category_id']);
                        if($brands && $brands->num_rows > 0):
                        ?>
                        <ul>
                            <li><a href="category.php?cat=<?= $cat['category_id'] ?>&brand=all">Tất cả</a></li>
                            <?php while($b = $brands->fetch_assoc()): ?>
                            <li><a href="category.php?cat=<?= $cat['category_id'] ?>&brand=<?= $b['brand_id'] ?>">
                                <?= $b['brand_name'] ?>
                            </a></li>
                            <?php endwhile; ?>
                        </ul>
                        <?php endif; ?>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>

            <!-- Danh sách sản phẩm -->
            <div class="category-right">
                <div class="category-right-top row">
                    <div class="category-right-top-item">
                        <p><?= htmlspecialchars($cat_name) ?></p>
                    </div>
                    <div class="category-right-top-item">
                        <select onchange="location = this.value;">
                            <option value="">Sắp xếp</option>
                            <option value="?cat=<?= $category_id ?>&brand=<?= $brand_id ?>&sort=price_asc" <?= $sort=='price_asc'?'selected':'' ?>>Giá thấp → cao</option>
                            <option value="?cat=<?= $category_id ?>&brand=<?= $brand_id ?>&sort=price_desc" <?= $sort=='price_desc'?'selected':'' ?>>Giá cao → thấp</option>
                        </select>
                    </div>
                </div>

                <div class="category-right-content row">
                    <?php if($products && $products->num_rows > 0): ?>
                        <?php while($p = $products->fetch_assoc()): 
                            $price = number_format($p['product_price'], 0, ',', '.');
                            $price_new = $p['product_price_new'] > 0 ? number_format($p['product_price_new'], 0, ',', '.') : '';
                        ?>
                        <div class="category-right-item">
                            <a href="product.php?id=<?= $p['product_id'] ?>">
                                <img src="admin/uploads/<?= $p['product_img'] ?>" alt="<?= htmlspecialchars($p['product_name']) ?>">
                            </a>
                            <h1><?= htmlspecialchars($p['product_name']) ?></h1>
                            <p>
                                <?php if($price_new): ?>
                                    <del><?= $price ?>₫</del>
                                    <span style="color:red; font-weight:bold;"> <?= $price_new ?>₫</span>
                                <?php else: ?>
                                    <?= $price ?>₫
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="grid-column:1/-1; text-align:center; padding:50px;">Chưa có sản phẩm nào.</p>
                    <?php endif; ?>
                </div>

                <!-- Phân trang -->
                <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?cat=<?= $category_id ?>&brand=<?= $brand_id ?>&sort=<?= $sort ?>&page=<?= $i ?>"
                           class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include "footer.php"; // nếu có ?>
</body>
</html>