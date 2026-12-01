<?php
php require('header.php');

// ============================================================
//  confidentialite.php — Politique de confidentialité Cérémonia
// ============================================================
$lastUpdate = '01 janvier 2026'; // à mettre à jour manuellement
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Politique de confidentialité — Cérémonia</title>
<meta name="description" content="Politique de confidentialité et protection des données personnelles (RGPD) de la plateforme Cérémonia.">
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
  html { scroll-behavior: smooth; }
  body { font-family: var(--font); color: var(--dark); background: var(--light);
         line-height: 1.7; -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: var(--gold-deep); text-decoration: none; font-weight: 700; transition: color .2s; }
  a:hover { color: var(--gold-dark); text-decoration: underline; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }
  .container-narrow { max-width: 900px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }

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
  .nav-links a { color: var(--gray); transition: color .2s; position: relative; font-weight: 500; }
  .nav-links a::after { content:""; position:absolute; left:0; bottom:-6px; width:0; height:2px;
    background: var(--gold); transition: width .3s ease; }
  .nav-links a:hover { color: var(--gold-dark); text-decoration: none; }
  .nav-links a:hover::after { width: 100%; }
  .nav-actions { display:flex; gap:12px; align-items:center; }
  .btn { display:inline-block; padding:12px 24px; border-radius:10px; font-weight:700;
         font-size:0.95rem; cursor:pointer; border:none; transition: all .25s ease;
         text-align:center; position: relative; overflow: hidden; font-family: inherit; }
  .btn-ghost { background: transparent; color: var(--dark); font-weight: 600; }
  .btn-ghost:hover { color: var(--gold-dark); text-decoration: none; }
  .btn-primary { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-primary::after { content:""; position:absolute; top:0; left:-75%; width:50%; height:100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
    transform: skewX(-20deg); transition: left .5s; }
  .btn-primary:hover::after { left: 125%; }
  .btn-primary:hover { background: var(--dark); color: var(--gold); transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(42,27,61,0.30); text-decoration: none; }

  /* ---------- EN-TÊTE DE PAGE ---------- */
  .page-head {
    position: relative; padding: 80px 0 100px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.62) 45%, rgba(201,162,39,0.60)),
      url('https://images.unsplash.com/photo-1519225421980-715cb0215aed?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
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
  .page-head .updated { display:inline-flex; align-items:center; gap:8px; margin-top:22px;
    padding:9px 20px; border-radius:999px;
    background: rgba(255,255,255,.12); border:1px solid rgba(232,212,139,.42);
    backdrop-filter: blur(10px); font-size:.82rem; font-weight:700; }

  /* ---------- DOCUMENT ---------- */
  .doc-wrapper { position: relative; z-index: 3; margin-top: -50px; padding-bottom: 70px; }
  .doc {
    background:#fff; border:1px solid var(--border); border-radius: 24px;
    padding: 52px 56px; box-shadow: var(--shadow-lg);
    position: relative; overflow: hidden;
    animation: fadeUp .8s .1s cubic-bezier(.2,.8,.2,1) both;
  }
  .doc::before { content:""; position:absolute; top:0; left:0; right:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }

  .doc-intro { font-size:1rem; color: var(--gray); margin-bottom:34px;
    padding-bottom:28px; border-bottom:1px dashed var(--border); }
  .doc-intro strong { color: var(--dark); }

  /* Bandeau RGPD */
  .rgpd-banner { display:flex; align-items:flex-start; gap:16px;
    background: linear-gradient(135deg, #FFFDF7, var(--champagne));
    border:1px solid var(--gold-light); border-left:4px solid var(--gold);
    border-radius: 14px; padding: 20px 24px; margin-bottom: 32px; }
  .rgpd-banner .ico { font-size:1.5rem; flex-shrink:0; line-height:1.3; }
  .rgpd-banner strong { display:block; color: var(--dark); font-size:.95rem; margin-bottom:4px; }
  .rgpd-banner span { font-size:.9rem; color: var(--gray); }

  /* Sommaire */
  .toc { background: linear-gradient(135deg, #FFFDF7, var(--champagne));
    border:1px solid var(--gold-light); border-radius: 16px;
    padding: 24px 28px; margin-bottom: 40px; position: relative; }
  .toc::before { content:""; position:absolute; left:0; top:20px; bottom:20px; width:4px;
    background: linear-gradient(180deg, var(--gold), var(--gold-light)); border-radius: 2px; }
  .toc h3 { font-size:.8rem; font-weight:800; letter-spacing:1.5px; text-transform:uppercase;
    color: var(--gold-deep); margin-bottom:14px; padding-left: 8px; }
  .toc ol { list-style: none; counter-reset: toc; padding-left: 8px;
    display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; }
  .toc li { counter-increment: toc; font-size:.92rem; display: flex; gap: 10px; align-items: baseline; }
  .toc li::before { content: counter(toc, decimal-leading-zero); font-weight:800;
    color: var(--gold-dark); font-size:.82rem; flex-shrink:0; }
  .toc a { color: var(--dark); font-weight: 600; transition: color .2s, padding-left .2s; }
  .toc a:hover { color: var(--gold-deep); text-decoration: none; padding-left: 4px; }

  /* Articles */
  .doc h2 { font-size:1.15rem; font-weight:800; color: var(--dark);
    margin: 36px 0 14px; display:flex; align-items:center; gap:12px;
    scroll-margin-top: 90px; }
  .doc h2::before { content:""; width:4px; height:22px; background: var(--gold);
    border-radius: 2px; display:inline-block; flex-shrink:0; }
  .doc h2:first-of-type { margin-top: 0; }
  .doc h3 { font-size:1rem; font-weight:800; color: var(--dark);
    margin: 22px 0 10px; scroll-margin-top: 90px; }
  .doc p { color: #3C3C3C; margin-bottom:14px; font-size:.96rem; }
  .doc p strong { color: var(--dark); }
  .doc ul { margin: 0 0 16px 22px; color:#3C3C3C; font-size:.96rem; }
  .doc li { margin-bottom:8px; }
  .doc li::marker { color: var(--gold); }

  .doc .note { display:flex; align-items:flex-start; gap:14px;
    background: #FBF8F1; border:1px solid var(--border); border-left:4px solid var(--gold);
    border-radius: 10px; padding: 16px 20px; margin: 20px 0; font-size:.92rem; color:#3C3C3C; }
  .doc .note .ico { font-size:1.15rem; flex-shrink:0; line-height:1.4; }

  /* Tableau des données */
  .data-table { width:100%; border-collapse: collapse; margin: 18px 0 24px;
    font-size:.9rem; border-radius: 12px; overflow: hidden;
    box-shadow: 0 4px 14px rgba(42,27,61,.06); }
  .data-table thead { background: linear-gradient(135deg, var(--dark), var(--dark-2)); color:#fff; }
  .data-table th { padding: 13px 16px; text-align:left; font-weight:800;
    font-size:.78rem; letter-spacing:.6px; text-transform:uppercase; }
  .data-table td { padding: 13px 16px; border-bottom: 1px solid var(--border); color:#3C3C3C; }
  .data-table tbody tr { background:#fff; transition: background .2s; }
  .data-table tbody tr:nth-child(even) { background: var(--light); }
  .data-table tbody tr:hover { background: var(--champagne); }
  .data-table tbody tr:last-child td { border-bottom: none; }

  /* Cartes de droits RGPD */
  .rights-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px; margin: 20px 0 24px; }
  .right-card { background:#fff; border:1px solid var(--border); border-radius: 14px;
    padding: 18px 20px; transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .right-card:hover { border-color: var(--gold); box-shadow: var(--shadow);
    transform: translateY(-3px); }
  .right-card .rc-icon { width: 42px; height: 42px; border-radius: 12px;
    display:grid; place-items:center; margin-bottom:12px; font-size:1.15rem;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep)); color: var(--dark);
    box-shadow: var(--gold-shadow); }
  .right-card h4 { font-size:.92rem; font-weight:800; color: var(--dark); margin-bottom:6px; }
  .right-card p { font-size:.84rem; color: var(--gray); margin: 0; }

  /* Bloc contact DPO */
  .dpo-box { background: linear-gradient(135deg, var(--dark), var(--dark-2) 60%, var(--gold-deep));
    color:#fff; border-radius: 18px; padding: 30px 34px; margin: 24px 0 8px;
    position: relative; overflow: hidden; }
  .dpo-box::before { content:""; position:absolute; top:0; left:0; right:0; height:3px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold)); }
  .dpo-box h4 { color: var(--gold-light); font-size:.8rem; letter-spacing:1.5px;
    text-transform:uppercase; margin-bottom: 10px; }
  .dpo-box p { color: rgba(255,255,255,.9); font-size:.94rem; margin-bottom:10px; }
  .dpo-box a { color: var(--gold-light); font-weight: 800; }
  .dpo-box a:hover { color: #fff; }

  .doc-foot { margin-top: 44px; padding-top: 28px; border-top: 1px dashed var(--border);
    display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:18px; }
  .doc-foot p { font-size:.85rem; color: var(--gray); margin:0; }
  .doc-foot .btn { padding: 11px 22px; font-size: .9rem; }

  /* Bouton imprimer */
  .print-btn { position: absolute; top: 22px; right: 22px; z-index: 4;
    display:inline-flex; align-items:center; gap:8px; padding: 9px 16px;
    border-radius: 10px; border:1px solid var(--border); background:#fff;
    color: var(--gray); font-family: inherit; font-weight:700; font-size:.82rem;
    cursor: pointer; transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .print-btn:hover { border-color: var(--gold); color: var(--gold-deep);
    background: var(--champagne); transform: translateY(-2px); box-shadow: var(--shadow); }

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem;
    border-top: 3px solid var(--gold); }
  .footer-grid { display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px; }
  footer h4 { color: var(--gold-light); font-size:0.95rem; margin-bottom:16px;
    font-weight:700; letter-spacing:0.3px; }
  footer ul { list-style:none; }
  footer li { margin-bottom:10px; }
  footer a { color: #B8AECB; font-weight: 500; transition: color .2s, padding-left .2s; }
  footer a:hover { color: var(--gold); padding-left: 4px; text-decoration: none; }
  .footer-logo { font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px; }
  .footer-bottom { border-top:1px solid #4A3A63; padding-top:24px;
    display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    .doc { padding: 34px 24px; border-radius: 18px; }
    .doc h2 { font-size: 1.05rem; }
    .toc ol { grid-template-columns: 1fr; }
    .print-btn { top: 14px; right: 14px; padding: 8px 12px; font-size: .76rem; }
    .page-head { padding: 56px 0 80px; }
    .data-table { font-size: .82rem; }
    .data-table th, .data-table td { padding: 10px 12px; }
  }
  @media (max-width: 600px) {
    .footer-grid { grid-template-columns: 1fr; }
    .nav-actions .btn-ghost { display: none; }
    .doc-foot { flex-direction: column; align-items: flex-start; }
    .rights-grid { grid-template-columns: 1fr; }
    .dpo-box { padding: 24px 22px; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    html { scroll-behavior: auto; }
  }
  @media print {
    .navbar, .page-head, footer, .print-btn, .toc, .doc-foot .btn,
    .rgpd-banner, .dpo-box { display: none !important; }
    .doc { box-shadow: none; border: none; padding: 0; }
    .doc-wrapper { margin-top: 0; }
    body { background: #fff; color: #000; }
  }
</style>
</head>
<body>

<!-- ================= NAVBAR ================= -->
<?php require('header.php');?>

<!-- ================= EN-TÊTE ================= -->
<section class="page-head">
  <div class="container">
    <div class="page-head-content">
      <span class="eyebrow">Vos données, vos droits</span>
      <h1>Politique de <em>confidentialité</em></h1>
      <p>Comment Cérémonia collecte, utilise et protège vos données personnelles.</p>
      <span class="updated">📅 Dernière mise à jour : <?= htmlspecialchars($lastUpdate, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
  </div>
</section>

<!-- ================= DOCUMENT ================= -->
<main class="doc-wrapper">
  <div class="container-narrow">

    <article class="doc">
      <button type="button" class="print-btn" onclick="window.print()">🖨️ Imprimer / PDF</button>

      <p class="doc-intro">
        La présente politique de confidentialité décrit la manière dont
        <strong>Cérémonia SAS</strong> collecte, utilise, stocke et protège vos données
        personnelles, conformément au <strong>Règlement Général sur la Protection des Données
        (RGPD — UE 2016/679)</strong> et à la loi française <strong>Informatique et Libertés</strong>
        du 6 janvier 1978 modifiée.
      </p>

      <!-- Bandeau RGPD -->
      <div class="rgpd-banner">
        <span class="ico">🛡️</span>
        <span>
          <strong>Engagement Cérémonia</strong>
          Vos données ne sont jamais revendues à des tiers. Vous gardez le contrôle total
          et pouvez exercer vos droits à tout moment en contactant notre DPO.
        </span>
      </div>

      <!-- Sommaire -->
      <nav class="toc" aria-label="Sommaire de la politique de confidentialité">
        <h3>Sommaire</h3>
        <ol>
          <li><a href="#a1">Responsable du traitement</a></li>
          <li><a href="#a2">Données collectées</a></li>
          <li><a href="#a3">Finalités du traitement</a></li>
          <li><a href="#a4">Bases légales</a></li>
          <li><a href="#a5">Durée de conservation</a></li>
          <li><a href="#a6">Destinataires des données</a></li>
          <li><a href="#a7">Transferts hors UE</a></li>
          <li><a href="#a8">Cookies et traceurs</a></li>
          <li><a href="#a9">Vos droits RGPD</a></li>
          <li><a href="#a10">Sécurité des données</a></li>
          <li><a href="#a11">Mineurs</a></li>
          <li><a href="#a12">Modifications</a></li>
          <li><a href="#a13">Réclamation (CNIL)</a></li>
          <li><a href="#a14">Contact DPO</a></li>
        </ol>
      </nav>

      <!-- 1 -->
      <h2 id="a1">1. Responsable du traitement</h2>
      <p>Le responsable du traitement des données personnelles est :</p>
      <ul>
        <li><strong>Cérémonia SAS</strong>, au capital de 10 000 €</li>
        <li>Siège social : Paris (75000), France</li>
        <li>RCS Paris : 000 000 000</li>
        <li>Contact : <a href="mailto:contact@ceremonia.fr">contact@ceremonia.fr</a></li>
      </ul>

      <!-- 2 -->
      <h2 id="a2">2. Données collectées</h2>
      <p>Nous collectons uniquement les données nécessaires au fonctionnement du service :</p>

      <table class="data-table">
        <thead>
          <tr>
            <th>Catégorie</th>
            <th>Exemples</th>
            <th>Obligatoire ?</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Identité</td>
            <td>Prénom, nom</td>
            <td>Oui</td>
          </tr>
          <tr>
            <td>Coordonnées</td>
            <td>E-mail, téléphone</td>
            <td>Oui (e-mail), Non (téléphone)</td>
          </tr>
          <tr>
            <td>Compte</td>
            <td>Mot de passe (haché), rôle, type d'événement</td>
            <td>Oui</td>
          </tr>
          <tr>
            <td>Transaction</td>
            <td>Réservations, devis, historique de paiement</td>
            <td>Oui</td>
          </tr>
          <tr>
            <td>Navigation</td>
            <td>Adresse IP, pages visitées, cookies</td>
            <td>Oui (technique)</td>
          </tr>
          <tr>
            <td>Contenus publiés</td>
            <td>Photos, avis, messages</td>
            <td>Non</td>
          </tr>
        </tbody>
      </table>

      <div class="note">
        <span class="ico">ℹ️</span>
        <span>Aucune donnée sensible (santé, religion, orientation sexuelle, origine ethnique…)
              n'est collectée par Cérémonia.</span>
      </div>

      <!-- 3 -->
      <h2 id="a3">3. Finalités du traitement</h2>
      <p>Vos données sont utilisées pour :</p>
      <ul>
        <li>Créer et gérer votre compte utilisateur ;</li>
        <li>Mettre en relation clients et prestataires ;</li>
        <li>Traiter les réservations et paiements ;</li>
        <li>Vous envoyer des notifications liées à votre événement ;</li>
        <li>Améliorer nos services et lutter contre la fraude ;</li>
        <li>Respecter nos obligations légales et comptables ;</li>
        <li>Avec votre accord : vous envoyer notre newsletter.</li>
      </ul>

      <!-- 4 -->
      <h2 id="a4">4. Bases légales</h2>
      <p>Chaque traitement repose sur une base légale précise :</p>
      <ul>
        <li><strong>Exécution du contrat :</strong> création de compte, réservation, paiement ;</li>
        <li><strong>Consentement :</strong> cookies non essentiels, newsletter ;</li>
        <li><strong>Intérêt légitime :</strong> amélioration du service, sécurité, prévention de la fraude ;</li>
        <li><strong>Obligation légale :</strong> facturation, comptabilité, lutte anti-blanchiment.</li>
      </ul>

      <!-- 5 -->
      <h2 id="a5">5. Durée de conservation</h2>
      <ul>
        <li><strong>Compte actif :</strong> pendant toute la durée de la relation contractuelle ;</li>
        <li><strong>Compte inactif :</strong> suppression après 3 ans d'inactivité ;</li>
        <li><strong>Factures :</strong> 10 ans (obligation comptable) ;</li>
        <li><strong>Cookies :</strong> 13 mois maximum ;</li>
        <li><strong>Données de prospection :</strong> 3 ans à compter du dernier contact.</li>
      </ul>

      <!-- 6 -->
      <h2 id="a6">6. Destinataires des données</h2>
      <p>Vos données peuvent être transmises uniquement à :</p>
      <ul>
        <li>Nos <strong>prestataires techniques</strong> (hébergement, paiement, e-mailing) ;</li>
        <li>Le <strong>prestataire choisi</strong>, uniquement dans le cadre d'une réservation ;</li>
        <li>Les <strong>autorités compétentes</strong>, sur réquisition légale.</li>
      </ul>
      <p><strong>Cérémonia ne vend ni ne loue vos données personnelles à des tiers.</strong></p>

      <!-- 7 -->
      <h2 id="a7">7. Transferts hors Union Européenne</h2>
      <p>Certains de nos sous-traitants peuvent être situés en dehors de l'UE. Dans ce cas, nous
         encadrons ces transferts par des <strong>clauses contractuelles types</strong> validées
         par la Commission européenne ou tout autre mécanisme légal approprié.</p>

      <!-- 8 -->
      <h2 id="a8">8. Cookies et traceurs</h2>
      <p>Cérémonia utilise plusieurs types de cookies :</p>
      <ul>
        <li><strong>Cookies essentiels :</strong> session, authentification, panier (obligatoires) ;</li>
        <li><strong>Cookies de mesure d'audience :</strong> statistiques anonymes ;</li>
        <li><strong>Cookies marketing :</strong> uniquement avec votre consentement explicite.</li>
      </ul>
      <p>Vous pouvez à tout moment modifier vos préférences via notre bandeau cookies ou les
         paramètres de votre navigateur.</p>

      <!-- 9 -->
      <h2 id="a9">9. Vos droits RGPD</h2>
      <p>Conformément au RGPD, vous disposez des droits suivants :</p>

      <div class="rights-grid">
        <div class="right-card">
          <div class="rc-icon">👁️</div>
          <h4>Droit d'accès</h4>
          <p>Obtenir une copie de toutes vos données personnelles.</p>
        </div>
        <div class="right-card">
          <div class="rc-icon">✏️</div>
          <h4>Droit de rectification</h4>
          <p>Corriger toute donnée inexacte ou incomplète.</p>
        </div>
        <div class="right-card">
          <div class="rc-icon">🗑️</div>
          <h4>Droit à l'effacement</h4>
          <p>Demander la suppression de vos données (« droit à l'oubli »).</p>
        </div>
        <div class="right-card">
          <div class="rc-icon">⏸️</div>
          <h4>Droit à la limitation</h4>
          <p>Limiter temporairement l'usage de vos données.</p>
        </div>
        <div class="right-card">
          <div class="rc-icon">📦</div>
          <h4>Droit à la portabilité</h4>
          <p>Recevoir vos données dans un format structuré et lisible.</p>
        </div>
        <div class="right-card">
          <div class="rc-icon">🚫</div>
          <h4>Droit d'opposition</h4>
          <p>Vous opposer au traitement pour motif légitime.</p>
        </div>
      </div>

      <p>Pour exercer ces droits, contactez notre DPO. Une réponse vous sera apportée
         sous <strong>30 jours maximum</strong>.</p>

      <!-- 10 -->
      <h2 id="a10">10. Sécurité des données</h2>
      <p>Cérémonia met en œuvre des mesures techniques et organisationnelles adaptées :</p>
      <ul>
        <li>Chiffrement <strong>HTTPS / TLS</strong> de toutes les communications ;</li>
        <li>Hachage des mots de passe (algorithme <strong>bcrypt</strong>) ;</li>
        <li>Contrôle d'accès strict aux bases de données ;</li>
        <li>Sauvegardes régulières et chiffrées ;</li>
        <li>Surveillance des tentatives d'intrusion.</li>
      </ul>

      <!-- 11 -->
      <h2 id="a11">11