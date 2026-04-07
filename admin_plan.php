<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_plan') {
        $year = (int)$_POST['year'];
        $semester = (int)$_POST['semester'];
        $course_ids = $_POST['course_ids'] ?? [];

        if (!is_array($course_ids)) {
            $course_ids = [$course_ids];
        }

        $success = 0;
        $stmt = $conn->prepare("INSERT IGNORE INTO curriculum_plan (year, semester, course_id) VALUES (?, ?, ?)");
        
        foreach ($course_ids as $c_id) {
            if (empty($c_id)) continue;
            $stmt->bind_param("iis", $year, $semester, $c_id);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $success++;
        }
        $stmt->close();
        
        if ($success > 0) {
            $message = "<div class='alert alert-success'>เพิ่ม $success รายวิชาลงในแผน ปี $year เทอม $semester สำเร็จ!</div>";
        } else {
            $message = "<div class='alert alert-warning'>ไม่ได้เพิ่มวิชาใดๆ (อาจมีอยู่ในแผนอยู่แล้ว หรือไม่ได้เลือก)</div>";
        }
    }
    
    elseif ($action === 'delete_plan') {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM curriculum_plan WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>ลบวิชาออกจากแผน สำเร็จ!</div>";
        } else {
            $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

// Fetch all courses for drop down (only those not yet in any plan, except PE which can be taken multiple times)
$courses_result = $conn->query("
    SELECT * FROM courses 
    WHERE course_id NOT IN (SELECT course_id FROM curriculum_plan) 
       OR course_id LIKE '01175%'
    ORDER BY course_id ASC
");
$all_courses = [];
while($row = $courses_result->fetch_assoc()) {
    $all_courses[] = $row;
}

// Fetch curriculum plan
$plan_result = $conn->query("
    SELECT cp.id, cp.year, cp.semester, cp.course_id, c.course_name, c.credits, c.difficulty 
    FROM curriculum_plan cp
    LEFT JOIN courses c ON cp.course_id = c.course_id
    ORDER BY cp.year ASC, cp.semester ASC, cp.course_id ASC
");
$plans = [];
if ($plan_result) {
    while($row = $plan_result->fetch_assoc()) {
        $key = "ปี " . $row['year'] . " เทอม " . $row['semester'];
        if(!isset($plans[$key])) $plans[$key] = [];
        $plans[$key][] = $row;
    }
} else {
    $message = "<div class='alert alert-warning'>ยังไม่ได้สร้างตาราง curriculum_plan ในฐานข้อมูล กรุณารัน <a href='setup.php' class='alert-link'>setup.php</a> ก่อน!</div>";
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyPath - Admin Curriculum Plan</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: 'Prompt', sans-serif; color: #333; overflow-x: hidden; }
        .wrapper { display: flex; width: 100%; align-items: stretch; height: 100vh; }
        
        /* Sidebar */
        .sidebar { min-width: 260px; max-width: 260px; background: #3c4043; color: #fff; min-height: 100vh; display: flex; flex-direction: column; z-index: 100; }
        .sidebar-header { padding: 25px 20px; background: #202124; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #5f6368; }
        .sidebar-header img { width: 50px; border-radius: 50%; border: 2px solid #00a651; }
        .sidebar-header .user-info { display: flex; flex-direction: column; }
        .sidebar-header .user-info small { color: #9aa0a6; font-size: 0.85rem; margin-top: 2px; }
        .sidebar ul.components { padding: 15px 0; list-style: none; margin: 0; border-bottom: 1px solid #5f6368; }
        .sidebar ul li a { padding: 12px 20px; font-size: 0.95rem; display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.7); text-decoration: none; transition: 0.2s; border-left: 4px solid transparent; }
        .sidebar ul li a:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .sidebar ul li.active > a { color: #fff; background: #d32f2f; border-left: 4px solid #f44336; }
        .sidebar ul li.divider { height: 1px; background: #5f6368; margin: 10px 20px; }
        
        /* Main Content */
        .main-content { width: 100%; display: flex; flex-direction: column; height: 100vh; overflow-y: auto; background-color: #f0f2f5; padding-bottom: 50px; }
        .navbar-custom { background-color: #d32f2f; padding: 15px 40px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .nav-brand-text { color: white; font-weight: 500; font-size: 1.1rem; }

        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .card-header { background-color: white; border-bottom: 1px solid #eee; padding: 20px 25px; font-weight: 600; border-radius: 12px 12px 0 0 !important; }
        .card-body { padding: 25px; }
        .term-group { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 15px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .term-header { background: #f8f9fa; border-bottom: 1px solid #e0e0e0; padding: 12px 20px; font-weight: bold; color: #d32f2f; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <i class="bi bi-shield-lock fs-1 text-danger"></i>
                <div class="user-info ms-2">
                    <strong class="text-white fs-5">Admin Panel</strong>
                    <small class="text-light text-opacity-75">จัดการข้อมูลระบบ</small>
                </div>
            </div>
            <ul class="components">
                <li><a href="index.php"><i class="bi bi-grid-1x2"></i> กลับหน้าผู้ใช้ (Home)</a></li>
                <li class="divider"></li>
                <li><a href="admin.php"><i class="bi bi-gear"></i> จัดการรายวิชา / ตัวต่อ</a></li>
                <li class="active"><a href="admin_plan.php"><i class="bi bi-calendar-check-fill"></i> จัดการแผนแต่ละเทอม</a></li>
                <li class="divider"></li>
                <li><a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left"></i> ออกจากระบบ</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <nav class="navbar-custom">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-calendar-check fs-4"></i>
                    <span class="nav-brand-text">ระบบจัดการแผนการเรียนรายปี (Term Curriculum Plan)</span>
                </div>
                <div>
                    <span><i class="bi bi-person-circle"></i> Administrator</span>
                </div>
            </nav>

            <div class="container-fluid px-5 py-4">
                <?= $message ?>

                <div class="row">
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-plus-circle"></i> ยัดวิชาเข้าเทอม</span>
                            </div>
                            <div class="card-body bg-white rounded-bottom border">
                                <form method="POST" class="g-3">
                                    <input type="hidden" name="action" value="add_plan">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted small fw-bold">ชั้นปี (Year)</label>
                                            <select name="year" class="form-select" required>
                                                <option value="1">ปี 1</option>
                                                <option value="2">ปี 2</option>
                                                <option value="3">ปี 3</option>
                                                <option value="4">ปี 4</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted small fw-bold">ภาคการศึกษา (Semester)</label>
                                            <select name="semester" class="form-select" required>
                                                <option value="1">เทอม 1</option>
                                                <option value="2">เทอม 2</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label text-muted small fw-bold">เลือกวิชา (กด Ctrl หรือลากเมาส์ เพื่อเลือกหลายวิชา)</label>
                                        <select name="course_ids[]" class="form-select" multiple size="8" required>
                                            <?php foreach($all_courses as $c): ?>
                                                <option value="<?= htmlspecialchars($c['course_id']) ?>"><?= htmlspecialchars($c['course_id']) ?> <?= htmlspecialchars($c['course_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <button type="submit" class="btn btn-success w-100 rounded-pill"><i class="bi bi-check-circle"></i> นำวิชาเข้าแผน</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card border">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-list-columns-reverse"></i> ภาพรวมแผนจัดตารางวิชา</span>
                                <input type="text" id="searchInput" class="form-control form-control-sm border-secondary border-opacity-50" style="max-width: 200px;" placeholder="ค้นหา รหัสวิชา/ชื่อวิชา..." onkeyup="filterPlans()">
                            </div>
                            <div class="card-body bg-light rounded-bottom" style="max-height: 600px; overflow-y: auto;" id="planContainer">
                                <?php if(empty($plans)): ?>
                                    <div class="text-center py-5 text-muted">ยังไม่มีรูปแบบแผนการศึกษาในระบบ ลองจัดแผนใหม่ด้านซ้ายมือครับ</div>
                                <?php else: ?>
                                    <?php foreach($plans as $term => $items): ?>
                                    <div class="term-group shadow-sm">
                                        <div class="term-header d-flex justify-content-between align-items-center">
                                            <span><i class="bi bi-flag-fill"></i> แผนที่แนะนำสำหรับ: <?= htmlspecialchars($term) ?></span>
                                            <span class="badge bg-secondary"><?= count($items) ?> วิชา</span>
                                        </div>
                                        <table class="table table-sm table-hover mb-0 align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 25%; padding-left: 20px;">รหัสวิชา</th>
                                                    <th style="width: 45%;">ชื่อวิชา</th>
                                                    <th style="width: 15%; text-align: center;">หน่วยกิต</th>
                                                    <th style="width: 15%; text-align: right; padding-right: 20px;">ลบ</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($items as $i): ?>
                                                <tr class="course-row">
                                                    <td style="padding-left: 20px;"><span class="badge bg-dark bg-opacity-10 text-dark border border-dark border-opacity-25"><?= htmlspecialchars($i['course_id']) ?></span></td>
                                                    <td><small><?= htmlspecialchars($i['course_name']) ?></small></td>
                                                    <td class="text-center fw-bold text-secondary"><?= htmlspecialchars($i['credits']) ?></td>
                                                    <td class="text-end" style="padding-right: 20px;">
                                                        <form method="POST" onsubmit="return confirm('ต้องการลบวิชา <?= htmlspecialchars($i['course_id']) ?> ออกจาก <?= htmlspecialchars($term) ?> ใช่หรือไม่?');">
                                                            <input type="hidden" name="action" value="delete_plan">
                                                            <input type="hidden" name="id" value="<?= htmlspecialchars($i['id']) ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-0"><i class="bi bi-trash"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterPlans() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let rows = document.querySelectorAll('.course-row');
            
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                if(text.includes(input)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
            
            // ซ่อนกลุ่มที่ไม่มีวิชาแสดงเลยหลังฟิลเตอร์
            let groups = document.querySelectorAll('.term-group');
            groups.forEach(group => {
                let visiblerows = group.querySelectorAll('.course-row[style="display: ;"], .course-row:not([style*="display: none"])');
                if(visiblerows.length === 0) {
                    group.style.display = 'none';
                } else {
                    group.style.display = '';
                }
            });
        }
    </script>
</body>
</html>
