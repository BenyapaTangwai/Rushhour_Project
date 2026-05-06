from flask import Flask, request, jsonify
from flask_cors import CORS
from google import genai
import mysql.connector
import networkx as nx
import re

app = Flask(__name__)
CORS(app)

GOOGLE_API_KEY = "AIzaSyCwKspiIFYPWhTcHfvaxm2FuHShhqVI7PM"
client = genai.Client(api_key=GOOGLE_API_KEY)

def get_db_connection():
    return mysql.connector.connect(
        host="rushhour-db-rushhour1234.j.aivencloud.com",
        user="avnadmin",
        password="AVNS_UVbgvb_xiQ6NILZfPgJ",
        database="defaultdb",
        port=22554,
        ssl_disabled=False
    )

def fetch_curriculum(year, semester):
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        cursor.execute("""
            SELECT cp.course_id, c.course_name, c.credits, c.difficulty 
            FROM curriculum_plan cp
            JOIN courses c ON cp.course_id = c.course_id
            WHERE cp.year = %s AND cp.semester = %s
        """, (year, semester))
        plan = cursor.fetchall()
        conn.close()
        return plan
    except Exception as e:
        print("Curriculum Fetch Error:", e)
        return []

def analyze_critical_path(failed_courses_list):
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        
        cursor.execute("SELECT * FROM courses")
        courses = {row['course_id']: row for row in cursor.fetchall()}
        
        cursor.execute("SELECT * FROM prerequisites")
        prereqs = cursor.fetchall()
        
        conn.close()
        
        # Build Directed Graph
        G = nx.DiGraph()
        for p in prereqs:
            G.add_edge(p['prereq_id'], p['course_id']) # prereq_id -> course_id
            
        is_critical = False
        max_chain_length = 0
        all_chain_paths = []
        
        for failed_course in failed_courses_list:
            if failed_course in G:
                # Find all simple paths to leaf nodes
                leaves = [node for node in G.nodes if G.out_degree(node) == 0]
                for leaf in leaves:
                    if nx.has_path(G, failed_course, leaf):
                        paths = list(nx.all_simple_paths(G, failed_course, leaf))
                        for p in paths:
                            if len(p) > max_chain_length:
                                max_chain_length = len(p)
                            if len(p) >= 2: 
                                is_critical = True
                            
                            path_str = " -> ".join(p)
                            if path_str not in all_chain_paths:
                                all_chain_paths.append(path_str)
                
        return is_critical, max_chain_length, all_chain_paths, courses, prereqs
    
    except Exception as e:
        print("DB Analyze Error:", e)
        return False, 0, [], {}, []

