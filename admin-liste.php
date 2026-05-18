<?php
session_start();

// Protection de la page admin
if (!isset($_SESSION['admin_connecte'])) {
    header("Location: login.php");
    exit();
}

// Inclusion de la connexion BDD réparée et centralisée
require_once 'db.php';

// --- TRAITEMENT DU CHANGEMENT DE STATUT (VALIDER / REFUSER) ---
$msg_statut = "";
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_voiture = intval($_GET['id']);
    $action = $_GET['action'];
    $nouveau_statut = "";

    if ($action === 'valider') { $nouveau_statut = 'validée'; }
    elseif ($action === 'refuser') { $nouveau_statut = 'refusée'; }

    if (!empty($nouveau_statut)) {
        $stmt_update = $conn->prepare("UPDATE voitures SET statut = ? WHERE id = ?");
        $stmt_update->bind_param("si", $nouveau_statut, $id_voiture);
        if ($stmt_update->execute()) {
            $msg_statut = "Le statut du véhicule #$id_voiture a été mis à jour avec succès !";
        }
        $stmt_update->close();
    }
}

// --- CALCUL DES COMPTEURS STATISTIQUES RÉELS ---
$total = $conn->query("SELECT COUNT(*) FROM voitures")->fetch_row()[0] ?? 0;
$valides = $conn->query("SELECT COUNT(*) FROM voitures WHERE statut = 'validée'")->fetch_row()[0] ?? 0;
$attente = $conn->query("SELECT COUNT(*) FROM voitures WHERE statut = 'en_attente'")->fetch_row()[0] ?? 0;
$refusees = $conn->query("SELECT COUNT(*) FROM voitures WHERE statut = 'refusée'")->fetch_row()[0] ?? 0;

