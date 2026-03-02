from flask import Flask, request, jsonify
from flask_cors import CORS
import google.generativeai as genai
import os

app = Flask(__name__)
CORS(app) # ยอมรับการเชื่อมต่อจากหน้าเว็บ

# 1. ใส่ API Key ของคุณตรงนี้
GOOGLE_API_KEY = "AIzaSyCwKspiIFYPWhTcHfvaxm2FuHShhqVI7PM"
genai.configure(api_key=GOOGLE_API_KEY)

# 2. เลือกโมเดล Gemini Flash เพราะตอบสนองไว เหมาะกับแชทบอท
model = genai.GenerativeModel('gemini-2.5-flash')

@app.route('/api/chat', methods=['POST'])
def chat_with_ai():
    data = request.json
    user_message = data.get('message', '')

    # 3. System Prompt: กำหนดบทบาทให้ AI เข้ากับ Theme "AI for Gen Z Lifestyle @KU"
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
        response = model.generate_content(prompt)
        return jsonify({"reply": response.text})
    except Exception as e:
        print(f"Error: {e}")
        return jsonify({"reply": "ระบบ AI ของผมกำลังพักประมวลผลแป๊บนึงครับ (เชื่อมต่อ API ไม่สำเร็จ) ลองถามใหม่ดูนะ 😅"})


# endpoint ใหม่สำหรับสร้างแผนการเรียนแบบง่าย ๆ
@app.route('/api/plan', methods=['POST'])
def generate_plan():
    data = request.json or {}
    failed_course = data.get('failed_course', '')
    # ตัวอย่าง heuristic: หากมีวิชาที่ F/W ให้นำมารวมในแผนและเพิ่ม GenEd เพื่อ Balance
    plan_courses = []
    if failed_course:
        plan_courses.append(failed_course + " (เรียนซ้ำ)")
    # เติมวิชา GenEd สมมติ
    plan_courses.extend(["02001000 GenEd English", "02102000 GenEd Mind & Life"])

    message = "ผมจัดตารางเบื้องต้นให้ตามนี้: " + ", ".join(plan_courses)
    return jsonify({"plan": plan_courses, "message": message})


if __name__ == '__main__':
    app.run(debug=True, port=5000)


    