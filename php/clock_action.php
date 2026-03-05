<?php
// php/clock_action.php - จัดการลงเวลาเข้า/ออก
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$employee_code = trim($_POST['employee_code'] ?? '');
$pin_code = trim($_POST['pin_code'] ?? '');
$action = trim($_POST['action'] ?? ''); // 'in' or 'out'

if (empty($employee_code) || empty($pin_code)) {
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสพนักงานและ PIN']);
    exit;
}

// ตรวจสอบพนักงาน
$stmt = $conn->prepare("SELECT * FROM employees WHERE employee_code = ? AND pin_code = ? AND status = 'active'");
$stmt->bind_param("ss", $employee_code, $pin_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'รหัสพนักงานหรือ PIN ไม่ถูกต้อง']);
    exit;
}

$employee = $result->fetch_assoc();
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');

// ตรวจสอบการลงเวลาวันนี้
$stmt2 = $conn->prepare("SELECT * FROM time_records WHERE employee_id = ? AND work_date = ?");
$stmt2->bind_param("is", $employee['id'], $today);
$stmt2->execute();
$todayRecord = $stmt2->get_result()->fetch_assoc();

if ($action === 'in') {
    if ($todayRecord && $todayRecord['clock_in']) {
        echo json_encode(['success' => false, 'message' => 'คุณลงเวลาเข้างานแล้ววันนี้ เวลา ' . date('H:i', strtotime($todayRecord['clock_in']))]);
        exit;
    }
    
    // ตรวจสอบสาย (หลัง 09:00)
    $status = (date('H:i') > '09:00') ? 'late' : 'present';
    
    if ($todayRecord) {
        $stmt3 = $conn->prepare("UPDATE time_records SET clock_in = ?, status = ? WHERE id = ?");
        $stmt3->bind_param("ssi", $now, $status, $todayRecord['id']);
    } else {
        $stmt3 = $conn->prepare("INSERT INTO time_records (employee_id, work_date, clock_in, status) VALUES (?, ?, ?, ?)");
        $stmt3->bind_param("isss", $employee['id'], $today, $now, $status);
    }
    $stmt3->execute();
    
    $msg = ($status === 'late') ? '⚠️ ลงเวลาเข้างาน (มาสาย) เวลา ' : '✅ ลงเวลาเข้างานสำเร็จ เวลา ';
    echo json_encode(['success' => true, 'message' => $msg . date('H:i'), 'name' => $employee['full_name'], 'type' => 'in']);

} elseif ($action === 'out') {
    if (!$todayRecord || !$todayRecord['clock_in']) {
        echo json_encode(['success' => false, 'message' => 'ยังไม่ได้ลงเวลาเข้างานวันนี้']);
        exit;
    }
    if ($todayRecord['clock_out']) {
        echo json_encode(['success' => false, 'message' => 'คุณลงเวลาออกงานแล้ววันนี้ เวลา ' . date('H:i', strtotime($todayRecord['clock_out']))]);
        exit;
    }
    
    // คำนวณชั่วโมงทำงาน
    $clock_in = new DateTime($todayRecord['clock_in']);
    $clock_out = new DateTime($now);
    $diff = $clock_in->diff($clock_out);
    $total_hours = $diff->h + ($diff->i / 60);
    $overtime = max(0, $total_hours - 8);
    
    $stmt3 = $conn->prepare("UPDATE time_records SET clock_out = ?, total_hours = ?, overtime_hours = ? WHERE id = ?");
    $stmt3->bind_param("sddi", $now, $total_hours, $overtime, $todayRecord['id']);
    $stmt3->execute();
    
    echo json_encode([
        'success' => true,
        'message' => '🏠 ลงเวลาออกงานสำเร็จ เวลา ' . date('H:i'),
        'name' => $employee['full_name'],
        'type' => 'out',
        'total_hours' => round($total_hours, 2)
    ]);
}

$conn->close();
?>
