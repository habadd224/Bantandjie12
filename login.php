<?php
session_start();
require_once 'db.php';

$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // On récupère la saisie (qui peut être un email ou un nom/prénom)
    $identifiant = trim($_POST['identifiant']);
    $password = trim($_POST['password']);

    if (!empty($identifiant) && !empty($password)) {
        
        // REQUÊTE UNIFIÉE : On cherche si la saisie correspond à l'email OU au prénom/nom
        // s.bind_param prendra deux fois la variable pour vérifier les deux côtés
        $stmt = $conn->prepare("SELECT id, prenom, nom, mot_de_passe, role FROM utilisateurs WHERE email = ? OR nom = ? OR prenom = ?");
        
        if ($stmt) {
            // On lie l'identifiant aux trois paramètres "?" de la requête SQL
            $stmt->bind_param("sss", $identifiant, $identifiant, $identifiant);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $stmt->bind_result($id, $prenom, $nom, $hashed_password, $role);
                $stmt->fetch();
                
                // Vérification sécurisée du mot de passe crypté
                if (password_verify($password, $hashed_password)) {
                    $_SESSION['user_id'] = $id;
                    $_SESSION['user_prenom'] = $prenom;
                    $_SESSION['user_nom'] = $nom;
                    $_SESSION['role'] = $role;

                    // Définir l'accès administrateur uniquement pour le propriétaire du site
                    if ($role === 'admin') {
                        $_SESSION['admin_connecte'] = true;
                    } else {
                        unset($_SESSION['admin_connecte']);
                    }
                    
                    // Redirection automatique vers l'accueil une fois connecté
                    header("Location: index.php");
                    exit();
                } else {
                    $erreur = "Mot de passe incorrect.";
                }
            } else {
                $erreur = "Aucun compte trouvé avec ces identifiants.";
            }
            $stmt->close();
        } else {
            $erreur = "Erreur de communication avec la base de données. Vérifiez votre table 'utilisateurs'.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BANTANDJÉ AUTO | Espace Utilisateur</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-light: #f4f6f9;
            --text-main: #1a1a24;
            --red-neon: #ff001e;
            --border-color: #e2e8f0;
            --text-muted: #64748b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            background: var(--bg-light); 
            font-family: 'Montserrat', sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            padding: 20px; 
        }
        
        .login-card {
            background: #ffffff;
            width: 100%;
            max-width: 420px;
            padding: 40px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
        }

        .logo-area {
            text-align: center;
            margin-bottom: 10px;
        }
        .logo-box {
            display: inline-block;
            border: 2px solid var(--text-main);
            padding: 6px 15px;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 16px;
            letter-spacing: 0.5px;
        }
        .logo-box span { color: var(--red-neon); }
        
        .sub-title {
            text-align: center;
            font-size: 10px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--text-muted);
            letter-spacing: 1.5px;
            margin-bottom: 30px;
        }

        /* Système d'onglets conforme à ton interface */
        .tabs-header {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 25px;
            text-align: center;
        }
        .tab-item {
            padding: 12px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            text-decoration: none;
            cursor: pointer;
        }
        .tab-item.active {
            color: var(--text-main);
            border-bottom: 2px solid var(--red-neon);
        }

        .error-box {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #fca5a5;
        }

        .form-group {
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.5px;
        }
        .form-control {
            width: 100%;
            padding: 13px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            background: #f8fafc;
            transition: border-color 0.2s;
        }
        .form-control:focus {
            border-color: var(--text-main);
            background: #fff;
        }

        .btn-connect {
            width: 100%;
            background: var(--text-main);
            color: #ffffff;
            border: none;
            padding: 15px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            cursor: pointer;
            margin-top: 10px;
            letter-spacing: 0.5px;
            transition: background 0.2s;
        }
        .btn-connect:active {
            background: var(--red-neon);
        }

        .back-home {
            display: block;
            text-align: center;
            margin-top: 25px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--text-muted);
            text-decoration: none;
            letter-spacing: 0.5px;
        }
        .back-home:hover { color: var(--text-main); }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="logo-area">
            <div class="logo-box">BANTANDJÉ <span>AUTO</span></div>
        </div>
        <div class="sub-title">Espace Utilisateur</div>

        <div class="tabs-header">
            <div class="tab-item active">Connexion</div>
            <a href="register.php" class="tab-item">Créer un compte</a>
        </div>
        
        <?php if(!empty($erreur)): ?>
            <div class="error-box"><?php echo $erreur; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label>Nom d'utilisateur ou Email</label>
                <input type="text" name="identifiant" class="form-control" placeholder="Entrez votre nom ou email" required>
            </div>
            
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••••••" required>
            </div>

            <button type="submit" class="btn-connect">Se connecter</button>
        </form>

        <a href="index.php" class="back-home">← Retourner à la vitrine d'accueil</a>
    </div>

</body>
</html>