<?php
/* ============================================================
   inscription.php — Création de compte (version autonome)
   Layout deux colonnes : formulaire à gauche, marque à droite.
   Après succès → redirection OBLIGATOIRE vers completer.php
   Statut par défaut à l'inscription : 'incomplet'
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION["connecte"]) || $_SESSION["connecte"] !== true) {
  
  }
  else{
      header("Location:completer.php");
    exit();
  }
/* Helper d'échappement local. */
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* Connexion BDD (doit définir $inscrit — PDO) */
require('../include/connect.php');

$page_title = 'Inscription';

$errors = [];
$old    = [
    'prenom'    => '',
    'nom'       => '',
    'email'     => '',
    'telephone' => '',
];

/* ---------- Traitement du formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';
    $cgu       = isset($_POST['cgu']);

    /* ---------- Identité ---------- */
    if ($old['prenom'] === '') {
        $errors[] = 'Le prénom est obligatoire.';
    } elseif (mb_strlen($old['prenom']) > 80) {
        $errors[] = 'Le prénom ne doit pas dépasser 80 caractères.';
    }

    if ($old['nom'] === '') {
        $errors[] = 'Le nom est obligatoire.';
    } elseif (mb_strlen($old['nom']) > 80) {
        $errors[] = 'Le nom ne doit pas dépasser 80 caractères.';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    } elseif (mb_strlen($old['email']) > 190) {
        $errors[] = 'Adresse e-mail trop longue.';
    }

    if ($old['telephone'] !== '' && !preg_match('/^[0-9 +().-]{6,20}$/', $old['telephone'])) {
        $errors[] = 'Numéro de téléphone invalide.';
    }

    /* ---------- Mot de passe ---------- */
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    }
    if ($password !== $password2) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (!$cgu) {
        $errors[] = 'Vous devez accepter les conditions d\'utilisation.';
    }

    /* ---------- Enregistrement ---------- */
    if (empty($errors)) {
        try {
            /* Vérifier que l'e-mail n'existe pas déjà */
            $check = $inscrit->prepare('SELECT id FROM prestataire WHERE email = ?');
            $check->execute([$old['email']]);
            if ($check->fetch()) {
                $errors[] = 'Un compte existe déjà avec cet e-mail.';
            }

            if (empty($errors)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                /* Le statut par défaut à l'inscription est 'incomplet'.
                   On le force explicitement ici pour être sûr. */
                $sql = "INSERT INTO prestataire
                            (email, password_hash, prenom, nom, telephone, statut)
                        VALUES
                            (:email, :hash, :prenom, :nom, :telephone, 'incomplet')";

                $stmt = $inscrit->prepare($sql);
                $stmt->execute([
                    ':email'     => $old['email'],
                    ':hash'      => $hash,
                    ':prenom'    => $old['prenom'],
                    ':nom'       => $old['nom'],
                    ':telephone' => $old['telephone'] !== '' ? $old['telephone'] : null,
                ]);

                /* ---------- Session ---------- */
                session_regenerate_id(true);
                $_SESSION['connecte']    = true;
                $_SESSION['user_id']     = (int) $inscrit->lastInsertId();
                $_SESSION['user_email']  = $old['email'];
                $_SESSION['user_prenom'] = $old['prenom'];
                $_SESSION['user_nom']    = $old['nom'];

                /* Marque qu'il faut encore compléter le profil */
                $_SESSION['profil_a_completer'] = true;

                /* ---------- Redirection OBLIGATOIRE vers completer.php ---------- */
                header('Location: completer.php');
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
    .signup-layout {
      display: grid;
      grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
      min-height: 100vh;
    }

    .signup-left {
      padding: 50px clamp(24px, 5vw, 80px) 60px;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      overflow-y: auto;
    }

    /* ---------- Panneau de marque (droite) ---------- */
    .signup-right {
      background: linear-gradient(160deg, var(--purple) 0%, var(--purple-2) 100%);
      color: #fff;
      padding: 60px clamp(32px, 5vw, 80px);
      display: flex;
      flex-direction: column;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }
    .signup-right::before,
    .signup-right::after {
      content: '';
      position: absolute;
      border-radius: 50%;
      pointer-events: none;
    }
    .signup-right::before {
      width: 480px; height: 480px;
      border: 1px solid rgba(201, 162, 39, .18);
      top: -160px; right: -140px;
    }
    .signup-right::after {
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

    /* ---------- Alerte design "Compléter votre profil" ---------- */
    .profil-alert {
      max-width: 640px;
      margin: 0 auto 22px;
      background: linear-gradient(135deg, #FBF6E6 0%, #FDFBF5 100%);
      border: 1px solid var(--gold-soft);
      border-left: 4px solid var(--gold);
      border-radius: 12px;
      padding: 14px 18px;
      display: flex;
      align-items: flex-start;
      gap: 14px;
      box-shadow: 0 4px 14px rgba(201, 162, 39, .12);
      animation: slideDown .35s ease;
    }
    @keyframes slideDown {
      from { opacity: 0; transform: translateY(-8px); }
      to   { opacity: 1; transform: none; }
    }
    .profil-alert .ico {
      width: 36px; height: 36px; flex-shrink: 0;
      border-radius: 50%;
      background: var(--gold);
      color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem; font-weight: 700;
      box-shadow: 0 2px 6px rgba(201, 162, 39, .35);
    }
    .profil-alert .txt strong {
      display: block;
      font-family: Georgia, 'Times New Roman', serif;
      font-size: 1rem;
      color: var(--gold-deep);
      margin-bottom: 3px;
    }
    .profil-alert .txt span {
      font-size: .86rem;
      color: var(--purple);
      line-height: 1.45;
    }
    .profil-alert .close {
      background: transparent; border: none; cursor: pointer;
      color: #B7A97A; font-size: 1.1rem; line-height: 1;
      padding: 0 4px; margin-left: auto;
    }
    .profil-alert .close:hover { color: var(--gold-deep); }

    /* ---------- Form ---------- */
    .signup-wrap { max-width: 640px; margin: 0 auto; }
    .signup-card { padding: 34px 32px; }
    .signup-card h2 {
      font-family: Georgia, 'Times New Roman', serif;
      font-size: 1.5rem;
      color: var(--purple);
      margin: 0 0 6px;
    }
    .signup-card p.sub { color: var(--gray); font-size: .9rem; margin: 0 0 26px; }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media (max-width: 560px) { .form-grid { grid-template-columns: 1fr; } }

    .form-field { margin-bottom: 0; }
    .form-field.full { grid-column: 1 / -1; }
    .form-field label {
      display: block; font-size: .82rem; font-weight: 700;
      color: var(--purple); margin-bottom: 6px;
    }
    .form-field .hint { font-size: .75rem; color: #9A9384; margin-top: 5px; }
    .form-field input[type="text"],
    .form-field input[type="email"],
    .form-field input[type="tel"],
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

    /* ---------- Bas du form ---------- */
    .form-row {
      display: flex; align-items: flex-start; gap: 10px;
      margin: 24px 0 22px; font-size: .85rem; color: var(--gray);
    }
    .form-row input[type="checkbox"] { margin-top: 3px; }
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

    .signup-foot { text-align: center; font-size: .85rem; color: var(--gray); margin-top: 22px; }
    .signup-foot a { color: var(--gold-deep); font-weight: 700; text-decoration: none; }
    .signup-foot a:hover { text-decoration: underline; }

    /* ---------- Responsive ---------- */
    @media (max-width: 960px) {
      .signup-layout { grid-template-columns: 1fr; }
      .signup-right { padding: 50px 32px; min-height: auto; order: 2; }
      .brand-name { font-size: 2.6rem; }
      .brand-tagline { margin-bottom: 28px; }
    }
    @media (max-width: 600px) {
      .brand-features { display: none; }
      .signup-left { padding: 32px 20px 44px; }
      .signup-card { padding: 26px 20px; }
    }
  </style>
</head>
<body>

  <div class="signup-layout">

    <!-- ================= Colonne gauche : formulaire ================= -->
    <main class="signup-left">

      <div class="page-title">
        <h1>Inscription</h1>
        <div class="crumbs">Cérémonia › <b>Créer un compte</b></div>
      </div>

      <!-- 🔔 Alerte design : compléter le profil -->
      <div class="profil-alert" id="profilAlert" role="alert">
        <div class="ico">!</div>
        <div class="txt">
          <strong>Complétez votre profil</strong>
          <span>
            Après la création de votre compte, vous serez redirigé vers la page
            <b>Compléter mon profil</b>. Munissez-vous de votre logo et d'une pièce
            justificative (PDF, JPG ou PNG) pour finaliser votre inscription.
          </span>
        </div>
        <button type="button" class="close" aria-label="Fermer"
                onclick="document.getElementById('profilAlert').style.display='none'">✕</button>
      </div>

      <div class="signup-wrap">
        <div class="card signup-card">
          <h2>Créer votre compte</h2>
          <p class="sub">Quelques informations et vous pourrez gérer vos événements.</p>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
              <ul>
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="inscription.php">

            <div class="form-grid">

              <!-- Identité -->
              <div class="form-field">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom"
                       value="<?= e($old['prenom']) ?>"
                       maxlength="80" autocomplete="given-name" required>
              </div>

              <div class="form-field">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom"
                       value="<?= e($old['nom']) ?>"
                       maxlength="80" autocomplete="family-name" required>
              </div>

              <div class="form-field full">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email"
                       placeholder="vous@exemple.fr"
                       value="<?= e($old['email']) ?>"
                       autocomplete="email" required>
              </div>

              <div class="form-field full">
                <label for="telephone">Téléphone <span style="font-weight:400;color:#9A9384">(facultatif)</span></label>
                <input type="tel" id="telephone" name="telephone"
                       placeholder="06 12 34 56 78"
                       value="<?= e($old['telephone']) ?>"
                       autocomplete="tel">
              </div>

              <!-- Mot de passe -->
              <div class="form-section-title">Sécurité</div>

              <div class="form-field">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password"
                       placeholder="••••••••"
                       autocomplete="new-password" required minlength="8">
                <div class="hint">8 caractères min., au moins 1 lettre et 1 chiffre.</div>
              </div>

              <div class="form-field">
                <label for="password2">Confirmer le mot de passe</label>
                <input type="password" id="password2" name="password2"
                       placeholder="••••••••"
                       autocomplete="new-password" required minlength="8">
              </div>

            </div>

            <div class="form-row">
              <input type="checkbox" id="cgu" name="cgu" value="1" <?= isset($_POST['cgu']) ? 'checked' : '' ?>>
              <label for="cgu">
                J'accepte les <a href="cgu.php">conditions d'utilisation</a>
                et la <a href="confidentialite.php">politique de confidentialité</a>.
              </label>
            </div>

            <button type="submit" class="btn-gold btn-block">Créer mon compte</button>
          </form>

          <div class="divider">ou</div>

          <p class="signup-foot">
            Vous avez déjà un compte ? <a href="login.php">Se connecter</a>
          </p>
        </div>
      </div>
    </main>

    <!-- ================= Colonne droite : marque ================= -->
    <aside class="signup-right" aria-label="Présentation de Cérémonia">
      <div class="brand-mark">
        <span class="brand-label">Plateforme événementielle</span>
        <h2 class="brand-name"><span>Cérémonia</span></h2>
        <p class="brand-tagline">
          Sublimez vos mariages, anniversaires et séminaires avec un outil
          pensé pour les professionnels de l'événement.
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
    /* Désactive le bouton à la soumission pour éviter les doubles envois */
    document.getElementById('submitBtn').addEventListener('click', function () {
      var f = this.form;
      if (f.checkValidity()) {
        this.disabled = true;
        this.textContent = 'Création…';
      }
    });
  </script>

</body>
</html>