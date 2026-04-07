<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$message = "";

// -------------------------------------------------------------
// Handle POST Requests
// -------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_course') {
        $course_id = trim($_POST['course_id']);
        $course_name = trim($_POST['course_name']);
        $credits = (int)$_POST['credits'];
        $difficulty = (int)$_POST['difficulty'];

        $stmt = $conn->prepare("INSERT INTO courses (course_id, course_name, credits, difficulty) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE course_name=VALUES(course_name), credits=VALUES(credits), difficulty=VALUES(difficulty)");
        $stmt->bind_param("ssii", $course_id, $course_name, $credits, $difficulty);
        
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>บันทึกข้อมูลวิชา $course_id สำเร็จ!</div>";
        } else {
            $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
    
    elseif ($action === 'delete_course') {
        $course_id = $_POST['course_id'];
        
        // ลบเงื่อนไขตัวต่อและแผนการเรียนที่เกี่ยวข้องก่อน (Foreign Key constraint prevention)
        $stmt_del_pre = $conn->prepare("DELETE FROM prerequisites WHERE course_id = ? OR prereq_id = ?");
        $stmt_del_pre->bind_param("ss", $course_id, $course_id);
        $stmt_del_pre->execute();
        
        $stmt_del_plan = $conn->prepare("DELETE FROM curriculum_plan WHERE course_id = ?");
        $stmt_del_plan->bind_param("s", $course_id);
        $stmt_del_plan->execute();
        
        // ลบวิชา
        $stmt = $conn->prepare("DELETE FROM courses WHERE course_id = ?");
        $stmt->bind_param("s", $course_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>ลบวิชา $course_id สำเร็จ!</div>";
        } else {
            $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }

    elseif ($action === 'add_prereq') {
        $course_id = $_POST['course_id'];
        $prereq_id = $_POST['prereq_id'];

        if ($course_id === $prereq_id) {
            $message = "<div class='alert alert-danger'>ไม่สามารถตั้งค่าวิชาตัวเองเป็นตัวต่อตัวเองได้!</div>";
        } else {
            $stmt = $conn->prepare("INSERT IGNORE INTO prerequisites (course_id, prereq_id) VALUES (?, ?)");
            $stmt->bind_param("ss", $course_id, $prereq_id);
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'>เพิ่มเงื่อนไขตัวต่อสำเร็จ!</div>";
            } else {
                $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . $stmt->error . "</div>";
            }
            $stmt->close();
        }
    }
    
    elseif ($action === 'delete_prereq') {
        $course_id = $_POST['course_id'];
        $prereq_id = $_POST['prereq_id'];

        $stmt = $conn->prepare("DELETE FROM prerequisites WHERE course_id = ? AND prereq_id = ?");
        $stmt->bind_param("ss", $course_id, $prereq_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>ลบเงื่อนไขตัวต่อสำเร็จ!</div>";
        } else {
            $message = "<div class='alert alert-danger'>เกิดข้อผิดพลาด: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
    
    elseif ($action === 'bulk_delete_courses') {
        if (!empty($_POST['course_ids'])) {
            $ids = $_POST['course_ids'];
            $success_count = 0;
            $stmt_pre = $conn->prepare("DELETE FROM prerequisites WHERE course_id = ? OR prereq_id = ?");
            $stmt_plan = $conn->prepare("DELETE FROM curriculum_plan WHERE course_id = ?");
            $stmt_cor = $conn->prepare("DELETE FROM courses WHERE course_id = ?");
            foreach($ids as $id) {
                $stmt_pre->bind_param("ss", $id, $id);
                $stmt_pre->execute();
                $stmt_plan->bind_param("s", $id);
                $stmt_plan->execute();
                $stmt_cor->bind_param("s", $id);
                if ($stmt_cor->execute()) $success_count++;
            }
            $message = "<div class='alert alert-success'>ลบวิชาที่เลือกจำนวน $success_count วิชา สำเร็จ!</div>";
        }
    }

    elseif ($action === 'bulk_delete_prereqs') {
        if (!empty($_POST['prereq_ids'])) {
            $ids = $_POST['prereq_ids'];
            $success_count = 0;
            $stmt = $conn->prepare("DELETE FROM prerequisites WHERE course_id = ? AND prereq_id = ?");
            foreach($ids as $val) {
                list($c_id, $p_id) = explode('|', $val);
                $stmt->bind_param("ss", $c_id, $p_id);
                if ($stmt->execute()) $success_count++;
            }
            $message = "<div class='alert alert-success'>ลบเงื่อนไขที่เลือกจำนวน $success_count รายการ สำเร็จ!</div>";
        }
    }
}

// -------------------------------------------------------------
// Fetch Data for Tables
// -------------------------------------------------------------
$courses_result = $conn->query("SELECT * FROM courses ORDER BY course_id ASC");
$courses = [];
while($row = $courses_result->fetch_assoc()) {
    $courses[] = $row;
}

$prereqs_result = $conn->query("
    SELECT p.course_id, c1.course_name as target_name, p.prereq_id, c2.course_name as prereq_name 
    FROM prerequisites p
    LEFT JOIN courses c1 ON p.course_id = c1.course_id
    LEFT JOIN courses c2 ON p.prereq_id = c2.course_id
    ORDER BY p.course_id ASC
");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyPath - Admin Panel</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Prompt -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { 
            background-color: #f4f6f9; 
            font-family: 'Prompt', sans-serif; 
            color: #333;
            overflow-x: hidden;
        }
        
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
                <li class="active"><a href="admin.php"><i class="bi bi-gear"></i> จัดการรายวิชา / ตัวต่อ</a></li>
                <li><a href="admin_plan.php"><i class="bi bi-calendar-check"></i> จัดการแผนแต่ละเทอม</a></li>
                <li class="divider"></li>
                <li><a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left"></i> ออกจากระบบ</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <nav class="navbar-custom">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-shield-lock-fill fs-4"></i>
                    <span class="nav-brand-text">ระบบจัดการฐานข้อมูลหลักสูตร (Admin)</span>
                </div>
                <div>
                    <span><i class="bi bi-person-circle"></i> Administrator</span>
                </div>
            </nav>

            <div class="container-fluid px-5 py-4">
                <?= $message ?>

                <div class="row">
                    <!-- จัดการรายวิชา (Courses) -->
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-book"></i> คลังรายวิชา (Courses)</span>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="row g-3 mb-4 bg-light p-3 rounded rounded-3 border">
                                    <input type="hidden" name="action" value="add_course">
                                    <div class="col-md-4">
                                        <label class="form-label form-label-sm">รหัสวิชา</label>
                                        <input type="text" name="course_id" class="form-control form-control-sm" placeholder="เช่น 01418111" required>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label form-label-sm">ชื่อวิชา</label>
                                        <input type="text" name="course_name" class="form-control form-control-sm" placeholder="ระบุชื่อวิชา" required>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label form-label-sm">หน่วยกิต</label>
                                        <input type="number" name="credits" class="form-control form-control-sm" value="3" min="1" max="6" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label form-label-sm">ความโหด (1-5)</label>
                                        <input type="number" name="difficulty" class="form-control form-control-sm" value="3" min="1" max="5" required>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-plus-lg"></i> บันทึก</button>
                                    </div>
                                </form>

                                <form id="bulkDeleteCoursesForm" method="POST" onsubmit="return confirm('แน่ใจหรือไม่ว่าต้องการลบวิชาที่เลือกทั้งหมด?')">
                                    <input type="hidden" name="action" value="bulk_delete_courses">
                                </form>
                                <div class="d-flex justify-content-end mb-2">
                                    <button type="submit" form="bulkDeleteCoursesForm" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> ลบที่เลือก</button>
                                </div>
                                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                        <table class="table table-hover table-sm align-middle">
                                            <thead class="table-light sticky-top">
                                                <tr>
                                                    <th style="width: 30px;"><input class="form-check-input" type="checkbox" id="selectAllCourses" onclick="document.querySelectorAll('.course-checkbox').forEach(cb => cb.checked = this.checked)"></th>
                                                    <th>รหัส</th>
                                                    <th>ชื่อวิชา</th>
                                                    <th>กิต</th>
                                                    <th>โหด</th>
                                                    <th class="text-end">จัดการ</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($courses as $c): ?>
                                                <tr>
                                                    <td><input class="form-check-input course-checkbox" type="checkbox" name="course_ids[]" value="<?= htmlspecialchars($c['course_id']) ?>" form="bulkDeleteCoursesForm"></td>
                                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($c['course_id']) ?></span></td>
                                                <td class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($c['course_name']) ?>">
                                                    <small><?= htmlspecialchars($c['course_name']) ?></small>
                                                </td>
                                                <td><?= $c['credits'] ?? 3 ?></td>
                                                <td>
                                                    <span class="badge text-bg-<?= ($c['difficulty'] ?? 3) >= 4 ? 'danger' : 'success' ?>">
                                                        <?= $c['difficulty'] ?? 3 ?>/5
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('แน่ใจหรือไม่ว่าต้องการลบวิชานี้? (ระบบจะลบเงื่อนไขตัวต่อที่เกี่ยวข้องทิ้งอัตโนมัติซ)')">
                                                        <input type="hidden" name="action" value="delete_course">
                                                        <input type="hidden" name="course_id" value="<?= htmlspecialchars($c['course_id']) ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm px-2 py-0"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if(empty($courses)): ?>
                                            <tr><td colspan="5" class="text-center py-3 text-muted">ยังไม่มีข้อมูลรายวิชา</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- จัดการวิชาตัวต่อ (Prerequisites) -->
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-diagram-3"></i> โครงข่ายตัวต่อ (Prerequisites)</span>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="row g-3 mb-4 bg-light p-3 rounded rounded-3 border">
                                    <input type="hidden" name="action" value="add_prereq">
                                    <div class="col-12 text-muted small mb-0 pb-0">
                                        <i class="bi bi-info-circle"></i> การสร้างเส้นกราฟลูกศรตัวต่อ (Prereq -> Target)
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label form-label-sm">วิชาตัวต่อ (ต้องผ่านก่อน)</label>
                                        <select name="prereq_id" class="form-select form-select-sm" required>
                                            <option value="">-- เลือกวิชา --</option>
                                            <?php foreach($courses as $c): ?>
                                                <option value="<?= htmlspecialchars($c['course_id']) ?>"><?= htmlspecialchars($c['course_id']) ?> <?= htmlspecialchars($c['course_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex justify-content-center align-items-end pb-1">
                                        <i class="bi bi-arrow-right fs-4 text-secondary"></i>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label form-label-sm">วิชาปลายทาง (ที่เปิดให้เรียน)</label>
                                        <select name="course_id" class="form-select form-select-sm" required>
                                            <option value="">-- เลือกวิชา --</option>
                                            <?php foreach($courses as $c): ?>
                                                <option value="<?= htmlspecialchars($c['course_id']) ?>"><?= htmlspecialchars($c['course_id']) ?> <?= htmlspecialchars($c['course_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-link"></i> เชื่อมความสัมพันธ์</button>
                                    </div>
                                </form>

                                <form id="bulkDeletePrereqsForm" method="POST" onsubmit="return confirm('แน่ใจหรือไม่ว่าต้องการลบเงื่อนไขตัวต่อที่เลือกทั้งหมด?')">
                                    <input type="hidden" name="action" value="bulk_delete_prereqs">
                                </form>
                                <div class="d-flex justify-content-end mb-2">
                                    <button type="submit" form="bulkDeletePrereqsForm" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> ลบที่เลือก</button>
                                </div>
                                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                        <table class="table table-hover table-sm align-middle">
                                            <thead class="table-light sticky-top">
                                                <tr>
                                                    <th style="width: 30px;"><input class="form-check-input" type="checkbox" id="selectAllPrereqs" onclick="document.querySelectorAll('.prereq-checkbox').forEach(cb => cb.checked = this.checked)"></th>
                                                    <th>ตัวต่อ (ต้องผ่านก่อน)</th>
                                                    <th></th>
                                                    <th>เป้าหมาย (ได้เรียน)</th>
                                                    <th class="text-end">ลบ</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while($p = $prereqs_result->fetch_assoc()): ?>
                                                <tr>
                                                    <td><input class="form-check-input prereq-checkbox" type="checkbox" name="prereq_ids[]" value="<?= htmlspecialchars($p['course_id'].'|'.$p['prereq_id']) ?>" form="bulkDeletePrereqsForm"></td>
                                                    <td>
                                                    <span class="badge bg-secondary"><?= htmlspecialchars($p['prereq_id']) ?></span>
                                                    <small class="d-block text-muted text-truncate" style="max-width: 120px;" title="<?= htmlspecialchars($p['prereq_name']) ?>"><?= htmlspecialchars($p['prereq_name']) ?></small>
                                                </td>
                                                <td class="text-center text-muted"><i class="bi bi-arrow-right"></i></td>
                                                <td>
                                                    <span class="badge bg-primary"><?= htmlspecialchars($p['course_id']) ?></span>
                                                    <small class="d-block text-muted text-truncate" style="max-width: 120px;" title="<?= htmlspecialchars($p['target_name']) ?>"><?= htmlspecialchars($p['target_name']) ?></small>
                                                </td>
                                                <td class="text-end">
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('ต้องการยกเลิกเงื่อนไขนี้ใช่ไหม?')">
                                                        <input type="hidden" name="action" value="delete_prereq">
                                                        <input type="hidden" name="course_id" value="<?= htmlspecialchars($p['course_id']) ?>">
                                                        <input type="hidden" name="prereq_id" value="<?= htmlspecialchars($p['prereq_id']) ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm px-2 py-0"><i class="bi bi-x-lg"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                            <?php if($prereqs_result->num_rows == 0): ?>
                                            <tr><td colspan="4" class="text-center py-3 text-muted">ยังไม่มีข้อมูลการเชื่อมโยง</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
