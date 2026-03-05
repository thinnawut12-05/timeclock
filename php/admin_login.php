<?php
// php/admin_login.php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result && password_verify($password, $result['password'])) {
        $_SESSION['admin_id'] = $result['id'];
        $_SESSION['admin_name'] = $result['full_name'];
        header('Location: ../admin.php');
        exit;
    } else {
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - ระบบลงเวลางาน</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="login-page">
<div class="login-container">
    <div class="login-box">
        <div class="login-logo">🔐</div>
        <h2>Admin Login</h2>
        <p>ระบบจัดการลงเวลางาน</p>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้</label>
                <input type="text" name="username" placeholder="admin" required>
            </div>
            <div class="form-group">
                <label>รหัสผ่าน</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-primary btn-full">เข้าสู่ระบบ</button>
        </form>
        <a href="../index.php" class="back-link">← กลับหน้าลงเวลา</a>
    </div>
</div>
</body>
</html>
