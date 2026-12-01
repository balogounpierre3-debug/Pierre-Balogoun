<?php require('header.php');?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paramètres — Cérémonia</title>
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
    --danger: #B91C1C; --danger-soft: #FEF2F2; --danger-border: #FCA5A5;
    --success: #047857; --success-soft: rgba(16,185,129,0.12);
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  body { font-family: var(--font); color: var(--dark); background: #fff; line-height: 1.6;
         -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  img { max-width: 100%; display: block; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes fadeIn { from { opacity:0;} to { opacity:1;} }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes slideInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes slideInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }
  @keyframes checkPop { 0% { transform: scale(0); } 70% { transform: scale(1.2); } 100% { transform: scale(1); } }

  .reveal { opacity: 1; transform: none; }
  body.js .reveal { opacity:0; transform:translateY(30px);
    transition: opacity .8s cubic-bezier(.2,.8,.2,1), transform .8s cubic-bezier(.2,.8,.2,1); }
  body.js .reveal.visible { opacity:1; transform:translateY(0); }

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
  .btn-danger { background: transparent; color: var(--danger); border: 1px solid var(--danger-border); }
  .btn-danger:hover { background: var(--danger-soft); border-color: var(--danger); }

  /* ---------- HERO PARAMÈTRES ---------- */
  .settings-hero {
    position: relative; padding: 80px 0 70px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.65) 45%, rgba(201,162,39,0.5)),
      url('https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color: #fff; overflow: hidden; text-align: center;
  }
  .settings-hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .settings-hero h1 { font-size: clamp(1.9rem, 4vw, 2.7rem); font-weight: 800;
    letter-spacing: -0.8px; line-height: 1.15; margin-bottom: 14px;
    animation: fadeUp .8s .1s both; }
  .settings-hero h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .settings-hero h1 em::after { content:""; position:absolute; left:0; bottom:4px; width:100%; height:8px;
    background: rgba(201,162,39,0.25); z-index:-1; border-radius: 4px; }
  .settings-hero p { font-size: 1.05rem; opacity: 0.95; max-width: 640px;
    margin: 0 auto; animation: fadeUp .8s .25s both; }

  /* ---------- FIL D'ARIANE ---------- */
  .breadcrumb {
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    font-size: 0.85rem; color: var(--gray); padding: 22px 0 0;
    animation: fadeIn .6s both;
  }
  .breadcrumb a { transition: color .2s ease; }
  .breadcrumb a:hover { color: var(--gold-dark); }
  .breadcrumb span.sep { color: var(--border); }
  .breadcrumb span.current { color: var(--dark); font-weight: 700; }

  section { padding: 40px 0 80px; }

  /* ---------- LAYOUT ---------- */
  .settings-layout {
    display: grid; grid-template-columns: 260px 1fr; gap: 36px;
  }

  /* ---------- MENU LATÉRAL ---------- */
  .settings-nav {
    background: #fff; border: 1px solid var(--border); border-radius: 20px;
    padding: 20px; box-shadow: var(--shadow-lg); height: fit-content;
    position: sticky; top: 96px;
    animation: slideInLeft .8s .1s cubic-bezier(.2,.8,.2,1) both;
  }
  .settings-nav ul { list-style: none; display: grid; gap: 4px; }
  .settings-nav button {
    width: 100%; display: flex; align-items: center; gap: 12px;
    padding: 12px 16px; border-radius: 12px; border: none;
    background: transparent; font-family: inherit; font-size: 0.92rem; font-weight: 600;
    color: var(--gray); cursor: pointer; text-align: left;
    transition: all .25s cubic-bezier(.2,.8,.2,1);
  }
  .settings-nav button .nav-ico { font-size: 1.1rem; width: 22px; text-align: center; }
  .settings-nav button:hover { background: var(--champagne); color: var(--gold-deep); transform: translateX(3px); }
  .settings-nav button.is-current {
    background: var(--gold); color: var(--dark);
    box-shadow: var(--gold-shadow);
  }
  .settings-nav .nav-sep { height: 1px; background: var(--border); margin: 12px 6px; }

  /* ---------- PANNEAUX ---------- */
  .settings-content { min-width: 0; }
  .settings-panel { display: none; animation: fadeUp .5s cubic-bezier(.2,.8,.2,1) both; }
  .settings-panel.is-active { display: block; }

  .panel-head { margin-bottom: 24px; }
  .panel-head .eyebrow {
    display: inline-block; font-size: 0.78rem; font-weight: 800;
    letter-spacing: 1.4px; text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 8px; position: relative; padding-bottom: 8px;
  }
  .panel-head .eyebrow::after {
    content: ""; position: absolute; left: 0; bottom: 0;
    width: 30px; height: 2px; background: var(--gold);
    animation: pulseGold 2.5s infinite;
  }
  .panel-head h2 { font-size: clamp(1.3rem, 2.4vw, 1.75rem); font-weight: 800;
    letter-spacing: -0.4px; color: var(--dark); margin-bottom: 6px; }
  .panel-head p { color: var(--gray); font-size: 0.98rem; }

  /* ---------- CARTE ---------- */
  .card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 28px 26px; box-shadow: var(--shadow); margin-bottom: 20px;
    animation: fadeUp .55s both;
  }
  .card-title {
    display: flex; align-items: center; gap: 12px; margin-bottom: 8px;
  }
  .card-title .card-ico {
    width: 40px; height: 40px; border-radius: 12px;
    background: var(--champagne); display: grid; place-items: center;
    font-size: 1.15rem; color: var(--gold-deep); flex-shrink: 0;
  }
  .card-title h3 { font-size: 1.05rem; font-weight: 800; color: var(--dark); }
  .card-desc { color: var(--gray); font-size: 0.9rem; margin-bottom: 20px; }

  /* ---------- FORMULAIRE ---------- */
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  .form-field { display: flex; flex-direction: column; gap: 6px; }
  .form-field.full { grid-column: 1 / -1; }
  .form-field label {
    font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.6px; color: var(--gold-dark);
  }
  .form-field input, .form-field select, .form-field textarea {
    padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border);
    font-family: inherit; font-size: 0.95rem; color: var(--dark);
    background: var(--light); outline: none;
    transition: all .25s ease;
  }
  .form-field input:focus, .form-field select:focus, .form-field textarea:focus {
    border-color: var(--gold); background: #fff;
    box-shadow: 0 0 0 3px rgba(201,162,39,0.15);
  }
  .form-field textarea { resize: vertical; min-height: 90px; }
  .form-field .hint { font-size: 0.78rem; color: var(--gray); }
  .form-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 22px;
    padding-top: 20px; border-top: 1px dashed var(--border); }

  /* ---------- LIGNES RÉGLAGES ---------- */
  .setting-row {
    display: flex; align-items: center; justify-content: space-between; gap: 20px;
    padding: 18px 0; border-bottom: 1px solid var(--border);
  }
  .setting-row:last-child { border-bottom: none; padding-bottom: 0; }
  .setting-row:first-of-type { padding-top: 0; }
  .setting-row .setting-text h4 { font-size: 0.96rem; font-weight: 700; color: var(--dark); margin-bottom: 2px; }
  .setting-row .setting-text p { font-size: 0.85rem; color: var(--gray); }
  .setting-row .setting-actions { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }

  /* ---------- SWITCH ---------- */
  .switch { position: relative; width: 48px; height: 26px; flex-shrink: 0; display: inline-block; }
  .switch input { opacity: 0; width: 0; height: 0; }
  .switch .slider {
    position: absolute; inset: 0; background: #D1D5DB; border-radius: 999px;
    cursor: pointer; transition: background .3s ease;
  }
  .switch .slider::before {
    content: ""; position: absolute; height: 20px; width: 20px; left: 3px; top: 3px;
    background: #fff; border-radius: 50%; transition: transform .3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
  }
  .switch input:checked + .slider { background: var(--gold); }
  .switch input:checked + .slider::before { transform: translateX(22px); }

  /* ---------- SÉLECTEUR DE LANGUE / DEVISE ---------- */
  .select-inline {
    padding: 9px 14px; border-radius: 10px; border: 1px solid var(--border);
    background: var(--light); font-family: inherit; font-size: 0.88rem;
    color: var(--dark); outline: none; cursor: pointer;
    transition: all .25s ease;
  }
  .select-inline:focus { border-color: var(--gold); background: #fff;
    box-shadow: 0 0 0 3px rgba(201,162,39,0.15); }

  /* ---------- BADGE SÉCURITÉ ---------- */
  .security-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 999px;
    font-size: 0.72rem; font-weight: 800; letter-spacing: 0.3px;
    background: var(--success-soft); color: var(--success);
  }
  .security-badge.warn { background: rgba(201,162,39,0.18); color: var(--gold-deep); }
  .security-badge.danger { background: var(--danger-soft); color: var(--danger); }

  /* ---------- ZONE DANGER ---------- */
  .danger-zone {
    background: var(--danger-soft); border: 1px solid var(--danger-border);
    border-radius: var(--radius); padding: 26px 24px;
  }
  .danger-zone h3 { color: var(--danger); font-size: 1.05rem; font-weight: 800;
    display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
  .danger-zone p { color: #7F1D1D; font-size: 0.9rem; margin-bottom: 18px; }

  /* ---------- TOAST ---------- */
  .toast {
    position: fixed; bottom: 24px; right: 24px; z-index: 999;
    background: var(--dark); color: #fff; padding: 14px 20px;
    border-radius: 12px; box-shadow: var(--shadow-lg);
    display: flex; align-items: center; gap: 12px;
    font-size: 0.9rem; font-weight: 600;
    transform: translateY(140%); opacity: 0;
    transition: transform .45s cubic-bezier(.2,.8,.2,1), opacity .45s ease;
    border-left: 4px solid var(--gold);
    max-width: 340px;
  }
  .toast.show { transform: translateY(0); opacity: 1; }
  .toast .toast-ico {
    width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
    background: var(--gold); color: var(--dark);
    display: grid; place-items: center; font-size: 0.85rem; font-weight: 800;
    animation: checkPop .45s .15s cubic-bezier(.2,.8,.2,1) both;
  }

  /* ---------- ÉTAT VIDE ---------- */
  .empty-state {
    text-align: center; padding: 50px 24px; background: var(--light);
    border-radius: var(--radius); border: 1px dashed var(--border);
  }
  .empty-state .empty-ico { font-size: 2.4rem; margin-bottom: 12px; }
  .empty-state h3 { font-size: 1.1rem; font-weight: 800; color: var(--dark); margin-bottom: 6px; }
  .empty-state p { color: var(--gray); font-size: 0.92rem; margin-bottom: 20px;
    max-width: 420px; margin-left: auto; margin-right: auto; }

  /* ---------- LISTE APPAREILS ---------- */
  .device-list { display: grid; gap: 12px; }
  .device-row {
    display: flex; align-items: center; gap: 16px;
    padding: 14px 16px; border: 1px solid var(--border); border-radius: 12px;
    background: #fff; transition: all .25s ease;
  }
  .device-row:hover { border-color: var(--gold-light); box-shadow: var(--shadow); }
  .device-row .device-ico {
    width: 40px; height: 40px; border-radius: 10px;
    background: var(--champagne); display: grid; place-items: center;
    font-size: 1.1rem; color: var(--gold-deep); flex-shrink: 0;
  }
  .device-row .device-info { flex: 1; }
  .device-row .device-info h4 { font-size: 0.92rem; font-weight: 700; color: var(--dark); }
  .device-row .device-info p { font-size: 0.8rem; color: var(--gray); }
  .device-row .device-current {
    font-size: 0.72rem; font-weight: 800; letter-spacing: 0.3px;
    color: var(--success); background: var(--success-soft);
    padding: 3px 10px; border-radius: 999px;
  }
  .device-row .device-remove {
    padding: 6px 12px; border-radius: 8px; font-size: 0.78rem; font-weight: 700;
    border: 1px solid var(--border); background: #fff; color: var(--gray);
    cursor: pointer; font-family: inherit; transition: all .25s ease;
  }
  .device-row .device-remove:hover { border-color: var(--danger-border); color: var(--danger); background: var(--danger-soft); }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .settings-layout { grid-template-columns: 1fr; }
    .settings-nav { position: static; }
    .settings-nav ul { display: flex; flex-wrap: wrap; gap: 6px; }
    .settings-nav button { width: auto; padding: 10px 14px; }
    .settings-nav .nav-sep { display: none; }
  }
  @media (max-width: 700px) {
    .form-grid { grid-template-columns: 1fr; }
    .setting-row { flex-direction: column; align-items: flex-start; gap: 12px; }
    .setting-row .setting-actions { width: 100%; justify-content: flex-start; }
    .card { padding: 22px 18px; }
    .settings-hero { padding: 60px 0 50px; }
    .toast { left: 16px; right: 16px; bottom: 16px; max-width: none; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .device-row { flex-wrap: wrap; }
    .form-actions { flex-direction: column; }
    .form-actions .btn { width: 100%; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    body.js .reveal { opacity: 1; transform: none; }
  }
</style>
</head>
<body>

<!-- ================= NAVBAR ================= -->


<!-- ================= HERO PARAMÈTRES ================= -->
<section class="settings-hero">
  <div class="container">
    <h1>Gérez vos <em>paramètres</em></h1>
    <p>Personnalisez votre expérience, ajustez vos préférences et sécurisez votre compte Cérémonia en toute simplicité.</p>
  </div>
</section>

<!-- ================= FIL D'ARIANE ================= -->
<div class="container">
  <nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="index.php">Accueil</a>
    <span class="sep">/</span>
    <a href="profil.php">Mon profil</a>
    <span class="sep">/</span>
    <span class="current">Paramètres</span>
  </nav>
</section>
</div>

<!-- ================= LAYOUT PARAMÈTRES ================= -->
<section style="padding-top: 24px;">
  <div class="container">
    <div class="settings-layout">

      <!-- ---------- MENU LATÉRAL ---------- -->
      <aside class="settings-nav" role="tablist" aria-label="Navigation des paramètres">
        <ul>
          <li><button class="is-current" type="button" data-panel="general"><span class="nav-ico">⚙️</span> Général</button></li>
          <li><button type="button" data-panel="notifications"><span class="nav-ico">🔔</span> Notifications</button></li>
          <li><button type="button" data-panel="confidentialite"><span class="nav-ico">🔒</span> Confidentialité</button></li>
          <li><button type="button" data-panel="securite"><span class="nav-ico">🛡️</span> Sécurité</button></li>
          <li><button type="button" data-panel="apparence"><span class="nav-ico">🎨</span> Apparence</button></li>
          <li class="nav-sep" aria-hidden="true"></li>
          <li><button type="button" data-panel="compte"><span class="nav-ico">👤</span> Compte</button></li>
          <li><button type="button" data-panel="danger"><span class="nav-ico">⚠️</span> Zone de danger</button></li>
        </ul>
      </aside>

      <!-- ---------- CONTENU ---------- -->
      <div class="settings-content">

        <!-- ===== GÉNÉRAL ===== -->
        <div class="settings-panel is-active" id="panel-general">
          <div class="panel-head">
            <span class="eyebrow">Préférences de base</span>
            <h2>Paramètres généraux</h2>
            <p>Configurez la langue, la devise et le fuseau horaire de votre compte.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">🌍</span>
              <h3>Langue &amp; région</h3>
            </div>
            <p class="card-desc">Choisissez la langue d'affichage et la devise utilisée pour les tarifs.</p>

            <div class="form-grid">
              <div class="form-field">
                <label for="langue">Langue de l'interface</label>
                <select id="langue" name="langue">
                  <option value="fr" selected>Français</option>
                  <option value="en">English</option>
                  <option value="es">Español</option>
                  <option value="de">Deutsch</option>
                  <option value="it">Italiano</option>
                </select>
              </div>
              <div class="form-field">
                <label for="devise">Devise</label>
                <select id="devise" name="devise">
                  <option value="EUR" selected>Euro (€)</option>
                  <option value="USD">Dollar américain ($)</option>
                  <option value="GBP">Livre sterling (£)</option>
                  <option value="CHF">Franc suisse (CHF)</option>
                </select>
              </div>
              <div class="form-field">
                <label for="fuseau">Fuseau horaire</label>
                <select id="fuseau" name="fuseau">
                  <option value="Europe/Paris" selected>(GMT+01:00) Paris</option>
                  <option value="Europe/London">(GMT+00:00) Londres</option>
                  <option value="Europe/Brussels">(GMT+01:00) Bruxelles</option>
                  <option value="America/Montreal">(GMT-05:00) Montréal</option>
                </select>
              </div>
              <div class="form-field">
                <label for="format-date">Format de date</label>
                <select id="format-date" name="format-date">
                  <option value="dd/mm/yyyy" selected>JJ/MM/AAAA</option>
                  <option value="mm/dd/yyyy">MM/JJ/AAAA</option>
                  <option value="yyyy-mm-dd">AAAA-MM-JJ</option>
                </select>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-primary" onclick="showToast('Préférences générales enregistrées !')">Enregistrer</button>
              <button type="button" class="btn btn-outline" onclick="this.closest('.card').querySelectorAll('select').forEach(s => s.selectedIndex = 0); showToast('Préférences réinitialisées.');">Réinitialiser</button>
            </div>
          </div>
        </div>

        <!-- ===== NOTIFICATIONS ===== -->
        <div class="settings-panel" id="panel-notifications">
          <div class="panel-head">
            <span class="eyebrow">Alertes</span>
            <h2>Notifications</h2>
            <p>Choisissez comment et quand vous souhaitez être averti.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">✉️</span>
              <h3>Notifications par e-mail</h3>
            </div>
            <p class="card-desc">Recevez un e-mail pour les événements importants de votre compte.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Nouvelles réponses prestataires</h4>
                <p>Être alerté quand un prestataire répond à une demande de devis.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Confirmations de réservation</h4>
                <p>Recevoir un e-mail de confirmation à chaque réservation validée.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Rappels d'événement</h4>
                <p>Un rappel automatique 7 jours avant chaque événement.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Newsletter Cérémonia</h4>
                <p>Inspirations, nouveautés et offres exclusives, une fois par mois.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox"><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.1s">
            <div class="card-title">
              <span class="card-ico">📱</span>
              <h3>Notifications par SMS</h3>
            </div>
            <p class="card-desc">Recevez des alertes par SMS sur votre numéro mobile.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Rappels de rendez-vous</h4>
                <p>Un SMS de rappel 24 h avant vos rendez-vous prestataires.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox"><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Alertes de paiement</h4>
                <p>Notification lors d'un paiement validé ou en attente.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="form-actions" style="border-top:none; padding-top:0;">
            <button type="button" class="btn btn-primary" onclick="showToast('Préférences de notifications enregistrées !')">Enregistrer les notifications</button>
          </div>
        </div>

        <!-- ===== CONFIDENTIALITÉ ===== -->
        <div class="settings-panel" id="panel-confidentialite">
          <div class="panel-head">
            <span class="eyebrow">Vie privée</span>
            <h2>Confidentialité</h2>
            <p>Contrôlez qui peut voir vos informations et comment vos données sont utilisées.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">👁️</span>
              <h3>Visibilité du profil</h3>
            </div>
            <p class="card-desc">Définissez ce que les prestataires peuvent voir de votre profil.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Profil public</h4>
                <p>Autoriser les prestataires à consulter votre profil et vos préférences.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Afficher mes avis</h4>
                <p>Rendre vos avis visibles sur les fiches des prestataires.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Partager mon e-mail</h4>
                <p>Permettre aux prestataires de vous contacter par e-mail.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox"><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Partager mon téléphone</h4>
                <p>Autoriser les prestataires à vous appeler ou envoyer un SMS.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.1s">
            <div class="card-title">
              <span class="card-ico">🍪</span>
              <h3>Cookies &amp; suivi</h3>
            </div>
            <p class="card-desc">Gérez les cookies utilisés pour améliorer votre expérience.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Cookies essentiels</h4>
                <p>Nécessaires au fonctionnement du site. Toujours activés.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked disabled><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Cookies analytiques</h4>
                <p>Nous aident à comprendre comment vous utilisez Cérémonia.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Cookies publicitaires</h4>
                <p>Personnaliser les annonces et offres que vous voyez.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox"><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="form-actions" style="border-top:none; padding-top:0;">
            <button type="button" class="btn btn-primary" onclick="showToast('Préférences de confidentialité enregistrées !')">Enregistrer</button>
          </div>
        </div>

        <!-- ===== SÉCURITÉ ===== -->
        <div class="settings-panel" id="panel-securite">
          <div class="panel-head">
            <span class="eyebrow">Protection</span>
            <h2>Sécurité du compte</h2>
            <p>Renforcez la sécurité de votre compte et surveillez vos connexions.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">🔑</span>
              <h3>Mot de passe</h3>
            </div>
            <p class="card-desc">Dernière modification : il y a 3 mois. Nous vous recommandons de le changer tous les 6 mois.</p>

            <div class="form-grid">
              <div class="form-field full">
                <label for="pw-current">Mot de passe actuel</label>
                <input type="password" id="pw-current" placeholder="••••••••">
              </div>
              <div class="form-field">
                <label for="pw-new">Nouveau mot de passe</label>
                <input type="password" id="pw-new" placeholder="••••••••">
                <span class="hint">Minimum 8 caractères, 1 majuscule, 1 chiffre.</span>
              </div>
              <div class="form-field">
                <label for="pw-confirm">Confirmer le nouveau mot de passe</label>
                <input type="password" id="pw-confirm" placeholder="••••••••">
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-primary" onclick="showToast('Mot de passe mis à jour avec succès !')">Mettre à jour le mot de passe</button>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.1s">
            <div class="card-title">
              <span class="card-ico">🛡️</span>
              <h3>Authentification à deux facteurs (2FA)</h3>
            </div>
            <p class="card-desc">Ajoutez une couche de sécurité supplémentaire à votre compte.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Activer la 2FA</h4>
                <p>Recevez un code de vérification lors de chaque connexion.</p>
              </div>
              <div class="setting-actions">
                <span class="security-badge warn">Non activée</span>
                <label class="switch"><input type="checkbox" id="toggle2fa"><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.2s">
            <div class="card-title">
              <span class="card-ico">💻</span>
              <h3>Appareils connectés</h3>
            </div>
            <p class="card-desc">Voici les appareils actuellement connectés à votre compte.</p>

            <div class="device-list">
              <div class="device-row">
                <span class="device-ico">🖥️</span>
                <div class="device-info">
                  <h4>Windows · Chrome</h4>
                  <p>Paris, France · Aujourd'hui à 14 h 32</p>
                </div>
                <span class="device-current">Appareil actuel</span>
              </div>
              <div class="device-row">
                <span class="device-ico">📱</span>
                <div class="device-info">
                  <h4>iPhone · Safari</h4>
                  <p>Paris, France · Il y a 2 jours</p>
                </div>
                <button type="button" class="device-remove" onclick="this.closest('.device-row').remove(); showToast('Appareil déconnecté.')">Déconnecter</button>
              </div>
              <div class="device-row">
                <span class="device-ico">💻</span>
                <div class="device-info">
                  <h4>MacBook · Firefox</h4>
                  <p>Lyon, France · Il y a 5 jours</p>
                </div>
                <button type="button" class="device-remove" onclick="this.closest('.device-row').remove(); showToast('Appareil déconnecté.')">Déconnecter</button>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-outline" onclick="showToast('Tous les autres appareils ont été déconnectés.')">Déconnecter tous les autres appareils</button>
            </div>
          </div>
        </div>

        <!-- ===== APPARENCE ===== -->
        <div class="settings-panel" id="panel-apparence">
          <div class="panel-head">
            <span class="eyebrow">Interface</span>
            <h2>Apparence</h2>
            <p>Personnalisez l'affichage de Cérémonia selon vos préférences.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">🌗</span>
              <h3>Thème</h3>
            </div>
            <p class="card-desc">Choisissez le thème qui vous convient le mieux.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Thème clair</h4>
                <p>Affichage lumineux, idéal en journée.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="radio" name="theme" value="light" checked><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Thème sombre</h4>
                <p>Réduit la fatigue oculaire, idéal le soir.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="radio" name="theme" value="dark"><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Automatique (système)</h4>
                <p>Suit le réglage de votre appareil.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="radio" name="theme" value="auto"><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.1s">
            <div class="card-title">
              <span class="card-ico">🔠</span>
              <h3>Accessibilité</h3>
            </div>
            <p class="card-desc">Ajustez l'affichage pour un meilleur confort visuel.</p>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Taille du texte</h4>
                <p>Choisissez la taille de police de l'interface.</p>
              </div>
              <div class="setting-actions">
                <select class="select-inline" id="font-size">
                  <option value="small">Petite</option>
                  <option value="medium" selected>Normale</option>
                  <option value="large">Grande</option>
                  <option value="xlarge">Très grande</option>
                </select>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Réduire les animations</h4>
                <p>Limiter les effets de mouvement dans l'interface.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox" id="reduce-anim"><span class="slider"></span></label>
              </div>
            </div>

            <div class="setting-row">
              <div class="setting-text">
                <h4>Contraste élevé</h4>
                <p>Améliorer la lisibilité pour les malvoyants.</p>
              </div>
              <div class="setting-actions">
                <label class="switch"><input type="checkbox"><span class="slider"></span></label>
              </div>
            </div>
          </div>

          <div class="form-actions" style="border-top:none; padding-top:0;">
            <button type="button" class="btn btn-primary" onclick="showToast('Préférences d\'apparence enregistrées !')">Enregistrer</button>
          </div>
        </div>

        <!-- ===== COMPTE ===== -->
        <div class="settings-panel" id="panel-compte">
          <div class="panel-head">
            <span class="eyebrow">Informations personnelles</span>
            <h2>Compte</h2>
            <p>Modifiez vos informations de compte et vos coordonnées de facturation.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">👤</span>
              <h3>Identité</h3>
            </div>
            <p class="card-desc">Ces informations apparaissent sur vos factures et vos échanges.</p>

            <div class="form-grid">
              <div class="form-field">
                <label for="c-prenom">Prénom</label>
                <input type="text" id="c-prenom" value="Camille">
              </div>
              <div class="form-field">
                <label for="c-nom">Nom</label>
                <input type="text" id="c-nom" value="Moreau">
              </div>
              <div class="form-field">
                <label for="c-email">Adresse e-mail</label>
                <input type="email" id="c-email" value="camille.moreau@email.fr">
              </div>
              <div class="form-field">
                <label for="c-tel">Téléphone</label>
                <input type="tel" id="c-tel" value="06 12 34 56 78">
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-primary" onclick="showToast('Informations de compte enregistrées !')">Enregistrer</button>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.1s">
            <div class="card-title">
              <span class="card-ico">🏠</span>
              <h3>Adresse de facturation</h3>
            </div>
            <p class="card-desc">Utilisée pour l'émission de vos factures.</p>

            <div class="form-grid">
              <div class="form-field full">
                <label for="c-adresse">Adresse</label>
                <input type="text" id="c-adresse" value="12 rue des Lilas">
              </div>
              <div class="form-field">
                <label for="c-cp">Code postal</label>
                <input type="text" id="c-cp" value="75011">
              </div>
              <div class="form-field">
                <label for="c-ville">Ville</label>
                <input type="text" id="c-ville" value="Paris">
              </div>
              <div class="form-field">
                <label for="c-pays">Pays</label>
                <select id="c-pays">
                  <option selected>France</option>
                  <option>Belgique</option>
                  <option>Suisse</option>
                  <option>Canada</option>
                  <option>Luxembourg</option>
                </select>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-primary" onclick="showToast('Adresse de facturation mise à jour !')">Enregistrer</button>
            </div>
          </div>
        </div>

        <!-- ===== ZONE DE DANGER ===== -->
        <div class="settings-panel" id="panel-danger">
          <div class="panel-head">
            <span class="eyebrow">Attention</span>
            <h2>Zone de danger</h2>
            <p>Ces actions sont irréversibles. À utiliser avec précaution.</p>
          </div>

          <div class="card reveal">
            <div class="card-title">
              <span class="card-ico">⬇️</span>
              <h3>Télécharger mes données</h3>
            </div>
            <p class="card-desc">Recevez une copie de toutes les données associées à votre compte Cérémonia.</p>
            <div class="form-actions" style="border-top:none; padding-top:0; margin-top:0;">
              <button type="button" class="btn btn-outline" onclick="showToast('Un e-mail vous sera envoyé sous 24 h.')">Demander mes données</button>
            </div>
          </div>

          <div class="card reveal" style="animation-delay:.05s">
            <div class="card-title">
              <span class="card-ico">🧹</span>
              <h3>Vider mon historique</h3>
            </div>
            <p class="card-desc">Supprimer définitivement l'historique de vos réservations terminées et de vos recherches.</p>
            <div class="form-actions" style="border-top:none; padding-top:0; margin-top:0;">
              <button type="button" class="btn btn-outline" onclick="if(confirm('Voulez-vous vraiment vider tout votre historique ?')) showToast('Historique vidé.')">Vider l'historique</button>
            </div>
          </div>

          <div class="danger-zone reveal" style="animation-delay:.1s">
            <h3>⚠️ Supprimer mon compte</h3>
            <p>Cette action supprimera définitivement votre compte, vos réservations, vos favoris et toutes vos données personnelles. Cette opération est irréversible.</p>
            <button type="button" class="btn btn-danger" onclick="if(confirm('Êtes-vous sûr de vouloir supprimer votre compte ? Cette action est irréversible.')) { if(confirm('Dernière confirmation : supprimer définitivement votre compte ?')) showToast('Compte supprimé. Redirection en cours…'); }">Supprimer définitivement mon compte</button>
          </div>
        </div>

      </div><!-- /.settings-content -->
    </div><!-- /.settings-layout -->
  </div>
</section>

<!-- ================= TOAST ================= -->
<div class="toast" id="toast" role="status" aria-live="polite">
  <span class="toast-ico">✓</span>
  <span id="toastMsg">Enregistré !</span>
</div>

<!-- ================= FOOTER ================= -->
<footer style="background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem;
    border-top: 3px solid var(--gold);">
  <div class="container">
    <div class="footer-grid" style="display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px;">
      <div>
        <div style="font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px;">Cérémonia</div>
        <p>La plateforme qui réunit lieux, traiteurs, DJ et décorateurs pour tous vos événements.</p>
      </div>
      <div>
        <h4 style="color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700;">Découvrir</h4>
        <ul style="list-style:none;">
          <li style="margin-bottom:10px;"><a href="salle.php">Lieux</a></li>
          <li style="margin-bottom:10px;"><a href="cuisine.php">Traiteurs</a></li>
          <li style="margin-bottom:10px;"><a href="detail.php?talent=dj">DJ</a></li>
          <li style="margin-bottom:10px;"><a href="detail.php?talent=decorateur">Décorateurs</a></li>
        </ul>
      </div>
      <div>
        <h4 style="color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700;">Pour les pros</h4>
        <ul style="list-style:none;">
          <li style="margin-bottom:10px;"><a href="#">Devenir partenaire</a></li>
          <li style="margin-bottom:10px;"><a href="#">Espace lieu</a></li>
          <li style="margin-bottom:10px;"><a href="#">Espace traiteur</a></li>
          <li style="margin-bottom:10px;"><a href="#">Espace DJ</a></li>
        </ul>
      </div>
      <div>
        <h4 style="color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700;">Aide</h4>
        <ul style="list-style:none;">
          <li style="margin-bottom:10px;"><a href="centre-aide.php">Centre d'aide</a></li>
          <li style="margin-bottom:10px;"><a href="contact.php">Nous contacter</a></li>
          <li style="margin-bottom:10px;"><a href="cgu.php">CGU</a></li>
          <li style="margin-bottom:10px;"><a href="confidentialite.php">Confidentialité</a></li>
          <li style="margin-bottom:10px;"><a href="faq.php">FAQ</a></li>
        </ul>
      </div>
    </div>
    <div style="border-top:1px solid #4A3A63; padding-top:24px;
        display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem;">
      <span>© 2026 Cérémonia. Tous droits réservés.</span>
      <span>Fait avec ♥ pour vos plus beaux événements.</span>
    </div>
  </div>
</footer>

<!-- ================= JS ================= -->
<script>
  document.body.classList.add('js');

  // Animation reveal
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

  // Navigation entre panneaux
  const navButtons = document.querySelectorAll('.settings-nav button[data-panel]');
  const panels = document.querySelectorAll('.settings-panel');

  navButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.panel;

      navButtons.forEach(b => b.classList.remove('is-current'));
      btn.classList.add('is-current');

      panels.forEach(p => p.classList.remove('is-active'));
      const panel = document.getElementById('panel-' + target);
      if (panel) {
        panel.classList.add('is-active');
        panel.querySelectorAll('.reveal').forEach(el => {
          el.classList.remove('visible');
          requestAnimationFrame(() => observer.observe(el));
        });
      }

      if (window.innerWidth < 980) {
        window.scrollTo({ top: document.querySelector('.settings-layout').offsetTop - 90, behavior: 'smooth' });
      }
    });
  });

  // Toast
  let toastTimer = null;
  function showToast(message) {
    const toast = document.getElementById('toast');
    const msg = document.getElementById('toastMsg');
    if (!toast || !msg) return;
    msg.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  }
  window.showToast = showToast;

  // Gestion 2FA : changement de badge
  const toggle2fa = document.getElementById('toggle2fa');
  if (toggle2fa) {
    toggle2fa.addEventListener('change', (e) => {
      const badge = e.target.closest('.setting-row').querySelector('.security-badge');
      if (e.target.checked) {
        badge.textContent = 'Activée';
        badge.classList.remove('warn');
        showToast('Authentification à deux facteurs activée.');
      } else {
        badge.textContent = 'Non activée';
        badge.classList.add('warn');
        showToast('Authentification à deux facteurs désactivée.');
      }
    });
  }

  // Gestion des switches avec feedback
  document.querySelectorAll('.switch input[type="checkbox"]:not(#toggle2fa)').forEach(input => {
    input.addEventListener('change', () => {
      const label = input.closest('.setting-row')?.querySelector('.setting-text h4')?.textContent || 'Préférence';
      showToast((input.checked ? 'Activé : ' : 'Désactivé : ') + label);
    });
  });

  // Réduire les animations : applique réellement la préférence
  const reduceAnim = document.getElementById('reduce-anim');
  if (reduceAnim) {
    reduceAnim.addEventListener('change', (e) => {
      document.body.style.setProperty(
        '--motion',
        e.target.checked ? 'reduce' : 'normal'
      );
      // Injection d'une règle globale simple
      let styleEl = document.getElementById('reduce-motion-style');
      if (!styleEl) {
        styleEl = document.createElement('style');
        styleEl.id = 'reduce-motion-style';
        document.head.appendChild(styleEl);
      }
      styleEl.textContent = e.target.checked
        ? '*, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }'
        : '';
    });
  }

  // Ouverture automatique d'un panneau via hash (#securite, #notifications, etc.)
  if (window.location.hash) {
    const panelName = window.location.hash.replace('#', '');
    const targetBtn = document.querySelector('.settings-nav button[data-panel="' + panelName + '"]');
    if (targetBtn) targetBtn.click();
  }
</script>

</body>
</html>