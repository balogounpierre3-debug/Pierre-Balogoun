<?php
php require('header.php');


// ============================================================
//  contact.php — Page de contact Cérémonia
// ============================================================


$errors  = [];
$success = '';

// Valeurs conservées en cas d'erreur
$nom     = '';
$email   = '';
$sujet   = '';
$message = '';

// Liste des sujets possibles
$sujets = [
    'question'    => 'Question générale',
    'reservation' => 'Aide à la réservation',
    'prestataire' => 'Devenir prestataire',
    'technique'   => 'Problème technique',
    'partenariat' => 'Partenariat / Presse',
    'autre'       => 'Autre demande',
];

// ------------------------------------------------------------
//  Traitement du formulaire
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Récupération + nettoyage
    $nom     = trim($_POST['nom'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $sujet   = trim($_POST['sujet'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $rgpd    = isset($_POST['rgpd']);

    // 2. Validation du nom
    if ($nom === '') {
        $errors['nom'] = "Veuillez indiquer votre nom.";
    } elseif (mb_strlen($nom) < 2) {
        $errors['nom'] = "Le nom doit contenir au moins 2 caractères.";
    } elseif (!preg_match("/^[\p{L}\s'-]+$/u", $nom)) {
        $errors['nom'] = "Le nom contient des caractères non autorisés.";
    }

    // 3. Validation de l'e-mail
    if ($email === '') {
        $errors['email'] = "Veuillez saisir votre adresse e-mail.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Adresse e-mail invalide.";
    }

    // 4. Validation du sujet
    if ($sujet === '' || !array_key_exists($sujet, $sujets)) {
        $errors['sujet'] = "Veuillez choisir un sujet.";
    }

    // 5. Validation du message
    if ($message === '') {
        $errors['message'] = "Veuillez écrire votre message.";
    } elseif (mb_strlen($message) < 10) {
        $errors['message'] = "Le message doit contenir au moins 10 caractères.";
    } elseif (mb_strlen($message) > 3000) {
        $errors['message'] = "Le message ne peut pas dépasser 3000 caractères.";
    }

    // 6. Validation RGPD
    if (!$rgpd) {
        $errors['rgpd'] = "Vous devez accepter la politique de confidentialité.";
    }

    // 7. Envoi du message
    if (empty($errors)) {
        /*
        ------------------------------------------------------------
        EXEMPLE D'ENVOI D'E-MAIL (à activer sur un serveur réel) :

        $destinataire = 'contact@ceremonia.fr';
        $sujetMail    = "[Cérémonia] " . $sujets[$sujet] . " — " . $nom;
        $corps        = "Nom : $nom\n";
        $corps       .= "E-mail : $email\n";
        $corps       .= "Sujet : " . $sujets[$sujet] . "\n\n";
        $corps       .= "Message :\n$message\n";

        $headers = "From: $email\r\n";
        $headers .= "Reply-To: $email\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        if (mail($destinataire, $sujetMail, $corps, $headers)) {
            $success = "Votre message a bien été envoyé. Nous vous répondrons sous 24 h.";
            $nom = $email = $sujet = $message = '';
        } else {
            $errors['global'] = "Une erreur est survenue lors de l'envoi. Merci de réessayer.";
        }
        ------------------------------------------------------------
        */

        // --- Simulation (démo) ---
        $success = "Merci " . htmlspecialchars($nom, ENT_QUOTES, 'UTF-8')
                 . " ! Votre message a bien été envoyé. Notre équipe vous répond sous 24 h.";
        $nom = $email = $sujet = $message = '';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact — Cérémonia</title>
<meta name="description" content="Contactez l'équipe Cérémonia : questions, aide à la réservation, partenariats ou candidature prestataire.">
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
         -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes fadeIn { from { opacity:0;} to { opacity:1;} }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes shakeIn { 0%,100%{transform:translateX(0);} 20%{transform:translateX(-6px);}
                       40%{transform:translateX(6px);} 60%{transform:translateX(-4px);} 80%{transform:translateX(4px);} }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }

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

  /* ---------- EN-TÊTE ---------- */
  .page-head {
    position: relative; padding: 80px 0 100px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.62) 45%, rgba(201,162,39,0.60)),
      url('https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color: #fff; overflow: hidden;
  }
  .page-head::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .page-head-content { position: relative; z-index: 2; text-align:center; max-width: 720px;
    margin: 0 auto; animation: fadeUp .9s cubic-bezier(.2,.8,.2,1) both; }
  .page-head .eyebrow { display:inline-block; font-size:0.8rem; font-weight:700;
    letter-spacing:1.5px; text-transform:uppercase; color: var(--gold-light);
    margin-bottom:14px; position: relative; padding-bottom:8px; }
  .page-head .eyebrow::after { content:""; position:absolute; left:50%; bottom:0;
    transform: translateX(-50%); width:34px; height:2px; background: var(--gold);
    animation: pulseGold 2.5s infinite; }
  .page-head h1 { font-size: clamp(1.9rem, 4vw, 2.8rem); font-weight:800;
    letter-spacing:-.8px; margin-bottom:16px; line-height:1.15; }
  .page-head h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .page-head p { font-size:1.05rem; opacity:.94; max-width: 620px; margin: 0 auto; }

  /* ---------- LAYOUT CONTACT ---------- */
  .contact-wrapper { position: relative; z-index: 3; margin-top: -50px; padding-bottom: 80px; }
  .contact-grid { display: grid; grid-template-columns: 1fr 1.2fr; gap: 28px;
    align-items: start; }

  /* --- Colonne info (à gauche) --- */
  .contact-info { display: flex; flex-direction: column; gap: 18px;
    animation: fadeUp .8s .05s cubic-bezier(.2,.8,.2,1) both; }
  .info-card {
    background:#fff; border:1px solid var(--border); border-radius: 20px;
    padding: 26px 28px; box-shadow: var(--shadow);
    transition: all .35s cubic-bezier(.2,.8,.2,1); position: relative; overflow: hidden;
  }
  .info-card::before { content:""; position:absolute; top:0; left:0; bottom:0; width:4px;
    background: linear-gradient(180deg, var(--gold), var(--gold-light)); }
  .info-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg);
    border-color: var(--gold-light); }
  .info-card-head { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
  .info-card .ico { width: 44px; height: 44px; border-radius: 12px;
    display:grid; place-items:center; flex-shrink:0; font-size:1.2rem;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep)); color: var(--dark);
    box-shadow: var(--gold-shadow); }
  .info-card h3 { font-size:1.02rem; font-weight:800; color: var(--dark); }
  .info-card p { font-size:.92rem; color: var(--gray); margin-bottom:6px; }
  .info-card a { color: var(--gold-deep); font-weight:700; font-size:.92rem;
    display:inline-flex; align-items:center; gap:6px; transition: color .2s, gap .2s; }
  .info-card a:hover { color: var(--gold-dark); gap:10px; }
  .info-card .hours { font-size:.88rem; color: var(--gray); line-height:1.7; }
  .info-card .hours strong { color: var(--dark); display:block; font-size:.9rem; }

  /* Réseaux sociaux */
  .social-row { display:flex; gap:10px; margin-top:12px; flex-wrap:wrap; }
  .social-mini { width: 40px; height: 40px; border-radius: 11px; display:grid; place-items:center;
    background: var(--champagne); border:1px solid var(--gold-light); color: var(--gold-deep);
    font-size:1rem; transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .social-mini:hover { background: var(--gold); color: var(--dark);
    transform: translateY(-3px); box-shadow: var(--gold-shadow); }

  /* Carte map */
  .map-card { background:#fff; border:1px solid var(--border); border-radius: 20px;
    overflow: hidden; box-shadow: var(--shadow); }
  .map-frame { position: relative; aspect-ratio: 16 / 10; background: var(--light); }
  .map-frame iframe { width:100%; height:100%; border:0; display:block; }
  .map-label { padding: 16px 20px; display:flex; align-items:center; gap:10px;
    border-top: 1px solid var(--border); font-size:.9rem; color: var(--gray); }
  .map-label strong { color: var(--dark); }

  /* --- Colonne formulaire (à droite) --- */
  .contact-form-card {
    background:#fff; border:1px solid var(--border); border-radius: 24px;
    padding: 44px 44px 38px; box-shadow: var(--shadow-lg);
    position: relative; overflow: hidden;
    animation: fadeUp .8s .15s cubic-bezier(.2,.8,.2,1) both;
  }
  .contact-form-card::before { content:""; position:absolute; top:0; left:0; right:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .form-head { margin-bottom:28px; }
  .form-head .eyebrow { display:inline-block; font-size:.76rem; font-weight:800;
    letter-spacing:1.5px; text-transform:uppercase; color: var(--gold-dark); margin-bottom:10px; }
  .form-head h2 { font-size: clamp(1.35rem, 2.6vw, 1.7rem); font-weight:800;
    letter-spacing:-.5px; color: var(--dark); margin-bottom:8px; }
  .form-head p { color: var(--gray); font-size:.94rem; }

  /* Alertes */
  .alert { display:flex; align-items:flex-start; gap:12px; padding:14px 16px; border-radius:12px;
    font-size:.9rem; font-weight:600; margin-bottom:24px; animation: fadeUp .4s ease both; }
  .alert-error { background: #FDF2F2; border:1px solid #F5C2C2; color: #9B2C2C;
    animation: fadeUp .4s ease both, shakeIn .5s ease .1s; }
  .alert-success { background: #F0FBF4; border:1px solid #B8E6C5; color: #1E6B37;
    animation: popIn .55s cubic-bezier(.2,.8,.2,1) both; }
  .alert-icon { flex-shrink:0; font-size:1.05rem; line-height:1.4; }

  /* Champs */
  .field-grid { display:grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .field { margin-bottom: 18px; }
  .field.full { grid-column: 1 / -1; }
  .field label { display:block; font-size:.82rem; font-weight:700; color: var(--dark);
    margin-bottom:8px; letter-spacing:.2px; }
  .field label .req { color: var(--gold-dark); }
  .field label .opt { color: var(--gray); font-weight:500; font-size:.78rem; }

  .input-wrap { position: relative; }
  .input-wrap .i-icon { position:absolute; left:16px; top:16px;
    font-size:1rem; opacity:.55; pointer-events:none; transition: opacity .25s; }
  .field input,
  .field select,
  .field textarea {
    width:100%; padding:14px 46px 14px 44px; border-radius:12px;
    border:1px solid var(--border); background: var(--light);
    font-family: inherit; font-size:.95rem; color: var(--dark);
    transition: border-color .25s, box-shadow .25s, background .25s;
    appearance: none;
  }
  .field textarea { min-height: 140px; resize: vertical; padding-top: 14px; line-height: 1.5; }
  .field select {
    background-image: linear-gradient(45deg, transparent 50%, var(--gray) 50%),
                      linear-gradient(135deg, var(--gray) 50%, transparent 50%);
    background-position: calc(100% - 20px) 50%, calc(100% - 14px) 50%;
    background-size: 6px 6px, 6px 6px;
    background-repeat: no-repeat;
    padding-right: 44px;
  }
  .field input::placeholder,
  .field textarea::placeholder { color: #A9A29B; }
  .field input:focus,
  .field select:focus,
  .field textarea:focus { outline:none; border-color: var(--gold); background:#fff;
    box-shadow: 0 0 0 4px rgba(201,162,39,.15); }
  .field input:focus ~ .i-icon,
  .field select:focus ~ .i-icon,
  .field textarea:focus ~ .i-icon { opacity: 1; }
  .field.has-error input,
  .field.has-error select,
  .field.has-error textarea { border-color:#E29A9A; background:#FFF7F7; }
  .field-error { display:block; margin-top:7px; font-size:.8rem; font-weight:600; color:#B03A3A; }

  .char-count { display:block; text-align:right; font-size:.76rem; color: var(--gray);
    margin-top:6px; font-weight: 600; }
  .char-count.warn { color: #B03A3A; }

  /* Case RGPD */
  .checkbox { display:inline-flex; align-items:flex-start; gap:10px; cursor:pointer;
    font-size:.86rem; color: var(--gray); user-select:none; line-height:1.4; }
  .checkbox input { position:absolute; opacity:0; width:0; height:0; }
  .checkbox .box { width:20px; height:20px; border-radius:6px; border:1.5px solid var(--border);
    background:#fff; display:grid; place-items:center; flex-shrink:0; margin-top:1px;
    transition: all .25s cubic-bezier(.2,.8,.2,1); }
  .checkbox .box::after { content:"✓"; font-size:.72rem; font-weight:800; color: var(--dark);
    opacity:0; transform: scale(.4); transition: all .22s cubic-bezier(.2,.8,.2,1); }
  .checkbox input:checked + .box { background: var(--gold); border-color: var(--gold);
    box-shadow: var(--gold-shadow); }
  .checkbox input:checked + .box::after { opacity:1; transform: scale(1); }
  .checkbox input:focus-visible + .box { outline:2px solid var(--gold); outline-offset:2px; }
  .checkbox a { color: var(--gold-deep); font-weight:700; }
  .checkbox a:hover { color: var(--gold-dark); }
  .field-cgu { margin: 4px 0 22px; }

  /* Submit */
  .btn-submit { width:100%; padding:15px 26px; font-size:1rem; border-radius:12px;
    display:flex; align-items:center; justify-content:center; gap:10px; }
  .btn-submit .arrow { transition: transform .3s; }
  .btn-submit:hover .arrow { transform: translateX(5px); }

  /* ---------- FAQ EXPRESS ---------- */
  .faq-express { margin-top: 70px; }
  .faq-express .section-head { text-align:center; max-width:640px; margin: 0 auto 42px; }
  .faq-express .section-head .eyebrow { display:inline-block; font-size:0.8rem; font-weight:700;
    letter-spacing:1.5px; text-transform:uppercase; color: var(--gold-dark);
    margin-bottom:12px; position: relative; padding-bottom:8px; }
  .faq-express .section-head .eyebrow::after { content:""; position:absolute; left:50%; bottom:0;
    transform: translateX(-50%); width:34px; height:2px; background: var(--gold);
    animation: pulseGold 2.5s infinite; }
  .faq-express .section-head h2 { font-size: clamp(1.5rem, 2.8vw, 2rem); font-weight:800;
    letter-spacing:-.5px; color: var(--dark); margin-bottom:12px; }
  .faq-express .section-head p { color: var(--gray); font-size:1rem; }
  .faq-list { max-width: 800px; margin: 0 auto; }
  .faq-item { background:#fff; border:1px solid var(--border); border-radius: var(--radius);
    margin-bottom:14px; overflow: hidden;
    transition: box-shadow .25s, border-color .25s, transform .25s; }
  .faq-item:hover { box-shadow: var(--shadow); border-color: var(--gold-light); transform: translateX(4px); }
  .faq-item[open] { border-color: var(--gold); }
  .faq-item summary { padding:20px 24px; font-weight:700; font-size:1rem; cursor:pointer;
    list-style:none; display:flex; justify-content:space-between; align-items:center; gap:16px; }
  .faq-item summary::-webkit-details-marker { display: none; }
  .faq-item summary::after { content:"+"; font-size:1.6rem; color: var(--gold);
    font-weight:400; transition: transform .25s; line-height:1; }
  .faq-item[open] summary::after { transform: rotate(45deg); }
  .faq-item p { padding: 0 24px 22px; color: var(--gray); font-size:0.95rem;
    animation: fadeUp .35s ease; }

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem;
    border-top: 3px solid var(--gold); }
  .footer-grid { display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px; }
  footer h4 { color: var(--gold-light); font-size:0.95rem; margin-bottom:16px;
    font-weight:700; letter-spacing:0.3px; }
  footer ul { list-style:none; }
  footer li { margin-bottom:10px; }
  footer a { color: #B8AECB; font-weight: 500; transition: color .2s, padding-left .2s; }
  footer a:hover { color: var(--gold); padding-left: 4px; }
  .footer-logo { font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px; }
  .footer-bottom { border-top:1px solid #4A3A63; padding-top:24px;
    display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .contact-grid { grid-template-columns: 1fr; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    .page-head { padding: 56px 0 80px; }
    .contact-form-card { padding: 32px 24px 28px; border-radius: 18px; }
    .field-grid { grid-template-columns: 1fr; }
    .info-card { padding: 22px 22px; }
    .faq-item summary { padding: 16px 18px; font-size:.94rem; }
    .faq-item p { padding: 0 18px 18px; font-size:.9rem; }
  }
  @media (max-width: 600px) {
    .footer-grid { grid-template-columns: 1fr; }
    .nav-actions .btn-ghost { display: none; }
    .form-head h2 { font-size: 1.3rem; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
  }
</style>
</head>
<body>

<!-- ================= NAVBAR ================= -->
<!-- ================= EN-TÊTE ================= -->
<section class="page-head">
  <div class="container">
    <div class="page-head-content">
      <span class="eyebrow">Nous sommes là pour vous</span>
      <h1>Contactez <em>l'équipe Cérémonia</em></h1>
      <p>Une question, un projet, une envie de partenariat ? Écrivez-nous, nous répondons sous 24 h.</p>
    </div>
  </div>
</section>

<!-- ================= CONTACT ================= -->
<main class="contact-wrapper">
  <div class="container">

    <div class="contact-grid">

      <!-- ============ Colonne info ============ -->
      <aside class="contact-info">

        <div class="info-card">
          <div class="info-card-head">
            <div class="ico">✉️</div>
            <h3>Par e-mail</h3>
          </div>
          <p>Notre équipe vous répond sous 24 h ouvrées.</p>
          <a href="mailto:contact@ceremonia.fr">contact@ceremonia.fr →</a>
        </div>

        <div class="info-card">
          <div class="info-card-head">
            <div class="ico">📞</div>
            <h3>Par téléphone</h3>
          </div>
          <p>Du lundi au vendredi, 9 h – 18 h.</p>
          <a href="tel:+33123456789">+33 1 23 45 67 89 →</a>
        </div>

        <div class="info-card">
          <div class="info-card-head">
            <div class="ico">📍</div>
            <h3>Nos bureaux</h3>
          </div>
          <p class="hours">
            <strong>Cérémonia SAS</strong>
            10 rue des Événements<br>
            75011 Paris, France
          </p>
        </div>

        <div class="info-card">
          <div class="info-card-head">
            <div class="ico">💬</div>
            <h3>Suivez-nous</h3>
          </div>
          <p>Inspirations, coulisses et nouveautés.</p>
          <div class="social-row">
            <a href="#" class="social-mini" aria-label="Instagram">📷</a>
            <a href="#" class="social-mini" aria-label="Facebook">📘</a>
            <a href="#" class="social-mini" aria-label="Pinterest">📌</a>
            <a href="#" class="social-mini" aria-label="LinkedIn">💼</a>
          </div>
        </div>

        <!-- Carte de localisation -->
        <div class="map-card">
          <div class="map-frame">
            <iframe
              title="Localisation de Cérémonia à Paris"
              src="https://www.openstreetmap.org/export/embed.html?bbox=2.36%2C48.85%2C2.39%2C48.87&layer=mapnik"
              loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
          <div class="map-label">
            <span>📍</span>
            <span><strong>Paris 11e</strong> — Métro Saint-Ambroise</span>
          </div>
        </div>

      </aside>

      <!-- ============ Colonne formulaire ============ -->
      <section class="contact-form-card">

        <div class="form-head">
          <span class="eyebrow">Formulaire de contact</span>
          <h2>Envoyez-nous un message</h2>
          <p>Tous les champs marqués <span style="color:var(--gold-dark)">*</span> sont obligatoires.</p>
        </div>

        <?php if (!empty($errors['global'])): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-icon">⚠️</span>
            <span><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        <?php elseif (!empty($errors)): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-icon">⚠️</span>
            <span>Merci de corriger les champs signalés ci-dessous.</span>
          </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
          <div class="alert alert-success" role="status">
            <span class="alert-icon">✅</span>
            <span><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        <?php endif; ?>

        <form action="contact.php" method="post" novalidate id="contactForm">

          <div class="field-grid">
            <!-- Nom -->
            <div class="field <?= isset($errors['nom']) ? 'has-error' : '' ?>">
              <label for="nom">Nom complet <span class="req">