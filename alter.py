import mysql.connector

try:
    conn = mysql.connector.connect(
        host="rushhour-db-rushhour1234.j.aivencloud.com",
        user="avnadmin",
        password="AVNS_UVbgvb_xiQ6NILZfPgJ",
        database="defaultdb",
        port=22554,
        ssl_disabled=False
    )
    cursor = conn.cursor()
    cursor.execute("ALTER TABLE student_records MODIFY failed_course VARCHAR(1000)")
    conn.commit()
    print("Database updated successfully.")
    conn.close()
except Exception as e:
    print("Error:", e)