def fallback_chat_response(user_message, history=None):
    user_message = user_message.lower()
    
    match = re.search(r'\b(\d{8}|\d{6})\b', user_message)
    is_asking_year_term = any(word in user_message for word in ["ปีไหน", "เทอมไหน", "ชั้นปี", "อยู่ปี", "เรียนตอน", "ปีกะเทอมไหน"])
    
    if not match and history and is_asking_year_term:
        for msg in reversed(history):
            if msg.get('role') == 'user':
                m = re.search(r'\b(\d{8}|\d{6})\b', msg.get('content', ''))
                if m:
                    match = m
                    break
                    
    if match:
        course_id = match.group(1)
        try:
            conn = get_db_connection()
            cursor = conn.cursor(dictionary=True)
            if is_asking_year_term:
                cursor.execute("SELECT year, semester FROM curriculum_plan WHERE course_id = %s ORDER BY year ASC, semester ASC LIMIT 1", (course_id,))
                plan = cursor.fetchone()
                conn.close()
                if plan:
                    return f"วิชา {course_id} ตามแผนปกติจะอยู่ใน ปี {plan['year']} เทอม {plan['semester']} ครับ!"
                else:
                    return f"วิชา {course_id} ไม่มีระบุในแผนการศึกษาหลักครับ อาจจะเป็นวิชาเลือกเสรี สามารถลงตอนไหนก็ได้ครับ 😊"
            else:
                cursor.execute("SELECT * FROM courses WHERE course_id = %s", (course_id,))
                course = cursor.fetchone()
                conn.close()
                if course:
                    return f"อ๋อ วิชา {course_id} คือวิชา {course['course_name']} ครับ! มีหน่วยกิต {course.get('credits', 3)} หน่วยกิต ความยากระดับ {course.get('difficulty', 3)}/5 ครับ"
                else:
                    return f"เอ๊ะ ผมลองค้นหารหัสวิชา {course_id} ในระบบแล้วไม่เจอเลยครับ 😅 พอจะพิมพ์รหัสใหม่ได้ไหมครับ?"
        except Exception as e:
            print("DB Fallback Error:", e)
            
    term_match = re.search(r'ปี\s*(\d)\s*เทอม\s*(\d)', user_message)
    if any(word in user_message for word in ["จัดตาราง", "เอาเลย", "จัดเลย", "สนใจ"]):
        tag = "[ACTION:GENERATE]"
        if term_match:
            tag = f"[ACTION:GENERATE:{term_match.group(1)}_{term_match.group(2)}]"
        return f"ได้เลยครับ! จัดตารางให้ตามคำขอ ระบบกำลังค้นหาเส้นทางที่ดีที่สุด... 🪄✨ {tag}"
        
    if term_match:
        tag = f"[ACTION:GENERATE:{term_match.group(1)}_{term_match.group(2)}]"
        return f"สนจัดตารางปี {term_match.group(1)} เทอม {term_match.group(2)} แน่ไหมครับ? พิมพ์ว่า 'จัดเลย' ได้เลยนะครับ! {tag}"
        
    if any(word in user_message for word in ["ดีครับ", "ดีจ้า", "สวัสดี", "หวัดดี", "hi", "hello"]):
        return "สวัสดีครับ! 🎓 มีวิชาไหนที่กังวลเป็นพิเศษในเทอมหน้าไหมครับ พิมพ์รหัสวิชาถามผมได้เลย!"
        
    return "ช่วงนี้ชิพประมวลผล AI ของผมกำลังพักผ่อนอยู่ (API Limit 20/day) เลยเปลี่ยนโหมดมาใช้สคริปต์สำรองครับ 😅 ถ้าอยากให้จัดตารางพิมพ์ 'จัดตาราง' หรือ ถามรหัสวิชาได้เลยนะครับ (เช่น 'รู้จัก 01999041 ไหม')"

@app.route('/api/chat', methods=['POST'])
def chat_with_ai():
    data = request.json
    user_message = data.get('message', '')
    history = data.get('history', [])
    
    # Process history
    conversation = ""
    for msg in history[-6:]: # Keep last 6 messages
        role = "StudyPath AI Coach" if msg.get("role") == "model" else "นิสิต"
        conversation += f"{role}: {msg.get('content')}\n"
        
    conversation += f"นิสิต: {user_message}\n"

    prompt = f"""
    คุณคือ 'StudyPath AI Coach' เป็นผู้ช่วยอัจฉริยะในระบบแนะนำวิถีการเรียนใหม่เพื่อลดโอกาสพ้นสภาพนิสิต ของมหาวิทยาลัยเกษตรศาสตร์ 
    หน้าที่ของคุณ: ให้คำปรึกษาเรื่องการจัดตารางเรียน การแก้ปัญหาติด F/W หรือการกระจายความยากของวิชา (Load Balancing) 
    บุคลิก: พูดคุยให้กำลังใจ เป็นกันเอง ใช้ภาษาวัยรุ่น Gen Z สุภาพ ไม่เกิน 3-4 บรรทัด
    
    เงื่อนไขพิเศษ:
    - หากบริบทคือการที่นิสิตอยากให้ช่วยจัดตาราง หรือแก้ปัญหาเรียนไม่ผ่าน ให้เสนอว่า "สนใจให้ระบบช่วยจัดตารางด้วย Heuristic Search ไหมครับ?"
    - ถ้านิสิตตอบตกลง (สนใจ, เอาเลย, จัดมา, โอเค) แบบชัดเจนว่าต้องการให้จัดตาราง โดยไม่ได้ระบุปีและเทอม ให้ตอบรับพร้อมลงท้ายข้อความด้วยแท็กต่อไปนี้ [ACTION:GENERATE] (ห้ามลืมแท็กนี้เด็ดขาด) เพื่อให้ระบบหน้าบ้านแสดงตาราง
    - ถ้านิสิตระบุเจาะจงว่าต้องการจัดตารางของปีและเทอมไหน (เช่น "ปี 1 เทอม 1", "ปี 3 เทอม 2") ให้ตอบรับพร้อมลงท้ายข้อความด้วยแท็ก [ACTION:GENERATE:Y_S] โดยแทน Y ด้วยชั้นปี และ S ด้วยเทอม (เช่น [ACTION:GENERATE:1_1] หรือ [ACTION:GENERATE:3_2]) ห้ามลืมแท็กนี้เด็ดขาด เพื่อให้ระบบหน้าบ้านดึงข้อมูลปรับปี/เทอมได้ถูกต้อง
    
    ประวัติการสนทนาล่าสุด:
    {conversation}
    
    StudyPath AI Coach:
    """

    try:
        response = client.models.generate_content(
            model='gemini-2.5-flash',
            contents=prompt
        )
        return jsonify({"reply": response.text})
    except Exception as e:
        print("AI Chat Error (Fallback Triggered):", e)
        fallback_reply = fallback_chat_response(user_message, history)
        return jsonify({"reply": fallback_reply})


