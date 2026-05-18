<?php
session_start();
header('Content-Type: application/json');

// Inclusion sécurisée de la base de données
require_once 'db.php';

// Sécurité : Seul l'admin connecté peut supprimer
if (!isset($_SESSION['admin_connecte'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé. Veuillez vous connecter.']);
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // 1. Récupération du nom des images pour pouvoir supprimer les fichiers réels sur le serveur
    // Image principale
    $stmt_img = $conn->prepare("SELECT image FROM voitures WHERE id = ?");
    $stmt_img->bind_param("i", $id);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result()->fetch_assoc();
    $stmt_img->close();

    // Images secondaires de la galerie
    $stmt_gal = $conn->prepare("SELECT chemin_image FROM images_voitures WHERE voiture_id = ?");
    $stmt_gal->bind_param("i", $id);
    $stmt_gal->execute();
    $res_gal = $stmt_gal->get_result();
    
    // 2. Suppression de la ligne du véhicule dans la BDD (Le "ON DELETE CASCADE" configuré à l'étape 1 va vider automatiquement la table images_voitures, favoris et panier liés à cet ID !)
    $stmt_del = $conn->prepare("DELETE FROM voitures WHERE id = ?");
    $stmt_del->bind_param("i", $id);
    
    if ($stmt_del->execute()) {
        // 3. Si la suppression en BDD a réussi, on nettoie physiquement le dossier "uploads/" pour économiser de l'espace disque
        if ($res_img && !empty($res_img['image']) && file_exists("uploads/" . $res_img['image'])) {
            unlink("uploads/" . $res_img['image']);
        }
        while ($row_gal = $res_gal->fetch_assoc()) {
            if (!empty($row_gal['chemin_image']) && file_exists("uploads/" . $row_gal['chemin_image'])) {
                unlink("uploads/" . $row_gal['chemin_image']);
            }
        }
        
        echo json_encode(['success' => true, 'id' => $id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression SQL : ' . $conn->error]);
    }
    
    $stmt_del->close();
    $res_gal->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Identifiant du véhicule manquant.']);
}