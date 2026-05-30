<!-- header.php -->
<?php 
if (session_status() === PHP_SESSION_NONE) session_start();
include_once __DIR__ . "/admin/config.php";
include_once __DIR__ . "/admin/class/product_class.php";
$product = new product;
?>

<header>
    <div class="header-inner">
        <!-- LOGO -->
        <div class="logo">
            <a href="index.php">
                <img src="project/images/promo/torano.png" alt="TORANO">
            </a>
        </div>

        <!-- MENU CHÍNH -->
        <ul class="menu">
            <?php 
            $cats = $product->show_category(); 
            while($c = $cats->fetch_assoc()): 
            ?>
            <li>
                <a href="category.php?cat=<?= $c['category_id'] ?>">
                    <?= htmlspecialchars($c['category_name']) ?>
                </a>
                <?php 
                $brands = $product->show_brand_ajax($c['category_id']);
                if($brands && $brands->num_rows > 0): 
                ?>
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

        <!-- PHẦN BÊN PHẢI: TÌM KIẾM + USER + GIỎ HÀNG -->
        <div class="right-group">
            <!-- Tìm kiếm -->
            <div class="search-box">
    <form action="search.php" method="GET" id="searchForm">
        <input type="text" name="q" id="searchInput" placeholder="Tìm kiếm sản phẩm..." autocomplete="off">
        <i class="fas fa-search"></i>
    </form>
    
    <!-- Kết quả gợi ý hiện ngay dưới ô tìm kiếm -->
    <div class="search-suggestions" id="searchResults"></div>
</div>

            <!-- User -->
            <div class="user-box">
                <?php if(isset($_SESSION['customer'])): 
                    $user = $_SESSION['customer'];
                ?>
                    <a href="javascript:void(0)" class="user-toggle">
                        <i class="fa fa-user-circle"></i>
                        <div class="user-info">
                            <span class="user-name"><?= htmlspecialchars($user['customer_name']) ?></span>
                            <small class="user-sub">Tài khoản</small>
                        </div>
                        <i class="fa fa-caret-down"></i>
                    </a>
                    <ul class="user-dropdown">
                        <li><a href="profile.php">Hồ sơ cá nhân</a></li>
                        <li><a href="logout.php" style="color:#e74c3c;">Đăng xuất</a></li>
                    </ul>
                <?php else: ?>
                    <a href="login.php" class="fa fa-user" title="Đăng nhập"></a>
                <?php endif; ?>
            </div>

            <!-- Giỏ hàng -->
            <a href="cart.php" class="cart-link">
                <i class="fa fa-shopping-bag"></i>
                <?php 
                $cart_count = 0;
                if(isset($_SESSION['cart'])) {
                    foreach($_SESSION['cart'] as $item) $cart_count += $item['qty'] ?? 0;
                }
                if($cart_count > 0): ?>
                    <span class="cart-badge"><?= $cart_count ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
</header>

