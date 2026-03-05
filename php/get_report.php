<?php
// php/get_report.php - ดึงข้อมูลรายงาน
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$month = $_GET['month'] ?? date('Y-m');
$dept = $_GET['dept'] ?? '';

$where = "WHERE DATE_FORMAT(tr.work_date, '%Y-%m') = ?";
$params = [$month];
$types = "s";

if ($dept) {
    $where .= " AND e.department = ?";
    $params[] = $dept;
    $types .= "s";
}

$sql = "SELECT e.employee_code, e.full_name, e.department, e.position,
               COUNT(tr.id) as work_days,
               SUM(tr.total_hours) as total_hours,
               SUM(tr.overtime_hours) as overtime_hours,
               SUM(CASE WHEN tr.status='late' THEN 1 ELSE 0 END) as late_count,
               SUM(CASE WHEN tr.status='absent' THEN 1 ELSE 0 END) as absent_count
        FROM employees e
        LEFT JOIN time_records tr ON e.id = tr.employee_id $where
        GROUP BY e.id ORDER BY e.department, e.full_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode(['success' => true, 'data' => $data]);
$conn->close();
?>
