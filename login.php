<?php 
session_start();
include_once __DIR__ . "/admin/config.php";
include_once __DIR__ . "/admin/database.php";

$db = new Database();
$conn = $db->link;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập / Đăng ký - TORANO</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://kit.fontawesome.com/1147679ae7.js"></script>
    <style>
        body { background:#f8f9fa; font-family:Arial,sans-serif; }
        .login-box { max-width:420px; margin:70px auto; background:white; padding:40px; border-radius:18px; box-shadow:0 15px 40px rgba(0,0,0,0.12); }
        h2 { text-align:center; margin-bottom:30px; font-size:32px; color:#333; }
        .tabs { display:flex; margin-bottom:30px; border-radius:12px; overflow:hidden; }
        .tab { flex:1; padding:16px; text-align:center; font-weight:bold; background:#e9ecef; cursor:pointer; transition:0.3s; }
        .tab.active { background:#e74c3c; color:white; }
        input, textarea { 
            width:100%; padding:15px 20px; margin:12px 0; border:1px solid #ddd; border-radius:50px; 
            font-size:16px; box-sizing:border-box; 
        }
        textarea { border-radius:20px; height:90px; resize:none; }
        button { width:100%; padding:16px; background:#e74c3c; color:white; border:none; border-radius:50px; 
                 font-size:18px; font-weight:bold; cursor:pointer; margin-top:15px; transition:0.3s; }
        button:hover { background:#c0392b; }
        .alert { padding:15px; margin:15px 0; border-radius:10px; text-align:center; font-weight:bold; }
        .error { background:#ffebee; color:#c62828; }
        .success { background:#e8f5e8; color:#2e7d32; }
    </style>
</head>
<body>

<div class="login-box">
    <h2>TORANO</h2>

    <div class="tabs">
        <div class="tab active" onclick="showTab('login')">Đăng nhập</div>
        <div class="tab" onclick="showTab('register')">Đăng ký</div>
    </div>

    <?php
    $msg = "";

    // ==================== ĐĂNG NHẬP (GIỮ NGUYÊN NHƯ CŨ) ====================
    if(isset($_POST['login'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $pass  = md5($_POST['pass']);

        $sql = "SELECT * FROM tbl_customer WHERE customer_email='$email' AND customer_pass='$pass'";
        $result = mysqli_query($conn, $sql);
        
        if($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            $_SESSION['customer'] = $user;
            header("Location: index.php");
            exit;
        } else {
            $msg = '<div class="alert error">Email hoặc mật khẩu không đúng!</div>';
        }
    }

    // ==================== ĐĂNG KÝ (THÊM SỐ ĐIỆN THOẠI) ====================
    if(isset($_POST['register'])) {
        $name    = mysqli_real_escape_string($conn, $_POST['name']);
        $email   = mysqli_real_escape_string($conn, $_POST['email']);
        $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
        $pass    = $_POST['pass'];
        $repass  = $_POST['repass'];
        $address = mysqli_real_escape_string($conn, $_POST['address']);

        if($pass !== $repass) {
            $msg = '<div class="alert error">Mật khẩu nhập lại không khớp!</div>';
        } else {
            $pass_md5 = md5($pass);
            // Kiểm tra email đã tồn tại chưa
            $check = mysqli_query($conn, "SELECT customer_id FROM tbl_customer WHERE customer_email='$email'");
            if(mysqli_num_rows($check) > 0) {
                $msg = '<div class="alert error">Email này đã được sử dụng!</div>';
            } 
            // Kiểm tra số điện thoại đã tồn tại chưa (tùy chọn, tránh trùng)
            else {
                $check_phone = mysqli_query($conn, "SELECT customer_id FROM tbl_customer WHERE customer_phone='$phone'");
                if(mysqli_num_rows($check_phone) > 0) {
                    $msg = '<div class="alert error">Số điện thoại này đã được đăng ký!</div>';
                } else {
                    $sql = "INSERT INTO tbl_customer 
                            (customer_name, customer_email, customer_phone, customer_pass, customer_address, points) 
                            VALUES ('$name', '$email', '$phone', '$pass_md5', '$address', 100)";

                    if(mysqli_query($conn, $sql)) {
                        $msg = '<div class="alert success">Đăng ký thành công! Tặng bạn 100 điểm chào mừng!<br>Đang chuyển về trang chủ...</div>';
                        $new_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tbl_customer WHERE customer_email='$email'"));
                        $_SESSION['customer'] = $new_user;
                        echo '<script>setTimeout(() => location.href="index.php", 2000);</script>';
                    } else {
                        $msg = '<div class="alert error">Lỗi hệ thống: '.mysqli_error($conn).'</div>';
                    }
                }
            }
        }
    }

    echo $msg;
    ?>

    <!-- Form Đăng nhập – GIỮ NGUYÊN NHƯ CŨ -->
    <div id="login-form">
        <form method="POST">
            <input type="email" name="email" placeholder="Email của bạn" required>
            <input type="password" name="pass" placeholder="Mật khẩu" required>
            <button type="submit" name="login">ĐĂNG NHẬP</button>
        </form>
    </div>

    <!-- Form Đăng ký – THÊM TRƯỜNG SỐ ĐIỆN THOẠI -->
    <div id="register-form" style="display:none;">
        <form method="POST">
            <input type="text" name="name" placeholder="Họ và tên" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Số điện thoại" 
                   pattern="[0-9]{10,11}" title="Vui lòng nhập số điện thoại hợp lệ (10-11 số)" required>
            <input type="password" name="pass" placeholder="Mật khẩu (tối thiểu 6 ký tự)" required minlength="6">
            <input type="password" name="repass" placeholder="Nhập lại mật khẩu" required minlength="6">
            <textarea name="address" placeholder="Địa chỉ nhận hàng (số nhà, đường, phường/xã, quận/huyện, tỉnh/thành)" required></textarea>
            
            <button type="submit" name="register">ĐĂNG KÝ NGAY (+100 điểm)</button>
        </form>
    </div>
</div>

<script>
function showTab(tab) {
    document.getElementById('login-form').style.display = tab === 'login' ? 'block' : 'none';
    document.getElementById('register-form').style.display = tab === 'register' ? 'block' : 'none';
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    event.target.classList.add('active');
}
</script>

</body>
</html>