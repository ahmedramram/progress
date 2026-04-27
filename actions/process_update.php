<?php
require_once('../db_config.php');

$target = $_GET['target'];
$id = (int)$_GET['id'];

if ($target == 'etudiant') {
    $sql = "UPDATE etudiants SET nom=?, prenom=?, matricule=?, password=?, specialite=?, section=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssiii", $_POST['nom'], $_POST['prenom'], $_POST['matricule'], $_POST['password'], $_POST['specialite'], $_POST['section'], $id);
} 
elseif ($target == 'enseignant') {
    $sql = "UPDATE enseignants SET nom=?, prenom=?, email=?, password=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $_POST['nom'], $_POST['prenom'], $_POST['email'], $_POST['password'], $id);
}
elseif ($target == 'module') {
    $sql = "UPDATE modules SET module=?, coef=?, specialite=?, niveau=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siisi", $_POST['module'], $_POST['coef'], $_POST['specialite'], $_POST['niveau'], $id);
    }
elseif ($target == 'affectation') {
    $sql = "UPDATE enseignants_sections SET enseignant=?, specialite=?, section=?, module=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiii", $_POST['enseignant'], $_POST['specialite'], $_POST['section'], $_POST['module'], $id);
}
$stmt->execute();
header("Location: ../dashboard_admin.php?page=" . $target . "s&msg=updated");