@app.route('/api/plan', methods=['POST'])
def generate_plan():
    data = request.json or {}
    failed_course_f_raw = data.get('failed_course_f', '')
    failed_course_w_raw = data.get('failed_course_w', '')
    target_term = data.get('target_term', '2_2')
    
    # Parse target term (e.g. 2_2 -> Year 2, Sem 2)
    t_parts = target_term.split('_')
    t_year = int(t_parts[0]) if len(t_parts) >= 1 else 2
    t_sem = int(t_parts[1]) if len(t_parts) >= 2 else 2

    # Parse and combine failed courses input
    failed_courses_dict = {}
    for x in failed_course_f_raw.replace(' ', ',').split(','):
        if x.strip(): failed_courses_dict[x.strip()] = 'F'
    for x in failed_course_w_raw.replace(' ', ',').split(','):
        if x.strip(): failed_courses_dict[x.strip()] = 'W'
        
    failed_courses_list = list(failed_courses_dict.keys())
    
    # 1. Analyze properties of failed courses
    is_critical, chain_length, chain_paths, all_courses, prereqs = analyze_critical_path(failed_courses_list)
    
    # 2. Fetch standard base plan for the target term
    base_plan = fetch_curriculum(t_year, t_sem)
    
    plan_courses = []
    total_credits = 0
    max_credits = 22
    
    # Blocked courses due to failed prerequisites
    blocked_courses = {}
    try:
        import networkx as nx
        G = nx.DiGraph()
        for p in prereqs:
            G.add_edge(p['prereq_id'], p['course_id'])
            
        for failed_course in failed_courses_list:
            status = failed_courses_dict[failed_course]
            
            if failed_course in G:
                descendants = nx.descendants(G, failed_course)
                for desc in descendants:
                    # 'W' strictly blocks, so it takes precedence over 'F'
                    current_status = blocked_courses.get(desc, {}).get('status')
                    if current_status != 'W':
                        blocked_courses[desc] = {
                            'prereq_id': failed_course,
                            'status': status
                        }
    except Exception as e:
        print("Prereq blocking error:", e)

    # A. Add Failed Courses First (Retake)
    for f in failed_courses_list:
        if f in all_courses:
            status = failed_courses_dict[f]
            c_type = f"Retake ({status})"
            c = all_courses[f]
            cr = c.get('credits') or 3
            plan_courses.append({
                "id": f,
                "name": c['course_name'],
                "type": c_type,
                "reason": "บังคับแก้ F (มีผลกับเกรด)" if status == 'F' else "บังคับแก้ W (ก่อนเรียนต่อ)",
                "difficulty": c.get('difficulty', 3),
                "credits": cr
            })
            total_credits += cr
        elif f: # If user input completely invalid course
            plan_courses.append({
                "id": f, 
                "name": "ไม่มีวิชานี้ในระบบ", 
                "type": "Not Found", 
                "reason": "รหัสผิด", 
                "difficulty": 0,
                "credits": 0
            })
            
    # B. Add Standard Courses for this term
    for b in base_plan:
        c_id = b['course_id']
        cr = b.get('credits') or 3
        
        # Skip if it is already manually re-added or failed
        if any(p['id'] == c_id for p in plan_courses):
            continue
            
        # Check if course is blocked by prerequisite that was failed
        if c_id in blocked_courses:
            blocking_info = blocked_courses[c_id]
            blocking_prereq = blocking_info['prereq_id']
            status = blocking_info['status']
            
            if status == 'W':
                # Strictly shifted if W
                plan_courses.append({
                    "id": c_id,
                    "name": b['course_name'],
                    "type": "Shifted",
                    "reason": f"ถูกเลื่อน (ติดตัวต่อ W: ต้องรอก่อน {blocking_prereq})",
                    "difficulty": b.get('difficulty', 3),
                    "credits": 0 # Dropped from this term
                })
                continue
            else:
                # Concurrent allowed if F
                plan_courses.append({
                    "id": c_id,
                    "name": b['course_name'],
                    "type": "Concurrent",
                    "reason": f"เรียนได้ แต่ต้องเรียนควบวิชาที่ติด F ({blocking_prereq}) ตารางอาจจะหนักไป",
                    "difficulty": b.get('difficulty', 3),
                    "credits": cr
                })
                total_credits += cr
                continue

        # Check total credit limits
        plan_courses.append({
            "id": c_id,
            "name": b['course_name'],
            "type": "Normal",
            "reason": "แผนการเรียนปกติ",
            "difficulty": b.get('difficulty', 3),
            "credits": cr
        })
        total_credits += cr
            
    # C. Generative AI (LLM): Excluded per user request, empty message
    coach_message = ""
    
    return jsonify({
        "plan": plan_courses, 
        "message": coach_message,
        "is_critical": is_critical,
        "chain_length": chain_length,
        "chain_paths": chain_paths
    })

