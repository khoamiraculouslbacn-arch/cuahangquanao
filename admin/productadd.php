<?php
include "header.php";
include "slider.php";
include "class/product_class.php";

// Khởi tạo
$product = new product;
$errors = [];
$success = '';

// Biến giữ lại dữ liệu cũ khi lỗi
$old_name = $old_price = $old_price_new = $old_desc = $old_category = $old_brand = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Lấy dữ liệu
    $old_name       = trim($_POST['product_name'] ?? '');
    $old_category   = $_POST['category_id'] ?? '';
    $old_brand      = $_POST['brand_id'] ?? '';
    $old_price      = trim($_POST['product_price'] ?? '');
    $old_price_new  = trim($_POST['product_price_new'] ?? '');
    $old_desc       = $_POST['product_desc'] ?? '';

    // === VALIDATE SIÊU CHẶT ===
    if ($old_name === '') {
        $errors['product_name'] = 'Vui lòng nhập tên sản phẩm';
    }

    if (empty($old_category) || $old_category === '#') {
        $errors['category_id'] = 'Vui lòng chọn danh mục';
    }

    if (empty($old_brand) || $old_brand === '#') {
        $errors['brand_id'] = 'Vui lòng chọn loại sản phẩm';
    }

    // Giá sản phẩm - bắt buộc là số nguyên dương
    if ($old_price === '') {
        $errors['product_price'] = 'Vui lòng nhập giá sản phẩm';
    } elseif (!ctype_digit($old_price) || $old_price <= 0) {
        $errors['product_price'] = 'Giá sản phẩm phải là số nguyên lớn hơn 0 (ví dụ: 1500000)';
    }

    // Giá khuyến mãi - không bắt buộc, nhưng nếu nhập thì phải là số và nhỏ hơn giá gốc
    if ($old_price_new !== '') {
        if (!ctype_digit($old_price_new) || $old_price_new <= 0) {
            $errors['product_price_new'] = 'Giá khuyến mãi phải là số nguyên lớn hơn 0';
        } elseif ($old_price_new >= $old_price) {
            $errors['product_price_new'] = 'Giá khuyến mãi phải nhỏ hơn giá gốc';
        }
    }

    if ($old_desc === '' || strlen(trim(strip_tags($old_desc))) < 10) {
        $errors['product_desc'] = 'Vui lòng nhập mô tả sản phẩm (tối thiểu 10 ký tự)';
    }

    // Ảnh chính
    if (!isset($_FILES['product_img']) || $_FILES['product_img']['error'] === 4) {
        $errors['product_img'] = 'Vui lòng chọn ảnh đại diện sản phẩm';
    }

    // Ảnh mô tả - không bắt buộc, nhưng nếu chọn thì phải có ít nhất 1 ảnh hợp lệ
    if (isset($_FILES['product_img_desc']) && !empty(array_filter($_FILES['product_img_desc']['name']))) {
        $hasValidImg = false;
        foreach ($_FILES['product_img_desc']['error'] as $err) {
            if ($err === 0) $hasValidImg = true;
        }
        if (!$hasValidImg) {
            $errors['product_img_desc'] = 'Có lỗi khi upload ảnh mô tả';
        }
    }

    // === NẾU KHÔNG CÓ LỖI → THÊM SẢN PHẨM ===
    if (empty($errors)) {
        $insert_product = $product->insert_product($_POST, $_FILES);
        if ($insert_product) {
            $success = "Thêm sản phẩm thành công!";
            // Reset form
            $old_name = $old_price = $old_price_new = $old_desc = '';
            $old_category = $old_brand = '#';
        } else {
            $success = "Có lỗi khi thêm sản phẩm. Vui lòng thử lại!";
        }
    }
}
?>

<div class="admin-content-right">
    <div class="admin-content-right-product-add">
        <h1>Thêm Sản phẩm</h1>

        <?php if (!empty($success)): ?>
            <div style="background:#d4edda; color:green; padding:15px; border-radius:5px; margin:20px 0; font-weight:bold; text-align:center;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form action="" method="post" enctype="multipart/form-data">

            <label for="product_name">Nhập tên sản phẩm<span style="color: red;">*</span></label>
            <input name="product_name" required type="text" id="product_name"
                   value="<?= htmlspecialchars($old_name) ?>">
            <?php if (!empty($errors['product_name'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['product_name'] ?></span>
            <?php endif; ?><br><br>

            <label>Chọn danh mục<span style="color: red;">*</span></label>
            <select name="category_id" id="category_id" required>
                <option value="#">--Chọn--</option>
                <?php
                $show_category = $product->show_category();
                if ($show_category) {
                    while ($result = $show_category->fetch_assoc()) {
                        $selected = ($result['category_id'] == $old_category) ? 'selected' : '';
                        echo '<option value="'.$result['category_id'].'" '.$selected.'>'.$result['category_name'].'</option>';
                    }
                }
                ?>
            </select>
            <?php if (!empty($errors['category_id'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['category_id'] ?></span>
            <?php endif; ?><br><br>

            <label>Chọn loại sản phẩm<span style="color: red;">*</span></label>
            <select name="brand_id" id="brand_id" required>
                <option value="#">--Chọn--</option>
                <?php
                $show_brand = $product->show_brand();
                if ($show_brand) {
                    while ($result = $show_brand->fetch_assoc()) {
                        $selected = ($result['brand_id'] == $old_brand) ? 'selected' : '';
                        echo '<option value="'.$result['brand_id'].'" '.$selected.'>'.$result['brand_name'].'</option>';
                    }
                }
                ?>
            </select>
            <?php if (!empty($errors['brand_id'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['brand_id'] ?></span>
            <?php endif; ?><br><br>

            <label>Giá sản phẩm<span style="color: red;">*</span></label>
            <input name="product_price" required type="text"
                   value="<?= htmlspecialchars($old_price) ?>">
            <?php if (!empty($errors['product_price'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['product_price'] ?></span>
            <?php endif; ?><br><br>

            <label>Giá khuyến mãi</label>
            <input name="product_price_new" type="text" placeholder="Để trống nếu không có"
                   value="<?= htmlspecialchars($old_price_new) ?>">
            <?php if (!empty($errors['product_price_new'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['product_price_new'] ?></span>
            <?php endif; ?><br><br>

            <label>Mô tả sản phẩm<span style="color: red;">*</span></label>
            <textarea name="product_desc" id="" required cols="30" rows="10"><?= htmlspecialchars($old_desc) ?></textarea>
            <?php if (!empty($errors['product_desc'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['product_desc'] ?></span>
            <?php endif; ?><br><br>

            <label>Ảnh sản phẩm<span style="color: red;">*</span></label>
            <input name="product_img" required type="file">
            <?php if (!empty($errors['product_img'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['product_img'] ?></span>
            <?php endif ?><br><br>

            <label>Ảnh mô tả (có thể chọn nhiều)</label>
            <input name="product_img_desc[]" multiple type="file">
            <?php if (!empty($errors['product_img_desc'])): ?>
                <span style="color:red; font-size:13px;"><?= $errors['product_img_desc'] ?></span>
            <?php endif ?><br><br>

            <button type="submit">Thêm</button>
        </form>
    </div>
</div>
</section>


</body>
<script>
    $(document).ready(function(){
        $("#category_id").change(function(){
            var x = $(this).val();
            $.get("productadd_ajax.php",{category_id:x},function(data){
                $("#brand_id").html(data);
            })
        })
    })
</script>
</html>