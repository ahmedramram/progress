<?php
session_start();
require_once('../db_config.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    // 1. Check Teachers (Enseignants)
    $stmt = $conn->prepare("SELECT id, email, password, role FROM enseignants WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {

    if ($password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['type']    = 'enseignant';
            $_SESSION['nom']     = $user['nom'];
            $_SESSION['prenom']  = $user['prenom']; 

            header("Location: ../dashboard_teacher.php");
            exit();
        }
    }

    // 2. Check Administrators
    $stmt = $conn->prepare("SELECT id, email, password, role FROM administrateurs WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // DIRECT COMPARISON (No Hashing)
        if ($password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['type']    = 'admin';

            header("Location: ../dashboard_admin.php");
            exit();
        }
    }

    echo "<script>alert('Identifiants incorrects'); window.location.href='stafe.php';</script>";
}
?>