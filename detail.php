<?php
session_start();
require_once 'db.php';

$user_id = $_SESSION['user_id'] ?? null;
$id_voiture = isset($_GET['id']) ? intval($_GET['id']) : 0;

$voiture = null;
$images_secondaires = [];

if ($id_voiture > 0) {
    // 1. REQUÊTE PRINCIPALE : Infos du véhicule
    $stmt = $conn->prepare("SELECT id, marque, modele, prix, image, carburant, description FROM voitures WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id_voiture);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $voiture = $result->fetch_assoc();
        }
        $stmt->close();
    }

    // 2. REQUÊTE SECONDAIRE : Aller chercher la galerie d'images (Correction)
    if ($voiture) {
        $stmt_img = $conn->prepare("SELECT chemin_image FROM images_voitures WHERE voiture_id = ?");
        if ($stmt_img) {
            $stmt_img->bind_param("i", $id_voiture);
            $stmt_img->execute();
            $result_img = $stmt_img->get_result();
            while ($row_img = $result_img->fetch_assoc()) {
                $images_secondaires[] = $row_img['chemin_image'];
            }
            $stmt_img->close();
        }
    }
}

if (!$voiture) {
    header("Location: modeles.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']); ?> | BANTANDJÉ AUTO</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style_detail.css">
</head>
<body>

    <header>
        <div class="logo-box" onclick="window.location.href='index.php'">BANTANDJÉ <span>AUTO</span></div>
        <a href="modeles.php" class="btn-link-back">← Retour</a>
    </header>

    <main class="detail-container">
        
        <div class="visual-panel">
            <div class="main-image-panel">
                <?php $src_principale = !empty($voiture['image']) ? 'uploads/' . htmlspecialchars($voiture['image']) : 'uploads/default.jpg'; ?>
                <img id="mainView" src="<?php echo $src_principale; ?>" alt="<?php echo htmlspecialchars($voiture['marque']); ?>">
            </div>

            <?php if (!empty($images_secondaires)): ?>
                <div class="gallery-grid">
                    <div class="thumb-box active" onclick="changeImage('<?php echo $src_principale; ?>', this)">
                        <img src="<?php echo $src_principale; ?>" alt="Miniature principale">
                    </div>
                    
                    <?php foreach ($images_secondaires as $img_sec): ?>
                        <?php $src_sec = 'uploads/' . htmlspecialchars($img_sec); ?>
                        <div class="thumb-box" onclick="changeImage('<?php echo $src_sec; ?>', this)">
                            <img src="<?php echo $src_sec; ?>" alt="Miniature secondaire">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="info-panel">
            <div class="info-top">
                <span class="car-brand-sub"><?php echo htmlspecialchars($voiture['marque']); ?> CERTIFIÉE</span>
                <h1 class="car-full-title"><?php echo htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']); ?></h1>
                
                <div class="price-tag">
                    <span class="price-label">Prix direct à Conakry</span>
                    <div class="price-value"><?php echo number_format($voiture['prix'], 0, ',', ' '); ?> GNF</div>
                </div>

                <div class="specs-list">
                    <div class="spec-row">
                        <span>⛽ Énergie</span>
                        <strong><?php echo htmlspecialchars($voiture['carburant'] ?? 'Essence'); ?></strong>
                    </div>
                    <div class="spec-row">
                        <span>🛠️ État</span>
                        <strong>Inspecté & Garanti</strong>
                    </div>
                    <div class="spec-row">
                        <span>📍 Agence</span>
                        <strong>Nongo, Guinée</strong>
                    </div>
                </div>

                <?php if(!empty($voiture['description'])): ?>
                    <div class="description-box">
                        <strong>Note du vendeur :</strong>
                        <p><?php echo nl2br(htmlspecialchars($voiture['description'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <a href="contact.php?id=<?php echo $voiture['id']; ?>" class="btn-action-contact">Réserver ce modèle</a>
        </div>

    </main>

    <script>
        function changeImage(imgSrc, element) {
            // Change la source de la grande image
            document.getElementById('mainView').src = imgSrc;
            
            // Retire la bordure rouge active de toutes les miniatures
            document.querySelectorAll('.thumb-box').forEach(box => {
                box.classList.remove('active');
            });
            
            // Ajoute la bordure rouge sur la miniature cliquée
            element.classList.add('active');
        }
    </script>
</body>
</html>