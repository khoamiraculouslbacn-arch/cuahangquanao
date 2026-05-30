<?php
require_once "admin/class/product_class.php";
$product = new product();

if (!isset($_GET['q']) || trim($_GET['q']) === '') {
    exit;
}

$keyword = trim($_GET['q']);

// === HÀM BỎ DẤU TIẾNG VIỆT + CHUẨN HÓA ===
function clean_vn($str) {
    $str = preg_replace('/[àáạảãâầấậẩẫăằắặẳẵ]/u', 'a', $str);
    $str = preg_replace('/[èéẹẻẽêềếệểễ]/u', 'e', $str);
    $str = preg_replace('/[ìíịỉĩ]/u', 'i', $str);
    $str = preg_replace('/[òóọỏõôồốộổỗơờớợởỡ]/u', 'o', $str);
    $str = preg_replace('/[ùúụủũưừứựửữ]/u', 'u', $str);
    $str = preg_replace('/[ỳýỵỷỹ]/u', 'y', $str);
    $str = preg_replace('/đ/u', 'd', $str);
    $str = preg_replace('/\s+/u', ' ', $str); // chuẩn hóa khoảng trắng
    return trim(strtolower($str));
}

// Chuẩn hóa từ khóa
$clean_keyword = clean_vn($keyword);

// Tách thành từng từ (vd: "áo thun" → ['ao', 'thun'])
$words = array_filter(preg_split('/\s+/', $clean_keyword), function($w) {
    return strlen($w) >= 2; // bỏ từ quá ngắn như "và", "của"
});

// Nếu không có từ nào hợp lệ → trả rỗng
if (empty($words)) {
    echo '<div class="no-result">Từ khóa quá ngắn</div>';
    exit;
}

// === TẠO ĐIỀU KIỆN TÌM KIẾM CHÍNH XÁC ===
$conditions = [];
$like_conditions = [];

foreach ($words as $word) {
    $word = mysqli_real_escape_string($product->getDbLink(), $word);
    // Tìm từ ĐỨNG RIÊNG (có khoảng trắng hoặc dấu câu xung quanh)
    $conditions[] = "LOWER(product_name) REGEXP '[[:<:]]{$word}[[:>:]]'";
    // Dự phòng: tìm chứa từ đó (nếu cần)
    $like_conditions[] = "LOWER(product_name) LIKE '%{$word}%'";
}

// Ưu tiên: tên sản phẩm có từ khóa đứng riêng (chính xác nhất)
$where = "(" . implode(" OR ", $conditions) . ")";

// Nếu không có → mới dùng LIKE (ít chính xác hơn)
$fallback_where = "(" . implode(" AND ", $like_conditions) . ")";

$query = "SELECT product_id, product_name, product_img, 
                 COALESCE(product_price_new, product_price) AS price_display
          FROM tbl_product 
          WHERE $where
             OR ($fallback_where AND NOT $where)
          ORDER BY 
               CASE WHEN product_name LIKE '{$keyword}%' THEN 1 ELSE 2 END,
               product_id DESC 
          LIMIT 10";

$result = $product->select($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $img = $row['product_img'] ? 'admin/uploads/'.$row['product_img'] : 'project/images/no-image.jpg';
        ?>
        <a href="product.php?id=<?= $row['product_id'] ?>" class="suggestion-item">
            <img src="<?= $img ?>" alt="<?= htmlspecialchars($row['product_name']) ?>">
            <div class="info">
                <h4><?= htmlspecialchars($row['product_name']) ?></h4>
                <div class="price"><?= number_format($row['price_display']) ?>₫</div>
            </div>
        </a>
        <?php
    }
} else {
    echo '<div class="no-result">Không tìm thấy sản phẩm nào</div>';
}
?>