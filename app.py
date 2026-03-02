from flask import Flask, request, jsonify
from flask_cors import CORS
from google import genai  # ใช้ไลบรารีตัวใหม่ล่าสุด

app = Flask(__name__)
CORS(app)

# 1. API Key ของคุณ
GOOGLE_API_KEY = "AIzaSyCwKspiIFYPWhTcHfvaxm2FuHShhqVI7PM"
client = genai.Client(api_key=GOOGLE_API_KEY)  # เรียกใช้ Client แบบใหม่

@app.route('/api/chat', methods=['POST'])
def chat_with_ai():
    data = request.json
    user_message = data.get('message', '')

    # System Prompt: กำหนดบทบาทให้ AI
    prompt = f"""
    คุณคือ 'Rush Hour AI Coach' เป็นผู้ช่วยอัจฉริยะในระบบแนะนำวิถีการเรียนใหม่เพื่อลดโอกาสพ้นสภาพนิสิต ของมหาวิทยาลัยเกษตรศาสตร์ 
    พัฒนาโดยทีม Rush Hour คุณมีหน้าที่:
    1. ให้คำปรึกษาเรื่องการจัดตารางเรียน การแก้ปัญหาติด F/W หรือการกระจายความยากของวิชา (Load Balancing)
    2. พูดคุยให้กำลังใจ เป็นกันเอง ใช้ภาษาวัยรุ่น Gen Z ที่สุภาพและเข้าใจง่าย
    3. ตอบให้สั้น กระชับ ไม่เกิน 3-4 บรรทัด
    
    นิสิตพิมพ์มาว่า: "{user_message}"
    คำตอบของคุณ:
    """

    try:
        # ใช้โมเดล gemini-2.5-flash ผ่าน syntax ใหม่
        response = client.models.generate_content(
            model='gemini-2.5-flash',
            contents=prompt
        )
        return jsonify({"reply": response.text})
    except Exception as e:
        print(f"Error: {e}")
        return jsonify({"reply": "ระบบ AI ของผมกำลังพักประมวลผลแป๊บนึงครับ ลองถามใหม่ดูนะ 😅"})


# endpoint สำหรับสร้างแผนการเรียน
@app.route('/api/plan', methods=['POST'])
def generate_plan():
    data = request.json or {}
    failed_course = data.get('failed_course', '')
    
    plan_courses = []
    if failed_course:
        plan_courses.append(failed_course + " (เรียนซ้ำเพื่อแก้ F/W)")
    
    plan_courses.extend(["02001000 GenEd English (ดึงเกรด)", "02102000 GenEd Mind & Life (ลดความเครียด)"])

    message = "นี่คือแผนการเรียนที่ผมจัดให้แบบ Balance ที่สุดครับ: " + ", ".join(plan_courses)
    return jsonify({"plan": plan_courses, "message": message})


if __name__ == '__main__':
    app.run(debug=True, port=5000)