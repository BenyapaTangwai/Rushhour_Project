<?php
include 'db.php';

// คำสั่ง SQL สำหรับสร้างตารางแบบ MySQL
$sql = "CREATE TABLE IF NOT EXISTS student_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(15) NOT NULL,
    failed_course VARCHAR(15) NOT NULL,
    grade VARCHAR(5) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "<h1>🎉 สร้างตาราง student_records บน Aiven สำเร็จแล้ว!</h1>";
} else {
    echo "<h1>เกิดข้อผิดพลาด: " . mysqli_error($conn) . "</h1>";
}
?>