// Récupération de la liste complète des voitures du stock (de la plus récente à la plus ancienne)
$result = $conn->query("SELECT * FROM voitures ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion du Stock | BANTANDJÉ AUTO</title>
    <style>
        :root {
            --bg-dark: #070709;
            --card-bg: #111115;
            --red-neon: #ff1122;
            --border-color: #1e1e26;
        }
        body { background: var(--bg-dark); font-family: 'Segoe UI', Arial, sans-serif; color: #fff; margin: 0; padding: 0; }
        
        .dashboard-container { max-width: 1250px; margin: 40px auto; padding: 30px; background: var(--card-bg); border-radius: 12px; border: 1px solid var(--border-color); box-shadow: 0 15px 50px rgba(0,0,0,0.9); }
        
        /* HEADER */
        .dashboard-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--border-color); padding-bottom: 20px; margin-bottom: 35px; }
        .dashboard-header h2 { margin: 0; font-size: 24px; font-weight: 900; letter-spacing: 1px; }
        .red-text { color: var(--red-neon); text-shadow: 0 0 15px rgba(255, 17, 34, 0.4); }
        
        .btn-add { background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; transition: all 0.3s; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3); }
        .btn-add:hover { background: #218838; transform: translateY(-2px); }
        
        /* STATS CARDS GRID (4 compteurs alignés parfaitement) */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 35px; }
        .stat-card { background: #16161e; padding: 22px; border-radius: 8px; text-align: center; border: 1px solid var(--border-color); border-top: 4px solid #666; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-3px); border-color: #444; }
        .stat-card.total { border-top-color: #1a73e8; }
        .stat-card.vert { border-top-color: #28a745; }
        .stat-card.orange { border-top-color: #ff9f05; }
        .stat-card.rouge { border-top-color: var(--red-neon); }
        
        .stat-card h3 { margin: 0 0 10px 0; font-size: 13px; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        .stat-card .number { font-size: 38px; font-weight: 800; font-family: monospace; }

        /* SEARCH & ALERT */
        .search-container { margin-bottom: 25px; }
        .search-input { width: 100%; padding: 14px 20px; background: #15151d; border: 1px solid var(--border-color); color: white; border-radius: 6px; font-size: 15px; box-sizing: border-box; transition: all 0.3s; }
        .search-input:focus { border-color: var(--red-neon); box-shadow: 0 0 12px rgba(255, 17, 34, 0.2); outline: none; }
        .alert-statut { background: rgba(40, 167, 69, 0.15); color: #2EE763; border: 1px solid rgba(40, 167, 69, 0.3); padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: bold; }

        /* MULTI-STRUCTURE TABLE */
        table { width: 100%; border-collapse: collapse; background: #0e0e12; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); }
        th, td { padding: 16px 20px; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: #16161e; color: #aaa; text-transform: uppercase; font-size: 12px; letter-spacing: 1px; font-weight: 700; }
        
        .car-row { transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1); }
        .car-row.fade-out { opacity: 0; transform: scale(0.92) translateX(-40px); background: rgba(220, 53, 69, 0.15) !important; }
        tr:hover { background: #14141a; }
        
        .img-mini { width: 75px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #2a2a35; }
        
        /* BADGES */
        .badge { padding: 6px 12px; border-radius: 4px; font-size: 11px; font-weight: bold; text-transform: uppercase; display: inline-block; }
        .badge-valide { background: rgba(40, 167, 69, 0.15); color: #2EE763; border: 1px solid rgba(40, 167, 69, 0.3); }
        .badge-attente { background: rgba(255, 159, 5, 0.15); color: #FFAF25; border: 1px solid rgba(255, 159, 5, 0.3); }
        .badge-refuse { background: rgba(220, 53, 69, 0.15); color: #ff4444; border: 1px solid rgba(220, 53, 69, 0.3); }
        .badge-fuel { background: #22222a; color: #ccc; font-family: monospace; border: 1px solid #333; }

        /* ACTION LINKS & BUTTONS */
        .actions-links { display: flex; gap: 5px; align-items: center; }
        .actions-links a, .actions-links button { text-decoration: none; padding: 8px 12px; border-radius: 4px; font-size: 11px; font-weight: bold; border: none; cursor: pointer; transition: 0.2s; display: inline-block; }
        
        .btn-edit { background: #1a73e8; color: white; }
        .btn-edit:hover { background: #155cb4; }
        
        .btn-status-v { background: #28a745; color: white; }
        .btn-status-v:hover { background: #1e7e34; }
        
        .btn-status-r { background: #ff9f05; color: black; }
        .btn-status-r:hover { background: #d38200; }
        
        .btn-delete { background: rgba(220, 53, 69, 0.12); color: #ff4444; border: 1px solid rgba(220, 53, 69, 0.25); }
        .btn-delete:hover { background: #dc3545; color: white; }

        /* MODALE DESIGN CARBONE */
        .modal-overlay { position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(3,3,5,0.88); display: flex; align-items: center; justify-content: center; z-index: 2000; opacity: 0; pointer-events: none; transition: all 0.3s ease; }
        .modal-overlay.active { opacity: 1; pointer-events: auto; }
        .modal-box { background: #14141c; padding: 35px; border-radius: 10px; max-width: 420px; width: 90%; text-align: center; border: 1px solid #2a2a38; transform: translateY(20px); transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .modal-overlay.active .modal-box { transform: translateY(0); }
        .modal-box h3 { margin-top: 0; color: var(--red-neon); font-size: 22px; letter-spacing: 0.5px; }
        .modal-buttons { display: flex; justify-content: center; gap: 15px; margin-top: 30px; }
        .modal-btn { padding: 12px 24px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 14px; transition: 0.2s; }
        .btn-confirm { background: var(--red-neon); color: white; box-shadow: 0 4px 15px rgba(255,17,34,0.4); }
        .btn-confirm:hover { background: #cc0011; }
        .btn-cancel { background: #252530; color: #bbb; }
        .btn-cancel:hover { background: #353545; color: white; }

        /* RESPONSIVE MOBILE POUR L'ESPACE ADMIN */
        @media (max-width: 900px) {
            .dashboard-container { margin: 20px 12px; padding: 20px; }
            .dashboard-header { flex-direction: column; align-items: flex-start; gap: 18px; }
            .dashboard-header h2 { font-size: 20px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
            .search-input { padding: 12px 14px; }
            table { display: block; overflow-x: auto; }
            th, td { padding: 12px 14px; white-space: nowrap; }
            .img-mini { width: 60px; height: 40px; }
            .actions-links { flex-wrap: wrap; gap: 8px; }
            .actions-links a, .actions-links button { font-size: 10px; padding: 7px 10px; }
        }
        @media (max-width: 640px) {
            .stats-grid { grid-template-columns: 1fr; }
            .dashboard-container { padding: 18px; }
            .modal-box { width: 95%; padding: 22px; }
            .modal-btn { width: 100%; padding: 12px; }
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <h2>GESTION DU STOCK | <span class="red-text">BANTANDJÉ AUTO</span></h2>
            <div>
                <a href="admin.php" class="btn-add">+ Ajouter un véhicule</a>
                <a href="logout.php" style="color: #666; margin-left: 20px; text-decoration: none; font-size: 14px; font-weight: bold;">Déconnexion</a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total Véhicules</h3>
                <div class="number" id="count-total"><?php echo $total; ?></div>
            </div>
            <div class="stat-card vert">
                <h3>En Ligne (Validées)</h3>
                <div class="number" id="count-valides"><?php echo $valides; ?></div>
            </div>
            <div class="stat-card orange">
                <h3>En Attente</h3>
                <div class="number" id="count-attente"><?php echo $attente; ?></div>
            </div>
            <div class="stat-card rouge">
                <h3>Refusées</h3>
                <div class="number" id="count-refusees"><?php echo $refusees; ?></div>
            </div>
        </div>

        <?php if(!empty($msg_statut)): ?>
            <div class="alert-statut"><?php echo $msg_statut; ?></div>
        <?php endif; ?>

        <div class="search-container">
            <input type="text" id="searchInput" class="search-input" placeholder="🔍 Rechercher rapidement par marque, modèle, carburant, statut...">
        </div>

        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Marque</th>
                    <th>Modèle</th>
                    <th>Année</th>
                    <th>Prix</th>
                    <th>Carburant</th>
                    <th>Statut</th>
                    <th>Actions Gestionnaire</th>
                </tr>
            </thead>
            <tbody id="carTableBody">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="car-row" id="row-<?php echo $row['id']; ?>" data-id="<?php echo $row['id']; ?>" data-statut="<?php echo $row['statut']; ?>">
                            <td><img src="uploads/<?php echo htmlspecialchars($row['image'] ?? ''); ?>" class="img-mini"></td>
                            <td><strong><?php echo strtoupper(htmlspecialchars($row['marque'] ?? '')); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['modele'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['annee'] ?? ''); ?></td>
                            <td style="font-weight: bold; font-family: monospace; color: #eee;"><?php echo number_format($row['prix'] ?? 0, 0, ',', ' '); ?> GNF</td>
                            <td><span class="badge badge-fuel"><?php echo htmlspecialchars($row['carburant'] ?? 'Essence'); ?></span></td>
                            <td>
                                <?php if($row['statut'] === 'validée'): ?>
                                    <span class="badge badge-valide">Validée</span>
                                <?php elseif($row['statut'] === 'refusée'): ?>
                                    <span class="badge badge-refuse">Refusée</span>
                                <?php else: ?>
                                    <span class="badge badge-attente">En attente</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-links">
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn-edit">Modifier</a>
                                
                                <?php if($row['statut'] !== 'validée'): ?>
                                    <a href="admin-liste.php?action=valider&id=<?php echo $row['id']; ?>" class="btn-status-v" title="Mettre en ligne">Valider</a>
                                <?php endif; ?>
                                <?php if($row['statut'] === 'en_attente'): ?>
                                    <a href="admin-liste.php?action=refuser&id=<?php echo $row['id']; ?>" class="btn-status-r" title="Refuser l'annonce">Refuser</a>
                                <?php endif; ?>

                                <button class="btn-delete js-delete-btn" data-id="<?php echo $row['id']; ?>">Supprimer</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #555; padding: 50px; font-weight: bold;">Aucun véhicule présent dans la base de données.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="modal-overlay" id="deleteModal">
        <div class="modal-box">
            <h3>⚠️ RETRAIT DÉFINITIF</h3>
            <p style="color: #aaa; font-size: 15px; line-height: 1.6;">Êtes-vous sûr de vouloir supprimer définitivement ce véhicule du stock ainsi que l'ensemble de ses photos associées ?</p>
            <div class="modal-buttons">
                <button class="modal-btn btn-cancel" id="modalCancelBtn">Annuler</button>
                <button class="modal-btn btn-confirm" id="modalConfirmBtn">Confirmer la suppression</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            
            // 1. RECHERCHE DYNAMIQUE LIVE SANS RECHARGEMENT
            const searchInput = document.getElementById("searchInput");
            const carRows = document.querySelectorAll(".car-row");

            searchInput.addEventListener("input", function() {
                const searchTxt = this.value.toLowerCase().trim();
                carRows.forEach(row => {
                    row.textContent.toLowerCase().includes(searchTxt) ? row.style.display = "" : row.style.display = "none";
                });
            });

            // 2. SUPPRESSION ASYNCHRONE FETCH API AJAX
            const deleteButtons = document.querySelectorAll(".js-delete-btn");
            const deleteModal = document.getElementById("deleteModal");
            const modalCancelBtn = document.getElementById("modalCancelBtn");
            const modalConfirmBtn = document.getElementById("modalConfirmBtn");
            
            let activeIdToDelete = null;

            deleteButtons.forEach(btn => {
                btn.addEventListener("click", function() {
                    activeIdToDelete = this.getAttribute("data-id");
                    deleteModal.classList.add("active");
                });
            });

            modalCancelBtn.addEventListener("click", () => deleteModal.classList.remove("active"));

            modalConfirmBtn.addEventListener("click", function() {
                if(!activeIdToDelete) return;

                deleteModal.classList.remove("active");

                // Envoi de la requête asynchrone vers delete_ajax.php
                fetch(`delete_ajax.php?id=${activeIdToDelete}`)
                    .then(response => response.json())
                    .then(data => {
                        if(data.success) {
                            const targetRow = document.getElementById(`row-${activeIdToDelete}`);
                            const statusType = targetRow.getAttribute("data-statut");

                            // Lancement de l'animation CSS
                            targetRow.classList.add("fade-out");

                            // Retrait physique de la ligne après l'animation et mise à jour live des compteurs
                            setTimeout(() => {
                                targetRow.remove();
                                
                                const totalCount = document.getElementById("count-total");
                                const validesCount = document.getElementById("count-valides");
                                const attenteCount = document.getElementById("count-attente");
                                const refuseesCount = document.getElementById("count-refusees");

                                totalCount.textContent = parseInt(totalCount.textContent) - 1;
                                if (statusType === 'validée') {
                                    validesCount.textContent = parseInt(validesCount.textContent) - 1;
                                } else if (statusType === 'en_attente') {
                                    attenteCount.textContent = parseInt(attenteCount.textContent) - 1;
                                } else if (statusType === 'refusée') {
                                    refuseesCount.textContent = parseInt(refuseesCount.textContent) - 1;
                                }
                            }, 500);

                        } else {
                            alert("Erreur de traitement : " + data.message);
                        }
                    })
                    .catch(error => {
                        console.error("Erreur technique Ajax:", error);
                        alert("Impossible de joindre le serveur local.");
                    });
            });
        });
    </script>
</body>
</html>