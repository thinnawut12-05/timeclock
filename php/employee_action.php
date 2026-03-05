<?php
// php/employee_action.php - จัดการข้อมูลพนักงาน
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $code = trim($_POST['employee_code'] ?? '');
    $name = trim($_POST['full_name'] ?? '');
    $dept = trim($_POST['department'] ?? '');
    $pos = trim($_POST['position'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pin = trim($_POST['pin_code'] ?? '');

    if (!$code || !$name || !$pin) {
        echo json_encode(['success' => false, 'message' => 'กรุณากรอกข้อมูลที่จำเป็น']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO employees (employee_code, full_name, department, position, email, pin_code) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss", $code, $name, $dept, $pos, $email, $pin);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'รหัสพนักงานซ้ำกัน']);
    }

} elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->bind_param("i", $id);
    echo json_encode(['success' => $stmt->execute()]);

} elseif ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['full_name'] ?? '');
    $dept = trim($_POST['department'] ?? '');
    $pos = trim($_POST['position'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pin = trim($_POST['pin_code'] ?? '');
    $status = trim($_POST['status'] ?? 'active');

    $stmt = $conn->prepare("UPDATE employees SET full_name=?, department=?, position=?, email=?, pin_code=?, status=? WHERE id=?");
    $stmt->bind_param("ssssssi", $name, $dept, $pos, $email, $pin, $status, $id);
    echo json_encode(['success' => $stmt->execute()]);
}

$conn->close();
?>
