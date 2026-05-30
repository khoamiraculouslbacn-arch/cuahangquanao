<?php
include "header.php";
include "slider.php";
include "class/product_class.php";
?>
<?php
$product = new product;

if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    echo "<script>window.location = 'productlist.php';</script>";
    die();
}

$product_id = $_GET['product_id'];
$delete = $product->delete_product($product_id);
?>

<div class="admin-content-right">
    <div class="admin-content-right-product-add" style="text-align:center; padding:60px 0;">
        <?php if ($delete): ?>
            <h2 style="color:green; font-size:24px; margin-bottom:20px;">
                Xóa sản phẩm thành công!
            </h2>
        <?php else: ?>
            <h2 style="color:red; font-size:24px; margin-bottom:20px;">
                Có lỗi khi xóa sản phẩm!
            </h2>
        <?php endif; ?>

        <a href="productlist.php" style="color:#007bff; font-size:18px; text-decoration:underline;">
            ← Quay lại danh sách sản phẩm
        </a>
    </div>
</div>
</section>
</body>
</html>