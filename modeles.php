<?php
// INITIALISATION DE LA SESSION
session_start();
require_once 'db.php'; 

$user_id = $_SESSION['user_id'] ?? null;
$nb_favoris = 0;
$nb_panier = 0;

if ($user_id) {
    $stmt_fav = $conn->prepare("SELECT COUNT(*) FROM favoris WHERE user_id = ?");
    if ($stmt_fav) {
        $stmt_fav->bind_param("i", $user_id);
        $stmt_fav->execute();
        $stmt_fav->bind_result($nb_favoris);
        $stmt_fav->fetch();
        $stmt_fav->close();
    }
    $stmt_pan = $conn->prepare("SELECT COUNT(*) FROM panier WHERE user_id = ?");
    if ($stmt_pan) {
        $stmt_pan->bind_param("i", $user_id);
        $stmt_pan->execute();
        $stmt_pan->bind_result($nb_panier);
        $stmt_pan->fetch();
        $stmt_pan->close();
    }
}

$marque_filter = isset($_GET['marque']) ? trim($_GET['marque']) : '';

// Requête adaptée STRICTEMENT aux colonnes visibles sur ta capture phpMyAdmin
$sql = "SELECT id, marque, modele, prix, image, carburant FROM voitures WHERE (statut = 'validée' OR statut = 'en attente')";

if (!empty($marque_filter)) {
    $sql .= " AND marque = ?";
}
$sql .= " ORDER BY id DESC";

