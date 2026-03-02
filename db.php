<?php
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "rushhour_db"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("พังครับพี่ เชื่อมต่อฐานข้อมูลไม่ได้: " . $conn->connect_error);
}
//echo "เชื่อมต่อฐานข้อมูลสำเร็จ!"; // ปิดข้อความเมื่อรวมไฟล์เพื่อไม่ให้แสดงผลทุกหน้า
 
?>