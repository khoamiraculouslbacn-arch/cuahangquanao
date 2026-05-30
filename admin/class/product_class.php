<?php
include_once __DIR__ . "/../database.php";

class product {
    private $db;

    public function __construct(){
        $this->db = new Database();
    }

    // Các hàm cũ
    public function show_category(){
        $query = "SELECT * FROM tbl_category ORDER BY category_id DESC";
        return $this->db->select($query);  
    }

    public function show_brand(){
        $query = "SELECT tbl_brand.*, tbl_category.category_name
                FROM tbl_brand 
                INNER JOIN tbl_category ON tbl_brand.category_id = tbl_category.category_id
                ORDER BY tbl_brand.brand_id DESC";
        return $this->db->select($query);  
    }

    public function show_brand_ajax($category_id){
        $query = "SELECT * FROM tbl_brand WHERE category_id = '$category_id'";
        return $this->db->select($query);
    }

    public function insert_product(){
    // TỰ ĐỘNG TẠO THƯ MỤC UPLOADS NẾU CHƯA CÓ
    $upload_dir = __DIR__ . "/../uploads";  // Sử dụng đường dẫn tuyệt đối để tránh lỗi
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            die("Không thể tạo thư mục uploads! Vui lòng tạo thủ công: admin/uploads và cấp quyền 755 hoặc 777");
        }
    }

    $product_name      = mysqli_real_escape_string($this->db->link, $_POST['product_name']);
    $category_id       = $_POST['category_id'];
    $brand_id          = $_POST['brand_id'];
    $product_price     = $_POST['product_price'];
    $product_price_new = !empty($_POST['product_price_new']) ? $_POST['product_price_new'] : 0;
    $product_desc      = mysqli_real_escape_string($this->db->link, $_POST['product_desc']);
    
    // Ảnh chính - Đổi tên để tránh lỗi tên file (tiếng Việt, dấu cách)
    $product_img = time() . "_" . basename($_FILES['product_img']['name']);
    $target = $upload_dir . "/" . $product_img;

    // Kiểm tra và upload ảnh chính
    if (move_uploaded_file($_FILES['product_img']['tmp_name'], $target)) {
        // OK
    } else {
        die("Lỗi upload ảnh chính: " . print_r($_FILES['product_img'], true) . " - Kiểm tra quyền thư mục admin/uploads (cấp 777 tạm thời)");
    }

    $query = "INSERT INTO tbl_product 
              (product_name, category_id, brand_id, product_price, product_price_new, product_desc, product_img) 
              VALUES 
              ('$product_name', '$category_id', '$brand_id', '$product_price', '$product_price_new', '$product_desc', '$product_img')";

    $result = $this->db->insert($query);

    if($result && !empty($_FILES['product_img_desc']['name'][0])) {
        $last_id = $this->db->link->insert_id;
        foreach($_FILES['product_img_desc']['name'] as $key => $name) {
            if($_FILES['product_img_desc']['error'][$key] === 0) {
                $ext      = pathinfo($name, PATHINFO_EXTENSION);
                $new_name = "desc_" . $last_id . "_" . $key . "." . $ext;
                $tmp      = $_FILES['product_img_desc']['tmp_name'][$key];
                $dest     = $upload_dir . "/" . $new_name;
                if (!move_uploaded_file($tmp, $dest)) {
                    // Bỏ qua ảnh lỗi, nhưng ghi log để debug
                    error_log("Lỗi upload ảnh mô tả: " . $new_name);
                }
                $this->db->insert("INSERT INTO tbl_product_img_desc (product_id, product_img_desc) VALUES ('$last_id', '$new_name')");
            }
        }
    }
    return $result;
}

    // HÀM QUAN TRỌNG NHẤT – LẤY SẢN PHẨM CHO CATEGORY & TRANG CHỦ
    public function get_products($category_id = null, $brand_id = null, $sort = null, $limit = 12, $offset = 0) {
        $query = "SELECT p.*, c.category_name, b.brand_name 
                  FROM tbl_product p
                  LEFT JOIN tbl_category c ON p.category_id = c.category_id
                  LEFT JOIN tbl_brand b ON p.brand_id = b.brand_id
                  WHERE 1=1";

        if ($category_id) $query .= " AND p.category_id = '" . intval($category_id) . "'";
        if ($brand_id && $brand_id != 'all') $query .= " AND p.brand_id = '" . intval($brand_id) . "'";

        if ($sort == 'price_asc') {
            $query .= " ORDER BY (CASE WHEN p.product_price_new > 0 THEN p.product_price_new ELSE p.product_price END) ASC";
        } elseif ($sort == 'price_desc') {
            $query .= " ORDER BY (CASE WHEN p.product_price_new > 0 THEN p.product_price_new ELSE p.product_price END) DESC";
        } else {
            $query .= " ORDER BY p.product_id DESC";
        }

        $query .= " LIMIT $limit OFFSET $offset";
        return $this->db->select($query);
    }

    public function count_products($category_id = null, $brand_id = null) {
        $query = "SELECT COUNT(*) as total FROM tbl_product WHERE 1=1";
        if ($category_id) $query .= " AND category_id = '" . intval($category_id) . "'";
        if ($brand_id && $brand_id != 'all') $query .= " AND brand_id = '" . intval($brand_id) . "'";
        $result = $this->db->select($query);
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    public function get_product_by_id($product_id) {
        $query = "SELECT p.*, c.category_name, b.brand_name 
                  FROM tbl_product p
                  LEFT JOIN tbl_category c ON p.category_id = c.category_id
                  LEFT JOIN tbl_brand b ON p.brand_id = b.brand_id
                  WHERE p.product_id = '" . intval($product_id) . "' LIMIT 1";
        return $this->db->select($query);
    }

    public function get_product_images($product_id) {
    $query = "SELECT * FROM tbl_product_img_desc 
              WHERE product_id = '" . intval($product_id) . "' 
              ORDER BY product_img_desc ASC";  // Sắp xếp theo tên file là ổn nhất
    return $this->db->select($query);
}
    

    //chỗ này
    public function show_product() {
    $query = "SELECT p.*, c.category_name, b.brand_name 
              FROM tbl_product AS p
              LEFT JOIN tbl_category AS c ON p.category_id = c.category_id
              LEFT JOIN tbl_brand AS b ON p.brand_id = b.brand_id
              ORDER BY p.product_id DESC";
    return $this->db->select($query);
}

    public function get_product($product_id) {
    $query = "SELECT * FROM tbl_product WHERE product_id = '$product_id' LIMIT 1";
    return $this->db->select($query);
}

// Xóa sản phẩm + xóa ảnh
// SỬA LẠI HÀM XÓA SẢN PHẨM (đúng với bảng riêng)
public function delete_product($product_id) {
    // Lấy ảnh chính từ tbl_product
    $query = "SELECT product_img FROM tbl_product WHERE product_id = '$product_id' LIMIT 1";
    $result = $this->db->select($query);
    if ($result) {
        $row = $result->fetch_assoc();
        if ($row['product_img'] && file_exists("../../uploads/".$row['product_img'])) {
            @unlink("../../uploads/".$row['product_img']);
        }
    }

    // Lấy và xóa tất cả ảnh mô tả từ bảng tbl_product_img_desc
    $img_desc = $this->db->select("SELECT product_img_desc FROM tbl_product_img_desc WHERE product_id = '$product_id'");
    if ($img_desc) {
        while ($img = $img_desc->fetch_assoc()) {
            $file = "../../uploads/" . $img['product_img_desc'];
            if (file_exists($file)) @unlink($file);
        }
    }

    // Xóa các bản ghi ảnh mô tả
    $this->db->delete("DELETE FROM tbl_product_img_desc WHERE product_id = '$product_id'");

    // Xóa sản phẩm chính
    $query = "DELETE FROM tbl_product WHERE product_id = '$product_id' LIMIT 1";
    return $this->db->delete($query);
}

// SỬA LẠI HÀM CẬP NHẬT SẢN PHẨM (rất quan trọng)
public function update_product($data, $files, $product_id) {
    $product_name      = mysqli_real_escape_string($this->db->link, $data['product_name']);
    $category_id       = $data['category_id'];
    $brand_id          = $data['brand_id'];
    $product_price     = $data['product_price'];
    $product_price_new = !empty($data['product_price_new']) ? $data['product_price_new'] : 'NULL';
    $product_desc      = mysqli_real_escape_string($this->db->link, $data['product_desc']);

    // === XỬ LÝ ẢNH CHÍNH ===
    $product_img = ''; // sẽ lấy từ DB cũ trước
    $get_old = $this->db->select("SELECT product_img FROM tbl_product WHERE product_id = '$product_id'");
    if ($get_old) {
        $old = $get_old->fetch_assoc();
        $product_img = $old['product_img'];
    }

    if (!empty($files['product_img']['name']) && $files['product_img']['error'] == 0) {
        // Xóa ảnh cũ
        if ($product_img && file_exists("../../uploads/".$product_img)) {
            @unlink("../../uploads/".$product_img);
        }
        // Upload ảnh mới
        $ext = pathinfo($files['product_img']['name'], PATHINFO_EXTENSION);
        $product_img = time() . "_main." . strtolower($ext);
        move_uploaded_file($files['product_img']['tmp_name'], "../../uploads/".$product_img);
    }

    // === CẬP NHẬT SẢN PHẨM CHÍNH ===
    $query = "UPDATE tbl_product SET
                product_name = '$product_name',
                category_id = '$category_id',
                brand_id = '$brand_id',
                product_price = '$product_price',
                product_price_new = $product_price_new,
                product_desc = '$product_desc',
                product_img = '$product_img'
              WHERE product_id = '$product_id'";

    $update_main = $this->db->update($query);

    // === XỬ LÝ ẢNH MÔ TẢ (bảng riêng) ===
    if (!empty($files['product_img_desc']['name'][0])) {
        // Xóa ảnh cũ + bản ghi cũ
        $old_imgs = $this->db->select("SELECT product_img_desc FROM tbl_product_img_desc WHERE product_id = '$product_id'");
        if ($old_imgs) {
            while ($img = $old_imgs->fetch_assoc()) {
                $file = "../../uploads/" . $img['product_img_desc'];
                if (file_exists($file)) @unlink($file);
            }
        }
        $this->db->delete("DELETE FROM tbl_product_img_desc WHERE product_id = '$product_id'");

        // Thêm ảnh mới
        foreach ($files['product_img_desc']['tmp_name'] as $key => $tmp) {
            if ($files['product_img_desc']['error'][$key] == 0) {
                $ext = pathinfo($files['product_img_desc']['name'][$key], PATHINFO_EXTENSION);
                $new_name = "desc_" . $product_id . "_" . time() . "_$key." . strtolower($ext);
                $dest = "../../uploads/" . $new_name;
                if (move_uploaded_file($tmp, $dest)) {
                    $this->db->insert("INSERT INTO tbl_product_img_desc (product_id, product_img_desc) VALUES ('$product_id', '$new_name')");
                }
            }
        }
    }

    return $update_main;
}


















public function search_product($keyword) {
    $keyword = $this->fm->validation($keyword);
    $query = "SELECT * FROM tbl_product 
              WHERE product_name LIKE '%$keyword%' 
                 OR product_desc LIKE '%$keyword%'
              ORDER BY product_id DESC LIMIT 10";
    return $this->db->select($query);
}

public function getDbLink() {
        return $this->db->link;
    }

    public function select($query) {
        return $this->db->select($query);
    }

}
?>