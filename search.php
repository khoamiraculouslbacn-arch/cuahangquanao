<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/admin/class/product_class.php';
$product = new product();

// Lấy tham số tìm kiếm
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q === '') {
    // Nếu rỗng thì chuyển về trang trước hoặc trang chủ
    header('Location: index.php');
    exit;
}

// Sanitize
$safe_db = mysqli_real_escape_string($product->getDbLink(), $q);
$safe_html = htmlspecialchars($q, ENT_QUOTES, 'UTF-8');

// Truy vấn tìm kiếm chính xác hơn
// 1. Ưu tiên tên bắt đầu bằng từ khóa hoặc là một từ riêng biệt
$query = "SELECT product_id, product_name, product_img, COALESCE(product_price_new, product_price) AS price_display
          FROM tbl_product
          WHERE product_name LIKE '$safe_db %' 
             OR product_name LIKE '$safe_db,%' 
             OR product_name LIKE '$safe_db.%' 
             OR product_name LIKE '$safe_db' 
             OR product_name LIKE '% $safe_db %' 
             OR product_name LIKE '% $safe_db,%' 
             OR product_name LIKE '% $safe_db.%' 
             OR product_name LIKE '% $safe_db' 
          ORDER BY product_id DESC";

$result = $product->select($query);

// Nếu không có kết quả, tìm như cũ (chứa từ khóa ở bất kỳ đâu)
if (!$result || $result->num_rows == 0) {
    $query = "SELECT product_id, product_name, product_img, COALESCE(product_price_new, product_price) AS price_display
              FROM tbl_product
              WHERE product_name LIKE '%$safe_db%'
                 OR product_desc LIKE '%$safe_db%'
              ORDER BY product_id DESC";
    $result = $product->select($query);
}

include __DIR__ . '/header.php';
?>

<main style="padding:120px 30px 60px; max-width:1200px; margin:0 auto;">
    <h2>Kết quả tìm kiếm cho: "<?php echo $safe_html; ?>"</h2>

    <?php
    function remove_accents($str) {
        return preg_replace([
            '/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
            '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u',
            '/[đ]/u', '/[ÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴ]/u', '/[ÈÉẸẺẼÊỀẾỆỂỄ]/u', '/[ÌÍỊỈĨ]/u',
            '/[ÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠ]/u', '/[ÙÚỤỦŨƯỪỨỰỬỮ]/u', '/[ỲÝỴỶỸ]/u', '/[Đ]/u'
        ], [
            'a','e','i','o','u','y','d','A','E','I','O','U','Y','D'
        ], $str);
    }

    $resultArr = [];
    if ($result && $result->num_rows > 0) {
        $keyword = mb_strtolower(remove_accents($q));
        while ($row = $result->fetch_assoc()) {
            $name = mb_strtolower(remove_accents($row['product_name']));
            // Chỉ lấy sản phẩm mà từ khóa là một từ riêng biệt (đầu, giữa, cuối)
            if (preg_match('/(^|\s|,|\.|-)'.preg_quote($keyword, '/').'($|\s|,|\.|-)/u', $name)) {
                $resultArr[] = $row;
            }
        }
    }
    // KHÔNG fallback về tất cả kết quả nếu không có sản phẩm đúng
    ?>

    <?php if (count($resultArr) > 0): ?>
        <div class="product-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px;margin-top:20px;">
            <?php foreach ($resultArr as $row):
                $img = $row['product_img'] ? 'admin/uploads/' . $row['product_img'] : 'project/images/no-image.jpg';
            ?>
            <a href="product.php?id=<?php echo $row['product_id']; ?>" class="product-card" style="text-decoration:none;color:inherit;border:1px solid #eee;border-radius:8px;padding:10px;display:block;background:#fff;">
                <div style="height:160px;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                    <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($row['product_name']); ?>" style="max-height:100%;max-width:100%;object-fit:contain;">
                </div>
                <h3 style="font-size:15px;margin:10px 0 6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($row['product_name']); ?></h3>
                <div style="color:#e74c3c;font-weight:700;"><?php echo number_format($row['price_display']); ?>₫</div>
            </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-result" style="margin-top:20px;padding:20px;background:#fff;border:1px solid #f0f0f0;border-radius:8px;">
            Không tìm thấy sản phẩm nào phù hợp với từ khóa "<?php echo $safe_html; ?>".
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/footer.php';
?>
