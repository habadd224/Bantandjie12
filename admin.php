<?php
session_start();

// Protection de l'espace admin
if (!isset($_SESSION['admin_connecte'])) {
    header("Location: login.php");
    exit();
}

// Inclusion de la connexion BDD centralisée
require_once 'db.php';

$message = "";
$status_classe = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $marque = $_POST['marque'] ?? '';
    $modele = $_POST['modele'] ?? '';
    $annee = intval($_POST['annee'] ?? 0);
    $prix = floatval($_POST['prix'] ?? 0);
    $carburant = $_POST['carburant'] ?? 'Essence';
    $description = $_POST['description'] ?? '';
    $statut = $_POST['statut'] ?? 'en_attente';

    // 1. TRAITEMENT DE L'IMAGE PRINCIPALE
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $dossier_destination = "uploads/";
        
        // Créer le dossier uploads s'il n'existe pas
        if (!is_dir($dossier_destination)) {
            mkdir($dossier_destination, 0777, true);
        }

        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $nom_image_principale = time() . '_principal_' . uniqid() . '.' . $extension;
        $chemin_final = $dossier_destination . $nom_image_principale;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $chemin_final)) {
            
            // Insertion du véhicule dans la table 'voitures'
            $sql = "INSERT INTO voitures (marque, modele, annee, prix, carburant, description, image, statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            if ($stmt) {
                $stmt->bind_param("ssisssss", $marque, $modele, $annee, $prix, $carburant, $description, $nom_image_principale, $statut);

                if ($stmt->execute()) {
                    // On récupère l'ID de la voiture qui vient d'être créée pour y lier les images secondaires !
                    $voiture_id = $conn->insert_id;
                    
                    // 2. TRAITEMENT DES IMAGES SECONDAIRES (GALERIE MULTI-IMAGES)
                    if (isset($_FILES['images_galerie'])) {
                        $fichiers_galerie = $_FILES['images_galerie'];
                        $nombre_images = count($fichiers_galerie['name']);

                        for ($i = 0; $i < $nombre_images; $i++) {
                            if ($fichiers_galerie['error'][$i] == 0) {
                                $ext_sec = pathinfo($fichiers_galerie['name'][$i], PATHINFO_EXTENSION);
                                $nom_img_sec = time() . '_galerie_' . uniqid() . '.' . $ext_sec;
                                $chemin_sec = $dossier_destination . $nom_img_sec;

                                if (move_uploaded_file($fichiers_galerie['tmp_name'][$i], $chemin_sec)) {
                                    // Insertion dans la table images_voitures
                                    $stmt_sec = $conn->prepare("INSERT INTO images_voitures (voiture_id, chemin_image) VALUES (?, ?)");
                                    $stmt_sec->bind_param("is", $voiture_id, $nom_img_sec);
                                    $stmt_sec->execute();
                                    $stmt_sec->close();
                                }
                            }
                        }
                    }

                    $message = "Félicitations bro ! Véhicule et sa galerie photo ajoutés avec succès au stock.";
                    $status_classe = "succes";
                } else {
                    $message = "Erreur lors de l'enregistrement : " . $stmt->error;
                    $status_classe = "erreur";
                }
                $stmt->close();
            } else {
                $message = "Erreur de préparation SQL : " . $conn->error;
                $status_classe = "erreur";
            }
        } else {
            $message = "Impossible de déplacer l'image principale.";
            $status_classe = "erreur";
        }
    } else {
        $message = "Veuillez sélectionner une image principale valide.";
        $status_classe = "erreur";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un véhicule | Admin Bantandjé</title>
    <style>
        :root {
            --bg-dark: #0a0a0c;
            --card-bg: #121216;
            --red-neon: #ff1122;
            --border-color: #22222a;
        }
        body { background: var(--bg-dark); font-family: 'Segoe UI', Arial, sans-serif; color: #fff; margin: 0; padding: 0; }
        .admin-container { max-width: 650px; margin: 40px auto; padding: 30px; background: var(--card-bg); border-radius: 12px; border: 1px solid var(--border-color); box-shadow: 0 10px 40px rgba(0,0,0,0.8); }
        h2 { margin-top: 0; font-size: 24px; letter-spacing: 1px; color: #fff; }
        h2 span { color: var(--red-neon); text-shadow: 0 0 10px rgba(255,17,34,0.3); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #aaa; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; background: #16161e; border: 1px solid var(--border-color); color: #fff; border-radius: 6px; font-size: 15px; box-sizing: border-box; transition: all 0.3s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--red-neon); box-shadow: 0 0 10px rgba(255, 17, 34, 0.2); outline: none; }
        
        /* Previews des images */
        .preview-wrapper { text-align: center; margin-top: 12px; background: #16161e; padding: 12px; border-radius: 6px; display: none; border: 1px dashed #444; }
        .preview-img { max-width: 100%; max-height: 200px; object-fit: cover; border-radius: 6px; }
        .gallery-preview-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 10px; margin-top: 10px; }
        .gallery-preview-container img { width: 100%; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #333; }
        
        .btn-submit { width: 100%; padding: 14px; background: #28a745; color: #fff; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 16px; letter-spacing: 0.5px; transition: 0.3s; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2); }
        .btn-submit:hover { background: #218838; transform: translateY(-1px); }
        
        .alert { padding: 14px; margin-bottom: 25px; border-radius: 6px; text-align: center; font-weight: bold; font-size: 15px; }
        .succes { background: rgba(40, 167, 69, 0.15); color: #2EE763; border: 1px solid rgba(40, 167, 69, 0.3); }
        .erreur { background: rgba(220, 53, 69, 0.15); color: #ff4444; border: 1px solid rgba(220, 53, 69, 0.3); }

        @media (max-width: 768px) {
            .admin-container { margin: 20px 12px; padding: 22px; }
            h2 { font-size: 20px; }
            .form-group { margin-bottom: 18px; }
            .form-group label { font-size: 13px; }
            .form-group input, .form-group select, .form-group textarea { padding: 11px; font-size: 14px; }
            .preview-wrapper { padding: 10px; }
            .gallery-preview-container { gap: 8px; }
            .preview-img { max-height: 160px; }
            .gallery-preview-container img { height: 52px; }
            .btn-submit { padding: 13px; font-size: 15px; }
        }
    </style>
</head>
<body>

    <div class="admin-container">
        <div style="margin-bottom: 25px;">
            <a href="admin-liste.php" style="color: #1a73e8; text-decoration: none; font-weight: bold; font-size: 14px;">← Retour au Tableau de bord</a>
        </div>

        <h2>AJOUTER UN VÉHICULE | <span>BANTANDJÉ</span></h2>

        <?php if(!empty($message)): ?>
            <div class="alert <?php echo $status_classe; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form action="admin.php" method="POST" enctype="multipart/form-data" id="carForm">
            <div class="form-group">
                <label>Marque</label>
                <input type="text" name="marque" placeholder="Ex: TOYOTA, MERCEDES..." required>
            </div>

            <div class="form-group">
                <label>Modèle</label>
                <input type="text" name="modele" placeholder="Ex: Corolla, Classe C..." required>
            </div>

            <div class="form-group">
                <label>Année</label>
                <input type="number" id="carAnnee" name="annee" placeholder="Ex: 2023" min="1900" max="2027" required>
            </div>

            <div class="form-group">
                <label>Prix (GNF)</label>
                <input type="number" id="carPrix" name="prix" placeholder="Ex: 350000000" min="0" required>
            </div>

            <div class="form-group">
                <label>Type de Carburant</label>
                <select name="carburant" required>
                    <option value="Essence" selected>Essence</option>
                    <option value="Diesel">Diesel</option>
                    <option value="Hybride">Hybride</option>
                    <option value="Électrique">Électrique</option>
                </select>
            </div>

            <div class="form-group">
                <label>Statut initial</label>
                <select name="statut" required>
                    <option value="validée" selected>Validée (En ligne directement)</option>
                    <option value="en_attente">En attente (Pour test annonce vendeur)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Photo principale (Obligatoire)</label>
                <input type="file" id="carImage" name="image" accept="image/*" required>
                <div class="preview-wrapper" id="previewWrapper">
                    <p style="margin: 0 0 8px 0; font-size: 12px; color: #888;">Aperçu de la photo principale :</p>
                    <img src="#" alt="Aperçu" class="preview-img" id="previewImg">
                </div>
            </div>

            <div class="form-group">
                <label>Photos de la galerie (Optionnelles - Plusieurs choix possibles)</label>
                <input type="file" id="galleryImages" name="images_galerie[]" accept="image/*" multiple>
                <div class="preview-wrapper" id="galleryWrapper">
                    <p style="margin: 0 0 8px 0; font-size: 12px; color: #888;">Aperçu des photos de la galerie :</p>
                    <div class="gallery-preview-container" id="galleryPreviewContainer"></div>
                </div>
            </div>

            <div class="form-group">
                <label>Description & Options</label>
                <textarea name="description" placeholder="Climatisation d'origine, intérieur cuir, boîte automatique..." style="height:120px;" required></textarea>
            </div>

            <button type="submit" class="btn-submit">Enregistrer le véhicule et ses photos</button>
        </form>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            
            // 1. APERÇU PHOTO PRINCIPALE
            const carImage = document.getElementById("carImage");
            const previewWrapper = document.getElementById("previewWrapper");
            const previewImg = document.getElementById("previewImg");

            carImage.addEventListener("change", function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.addEventListener("load", function() {
                        previewImg.setAttribute("src", this.result);
                        previewWrapper.style.display = "block";
                    });
                    reader.readAsDataURL(file);
                } else {
                    previewWrapper.style.display = "none";
                }
            });

            // 2. APERÇU MULTI-IMAGES SECONDAIRES
            const galleryImages = document.getElementById("galleryImages");
            const galleryWrapper = document.getElementById("galleryWrapper");
            const galleryPreviewContainer = document.getElementById("galleryPreviewContainer");

            galleryImages.addEventListener("change", function() {
                galleryPreviewContainer.innerHTML = ""; // Vider l'ancien aperçu
                const files = this.files;

                if (files.length > 0) {
                    galleryWrapper.style.display = "block";
                    Array.from(files).forEach(file => {
                        const reader = new FileReader();
                        reader.addEventListener("load", function() {
                            const img = document.createElement("img");
                            img.setAttribute("src", this.result);
                            galleryPreviewContainer.appendChild(img);
                        });
                        reader.readAsDataURL(file);
                    });
                } else {
                    galleryWrapper.style.display = "none";
                }
            });

            // 3. SÉCURISATION DES SAISIES AU MOMENT DE L'ENVOI
            const carForm = document.getElementById("carForm");
            const carAnnee = document.getElementById("carAnnee");
            const carPrix = document.getElementById("carPrix");

            carForm.addEventListener("submit", function(event) {
                const anneeValue = parseInt(carAnnee.value);
                const prixValue = parseFloat(carPrix.value);
                const anneeActuelle = new Date().getFullYear();

                if (anneeValue < 1900 || anneeValue > (anneeActuelle + 1)) {
                    alert("⚠️ Année incorrecte ! Renseigne une année valide pour le véhicule.");
                    event.preventDefault();
                    carAnnee.focus();
                    return;
                }

                if (prixValue < 0) {
                    alert("⚠️ Le prix ne peut pas être négatif, bro !");
                    event.preventDefault();
                    carPrix.focus();
                    return;
                }
            });
        });
    </script>
</body>
</html>