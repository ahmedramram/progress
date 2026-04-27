<?php
require_once('../db_config.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tds'])) {
    $module_id = (int)$_POST['module_id'];
    $section_id = (int)$_POST['section_id'];

    foreach ($_POST['tds'] as $student_id => $td_val) {
        if ($td_val === "") continue;

        $student_id = (int)$student_id;
        $td_score = floatval($td_val);

        // Assure-toi que la colonne s'appelle 'td' ou 'note_td' dans ta base
        $sql = "INSERT INTO tds (etudiant, module, td) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE td = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iidd", $student_id, $module_id, $td_score, $td_score);
        $stmt->execute();
    }
    header("Location: ../dashboard_teacher.php?page=notes&msg=saved&section=$section_id&module_id=$module_id");
}