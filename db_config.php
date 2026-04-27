<?php
$conn = mysqli_connect("localhost", "root", "", "progress"); 

if (!$conn) {
    die("Liaison échouée : " . mysqli_connect_error());
}
?>