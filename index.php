<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ระบบลงเวลางาน</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="clock-page">

<div class="clock-wrapper">
    <div class="clock-header">
        <div class="logo">🏢</div>
        <h1>ระบบลงเวลางาน</h1>
        <p>Time Attendance System</p>
    </div>

    <div class="live-clock" id="liveClock">00:00:00</div>
    <div class="live-date" id="liveDate">--</div>

    <div class="card">
        <div class="form-group">
            <label>รหัสพนักงาน</label>
            <input type="text" id="empCode" placeholder="เช่น EMP001" autocomplete="off">
        </div>
        <div class="form-group">
            <label>PIN</label>
            <input type="password" id="pinCode" placeholder="••••" maxlength="10" autocomplete="off">
        </div>
        <div class="btn-row">
            <button class="btn-in" onclick="doAction('in')">
                <span>▶</span> เข้างาน
            </button>
            <button class="btn-out" onclick="doAction('out')">
                <span>◼</span> ออกงาน
            </button>
        </div>
        <div class="result-box" id="resultBox"></div>
    </div>

    <a href="php/admin_login.php" class="admin-link">🔐 เข้าสู่ระบบ Admin</a>
</div>

<script>
// Live Clock
function updateClock() {
    const now = new Date();
    const days = ['อาทิตย์','จันทร์','อังคาร','พุธ','พฤหัสบดี','ศุกร์','เสาร์'];
    const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    
    document.getElementById('liveClock').textContent = 
        now.toLocaleTimeString('th-TH', {hour12: false});
    document.getElementById('liveDate').textContent = 
        `วัน${days[now.getDay()]}ที่ ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear() + 543}`;
}
updateClock();
setInterval(updateClock, 1000);

// Clock Action
async function doAction(action) {
    const empCode = document.getElementById('empCode').value.trim();
    const pin = document.getElementById('pinCode').value.trim();
    const box = document.getElementById('resultBox');
    
    if (!empCode || !pin) {
        showResult('กรุณากรอกรหัสพนักงานและ PIN', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('employee_code', empCode);
    formData.append('pin_code', pin);
    formData.append('action', action);
    
    try {
        const res = await fetch('php/clock_action.php', {method:'POST', body: formData});
        const data = await res.json();
        
        showResult(
            data.success ? `${data.name}<br>${data.message}${data.total_hours ? '<br>ชั่วโมงทำงาน: ' + data.total_hours + ' ชม.' : ''}` : data.message,
            data.success ? 'success' : 'error'
        );
        
        if (data.success) {
            document.getElementById('empCode').value = '';
            document.getElementById('pinCode').value = '';
        }
    } catch(e) {
        showResult('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
    }
}

function showResult(msg, type) {
    const box = document.getElementById('resultBox');
    box.className = 'result-box show ' + type;
    box.innerHTML = msg;
    setTimeout(() => box.className = 'result-box', 5000);
}

// Enter key
document.getElementById('pinCode').addEventListener('keypress', e => {
    if (e.key === 'Enter') doAction('in');
});
</script>
</body>
</html>
