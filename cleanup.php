<?php
include 'db.php';
$stmt = $conn->prepare("DELETE FROM curriculum_plan WHERE course_id NOT IN (SELECT course_id FROM courses)");
$stmt->execute();
echo "Cleaned up orphaned curriculum plans.";
?>
