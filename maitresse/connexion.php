<?php
/* =====================================================================
   maitresse/connexion.php - La fenêtre de connexion de la maîtresse
   Défi 1. Page autonome (elle n'est pas incluse par index.php).
   GET  : on affiche le formulaire.
   POST : on vérifie l'identifiant et le mot de passe.
   ===================================================================== */

require __DIR__ . '/session.php';
include "../connection.php";

/* Déjà connectée : inutile de se reconnecter */
if (isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$login  = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $mdp   = $_POST['mdp'] ?? '';           // pas de trim : un espace peut faire partie du mot de passe

    /* 1. On cherche le compte (requête préparée : pas d'injection SQL) */
    $Req = $bdd->prepare("SELECT LoginMaitresse, MdpMaitresse
                          FROM MAITRESSE WHERE LoginMaitresse = ?");
    $Req->execute([$login]);
    $compte = $Req->fetch();

    /* 2. password_verify() recalcule le hash du mot de passe tapé
          et le compare à celui de la base. */
    if ($compte && password_verify($mdp, $compte['MdpMaitresse'])) {
        session_regenerate_id(true);            // nouveau numéro de session après la connexion
        $_SESSION['maitresse'] = $compte['LoginMaitresse'];
        header('Location: index.php');
        exit;
    }

    /* 3. Même message si l'identifiant OU le mot de passe est faux :
          on ne dit pas à un pirate quel identifiant existe. */
    $erreur = 'Identifiant ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bibliothèque CP - Connexion de la maîtresse</title>
  <link rel="icon" href="../images/accueil.png">
  <link rel="stylesheet" href="../styles.css">
  <style>
    /* La fenêtre de connexion : une carte centrée sur la page */
    body.connexion {
      min-height: 100vh; margin: 0;
      display: flex; align-items: center; justify-content: center;
      background: linear-gradient(135deg, #2f5496, #1f8a70);
      font-family: system-ui, Arial, sans-serif;
    }
    .fenetre {
      width: min(380px, 92vw); background: #fff; border-radius: 14px;
      box-shadow: 0 12px 32px rgba(0, 0, 0, .25); overflow: hidden;
    }
    .fenetre header { background: #2f5496; color: #fff; text-align: center; padding: 18px 20px 14px; }
    .fenetre header h1 { margin: 0; font-size: 1.5rem; }
    .fenetre header p  { margin: 4px 0 0; opacity: .85; }
    .fenetre form { display: grid; gap: 8px; padding: 22px 26px 8px; }
    .fenetre label { font-weight: bold; color: #333; }
    .fenetre input {
      font-size: 1rem; padding: 10px 12px; border: 1px solid #bbb; border-radius: 8px;
    }
    .fenetre input:focus { outline: 3px solid #8fb3ff; border-color: #2f5496; }
    .fenetre button {
      margin-top: 10px; padding: 11px; font-size: 1rem; font-weight: bold; color: #fff;
      background: #1f8a70; border: 0; border-radius: 8px; cursor: pointer;
    }
    .fenetre button:hover { background: #176b57; }
    .fenetre .erreur {
      margin: 0; padding: 8px 10px; color: #a40000; background: #fdecea;
      border: 1px solid #e0a0a0; border-radius: 8px;
    }
    .fenetre .retour { display: block; text-align: center; padding: 12px 0 18px; color: #2f5496; }
  </style>
</head>
<body class="connexion">

  <div class="fenetre">
    <header>
      <h1>Bibliothèque CP</h1>
      <p>👩‍🏫 Espace de la maîtresse</p>
    </header>

    <form action="connexion.php" method="post">
      <?php if ($erreur != '') { ?>
        <p class="erreur"><?php echo htmlspecialchars($erreur); ?></p>
      <?php } ?>

      <label for="login">Identifiant</label>
      <input type="text" id="login" name="login" required autofocus
             autocomplete="username" maxlength="45"
             value="<?php echo htmlspecialchars($login); ?>">

      <label for="mdp">Mot de passe</label>
      <input type="password" id="mdp" name="mdp" required
             autocomplete="current-password">

      <button type="submit">Se connecter</button>
    </form>

    <a class="retour" href="../">‹ Retour à la partie élèves</a>
  </div>

</body>
</html>
