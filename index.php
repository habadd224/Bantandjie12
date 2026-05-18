<?php
session_start();
require_once 'db.php';

$user_id = $_SESSION['user_id'] ?? null;
$nb_favoris = 0;
$nb_panier = 0;

if ($user_id) {
    // Compteur des favoris
    $stmt_fav = $conn->prepare("SELECT COUNT(*) FROM favoris WHERE user_id = ?");
    if ($stmt_fav) { 
        $stmt_fav->bind_param("i", $user_id); 
        $stmt_fav->execute(); 
        $stmt_fav->bind_result($nb_favoris); 
        $stmt_fav->fetch(); 
        $stmt_fav->close(); 
    }
    
    // Compteur du panier
    $stmt_pan = $conn->prepare("SELECT COUNT(*) FROM panier WHERE user_id = ?");
    if ($stmt_pan) { 
        $stmt_pan->bind_param("i", $user_id); 
        $stmt_pan->execute(); 
        $stmt_pan->bind_result($nb_panier); 
        $stmt_pan->fetch(); 
        $stmt_pan->close(); 
    }
}

// Récupération des 3 derniers véhicules (statut validé ou en attente pour les tests)
$sql = "SELECT id, marque, modele, prix, image, carburant FROM voitures WHERE (statut = 'validée' OR statut = 'en attente') ORDER BY id DESC LIMIT 3";
$resultat_nouveautes = $conn->query($sql);