@app.route('/api/graph', methods=['GET'])
def get_graph_data():
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        cursor.execute("""
            SELECT c.*, 
                   (SELECT p.year FROM curriculum_plan p WHERE p.course_id = c.course_id ORDER BY p.year ASC, p.semester ASC LIMIT 1) as plan_year,
                   (SELECT p.semester FROM curriculum_plan p WHERE p.course_id = c.course_id ORDER BY p.year ASC, p.semester ASC LIMIT 1) as plan_sem
            FROM courses c
        """)
        courses_data = cursor.fetchall()
        
        cursor.execute("SELECT * FROM prerequisites")
        prereqs_data = cursor.fetchall()
        conn.close()
        
        edge_courses = set()
        for row in prereqs_data:
            edge_courses.add(row["course_id"])
            edge_courses.add(row["prereq_id"])
        
        nodes = []
        for row in courses_data:
            if row["course_id"] not in edge_courses and row.get('difficulty', 3) < 4:
                continue 
                
            diff = row.get('difficulty')
            if diff is None: 
                diff = 3
                
            year = row.get('plan_year')
            sem = row.get('plan_sem')
            if year and sem:
                level = int((int(year) - 1) * 2 + int(sem))
            else:
                level = 10 # Unspecified placement defaults far right
                
            color = "#00a651" if diff < 5 else "#d32f2f"
            
            term_info = f"ปี {year} เทอม {sem}" if year and sem else "ไม่ประเมินชั้นปี"
            title_html = f"<div><b style='color:#333; font-size:1.1em;'>รหัสวิชา: {row['course_id']}</b><span class='badge bg-secondary ms-2'>{term_info}</span><br><span style='color:#555;'>ชื่อวิชา: {row['course_name']}</span><hr style='margin:8px 0; border:0; border-top:1px solid #ddd;'><small style='color:#777;'>ระดับความโหด (Difficulty): </small> <b style='color:{color};'>{diff}/5</b></div>"
            
            # extract clean name length
            short_name = row['course_name'].split(' ')[0]
            if len(short_name) > 20:
                short_name = short_name[:20] + "..."
                
            nodes.append({
                "id": row["course_id"], 
                "label": f"{row['course_id']}\\n{short_name}", 
                "title": title_html,
                "level": level,
                "color": {"background": color, "border": color},
                "font": {"color": "white"}
            })
            
        edges = [{"from": row["prereq_id"], "to": row["course_id"], "arrows": "to"} for row in prereqs_data]
        
        return jsonify({"nodes": nodes, "edges": edges})
    except Exception as e:
        print("Graph Fetch Error:", e)
        return jsonify({"nodes": [], "edges": []}), 500

if __name__ == '__main__':
    app.run(debug=True, port=5000)