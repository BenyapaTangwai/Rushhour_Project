<?php
include 'db.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS student_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(15) NOT NULL,
        failed_course VARCHAR(15) NOT NULL,
        grade VARCHAR(5) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS courses (
        course_id VARCHAR(15) PRIMARY KEY,
        course_name VARCHAR(100) NOT NULL,
        credits INT DEFAULT 3,
        difficulty INT DEFAULT 3
    )",
    "CREATE TABLE IF NOT EXISTS prerequisites (
        course_id VARCHAR(15) NOT NULL,
        prereq_id VARCHAR(15) NOT NULL,
        PRIMARY KEY(course_id, prereq_id)
    )",
    "CREATE TABLE IF NOT EXISTS curriculum_plan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        year INT NOT NULL,
        semester INT NOT NULL,
        course_id VARCHAR(15) NOT NULL,
        UNIQUE KEY(year, semester, course_id)
    )"
];

$success = true;
foreach ($queries as $sql) {
    if (!mysqli_query($conn, $sql)) {
        echo "<h1>❌ สร้างตารางล้มเหลว: " . mysqli_error($conn) . "</h1>";
        $success = false;
        break;
    }
}

if ($success) {
    echo "<h1>🎉 สร้างโครงสร้างตารางสำเร็จแล้ว!</h1>";
    
    // Insert Mock Data
    $mock_courses = [
        "('01417167', 'Engineering Mathematics I', 3, 5)",
        "('01417168', 'Engineering Mathematics II', 3, 5)",
        "('01418112', 'Fundamental Programming Concepts', 3, 4)",
        "('01418113', 'Computer Programming', 3, 4)",
        "('01418211', 'Software Construction', 3, 4)",
        "('01418221', 'Fundamentals of Database Systems', 3, 4)",
        "('01418231', 'Data Structures', 3, 5)",
        "('01418232', 'Algorithm Design and Analysis', 3, 5)",
        "('02001000', 'GenEd English', 3, 1)",
        "('02102000', 'GenEd Mind & Life', 3, 1)"
    ];
    // UPSERT (Insert Ignore)
    mysqli_query($conn, "INSERT IGNORE INTO courses (course_id, course_name, credits, difficulty) VALUES " . implode(",", $mock_courses));

    $mock_prereqs = [
        "('01417168', '01417167')",
        "('01418113', '01418112')",
        "('01418211', '01418113')",
        "('01418221', '01418113')",
        "('01418231', '01418113')",
        "('01418232', '01418231')",
        "('01418232', '01417167')"
    ];
    mysqli_query($conn, "INSERT IGNORE INTO prerequisites (course_id, prereq_id) VALUES " . implode(",", $mock_prereqs));

    $mock_plans = [
        "(1, 1, '01417167')",
        "(1, 1, '01418112')",
        "(1, 2, '01417168')",
        "(1, 2, '01418113')",
        "(2, 1, '01418211')",
        "(2, 1, '01418221')",
        "(2, 1, '01418231')",
        "(2, 2, '01418232')",
        "(2, 2, '02001000')",
        "(2, 2, '02102000')"
    ];
    mysqli_query($conn, "INSERT IGNORE INTO curriculum_plan (year, semester, course_id) VALUES " . implode(",", $mock_plans));

    echo "<h3>✅ เพิ่มข้อมูลรายวิชาและเงื่อนไขหลักสูตร และแผนการเรียนเทอมต่างๆสำเร็จ!</h3>";
}
?>