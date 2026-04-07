<?php
include 'db.php';
$res = mysqli_query($conn, "SELECT course_id, course_name FROM courses LIMIT 20;");
while($r = mysqli_fetch_assoc($res)){
    echo $r['course_id'] . " => " . $r['course_name'] . "\n";
}
?>
