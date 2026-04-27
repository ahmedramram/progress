<?php
require_once('../db_config.php');

if(!isset($_GET['target'])) die("No target specified.");
$target = $_GET['target'];

try {
    if ($target == 'etudiant') {
        // Schema: matricule, password, nom, prenom, specialite, section
        $sql = "INSERT INTO etudiants (matricule, password, nom, prenom, specialite, section) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) die("Prep failed: " . $conn->error);

        $matricule  = $_POST['matricule'];
        // Using raw password from the form (not hashed)
        $password   = $_POST['password']; 
        $nom        = $_POST['nom'];
        $prenom     = $_POST['prenom'];
        $specialite = (int)$_POST['specialite'];
        $section    = (int)$_POST['section'];

        $stmt->bind_param("ssssii", $matricule, $password, $nom, $prenom, $specialite, $section);
    } 
    elseif ($target == 'enseignant') {
        $sql = "INSERT INTO enseignants (email, password, role, nom, prenom) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) die("Prep failed: " . $conn->error);

        $email    = $_POST['email'];
        // Using raw password from the form (not hashed)
        $pass     = $_POST['password']; 
        $role     = 3;
        $nom      = $_POST['nom'];
        $prenom   = $_POST['prenom'];

        $stmt->bind_param("ssiss", $email, $pass, $role, $nom, $prenom);
    } 
    elseif ($target == 'module') {
        $sql = "INSERT INTO modules (module, coef, specialite, niveau) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) die("Prep failed: " . $conn->error);

        $module   = $_POST['module'];
        $coef      = (int)$_POST['coef'];
        $specialite = (int)$_POST['specialite'];
        $niveau     = $_POST['niveau'];

        $stmt->bind_param("siis", $module, $coef, $specialite, $niveau);
    }
    elseif ($target == 'affectation') {
        $sql = "INSERT INTO enseignants_sections (enseignant, specialite, section, module) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        $e_id = (int)$_POST['enseignant'];
        $sp_id = (int)$_POST['specialite'];
        $s_id = (int)$_POST['section'];
        $m_id = (int)$_POST['module'];

        $stmt->bind_param("iiii", $e_id, $sp_id, $s_id, $m_id);
    }

    if ($stmt->execute()) {
        // Updated redirect to match your filename dashboad_admin.php
        header("Location: ../dashboard_admin.php?page=" . $target . "s&msg=success");
        exit();
    } else {
        die("Execution failed: " . $stmt->error);
    }

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}