$stmt_catalog = $conn->prepare($sql);
if (!empty($marque_filter)) {
    $stmt_catalog->bind_param("s", $marque_filter);
}
$stmt_catalog->execute();
$resultat_catalogue = $stmt_catalog->get_result();
// Récupérer les IDs en favoris et au panier pour l'utilisateur connecté
$user_favoris_ids = [];
$user_panier_ids = [];
if ($user_id) {
    $sf = $conn->prepare("SELECT voiture_id FROM favoris WHERE user_id = ?");
    if ($sf) { $sf->bind_param("i", $user_id); $sf->execute(); $rf = $sf->get_result(); while($r = $rf->fetch_assoc()){ $user_favoris_ids[] = (int)$r['voiture_id']; } $sf->close(); }
    $sp = $conn->prepare("SELECT voiture_id FROM panier WHERE user_id = ?");
    if ($sp) { $sp->bind_param("i", $user_id); $sp->execute(); $rp = $sp->get_result(); while($r = $rp->fetch_assoc()){ $user_panier_ids[] = (int)$r['voiture_id']; } $sp->close(); }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>BANTANDJÉ AUTO | Notre Catalogue</title>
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
        * { box-sizing: border-box; }
        body { background-color: var(--bg-light); color: var(--text-main); font-family: 'Montserrat', sans-serif; margin: 0; padding: 0; }
        header { background: #ffffff; border-bottom: 2px solid var(--red-neon); padding: 12px 4%; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04); }
        .brand-block { display: flex; flex-direction: column; }
        .logo-box { border: 2px solid var(--text-main); padding: 4px 10px; border-radius: 4px; font-weight: 900; font-size: 17px; letter-spacing: 1px; text-transform: uppercase; cursor: pointer; }
        .logo-box span { color: var(--red-neon); }
        .phone-sub { font-size: 10px; color: var(--text-muted); margin-top: 3px; font-family: monospace; font-weight: 600; }
        .header-icons { display: flex; align-items: center; gap: 15px; }
        .icon-link { color: var(--text-main); text-decoration: none; position: relative; font-size: 16px; }
        .badge-count { position: absolute; top: -5px; right: -8px; background: var(--red-neon); color: #ffffff; font-size: 9px; font-weight: bold; border-radius: 50%; width: 15px; height: 15px; display: flex; align-items: center; justify-content: center; }
        .page-header { max-width: 1200px; margin: 30px auto 10px auto; padding: 0 20px; }
        .page-title { font-size: 20px; font-weight: 900; text-transform: uppercase; display: flex; align-items: center; gap: 10px; }
        .page-title::before { content: ''; display: inline-block; width: 6px; height: 18px; background: var(--red-neon); }
        .catalog-container { max-width: 1200px; margin: 20px auto 60px auto; padding: 0 15px; }
        .catalog-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .car-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; display: flex; flex-direction: column; }
        .image-box { position: relative; width: 100%; height: 200px; background: #e2e8f0; }
        .car-img { width: 100%; height: 100%; object-fit: cover; }
        .btn-contact-floating { position: absolute; top: 12px; right: 12px; background: var(--red-neon); color: #ffffff; text-decoration: none; padding: 5px 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; border-radius: 3px; }
        .car-info { padding: 15px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .car-name { font-size: 17px; font-weight: 900; margin: 0 0 12px 0; text-transform: uppercase; color: var(--text-main); }
        .tech-sheet { background: #f8fafc; border: 1px solid var(--border-color); border-radius: 6px; padding: 10px; margin-bottom: 15px; }
        .tech-line { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--text-muted); margin-bottom: 6px; }
        .tech-line strong { color: var(--text-main); }
        .card-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-color); padding-top: 12px; gap: 10px; flex-wrap: wrap; }
        .card-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .price-box { display: flex; flex-direction: column; }
        .price-label { font-size: 9px; color: var(--text-muted); text-transform: uppercase; }
        .price-amount { font-size: 16px; font-weight: 900; color: var(--text-main); font-family: monospace; }
        .btn-action-secondary { background: #ffffff; color: var(--text-main); border: 1px solid var(--border-color); padding: 8px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; cursor: pointer; transition: background-color 0.2s ease, transform 0.2s ease; }
        .btn-action-secondary:hover { background: #f4f6f9; transform: translateY(-1px); }
        .btn-action-buy { background: var(--text-main); color: #ffffff; border: none; padding: 8px 18px; text-decoration: none; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .btn-action-buy:hover { background: var(--red-neon); }
        footer { background: #ffffff; border-top: 1px solid var(--border-color); padding: 25px 5%; text-align: center; color: var(--text-muted); font-size: 12px; font-weight: bold; }
        @media (max-width: 768px) { .catalog-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <header>
        <div class="brand-block">
            <div class="logo-box" onclick="window.location.href='index.php'">BANTANDJÉ <span>AUTO</span></div>
            <div class="phone-sub">+224 611 90 03 37</div>
        </div>
        <div class="header-icons">
            <a href="<?php echo $user_id ? 'favoris_liste.php' : 'login.php'; ?>" class="icon-link">❤️ <span class="badge-count-favoris"><?php echo $nb_favoris; ?></span></a>
            <a href="<?php echo $user_id ? 'panier_liste.php' : 'login.php'; ?>" class="icon-link">🛒 <span class="badge-count-panier"><?php echo $nb_panier; ?></span></a>
        </div>
    </header>

    <div class="page-header">
        <div class="page-title">Notre stock disponible</div>
    </div>

    <main class="catalog-container">
        <div class="catalog-grid">
            <?php if ($resultat_catalogue && $resultat_catalogue->num_rows > 0): ?>
                <?php while($car = $resultat_catalogue->fetch_assoc()): ?>
                    <div class="car-card">
                        <div class="image-box">
                            <?php $src = !empty($car['image']) ? 'uploads/' . htmlspecialchars($car['image']) : 'uploads/default.jpg'; ?>
                            <img src="<?php echo $src; ?>" class="car-img" alt="Auto">
                            <a href="contact.php" class="btn-contact-floating">Contacter</a>
                        </div>
                        <div class="car-info">
                            <h3 class="car-name"><?php echo htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?></h3>
                            
                            <div class="tech-sheet">
                                <div class="tech-line">
                                    ⛽ Énergie : <strong><?php echo htmlspecialchars($car['carburant'] ?? 'Essence'); ?></strong>
                                </div>
                                <div class="tech-line">
                                    ⚙️ État : <strong>Garantie Inspectée</strong>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div class="price-box">
                                    <span class="price-label">Prix</span>
                                    <div class="price-amount"><?php echo number_format($car['prix'], 0, ',', ' '); ?> GNF</div>
                                </div>
                                <div class="card-actions">
                                    <?php $isFav = in_array((int)$car['id'], $user_favoris_ids); ?>
                                    <?php $isInCart = in_array((int)$car['id'], $user_panier_ids); ?>
                                    <button type="button" class="btn-action-secondary btn-action-favorite" data-id="<?php echo $car['id']; ?>"><?php echo $isFav ? '💖 Favori' : '❤️ Favori'; ?></button>
                                    <button type="button" class="btn-action-secondary btn-action-cart" data-id="<?php echo $car['id']; ?>"><?php echo $isInCart ? '✔️ Panier' : '🛒 Panier'; ?></button>
                                    <a href="<?php echo $user_id ? 'detail.php?id=' . $car['id'] : 'login.php'; ?>" class="btn-action-buy">Acheter</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 40px 0; font-weight: bold; background: #ffffff; border: 1px dashed var(--border-color); border-radius: 6px;">
                    Aucun véhicule disponible en vitrine pour le moment.
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        📍 Nongo, Conakry, Guinée &copy; <?php echo date('Y'); ?> BANTANDJÉ AUTO.
    </footer>

    <script src="scripts.js"></script>
</body>
</html>