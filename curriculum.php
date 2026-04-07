<?php
require_once 'db.php';

// Fetch curriculum data ordered by year and semester
$sql = "SELECT p.year, p.semester, p.course_id, c.course_name, c.credits, c.difficulty 
        FROM curriculum_plan p 
        LEFT JOIN courses c ON p.course_id = c.course_id 
        ORDER BY p.year ASC, p.semester ASC, c.course_id ASC";
$result = mysqli_query($conn, $sql);

$plan_data = [];
$available_terms = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $y = $row['year'];
        $s = $row['semester'];
        $key = "Y{$y}S{$s}";
        
        if (!isset($plan_data[$key])) {
            $plan_data[$key] = [];
            $available_terms[] = ['year' => $y, 'sem' => $s, 'key' => $key];
        }
        $plan_data[$key][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แผนการเรียนปกติ - StudyPath</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f8f9fa;
        }

        /* ----- Sidebar Styles ----- */
        .wrapper { display: flex; width: 100%; align-items: stretch; height: 100vh; }
        .sidebar { min-width: 260px; max-width: 260px; background: #3c4043; color: #fff; min-height: 100vh; display: flex; flex-direction: column; z-index: 100; }
        .sidebar-header { padding: 25px 20px; background: #202124; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #5f6368; }
        .sidebar-header img { width: 50px; border-radius: 50%; border: 2px solid #00a651; }
        .sidebar-header .user-info { display: flex; flex-direction: column; }
        .sidebar-header .user-info small { color: #9aa0a6; font-size: 0.85rem; margin-top: 2px; }
        
        .sidebar ul.components { padding: 15px 0; list-style: none; margin: 0; border-bottom: 1px solid #5f6368; }
        .sidebar ul li a { padding: 12px 20px; font-size: 0.95rem; display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.7); text-decoration: none; transition: 0.2s; border-left: 4px solid transparent; }
        .sidebar ul li a:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .sidebar ul li.active > a { color: #fff; background: #00a651; border-left: 4px solid #81c784; }

        /* ----- Main Content Styles ----- */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            background-color: #f0f2f5;
        }
        
        /* Top Navbar */
        .navbar-custom {
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
        }
        .nav-brand-text {
            color: #555;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        /* Curriculum Table Style */
        .term-btn {
            background-color: #e9ecef;
            color: #495057;
            border: 1px solid #ced4da;
            transition: all 0.2s;
            font-weight: 500;
        }
        .term-btn:hover { background-color: #dee2e6; }
        .term-btn.active {
            background-color: #00a651;
            color: #fff;
            border-color: #008f45;
        }

        .curriculum-table th, .curriculum-table td {
            vertical-align: middle;
            border-color: #444 !important; /* Bold borders like standard reports */
        }
        
        .curriculum-table thead th {
            background-color: #ffdce0; /* Pinkish header from screenshot */
            color: #000;
            font-weight: 600;
            border-bottom: 2px solid #555;
        }
    </style>
</head>
<body>

    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <i class="bi bi-compass fs-1 text-white"></i>
                <div class="user-info ms-2">
                    <strong class="text-white fs-5">StudyPath</strong>
                    <small class="text-light text-opacity-75">ระบบแนะนำการเรียน</small>
                </div>
            </div>
            <ul class="components">
                <li><a href="index.php"><i class="bi bi-grid-1x2"></i> แดชบอร์ด</a></li>
                <li class="active"><a href="curriculum.php"><i class="bi bi-journal-text"></i> แผนการเรียนปกติ</a></li>
                <li><a href="form.php"><i class="bi bi-journal-plus"></i> แจ้งปัญหาการเรียน</a></li>
                <li class="divider"></li>
                <li><a href="login.php" class="text-danger"><i class="bi bi-shield-lock"></i> จัดการหลักสูตร (Admin)</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <nav class="navbar navbar-custom">
                <div class="nav-brand-text">ระบบลงทะเบียนนิสิต มหาวิทยาลัยเกษตรศาสตร์</div>
                <div class="d-flex align-items-center gap-4">
                    <i class="bi bi-bell-fill fs-5"></i>
                    <span>TH <i class="bi bi-chevron-down"></i></span>
                </div>
            </nav>

            <div class="container-fluid px-5 py-4">
                <div class="mb-4">
                    <h3 class="fw-bold"><i class="bi bi-journal-bookmark-fill"></i> แผนการเรียนตามหลักสูตรปกติ</h3>
                    <p class="text-muted">ตรวจสอบรายวิชาที่ต้องลงทะเบียนในแต่ละภาคการศึกษา เพื่อเทียบกับแผนที่จัดโดย AI</p>
                </div>
                
                <div class="card shadow-sm border-0 mb-4 rounded-3">
                    <div class="card-body p-4 bg-white rounded-3">
                        
                        <!-- Term Selector -->
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <?php foreach($available_terms as $index => $term): ?>
                                <button class="btn term-btn rounded-pill px-4 <?php echo $index === 0 ? 'active' : ''; ?>" 
                                        onclick="showTerm('<?php echo $term['key']; ?>', this)">
                                    ปีที่ <?php echo $term['year']; ?> ภาคต้นที่ <?php echo $term['sem']; ?>
                                </button>
                            <?php endforeach; ?>
                            <?php if (empty($available_terms)): ?>
                                <div class="text-muted">ยังไม่มีข้อมูลหลักสูตรในระบบ</div>
                            <?php endif; ?>
                        </div>

                        <!-- Table Viewer for each term -->
                        <?php foreach($plan_data as $key => $courses): ?>
                        <div id="term-<?php echo $key; ?>" class="term-view" style="display: <?php echo array_key_first($plan_data) === $key ? 'block' : 'none'; ?>;">
                            <div class="table-responsive">
                                <h5 class="text-center mb-3 fw-bold text-dark">รายวิชาลงทะเบียนภาค<?php echo $courses[0]['semester'] == 1 ? 'ต้น' : 'ปลาย'; ?> ปีที่ <?php echo $courses[0]['year']; ?> (แผนปกติ)</h5>
                                <table class="table table-bordered curriculum-table table-hover">
                                    <thead>
                                        <tr class="text-center">
                                            <th style="width: 8%;">ลำดับ</th>
                                            <th style="width: 15%;">รหัสวิชา</th>
                                            <th style="width: 55%;">ชื่อรายวิชา</th>
                                            <th style="width: 12%;">จำนวน<br>หน่วยกิต</th>
                                            <th style="width: 10%;">หมายเหตุ</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white">
                                        <?php 
                                        $total_creds = 0;
                                        foreach($courses as $i => $c): 
                                            $total_creds += (int)($c['credits'] ?? 3);
                                            
                                            // Handle bilingual course name split similar to dashboard
                                            $nameStr = trim($c['course_name'] ?? '');
                                            $tPart = ''; $ePart = $nameStr;
                                            
                                            // Handle missing orphan courses
                                            if ($nameStr === '') {
                                                $ePart = "<span class='text-danger fst-italic'>ไม่พบข้อมูลวิชานี้ (อาจถูกลบไปแล้ว)</span>";
                                            } else if (preg_match('/[ก-๙เแโใไ]/', $nameStr) && preg_match('/[a-zA-Z]/', $nameStr)) {
                                                if (preg_match('/^([a-zA-Z\s0-9()\-.,&:]+?)\s+([\x{0E00}-\x{0E7F}].*)$/u', $nameStr, $m)) {
                                                    $ePart = trim($m[1]);
                                                    $tPart = trim($m[2]);
                                                } elseif (preg_match('/^([\x{0E00}-\x{0E7F}\s0-9()\-.,&:]+?)\s+([a-zA-Z].*)$/u', $nameStr, $m)) {
                                                    $tPart = trim($m[1]);
                                                    $ePart = trim($m[2]);
                                                }
                                            }
                                        ?>
                                        <tr>
                                            <td class="text-center text-muted"><?php echo $i + 1; ?></td>
                                            <td class="text-center fw-medium"><?php echo htmlspecialchars($c['course_id']); ?></td>
                                            <td>
                                                <div class="fw-medium text-dark"><?php echo $nameStr === '' ? $ePart : htmlspecialchars($ePart); ?></div>
                                                <?php if($tPart): ?>
                                                    <div class="text-muted" style="font-size: 0.85rem;"><?php echo htmlspecialchars($tPart); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center fw-bold">
                                                <?php echo htmlspecialchars($c['credits'] ?? '-'); ?>
                                            </td>
                                            <td></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-bold">
                                            <td colspan="3" class="text-end py-3 bg-light">รวมหน่วยกิต</td>
                                            <td class="text-center py-3 bg-light"><?php echo $total_creds; ?></td>
                                            <td class="bg-light"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; ?>

                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        function showTerm(key, btnRef) {
            // ซ่อนตารางทั้งหมด
            document.querySelectorAll('.term-view').forEach(el => el.style.display = 'none');
            // เอาคลาส active ออกจากปุ่มทั้งหมด
            document.querySelectorAll('.term-btn').forEach(btn => btn.classList.remove('active'));
            
            // แสดงตารางที่เลือกและเพิ่มคลาส active ให้ปุ่ม
            document.getElementById('term-' + key).style.display = 'block';
            btnRef.classList.add('active');
        }
    </script>
</body>
</html>
