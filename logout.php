<?php
session_start();
$_SESSION = array(); // Vide toutes les variables de session
session_destroy();   // Détruit la session sur le serveur

// Redirection immédiate vers la page d'accueil vitrine
header("Location: index.php");
exit();
?>