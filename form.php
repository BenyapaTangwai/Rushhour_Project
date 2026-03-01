<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>กรอกข้อมูล | Rush Hour</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #ffffff; color: #000000; }
        .form-container { max-width: 500px; margin: 80px auto; padding: 30px; border: 2px solid #000; }
        .form-control { border-radius: 0; border: 1px solid #000; }
        .form-control:focus { box-shadow: none; border-color: #555; }
        .btn-custom { background-color: #000000; color: #ffffff; border-radius: 0; padding: 10px 20px; font-weight: bold; width: 100%; transition: 0.3s; }
        .btn-custom:hover { background-color: #444444; color: #ffffff; }
    </style>
</head>
<body>

    <div class="container">
        <div class="form-container">
            <h2 class="fw-bold mb-4 text-center">INPUT YOUR DATA</h2>
            <p class="text-center mb-4">กรุณาระบุข้อมูลเพื่อประเมินเส้นทางการเรียนใหม่</p>
            
            <form action="save_data.php" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">รหัสนิสิต</label>
                    <input type="text" name="student_id" class="form-control" placeholder="เช่น 673020XXXX" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">รหัสวิชาที่มีปัญหา (ติด F หรือ W)</label>
                    <input type="text" name="failed_course" class="form-control" placeholder="เช่น 01417167" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">เกรดที่ได้รับ</label>
                    <select name="grade" class="form-control" required>
                        <option value="F">F</option>
                        <option value="W">W</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-custom">ANALYZE NOW (วิเคราะห์เส้นทาง)</button>
            </form>
        </div>
    </div>

</body>
</html>