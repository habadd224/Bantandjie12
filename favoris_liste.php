<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupération des voitures mises en favoris par l'utilisateur
$sql = "SELECT v.* FROM voitures v INNER JOIN favoris f ON v.id = f.voiture_id WHERE f.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$resultat = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BANTANDJÉ AUTO | Mes Favoris</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-light: #f4f6f9;
            --bg-card: #ffffff;
            --text-main: #1a1a24;
            --red-neon: #ff001e;
            --border-color: #e2e8f0;
            --text-muted: #64748b;
        }
        body { background: var(--bg-light); color: var(--text-main); font-family: 'Montserrat', sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; border: 1px solid var(--border-color); border-radius: 8px; padding: 25px; }
        h2 { font-weight: 900; text-transform: uppercase; font-size: 18px; margin-top: 0; border-left: 4px solid var(--red-neon); padding-left: 10px; }
        
        .fav-item { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding: 15px 0; gap: 15px; }
        .fav-item:last-child { border-bottom: none; }
        .car-preview { font-weight: 700; text-transform: uppercase; font-size: 14px; }
        .car-price { font-family: monospace; font-weight: 900; color: var(--red-neon); }
        
        .btn-view { background: var(--text-main); color: #fff; text-decoration: none; padding: 8px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; border-radius: 4px; }
        .btn-view:hover { background: var(--red-neon); }
        .back-home { display: inline-block; margin-top: 20px; color: var(--text-muted); text-decoration: none; font-size: 12px; font-weight: 700; text-transform: uppercase; }
    </style>
</head>
<body>

    <div class="container">
        <h2>❤️ Ma Liste de Favoris</h2>
        
        <?php if ($resultat && $resultat->num_rows > 0): ?>
            <?php while($row = $resultat->fetch_assoc()): ?>
                <div class="fav-item">
                    <div>
                        <div class="car-preview"><?php echo htmlspecialchars($row['marque'] . ' ' . $row['modele']); ?></div>
                        <div class="car-price"><?php echo number_format($row['prix'], 0, ',', ' '); ?> GNF</div>
                    </div>
                    <a href="detail.php?id=<?php echo $row['id']; ?>" class="btn-view">Voir la fiche</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color: var(--text-muted); font-size: 13px; margin: 20px 0;">Vous n'avez aucun véhicule favori pour le moment.</p>
        <?php endif; ?>
        
        <a href="index.php" class="back-home">← Retour à l'accueil</a>
    </div>

</body>
</html>