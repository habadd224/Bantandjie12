<?php
// Empêcher l'accès direct à ce fichier pour des raisons de sécurité
if (basename($_SERVER['PHP_SELF']) == 'db.php') {
    header("Location: index.php");
    exit();
}

$host = "localhost";
$user = "root";
$password = "";
$dbname = "btd"; // Ta vraie base de données

$conn = new mysqli($host, $user, $password, $dbname);

// Forcer l'encodage en UTF-8 pour éviter les problèmes d'accents (ex: validée)
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Échec critique de la connexion à la base de données : " . $conn->connect_error);
}
?>