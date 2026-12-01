<?php
/* ============================================================
   admin/connexion.php — Connexion de l'administrateur
   Table : admin
   ============================================================ */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../include/connect.php';   // fournit $inscrit (PDO)

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* Déjà connecté : direction le tableau de bord */
if (($_SESSION['role'] ?? '') === 'admin' && !empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_admin'])) { $_SESSION['csrf_admin'] = bin2hex(random_bytes(32)); }

$erreur = '';
$email  = '';

/* Anti force brute simple : 5 essais, puis blocage 5 minutes */
$_SESSION['essais_admin'] = $_SESSION['essais_admin'] ?? 0;
$_SESSION['blocage_admin'] = $_SESSION['blocage_admin'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $mdp   = (string)($_POST['mdp'] ?? '');

    if (!hash_equals($_SESSION['csrf_admin'], (string)($_POST['csrf'] ?? ''))) {
        $erreur = 'Session expirée, rechargez la page.';
    } elseif ($_SESSION['blocage_admin'] > time()) {
        $erreur = 'Trop de tentatives. Réessayez dans quelques minutes.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $mdp === '') {
        $erreur = 'Saisissez une adresse e-mail et un mot de passe valides.';
    } else {
        try {
            $s = $inscrit->prepare("SELECT id, nom, prenom, email, password_hash FROM admin WHERE email = ? LIMIT 1");
            $s->execute([$email]);
            $adm = $s->fetch(PDO::FETCH_ASSOC);

            if ($adm && password_verify($mdp, $adm['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']     = (int)$adm['id'];
                $_SESSION['role']         = 'admin';
                $_SESSION['admin_nom']    = $adm['nom'];
                $_SESSION['admin_prenom'] = $adm['prenom'];
                $_SESSION['admin_email']  = $adm['email'];
                $_SESSION['essais_admin'] = 0;
                $_SESSION['blocage_admin'] = 0;
                header('Location: index.php');
                exit;
            }

            $_SESSION['essais_admin']++;
            if ($_SESSION['essais_admin'] >= 5) {
                $_SESSION['blocage_admin'] = time() + 300;
                $_SESSION['essais_admin']  = 0;
            }
            $erreur = 'E-mail ou mot de passe incorrect.';
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $erreur = 'Erreur de base de données.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Connexion — Administration Cérémonia</title>
<style>
  :root { --gold:#C9A227; --gold-deep:#8A6F26; --gold-light:#E8D48B; --champagne:#F5EDD8; --dark:#2A1B3D; --dark-2:#3E2A5A; --gray:#6B7280; --light:#FBF8F1; --border:#E8E1D0; }
  *, *::before, *::after { box-sizing: border-box; }
  body { margin:0; min-height:100vh; display:grid; place-items:center; padding:20px; font-family:'Segoe UI',system-ui,-apple-system,Roboto,Arial,sans-serif;
    color:var(--dark); background:linear-gradient(135deg,#1B112B,var(--dark) 45%,var(--dark-2) 80%,var(--gold-deep)); }
  .box { width:100%; max-width:410px; background:#fff; border-radius:18px; padding:34px 30px; box-shadow:0 24px 60px rgba(0,0,0,.35); }
  .brand { display:flex; align-items:center; justify-content:center; gap:10px; font-weight:800; font-size:1.3rem; margin-bottom:6px; }
  .mark { width:38px; height:38px; border-radius:10px; display:grid; place-items:center; background:linear-gradient(135deg,var(--gold),var(--gold-light)); }
  .brand b { color:var(--gold-deep); }
  .tag { font-size:.62rem; font-weight:800; letter-spacing:1px; text-transform:uppercase; padding:3px 8px; border-radius:6px; background:var(--gold); }
  p.sub { text-align:center; color:var(--gray); font-size:.88rem; margin:0 0 22px; }
  label { display:block; font-size:.8rem; font-weight:700; margin:14px 0 6px; }
  input { width:100%; height:46px; padding:0 14px; border:1px solid var(--border); border-radius:10px; background:var(--light); font-family:inherit; font-size:.95rem; color:var(--dark); }
  input:focus { outline:none; border-color:var(--gold); background:#fff; box-shadow:0 0 0 4px rgba(201,162,39,.18); }
  button { width:100%; height:46px; margin-top:22px; border:none; border-radius:10px; background:var(--gold); color:var(--dark); font-weight:800; font-size:.95rem; cursor:pointer; transition:all .2s ease; }
  button:hover { background:var(--dark); color:var(--gold-light); }
  .err { background:#FEF2F2; border:1px solid #FCA5A5; color:#B91C1C; padding:10px 14px; border-radius:10px; font-size:.84rem; font-weight:600; margin-bottom:6px; }
</style>
</head>
<body>
  <form class="box" method="post" novalidate>
    <div class="brand"><span class="mark">✦</span><span>Cérémo<b>nia</b></span><span class="tag">Admin</span></div>
    <p class="sub">Connectez-vous à l’espace d’administration</p>

    <?php if ($erreur): ?><div class="err" role="alert"><?= e($erreur) ?></div><?php endif; ?>

    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_admin']) ?>">

    <label for="email">Adresse e-mail</label>
    <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required autofocus>

    <label for="mdp">Mot de passe</label>
    <input id="mdp" name="mdp" type="password" autocomplete="current-password" required>

    <button type="submit">Se connecter</button>
  </form>
</body>
</html>