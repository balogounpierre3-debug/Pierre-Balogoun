<?php

require('header.php');

// ============================================================
//  cgu.php — Conditions Générales d'Utilisation Cérémonia
// ============================================================
$lastUpdate = '01 janvier 2026'; // à mettre à jour manuellement
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CGU — Cérémonia</title>
<meta name="description" content="Conditions Générales d'Utilisation de la plateforme Cérémonia.">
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
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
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
  .doc p { color: #3C3C3C; margin-bottom:14px; font-size:.96rem; }
  .doc p strong { color: var(--dark); }
  .doc ul { margin: 0 0 16px 22px; color:#3C3C3C; font-size:.96rem; }
  .doc li { margin-bottom:8px; }
  .doc li::marker { color: var(--gold); }

  .doc .note { display:flex; align-items:flex-start; gap:14px;
    background: #FBF8F1; border:1px solid var(--border); border-left:4px solid var(--gold);
    border-radius: 10px; padding: 16px 20px; margin: 20px 0; font-size:.92rem; color:#3C3C3C; }
  .doc .note .ico { font-size:1.15rem; flex-shrink:0; line-height:1.4; }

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
  }
  @media (max-width: 600px) {
    .footer-grid { grid-template-columns: 1fr; }
    .nav-actions .btn-ghost { display: none; }
    .doc-foot { flex-direction: column; align-items: flex-start; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    html { scroll-behavior: auto; }
  }
  @media print {
    .navbar, .page-head, footer, .print-btn, .toc, .doc-foot .btn { display: none !important; }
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
      <span class="eyebrow">Informations légales</span>
      <h1>Conditions Générales <em>d'Utilisation</em></h1>
      <p>Merci de lire attentivement ces conditions avant d'utiliser la plateforme Cérémonia.</p>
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
        Les présentes Conditions Générales d'Utilisation (ci-après « <strong>CGU</strong> ») régissent
        l'accès et l'utilisation du site <strong>ceremonie.fr</strong> et de l'ensemble de ses services.
        En créant un compte ou en naviguant sur le site, vous acceptez sans réserve les présentes CGU.
      </p>

      <!-- Sommaire -->
      <nav class="toc" aria-label="Sommaire des CGU">
        <h3>Sommaire</h3>
        <ol>
          <li><a href="#a1">Objet</a></li>
          <li><a href="#a2">Mentions légales</a></li>
          <li><a href="#a3">Compte utilisateur</a></li>
          <li><a href="#a4">Rôle de Cérémonia</a></li>
          <li><a href="#a5">Obligations des utilisateurs</a></li>
          <li><a href="#a6">Obligations des prestataires</a></li>
          <li><a href="#a7">Paiement et réservation</a></li>
          <li><a href="#a8">Annulation et remboursement</a></li>
          <li><a href="#a9">Responsabilité</a></li>
          <li><a href="#a10">Propriété intellectuelle</a></li>
          <li><a href="#a11">Données personnelles</a></li>
          <li><a href="#a12">Modification des CGU</a></li>
          <li><a href="#a13">Droit applicable</a></li>
          <li><a href="#a14">Contact</a></li>
        </ol>
      </nav>

      <!-- 1 -->
      <h2 id="a1">1. Objet</h2>
      <p>Les présentes CGU ont pour objet de définir les modalités d'accès et d'utilisation de la
         plateforme <strong>Cérémonia</strong>, service de mise en relation entre organisateurs
         d'événements et prestataires (salles, traiteurs, DJ, décorateurs, photographes, fleuristes,
         orchestres…).</p>
      <p>L'utilisation du site implique l'acceptation pleine et entière des présentes CGU.
         L'utilisateur qui n'accepte pas ces conditions doit renoncer à utiliser le service.</p>

      <!-- 2 -->
      <h2 id="a2">2. Mentions légales</h2>
      <p>Le site <strong>ceremonie.fr</strong> est édité par <strong>Cérémonie SAS</strong>,
         au capital de 10 000 €, immatriculée au RCS de Paris sous le numéro <strong>000 000 000</strong>,
         dont le siège social est situé à Paris (75000).</p>
      <ul>
        <li><strong>Directeur de la publication :</strong> [Nom à compléter]</li>
        <li><strong>Contact :</strong> <a href="mailto:contact@ceremonia.fr">contact@ceremonia.fr</a></li>
        <li><strong>Hébergeur :</strong> OVH SAS, 2 rue Kellermann, 59100 Roubaix</li>
      </ul>

      <!-- 3 -->
      <h2 id="a3">3. Compte utilisateur</h2>
      <p>L'inscription est gratuite et réservée aux personnes majeures (18 ans et plus).
         L'utilisateur s'engage à :</p>
      <ul>
        <li>Fournir des informations exactes, complètes et à jour ;</li>
        <li>Ne créer qu'un seul compte personnel ;</li>
        <li>Garder confidentiels ses identifiants de connexion ;</li>
        <li>Informer immédiatement Cérémonia en cas d'usage non autorisé de son compte.</li>
      </ul>
      <p>Cérémonia se réserve le droit de suspendre ou supprimer tout compte ne respectant pas les
         présentes CGU, sans préavis ni indemnité.</p>

      <!-- 4 -->
      <h2 id="a4">4. Rôle de Cérémonia</h2>
      <div class="note">
        <span class="ico">ℹ️</span>
        <span>Cérémonia agit en tant qu'<strong>intermédiaire technique</strong> de mise en relation.
              Elle n'est ni organisatrice, ni prestataire, ni agent commercial.</span>
      </div>
      <p>Le contrat de prestation est conclu <strong>directement</strong> entre le client et le
         prestataire. Cérémonia n'intervient pas dans l'exécution des prestations et ne saurait
         être tenue responsable de leur bonne réalisation.</p>

      <!-- 5 -->
      <h2 id="a5">5. Obligations des utilisateurs</h2>
      <p>L'utilisateur s'interdit notamment de :</p>
      <ul>
        <li>Publier tout contenu illégal, diffamatoire, raciste, xénophobe, violent ou portant atteinte à autrui ;</li>
        <li>Usurper l'identité d'un tiers ou fournir de fausses informations ;</li>
        <li>Utiliser la plateforme à des fins frauduleuses ou commerciales non autorisées ;</li>
        <li>Porter atteinte au bon fonctionnement du site (virus, scraping, injection, etc.) ;</li>
        <li>Contourner les systèmes de sécurité ou tenter d'accéder à des données non autorisées.</li>
      </ul>

      <!-- 6 -->
      <h2 id="a6">6. Obligations des prestataires</h2>
      <p>Les prestataires inscrits sur la plateforme s'engagent à :</p>
      <ul>
        <li>Fournir des informations exactes (tarifs, photos, disponibilités, qualifications) ;</li>
        <li>Disposer des assurances professionnelles et autorisations nécessaires à leur activité ;</li>
        <li>Honorer les réservations confirmées et prévenir au plus vite en cas d'imprévu ;</li>
        <li>Respecter la réglementation en vigueur (hygiène, sécurité, droit du travail, etc.) ;</li>
        <li>Ne pas contourner la plateforme pour conclure une transaction hors Cérémonia.</li>
      </ul>

      <!-- 7 -->
      <h2 id="a7">7. Paiement et réservation</h2>
      <p>Les modalités de paiement et de réservation sont détaillées dans les
         <a href="cgv.php">Conditions Générales de Vente (CGV)</a>. Les paiements en ligne sont
         sécurisés via un prestataire agréé (Stripe, PayPal…).</p>
      <p>Cérémonia peut percevoir une commission sur les transactions réalisées via la plateforme.
         Le taux et les modalités sont précisés avant chaque réservation.</p>

      <!-- 8 -->
      <h2 id="a8">8. Annulation et remboursement</h2>
      <p>Les conditions d'annulation et de remboursement sont précisées dans les CGV et rappelées
         lors de chaque réservation.</p>
      <p>En cas de litige, l'utilisateur peut recourir gratuitement au médiateur de la consommation
         dont les coordonnées figurent à l'article 14 des présentes CGU.</p>

      <!-- 9 -->
      <h2 id="a9">9. Responsabilité</h2>
      <p>Cérémonia met en œuvre tous les moyens raisonnables pour assurer la disponibilité et la
         fiabilité du service, sans garantie d'absence totale d'interruption ou d'erreur.</p>
      <p>Cérémonia ne saurait être tenue responsable :</p>
      <ul>
        <li>Des dommages indirects, pertes de données ou pertes d'exploitation ;</li>
        <li>Des manquements des prestataires ou des utilisateurs ;</li>
        <li>Des interruptions liées à des opérations de maintenance ou à des cas de force majeure ;</li>
        <li>Des contenus publiés par les utilisateurs et prestataires.</li>
      </ul>
      <p>Sa responsabilité est limitée au montant des sommes effectivement versées via la plateforme
         au cours des douze derniers mois.</p>

      <!-- 10 -->
      <h2 id="a10">10. Propriété intellectuelle</h2>
      <p>Le site, sa charte graphique, ses logos, son code source, ses bases de données et ses
         contenus sont la propriété exclusive de Cérémonia. Toute reproduction, représentation ou
         exploitation, totale ou partielle, sans autorisation écrite préalable, est interdite.</p>
      <p>Les contenus publiés par les prestataires (photos, textes, vidéos) restent leur propriété,
         mais ils accordent à Cérémonia une licence gratuite, non exclusive et mondiale d'affichage
         sur la plateforme et sur ses supports de communication.</p>

      <!-- 11 -->
      <h2 id="a11">11. Données personnelles</h2>
      <p>Le traitement des données personnelles est décrit dans notre
         <a href="confidentialite.php">Politique de confidentialité</a>.</p>
      <p>Conformément au RGPD et à la loi Informatique et Libertés, vous disposez d'un droit
         d'accès, de rectification, d'effacement, de limitation, de portabilité et d'opposition.
         Pour l'exercer : <a href="mailto:dpo@ceremonia.fr">dpo@ceremonia.fr</a>.</p>

      <!-- 12 -->
      <h2 id="a12">12. Modification des CGU</h2>
      <p>Cérémonia se réserve le droit de modifier les présentes CGU à tout moment. Les utilisateurs
         seront informés par e-mail au moins 15 jours avant l'entrée en vigueur des modifications.</p>
      <p>L'utilisation continue du service après cette date vaut acceptation des nouvelles CGU.
         En cas de refus, l'utilisateur peut demander la fermeture de son compte.</p>

      <!-- 13 -->
      <h2 id="a13">13. Droit applicable et juridiction</h2>
      <p>Les présentes CGU sont soumises au droit français. En cas de litige, et à défaut de
         résolution amiable, les tribunaux de Paris seront seuls compétents.</p>
      <p>Conformément à l'article L.612-1 du Code de la consommation, l'utilisateur consommateur
         peut recourir gratuitement à un médiateur de la consommation avant toute action judiciaire.</p>

      <!-- 14 -->
      <h2 id="a14">14. Contact</h2>
      <p>Pour toute question relative aux CGU :</p>
      <ul>
        <li><strong>E-mail :</strong> <a href="mailto:contact@ceremonia.fr">contact@ceremonia.fr</a></li>
        <li><strong>Formulaire de contact :</strong> <a href="contact.php">contact.php</a></li>
        <li><strong>Médiateur de la consommation :</strong>
            <a href="https://www.mediateur-conso.fr" target="_blank" rel="noopener">mediateur-conso.fr</a></li>
      </ul>

      <div class="doc-foot">
        <p>Version en vigueur au <?= htmlspecialchars($lastUpdate, ENT_QUOTES, 'UTF-8') ?>.</p>
        <a href="inscription.php" class="btn btn-primary">Créer un compte</a>
      </div>
    </article>

  </div>
</main>

<!-- ================= FOOTER ================= -->
<?php require('footer.php');?>

</body>
</html>