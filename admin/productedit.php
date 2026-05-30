<?php
include "header.php";
include "slider.php";
include "class/product_class.php";

$product = new product;
$errors = [];
$success = '';
$product_id = $_GET['product_id'] ?? '';

if (!$product_id || !is_numeric($product_id)) {
    echo "<script>window.location = 'productlist.php';</script>";
    die();
}

// Lấy dữ liệu sản phẩm hiện tại
$get_product = $product->get_product($product_id);
if (!$get_product) {
    echo "<script>alert('Sản phẩm không tồn tại!'); window.location='productlist.php';</script>";
    die();
}
$result = $get_product->fetch_assoc();

// Giá trị cũ để hiển thị
$old_name = $result['product_name'];
$old_price = $result['product_price'];
$old_desc = $result['product_desc'];
$old_category = $result['category_id'];
$old_brand = $result['brand_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_name     = trim($_POST['product_name'] ?? '');
    $old_category = $_POST['category_id'] ?? '';
    $old_brand    = $_POST['brand_id'] ?? '';
    $old_price    = trim($_POST['product_price'] ?? '');
    $old_desc     = $_POST['product_desc'] ?? '';

    // === VALIDATE ===
    if ($old_name === '') $errors['product_name'] = 'Vui lòng nhập tên sản phẩm';
    if (empty($old_category) || $old_category === '#') $errors['category_id'] = 'Vui lòng chọn danh mục';
    if (empty($old_brand) || $old_brand === '#') $errors['brand_id'] = 'Vui lòng chọn loại sản phẩm';
    if ($old_price === '') {
        $errors['product_price'] = 'Vui lòng nhập giá sản phẩm';
    } elseif (!ctype_digit($old_price) || $old_price <= 0) {
        $errors['product_price'] = 'Giá phải là số nguyên lớn hơn 0';
    }
    if ($old_desc === '' || strlen(trim(strip_tags($old_desc))) < 10) {
        $errors['product_desc'] = 'Mô tả phải ít nhất 10 ký tự';
    }

    // Ảnh chính: chỉ bắt buộc nếu chưa có ảnh
    if ($result['product_img'] === '' && (!isset($_FILES['product_img']) || $_FILES['product_img']['error'] == 4)) {
        $errors['product_img'] = 'Vui lòng chọn ảnh đại diện';
    }

    if (empty($errors)) {
        $update = $product->update_product($_POST, $_FILES, $product_id);
        if ($update) {
            $success = "Cập nhật sản phẩm thành công!";
            // Cập nhật lại dữ liệu mới
            $get_product = $product->get_product($product_id);
            $result = $get_product->fetch_assoc();
            $old_name = $result['product_name'];
            $old_price = $result['product_price'];
            $old_desc = $result['product_desc'];
            $old_category = $result['category_id'];
            $old_brand = $result['brand_id'];
        }
    }
}
?>

<div class="admin-content-right">
    <div class="admin-content-right-product-add">
        <h1>Sửa sản phẩm</h1>

        <?php if ($success): ?>
            <div style="background:#d4edda;color:green;padding:15px;border-radius:5px;margin:20px 0;font-weight:bold;text-align:center;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form action="" method="post" enctype="multipart/form-data">
            <label>Nhập tên sản phẩm<span style="color:red">*</span></label>
            <input name="product_name" type="text" required value="<?= htmlspecialchars($old_name) ?>">
            <?php if (!empty($errors['product_name'])) echo '<span style="color:red;font-size:13px;">'.$errors['product_name'].'</span>' ?><br><br>

            <label>Chọn danh mục<span style="color:red">*</span></label>
            <select name="category_id" required>
                <option value="#">--Chọn--</option>
                <?php
                $show_cate = $product->show_category();
                while ($cate = $show_cate->fetch_assoc()) {
                    $selected = ($cate['category_id'] == $old_category) ? 'selected' : '';
                    echo '<option value="'.$cate['category_id'].'" '.$selected.'>'.$cate['category_name'].'</option>';
                }
                ?>
            </select>
            <?php if (!empty($errors['category_id'])) echo '<span style="color:red;font-size:13px;">'.$errors['category_id'].'</span>' ?><br><br>

            <label>Chọn loại sản phẩm<span style="color:red">*</span></label>
            <select name="brand_id" required>
                <option value="#">--Chọn--</option>
                <?php
                $show_brand = $product->show_brand();
                while ($brand = $show_brand->fetch_assoc()) {
                    $selected = ($brand['brand_id'] == $old_brand) ? 'selected' : '';
                    echo '<option value="'.$brand['brand_id'].'" '.$selected.'>'.$brand['brand_name'].'</option>';
                }
                ?>
            </select>
            <?php if (!empty($errors['brand_id'])) echo '<span style="color:red;font-size:13px;">'.$errors['brand_id'].'</span>' ?><br><br>

            <label>Giá sản phẩm<span style="color:red">*</span></label>
            <input name="product_price" type="text" required value="<?= htmlspecialchars($old_price) ?>">
            <?php if (!empty($errors['product_price'])) echo '<span style="color:red;font-size:13px;">'.$errors['product_price'].'</span>' ?><br><br>

            <label>Mô tả sản phẩm<span style="color:red">*</span></label>
            <textarea name="product_desc" required cols="30" rows="10"><?= htmlspecialchars($old_desc) ?></textarea>
            <?php if (!empty($errors['product_desc'])) echo '<span style="color:red;font-size:13px;">'.$errors['product_desc'].'</span>' ?><br><br>

            <label>Ảnh đại diện hiện tại</label><br>
            <img src="../../uploads/<?= htmlspecialchars($result['product_img']) ?>" width="120" style="margin:10px 0; border-radius:5px;"><br>
            <input name="product_img" type="file"> <small>(Chỉ chọn nếu muốn thay ảnh)</small>
            <?php if (!empty($errors['product_img'])) echo '<span style="color:red;font-size:13px;">'.$errors['product_img'].'</span>' ?><br><br>

            <label>Ảnh mô tả hiện tại</label><br>
            <?php
            if (!empty($result['product_img_desc'])) {
                $imgs = explode(',', $result['product_img_desc']);
                foreach ($imgs as $img) {
                    if (trim($img)) {
                        echo '<img src="../../uploads/'.trim($img).'" width="80" style="margin:5px; border-radius:5px;">';
                    }
                }
            }
            ?><br>
            <input name="product_img_desc[]" type="file" multiple> <small>(Chọn lại nếu muốn thay toàn bộ)</small><br><br>

            <button type="submit">CẬP NHẬT</button>
        </form>
    </div>
</div>
</section>
</body>
</html>