<style>
    header {
        background: white;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 1000;
        transition: all 0.3s;
    }
    header.sticky {
        padding: 12px 0 !important;
    }

    .header-inner {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 90px;
    }

    .logo img {
        height: 60px;
    }

    /* MENU */
    .menu {
        display: flex;
        gap: 50px;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .menu > li {
        position: relative;
    }
    .menu > li > a {
        color: #000;
        text-decoration: none;
        font-weight: bold;
        text-transform: uppercase;
        font-size: 15px;
        transition: 0.3s;
    }
    .menu > li:hover > a {
        color: #e74c3c;
    }

    /* Sub menu */
    .sub-menu {
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: white;
        min-width: 220px;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        padding: 10px 0;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s;
    }
    .menu > li:hover .sub-menu {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(5px);
    }
    .sub-menu a {
        display: block;
        padding: 10px 20px;
        color: #555;
        font-size: 14px;
    }
    .sub-menu a:hover {
        background: #e74c3c;
        color: white;
        border-radius: 6px;
        margin: 0 8px;
    }

    /* PHẦN BÊN PHẢI – CÂN ĐỐI HOÀN HẢO */
    .right-group {
        display: flex;
        align-items: center;
        gap: 30px;
        flex-shrink: 0; /* Quan trọng: không cho co lại */
    }

    .search-box {
        position: relative;
    }
    .search-box input {
        width: 220px;
        padding: 10px 40px 10px 15px;
        border: 1px solid #ddd;
        border-radius: 30px;
        font-size: 14px;
    }
    .search-box i {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
    }

    /* User – đẹp, không bị co */
    .user-box {
        position: relative;
        text-align: center;
        min-width: 120px;
    }
    .user-toggle {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #333;
        text-decoration: none;
        font-weight: 600;
    }
    .user-info {
        text-align: left;
        line-height: 1.2;
    }
    .user-name {
        display: block;
        font-size: 14px;
        max-width: 100px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .user-sub {
        font-size: 11px;
        color: #999;
        font-weight: normal;
    }
    .user-toggle:hover { color: #e74c3c; }

    .user-dropdown {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        min-width: 180px;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        margin-top: 10px;
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: all 0.3s;
        z-index: 999;
    }
    .user-box:hover .user-dropdown {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    .user-dropdown a {
        display: block;
        padding: 12px 18px;
        color: #333;
        font-size: 14px;
        text-decoration: none;
    }
    .user-dropdown a:hover {
        background: #e74c3c;
        color: white;
    }

    /* Giỏ hàng */
    .cart-link {
        position: relative;
        font-size: 24px;
        color: #333;
        text-decoration: none;
    }
    .cart-link:hover { color: #e74c3c; }
    .cart-badge {
        position: absolute;
        top: -8px;
        right: -10px;
        background: #e74c3c;
        color: white;
        font-size: 12px;
        font-weight: bold;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Tìm kiếm gợi ý */
    .search-suggestions {
        position: absolute;
        top: 110%;
        left: 0;
        width: 100%;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        z-index: 9999;
        max-height: 350px;
        overflow-y: auto;
        opacity: 0;
        visibility: hidden;
        transition: all 0.2s;
    }
    .search-suggestions.active {
        opacity: 1;
        visibility: visible;
    }
    .suggestion-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 18px;
        border-bottom: 1px solid #f0f0f0;
        text-decoration: none;
        color: #333;
        background: #fff;
        transition: background 0.2s;
    }
    .suggestion-item:hover {
        background: #f9f9f9;
    }
    .suggestion-item img {
        width: 48px;
        height: 48px;
        object-fit: cover;
        border-radius: 6px;
        background: #f5f5f5;
    }
    .suggestion-item .info {
        flex: 1;
    }
    .suggestion-item h4 {
        font-size: 15px;
        margin: 0 0 4px;
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .suggestion-item .price {
        color: #e74c3c;
        font-weight: bold;
        font-size: 14px;
    }
    .no-result {
        padding: 18px;
        color: #888;
        text-align: center;
    }
</style>

<script>
    window.addEventListener('scroll', function() {
        document.querySelector('header').classList.toggle('sticky', window.scrollY > 0);
    });
</script>
<script>
// Tìm kiếm gợi ý AJAX
document.getElementById('searchInput').addEventListener('input', function() {
    let query = this.value.trim();
    let resultsDiv = document.getElementById('searchResults');

    if (query.length < 2) {
        resultsDiv.classList.remove('active');
        resultsDiv.innerHTML = '';
        return;
    }

    fetch('ajax_search.php?q=' + encodeURIComponent(query))
        .then(response => response.text())
        .then(data => {
            resultsDiv.innerHTML = data;
            resultsDiv.classList.add('active');
        })
        .catch(() => {
            resultsDiv.innerHTML = '<div class="no-result">Lỗi kết nối...</div>';
            resultsDiv.classList.add('active');
        });
});

// Ẩn gợi ý khi click ra ngoài
document.addEventListener('click', function(e) {
    if (!e.target.closest('.search-box')) {
        document.getElementById('searchResults').classList.remove('active');
    }
});

// Nhấn Enter vẫn submit form bình thường
document.getElementById('searchForm').addEventListener('submit', function(e) {
    let q = document.getElementById('searchInput').value.trim();
    if (q === '') {
        e.preventDefault();
        return false;
    }
});
</script>