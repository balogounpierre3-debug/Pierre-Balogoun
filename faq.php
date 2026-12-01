<?php
// faq.php — Page autonome, aucun include requis
php require('header.php');

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FAQ — Cérémonia</title>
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
  .nav-links a.active { color: var(--gold-dark); }
  .nav-links a.active::after { width: 100%; }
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

  /* ---------- HERO FAQ ---------- */
  .faq-hero {
    position: relative; padding: 100px 0 80px;
    background:
      linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.65) 45%, rgba(201,162,39,0.55)),
      url('https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1600&q=80')
      center/cover no-repeat;
    color: #fff; overflow: hidden; text-align: center;
  }
  .faq-hero::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .faq-hero .container { position: relative; z-index: 2; }
  .breadcrumb { display: inline-flex; align-items: center; gap: 10px;
    font-size: 0.85rem; opacity: 0.9; margin-bottom: 22px;
    animation: fadeUp .7s .1s both; }
  .breadcrumb a { color: var(--gold-light); }
  .breadcrumb a:hover { color: #fff; }
  .breadcrumb span { opacity: 0.6; }
  .faq-hero h1 { font-size: clamp(2rem, 4.5vw, 3rem); font-weight: 800;
    line-height: 1.15; letter-spacing: -1px; margin-bottom: 18px;
    animation: fadeUp .8s .2s both; }
  .faq-hero h1 em { font-style: normal; color: var(--gold-light); }
  .faq-hero p.lead { font-size: 1.1rem; opacity: 0.94; max-width: 640px;
    margin: 0 auto 32px; animation: fadeUp .8s .3s both; }

  /* ---------- BARRE DE RECHERCHE FAQ ---------- */
  .faq-search-wrap { max-width: 640px; margin: 0 auto; animation: fadeUp .8s .4s both; }
  .faq-search {
    position: relative;
    background: #fff;
    border-radius: 999px;
    padding: 6px 6px 6px 24px;
    display: flex; align-items: center; gap: 12px;
    box-shadow: var(--shadow-lg);
    border: 1px solid rgba(255,255,255,0.5);
  }
  .faq-search .search-icon {
    font-size: 1.15rem; color: var(--gold-dark); flex-shrink: 0;
  }
  .faq-search input {
    flex: 1; border: none; outline: none; background: transparent;
    font-family: inherit; font-size: 1rem; color: var(--dark);
    padding: 12px 0;
  }
  .faq-search input::placeholder { color: var(--gray); }
  .faq-search .search-clear {
    width: 34px; height: 34px; border-radius: 50%; border: none;
    background: transparent; color: var(--gray); font-size: 1.1rem;
    cursor: pointer; display: none; place-items: center;
    transition: all .2s;
  }
  .faq-search .search-clear:hover { background: var(--light); color: var(--dark); }
  .faq-search.has-value .search-clear { display: grid; }
  .faq-search .btn-primary { padding: 12px 22px; font-size: .9rem; }

  /* ---------- SECTIONS ---------- */
  section { padding: 80px 0; }
  .section-head { text-align:center; max-width:640px; margin: 0 auto 56px; }
  .section-head .eyebrow { display:inline-block; font-size:0.8rem; font-weight:700;
    letter-spacing:1.5px; text-transform:uppercase; color: var(--gold-dark);
    margin-bottom:12px; position: relative; padding-bottom:8px; }
  .section-head .eyebrow::after { content:""; position:absolute; left:50%; bottom:0;
    transform: translateX(-50%); width:34px; height:2px; background: var(--gold);
    animation: pulseGold 2.5s infinite; }
  .section-head h2 { font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight:800;
    letter-spacing:-0.5px; margin-bottom:12px; color: var(--dark); }
  .section-head p { color: var(--gray); font-size:1.05rem; }

  /* ---------- CATÉGORIES (onglets) ---------- */
  .faq-cats {
    display: flex; flex-wrap: wrap; justify-content: center; gap: 10px;
    margin: -22px auto 40px; max-width: 900px; position: relative; z-index: 3;
  }
  .faq-cat {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 20px; border-radius: 999px;
    background: #fff; border: 1px solid var(--border);
    color: var(--gray); font-weight: 700; font-size: .88rem;
    font-family: inherit; cursor: pointer;
    transition: all .3s cubic-bezier(.2,.8,.2,1);
  }
  .faq-cat:hover {
    border-color: var(--gold); color: var(--gold-deep);
    transform: translateY(-2px); box-shadow: var(--shadow);
  }
  .faq-cat.is-current {
    background: var(--gold); border-color: var(--gold);
    color: var(--dark); box-shadow: var(--gold-shadow);
    transform: translateY(-2px);
  }

  /* ---------- LISTE FAQ ---------- */
  .faq-list { max-width: 820px; margin: 0 auto; }
  .faq-item { background:#fff; border:1px solid var(--border); border-radius: var(--radius);
    margin-bottom:14px; overflow: hidden;
    transition: box-shadow .25s, border-color .25s, transform .25s; }
  .faq-item:hover { box-shadow: var(--shadow); border-color: var(--gold-light); }
  .faq-item[open] { border-color: var(--gold); box-shadow: var(--shadow); }
  .faq-item summary {
    padding: 20px 24px; font-weight:700; font-size:1rem; cursor:pointer;
    list-style:none; display:flex; justify-content:space-between; align-items:center; gap:16px;
    transition: color .2s;
  }
  .faq-item summary:hover { color: var(--gold-deep); }
  .faq-item summary::-webkit-details-marker { display: none; }
  .faq-item summary::after { content:"+"; font-size:1.6rem; color: var(--gold);
    font-weight:400; transition: transform .25s; line-height:1; flex-shrink: 0; }
  .faq-item[open] summary::after { transform: rotate(45deg); }
  .faq-item p { padding: 0 24px 22px; color: var(--gray); font-size:0.95rem;
    animation: fadeUp .35s ease; }
  .faq-item .faq-tag {
    display: inline-block; margin-top: 8px; padding: 4px 12px;
    border-radius: 999px; background: var(--champagne);
    color: var(--gold-deep); font-size: .72rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .5px;
  }

  /* ---------- ÉTAT VIDE ---------- */
  .faq-empty {
    display: none; text-align: center; padding: 60px 20px;
    color: var(--gray);
  }
  .faq-empty.show { display: block; }
  .faq-empty .empty-icon { font-size: 3rem; margin-bottom: 16px; opacity: .5; }
  .faq-empty h3 { font-size: 1.15rem; color: var(--dark); margin-bottom: 8px; }
  .faq-empty p { font-size: .95rem; margin-bottom: 20px; }

  /* ---------- CTA CONTACT ---------- */
  .faq-contact {
    background: linear-gradient(135deg, var(--light) 0%, #ffffff 50%, var(--champagne) 100%);
    text-align: center; position: relative; overflow: hidden;
  }
  .faq-contact::before {
    content: ""; position: absolute; width: 500px; height: 500px; border-radius: 50%;
    top: -220px; right: -180px;
    background: radial-gradient(circle, rgba(201,162,39,.18), transparent 70%);
    pointer-events: none;
  }
  .faq-contact .container { position: relative; z-index: 1; }
  .faq-contact .contact-icon {
    width: 72px; height: 72px; margin: 0 auto 20px;
    border-radius: 20px;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); display: grid; place-items: center;
    font-size: 2rem; box-shadow: var(--gold-shadow);
  }
  .faq-contact h2 { font-size: clamp(1.5rem, 2.8vw, 2rem); font-weight: 800;
    margin-bottom: 12px; color: var(--dark); }
  .faq-contact p { color: var(--gray); font-size: 1rem; max-width: 520px;
    margin: 0 auto 28px; }
  .faq-contact .contact-buttons { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }

  /* ---------- CTA FINAL ---------- */
  .cta-final { background: linear-gradient(135deg, var(--dark), var(--dark-2) 40%, var(--gold-deep));
    background-size: 200% 200%; animation: gradientShift 8s ease infinite;
    color:#fff; text-align:center; position: relative; }
  .cta-final::before { content:""; position:absolute; top:0; left:0; right:0; height:4px;
    background: linear-gradient(90deg, var(--gold-deep), var(--gold-light), var(--gold-deep)); }
  .cta-final h2 { font-size: clamp(1.6rem, 3vw, 2.3rem); font-weight:800;
    margin-bottom:14px; color:#fff; }
  .cta-final p { opacity:0.92; margin-bottom:32px; max-width:520px;
    margin-left: auto; margin-right: auto; }
  .cta-final .btn-primary { background: var(--gold); color: var(--dark);
    padding:16px 40px; font-size:1.05rem; }
  .cta-final .btn-primary:hover { background: #fff; color: var(--gold-deep); transform: translateY(-2px); }

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem;
    border-top: 3px solid var(--gold); }
  .footer-grid { display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px; }
  footer h4 { color: var(--gold-light); font-size:0.95rem; margin-bottom:16px;
    font-weight:700; letter-spacing:0.3px; }
  footer ul { list-style:none; }
  footer li { margin-bottom:10px; }
  footer a { transition: color .2s, padding-left .2s; }
  footer a:hover { color: var(--gold); padding-left: 4px; }
  .footer-logo { font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px; }
  .footer-bottom { border-top:1px solid #4A3A63; padding-top:24px;
    display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    .faq-hero { padding: 70px 0 60px; }
    section { padding: 56px 0; }
    .faq-search { padding: 6px 6px 6px 18px; }
    .faq-search .btn-primary { padding: 10px 16px; font-size: .82rem; }
    .faq-cat { padding: 8px 16px; font-size: .82rem; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .footer-grid { grid-template-columns: 1fr; }
    .faq-item summary { padding: 18px 20px; font-size: .95rem; }
    .faq-item p { padding: 0 20px 20px; font-size: .9rem; }
    .faq-contact .contact-buttons { flex-direction: column; align-items: center; }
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


<!-- ================= HERO FAQ ================= -->
<section class="faq-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="Fil d'ariane">
      <a href="index.php">Accueil</a>
      <span>›</span>
      <span>FAQ</span>
    </nav>
    <h1>Foire <em>Aux Questions</em></h1>
    <p class="lead">
      Toutes les réponses aux questions que vous vous posez avant d'organiser votre événement.
      Utilisez la recherche ou parcourez par catégorie.
    </p>

    <div class="faq-search-wrap">
      <form class="faq-search" id="faqSearchForm" onsubmit="return false;">
        <span class="search-icon">🔍</span>
        <input type="text" id="faqSearchInput" placeholder="Rechercher une question…" aria-label="Rechercher dans la FAQ">
        <button type="button" class="search-clear" id="faqSearchClear" aria-label="Effacer la recherche">✕</button>
      </form>
    </div>
  </div>
</section>

<!-- ================= FAQ COMPLÈTE ================= -->
<section id="faq-list-section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Questions fréquentes</span>
      <h2>Vous avez une question ?</h2>
      <p>Filtrez par catégorie ou utilisez la recherche pour trouver la réponse en un instant.</p>
    </div>

    <!-- Catégories -->
    <div class="faq-cats reveal" role="tablist" aria-label="Catégories FAQ">
      <button class="faq-cat is-current" type="button" data-filter="all">📚 Toutes</button>
      <button class="faq-cat" type="button" data-filter="compte">👤 Compte</button>
      <button class="faq-cat" type="button" data-filter="reservation">📅 Réservation</button>
      <button class="faq-cat" type="button" data-filter="paiement">💳 Paiement</button>
      <button class="faq-cat" type="button" data-filter="prestataires">🏆 Prestataires</button>
      <button class="faq-cat" type="button" data-filter="annulation">❌ Annulation</button>
    </div>

    <!-- Liste -->
    <div class="faq-list reveal" id="faqList">

      <!-- COMPTE -->
      <details class="faq-item" data-cat="compte">
        <summary>Comment créer un compte sur Cérémonia ?</summary>
        <p>Cliquez sur « Connexion » en haut à droite, puis sur « Créer un compte ». Renseignez votre email et un mot de passe : c'est gratuit et instantané.</p>
        <span class="faq-tag">Compte</span>
      </details>

      <details class="faq-item" data-cat="compte">
        <summary>L'utilisation de la plateforme est-elle vraiment gratuite ?</summary>
        <p>Oui, la recherche, la mise en relation et la messagerie sont 100 % gratuites. Vous ne payez que la prestation réservée au prestataire.</p>
        <span class="faq-tag">Compte</span>
      </details>

      <details class="faq-item" data-cat="compte">
        <summary>J'ai oublié mon mot de passe, que faire ?</summary>
        <p>Sur la page de connexion, cliquez sur « Mot de passe oublié ». Un email vous sera envoyé pour le réinitialiser en quelques minutes.</p>
        <span class="faq-tag">Compte</span>
      </details>

      <!-- RÉSERVATION -->
      <details class="faq-item" data-cat="reservation">
        <summary>Comment réserver un prestataire ?</summary>
        <p>Décrivez votre événement, recevez des devis, comparez les offres, puis cliquez sur « Réserver » sur la fiche du prestataire choisi. Vous signez le contrat électronique et réglez en ligne.</p>
        <span class="faq-tag">Réservation</span>
      </details>

      <details class="faq-item" data-cat="reservation">
        <summary>Combien de temps pour recevoir des propositions ?</summary>
        <p>En moyenne 2 à 6 heures. Vous recevez une notification dès qu'un prestataire vous répond. Si aucun devis n'arrive après 24 h, notre équipe vous relance.</p>
        <span class="faq-tag">Réservation</span>
      </details>

      <details class="faq-item" data-cat="reservation">
        <summary>Puis-je réserver plusieurs prestataires en même temps ?</summary>
        <p>Absolument. Vous pouvez combiner un lieu, un traiteur, un DJ et un décorateur sur la même plateforme. Chaque prestation a son propre contrat et son propre paiement.</p>
        <span class="faq-tag">Réservation</span>
      </details>

      <details class="faq-item" data-cat="reservation">
        <summary>Puis-je modifier ma réservation après validation ?</summary>
        <p>Oui, tant que le prestataire accepte. Contactez-le directement via la messagerie Cérémonia. Toute modification peut entraîner un ajustement tarifaire.</p>
        <span class="faq-tag">Réservation</span>
      </details>

      <!-- PAIEMENT -->
      <details class="faq-item" data-cat="paiement">
        <summary>Quels sont les moyens de paiement acceptés ?</summary>
        <p>Carte bancaire (Visa, Mastercard), virement bancaire et, dans certains cas, paiement en plusieurs fois. Tout est sécurisé via notre partenaire de paiement certifié PCI-DSS.</p>
        <span class="faq-tag">Paiement</span>
      </details>

      <details class="faq-item" data-cat="paiement">
        <summary>Quand le prestataire est-il payé ?</summary>
        <p>Cérémonia encaisse le montant au moment de la réservation, le bloque, puis le reverse au prestataire <strong>après la réalisation de l'événement</strong>. Cela vous protège en cas de litige.</p>
        <span class="faq-tag">Paiement</span>
      </details>

      <details class="faq-item" data-cat="paiement">
        <summary>Est-ce que je reçois une facture ?</summary>
        <p>Oui. Une facture détaillée est automatiquement générée et disponible dans votre espace client dès la validation du paiement. Elle est téléchargeable en PDF.</p>
        <span class="faq-tag">Paiement</span>
      </details>

      <details class="faq-item" data-cat="paiement">
        <summary>Le paiement est-il vraiment sécurisé ?</summary>
        <p>Oui, à 100 %. Toutes les transactions passent par un protocole HTTPS chiffré et un prestataire bancaire certifié. Vos données bancaires ne sont jamais stockées sur nos serveurs.</p>
        <span class="faq-tag">Paiement</span>
      </details>

      <!-- PRESTATAIRES -->
      <details class="faq-item" data-cat="prestataires">
        <summary>Comment sont sélectionnés les prestataires ?</summary>
        <p>Chaque professionnel est vérifié avant référencement : SIRET, assurance professionnelle, références clients et, pour certains métiers, certificats spécifiques (hygiène, sécurité).</p>
        <span class="faq-tag">Prestataires</span>
      </details>

      <details class="faq-item" data-cat="prestataires">
        <summary>Puis-je voir les avis d'autres clients ?</summary>
        <p>Oui. Chaque fiche prestataire affiche la note moyenne, le nombre d'avis et les commentaires vérifiés. Seuls les clients ayant réellement réservé peuvent laisser un avis.</p>
        <span class="faq-tag">Prestataires</span>
      </details>

      <details class="faq-item" data-cat="prestataires">
        <summary>Que faire si le prestataire ne correspond pas à l'annonce ?</summary>
        <p>Contactez immédiatement notre support. Nous ouvrons une médiation sous 48 h. Si le litige est avéré, vous êtes remboursé selon les conditions du prestataire.</p>
        <span class="faq-tag">Prestataires</span>
      </details>

      <details class="faq-item" data-cat="prestataires">
        <summary>Puis-je contacter un prestataire avant de réserver ?</summary>
        <p>Oui, via la messagerie interne. Vous pouvez poser toutes vos questions, demander des précisions sur le devis ou organiser une visite avant de valider.</p>
        <span class="faq-tag">Prestataires</span>
      </details>

      <!-- ANNULATION -->
      <details class="faq-item" data-cat="annulation">
        <summary>Puis-je annuler une réservation ?</summary>
        <p>Oui. Chaque prestataire définit ses propres conditions d'annulation, affichées clairement avant la validation. Le remboursement dépend du délai : plus vous annulez tôt, plus vous êtes remboursé.</p>
        <span class="faq-tag">Annulation</span>
      </details>

      <details class="faq-item" data-cat="annulation">
        <summary>Que se passe-t-il en cas de force majeure ?</summary>
        <p>En cas de force majeure (maladie grave, catastrophe naturelle, etc.), notre équipe étudie votre dossier au cas par cas et peut procéder à un remboursement total ou à un report.</p>
        <span class="faq-tag">Annulation</span>
      </details>

      <details class="faq-item" data-cat="annulation">
        <summary>Et si c'est le prestataire qui annule ?</summary>
        <p>Vous êtes intégralement remboursé et nous vous proposons en priorité un prestataire équivalent disponible à la même date. Cérémonia prend en charge la recherche.</p>
        <span class="faq-tag">Annulation</span>
      </details>

      <details class="faq-item" data-cat="annulation">
        <summary>Combien de temps pour recevoir mon remboursement ?</summary>
        <p>Le remboursement est traité sous 5 à 10 jours ouvrés après validation de l'annulation. Le délai bancaire peut ajouter 2 à 3 jours selon votre banque.</p>
        <span class="faq-tag">Annulation</span>
      </details>

    </div>

    <!-- État vide -->
    <div class="faq-empty" id="faqEmpty">
      <div class="empty-icon">🔍</div>
      <h3>Aucun résultat trouvé</h3>
      <p>Essayez un autre mot-clé ou parcourez toutes les catégories.</p>
      <button class="btn btn-primary" type="button" id="faqResetFromEmpty">Voir toutes les questions</button>
    </div>
  </div>
</section>

<!-- ================= CONTACT ================= -->
<section class="faq-contact">
  <div class="container">
    <div class="contact-icon">💬</div>
    <h2 class="reveal">Vous n'avez pas trouvé votre réponse ?</h2>
    <p class="reveal" style="transition-delay:.1s">Notre équipe est disponible 7j/7 pour vous accompagner dans l'organisation de votre événement.</p>
    <div class="contact-buttons reveal" style="transition-delay:.2s">
      <a href="mailto:contact@ceremonia.fr" class="btn btn-primary">✉️ Nous écrire</a>
      <a href="tel:+33123456789" class="btn btn-outline">📞 01 23 45 67 89</a>
    </div>
  </div>
</section>

<!-- ================= CTA FINAL ================= -->
<section class="cta-final">
  <div class="container">
    <h2 class="reveal">Prêt à organiser votre événement ?</h2>
    <p class="reveal" style="transition-delay:.1s">Rejoignez des milliers de clients qui ont simplifié l'organisation de leur événement avec Cérémonia.</p>
    <a href="salle.php" class="btn btn-primary reveal" style="transition-delay:.2s">Commencer ma recherche</a>
  </div>
</section>

<!-- ================= FOOTER ================= -->
<?php require('footer.php');?>
<!-- ================= JS ================= -->
<script>
  document.body.classList.add('js');
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
</script>

<script>
/* =============================================================
   RECHERCHE + FILTRES FAQ
   ============================================================= */
(function () {
  'use strict';

  const list        = document.getElementById('faqList');
  const items       = list ? Array.from(list.querySelectorAll('.faq-item')) : [];
  const catButtons  = Array.from(document.querySelectorAll('.faq-cat'));
  const searchForm  = document.getElementById('faqSearchForm');
  const searchInput = document.getElementById('faqSearchInput');
  const searchClear = document.getElementById('faqSearchClear');
  const emptyBox    = document.getElementById('faqEmpty');
  const resetBtn    = document.getElementById('faqResetFromEmpty');

  if (!list || !items.length) return;

  // Normalisation : minuscules + suppression des accents
  function normalize(str) {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();
  }

  // Pré-calcul du texte de chaque item pour la recherche
  const itemData = items.map(item => {
    const question = item.querySelector('summary')?.textContent || '';
    const answer   = item.querySelector('p')?.textContent || '';
    return {
      el: item,
      cat: item.dataset.cat || '',
      text: normalize(question + ' ' + answer)
    };
  });

  let activeCat = 'all';
  let activeQuery = '';

  function applyFilters() {
    let visibleCount = 0;
    const q = normalize(activeQuery);

    itemData.forEach(({ el, cat, text }) => {
      const matchCat = activeCat === 'all' || cat === activeCat;
      const matchQuery = !q || text.includes(q);
      const visible = matchCat && matchQuery;

      el.style.display = visible ? '' : 'none';
      if (visible) visibleCount++;
    });

    // État vide
    if (visibleCount === 0) {
      emptyBox.classList.add('show');
      list.style.display = 'none';
    } else {
      emptyBox.classList.remove('show');
      list.style.display = '';
    }
  }

  // Clic sur une catégorie
  catButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      activeCat = btn.dataset.filter || 'all';
      catButtons.forEach(b => b.classList.toggle('is-current', b === btn));
      applyFilters();
    });
  });

  // Recherche
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      activeQuery = searchInput.value;
      searchForm?.classList.toggle('has-value', activeQuery.length > 0);
      applyFilters();
    });
  }

  // Effacer la recherche
  if (searchClear) {
    searchClear.addEventListener('click', () => {
      searchInput.value = '';
      activeQuery = '';
      searchForm?.classList.remove('has-value');
      searchInput.focus();
      applyFilters();
    });
  }

  // Réinitialiser depuis l'état vide
  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      activeCat = 'all';
      activeQuery = '';
      if (searchInput) searchInput.value = '';
      searchForm?.classList.remove('has-value');
      catButtons.forEach(b => b.classList.toggle('is-current', b.dataset.filter === 'all'));
      applyFilters();
    });
  }

  // Empêcher la soumission du formulaire
  if (searchForm) {
    searchForm.addEventListener('submit', e => e.preventDefault());
  }
})();
</script>

</body>
</html>