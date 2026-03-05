<?php
require_once 'php/config.php';
if (!isset($_SESSION['admin_id'])) {
    header('Location: php/admin_login.php');
    exit;
}

// Stats today
$today = date('Y-m-d');
$totalEmp = $conn->query("SELECT COUNT(*) as c FROM employees WHERE status='active'")->fetch_assoc()['c'];
$presentToday = $conn->query("SELECT COUNT(*) as c FROM time_records WHERE work_date='$today' AND status IN ('present','late')")->fetch_assoc()['c'];
$lateToday = $conn->query("SELECT COUNT(*) as c FROM time_records WHERE work_date='$today' AND status='late'")->fetch_assoc()['c'];
$clockedOut = $conn->query("SELECT COUNT(*) as c FROM time_records WHERE work_date='$today' AND clock_out IS NOT NULL")->fetch_assoc()['c'];

// Today's present employees
$presentList = $conn->query("
    SELECT e.full_name, e.department, tr.clock_in, tr.clock_out, tr.status
    FROM time_records tr
    JOIN employees e ON e.id = tr.employee_id
    WHERE tr.work_date='$today'
    ORDER BY tr.clock_in ASC
");

// All employees
$employees = $conn->query("SELECT * FROM employees ORDER BY department, full_name");

// Recent records
$recentRecords = $conn->query("
    SELECT e.employee_code, e.full_name, e.department, tr.work_date, tr.clock_in, tr.clock_out, tr.total_hours, tr.status
    FROM time_records tr
    JOIN employees e ON e.id = tr.employee_id
    ORDER BY tr.work_date DESC, tr.clock_in DESC
    LIMIT 50
");
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - ระบบลงเวลางาน</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span>🏢</span>ระบบลงเวลางาน
        </div>
        <nav class="sidebar-nav">
            <a class="nav-item active" onclick="showSection('dashboard')">
                <span class="icon">📊</span> แดชบอร์ด
            </a>
            <a class="nav-item" onclick="showSection('today')">
                <span class="icon">📋</span> สถานะวันนี้
            </a>
            <a class="nav-item" onclick="showSection('records')">
                <span class="icon">🕐</span> บันทึกเวลา
            </a>
            <a class="nav-item" onclick="showSection('employees')">
                <span class="icon">👥</span> จัดการพนักงาน
            </a>
            <a class="nav-item" onclick="showSection('report')">
                <span class="icon">📈</span> รายงาน
            </a>
        </nav>
        <div class="sidebar-footer">
            <div style="color:rgba(255,255,255,0.6); font-size:0.85rem; margin-bottom:8px;">
                👤 <?= htmlspecialchars($_SESSION['admin_name']) ?>
            </div>
            <a href="php/logout.php" class="logout-btn">🚪 ออกจากระบบ</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <!-- DASHBOARD -->
        <div class="section active" id="section-dashboard">
            <div class="page-title">📊 แดชบอร์ด
                <span style="font-size:0.9rem; color:var(--text-muted); font-weight:400;">
                    วันนี้ <?= date('d/m/') . (date('Y')+543) ?>
                </span>
            </div>
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-num"><?= $totalEmp ?></div>
                    <div class="stat-label">👥 พนักงานทั้งหมด</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-num"><?= $presentToday ?></div>
                    <div class="stat-label">✅ มาทำงานวันนี้</div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-num"><?= $lateToday ?></div>
                    <div class="stat-label">⚠️ มาสาย</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-num"><?= $totalEmp - $presentToday ?></div>
                    <div class="stat-label">❌ ขาดงาน</div>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3>🕐 การลงเวลาล่าสุด</h3>
                    <a href="php/admin_login.php?logout" class="btn-primary btn-sm" onclick="showSection('records')">ดูทั้งหมด</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>พนักงาน</th>
                            <th>แผนก</th>
                            <th>เข้างาน</th>
                            <th>ออกงาน</th>
                            <th>ชั่วโมง</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent = $conn->query("
                            SELECT e.full_name, e.department, tr.clock_in, tr.clock_out, tr.total_hours, tr.status
                            FROM time_records tr JOIN employees e ON e.id = tr.employee_id
                            ORDER BY tr.clock_in DESC LIMIT 10
                        ");
                        while ($r = $recent->fetch_assoc()):
                            $badgeClass = ['present'=>'badge-present','late'=>'badge-late','absent'=>'badge-absent'][$r['status']] ?? 'badge-present';
                            $statusTh = ['present'=>'ปกติ','late'=>'สาย','absent'=>'ขาด'][$r['status']] ?? $r['status'];
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($r['department']) ?></td>
                            <td><?= $r['clock_in'] ? date('H:i', strtotime($r['clock_in'])) : '-' ?></td>
                            <td><?= $r['clock_out'] ? date('H:i', strtotime($r['clock_out'])) : '<span style="color:#999">ยังอยู่</span>' ?></td>
                            <td><?= $r['total_hours'] ? round($r['total_hours'], 1) . ' ชม.' : '-' ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= $statusTh ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TODAY STATUS -->
        <div class="section" id="section-today">
            <div class="page-title">📋 สถานะพนักงานวันนี้</div>
            <div class="today-grid">
                <?php while ($p = $presentList->fetch_assoc()): ?>
                <div class="today-card <?= $p['status'] === 'late' ? 'late' : '' ?>">
                    <div class="emp-avatar"><?= mb_substr($p['full_name'], 0, 1) ?></div>
                    <div class="emp-info">
                        <h4><?= htmlspecialchars($p['full_name']) ?></h4>
                        <p><?= htmlspecialchars($p['department']) ?>
                        • เข้า <?= date('H:i', strtotime($p['clock_in'])) ?>
                        <?= $p['clock_out'] ? '• ออก ' . date('H:i', strtotime($p['clock_out'])) : '• <span style="color:var(--accent)">กำลังทำงาน</span>' ?>
                        </p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- RECORDS -->
        <div class="section" id="section-records">
            <div class="page-title">🕐 บันทึกเวลาทั้งหมด</div>
            <div class="table-card">
                <div class="table-header">
                    <h3>ประวัติการลงเวลา</h3>
                    <div class="table-controls">
                        <input type="month" class="filter-input" id="filterMonth" value="<?= date('Y-m') ?>">
                        <input type="text" class="filter-input" id="filterName" placeholder="🔍 ค้นหาชื่อ">
                    </div>
                </div>
                <table id="recordsTable">
                    <thead>
                        <tr>
                            <th>รหัส</th>
                            <th>ชื่อ</th>
                            <th>แผนก</th>
                            <th>วันที่</th>
                            <th>เข้างาน</th>
                            <th>ออกงาน</th>
                            <th>รวมชม.</th>
                            <th>OT</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($r = $recentRecords->fetch_assoc()):
                            $badgeClass = ['present'=>'badge-present','late'=>'badge-late','absent'=>'badge-absent'][$r['status']] ?? 'badge-present';
                            $statusTh = ['present'=>'ปกติ','late'=>'สาย','absent'=>'ขาด'][$r['status']] ?? $r['status'];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($r['employee_code']) ?></td>
                            <td><?= htmlspecialchars($r['full_name']) ?></td>
                            <td><?= htmlspecialchars($r['department']) ?></td>
                            <td><?= date('d/m/Y', strtotime($r['work_date'])) ?></td>
                            <td><?= $r['clock_in'] ? date('H:i', strtotime($r['clock_in'])) : '-' ?></td>
                            <td><?= $r['clock_out'] ? date('H:i', strtotime($r['clock_out'])) : '-' ?></td>
                            <td><?= $r['total_hours'] ? round($r['total_hours'], 1) : '-' ?></td>
                            <td><?= $r['total_hours'] > 8 ? round($r['total_hours'] - 8, 1) : '-' ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= $statusTh ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- EMPLOYEES -->
        <div class="section" id="section-employees">
            <div class="page-title">👥 จัดการพนักงาน</div>
            <div class="table-card">
                <div class="table-header">
                    <h3>รายชื่อพนักงาน</h3>
                    <button class="btn-primary" onclick="openAddModal()">+ เพิ่มพนักงาน</button>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>รหัส</th>
                            <th>ชื่อ-นามสกุล</th>
                            <th>แผนก</th>
                            <th>ตำแหน่ง</th>
                            <th>อีเมล</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($e = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($e['employee_code']) ?></code></td>
                            <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($e['department']) ?></td>
                            <td><?= htmlspecialchars($e['position']) ?></td>
                            <td><?= htmlspecialchars($e['email']) ?></td>
                            <td><span class="badge badge-<?= $e['status'] ?>"><?= $e['status'] === 'active' ? 'ใช้งาน' : 'ระงับ' ?></span></td>
                            <td>
                                <button class="btn-primary btn-sm" onclick="editEmployee(<?= $e['id'] ?>)">แก้ไข</button>
                                <button class="btn-danger" onclick="deleteEmployee(<?= $e['id'] ?>, '<?= addslashes($e['full_name']) ?>')">ลบ</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- REPORT -->
        <div class="section" id="section-report">
            <div class="page-title">📈 รายงานสรุปรายเดือน</div>
            <div class="table-card">
                <div class="table-header">
                    <h3>รายงาน</h3>
                    <div class="table-controls">
                        <input type="month" class="filter-input" id="reportMonth" value="<?= date('Y-m') ?>">
                        <button class="btn-primary" onclick="loadReport()">ดูรายงาน</button>
                    </div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>ชื่อ</th>
                            <th>แผนก</th>
                            <th>วันทำงาน</th>
                            <th>ชม.รวม</th>
                            <th>OT</th>
                            <th>มาสาย</th>
                            <th>ขาด</th>
                        </tr>
                    </thead>
                    <tbody id="reportBody">
                        <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:32px;">เลือกเดือนแล้วกด "ดูรายงาน"</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<!-- Add Employee Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <h3>➕ เพิ่มพนักงานใหม่</h3>
        <form id="addEmpForm">
            <div class="form-group">
                <label>รหัสพนักงาน</label>
                <input type="text" name="employee_code" placeholder="EMP004" required>
            </div>
            <div class="form-group">
                <label>ชื่อ-นามสกุล</label>
                <input type="text" name="full_name" placeholder="ชื่อ นามสกุล" required>
            </div>
            <div class="form-group">
                <label>แผนก</label>
                <input type="text" name="department" placeholder="IT, HR, Finance...">
            </div>
            <div class="form-group">
                <label>ตำแหน่ง</label>
                <input type="text" name="position" placeholder="ตำแหน่งงาน">
            </div>
            <div class="form-group">
                <label>อีเมล</label>
                <input type="email" name="email" placeholder="email@company.com">
            </div>
            <div class="form-group">
                <label>PIN Code</label>
                <input type="text" name="pin_code" placeholder="1234" maxlength="10" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-danger" onclick="closeModal()">ยกเลิก</button>
                <button type="submit" class="btn-primary">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<script>
function showSection(name) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('section-' + name).classList.add('active');
    event.currentTarget.classList.add('active');
}

function openAddModal() {
    document.getElementById('addModal').classList.add('show');
}

function closeModal() {
    document.getElementById('addModal').classList.remove('show');
}

// Add Employee
document.getElementById('addEmpForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'add');
    
    const res = await fetch('php/employee_action.php', {method:'POST', body: formData});
    const data = await res.json();
    
    if (data.success) {
        alert('เพิ่มพนักงานสำเร็จ!');
        location.reload();
    } else {
        alert('เกิดข้อผิดพลาด: ' + data.message);
    }
});

async function deleteEmployee(id, name) {
    if (!confirm(`ยืนยันลบ "${name}" ?`)) return;
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    const res = await fetch('php/employee_action.php', {method:'POST', body: formData});
    const data = await res.json();
    if (data.success) { alert('ลบสำเร็จ'); location.reload(); }
    else alert('เกิดข้อผิดพลาด');
}

async function loadReport() {
    const month = document.getElementById('reportMonth').value;
    const res = await fetch(`php/get_report.php?month=${month}`);
    const data = await res.json();
    
    const tbody = document.getElementById('reportBody');
    if (!data.data || data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted)">ไม่มีข้อมูล</td></tr>';
        return;
    }
    
    tbody.innerHTML = data.data.map(r => `
        <tr>
            <td><strong>${r.full_name}</strong></td>
            <td>${r.department}</td>
            <td>${r.work_days || 0} วัน</td>
            <td>${r.total_hours ? parseFloat(r.total_hours).toFixed(1) : 0} ชม.</td>
            <td>${r.overtime_hours ? parseFloat(r.overtime_hours).toFixed(1) : 0} ชม.</td>
            <td><span class="badge badge-late">${r.late_count || 0} ครั้ง</span></td>
            <td><span class="badge badge-absent">${r.absent_count || 0} วัน</span></td>
        </tr>
    `).join('');
}

// Search filter
document.getElementById('filterName').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#recordsTable tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
