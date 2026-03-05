# ระบบลงเวลางาน - Time Attendance System
## วิธีติดตั้งบน XAMPP

### 1. วางโฟลเดอร์
คัดลอกโฟลเดอร์ `timeclock` ไปไว้ที่:
```
C:\xampp\htdocs\timeclock\
```

### 2. สร้าง Database
1. เปิด XAMPP → Start Apache + MySQL
2. เปิด phpMyAdmin: http://localhost/phpmyadmin
3. คลิก "Import" → เลือกไฟล์ `sql/timeclock.sql`
4. กด "Go"

### 3. ตั้งค่า Database (ถ้าต้องการ)
แก้ไขไฟล์ `php/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // ชื่อ user MySQL
define('DB_PASS', '');        // รหัสผ่าน (ค่าเริ่มต้นของ XAMPP ว่างเปล่า)
define('DB_NAME', 'timeclock_db');
```

### 4. เปิดใช้งาน
- หน้าลงเวลา: http://localhost/timeclock/index.php
- หน้า Admin:  http://localhost/timeclock/php/admin_login.php

---

## ข้อมูล Login เริ่มต้น

### Admin
- Username: `admin`
- Password: `password`

### พนักงานตัวอย่าง
| รหัส | ชื่อ | PIN |
|------|------|-----|
| EMP001 | สมชาย ใจดี | 1234 |
| EMP002 | สมหญิง สุขใจ | 5678 |
| EMP003 | วิชัย มั่นคง | 9999 |

---

## โครงสร้างไฟล์
```
timeclock/
├── index.php           ← หน้าลงเวลา (พนักงาน)
├── admin.php           ← หน้า Admin Dashboard
├── css/
│   └── style.css       ← CSS ทั้งหมด
├── php/
│   ├── config.php      ← ตั้งค่า Database
│   ├── admin_login.php ← Login Admin
│   ├── logout.php      ← Logout
│   ├── clock_action.php← เข้า/ออกงาน
│   ├── employee_action.php ← จัดการพนักงาน
│   └── get_report.php  ← รายงาน
└── sql/
    └── timeclock.sql   ← Database Schema
```

## ฟีเจอร์
✅ ลงเวลาเข้า-ออกงานด้วยรหัสพนักงาน + PIN
✅ ตรวจจับการมาสาย (หลัง 09:00)
✅ คำนวณชั่วโมงทำงานและ OT อัตโนมัติ
✅ Admin Dashboard: ดูสถานะพนักงานวันนี้
✅ จัดการพนักงาน (เพิ่ม/แก้ไข/ลบ)
✅ รายงานสรุปรายเดือน
✅ นาฬิกาแบบ Real-time
