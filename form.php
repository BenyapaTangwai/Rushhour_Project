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
            background-color: #f4f6f9; 
            font-family: 'Prompt', sans-serif; 
            color: #333;
            overflow-x: hidden;
        }
        
        .wrapper { display: flex; width: 100%; align-items: stretch; }
        
        /* Sidebar */
        .sidebar { min-width: 260px; max-width: 260px; background: #3c4043; color: #fff; min-height: 100vh; display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px; background: #202124; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #5f6368; }
        .sidebar-header img { width: 50px; border-radius: 50%; border: 2px solid #00a651; }
        .sidebar-header .user-info { display: flex; flex-direction: column; }
        .sidebar-header .user-info strong { font-size: 1rem; }
        .sidebar-header .user-info small { color: #9aa0a6; font-size: 0.8rem; }
        
        .sidebar ul.components { padding: 10px 0; list-style: none; margin: 0; }
        .sidebar ul li a { padding: 12px 20px; font-size: 0.95rem; display: flex; align-items: center; gap: 12px; color: #e8eaed; text-decoration: none; transition: 0.2s; border-left: 4px solid transparent; }
        .sidebar ul li a:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .sidebar ul li.active > a { color: #fff; background: #00a651; border-left: 4px solid #81c784; }
        .sidebar ul li.divider { height: 1px; background: #5f6368; margin: 10px 20px; }
        
        /* Main Content */
        .main-content { width: 100%; display: flex; flex-direction: column; min-height: 100vh; }
        
        .navbar-custom { background-color: #00a651; padding: 15px 40px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .nav-brand-text { color: white; font-weight: 500; font-size: 1.1rem; }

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

    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <img src="https://ui-avatars.com/api/?name=Benyapa&background=00a651&color=fff" alt="UserAvatar">
                <div class="user-info">
                    <strong>เบญญาภา ตังวาย</strong>
                    <small>นิสิตปัจจุบัน</small>
                </div>
            </div>
            <ul class="components">
                <li><a href="index.php"><i class="bi bi-grid-1x2"></i> แดชบอร์ด</a></li>
                <li class="active"><a href="form.php"><i class="bi bi-journal-plus"></i> แจ้งปัญหาการเรียน</a></li>
                <li class="divider"></li>
                <li><a href="#"><i class="bi bi-person-lines-fill"></i> ประวัตินิสิต</a></li>
                <li><a href="#"><i class="bi bi-card-checklist"></i> ตรวจสอบผลการเรียน</a></li>
                <li><a href="#"><i class="bi bi-calendar3"></i> ตารางเรียน/ตารางสอบ</a></li>
                <li><a href="#"><i class="bi bi-search"></i> ค้นหารายวิชา</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <nav class="navbar navbar-custom">
                <div class="nav-brand-text">ระบบลงทะเบียนนิสิต มหาวิทยาลัยเกษตรศาสตร์</div>
                <div class="d-flex align-items-center gap-4">
                    <i class="bi bi-bell-fill fs-5"></i>
                    <span>TH <i class="bi bi-chevron-down"></i></span>
                    <span>6730202271 นางสาว เบญญาภา ตังวาย <i class="bi bi-power ms-2 fs-5"></i></span>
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
        </div> <!-- End main-content -->
    </div> <!-- End wrapper -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>