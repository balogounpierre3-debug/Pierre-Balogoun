<?php
// ============================================================
//  login.php — Page de connexion Cérémonia
// ============================================================
session_start();
require('include/connect.php');


// Si l'utilisateur est déjà connecté, on le redirige
if (isset($_SESSION['user_client'])) {
    header('Location: index.php');
    exit;
}

$errors  = [];
$success = '';
$email   = '';

// ------------------------------------------------------------
//  Traitement du formulaire
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Récupération + nettoyage
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    // 2. Validation
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Veuillez saisir une adresse e-mail valide.";
    }
    if ($password === '') {
        $errors['password'] = "Veuillez saisir votre mot de passe.";
    } elseif (strlen($password) < 6) {
        $errors['password'] = "Le mot de passe doit contenir au moins 6 caractères.";
    }

    // 3. Authentification (à brancher sur votre BDD)
    if (empty($errors)) {
        
     


        $stmt = $inscrit->prepare('SELECT *
                               FROM utilisateurs WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['mdp'])) {
            session_regenerate_id(true);
            $_SESSION['user_client'] = $user['id'];
           

            if ($remember) {
                setcookie('ceremonia_email', $email, time() + 60*60*24*30, '/', '', false, true);
            }
            header('Location: profil.php');
            exit;
        } else {
            $errors['global'] = "E-mail ou mot de passe incorrect.";
        }

        

    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — Cérémonia</title>
