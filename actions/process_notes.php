<?php
require_once('../db_config.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['notes'])) {
    $module_id = (int)$_POST['module_id'];

    foreach ($_POST['notes'] as $student_id => $note_val) {
        $student_id = (int)$student_id;
        
        if ($note_val === "") {
            // Optional: If you want to delete a note if the field is cleared
            // $conn->query("DELETE FROM notes WHERE etudiant = $student_id AND module = $module_id");
            continue;
        }

        $note = floatval($note_val);

        // This works because of the UNIQUE KEY (etudiant, module)
        $sql = "INSERT INTO notes (etudiant, module, note) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE note = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iidd", $student_id, $module_id, $note, $note);
        $stmt->execute();
    }

    header("Location: ../dashboard_teacher.php?page=notes&msg=saved&section=" . $_POST['section_id'] . "&module_id=" . $module_id);
}