<?php
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผังโครงสร้างวิชา (Navigator) - StudyPath</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Vis Network -->
    <script type="text/javascript" src="https://unpkg.com/vis-network/standalone/umd/vis-network.min.js"></script>
    
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f8f9fa;
        }

        /* ----- Vis.js Built-in Component Override ----- */
        div.vis-tooltip {
            position: absolute;
            background-color: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(0, 0, 0, 0.08);
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            padding: 12px 16px;
            font-family: 'Prompt', sans-serif;
            font-size: 14px;
            color: #333;
            transition: opacity 0.2s, transform 0.2s;
            pointer-events: none;
            z-index: 1000;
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
            overflow: hidden;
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
        
        .container-fluid {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden; /* Prevent scrolling on container */
        }

        #mynetwork {
            width: 100%;
            flex: 1; 
            min-height: 600px;
            border: 1px solid lightgray;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .legend-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .legend-item { display: flex; align-items: center; gap: 8px; }
        .legend-color { width: 15px; height: 15px; border-radius: 50%; }
        
        /* Overlay Loading */
        #loadingOverlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255,255,255,0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10;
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
                <li class="active"><a href="curriculum.php"><i class="bi bi-diagram-3"></i> Navigator (ผังวิชา)</a></li>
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

            <div class="container-fluid px-5 py-4 position-relative">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <h3 class="fw-bold"><i class="bi bi-diagram-3-fill"></i> โครงสร้างหลักสูตร (Navigator)</h3>
                        <p class="text-muted mb-0">แผงผังแสดงรายวิชาบังคับก่อน (Prerequisites) ลากและซูมดูเครือข่ายวิชาได้</p>
                    </div>
                </div>
                
                <div class="legend-box">
                    <div class="fw-bold me-2">สัญลักษณ์:</div>
                    <div class="legend-item"><div class="legend-color" style="background: #00a651;"></div> วิชาทั่วไป/ความยากปกติ</div>
                    <div class="legend-item"><div class="legend-color" style="background: #d32f2f;"></div> วิชาโหด (Difficulty >= 5)</div>
                    <div class="legend-item"><div class="legend-color" style="background: #ffc107;" id="highlight-legend"></div> วิชาที่ระบุ/สายวิกฤตที่ได้รับผลกระทบ</div>
                </div>

                <div id="loadingOverlay">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <span class="ms-3 fw-bold text-success">กำลังโหลดผังข้อมูลจาก AI...</span>
                </div>

                <div id="mynetwork"></div>

            </div>
        </div>
    </div>

    <!-- Script สำหรับวาดกราฟ -->
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const container = document.getElementById('mynetwork');
            const urlParams = new URLSearchParams(window.location.search);
            const targetCourse = urlParams.get('highlight'); // เช่น 01418113
            
            try {
                const response = await fetch('http://localhost:5000/api/graph');
                if(!response.ok) throw new Error("Backend not running");
                
                const data = await response.json();
                
                // แปลง Title (Raw String) จาก Backend ให้เป็น HTML Element 
                // เพื่อให้ Vis.js ยอมอ่านเป็นกล่องข้อความสวยๆ ไม่ใช่โค้ดดิบ
                data.nodes.forEach(node => {
                    if (node.title) {
                        const el = document.createElement('div');
                        el.innerHTML = node.title;
                        node.title = el;
                    }
                });
                
                const nodes = new vis.DataSet(data.nodes);
                const edges = new vis.DataSet(data.edges);

                // ถ้ามีการส่งพารามิเตอร์มาให้ไฮไลต์วิชานั้นและสายของมัน
                if (targetCourse) {
                    highlightCriticalPath(targetCourse, nodes, edges);
                }

                const networkData = { nodes: nodes, edges: edges };
                const options = {
                    layout: {
                        hierarchical: {
                            direction: 'LR', // Left to Right
                            sortMethod: 'directed',
                            levelSeparation: 350, // ถ่างระยะให้กว้างขึ้น กันกล่องชนกัน
                            nodeSpacing: 120
                        }
                    },
                    nodes: {
                        shape: 'box',
                        padding: 12,
                        font: { size: 14, face: 'Prompt' },
                        borderWidth: 2,
                        shadow: true,
                        margin: 10,
                        widthConstraint: { maximum: 250 } // บังคับให้ตัดคำขึ้นบรรทัดใหม่แทนที่จะยืดออกด้านข้าง
                    },
                    edges: {
                        color: '#999999',
                        smooth: { type: 'cubicBezier', forceDirection: 'horizontal', roundness: 0.4 },
                        width: 2
                    },
                    physics: false, // ปิดแรงดึงดูดเพื่อให้เป็นทรงขั้นบันไดแบบตายตัว
                    interaction: {
                        dragNodes: false,
                        hover: true,
                        navigationButtons: true,
                        keyboard: true
                    }
                };

                const network = new vis.Network(container, networkData, options);

                // ปิดหน้าต่างโหลดและซูมกราฟ (ใช้ setTimeout เพราะปิด physics ไปแล้ว stabilized อาจจะไม่ยิง)
                setTimeout(() => {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    if (targetCourse) {
                        network.focus(targetCourse, { scale: 1.2, animation: true });
                    } else {
                        network.fit();
                    }
                }, 100);

            } catch (err) {
                console.error(err);
                document.getElementById('loadingOverlay').innerHTML = `<div class="alert alert-danger w-100 m-3">ไม่สามารถเชื่อมต่อ Python Backend (port 5000) ได้ กรุณารัน <code>python app.py</code></div>`;
            }

        });

        // ฟังก์ชันลุยตามสาย (BFS) เพื่อไฮไลต์วิชาที่ได้รับผลกระทบจาก Target
        function highlightCriticalPath(targetCourse, nodes, edges) {
            let affectedNodes = new Set();
            affectedNodes.add(targetCourse);
            
            let queue = [targetCourse];
            while (queue.length > 0) {
                let current = queue.shift();
                
                // หาขอบ (Edge) ที่ current ชี้ไปหา (คือปัจจุบันเป็นตัวต่อให้ใคร)
                let connectedEdges = edges.get({ filter: item => item.from === current });
                for(let edge of connectedEdges) {
                    edge.color = { color: '#ffc107', highlight: '#ffc107' };
                    edge.width = 4;
                    edges.update(edge);
                    
                    if (!affectedNodes.has(edge.to)) {
                        affectedNodes.add(edge.to);
                        queue.push(edge.to);
                    }
                }
            }

            // เปลี่ยนสี Node ที่อยู่ในข่าย
            affectedNodes.forEach(nodeId => {
                let node = nodes.get(nodeId);
                if (node) {
                    node.color = { background: '#ffc107', border: '#e0a800' };
                    node.font = { color: '#000' };
                    nodes.update(node);
                }
            });
            
            document.getElementById('highlight-legend').innerHTML = `<small class="text-dark fw-bold px-1">${targetCourse}!</small>`;
        }
    </script>
</body>
</html>
