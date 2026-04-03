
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
    cursor = conn.cursor(dictionary=True)
    cursor.execute("SELECT * FROM courses")
    rows = cursor.fetchall()
    print("Success! Fetched", len(rows), "courses")
    conn.close()
except Exception as e:
    print("Error:", e)

