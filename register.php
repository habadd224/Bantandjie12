<?php
session_start();
require_once 'db.php';

$erreur = "";
$succes = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $password = trim($_POST['password']);
    $role = $_POST['role'] ?? 'acheteur'; 

    if (!empty($nom) && !empty($prenom) && !empty($email) && !empty($telephone) && !empty($password)) {
        
        // 1. Vérification si l'email existe déjà
        $stmt_check = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $erreur = "Cet email est déjà associé à un compte.";
            $stmt_check->close();
        } else {
            $stmt_check->close();
            
            // 2. Sécurisation du mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // 3. Insertion des 5 informations + le rôle
            $stmt_ins = $conn->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt_ins) {
                $stmt_ins->bind_param("ssssss", $nom, $prenom, $email, $telephone, $password_hash, $role);
                if ($stmt_ins->execute()) {
                    $succes = "Compte créé avec succès ! Vous pouvez maintenant vous connecter.";
                } else {
                    $erreur = "Erreur technique lors de l'enregistrement.";
                }
                $stmt_ins->close();
            } else {
                $erreur = "Erreur de structure SQL (Vérifiez la table utilisateurs).";
            }
        }
    } else {
        $erreur = "Veuillez remplir tous les champs du formulaire.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BANTANDJÉ AUTO | Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { --bg-light: #f4f6f9; --text-main: #1a1a24; --red-neon: #ff001e; --border-color: #e2e8f0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--bg-light); font-family: 'Montserrat', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .register-box { background: #fff; width: 100%; max-width: 420px; padding: 30px; border-radius: 8px; border: 1px solid var(--border-color); box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
        .logo { text-align: center; font-weight: 900; font-size: 20px; text-transform: uppercase; margin-bottom: 20px; }
        .logo span { color: var(--red-neon); }
        .error-msg { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-bottom: 15px; text-align: center; }
        .success-msg { background: #dcfce7; color: #15803d; padding: 10px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-bottom: 15px; text-align: center; }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .form-group { margin-bottom: 12px; display: flex; flex-direction: column; gap: 4px; }
        label { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .form-control { padding: 11px; border: 1px solid var(--border-color); border-radius: 6px; font-family: inherit; font-size: 13px; outline: none; background: #fff; }
        
        .btn-submit { background: var(--text-main); color: #fff; border: none; width: 100%; padding: 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; cursor: pointer; margin-top: 10px; }
        .btn-submit:active { background: var(--red-neon); }
        .switch-link { text-align: center; margin-top: 15px; font-size: 12px; color: #64748b; }
        .switch-link a { color: var(--text-main); font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>

    <div class="register-box">
        <div class="logo" onclick="window.location.href='index.php'">BANTANDJÉ <span>AUTO</span></div>
        
        <?php if(!empty($erreur)): ?>
            <div class="error-msg"><?php echo $erreur; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($succes)): ?>
            <div class="success-msg"><?php echo $succes; ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" class="form-control" placeholder="Mamadou" required>
                </div>
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" class="form-control" placeholder="Diallo" required>
                </div>
            </div>

            <div class="form-group">
                <label>Numéro de Téléphone</label>
                <input type="tel" name="telephone" class="form-control" placeholder="+224 6XX XX XX XX" required>
            </div>

            <div class="form-group">
                <label>Adresse Email</label>
                <input type="email" name="email" class="form-control" placeholder="exemple@mail.com" required>
            </div>

            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" class="form-control" placeholder="Créer votre mot de passe" required>
            </div>

            <div class="form-group">
                <label>Type de profil</label>
                <select name="role" class="form-control">
                    <option value="acheteur">Je souhaite acheter</option>
                    <option value="vendeur">Je souhaite vendre</option>
                </select>
            </div>

            <button type="submit" class="btn-submit">Créer mon compte</button>
        </form>

        <div class="switch-link">
            Déjà un compte ? <a href="login.php">Se connecter</a>
        </div>
    </div>

</body>
</html>