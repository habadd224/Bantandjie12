<?php
session_start();
require_once 'db.php';

// Récupération de l'ID utilisateur si connecté pour les compteurs du Header
$user_id = $_SESSION['user_id'] ?? null;
$nb_favoris = 0;
$nb_panier = 0;

if ($user_id) {
    $nb_favoris = $conn->query("SELECT COUNT(*) FROM favoris WHERE user_id = $user_id")->fetch_row()[0] ?? 0;
    $nb_panier = $conn->query("SELECT COUNT(*) FROM panier WHERE user_id = $user_id")->fetch_row()[0] ?? 0;
}

$message_success = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ici, on récupère les données du formulaire proprement
    $nom = htmlspecialchars($_POST['nom'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $telephone = htmlspecialchars($_POST['telephone'] ?? '');
    $sujet = htmlspecialchars($_POST['sujet'] ?? '');
    $texte = htmlspecialchars($_POST['message'] ?? '');

    // Simulation d'enregistrement ou d'envoi de mail réussi
    // (Tu pourras plus tard l'insérer dans une table 'messages' si tu le souhaites, bro !)
    $message_success = "Merci $nom ! Votre message a bien été transmis à l'équipe commerciale de Bantandjé Auto. Nous vous recontactons sous 24h au $telephone.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nous Contacter | BANTANDJÉ AUTO</title>
    <style>
        :root {
            --bg-dark: #000000;
            --card-bg: #0b0b0f;
            --red-neon: #ff1122;
            --border-color: #16161e;
            --text-gray: #aaaaaa;
        }
        body { background: var(--bg-dark); color: #fff; font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        
        /* HEADER (Cohérence graphique parfaite) */
        header { background: #000; border-bottom: 2px solid var(--border-color); padding: 15px 5%; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; }
        .logo { font-weight: 900; font-size: 24px; letter-spacing: 1px; text-transform: uppercase; }
        .logo span { color: var(--red-neon); }
        .nav-desktop { display: flex; align-items: center; gap: 30px; }
        .nav-desktop a { color: var(--text-gray); text-decoration: none; font-weight: bold; font-size: 14px; text-transform: uppercase; }
        .nav-desktop a.active { color: #fff; }
        .header-icons { display: flex; align-items: center; gap: 20px; }
        .icon-link { color: #fff; text-decoration: none; position: relative; font-size: 18px; }
        .badge-count { position: absolute; top: -8px; right: -10px; background: var(--red-neon); color: #fff; font-size: 10px; font-weight: bold; border-radius: 50%; width: 16px; height: 16px; display: flex; align-items: center; justify-content: center; font-family: monospace; }
        .burger-menu { display: flex; flex-direction: column; gap: 6px; cursor: pointer; background: none; border: none; display: none; }
        .burger-menu span { display: block; width: 28px; height: 3px; background-color: #fff; transition: 0.3s; }

        /* MAIN SECTION */
        .container { max-width: 1100px; margin: 50px auto 90px auto; padding: 0 20px; }
        .contact-grid { display: grid; grid-template-columns: 1fr 1.2fr; gap: 50px; margin-top: 35px; }

        /* COLONNE GAUCHE : COORDONNÉES DIRECTES */
        .contact-infos { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 35px; }
        .contact-infos h2 { font-size: 24px; font-weight: 900; text-transform: uppercase; margin-top: 0; margin-bottom: 20px; }
        .contact-infos h2 span { color: var(--red-neon); }
        .contact-infos p { color: var(--text-gray); font-size: 15px; line-height: 1.6; margin-bottom: 30px; }
        
        .info-item { display: flex; align-items: flex-start; gap: 15px; margin-bottom: 25px; }
        .info-icon { font-size: 20px; background: #16161e; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 50%; border: 1px solid #222; color: var(--red-neon); }
        .info-text h4 { margin: 0 0 4px 0; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: #fff; }
        .info-text p { margin: 0; color: var(--text-gray); font-size: 14px; }

        /* Bouton Action Rapide WhatsApp */
        .btn-whatsapp { display: flex; align-items: center; justify-content: center; gap: 10px; background: #25D366; color: white; text-decoration: none; padding: 14px; border-radius: 6px; font-weight: bold; text-align: center; margin-top: 20px; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px; transition: 0.3s; }
        .btn-whatsapp:hover { background: #1ebd56; transform: translateY(-2px); }

        /* COLONNE DROITE : FORMULAIRE DE CONTACT */
        .contact-form-box { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 35px; border-top: 4px solid var(--red-neon); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group.full { margin-bottom: 25px; }
        .form-group label { display: block; margin-bottom: 8px; color: #888; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; background: #000; border: 1px solid var(--border-color); color: #fff; border-radius: 4px; font-size: 14px; box-sizing: border-box; transition: 0.3s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--red-neon); outline: none; }
        
        .btn-send { width: 100%; padding: 14px; background: var(--red-neon); color: white; border: none; border-radius: 4px; font-size: 15px; font-weight: bold; text-transform: uppercase; cursor: pointer; letter-spacing: 1px; transition: 0.3s; box-shadow: 0 4px 15px rgba(255,17,34,0.2); }
        .btn-send:hover { background: #cc0011; transform: translateY(-1px); }

        .alert-success { background: rgba(40, 167, 69, 0.15); color: #2EE763; border: 1px solid rgba(40, 167, 69, 0.3); padding: 15px; border-radius: 6px; margin-bottom: 25px; font-weight: bold; font-size: 14px; line-height: 1.5; text-align: center; }

        @media (max-width: 768px) {
            .contact-grid { grid-template-columns: 1fr; gap: 35px; }
            .form-row { grid-template-columns: 1fr; gap: 0; }
            .burger-menu { display: flex; }
        }
    </style>
</head>
<body>

    <header>
        <div class="logo">BANTANDJÉ <span>AUTO</span></div>
        <nav class="nav-desktop">
            <a href="index.php">Accueil</a>
            <a href="modeles.php">Nos Modèles</a>
            <a href="contact.php" class="active">Contact</a>
        </nav>
        <div class="header-icons">
            <a href="favoris_liste.php" class="icon-link">❤️ <span class="badge-count"><?php echo $nb_favoris; ?></span></a>
            <a href="panier_liste.php" class="icon-link">🛒 <span class="badge-count"><?php echo $nb_panier; ?></span></a>
            <button class="burger-menu"><span></span><span></span><span></span></button>
        </div>
    </header>

    <div class="container">
        
        <?php if(!empty($message_success)): ?>
            <div class="alert-success"><?php echo $message_success; ?></div>
        <?php endif; ?>

        <div class="contact-grid">
            
            <div class="contact-infos">
                <h2>BANTANDJÉ <span>AUTO</span></h2>
                <p>Vous avez une question sur un véhicule en stock, une demande de réservation ou vous souhaitez planifier une expertise pour vendre votre voiture ? Notre équipe est disponible en continu.</p>
                
                <div class="info-item">
                    <div class="info-icon">📍</div>
                    <div class="info-text">
                        <h4>Adresse de notre Showroom</h4>
                        <p>Conakry, République de Guinée</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">📞</div>
                    <div class="info-text">
                        <h4>Téléphone Commercial</h4>
                        <p>+224 6XX XX XX XX</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">✉️</div>
                    <div class="info-text">
                        <h4>Email de support</h4>
                        <p>contact@bantandjeauto.com</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">🕒</div>
                    <div class="info-text">
                        <h4>Horaires d'ouverture</h4>
                        <p>Lundi au Samedi : 8h00 - 19h00</p>
                    </div>
                </div>

                <a href="https://wa.me/2246XXXXXXXX" class="btn-whatsapp" target="_blank">
                    💬 Discuter sur WhatsApp
                </a>
            </div>

            <div class="contact-form-box">
                <h3 style="margin-top: 0; margin-bottom: 25px; text-transform: uppercase; font-size: 18px; letter-spacing: 0.5px;">Envoyer un message direct</h3>
                
                <form action="contact.php" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nom complet</label>
                            <input type="text" name="nom" placeholder="Ex: Amadou Diallo" required>
                        </div>
                        <div class="form-group">
                            <label>Numéro de Téléphone</label>
                            <input type="tel" name="telephone" placeholder="Ex: +224 660 00 00 00" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Adresse Email</label>
                            <input type="email" name="email" placeholder="Ex: amadou@gmail.com" required>
                        </div>
                        <div class="form-group">
                            <label>Sujet de votre demande</label>
                            <select name="sujet" required>
                                <option value="Achat véhicule" selected>Achat / Réservation d'une voiture</option>
                                <option value="Vente véhicule">Vendre mon véhicule actuel</option>
                                <option value="Partenariat">Devenir vendeur partenaire</option>
                                <option value="Autre">Autre demande d'information</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label>Détails de votre message</label>
                        <textarea name="message" placeholder="Bonjour, je suis intéressé par la Toyota Corolla présente dans votre stock..." style="height: 140px; resize: none;" required></textarea>
                    </div>

                    <button type="submit" class="btn-send">Transmettre ma demande</button>
                </form>
            </div>

        </div>
    </div>

</body>
</html>