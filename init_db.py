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
    cursor.execute("""
    CREATE TABLE IF NOT EXISTS curriculum_plan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        year INT NOT NULL,
        semester INT NOT NULL,
        course_id VARCHAR(15) NOT NULL,
        UNIQUE KEY(year, semester, course_id)
    )
    """)
    
    mock_plans = [
        (1, 1, '01417167'), (1, 1, '01418112'), (1, 2, '01417168'), (1, 2, '01418113'),
        (2, 1, '01418211'), (2, 1, '01418221'), (2, 1, '01418231'), (2, 2, '01418232'),
        (2, 2, '02001000'), (2, 2, '02102000')
    ]
    cursor.executemany("INSERT IGNORE INTO curriculum_plan (year, semester, course_id) VALUES (%s, %s, %s)", mock_plans)
    
    conn.commit()
    print("Database `curriculum_plan` created and updated successfully")
    conn.close()
except Exception as e:
    print(e)
