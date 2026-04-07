<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $student_id = "ผู้ใช้งานทั่วไป"; // ทำให้เป็น Anonymous ไม่ต้องระบุตัวตน
    $failed_course = $_POST['failed_course'];
    $grade = $_POST['grade'];

    // แปลงโค้ดเป็น mysqli ให้เข้ากับ Aiven
    $sql = "INSERT INTO student_records (student_id, failed_course, grade) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        // ผูกค่าตัวแปร (s = string)
        mysqli_stmt_bind_param($stmt, "sss", $student_id, $failed_course, $grade);
        
        if (mysqli_stmt_execute($stmt)) {
            $message = "บันทึกข้อมูลขึ้นคลาวด์ Aiven สำเร็จ! AI กำลังเตรียมวิเคราะห์เส้นทางให้คุณ";
            $alert_type = "alert-success";
            $icon = "bi-check-circle-fill";
        } else {
            $message = "เกิดข้อผิดพลาดในการบันทึก: " . mysqli_error($conn);
            $alert_type = "alert-danger";
            $icon = "bi-exclamation-triangle-fill";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "เตรียมคำสั่ง SQL พัง: " . mysqli_error($conn);
        $alert_type = "alert-danger";
        $icon = "bi-exclamation-triangle-fill";
    }
} else {
    header("Location: form.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processing... | Rush Hour</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #F8FAF9; }
        .result-box { max-width: 500px; margin: 100px auto; padding: 40px; border-radius: 16px; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; }
        .btn-custom { background-color: #006A31; color: white; border-radius: 50px; padding: 10px 30px; }
        .btn-custom:hover { background-color: #004d23; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="result-box border-top border-5 <?php echo $alert_type == 'alert-success' ? 'border-success' : 'border-danger'; ?>">
            <i class="bi <?php echo $icon; ?> <?php echo $alert_type == 'alert-success' ? 'text-success' : 'text-danger'; ?>" style="font-size: 4rem;"></i>
            <h3 class="mt-3 fw-bold">สถานะการทำงาน</h3>
            <p class="text-muted mt-2 mb-4 fs-5"><?php echo $message; ?></p>
            <a href="index.php?auto_plan=<?php echo urlencode($failed_course); ?>" class="btn btn-custom me-2"><i class="bi bi-magic"></i> ให้ AI จัดตารางเรียนเลย!</a>
            <a href="form.php" class="btn btn-outline-dark rounded-pill px-4">กรอกข้อมูลเพิ่ม</a>
        </div>
    </div>
</body>
</html>