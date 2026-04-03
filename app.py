from flask import Flask, request, jsonify
from flask_cors import CORS
from google import genai
import mysql.connector
import networkx as nx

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

def analyze_critical_path(failed_course):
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
        longest_chain = 0
        chain_courses = []
        
        if failed_course in G:
            # Find all simple paths to leaf nodes (courses that don't unlock anything else)
            leaves = [node for node in G.nodes if G.out_degree(node) == 0]
            for leaf in leaves:
                if nx.has_path(G, failed_course, leaf):
                    paths = list(nx.all_simple_paths(G, failed_course, leaf))
                    for p in paths:
                        if len(p) > longest_chain:
                            longest_chain = len(p)
                            chain_courses = p
                            
            # We define Critical Path if there are >= 2 courses unlocked in sequence
            if longest_chain >= 2: 
                is_critical = True
                
        return is_critical, longest_chain, chain_courses, courses
    
    except Exception as e:
        print("DB Analyze Error:", e)
        return False, 0, [], {}

def generate_heuristic_plan(failed_course, is_critical, chain_courses, all_courses):
    plan_courses = []
    
    # Constraint 1: Must retake the failed course
    if failed_course in all_courses:
        name = all_courses[failed_course]['course_name']
        plan_courses.append({
            "id": failed_course, 
            "name": name, 
            "type": "Retake", 
            "reason": "วิชาบังคับที่ตก (ต้องแก้)", 
            "difficulty": all_courses[failed_course].get('difficulty', 3)
        })
    else:
        plan_courses.append({
            "id": failed_course, 
            "name": "Unknown Course", 
            "type": "Retake", 
            "reason": "วิชาบังคับที่ตก (ต้องแก้)", 
            "difficulty": 3
        })
        
    # Heuristic Load Balancing
    # Target difficulty per term shouldn't exceed ~10
    current_difficulty = plan_courses[0]['difficulty']
    
    # Mix with easy GenEd to pull up GPA
    geneds = ["02001000", "02102000"]
    for g in geneds:
        if current_difficulty <= 8 and g in all_courses:
            plan_courses.append({
                "id": g, 
                "name": all_courses[g]['course_name'], 
                "type": "GenEd", 
                "reason": "ผสมวิชาดึงเกรด/ลดภาระสมอง",
                "difficulty": all_courses[g].get('difficulty', 1)
            })
            current_difficulty += all_courses[g].get('difficulty', 1)
            
    return plan_courses

@app.route('/api/chat', methods=['POST'])
def chat_with_ai():
    data = request.json
    user_message = data.get('message', '')
    
    prompt = f"""
    คุณคือ 'StudyPath AI Coach' เป็นผู้ช่วยอัจฉริยะในระบบแนะนำวิถีการเรียนใหม่เพื่อลดโอกาสพ้นสภาพนิสิต ของมหาวิทยาลัยเกษตรศาสตร์ 
    คุณมีหน้าที่ให้คำปรึกษาเรื่องการจัดตารางเรียน การแก้ปัญหาติด F/W หรือการกระจายความยากของวิชา (Load Balancing) 
    พูดคุยให้กำลังใจ เป็นกันเอง ใช้ภาษาวัยรุ่น Gen Z สุภาพ ไม่เกิน 3-4 บรรทัด
    
    นิสิตพิมพ์มาว่า: "{user_message}"
    คำตอบของคุณ:
    """

    try:
        response = client.models.generate_content(
            model='gemini-2.5-flash',
            contents=prompt
        )
        return jsonify({"reply": response.text})
    except Exception as e:
        return jsonify({"reply": "ระบบ AI ของผมกำลังพักประมวลผลแป๊บนึงครับ ลองถามใหม่ดูนะ 😅"})


@app.route('/api/plan', methods=['POST'])
def generate_plan():
    data = request.json or {}
    failed_course = data.get('failed_course', '01418113') # Default for testing
    
    # 1. Symbolic AI: Build Graph and find Critical Path
    is_critical, chain_length, chain_courses, all_courses = analyze_critical_path(failed_course)
    
    # 2. CSP / Heuristic: Generate balanced plan
    plan_courses = generate_heuristic_plan(failed_course, is_critical, chain_courses, all_courses)
    
    # 3. Generative AI (LLM): Explain the plan
    system_context = f"นักศึกษาติด F วิชารหัส {failed_course}. "
    if is_critical:
        system_context += f"วิชานี้เป็น 'สายวิชาวิกฤต (Critical Path)' มีวิชาที่เป็นตัวต่ออีกคือ {chain_courses}. "
    else:
        system_context += "วิชานี้ไม่ใช่สายวิกฤต ไม่กระทบการจบช้ามากนัก. "
        
    system_context += "ระบบจัดผลออมามีวิชาให้เรียนแก้ตัว ควบกับ GenEd เพื่อดึงเกรด. จงอธิบายแผนนี้สั้นๆ เป็นโค้ชให้กำลังใจแก่นักศึกษา (ใช้ข้อความไม่เกิน 3-4 บรรทัด)"
    
    try:
        coach_response = client.models.generate_content(
            model='gemini-2.5-flash',
            contents=system_context
        )
        coach_message = coach_response.text
    except:
        coach_message = "เกิดหลุมอากาศในการปั่น AI Coach ครับ แต่แผนการเรียนใหม่ของคุณถูกจัดเตรียมไว้แล้ว โชคดีกับการลงทะเบียน!"
    
    return jsonify({
        "plan": plan_courses, 
        "message": coach_message,
        "is_critical": is_critical,
        "chain_length": chain_length,
        "chain_courses": chain_courses
    })

@app.route('/api/graph', methods=['GET'])
def get_graph_data():
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        cursor.execute("SELECT * FROM courses")
        courses_data = cursor.fetchall()
        
        cursor.execute("SELECT * FROM prerequisites")
        prereqs_data = cursor.fetchall()
        conn.close()
        
        # Get all course IDs that appear in edges
        edge_courses = set()
        for row in prereqs_data:
            edge_courses.add(row["course_id"])
            edge_courses.add(row["prereq_id"])
        
        # Or if we want to show only mock data, since all mock edges use real IDs.
        # It's safest to only show courses that are in edge_courses OR are difficulty >= 4
        # to prevent 40+ isolated nodes from ruining the layout.
        
        nodes = []
        for row in courses_data:
            if row["course_id"] not in edge_courses and row.get('difficulty', 3) < 4:
                continue # Skip boring isolated courses
                
            # Safely get difficulty (defaults to 3 if column is missing or null in old DB)
            diff = row.get('difficulty')
            if diff is None: 
                diff = 3
                
            # Color logic based on difficulty
            color = "#00a651" if diff < 5 else "#d32f2f"
            
            # Rich HTML tooltip
            title_html = f"<div><b style='color:#333; font-size:1.1em;'>รหัสวิชา: {row['course_id']}</b><br><span style='color:#555;'>ชื่อวิชา: {row['course_name']}</span><hr style='margin:8px 0; border:0; border-top:1px solid #ddd;'><small style='color:#777;'>ระดับความโหด (Difficulty): </small> <b style='color:{color};'>{diff}/5</b></div>"
            
            nodes.append({
                "id": row["course_id"], 
                "label": f"{row['course_id']}\n{row['course_name']}", 
                "title": title_html,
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