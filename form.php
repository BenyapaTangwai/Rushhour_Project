<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>กรอกข้อมูล | StudyPath</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { 
            background-color: #F8FAF9; 
            font-family: 'Prompt', sans-serif; 
            color: #333;
        }
        
        .navbar-custom {
            background-color: #ffffff;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 40px;
        }
        
        .nav-brand-text { color: #006A31; font-weight: 600; font-size: 1.5rem; text-decoration: none;}
        .nav-brand-text:hover { color: #008a40; }

        .form-container { 
            max-width: 500px; 
            margin: 40px auto; 
            padding: 40px; 
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #f0f0f0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
        }
        
        .icon-header {
            font-size: 3rem;
            color: #006A31;
            margin-bottom: 10px;
        }

        .form-control, .form-select { 
            border-radius: 8px; 
            border: 1px solid #ddd; 
            padding: 12px 15px;
            background-color: #fcfcfc;
        }
        
        .form-control:focus, .form-select:focus { 
            box-shadow: 0 0 0 0.25rem rgba(0, 106, 49, 0.15); 
            border-color: #006A31; 
            background-color: #fff;
        }

        .btn-custom { 
            background: linear-gradient(120deg, #006A31 0%, #009688 100%);
            color: #ffffff; 
            border-radius: 50px; 
            padding: 15px 20px; 
            font-size: 1.1rem;
            font-weight: 600; 
            width: 100%; 
            border: none;
            transition: all 0.3s; 
            box-shadow: 0 4px 15px rgba(0, 106, 49, 0.2);
        }
        .btn-custom:hover { 
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 106, 49, 0.3);
            color: #ffffff;
        }

        .btn-back {
            color: #6c757d;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s;
        }
        .btn-back:hover {
            color: #006A31;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-custom d-flex justify-content-between align-items-center">
        <a href="index.php" class="nav-brand-text">
            <i class="bi bi-compass"></i> StudyPath
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted d-none d-sm-inline">ผู้ใช้งาน:</span>
            <strong class="text-dark d-none d-sm-inline">เบญญาภา ตังวาย</strong>
            <img src="https://ui-avatars.com/api/?name=Benyapa&background=006A31&color=fff" class="rounded-circle" width="40">
        </div>
    </nav>

    <div class="container px-4">
        <div class="mt-4">
            <a href="index.php" class="btn-back"><i class="bi bi-arrow-left"></i> กลับหน้าหลัก</a>
        </div>

        <div class="form-container">
            <div class="text-center">
                <i class="bi bi-journal-plus icon-header"></i>
                <h3 class="fw-bold mb-2">แจ้งปัญหาการเรียน</h3>
                <p class="text-muted mb-4">กรุณาระบุข้อมูลเพื่อประเมินเส้นทางการเรียนใหม่</p>
            </div>
            
            <form action="save_data.php" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">รหัสนิสิต</label>
                    <input type="text" name="student_id" class="form-control" placeholder="เช่น 673020XXXX" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark">รหัสวิชาที่มีปัญหา (ติด F หรือ W)</label>
                    <input type="text" name="failed_course" class="form-control" placeholder="เช่น 01417167" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-dark">เกรดที่ได้รับ</label>
                    <select name="grade" class="form-select" required>
                        <option value="F">F</option>
                        <option value="W">W</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-custom mt-2">
                    <i class="bi bi-magic me-2"></i> บันทึกและวิเคราะห์เส้นทาง
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>