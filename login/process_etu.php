<?php

session_start();

require_once('../db_config.php');



if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $matricule = $_POST['matricule'];

    $password = $_POST['password'];



    $stmt = $conn->prepare("SELECT id, nom, prenom, matricule, password FROM etudiants WHERE matricule = ?");

    $stmt->bind_param("s", $matricule);

    $stmt->execute();

    $result = $stmt->get_result();



    if ($user = $result->fetch_assoc()) {

        if ($password === $user['password']) {

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['nom']       = $user['nom'];
            $_SESSION['prenom']    = $user['prenom'];
            $_SESSION['matricule'] = $user['matricule'];
            $_SESSION['niveau']    = $user['niveau'];



            header("Location: ../dashboard_etu.php");

            exit();

        }

    }

    // 3. If either the user doesn't exist OR password fails
    echo "<script>alert('Matricule ou mot de passe incorrect'); window.location.href='../login/etu.php';</script>";
}
?>