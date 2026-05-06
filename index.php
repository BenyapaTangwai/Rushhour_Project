<?php
// ดึงข้อมูลสถิติจากฐานข้อมูลเพื่อแสดงในหน้า Dashboard
include 'db.php';

// รวบรวมจำนวนรายการแจ้งปัญหา และนับ F/W
$total_sql = "SELECT COUNT(*) AS total,
                     SUM(grade='F') AS f_count,
                     SUM(grade='W') AS w_count
              FROM student_records";
$result = $conn->query($total_sql);
$stats = $result ? $result->fetch_assoc() : ['total'=>0,'f_count'=>0,'w_count'=>0];

$totalRecords = $stats['total'];
$fCount = $stats['f_count'];
$wCount = $stats['w_count'];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyPath - ระบบแนะนำแผนการเรียน</title>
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
        .sidebar-header { padding: 25px 20px; background: #202124; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #5f6368; }
        .sidebar-header img { width: 50px; border-radius: 50%; border: 2px solid #00a651; }
        .sidebar-header .user-info { display: flex; flex-direction: column; }
        .sidebar-header .user-info small { color: #9aa0a6; font-size: 0.85rem; margin-top: 2px; }
        
        .sidebar ul.components { padding: 15px 0; list-style: none; margin: 0; border-bottom: 1px solid #5f6368; }
        .sidebar ul li a { padding: 12px 20px; font-size: 0.95rem; display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.7); text-decoration: none; transition: 0.2s; border-left: 4px solid transparent; }
        .sidebar ul li a:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .sidebar ul li.active > a { color: #fff; background: #00a651; border-left: 4px solid #81c784; }
        .sidebar ul li.divider { height: 1px; background: #5f6368; margin: 10px 20px; }
        
        /* Main Content */
        .main-content { width: 100%; display: flex; flex-direction: column; min-height: 100vh; }
        
        .navbar-custom { background-color: #00a651; padding: 15px 40px; color: white; display: flex; justify-content: space-between; align-items: center; }
        .nav-brand-text { color: white; font-weight: 500; font-size: 1.1rem; }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px 30px;
            border: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
        }
        .stat-icon {
            font-size: 2.5rem;
            color: #006A31;
            background: #E8F5E9;
            width: 70px; height: 70px;
            border-radius: 16px;
            display: flex; justify-content: center; align-items: center;
        }

        .ai-action-bar {
            background: linear-gradient(120deg, #006A31 0%, #009688 100%);
            border-radius: 20px;
            padding: 40px;
            color: white;
            box-shadow: 0 10px 30px rgba(0, 106, 49, 0.2);
            box-shadow: 0 10px 30px rgba(0, 106, 49, 0.2);
            margin-top: 30px;
        }
        
        .btn-ai {
            background-color: #ffffff;
            color: #006A31;
            font-size: 1.2rem;
            font-weight: 600;
            padding: 15px 40px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s;
        }
        .btn-ai:hover { transform: scale(1.05); background-color: #f1f1f1; }

        .alert-horizontal {
            background: #FFFDE7;
            border-left: 6px solid #FFC107;
            border-radius: 12px;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* ==========================================
           เพิ่ม CSS สำหรับ Popup Chatbot
           ========================================== */
        .chat-toggler {
            position: fixed;
            bottom: 30px;
            right: 40px;
            width: 65px;
            height: 65px;
            background: #006A31;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(0, 106, 49, 0.4);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        .chat-toggler:hover { transform: scale(1.1); background: #008a40; }

        .chat-popup {
            position: fixed;
            bottom: 110px;
            right: 40px;
            width: 360px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            overflow: hidden;
            display: none; /* ซ่อนไว้ก่อน */
            flex-direction: column;
            z-index: 999;
            border: 1px solid #eaeaea;
            transform-origin: bottom right;
            animation: popIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        @keyframes popIn {
            0% { opacity: 0; transform: scale(0.5); }
            100% { opacity: 1; transform: scale(1); }
        }

        .chat-header {
            background: linear-gradient(120deg, #006A31 0%, #009688 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
        }
        
        .chat-body {
            height: 350px;
            padding: 20px;
            background-color: #F8FAF9;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .msg-bubble {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 15px;
            font-size: 0.95rem;
            line-height: 1.4;
        }
        .msg-ai { 
            background: white; 
            border: 1px solid #eaeaea; 
            align-self: flex-start; 
            border-top-left-radius: 2px; 
        }
        .msg-user { 
            background: #006A31; 
            color: white; 
            align-self: flex-end; 
            border-top-right-radius: 2px; 
        }

        .chat-input-area {
            padding: 15px;
            background: white;
            border-top: 1px solid #eaeaea;
            display: flex;
            gap: 10px;
        }
        .chat-input-area input {
            flex: 1;
            border: 1px solid #ddd;
            border-radius: 30px;
            padding: 10px 15px;
            outline: none;
        }
        .chat-input-area input:focus { border-color: #006A31; }
        .chat-input-area button {
            background: #006A31;
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            transition: 0.2s;
        }
        .chat-input-area button:hover { background: #008a40; }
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
                <li class="active"><a href="index.php"><i class="bi bi-grid-1x2"></i> แดชบอร์ด</a></li>
                <li><a href="curriculum.php"><i class="bi bi-diagram-3"></i> Navigator (ผังวิชา)</a></li>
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
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                    <div>
                        <h6 class="text-muted mb-1">จำนวนผู้แจ้งปัญหา</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $totalRecords; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #FFF3E0; color: #E65100;"><i class="bi bi-graph-down-arrow"></i></div>
                    <div>
                        <h6 class="text-muted mb-1">F / W ที่รายงาน</h6>
                        <h2 class="mb-0 fw-bold text-danger"><?php echo $fCount; ?> F <span class="fs-6 text-muted fw-normal">/ <?php echo $wCount; ?> W</span></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="ai-action-bar">
            <div class="row align-items-center">
                <div class="col-xl-6 col-lg-12 mb-4 mb-xl-0">
                    <h2 class="fw-bold mb-2"><i class="bi bi-magic"></i> ถึงเวลาจัดตารางให้ตัวเอง</h2>
                    <p class="mb-0 fs-5 opacity-75">ให้ระบบคำนวณแผนการเรียนที่ดีที่สุด โดยอิงจากแผนมาตรฐานของเทอมที่คุณกำลังจะเรียน</p>
                </div>
                <div class="col-xl-7 col-lg-12 d-flex gap-2 flex-wrap justify-content-xl-end justify-content-start align-items-end">
                    <div style="flex: 1; min-width: 130px; max-width: 150px;">
                        <label class="text-white opacity-75 mb-1" style="font-size: 0.80rem; margin-left: 12px;"><i class="bi bi-calendar-event"></i> เลือกปี/เทอม</label>
                        <select id="targetTerm" class="form-select shadow-sm w-100" style="height: 50px; border-radius: 25px; padding-left: 15px; font-weight: bold; color: #006A31;">
                            <option value="1_1">ปี 1 เทอม 1</option>
                            <option value="1_2">ปี 1 เทอม 2</option>
                            <option value="2_1">ปี 2 เทอม 1</option>
                            <option value="2_2" selected>ปี 2 เทอม 2</option>
                            <option value="3_1">ปี 3 เทอม 1</option>
                            <option value="3_2">ปี 3 เทอม 2</option>
                            <option value="4_1">ปี 4 เทอม 1</option>
                            <option value="4_2">ปี 4 เทอม 2</option>
                        </select>
                    </div>
                    <div style="flex: 1; min-width: 130px; max-width: 160px;">
                        <label class="text-white opacity-75 mb-1" style="font-size: 0.80rem; margin-left: 12px;"><i class="bi bi-x-circle"></i> ติด F / ตก</label>
                        <input type="text" id="inputFCourse" class="form-control shadow-sm w-100" style="height: 50px; border-radius: 25px; padding-left: 15px;" placeholder="เช่น 02739112">
                    </div>
                    <div style="flex: 1; min-width: 130px; max-width: 160px;">
                        <label class="text-white opacity-75 mb-1" style="font-size: 0.80rem; margin-left: 12px;"><i class="bi bi-dash-circle"></i> ถอน / ติด W</label>
                        <input type="text" id="inputWCourse" class="form-control shadow-sm w-100" style="height: 50px; border-radius: 25px; padding-left: 15px;" placeholder="เช่น 01355101">
                    </div>
                    <div class="pb-auto">
                        <button id="btnGeneratePlan" class="btn-ai shadow-sm" style="height: 50px; padding: 0 20px; font-size: 1.1rem; border-radius: 25px; white-space: nowrap;">
                            ✨ จัดตาราง!
                        </button>
                    </div>
                </div>
            </div>
        </div>


        <div class="mt-3">
            <div class="alert alert-warning py-2">
                <strong>หมายเหตุ:</strong> ฟีเจอร์ "AI สร้างแผน" จำเป็นต้องรัน Python backend ที่ <code>app.py</code> (พอร์ต 5000) ก่อน
                <br>รันคำสั่งในเทอร์มินัล: <code>python app.py</code>
            </div>
        </div>

        <div id="planResult" class="mt-4" style="display:none;">
            <h5 class="fw-bold mb-3">แผนการศึกษาที่ AI แนะนำ (สำหรับภาคการศึกษาถัดไป)</h5>
            <div id="planMessage" class="mb-4"></div>
            
            <div id="planTableContainer">
                <p class="fw-bold mb-2">โครงสร้างแผนการศึกษา <span class="fw-normal text-muted" style="font-size:0.9rem;">(หน่วยกิต)</span></p>
                <div class="table-responsive bg-white p-4 rounded shadow-sm border">
                    <table class="table table-borderless table-hover align-middle mb-0">
                        <thead class="border-bottom text-muted" style="font-size: 0.9rem;">
                            <tr>
                                <th style="width: 15%;" class="ps-3 fw-medium">รหัสวิชา</th>
                                <th style="width: 40%;" class="fw-medium">ชื่อวิชา</th>
                                <th style="width: 35%;" class="fw-medium">หมายเหตุ</th>
                                <th style="width: 10%;" class="pe-3 text-end fw-medium">หน่วยกิต</th>
                            </tr>
                        </thead>
                        <tbody id="planTableBody">
                            <!-- JS will populate rows here -->
                        </tbody>
                        <tfoot style="border-top: 1px solid #ddd;">
                            <tr>
                                <td colspan="3" class="fw-bold text-end py-3">รวม</td>
                                <td class="fw-bold text-end py-3" id="totalCredits"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-4" id="criticalAlertContainer" style="display:none;">
            <h5 class="fw-bold text-secondary mb-3">ข้อควรระวัง (สายวิชาวิกฤต)</h5>
            <div class="alert-horizontal">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-exclamation-triangle-fill text-warning fs-3"></i>
                    <div>
                        <h6 class="fw-bold mb-1" id="criticalTitle">Data Structures (ต้องลงซ้ำ)</h6>
                        <p class="text-muted mb-0 small" id="criticalDesc">หากไม่ผ่านในเทอมนี้ จะไม่สามารถลงเรียน Algorithm Analysis ในเทอมหน้าได้</p>
                    </div>
                </div>
                <button class="btn btn-outline-dark btn-sm rounded-pill px-3" onclick="window.location.href='curriculum.php?highlight=' + encodeURIComponent(document.getElementById('inputFCourse').value.trim() || document.getElementById('inputWCourse').value.trim())">ดูโครงสร้างวิชา</button>
            </div>
        </div>
        <hr class="mt-5 mb-4 text-muted">

        <?php if ($totalRecords > 0): ?>
        <div class="mt-4">
            <h5 class="fw-bold mb-3">รายการล่าสุด</h5>
            <table class="table table-striped align-middle">
                <thead>
                    <tr><th>รหัสวิชา</th><th>เกรดที่ติด</th><th>ผู้ทำรายการ</th><th>จัดการ</th></tr>
                </thead>
                <tbody>
                    <?php
                    $recent_sql = "SELECT student_id, failed_course, grade FROM student_records ORDER BY created_at DESC LIMIT 5";
                    $res = $conn->query($recent_sql);
                    while ($row = $res->fetch_assoc()) {
                        $displayName = ($row['student_id'] === 'ผู้ใช้งานทั่วไป' || empty($row['student_id'])) ? 'ผู้ใช้งานทั่วไป' : 'นิสิต (ซ่อนตัวตน)';
                        $gradeColor = $row['grade'] == 'F' ? 'danger' : 'warning';
                        echo "<tr>
                                <td><span class='badge bg-dark bg-opacity-10 text-dark border'>{$row['failed_course']}</span></td>
                                <td><span class='text-{$gradeColor} fw-bold'>{$row['grade']}</span></td>
                                <td><span class='text-muted'><i class='bi bi-person-circle'></i> {$displayName}</span></td>
                                <td><button class='btn btn-sm btn-outline-success rounded-pill px-3 shadow-sm' onclick='autoTriggerPlan(\"{$row['failed_course']}\", \"{$row['grade']}\")'><i class='bi bi-magic'></i> สร้างแผน</button></td>
                              </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <?php endif; ?>

    </div>

    <div class="chat-toggler" onclick="toggleChat()">
        <i class="bi bi-chat-dots-fill"></i>
    </div>

    <div class="chat-popup" id="aiChatPopup">
        <div class="chat-header">
            <span><i class="bi bi-robot me-2"></i> StudyPath AI Coach</span>
            <i class="bi bi-x-lg" style="cursor: pointer;" onclick="toggleChat()"></i>
        </div>
        
        <div class="chat-body" id="chatBox">
            <div class="msg-bubble msg-ai">
                สวัสดีครับ! 🎓 มีวิชาไหนที่กังวลเป็นพิเศษในเทอมหน้าไหมครับ พิมพ์ถามผมได้เลย!
            </div>
        </div>

        <div class="chat-input-area">
            <input type="text" id="chatInput" placeholder="พิมพ์ถาม AI...">
            <button onclick="sendMessage()"><i class="bi bi-send-fill"></i></button>
        </div>
    </div>

        </div> <!-- End main-content -->
    </div> <!-- End wrapper -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let chatHistory = [];

        // เปิด-ปิดหน้าต่างแชท
        function toggleChat() {
            const popup = document.getElementById('aiChatPopup');
            popup.style.display = (popup.style.display === 'flex') ? 'none' : 'flex';
        }

        // ฟังก์ชันส่งข้อความ
        async function sendMessage() {
            const input = document.getElementById('chatInput');
            const msg = input.value.trim();
            
            if (msg) {
                const chatBox = document.getElementById('chatBox');
                
                // 1. นำข้อความผู้ใช้ไปแสดงในกล่อง
                chatBox.innerHTML += `<div class="msg-bubble msg-user">${msg}</div>`;
                input.value = '';
                chatBox.scrollTop = chatBox.scrollHeight;
                
                // 2. แสดงสถานะ AI กำลังพิมพ์...
                const loadingId = "loading-" + Date.now();
                chatBox.innerHTML += `<div id="${loadingId}" class="msg-bubble msg-ai text-muted" style="font-style: italic;">กำลังประมวลผล... 🤖</div>`;
                chatBox.scrollTop = chatBox.scrollHeight;

                try {
                    // 3. ส่งข้อความไปหา Python Backend (สมมติว่ารันอยู่ที่ http://127.0.0.1:5000)
                    const response = await fetch('http://localhost:5000/api/chat', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: msg, history: chatHistory })
                    });
                    
                    if (!response.ok) throw new Error("API Backend Error");
                    
                    const data = await response.json();
                    
                    // 4. เอาคำตอบจาก Python มาแสดง
                    document.getElementById(loadingId).remove();

                    let replyText = data.reply;
                    
                    // ตรวจสอบ Action Tag ให้สร้างตาราง
                    let actionMatch = replyText.match(/\[ACTION:GENERATE(?::(\d_\d))?\]/);
                    if (actionMatch) {
                        let term = actionMatch[1];
                        if (term && document.querySelector(`#targetTerm option[value="${term}"]`)) {
                            document.getElementById('targetTerm').value = term;
                        }
                        replyText = replyText.replace(/\[ACTION:GENERATE(?::\d_\d)?\]/g, '').trim();
                        setTimeout(() => document.getElementById('btnGeneratePlan').click(), 1200);
                    }
                    
                    chatBox.innerHTML += `<div class="msg-bubble msg-ai">${replyText}</div>`;
                    chatBox.scrollTop = chatBox.scrollHeight;
                    
                    // อัปเดตประวัติการส่ง
                    chatHistory.push({ role: "user", content: msg });
                    chatHistory.push({ role: "model", content: replyText });

                } catch (error) {
                    // กรณีที่ยังไม่ได้รัน Python Backend หรือ API Limit รันเกินโควต้า
                    document.getElementById(loadingId).remove();
                    
                    let mockReply = "ระบบกำลังวิเคราะห์ข้อมูลรายวิชาของคุณครับ สนใจให้ช่วยจัดตารางด้วย Heuristic Search เพื่อหาทางออกที่ดีที่สุดไหม?";
                    let termMatched = msg.match(/ปี\s*(\d)\s*เทอม\s*(\d)/);
                    let termValue = termMatched ? `${termMatched[1]}_${termMatched[2]}` : null;
                    
                    if (msg.includes("ติด F") || msg.includes("data struct") || msg.includes("ร่วง") || msg.includes("ไม่ผ่าน")) {
                        mockReply = "ไม่ต้องกังวลครับ! ถ้ารู้สึกเรียนหนักไป เราสามารถจัดตารางแบบ Load Balancing ได้ สนใจให้ช่วยจัดตารางให้ไหมครับ? ✨";
                    } else if (msg.includes("สนใจ") || msg.includes("จัดเลย") || msg.includes("เอาเลย") || msg.includes("จัดตาราง") || termMatched) {
                        mockReply = `เยี่ยมเลยครับ! จัดตาราง${termMatched ? `ปี ${termMatched[1]} เทอม ${termMatched[2]}` : ''} ให้ตามคำขอ ระบบกำลังค้นหาเส้นทางที่ดีที่สุด... 🪄✨ ลองเลื่อนดูตารางที่จัดให้ด้านบนได้เลยครับ!`;
                        if (termValue && document.querySelector(`#targetTerm option[value="${termValue}"]`)) {
                            document.getElementById('targetTerm').value = termValue;
                        }
                        setTimeout(() => document.getElementById('btnGeneratePlan').click(), 1500);
                    } else if (msg.includes("ขอบคุณ") || msg.includes("โอเค") || msg.includes("แต๊ง")) {
                        mockReply = "ยินดีช่วยเหลือเสมอครับ! ขอให้โชคดีกับการเรียนเทอมนี้นะครับ ✌️🎉";
                    }

                    setTimeout(() => {
                        chatBox.innerHTML += `<div class="msg-bubble msg-ai">${mockReply}</div>`;
                        chatBox.scrollTop = chatBox.scrollHeight;
                        
                        chatHistory.push({ role: "user", content: msg });
                        chatHistory.push({ role: "model", content: mockReply });
                    }, 800);
                }
            }
        }

        // กดปุ่ม Enter ในคีย์บอร์ดเพื่อส่งข้อความ
        document.getElementById('chatInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') sendMessage();
        });

        // ฟังก์ชันติดต่อ endpoint สร้างตารางเรียน
        async function generatePlan() {
            // อ่านวิชาที่ผู้ใช้กรอก (ถ้ามี)
            const failedCourseF = document.getElementById('inputFCourse').value.trim();
            const failedCourseW = document.getElementById('inputWCourse').value.trim();
            const targetTerm = document.getElementById('targetTerm').value;
            
            // เตรียมหน้าจอส่วนแผน
            const planSection = document.getElementById('planResult');
            const planMsgEl = document.getElementById('planMessage');
            const tableBody = document.getElementById('planTableBody');
            const tableContainer = document.getElementById('planTableContainer');
            const criticalContainer = document.getElementById('criticalAlertContainer');
            
            if(criticalContainer) criticalContainer.style.display = 'none';
            planSection.style.display = 'block';
            if (tableBody) tableBody.innerHTML = '';
            if (tableContainer) tableContainer.style.display = 'none'; // ซ่อนตารางไว้ก่อนตอนกำลังโหลด
            planMsgEl.innerHTML = `<span class="text-muted" style="font-style: italic;">กำลังสร้างแผนการศึกษาให้คุณ... ⏳</span>`;

            try {
                const resp = await fetch('http://localhost:5000/api/plan', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        failed_course_f: failedCourseF,
                        failed_course_w: failedCourseW,
                        target_term: targetTerm 
                    })
                });
                if (!resp.ok) throw new Error(`status ${resp.status}`);
                const data = await resp.json();

                // ลบการแสดงผลข้อความจาก AI
                planMsgEl.innerHTML = '';
                
                const tableBody = document.getElementById('planTableBody');
                const tableContainer = document.getElementById('planTableContainer');
                tableBody.innerHTML = '';
                
                // ตรวจสอบว่ามีวิชานี้ในระบบหรือไม่
                const allNotFound = data.plan.length > 0 && data.plan.every(item => item.type === "Not Found");
                if (data.plan.length === 0 || allNotFound) {
                    tableContainer.style.display = 'none';
                } else {
                    tableContainer.style.display = 'block';
                    let totalCreds = 0;
                    data.plan.forEach(item => {
                        let credVal = item.credits !== undefined ? item.credits : 3;
                        totalCreds += credVal;
                        
                        let badgeBg = 'bg-primary';
                        let badgeText = 'text-primary';
                        let badgeStyle = '';
                        let rowClass = 'border-bottom';
                        let rowStyle = '';
                        let textStyle = '';

                        if (item.type === 'Retake (F)' || item.type === 'Retake (W)') { 
                            badgeBg = 'bg-danger'; badgeText = 'text-danger'; 
                            rowClass += ' table-danger'; 
                            textStyle = 'color: #dc3545;'; 
                        }
                        else if (item.type === 'Concurrent') { 
                            badgeBg = 'bg-warning border border-warning'; badgeText = 'text-dark'; 
                            rowClass += ' table-warning'; 
                            textStyle = 'color: #856404;'; 
                        }
                        else if (item.type === 'Shifted') { 
                            badgeBg = 'bg-warning'; badgeText = ''; badgeStyle = 'color: #d97706; font-weight: bold; background-color: #fef3c7;'; 
                            rowStyle = 'background-color: #fffdf0;'; // light warm background
                            textStyle = 'color: #d97706;'; // orange text
                        }
                        else if (item.type === 'Not Found') { 
                            badgeBg = 'bg-secondary'; badgeText = 'text-danger'; 
                            rowClass += ' table-secondary'; 
                        }
                        
                        const tr = document.createElement('tr');
                        tr.className = rowClass;
                        if (rowStyle) tr.style.cssText = rowStyle;
                        
                        let noteHtml = '';
                        if (item.type !== 'Normal' && item.reason && item.reason !== 'แผนการเรียนปกติ') {
                            let noteIcon = item.type === 'Not Found' ? 'bi-x-circle' : 'bi-exclamation-circle';
                            noteHtml = `<span style="font-size: 0.85rem; ${textStyle} opacity: 0.85;"><i class="bi ${noteIcon}"></i> ${item.reason}</span>`;
                        }

                        let nameStr = item.name.trim();
                        let courseNameHtml = '';
                        let hasThai = /[\u0E00-\u0E7F]/.test(nameStr);
                        let hasEng = /[a-zA-Z]/.test(nameStr);

                        if (hasThai && hasEng) {
                            let ePart = '';
                            let tPart = '';
                            
                            // 1. Try splitting nicely if separated by space
                            let matchEngFirst = nameStr.match(/^([a-zA-Z\s0-9()\-.,&:]+?)\s+([\u0E00-\u0E7F].*)$/);
                            let matchThaiFirst = nameStr.match(/^([\u0E00-\u0E7F\s0-9()\-.,&:]+?)\s+([a-zA-Z].*)$/);

                            if (matchEngFirst) {
                                ePart = matchEngFirst[1].trim();
                                tPart = matchEngFirst[2].trim();
                            } else if (matchThaiFirst) {
                                tPart = matchThaiFirst[1].trim();
                                ePart = matchThaiFirst[2].trim();
                            } else {
                                // 2. Fallback if no clean space separation
                                let match = nameStr.match(/[\u0E00-\u0E7F][\u0E00-\u0E7F0-9\s()—-]*?(?:(?:[IVX]+|[A-Za-z])(?=\s*$|\s))?/);
                                if (match) {
                                    tPart = match[0].trim();
                                    ePart = nameStr.replace(match[0], '').trim();
                                }
                            }

                            if (ePart && tPart) {
                                ePart = ePart.replace(/^[-:]\s*|\s*[-:]$/g, '').trim(); // Remove leading/trailing dashes
                                tPart = tPart.replace(/^[-:]\s*|\s*[-:]$/g, '').trim();

                                courseNameHtml = `
                                    <div style="font-weight: 600; font-size: 0.95rem;">
                                        ${ePart}
                                        <span class="badge ${badgeBg} bg-opacity-10 ${badgeText} ms-1" style="font-size:0.65rem; vertical-align: text-bottom; ${badgeStyle}">${item.type}</span>
                                    </div>
                                    <div style="font-size: 0.8rem; margin-top: 2px; opacity: 0.85;">${tPart}</div>
                                `;
                            }
                        } 
                        
                        if (!courseNameHtml) {
                            courseNameHtml = `
                                ${nameStr}
                                <span class="badge ${badgeBg} bg-opacity-10 ${badgeText} ms-2" style="font-size:0.7rem; ${badgeStyle}">${item.type}</span>
                            `;
                        }

                        // เลียนแบบรูปแบบเอกสารทางการ
                        tr.innerHTML = `
                            <td class="ps-3 fw-medium" style="${textStyle}">${item.id}</td>
                            <td class="pe-4" style="${textStyle}">
                                ${courseNameHtml}
                            </td>
                            <td>${noteHtml}</td>
                            <td class="text-end pe-3 fw-bold" style="font-size: 1.1rem; ${textStyle}">${credVal > 0 ? credVal : '-'}</td>
                        `;
                        tableBody.appendChild(tr);
                    });
                    // แสดงยอดรวมหน่วยกิตและแจ้งเตือนถ้าเกิน
                    let maxCredits = 22;
                    let totalCredsEl = document.getElementById('totalCredits');
                    if (totalCreds > maxCredits) {
                        totalCredsEl.innerHTML = `<span class="text-danger text-nowrap">${totalCreds} <span style="font-size: 0.8em; font-weight: 500;">(เกินหน่วยกิต)</span></span>`;
                    } else {
                        totalCredsEl.innerHTML = `<span class="text-nowrap">${totalCreds}</span>`;
                    }
                }
                
                const criticalContainer = document.getElementById('criticalAlertContainer');
                if (data.is_critical) {
                    document.getElementById('criticalTitle').textContent = `ตรวจสอบพบสายวิชาวิกฤต (ตัวต่อ ${data.chain_length-1} ตัว)`;
                    let pathHtml = data.chain_paths.map(p => `• ${p}`).join('<br>');
                    document.getElementById('criticalDesc').innerHTML = `เส้นทางบังคับเรียนก่อนจบ:<br>${pathHtml}`;
                    criticalContainer.style.display = 'block';
                } else {
                    criticalContainer.style.display = 'none';
                }
                planSection.style.display = 'block';
            } catch (err) {
                console.error('plan fetch failed', err);
                let mock = 'ระบบ AI ยังไม่พร้อมสร้างแผนครับ ลองรัน backend python ก่อน 😊';
                if (failedCourseF || failedCourseW) {
                    mock = `ไม่สามารถสร้างแผนได้ แต่ถ้าคุณติด F/W ลองปรึกษาอาจารย์ที่ปรึกษาดูนะครับ`; 
                }
                const planMsgEl = document.getElementById('planMessage');
                planMsgEl.innerHTML = `<span class="text-danger">${mock}</span>`;
            }
        }

        // เลือกให้ AI สร้างแผนการเรียนเมื่อกดปุ่มด้านบน
        document.getElementById('btnGeneratePlan').addEventListener('click', function() {
            generatePlan();
        });

        // ฟังก์ชัน Trigger สร้างแผนทันที (จากตาราง/ปุ่มอื่นๆ)
        function autoTriggerPlan(courseId, grade = 'F') {
            document.getElementById('inputFCourse').value = '';
            document.getElementById('inputWCourse').value = '';
            
            if (grade === 'W') {
                document.getElementById('inputWCourse').value = courseId;
            } else {
                document.getElementById('inputFCourse').value = courseId;
            }
            document.getElementById('planResult').scrollIntoView({ behavior: 'smooth' });
            generatePlan();
        }

        // กรณี Redirect มาจากหน้าแจ้งปัญหาแล้วส่งพารามิเตอร์มาดึงแผนอัตโนมัติ
        <?php if(isset($_GET['auto_plan']) && !empty($_GET['auto_plan'])): ?>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => autoTriggerPlan("<?php echo htmlspecialchars($_GET['auto_plan']); ?>", "<?php echo htmlspecialchars($_GET['grade'] ?? 'F'); ?>"), 800);
        });
        <?php endif; ?>
    </script>
</body>
</html>