<?php
include "header.php";
include "slider.php";
include "class/product_class.php";
?>
<?php
$product = new product;
$show_product = $product->show_product();
?>
<div class="admin-content-right">
    <div class="admin-content-right-category-list">
        <h1>Danh sách sản phẩm</h1>
        <table>
            <tr>
                <th>STT</th>
                <th>ID</th>
                <th>Tên sản phẩm</th>
                <th>Danh mục</th>
                <th>Loại sản phẩm</th>
                <th>Giá gốc</th>
                <th>Giá khuyến mãi</th>
                <th>Hình ảnh</th>
                <th>Tùy biến</th>
            </tr>
            <?php
            if ($show_product) {
                $i = 0;
                while ($result = $show_product->fetch_assoc()) {
                    $i++;
            ?>
                    <tr>
                        <td><?php echo $i ?></td>
                        <td><?php echo $result['product_id'] ?></td>
                        <td><?php echo htmlspecialchars($result['product_name']) ?></td>
                        <td><?php echo htmlspecialchars($result['category_name']) ?></td>
                        <td><?php echo htmlspecialchars($result['brand_name']) ?></td>
                        <td><?php echo number_format($result['product_price'], 0, ',', '.') ?> đ</td>
                        <td>
                            <?php 
                            if (!empty($result['product_price_new']) && $result['product_price_new'] > 0) {
                                echo number_format($result['product_price_new'], 0, ',', '.') . ' đ';
                            } else {
                                echo '<span style="color:#999">-</span>';
                            }
                            ?>
                        </td>
                        <td style="text-align:center; padding:8px 0;">
    <?php 
    $img = trim($result['product_img']);
    if (empty($img)) {
        $src = "uploads/no-image.jpg";
    } else {
        $src = "uploads/" . $img;
    }
    ?>
    <img src="<?php echo htmlspecialchars($src); ?>" 
         alt="<?php echo htmlspecialchars($result['product_name']); ?>" 
         width="70" height="70"
         style="object-fit:cover; border-radius:6px; border:2px solid #f0f0f0;"
         onerror="this.onerror=null; this.src='uploads/no-image.jpg';">
</td>
                        <td>
                            <a href="productedit.php?product_id=<?php echo $result['product_id'] ?>">Sửa</a> 
                            | 
                            <a href="productdelete.php?product_id=<?php echo $result['product_id'] ?>" 
                               onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?')">Xóa</a>
                        </td>
                    </tr>
            <?php
                }
            } else {
            ?>
                <tr>
                    <td colspan="9" style="text-align:center; color:#999; padding:30px 0;">
                        Chưa có sản phẩm nào!
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>
</section>
</body>
</html>