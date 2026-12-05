<?php
// api/get_timetable.php
require_once __DIR__ . '/config.php';
requireLogin();

$class = $_SESSION['student_class'];

$stmt = $pdo->prepare("SELECT exam_date, exam_day, exam_time, subject, venue 
                       FROM exam_timetable 
                       WHERE class_name = ? 
                       ORDER BY exam_date");
$stmt->execute([$class]);
$timetable = $stmt->fetchAll();

sendJson(['success' => true, 'timetable' => $timetable]);
?>