// Récupérer les IDs en favoris et au panier pour l'utilisateur connecté (pour initialiser les boutons)
$user_favoris_ids = [];
$user_panier_ids = [];
if ($user_id) {
    $stmt_f = $conn->prepare("SELECT voiture_id FROM favoris WHERE user_id = ?");
    if ($stmt_f) {
        $stmt_f->bind_param("i", $user_id);
        $stmt_f->execute();
        $res_f = $stmt_f->get_result();
        while ($r = $res_f->fetch_assoc()) { $user_favoris_ids[] = (int)$r['voiture_id']; }
        $stmt_f->close();
    }

    $stmt_p = $conn->prepare("SELECT voiture_id FROM panier WHERE user_id = ?");
    if ($stmt_p) {
        $stmt_p->bind_param("i", $user_id);
        $stmt_p->execute();
        $res_p = $stmt_p->get_result();
        while ($r = $res_p->fetch_assoc()) { $user_panier_ids[] = (int)$r['voiture_id']; }
        $stmt_p->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>BANTANDJÉ AUTO | Accueil</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <div class="brand-block">
            <div class="logo-box" onclick="window.location.href='index.php'">BANTANDJÉ <span>AUTO</span></div>
            <div class="phone-sub"><a href="tel:+224611900337">+224 611 90 03 37</a></div>
        </div>

        <nav class="nav-desktop">
            <a href="index.php" class="active">Accueil</a>
            <a href="#about">À propos</a>
            <a href="#acheter">Acheter</a>
            <a href="modeles.php">Nos Modèles</a>
            <a href="vendre.php">Vendre un véhicule</a>
            <a href="contact.php">Contact</a>
            <?php if(isset($_SESSION['admin_connecte']) && $_SESSION['admin_connecte']): ?>
                <a href="admin-liste.php" style="color: var(--red-neon); font-weight: bold;">Espace admin</a>
            <?php endif; ?>
        </nav>

        <div class="header-right">
            <div class="header-icons">
                <a href="<?php echo $user_id ? 'favoris_liste.php' : 'login.php'; ?>" class="icon-link">❤️ <span class="badge-count-favoris"><?php echo $nb_favoris; ?></span></a>
                <a href="<?php echo $user_id ? 'panier_liste.php' : 'login.php'; ?>" class="icon-link">🛒 <span class="badge-count-panier"><?php echo $nb_panier; ?></span></a>
                <?php if(isset($_SESSION['admin_connecte'])): ?>
                    <a href="admin-liste.php" class="icon-link" title="Tableau de bord admin" style="color: var(--red-neon); font-weight: bold;">⚙️</a>
                <?php endif; ?>
            </div>
            <button class="burger-menu-btn" id="burgerBtn" aria-label="Oouvrir le menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </header>

    <div class="mobile-sidebar" id="mobileSidebar">
        <nav class="nav-mobile">
            <a href="index.php" class="active">Accueil</a>
            <a href="#about">À propos</a>
            <a href="#acheter">Acheter</a>
            <a href="modeles.php">Nos Modèles</a>
            <a href="vendre.php">Vendre un véhicule</a>
            <a href="contact.php">Contact</a>
            <?php if(isset($_SESSION['admin_connecte'])): ?>
                <a href="admin-liste.php" style="color: var(--red-neon); font-weight: bold;">⚙️ Tableau de bord admin</a>
            <?php endif; ?>
            <?php if($user_id): ?>
                <a href="logout.php" style="color: var(--red-neon);">Se déconnecter</a>
            <?php else: ?>
                <a href="login.php">Connexion / Inscription</a>
            <?php endif; ?>
        </nav>
    </div>

    <section class="hero-banner">
    <img src="logo/image_categore.jpeg" alt="Toyota Corolla Hybrid" class="banner-bg">
    
    <div class="banner-overlay">
        <h1>L'ACHAT AUTO EN TOUTE <span>CONFIANCE</span></h1>
        <p>Découvrez le stock exclusif de BANTANDJÉ AUTO. Des véhicules rigoureusement inspectés, certifiés et <strong>garantis au meilleur prix</strong> du marché guinéen.</p>
        <a href="modeles.php" class="btn-banner">Voir le stock complet</a>
    </div>
    </section>
    <main class="section-container">
        <div class="section-title">Recherche par marque</div>
        <div class="brand-grid">
            <a href="modeles.php?marque=TOYOTA" class="brand-card">Toyota</a>
            <a href="modeles.php?marque=MERCEDES" class="brand-card">Mercedes</a>
            <a href="modeles.php?marque=BMW" class="brand-card">BMW</a>
            <a href="modeles.php?marque=HYUNDAI" class="brand-card">Hyundai</a>
            <a href="modeles.php?marque=FORD" class="brand-card">Ford</a>
        </div>

        <div class="section-title">Les nouveautés en stock</div>
        <div class="catalog-grid">
            <?php if ($resultat_nouveautes && $resultat_nouveautes->num_rows > 0): ?>
                <?php while($car = $resultat_nouveautes->fetch_assoc()): ?>
                    <div class="car-card">
                        <div class="image-box">
                            <?php $src = !empty($car['image']) ? 'uploads/' . htmlspecialchars($car['image']) : 'uploads/default.jpg'; ?>
                            <img src="<?php echo $src; ?>" class="car-img" alt="Auto">
                            <span class="badge-floating">Nouveau</span>
                        </div>
                        <div class="car-info">
                            <h3 class="car-name"><?php echo htmlspecialchars($car['marque'] . ' ' . $car['modele']); ?></h3>
                            <div class="car-tech-info">⛽ Énergie : <strong><?php echo htmlspecialchars($car['carburant'] ?? 'Essence'); ?></strong></div>
                            
                            <div class="card-footer">
                                <div class="price-amount"><?php echo number_format($car['prix'], 0, ',', ' '); ?> GNF</div>
                                <div class="card-actions">
                                    <?php $isFav = in_array((int)$car['id'], $user_favoris_ids); ?>
                                    <?php $isInCart = in_array((int)$car['id'], $user_panier_ids); ?>
                                    <button type="button" class="btn-action-secondary btn-action-favorite" data-id="<?php echo $car['id']; ?>"><?php echo $isFav ? '💖 Favori' : '❤️ Favori'; ?></button>
                                    <button type="button" class="btn-action-secondary btn-action-cart" data-id="<?php echo $car['id']; ?>"><?php echo $isInCart ? '✔️ Panier' : '🛒 Panier'; ?></button>
                                    <a href="detail.php?id=<?php echo $car['id']; ?>" class="btn-buy">Acheter</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-cars-msg">
                    Aucun échantillon disponible pour le moment.
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- SECTION À PROPOS DE NOUS -->
    <section class="section-container" id="about">
        <div class="section-title">À propos de Bantandjé Auto</div>
        <div style="background: #ffffff; padding: 40px; border-radius: 10px; border-left: 5px solid var(--red-neon); line-height: 1.8; color: var(--text-main);">
            <p style="margin-bottom: 20px; font-size: 15px;">
                <strong>Bantandjé Auto</strong> est votre partenaire de confiance en République de Guinée pour l'achat, la vente et la location de véhicules inspectés et certifiés.
            </p>
            <p style="margin-bottom: 20px; font-size: 15px;">
                Depuis notre création, nous nous engageons à offrir une expérience transparente et sécurisée. Chaque véhicule présent dans notre catalogue a subi un contrôle rigoureux pour garantir sa qualité, sa fiabilité et son état mécanique optimal.
            </p>
            <p style="margin-bottom: 20px; font-size: 15px;">
                Notre équipe d'experts automobiles travaille quotidiennement pour proposer le meilleur rapport qualité-prix du marché guinéen. Nous croyons en la transparence totale : pas de frais cachés, pas de mauvaises surprises.
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; margin-top: 30px;">
                <div style="text-align: center;">
                    <div style="font-size: 32px; font-weight: 900; color: var(--red-neon);">500+</div>
                    <p style="margin: 10px 0 0 0; font-weight: 700; color: var(--text-muted);">Véhicules en stock</p>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 32px; font-weight: 900; color: var(--red-neon);">5K+</div>
                    <p style="margin: 10px 0 0 0; font-weight: 700; color: var(--text-muted);">Clients satisfaits</p>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 32px; font-weight: 900; color: var(--red-neon);">24/7</div>
                    <p style="margin: 10px 0 0 0; font-weight: 700; color: var(--text-muted);">Support disponible</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION PROCESSUS D'ACHAT -->
    <section class="section-container" id="acheter">
        <div class="section-title">Comment acheter un véhicule</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px;">
            <div style="background: #ffffff; padding: 30px; border-radius: 10px; border-top: 4px solid var(--red-neon); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 15px;">🔍</div>
                <h3 style="font-size: 16px; font-weight: 900; margin-bottom: 12px; text-transform: uppercase;">Étape 1 : Parcourir</h3>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;">Explorez notre large sélection de véhicules. Utilisez les filtres par marque, prix et caractéristiques pour trouver votre voiture idéale.</p>
            </div>
            <div style="background: #ffffff; padding: 30px; border-radius: 10px; border-top: 4px solid var(--red-neon); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 15px;">📋</div>
                <h3 style="font-size: 16px; font-weight: 900; margin-bottom: 12px; text-transform: uppercase;">Étape 2 : Consulter</h3>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;">Accédez aux détails complets du véhicule : fiche technique, historique, photos haute résolution, prix final transparent.</p>
            </div>
            <div style="background: #ffffff; padding: 30px; border-radius: 10px; border-top: 4px solid var(--red-neon); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 15px;">🛒</div>
                <h3 style="font-size: 16px; font-weight: 900; margin-bottom: 12px; text-transform: uppercase;">Étape 3 : Ajouter au panier</h3>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;">Créez un compte sécurisé et ajoutez vos véhicules préférés au panier. Vous pouvez comparer plusieurs modèles.</p>
            </div>
            <div style="background: #ffffff; padding: 30px; border-radius: 10px; border-top: 4px solid var(--red-neon); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 15px;">💬</div>
                <h3 style="font-size: 16px; font-weight: 900; margin-bottom: 12px; text-transform: uppercase;">Étape 4 : Contacter</h3>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;">Nos experts vous contactent pour discuter de votre achat, des modalités de paiement et de livraison.</p>
            </div>
            <div style="background: #ffffff; padding: 30px; border-radius: 10px; border-top: 4px solid var(--red-neon); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
                <h3 style="font-size: 16px; font-weight: 900; margin-bottom: 12px; text-transform: uppercase;">Étape 5 : Finaliser</h3>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;">Signez les documents officiels et finalisez votre transaction en toute sécurité avec notre équipe.</p>
            </div>
            <div style="background: #ffffff; padding: 30px; border-radius: 10px; border-top: 4px solid var(--red-neon); text-align: center;">
                <div style="font-size: 48px; margin-bottom: 15px;">🚗</div>
                <h3 style="font-size: 16px; font-weight: 900; margin-bottom: 12px; text-transform: uppercase;">Étape 6 : Livrer</h3>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;">Recevez votre véhicule avec tous les papiers en règle. Assistance complète après-vente garantie.</p>
            </div>
        </div>
    </section>

<section class="section-container">
        <div class="section-title">Foire aux questions (FAQ)</div>
        <div class="faq-block">
            <div class="faq-row">
                <button class="faq-toggle">
                    <span>Comment acheter un véhicule sur Bantandjé Auto ?</span>
                    <span class="faq-status-icon">+</span>
                </button>
                <div class="faq-body">
                    <p>Pour acheter un véhicule, il vous suffit de parcourir notre stock en ligne. Lorsque vous cliquez sur le bouton "Acheter" d'un modèle, le site vérifie votre connexion. Si vous n'êtes pas connecté, vous serez redirigé vers la page d'identification (login.php). Une fois connecté, vous accéderez aux détails complets et pourrez valider votre intérêt ou ajouter l'auto à votre panier.</p>
                </div>
            </div>

            <div class="faq-row">
                <button class="faq-toggle">
                    <span>Comment fonctionne le dépôt d'annonces pour les vendeurs ?</span>
                    <span class="faq-status-icon">+</span>
                </button>
                <div class="faq-body">
                    <p>Si vous souhaitez vendre un véhicule, cliquez sur l'onglet "Vendre un véhicule" dans la barre de navigation. Notre système vous redirigera vers l'espace de connexion si nécessaire. Une fois identifié, vous accéderez au formulaire de dépôt où vous pourrez ajouter les caractéristiques techniques et uploader toutes les images de votre voiture. L'annonce sera alors enregistrée "En attente" dans le système.</p>
                </div>
            </div>

            <div class="faq-row">
                <button class="faq-toggle">
                    <span>Qu'est-ce que le système de validation des annonces ?</span>
                    <span class="faq-status-icon">+</span>
                </button>
                <div class="faq-body">
                    <p>Afin d'éviter toute fraude et de garantir un catalogue de confiance, chaque annonce publiée par un vendeur doit être rigoureusement révisée par l'administrateur du site. Tant que le propriétaire n'a pas validé l'annonce depuis son tableau de bord, le véhicule reste masqué du public. Dès sa validation, l'annonce passe au statut "Valide" avec un repère vert et s'affiche instantanément sur la vitrine d'accueil.</p>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div style="max-width: 1200px; margin: 0 auto 30px auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 30px; text-align: left;">
            <div>
                <h4 style="color: var(--red-neon); text-transform: uppercase; margin-bottom: 15px; font-weight: 900;">Bantandjé Auto</h4>
                <p style="line-height: 1.6; margin: 0; font-size: 13px;">Votre plateforme de référence en République de Guinée pour l'achat, la vente et la réservation de véhicules inspectés et certifiés en toute transparence.</p>
            </div>
            <div>
                <h4 style="color: var(--red-neon); text-transform: uppercase; margin-bottom: 15px; font-weight: 900;">Navigation</h4>
                <ul style="list-style: none; padding: 0; margin: 0; line-height: 2; font-size: 13px;">
                    <li><a href="index.php" style="color: #8c8c9e; text-decoration: none;">Accueil</a></li>
                    <li><a href="modeles.php" style="color: #8c8c9e; text-decoration: none;">Nos Modèles</a></li>
                    <li><a href="<?php echo $user_id ? 'vendre.php' : 'login.php'; ?>" style="color: #8c8c9e; text-decoration: none;">Vendre un véhicule</a></li>
                    <li><a href="contact.php" style="color: #8c8c9e; text-decoration: none;">Nous Contacter</a></li>
                </ul>
            </div>
            <div>
                <h4 style="color: var(--red-neon); text-transform: uppercase; margin-bottom: 15px; font-weight: 900;">Contact Direct</h4>
                <p style="margin: 0 0 10px 0; font-size: 13px;">📍 Conakry, Guinée</p>
                <p style="margin: 0 0 10px 0; font-size: 13px;">📞 +224 611 90 03 37</p>
                <p style="margin: 0; font-size: 13px;">✉️ contact@bantandjeauto.com</p>
            </div>
        </div>
        <div style="border-top: 1px solid #11111a; padding-top: 20px; color: #444455; font-size: 12px; font-weight: 600;">
            &copy; <?php echo date('Y'); ?> BANTANDJÉ AUTO. Tous droits réservés. Design sportif carbone & rouge néon.
        </div>

    <script>
        // Gestion de l'affichage du menu mobile (Burger)
        const burgerBtn = document.getElementById("burgerBtn");
        const mobileMenu = document.getElementById("mobileMenu");

        if (burgerBtn && mobileMenu) {
            burgerBtn.addEventListener("click", function() {
                mobileMenu.classList.toggle("active");
                this.classList.toggle("open");
            });
        }

    </script>

    <script src="scripts.js"></script>
</body>
</html>