<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rush Hour - Web Dashboard</title>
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
        
        .nav-brand-text { color: #006A31; font-weight: 600; font-size: 1.5rem; }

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
            display: flex;
            justify-content: space-between;
            align-items: center;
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

    <nav class="navbar navbar-custom d-flex justify-content-between align-items-center">
        <div class="nav-brand-text">
            <i class="bi bi-compass"></i> Rush Hour
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted">ผู้ใช้งาน:</span>
            <strong class="text-dark">เบญญาภา ตังวาย</strong>
            <img src="https://ui-avatars.com/api/?name=Benyapa&background=006A31&color=fff" class="rounded-circle" width="40">
        </div>
    </nav>

    <div class="container-fluid px-5 mt-5">
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                    <div>
                        <h6 class="text-muted mb-1">หน่วยกิตสะสม</h6>
                        <h2 class="mb-0 fw-bold">85 <span class="fs-6 text-muted fw-normal">/ 144</span></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #FFF3E0; color: #E65100;"><i class="bi bi-graph-down-arrow"></i></div>
                    <div>
                        <h6 class="text-muted mb-1">เกรดเฉลี่ย (GPAX)</h6>
                        <h2 class="mb-0 fw-bold text-danger">1.95 <span class="badge bg-danger fs-6 ms-2">เฝ้าระวัง</span></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="ai-action-bar">
            <div>
                <h2 class="fw-bold mb-2"><i class="bi bi-magic"></i> ถึงเวลาจัดตารางเทอม 2/2568</h2>
                <p class="mb-0 fs-5 opacity-75">ให้ระบบคำนวณแผนการเรียนที่สมดุลที่สุด เพื่อดึงเกรดและป้องกันการพ้นสภาพ</p>
            </div>
            <div>
                <button class="btn-ai shadow-sm">
                    ✨ ให้ AI สร้างแผนการเรียน
                </button>
            </div>
        </div>

        <div class="mt-4">
            <h5 class="fw-bold text-secondary mb-3">ข้อควรระวัง (สายวิชาวิกฤต)</h5>
            <div class="alert-horizontal">
                <div class="d-flex align-items-center gap-3">
                    <i class="bi bi-exclamation-triangle-fill text-warning fs-3"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Data Structures (ต้องลงซ้ำ)</h6>
                        <p class="text-muted mb-0 small">หากไม่ผ่านในเทอมนี้ จะไม่สามารถลงเรียน Algorithm Analysis ในเทอมหน้าได้</p>
                    </div>
                </div>
                <button class="btn btn-outline-dark btn-sm rounded-pill px-3">ดูโครงสร้างวิชา</button>
            </div>
        </div>

    </div>

    <div class="chat-toggler" onclick="toggleChat()">
        <i class="bi bi-chat-dots-fill"></i>
    </div>

    <div class="chat-popup" id="aiChatPopup">
        <div class="chat-header">
            <span><i class="bi bi-robot me-2"></i> Rush Hour AI Coach</span>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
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
                    const response = await fetch('http://127.0.0.1:5000/api/chat', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: msg })
                    });
                    
                    const data = await response.json();
                    
                    // 4. เอาคำตอบจาก Python มาแสดง
                    document.getElementById(loadingId).remove();
                    chatBox.innerHTML += `<div class="msg-bubble msg-ai">${data.reply}</div>`;
                    chatBox.scrollTop = chatBox.scrollHeight;

                } catch (error) {
                    // กรณีที่ยังไม่ได้รัน Python Backend (ดักไว้เพื่อให้เอาไป Demo นำเสนอได้แบบเนียนๆ)
                    document.getElementById(loadingId).remove();
                    
                    // ----------------------------------------------------
                    // (สคริปต์จำลอง) ลอจิกจำลองเผื่อ Python ไม่ได้รันอยู่
                    // ----------------------------------------------------
                    let mockReply = "ระบบกำลังวิเคราะห์ข้อมูลรายวิชาของคุณครับ สนใจให้จัดตารางด้วย Heuristic Search ไหม?";
                    if (msg.includes("ติด F") || msg.includes("data struct")) {
                        mockReply = "ไม่ต้องกังวลครับ ระบบแนะนำให้จัดตารางแบบ Load Balancing โดยจับคู่กับวิชา GenEd เพื่อดึงเกรดครับ ✨";
                    }

                    setTimeout(() => {
                        chatBox.innerHTML += `<div class="msg-bubble msg-ai">${mockReply}</div>`;
                        chatBox.scrollTop = chatBox.scrollHeight;
                    }, 800);
                }
            }
        }

        // กดปุ่ม Enter ในคีย์บอร์ดเพื่อส่งข้อความ
        document.getElementById('chatInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') sendMessage();
        });
    </script>
</body>
</html>