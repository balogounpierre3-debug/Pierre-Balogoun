<?php
/* ============================================================
   login.php — Connexion (version autonome)
   Layout deux colonnes : formulaire à gauche, marque à droite.
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Helper d'échappement local. */
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* Connexion BDD */
require('../include/connect.php');

$page_title = 'Connexion';

$errors    = [];
$old_email = '';

/* ---------- Traitement du formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_email = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $remember  = isset($_POST['remember']);

    if (!filter_var($old_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }

    if (empty($errors)) {
        try {
            $stmt = $inscrit->prepare('SELECT * FROM prestataire WHERE email = ? LIMIT 1');
            $stmt->execute([$old_email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            /* Vérifications : utilisateur existe + hash valide + mot de passe OK */
            if (
                !$user ||
                empty($user['password_hash']) ||
                !password_verify($password, $user['password_hash'])
            ) {
                /* Message volontairement neutre (anti-énumération) */
                $errors[] = 'E-mail ou mot de passe incorrect.';
            } else {
                /* ---------- Authentification réussie ---------- */
                session_regenerate_id(true);

                $_SESSION['connecte']    = true;
                $_SESSION['user_id']     = (int)$user['id'];
                $_SESSION['user_email']  = $user['email'];
                $_SESSION['user_prenom'] = $user['prenom'] ?? '';
                $_SESSION['user_nom']    = $user['nom']    ?? '';

                /* 🔑 IMPORTANT : synchronise le flag "profil à compléter"
                   pour que les pages protégées (index.php, etc.) sachent
                   si l'utilisateur doit encore passer par completer.php. */
                $_SESSION['profil_a_completer'] = ($user['statut'] === 'incomplet');

                /* Cookie "Se souvenir" (30 jours)
                   NOTE : pour une vraie fonctionnalité, il faut :
                   1) générer un token
                   2) stocker hash('sha256', $token) dans une table remember_tokens
                   3) vérifier ce token à chaque visite si pas de session active.
                   Ici on se contente de poser le cookie — sans backend associé,
                   il ne sert à rien. */
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember', $token, [
                        'expires'  => time() + 30 * 24 * 3600,
                        'path'     => '/',
                        'secure'   => !empty($_SERVER['HTTPS']),
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                /* ---------- Redirection selon le statut ---------- */
                if ($user['statut'] === 'incomplet') {
                    /* Profil incomplet → DOIT compléter avant tout */
                    header('Location: completer.php');
                } else {
                    /* en_attente, valide, refuse, autre → dashboard */
                    header('Location: index.php');
                }
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Erreur serveur, veuillez réessayer.';
            /* En prod : error_log($e->getMessage()); */
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> — Cérémonia</title>
  <style>
    /* ---------- Variables de thème ---------- */
    :root {
      --purple:    #2A1B3D;
      --purple-2:  #1A1029;
      --gold:      #C9A227;
      --gold-deep: #8A6F26;
      --gold-soft: #E8D48B;
      --gray:      #6B7280;
      --border:    #E8E1D0;
      --bg:        #FAF7EF;
      --card:      #FFFFFF;
    }

    /* ---------- Reset + base ---------- */
    *, *::before, *::after { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--purple);
      line-height: 1.5;
      min-height: 100vh;
    }

    /* ---------- Layout deux colonnes ---------- */
    .login-layout {
      display: grid;
      grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
      min-height: 100vh;
    }

    .login-left {
      padding: 50px clamp(24px, 5vw, 80px) 60px;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      overflow-y: auto;
    }

    /* ---------- Panneau de marque (droite) ---------- */
    .login-right {
      background: linear-gradient(160deg, var(--purple) 0%, var(--purple-2) 100%);
      color: #fff;
      padding: 60px clamp(32px, 5vw, 80px);
      display: flex;
      flex-direction: column;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }
    .login-right::before,
    .login-right::after {
      content: '';
      position: absolute;
      border-radius: 50%;
      pointer-events: none;
    }
    .login-right::before {
      width: 480px; height: 480px;
      border: 1px solid rgba(201, 162, 39, .18);
      top: -160px; right: -140px;
    }
    .login-right::after {
      width: 340px; height: 340px;
      border: 1px solid rgba(201, 162, 39, .12);
      bottom: -110px; left: -110px;
    }

    .brand-mark {
      position: relative;
      z-index: 1;
      max-width: 440px;
    }
    .brand-label {
      display: inline-block;
      font-size: .72rem;
      letter-spacing: .32em;
      text-transform: uppercase;
      color: var(--gold);
      margin-bottom: 26px;
      padding-left: 44px;
      position: relative;
    }
    .brand-label::before {
      content: '';
      position: absolute;
      left: 0; top: 50%;
      width: 32px; height: 1px;
      background: var(--gold);
    }
    .brand-name {
      font-family: Georgia, 'Times New Roman', serif;
      font-size: clamp(2.8rem, 5vw, 4.4rem);
      font-weight: 400;
      line-height: 1;
      letter-spacing: -0.015em;
      margin: 0 0 22px;
    }
    .brand-name span {
      background: linear-gradient(135deg, #F4E4A8 0%, #C9A227 55%, #8A6F26 100%);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      display: inline-block;
    }
    .brand-tagline {
      font-size: 1.02rem;
      color: rgba(255, 255, 255, .72);
      line-height: 1.7;
      max-width: 380px;
      margin: 0 0 44px;
    }
    .brand-features {
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 18px;
    }
    .brand-features li {
      display: flex;
      align-items: center;
      gap: 14px;
      color: rgba(255, 255, 255, .85);
      font-size: .92rem;
    }
    .feature-ico {
      width: 32px; height: 32px;
      border-radius: 50%;
      background: rgba(201, 162, 39, .15);
      border: 1px solid rgba(201, 162, 39, .4);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--gold-soft);
      font-size: .8rem;
      flex-shrink: 0;
    }

    /* ---------- Composants communs ---------- */
    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 16px;
      box-shadow: 0 6px 24px rgba(42, 27, 61, 0.06);
    }
    .btn-gold {
      background: var(--gold);
      color: #fff;
      border: none;
      border-radius: 10px;
      font-weight: 700;
      cursor: pointer;
      transition: background .15s, transform .05s;
    }
    .btn-gold:hover { background: var(--gold-deep); }
    .btn-gold:active { transform: translateY(1px); }
    .btn-gold:disabled { opacity: .6; cursor: not-allowed; }

    .page-title { max-width: 640px; margin: 0 auto 24px; }
    .page-title h1 {
      font-family: Georgia, 'Times New Roman', serif;
      font-size: 1.8rem;
      color: var(--purple);
      margin: 0 0 6px;
    }
    .crumbs { font-size: .85rem; color: var(--gray); }
    .crumbs b { color: var(--gold-deep); }

    /* ---------- Form ---------- */
    .login-wrap { max-width: 640px; margin: 0 auto; }
    .login-card { padding: 34px 32px; }
    .login-card h2 {
      font-family: Georgia, 'Times New Roman', serif;
      font-size: 1.5rem;
      color: var(--purple);
      margin: 0 0 6px;
    }
    .login-card p.sub { color: var(--gray); font-size: .9rem; margin: 0 0 26px; }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media (max-width: 560px) { .form-grid { grid-template-columns: 1fr; } }

    .form-field { margin-bottom: 0; }
    .form-field.full { grid-column: 1 / -1; }
    .form-field label {
      display: block; font-size: .82rem; font-weight: 700;
      color: var(--purple); margin-bottom: 6px;
    }
    .form-field .hint { font-size: .75rem; color: #9A9384; margin-top: 5px; }
    .form-field input[type="email"],
    .form-field input[type="password"] {
      width: 100%; padding: 12px 14px;
      border: 1px solid var(--border); border-radius: 10px;
      font-size: .95rem; background: #fff;
      transition: border-color .15s, box-shadow .15s;
    }
    .form-field input:focus {
      outline: none; border-color: var(--gold);
      box-shadow: 0 0 0 3px rgba(201, 162, 39, .15);
    }

    .form-section-title {
      grid-column: 1 / -1;
      font-family: Georgia, 'Times New Roman', serif;
      font-size: 1rem;
      font-weight: 700;
      color: var(--gold-deep);
      border-top: 1px dashed var(--border);
      padding-top: 18px;
      margin-top: 6px;
    }

    /* ---------- Ligne "Se souvenir / Mot de passe oublié" ---------- */
    .form-row {
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px; flex-wrap: wrap;
      margin: 22px 0 22px; font-size: .85rem; color: var(--gray);
    }
    .form-row label {
      display: flex; align-items: center; gap: 8px; cursor: pointer;
    }
    .form-row a { color: var(--gold-deep); font-weight: 700; text-decoration: none; }
    .form-row a:hover { text-decoration: underline; }

    .btn-block { width: 100%; padding: 13px; font-size: .95rem; }

    .alert { padding: 12px 16px; border-radius: 10px; font-size: .87rem; margin-bottom: 18px; }
    .alert-error { background: #FDECEC; color: #9B1C1C; border: 1px solid #F5C2C2; }
    .alert-error ul { margin: 0; padding-left: 18px; }

    .divider {
      display: flex; align-items: center; gap: 14px;
      color: #B7B0A1; font-size: .78rem; margin: 24px 0;
    }
    .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

    .login-foot { text-align: center; font-size: .85rem; color: var(--gray); margin-top: 22px; }
    .login-foot a { color: var(--gold-deep); font-weight: 700; text-decoration: none; }
    .login-foot a:hover { text-decoration: underline; }

    /* ---------- Responsive ---------- */
    @media (max-width: 960px) {
      .login-layout { grid-template-columns: 1fr; }
      .login-right { padding: 50px 32px; min-height: auto; order: 2; }
      .brand-name { font-size: 2.6rem; }
      .brand-tagline { margin-bottom: 28px; }
    }
    @media (max-width: 600px) {
      .brand-features { display: none; }
      .login-left { padding: 32px 20px 44px; }
      .login-card { padding: 26px 20px; }
    }
  </style>
</head>
<body>

  <div class="login-layout">

    <!-- ================= Colonne gauche : formulaire ================= -->
    <main class="login-left">

      <div class="page-title">
        <h1>Connexion</h1>
        <div class="crumbs">Cérémonia › <b>Mon espace</b></div>
      </div>

      <div class="login-wrap">
        <div class="card login-card">
          <h2>Bon retour</h2>
          <p class="sub">Connectez-vous pour accéder à votre tableau de bord.</p>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
              <ul>
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <!-- ✅ CORRECTION : action="login.php" (au lieu de "Connexion.php") -->
          <form method="post" action="connexion.php" >
            <div class="form-grid">

              <!-- Identifiants -->
              <div class="form-field full">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email"
                       placeholder="vous@exemple.fr"
                       value="<?= e($old_email) ?>"
                       autocomplete="email" autofocus required>
              </div>

              <div class="form-field full">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password"
                       placeholder="••••••••"
                       autocomplete="current-password" required minlength="6">
                <div class="hint">6 caractères minimum.</div>
              </div>

            </div>

            <div class="form-row">
              <label><input type="checkbox" name="remember" value="1"> Se souvenir de moi</label>
              <a href="mot-de-passe-oublie.php">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn-gold btn-block" id="suBtn">Se connecter</button>
          </form>

          <div class="divider">ou</div>

          <p class="login-foot">
            Pas encore de compte ? <a href="inscription.php">Créer un compte</a>
          </p>
        </div>
      </div>
    </main>

    <!-- ================= Colonne droite : marque ================= -->
    <aside class="login-right" aria-label="Présentation de Cérémonia">
      <div class="brand-mark">
        <span class="brand-label">Plateforme événementielle</span>
        <h2 class="brand-name"><span>Cérémonia</span></h2>
        <p class="brand-tagline">
          Retrouvez vos réservations, vos paiements et vos analyses
          en un seul endroit, pensé pour les professionnels de l'événement.
        </p>

        <ul class="brand-features">
          <li><span class="feature-ico">✦</span> Gestion complète des réservations</li>
          <li><span class="feature-ico">✦</span> Tableau de bord et analyses en temps réel</li>
          <li><span class="feature-ico">✦</span> Suivi des paiements et des acomptes</li>
        </ul>
      </div>
    </aside>

  </div>

  <script>
    /* Anti double-clic : désactive le bouton après soumission valide */
    document.getElementById('submitBtn').addEventListener('click', function () {
      var f = this.form;
      if (f.checkValidity()) {
        this.disabled = true;
        this.textContent = 'Connexion…';
      }
    });
  </script>

</body>
</html>