<meta name="description" content="Connectez-vous à votre compte Cérémonia pour organiser vos événements.">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --gold: #C9A227; --gold-dark: #A8873A; --gold-deep: #8A6F26;
    --gold-light: #E8D48B; --champagne: #F5EDD8;
    --dark: #2A1B3D; --dark-2: #3E2A5A;
    --gray: #6B7280; --light: #FBF8F1; --border: #E8E1D0;
    --radius: 14px;
    --shadow: 0 8px 24px rgba(42,27,61,0.08);
    --shadow-lg: 0 16px 40px rgba(42,27,61,0.12);
    --gold-shadow: 0 6px 20px rgba(201,162,39,0.35);
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  body { font-family: var(--font); color: var(--dark); background: #fff; line-height: 1.6;
         -webkit-font-smoothing: antialiased; overflow-x: hidden; min-height: 100vh;
         display: flex; flex-direction: column; }
  a { color: inherit; text-decoration: none; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes fadeIn { from { opacity:0;} to { opacity:1;} }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes shakeIn { 0%,100%{transform:translateX(0);} 20%{transform:translateX(-6px);}
                       40%{transform:translateX(6px);} 60%{transform:translateX(-4px);} 80%{transform:translateX(4px);} }
  @keyframes floatY { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }

  /* ---------- NAVBAR ---------- */
  .navbar { position: sticky; top: 0; z-index: 100; background: rgba(255,255,255,0.96);
            backdrop-filter: blur(10px); border-bottom: 1px solid var(--border); }
  .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 72px; }
  .logo { font-size: 1.5rem; font-weight: 800; color: var(--gold); letter-spacing: -0.5px;
          position: relative; overflow: hidden; }
  .logo span { color: var(--dark); }
  .logo::after { content:""; position:absolute; top:0; left:-75%; width:50%; height:100%;
    background: linear-gradient(90deg, transparent, rgba(201,162,39,0.45), transparent);
    transform: skewX(-20deg); animation: shine 3.5s infinite; }
  .nav-links { display:flex; gap:28px; list-style:none; font-weight:500; font-size:0.95rem; }
  .nav-links a { color: var(--gray); transition: color .2s; position: relative; }
  .nav-links a::after { content:""; position:absolute; left:0; bottom:-6px; width:0; height:2px;
    background: var(--gold); transition: width .3s ease; }
  .nav-links a:hover { color: var(--gold-dark); }
  .nav-links a:hover::after { width: 100%; }
  .nav-actions { display:flex; gap:12px; align-items:center; }
  .btn { display:inline-block; padding:12px 24px; border-radius:10px; font-weight:700;
         font-size:0.95rem; cursor:pointer; border:none; transition: all .25s ease;
         text-align:center; position: relative; overflow: hidden; font-family: inherit; }
  .btn-ghost { background: transparent; color: var(--dark); }
  .btn-ghost:hover { color: var(--gold-dark); }
  .btn-primary { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-primary::after { content:""; position:absolute; top:0; left:-75%; width:50%; height:100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
    transform: skewX(-20deg); transition: left .5s; }
  .btn-primary:hover::after { left: 125%; }
  .btn-primary:hover { background: var(--dark); color: var(--gold); transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(42,27,61,0.30); }
  .btn-outline { background: transparent; color: var(--dark); border: 1px solid var(--border); }
  .btn-outline:hover { border-color: var(--gold); color: var(--gold-deep); background: rgba(201,162,39,.08); }

  /* ---------- LAYOUT AUTH ---------- */
  .auth {
    flex: 1;
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    background: var(--light);
    position: relative;
    overflow: hidden;
  }
  .auth::before { content:""; position:absolute; width:620px; height:620px; border-radius:50%;
    top:-260px; left:-220px; background: radial-gradient(circle, rgba(201,162,39,.18), transparent 70%);
    pointer-events:none; }
  .auth::after { content:""; position:absolute; width:520px; height:520px; border-radius:50%;
    bottom:-280px; right:-220px; background: radial-gradient(circle, rgba(42,27,61,.10), transparent 70%);
    pointer-events:none; }

  /* --- Colonne visuelle --- */
  .auth-visual {
    position: relative;
    background: linear-gradient(135deg, rgba(42,27,61,0.90), rgba(42,27,61,0.55) 45%, rgba(201,162,39,0.55)),
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1400&q=80') center/cover no-repeat;
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 64px 60px;
    overflow: hidden;
  }
  .auth-visual::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .auth-visual-content { position: relative; z-index: 2; max-width: 460px;
    animation: fadeUp .9s cubic-bezier(.2,.8,.2,1) both; }
  .auth-eyebrow { display:inline-block; font-size:0.78rem; font-weight:800; letter-spacing:1.6px;
    text-transform:uppercase; color: var(--gold-light); margin-bottom:16px;
    position: relative; padding-bottom:8px; }
  .auth-eyebrow::after { content:""; position:absolute; left:0; bottom:0; width:34px; height:2px;
    background: var(--gold); animation: pulseGold 2.5s infinite; }
  .auth-visual h2 { font-size: clamp(1.7rem, 3vw, 2.4rem); font-weight:800; line-height:1.15;
    letter-spacing:-1px; margin-bottom:18px; }
  .auth-visual h2 em { font-style: normal; color: var(--gold-light); }
  .auth-visual p { opacity: .92; font-size:1.02rem; margin-bottom:32px; }
  .auth-points { list-style:none; display:grid; gap:14px; }
  .auth-points li { display:flex; align-items:center; gap:12px; font-size:.95rem;
    animation: fadeUp .8s cubic-bezier(.2,.8,.2,1) both; }
  .auth-points li:nth-child(1) { animation-delay:.20s; }
  .auth-points li:nth-child(2) { animation-delay:.32s; }
  .auth-points li:nth-child(3) { animation-delay:.44s; }
  .auth-points li:nth-child(4) { animation-delay:.56s; }
  .auth-points li::before { content:"✓"; display:grid; place-items:center;
    width:26px; height:26px; border-radius:50%; flex-shrink:0;
    background: var(--gold); color: var(--dark); font-size:.78rem; font-weight:800;
    box-shadow: var(--gold-shadow); }
  .auth-float-card {
    margin-top: 42px; display:inline-flex; align-items:center; gap:14px;
    padding:14px 22px; border-radius: 18px;
    background: rgba(255,255,255,.10); border:1px solid rgba(232,212,139,.38);
    backdrop-filter: blur(10px); animation: floatY 5s ease-in-out infinite;
  }
  .auth-float-card .fc-icon { width:42px; height:42px; border-radius:12px; display:grid; place-items:center;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep)); color:var(--dark);
    font-size:1.2rem; flex-shrink:0; }
  .auth-float-card strong { display:block; font-size:1.05rem; font-weight:800; color: var(--gold-light); }
  .auth-float-card span { font-size:.8rem; opacity:.85; }

  /* --- Colonne formulaire --- */
  .auth-panel { display:flex; align-items:center; justify-content:center;
    padding: 64px 40px; position: relative; z-index: 1; }
  .auth-card { width:100%; max-width: 440px; background:#fff; border:1px solid var(--border);
    border-radius: 26px; box-shadow: var(--shadow-lg); padding: 44px 40px 38px;
    position: relative; overflow: hidden; animation: fadeUp .8s .1s cubic-bezier(.2,.8,.2,1) both; }
  .auth-card::before { content:""; position:absolute; top:0; left:0; right:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .auth-card-head { text-align:center; margin-bottom:30px; }
  .auth-card-head .eyebrow { display:inline-block; font-size:0.76rem; font-weight:800;
    letter-spacing:1.5px; text-transform:uppercase; color: var(--gold-dark); margin-bottom:10px; }
  .auth-card-head h1 { font-size: clamp(1.4rem, 2.6vw, 1.75rem); font-weight:800;
    letter-spacing:-.5px; color: var(--dark); margin-bottom:8px; }
  .auth-card-head p { color: var(--gray); font-size:.93rem; }

  /* --- Alertes --- */
  .alert { display:flex; align-items:flex-start; gap:12px; padding:14px 16px; border-radius:12px;
    font-size:.88rem; font-weight:600; margin-bottom:22px; animation: fadeUp .4s ease both; }
  .alert-error { background: #FDF2F2; border:1px solid #F5C2C2; color: #9B2C2C;
    animation: fadeUp .4s ease both, shakeIn .5s ease .1s; }
  .alert-icon { flex-shrink:0; font-size:1rem; line-height:1.4; }

  /* --- Champs --- */
  .field { margin-bottom: 18px; }
  .field label { display:block; font-size:.82rem; font-weight:700; color: var(--dark);
    margin-bottom:8px; letter-spacing:.2px; }
  .field label .req { color: var(--gold-dark); }
  .input-wrap { position: relative; }
  .input-wrap .i-icon { position:absolute; left:16px; top:50%; transform: translateY(-50%);
    font-size:1rem; opacity:.55; pointer-events:none; transition: opacity .25s; }
  .field input[type="email"],
  .field input[type="password"],
  .field input[type="text"] {
    width:100%; padding:14px 46px 14px 44px; border-radius:12px;
    border:1px solid var(--border); background: var(--light);
    font-family: inherit; font-size:.95rem; color: var(--dark);
    transition: border-color .25s, box-shadow .25s, background .25s;
  }
  .field input::placeholder { color: #A9A29B; }
  .field input:focus { outline:none; border-color: var(--gold); background:#fff;
    box-shadow: 0 0 0 4px rgba(201,162,39,.15); }
  .field input:focus ~ .i-icon { opacity: 1; }
  .field.has-error input { border-color:#E29A9A; background:#FFF7F7; }
  .field-error { display:block; margin-top:7px; font-size:.8rem; font-weight:600; color:#B03A3A; }

  .toggle-pass { position:absolute; right:12px; top:50%; transform: translateY(-50%);
    width:34px; height:34px; border-radius:9px; border:none; background: transparent;
    color: var(--gray); font-size:1rem; cursor:pointer; display:grid; place-items:center;
    transition: background .2s, color .2s; }
  .toggle-pass:hover { background: rgba(201,162,39,.14); color: var(--gold-deep); }

  /* --- Ligne options --- */
  .form-options { display:flex; align-items:center; justify-content:space-between;
    gap:14px; flex-wrap:wrap; margin: 4px 0 26px; }
  .checkbox { display:inline-flex; align-items:center; gap:10px; cursor:pointer;
    font-size:.86rem; color: var(--gray); user-select:none; }
  .checkbox input { position:absolute; opacity:0; width:0; height:0; }
  .checkbox .box { width:20px; height:20px; border-radius:6px; border:1.5px solid var(--border);
    background:#fff; display:grid; place-items:center; flex-shrink:0;
    transition: all .25s cubic-bezier(.2,.8,.2,1); }
  .checkbox .box::after { content:"✓"; font-size:.72rem; font-weight:800; color: var(--dark);
    opacity:0; transform: scale(.4); transition: all .22s cubic-bezier(.2,.8,.2,1); }
  .checkbox input:checked + .box { background: var(--gold); border-color: var(--gold);
    box-shadow: var(--gold-shadow); }
  .checkbox input:checked + .box::after { opacity:1; transform: scale(1); }
  .checkbox input:focus-visible + .box { outline:2px solid var(--gold); outline-offset:2px; }

  .link-gold { color: var(--gold-deep); font-weight:700; font-size:.86rem;
    transition: color .2s; position: relative; }
  .link-gold::after { content:""; position:absolute; left:0; bottom:-2px; width:0; height:1.5px;
    background: var(--gold); transition: width .3s ease; }
  .link-gold:hover { color: var(--gold-dark); }
  .link-gold:hover::after { width:100%; }

  /* --- Bouton submit --- */
  .btn-submit { width:100%; padding:15px 26px; font-size:1rem; border-radius:12px;
    display:flex; align-items:center; justify-content:center; gap:10px; }
  .btn-submit .arrow { transition: transform .3s; }
  .btn-submit:hover .arrow { transform: translateX(5px); }

  /* --- Séparateur --- */
  .divider { display:flex; align-items:center; gap:14px; margin: 26px 0;
    color: var(--gray); font-size:.8rem; font-weight:600; letter-spacing:.5px; }
  .divider::before, .divider::after { content:""; flex:1; height:1px;
    background: linear-gradient(90deg, transparent, var(--border), transparent); }

  /* --- Boutons sociaux --- */
  .social-grid { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
  .social-btn { display:flex; align-items:center; justify-content:center; gap:9px;
    padding:12px 16px; border-radius:12px; border:1px solid var(--border); background:#fff;
    font-family: inherit; font-size:.88rem; font-weight:700; color: var(--dark);
    cursor:pointer; transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .social-btn:hover { border-color: var(--gold); background: var(--champagne);
    color: var(--gold-deep); transform: translateY(-2px); box-shadow: var(--shadow); }
  .social-btn svg { width:18px; height:18px; flex-shrink:0; }

  /* --- Pied de carte --- */
  .auth-foot { text-align:center; margin-top:28px; padding-top:24px;
    border-top:1px dashed var(--border); font-size:.9rem; color: var(--gray); }
  .auth-foot a { color: var(--gold-deep); font-weight:800; }
  .auth-foot a:hover { color: var(--gold-dark); }

  .back-home { display:inline-flex; align-items:center; gap:8px; margin-top:20px;
    font-size:.85rem; font-weight:600; color: var(--gray); transition: color .2s, gap .2s; }
  .back-home:hover { color: var(--gold-dark); gap:12px; }

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: #B8AECB; padding: 28px 0;
    font-size: 0.85rem; border-top: 3px solid var(--gold); text-align:center; }
  footer a:hover { color: var(--gold); }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .auth { grid-template-columns: 1fr; }
    .auth-visual { display:none; }
    .auth-panel { padding: 48px 24px; }
  }
  @media (max-width: 600px) {
    .auth-panel { padding: 34px 18px; }
    .auth-card { padding: 34px 24px 30px; border-radius: 20px; }
    .social-grid { grid-template-columns: 1fr; }
    .nav-actions .btn-ghost { display:none; }
    .form-options { flex-direction: column; align-items: flex-start; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
  }
</style>
</head>
<body>


<!-- ================= AUTH ================= -->
<main class="auth">

  <!-- Colonne visuelle -->
  <aside class="auth-visual">
    <div class="auth-visual-content">
      <span class="auth-eyebrow">Bon retour parmi nous</span>
      <h2>Vos plus beaux événements <em>commencent ici.</em></h2>
      <p>Retrouvez vos devis, vos réservations et vos prestataires favoris en un seul endroit.</p>

      <ul class="auth-points">
        <li>Suivez vos devis et réservations en temps réel</li>
        <li>Échangez directement avec vos prestataires</li>
        <li>Paiement 100 % sécurisé</li>
        <li>Plus de 2 000 prestataires vérifiés</li>
      </ul>

      <div class="auth-float-card">
        <div class="fc-icon">★</div>
        <div>
          <strong>4,8 / 5</strong>
          <span>Note moyenne de nos clients</span>
        </div>
      </div>
    </div>
  </aside>

  <!-- Colonne formulaire -->
  <section class="auth-panel">
    <div class="auth-card">

      <div class="auth-card-head">
        <span class="eyebrow">Connexion</span>
        <h1>Accédez à votre compte</h1>
        <p>Entrez vos identifiants pour continuer.</p>
      </div>

      <?php if (!empty($errors['global'])): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon">⚠️</span>
          <span><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      <?php endif; ?>

      <form action="login.php" method="post" novalidate id="lForm">

        <!-- E-mail -->
        <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
          <label for="email">Adresse e-mail <span class="req">*</span></label>
          <div class="input-wrap">
            <input type="email" id="email" name="email" placeholder="vous@exemple.fr"
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                   autocomplete="email" required>
            <span class="i-icon">✉️</span>
          </div>
          <?php if (isset($errors['email'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; ?>
        </div>

        <!-- Mot de passe -->
        <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
          <label for="password">Mot de passe <span class="req">*</span></label>
          <div class="input-wrap">
            <input type="password" id="password" name="password" placeholder="••••••••"
                   autocomplete="current-password" required>
            <span class="i-icon">🔒</span>
            <button type="button" class="toggle-pass" id="togglePass"
                    aria-label="Afficher le mot de passe">👁️</button>
          </div>
          <?php if (isset($errors['password'])): ?>
            <span class="field-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; ?>
        </div>

        <!-- Options -->
        <div class="form-options">
          <label class="checkbox">
            <input type="checkbox" name="remember" value="1">
            <span class="box"></span>
            Se souvenir de moi
          </label>
          <a href="mot-de-passe-oublie.php" class="link-gold">Mot de passe oublié ?</a>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary btn-submit">
          Se connecter <span class="arrow">→</span>
        </button>
      </form>

      <div class="divider">OU</div>

      <div class="social-grid">
        <button type="button" class="social-btn" onclick="alert('Connexion Google à brancher.');">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.76h3.56c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.56-2.76c-.99.66-2.25 1.06-3.72 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.66-2.84z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.05l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/>
          </svg>
          Google
        </button>
        <button type="button" class="social-btn" onclick="alert('Connexion Facebook à brancher.');">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#1877F2" d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.69 4.53-4.69 1.31 0 2.69.24 2.69.24v2.96h-1.52c-1.5 0-1.96.93-1.96 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07z"/>
          </svg>
          Facebook
        </button>
      </div>

      <div class="auth-foot">
        Pas encore de compte ? <a href="inscription.php">Créer un compte gratuit</a>
      </div>

      <div style="text-align:center;">
        <a href="index.php" class="back-home">← Retour à l'accueil</a>
      </div>

    </div>
  </section>
</main>

<!-- ================= FOOTER ================= -->
<footer>
  <div class="container">
    © 2026 Cérémonia. Tous droits réservés. · <a href="cgu.php">CGU</a> · <a href="confidentialite.php">Confidentialité</a>
  </div>
</footer>

<!-- ================= JS ================= -->
<script>
  /* ---- Affichage / masquage du mot de passe ---- */
  (function () {
    const toggle = document.getElementById('togglePass');
    const input  = document.getElementById('password');
    if (!toggle || !input) return;
    toggle.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.textContent = show ? '🙈' : '👁️';
      toggle.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
      input.focus();
    });
  })();

  /* ---- Validation côté client ---- */
  (function () {
    const form = document.getElementById('loginForm');
    if (!form) return;

    function setError(field, message) {
      field.classList.add('has-error');
      let err = field.querySelector('.field-error');
      if (!err) {
        err = document.createElement('span');
        err.className = 'field-error';
        field.appendChild(err);
      }
      err.textContent = message;
    }
    function clearError(field) {
      field.classList.remove('has-error');
      const err = field.querySelector('.field-error');
      if (err) err.textContent = '';
    }

    form.addEventListener('submit', (e) => {
      let valid = true;
      const emailField = document.getElementById('email').closest('.field');
      const passField  = document.getElementById('password').closest('.field');
      const emailVal   = document.getElementById('email').value.trim();
      const passVal    = document.getElementById('password').value;

      clearError(emailField);
      clearError(passField);

      if (!emailVal) {
        setError(emailField, "Veuillez saisir votre adresse e-mail.");
        valid = false;
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(emailVal)) {
        setError(emailField, "Adresse e-mail invalide.");
        valid = false;
      }

      if (!passVal) {
        setError(passField, "Veuillez saisir votre mot de passe.");
        valid = false;
      } else if (passVal.length < 6) {
        setError(passField, "Au moins 6 caractères requis.");
        valid = false;
      }

      if (!valid) {
        e.preventDefault();
        const firstError = form.querySelector('.has-error input');
        if (firstError) firstError.focus();
      }
    });

    // Nettoyage à la saisie
    ['email', 'password'].forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      el.addEventListener('input', () => clearError(el.closest('.field')));
    });
  })();
</script>

</body>
</html>