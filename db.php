<?php
// ข้อมูลจาก Aiven
$host = "rushhour-db-rushhour1234.j.aivencloud.com";
$user = "avnadmin"; // ชื่อ user เริ่มต้นของ Aiven
$password = 'AVNS_UVbgvb_xiQ6NILZfPgJ'; // อย่าลืมเปลี่ยนตรงนี้นะครับ!
$dbname = "defaultdb";
$port = 22554;

// สร้างการเชื่อมต่อ (ใช้ mysqli_init เพราะ Aiven บังคับใช้ความปลอดภัยแบบ SSL)
$conn = mysqli_init();
mysqli_real_connect($conn, $host, $user, $password, $dbname, $port, NULL, MYSQLI_CLIENT_SSL);

// เช็กว่ารอดไหม
if (mysqli_connect_errno()) {
    die("พังครับพี่ เชื่อมต่อ Aiven ไม่ได้: " . mysqli_connect_error());
}
?>