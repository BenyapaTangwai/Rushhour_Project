from google import genai

# 1. ใส่กุญแจ API ของคุณตรงนี้ (อย่าลบเครื่องหมาย " " นะครับ)
API_KEY = "AIzaSyCwKspiIFYPWhTcHfvaxm2FuHShhqVI7PM"
client = genai.Client(api_key=API_KEY)

try:
    response = client.models.generate_content(
        model='gemini-2.5-flash',
        contents="สวัสดี นี่คือการทดสอบระบบ AI Coach"
    )
    print("\n✅ สำเร็จ!! AI ตอบกลับมาว่า:", response.text)
except Exception as e:
    print("\n❌ ยังพังอยู่! Error แจ้งว่า:", e)