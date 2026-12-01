<?php 

require('header.php');
 ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Centre d'aide — Cérémonia</title>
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
  img { max-width: 100%; display: block; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes fadeIn { from { opacity:0;} to { opacity:1;} }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes slideInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes slideInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }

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

  /* ---------- HERO AIDE ---------- */
  .help-hero {
    position: relative; padding: 90px 0 80px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.65) 45%, rgba(201,162,39,0.55)),
      url('https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color: #fff; overflow: hidden; text-align: center;
  }
  .help-hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .help-hero h1 { font-size: clamp(2rem, 4.5vw, 3rem); font-weight: 800; line-height: 1.15;
    letter-spacing: -1px; margin-bottom: 18px; animation: fadeUp .9s .1s both; }
  .help-hero h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .help-hero h1 em::after { content:""; position:absolute; left:0; bottom:4px; width:100%; height:8px;
    background: rgba(201,162,39,0.25); z-index:-1; border-radius: 4px; }
  .help-hero p { font-size: 1.15rem; opacity: 0.95; max-width: 620px; margin: 0 auto 36px;
    animation: fadeUp .9s .25s both; }

  /* Barre de recherche d'aide */
  .help-search {
    max-width: 680px; margin: 0 auto; position: relative;
    animation: fadeUp .9s .4s both;
  }
  .help-search input {
    width: 100%; padding: 18px 24px 18px 58px; border-radius: 999px;
    border: 1px solid var(--gold-light); font-size: 1rem; font-family: inherit;
    background: #fff; color: var(--dark); outline: none;
    box-shadow: var(--shadow-lg); transition: all .3s ease;
  }
  .help-search input::placeholder { color: var(--gray); }
  .help-search input:focus { border-color: var(--gold); box-shadow: 0 12px 32px rgba(201,162,39,0.25); }
  .help-search .search-icon {
    position: absolute; left: 22px; top: 50%; transform: translateY(-50%);
    font-size: 1.25rem; color: var(--gold-dark); pointer-events: none;
  }

  /* ---------- CATÉGORIES ---------- */
  .help-categories { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
  .help-cat-card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 32px 28px; text-align: center; cursor: pointer;
    transition: transform .3s cubic-bezier(.2,.8,.2,1), box-shadow .3s ease, border-color .3s ease;
    position: relative; overflow: hidden;
  }
  .help-cat-card::before {
    content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light));
    transform: scaleX(0); transform-origin: left; transition: transform .35s ease;
  }
  .help-cat-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .help-cat-card:hover::before { transform: scaleX(1); }
  .help-cat-icon {
    width: 60px; height: 60px; margin: 0 auto 18px; border-radius: 16px;
    background: var(--champagne); display: grid; place-items: center;
    font-size: 1.6rem; color: var(--gold-deep); transition: all .35s ease;
  }
  .help-cat-card:hover .help-cat-icon { background: var(--gold); color: var(--dark); transform: scale(1.08) rotate(-4deg); }
  .help-cat-card h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; color: var(--dark); }
  .help-cat-card p { font-size: 0.9rem; color: var(--gray); margin-bottom: 16px; }
  .help-cat-card .cat-link {
    font-size: 0.85rem; font-weight: 700; color: var(--gold-dark);
    display: inline-flex; align-items: center; gap: 6px; transition: gap .3s ease;
  }
  .help-cat-card:hover .cat-link { gap: 10px; }
  .help-cat-card .cat-link::after { content: "→"; transition: transform .3s; }
  .help-cat-card:hover .cat-link::after { transform: translateX(3px); }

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

  /* ---------- FAQ AIDE ---------- */
  .help-faq { background: var(--light); }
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

  /* ---------- CONTACT SUPPORT ---------- */
  .support-cta {
    background: linear-gradient(135deg, var(--dark), var(--dark-2) 40%, var(--gold-deep));
    background-size: 200% 200%; animation: gradientShift 8s ease infinite;
    color: #fff; text-align: center; position: relative; border-radius: 26px;
    padding: 64px 40px; overflow: hidden;
  }
  .support-cta::before { content:""; position:absolute; top:0; left:0; right:0; height:4px;
    background: linear-gradient(90deg, var(--gold-deep), var(--gold-light), var(--gold-deep)); }
  .support-cta .support-icon {
    width: 70px; height: 70px; margin: 0 auto 22px; border-radius: 50%;
    background: rgba(201,162,39,0.2); border: 1px solid var(--gold-light);
    display: grid; place-items: center; font-size: 1.8rem;
  }
  .support-cta h2 { font-size: clamp(1.5rem, 2.8vw, 2.1rem); font-weight: 800;
    margin-bottom: 14px; color: #fff; }
  .support-cta p { opacity: 0.92; margin-bottom: 32px; max-width: 520px;
    margin-left: auto; margin-right: auto; }
  .support-cta .btn-primary { background: var(--gold); color: var(--dark);
    padding: 16px 40px; font-size: 1.05rem; }
  .support-cta .btn-primary:hover { background: #fff; color: var(--gold-deep); transform: translateY(-2px); }
  .support-cta .btn-outline { border-color: rgba(255,255,255,0.4); color: #fff; margin-left: 12px; }
  .support-cta .btn-outline:hover { border-color: var(--gold); background: rgba(201,162,39,0.15); color: var(--gold-light); }

  /* ---------- RESSOURCES ---------- */
  .resources-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 22px; }
  .resource-card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 28px 26px; transition: all .3s cubic-bezier(.2,.8,.2,1);
    display: flex; flex-direction: column; gap: 12px;
  }
  .resource-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .resource-card .res-icon { font-size: 1.8rem; }
  .resource-card h3 { font-size: 1.05rem; font-weight: 700; color: var(--dark); }
  .resource-card p { font-size: 0.9rem; color: var(--gray); flex: 1; }
  .resource-card .res-link {
    font-size: 0.85rem; font-weight: 700; color: var(--gold-dark);
    display: inline-flex; align-items: center; gap: 6px; transition: gap .3s ease;
  }
  .resource-card:hover .res-link { gap: 10px; }
  .resource-card .res-link::after { content: "→"; transition: transform .3s; }
  .resource-card:hover .res-link::after { transform: translateX(3px); }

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
    .support-cta { padding: 48px 28px; }
  }
  @media (max-width: 700px) {
    .help-hero { padding: 64px 0 56px; }
    .help-search input { padding: 16px 20px 16px 50px; font-size: 0.95rem; }
    .help-search .search-icon { left: 18px; font-size: 1.1rem; }
    .support-cta .btn-outline { margin-left: 0; margin-top: 12px; }
    .support-cta .btn { width: 100%; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .footer-grid { grid-template-columns: 1fr; }
    section { padding: 56px 0; }
    .help-categories { grid-template-columns: 1fr; }
    .resources-grid { grid-template-columns: 1fr; }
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
<?php require('header.php');?>
<!-- ================= HERO AIDE ================= -->
<section class="help-hero">
  <div class="container">
    <h1>Comment pouvons-nous <em>vous aider</em> ?</h1>
    <p>Recherchez une réponse, parcourez les catégories ou contactez notre équipe support. Nous sommes là pour vous accompagner à chaque étape.</p>
    <div class="help-search">
      <span class="search-icon">🔍</span>
      <input type="search" id="helpSearch" placeholder="Rechercher une question, un mot-clé…" aria-label="Rechercher dans le centre d'aide">
    </div>
  </div>
</section>

<!-- ================= CATÉGORIES ================= -->
<section>
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Catégories</span>
      <h2>Explorez par thème</h2>
      <p>Des réponses claires et rapides, classées par sujet pour trouver l'information en un clin d'œil.</p>
    </div>

    <div class="help-categories">
      <a class="help-cat-card reveal" href="faq.php#reservation" style="transition-delay:.05s">
        <div class="help-cat-icon">📅</div>
        <h3>Réservation &amp; devis</h3>
        <p>Comment réserver une salle, un traiteur ou un talent, et demander un devis personnalisé.</p>
        <span class="cat-link">Consulter</span>
      </a>

      <a class="help-cat-card reveal" href="faq.php#paiement" style="transition-delay:.10s">
        <div class="help-cat-icon">💳</div>
        <h3>Paiement &amp; facturation</h3>
        <p>Moyens de paiement acceptés, acomptes, factures et remboursements en toute sécurité.</p>
        <span class="cat-link">Consulter</span>
      </a>

      <a class="help-cat-card reveal" href="faq.php#compte" style="transition-delay:.15s">
        <div class="help-cat-icon">👤</div>
        <h3>Compte &amp; connexion</h3>
        <p>Créer un compte, modifier vos informations, réinitialiser votre mot de passe.</p>
        <span class="cat-link">Consulter</span>
      </a>

      <a class="help-cat-card reveal" href="faq.php#prestataires" style="transition-delay:.20s">
        <div class="help-cat-icon">🏛️</div>
        <h3>Prestataires &amp; partenaires</h3>
        <p>Devenir partenaire, gérer vos annonces, répondre aux demandes clients.</p>
        <span class="cat-link">Consulter</span>
      </a>

      <a class="help-cat-card reveal" href="faq.php#annulation" style="transition-delay:.25s">
        <div class="help-cat-icon">🔄</div>
        <h3>Annulation &amp; litiges</h3>
        <p>Annuler une réservation, gérer un imprévu ou ouvrir un litige avec un prestataire.</p>
        <span class="cat-link">Consulter</span>
      </a>

      <a class="help-cat-card reveal" href="faq.php#securite" style="transition-delay:.30s">
        <div class="help-cat-icon">🔒</div>
        <h3>Sécurité &amp; confidentialité</h3>
        <p>Protection des données, paiements sécurisés et bonnes pratiques sur la plateforme.</p>
        <span class="cat-link">Consulter</span>
      </a>
    </div>
  </div>
</section>

<!-- ================= FAQ AIDE ================= -->
<section class="help-faq">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Questions fréquentes</span>
      <h2>Les réponses aux questions les plus posées</h2>
      <p>Une sélection des interrogations les plus courantes de nos utilisateurs.</p>
    </div>

    <div class="faq-list">
      <details class="faq-item reveal" open>
        <summary>Comment réserver un prestataire sur Cérémonia ?</summary>
        <p>Recherchez le lieu, le traiteur ou le talent qui vous intéresse, consultez sa fiche détaillée puis cliquez sur « Réserver ». Vous pourrez préciser la date, le nombre d'invités et vos besoins. Le prestataire vous répond sous 24 à 48 h avec un devis personnalisé.</p>
      </details>

      <details class="faq-item reveal" style="transition-delay:.05s">
        <summary>Quels sont les moyens de paiement acceptés ?</summary>
        <p>Nous acceptons les cartes bancaires (Visa, Mastercard, American Express), les virements bancaires et, selon les prestataires, le paiement en plusieurs fois. Tous les paiements sont sécurisés et cryptés.</p>
      </details>

      <details class="faq-item reveal" style="transition-delay:.10s">
        <summary>Puis-je annuler une réservation ?</summary>
        <p>Oui, chaque prestataire définit ses conditions d'annulation. Elles sont indiquées sur sa fiche et dans votre contrat. En cas d'annulation, les sommes déjà versées peuvent être remboursées selon les modalités prévues.</p>
      </details>

      <details class="faq-item reveal" style="transition-delay:.15s">
        <summary>Comment devenir partenaire (lieu, traiteur, DJ…) ?</summary>
        <p>Cliquez sur « Devenir partenaire » dans le pied de page, remplissez le formulaire de candidature et notre équipe vous recontactera pour valider votre profil et publier vos annonces.</p>
      </details>

      <details class="faq-item reveal" style="transition-delay:.20s">
        <summary>Mes données personnelles sont-elles protégées ?</summary>
        <p>Absolument. Cérémonia respecte le RGPD et met en œuvre des mesures techniques et organisationnelles pour protéger vos données. Consultez notre politique de confidentialité pour plus de détails.</p>
      </details>

      <details class="faq-item reveal" style="transition-delay:.25s">
        <summary>Comment contacter le support ?</summary>
        <p>Vous pouvez nous écrire via le formulaire de contact, par e-mail à support@ceremonia.fr ou par téléphone du lundi au vendredi, de 9 h à 18 h. Nous répondons généralement en moins de 24 h.</p>
      </details>
    </div>
  </div>
</section>

<!-- ================= CONTACT SUPPORT ================= -->
<section>
  <div class="container">
    <div class="support-cta reveal">
      <div class="support-icon">💬</div>
      <h2>Vous ne trouvez pas votre réponse ?</h2>
      <p>Notre équipe support est disponible pour vous aider personnellement. Écrivez-nous, nous vous répondrons rapidement.</p>
      <a href="contact.php" class="btn btn-primary">Contacter le support</a>
      <a href="faq.php" class="btn btn-outline">Voir toutes les FAQ</a>
    </div>
  </div>
</section>

<!-- ================= RESSOURCES ================= -->
<section style="background: var(--light);">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Ressources utiles</span>
      <h2>Guides &amp; outils pour bien organiser</h2>
      <p>Des contenus pratiques pour vous accompagner dans la préparation de votre événement.</p>
    </div>

    <div class="resources-grid">
      <a class="resource-card reveal" href="comment.php" style="transition-delay:.05s">
        <div class="res-icon">📖</div>
        <h3>Guide de l'organisateur</h3>
        <p>Les étapes clés pour planifier un événement réussi, du budget à la coordination le jour J.</p>
        <span class="res-link">Lire le guide</span>
      </a>

      <a class="resource-card reveal" href="faq.php" style="transition-delay:.10s">
        <div class="res-icon">❓</div>
        <h3>FAQ complète</h3>
        <p>Toutes les réponses à vos questions, classées par thème, pour avancer en toute autonomie.</p>
        <span class="res-link">Consulter la FAQ</span>
      </a>

      <a class="resource-card reveal" href="cgu.php" style="transition-delay:.15s">
        <div class="res-icon">📜</div>
        <h3>Conditions générales</h3>
        <p>CGU, politique de confidentialité et mentions légales de la plateforme Cérémonia.</p>
        <span class="res-link">Lire les CGU</span>
      </a>

      <a class="resource-card reveal" href="contact.php" style="transition-delay:.20s">
        <div class="res-icon">✉️</div>
        <h3>Nous contacter</h3>
        <p>Une question spécifique ? Écrivez-nous et recevez une réponse personnalisée sous 24 h.</p>
        <span class="res-link">Écrire au support</span>
      </a>
    </div>
  </div>
</section>

<!-- ================= FOOTER ================= -->
<?php require('footer.php');?>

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

  // Recherche simple dans la FAQ (filtrage live)
  const searchInput = document.getElementById('helpSearch');
  const faqItems = document.querySelectorAll('.help-faq .faq-item');

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const query = searchInput.value.trim().toLowerCase();
      faqItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        const match = query === '' || text.includes(query);
        item.style.display = match ? '' : 'none';
        if (match && query !== '') item.setAttribute('open', '');
        if (query === '') item.removeAttribute('open');
      });
    });
  }
</script>

</body>
</html>