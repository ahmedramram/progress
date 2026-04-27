<?php
// 1. Enable error reporting to see exactly what is wrong
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once('../db_config.php');

// 2. Validate inputs
$target = $_GET['target'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$tables = [
    'etudiant'    => 'etudiants',
    'enseignant'  => 'enseignants',
    'module'      => 'modules',
    'affectation' => 'enseignants_sections'
];

if (isset($tables[$target]) && $id > 0) {
    $table = $tables[$target];
    
    // 3. Use a prepared statement (assumes $conn is a mysqli object)
    $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: ../dashboard_admin.php?page=" . $target . "s&msg=deleted");
        exit();
    } else {
        echo "Database Error: " . $stmt->error;
    }
} else {
    echo "Invalid target or ID.";
}