<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

// Si l'utilisateur n'est pas connecté, on renvoie une demande de redirection
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'redirect' => 'login.php']);
    exit();
}

$user_id = intval($_SESSION['user_id']);
$action = $_POST['action'] ?? '';
$voiture_id = intval($_POST['voiture_id'] ?? 0);

if ($voiture_id <= 0 || !in_array($action, ['toggle_favori', 'toggle_panier'])) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit();
}

if ($action === 'toggle_favori') {
    // Vérifier si déjà en favori
    $stmt = $conn->prepare("SELECT id FROM favoris WHERE user_id = ? AND voiture_id = ?");
    $stmt->bind_param("ii", $user_id, $voiture_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Déjà en favori -> On le retire
        $stmt_del = $conn->prepare("DELETE FROM favoris WHERE user_id = ? AND voiture_id = ?");
        $stmt_del->bind_param("ii", $user_id, $voiture_id);
        $stmt_del->execute();
        $status = 'removed';
    } else {
        // Pas encore en favori -> On l'ajoute
        $stmt_ins = $conn->prepare("INSERT INTO favoris (user_id, voiture_id) VALUES (?, ?)");
        $stmt_ins->bind_param("ii", $user_id, $voiture_id);
        $stmt_ins->execute();
        $status = 'added';
    }
    
    // Récupérer le nouveau total de favoris pour mettre à jour le compteur du header
    $res_count = $conn->query("SELECT COUNT(*) FROM favoris WHERE user_id = $user_id")->fetch_row()[0];
    echo json_encode(['success' => true, 'status' => $status, 'count' => $res_count]);
    exit();
}

if ($action === 'toggle_panier') {
    // Même logique pour le panier
    $stmt = $conn->prepare("SELECT id FROM panier WHERE user_id = ? AND voiture_id = ?");
    $stmt->bind_param("ii", $user_id, $voiture_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt_del = $conn->prepare("DELETE FROM panier WHERE user_id = ? AND voiture_id = ?");
        $stmt_del->bind_param("ii", $user_id, $voiture_id);
        $stmt_del->execute();
        $status = 'removed';
    } else {
        $stmt_ins = $conn->prepare("INSERT INTO panier (user_id, voiture_id) VALUES (?, ?)");
        $stmt_ins->bind_param("ii", $user_id, $voiture_id);
        $stmt_ins->execute();
        $status = 'added';
    }
    
    $res_count = $conn->query("SELECT COUNT(*) FROM panier WHERE user_id = $user_id")->fetch_row()[0];
    echo json_encode(['success' => true, 'status' => $status, 'count' => $res_count]);
    exit();
}