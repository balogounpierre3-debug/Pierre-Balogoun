<?php 

require('header.php');
 ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Comment ça marche — Cérémonia</title>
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
  @keyframes slideInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes slideInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }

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

  /* ---------- HERO SECONDAIRE ---------- */
  .how-hero {
    position: relative; padding: 100px 0 80px;
    background:
      linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.65) 45%, rgba(201,162,39,0.55)),
      url('https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=1600&q=80')
      center/cover no-repeat;
    color: #fff; overflow: hidden; text-align: center;
  }
  .how-hero::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .how-hero .container { position: relative; z-index: 2; }
  .breadcrumb { display: inline-flex; align-items: center; gap: 10px;
    font-size: 0.85rem; opacity: 0.9; margin-bottom: 22px;
    animation: fadeUp .7s .1s both; }
  .breadcrumb a { color: var(--gold-light); }
  .breadcrumb a:hover { color: #fff; }
  .breadcrumb span { opacity: 0.6; }
  .how-hero h1 { font-size: clamp(2rem, 4.5vw, 3rem); font-weight: 800;
    line-height: 1.15; letter-spacing: -1px; margin-bottom: 18px;
    animation: fadeUp .8s .2s both; }
  .how-hero h1 em { font-style: normal; color: var(--gold-light); }
  .how-hero p.lead { font-size: 1.1rem; opacity: 0.94; max-width: 640px;
    margin: 0 auto 32px; animation: fadeUp .8s .3s both; }
  .hero-cta { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;
    animation: fadeUp .8s .4s both; }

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

  /* ---------- TIMELINE ---------- */
  .timeline { position: relative; max-width: 900px; margin: 0 auto; padding: 20px 0; }
  .timeline::before { content: ""; position: absolute; left: 50%; top: 0; bottom: 0;
    width: 2px; transform: translateX(-50%);
    background: linear-gradient(180deg, transparent, var(--gold-light), var(--gold), var(--gold-light), transparent); }
  .tl-item { position: relative; display: grid; grid-template-columns: 1fr 80px 1fr;
    align-items: center; gap: 0; margin-bottom: 56px; }
  .tl-item:last-child { margin-bottom: 0; }
  .tl-item .tl-card { background: #fff; border: 1px solid var(--border);
    border-radius: var(--radius); padding: 28px 26px; box-shadow: var(--shadow);
    transition: transform .35s cubic-bezier(.2,.8,.2,1), box-shadow .35s ease, border-color .35s ease; }
  .tl-item .tl-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .tl-item .tl-card h3 { font-size: 1.15rem; font-weight: 800; margin-bottom: 8px; color: var(--dark); }
  .tl-item .tl-card p { color: var(--gray); font-size: .95rem; margin-bottom: 14px; }
  .tl-item .tl-card ul { list-style: none; display: grid; gap: 6px; margin-bottom: 16px; }
  .tl-item .tl-card ul li { display: flex; align-items: center; gap: 8px;
    font-size: .88rem; color: var(--dark); }
  .tl-item .tl-card ul li::before { content: "✓"; display: grid; place-items: center;
    width: 18px; height: 18px; border-radius: 50%;
    background: var(--gold); color: var(--dark);
    font-size: .7rem; font-weight: 800; flex-shrink: 0; }
  .tl-link { display: inline-flex; align-items: center; gap: 6px;
    font-size: .85rem; font-weight: 700; color: var(--gold-deep); transition: gap .25s; }
  .tl-link::after { content: "→"; transition: transform .3s; }
  .tl-link:hover { gap: 10px; }
  .tl-link:hover::after { transform: translateX(3px); }
  .tl-badge { grid-column: 2; width: 80px; height: 80px; border-radius: 50%;
    background: var(--gold); color: var(--dark);
    display: grid; place-items: center; font-weight: 800; font-size: 1.5rem;
    box-shadow: var(--gold-shadow); position: relative; z-index: 2;
    margin: 0 auto; transition: transform .35s; }
  .tl-item:hover .tl-badge { transform: scale(1.1) rotate(-6deg); }
  .tl-item.left .tl-card { grid-column: 1; text-align: right; }
  .tl-item.left .tl-card ul li { flex-direction: row-reverse; }
  .tl-item.left .tl-card .tl-link { flex-direction: row-reverse; }
  .tl-item.right .tl-card { grid-column: 3; text-align: left; }

  /* ---------- POURQUOI ---------- */
  .prestations { background: var(--light); position: relative; overflow: hidden; }
  .why-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 22px; }
  .why-card { background: #fff; border: 1px solid var(--border);
    border-radius: var(--radius); padding: 30px 26px; text-align: center;
    transition: transform .3s cubic-bezier(.2,.8,.2,1), box-shadow .3s ease, border-color .3s ease; }
  .why-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .why-icon { width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 16px;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); display: grid; place-items: center;
    font-size: 1.6rem; box-shadow: var(--gold-shadow); transition: transform .3s; }
  .why-card:hover .why-icon { transform: scale(1.1) rotate(-6deg); }
  .why-card h3 { font-size: 1.05rem; font-weight: 800; margin-bottom: 8px; color: var(--dark); }
  .why-card p { color: var(--gray); font-size: .9rem; }

  /* ---------- FAQ ---------- */
  .faq { background: var(--light); }
  .faq-list { max-width: 800px; margin: 0 auto; }
  .mini-faq { max-width: 780px; margin: 0 auto; }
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

  /* ---------- CTA FINAL ---------- */
  .how-cta { background: linear-gradient(135deg, var(--dark), var(--dark-2) 40%, var(--gold-deep));
    background-size: 200% 200%; animation: gradientShift 8s ease infinite;
    color: #fff; text-align: center; padding: 70px 0; position: relative; }
  .how-cta::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--gold-deep), var(--gold-light), var(--gold-deep)); }
  .how-cta h2 { font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; margin-bottom: 14px; }
  .how-cta p { opacity: .92; max-width: 560px; margin: 0 auto 28px; }
  .cta-buttons { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }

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
  @media (max-width: 860px) {
    .timeline::before { left: 32px; }
    .tl-item { grid-template-columns: 64px 1fr; gap: 16px; }
    .tl-badge { grid-column: 1; width: 64px; height: 64px; font-size: 1.25rem; margin: 0; }
    .tl-item.left .tl-card,
    .tl-item.right .tl-card { grid-column: 2; text-align: left; }
    .tl-item.left .tl-card ul li,
    .tl-item.left .tl-card .tl-link { flex-direction: row; }
  }
  @media (max-width: 700px) {
    .how-hero { padding: 70px 0 60px; }
    section { padding: 56px 0; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .footer-grid { grid-template-columns: 1fr; }
    .tl-item { margin-bottom: 40px; }
    .tl-item .tl-card { padding: 22px 20px; }
    .how-cta { padding: 50px 0; }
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


<!-- ================= HERO SECONDAIRE ================= -->
<section class="how-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="Fil d'ariane">
      <a href="index.php">Accueil</a>
      <span>›</span>
      <span>Comment ça marche</span>
    </nav>
    <h1>Organisez votre événement en <em>3 étapes simples</em></h1>
    <p class="lead">
      Décrivez votre projet, recevez des propositions personnalisées, réservez en ligne.
      Cérémonia s'occupe du reste.
    </p>
    <div class="hero-cta">
      <a href="salle.php" class="btn btn-primary">Trouver un lieu</a>
      <a href="cuisine.php" class="btn btn-outline" style="background:#fff;color:var(--dark);border-color:#fff;">Explorer la cuisine</a>
    </div>
  </div>
</section>

<!-- ================= TIMELINE DÉTAILLÉE ================= -->
<section id="processus">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Le parcours client</span>
      <h2>De l'idée à la célébration</h2>
      <p>Chaque étape est pensée pour vous faire gagner du temps, sans sacrifier la qualité.</p>
    </div>

    <div class="timeline">

      <!-- Étape 1 -->
      <div class="tl-item left reveal">
        <div class="tl-card">
          <h3>Décrivez votre événement</h3>
          <p>Type, date, lieu, nombre d'invités, budget, ambiance : remplissez un formulaire unique en moins de 2 minutes.</p>
          <ul>
            <li>Mariage, anniversaire, séminaire, gala…</li>
            <li>Ville, région, lieu préféré</li>
            <li>Nombre de convives estimé</li>
            <li>Budget global ou par poste</li>
          </ul>
          <a href="salle.php" class="tl-link">Créer mon événement</a>
        </div>
        <div class="tl-badge">1</div>
      </div>

      <!-- Étape 2 -->
      <div class="tl-item right reveal">
        <div class="tl-badge">2</div>
        <div class="tl-card">
          <h3>Recevez des propositions</h3>
          <p>En quelques heures, les prestataires disponibles vous envoient leurs offres détaillées. Comparez-les côte à côte.</p>
          <ul>
            <li>Devis clairs et sans surprise</li>
            <li>Photos, menus, services inclus</li>
            <li>Notes et avis vérifiés</li>
            <li>Messagerie directe avec les pros</li>
          </ul>
          <a href="cuisine.php" class="tl-link">Voir les traiteurs</a>
        </div>
      </div>

      <!-- Étape 3 -->
      <div class="tl-item left reveal">
        <div class="tl-card">
          <h3>Réservez et payez en ligne</h3>
          <p>Validez votre prestataire, signez le contrat électronique et réglez en toute sécurité. Cérémonia reverse le montant après l'événement.</p>
          <ul>
            <li>Paiement sécurisé (CB, virement)</li>
            <li>Contrat et facture téléchargeables</li>
            <li>Annulation encadrée</li>
            <li>Support client 7j/7</li>
          </ul>
          <a href="detail.php" class="tl-link">Voir un exemple de fiche</a>
        </div>
        <div class="tl-badge">3</div>
      </div>

    </div>
  </div>
</section>

<!-- ================= POURQUOI CÉRÉMONIA ================= -->
<section class="prestations">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Pourquoi Cérémonia</span>
      <h2>Une plateforme pensée pour vous</h2>
      <p>Des prestataires vérifiés, un paiement sécurisé, un accompagnement humain.</p>
    </div>

    <div class="why-grid">
      <div class="why-card reveal" style="transition-delay:.05s">
        <div class="why-icon">🛡️</div>
        <h3>Prestataires vérifiés</h3>
        <p>SIRET, assurances et références contrôlés avant chaque référencement.</p>
      </div>
      <div class="why-card reveal" style="transition-delay:.15s">
        <div class="why-icon">💳</div>
        <h3>Paiement sécurisé</h3>
        <p>Vos fonds sont bloqués jusqu'à la fin de l'événement, puis reversés au pro.</p>
      </div>
      <div class="why-card reveal" style="transition-delay:.25s">
        <div class="why-icon">💬</div>
        <h3>Accompagnement humain</h3>
        <p>Une équipe basée en France vous répond 7j/7 par chat ou téléphone.</p>
      </div>
      <div class="why-card reveal" style="transition-delay:.35s">
        <div class="why-icon">✨</div>
        <h3>Tout au même endroit</h3>
        <p>Lieu, traiteur, DJ, déco, photo : combinez plusieurs talents en un clic.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= MINI FAQ ================= -->
<section id="faq-how">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Questions rapides</span>
      <h2>Vous hésitez encore ?</h2>
      <p>Les réponses aux questions que l'on nous pose le plus souvent.</p>
    </div>

    <div class="faq-list mini-faq">
      <details class="faq-item reveal" style="transition-delay:.05s">
        <summary>Combien de temps pour recevoir des devis ?</summary>
        <p>En moyenne 2 à 6 heures. Vous recevez une notification dès qu'un prestataire répond.</p>
      </details>
      <details class="faq-item reveal" style="transition-delay:.1s">
        <summary>Puis-je inviter plusieurs prestataires à me répondre ?</summary>
        <p>Oui. Vous pouvez envoyer votre brief à plusieurs traiteurs ou lieux simultanément et comparer les offres.</p>
      </details>
      <details class="faq-item reveal" style="transition-delay:.15s">
        <summary>Que se passe-t-il si je dois annuler ?</summary>
        <p>Chaque prestataire définit ses conditions. Elles sont affichées clairement avant la réservation. Le remboursement dépend du délai d'annulation.</p>
      </details>
      <details class="faq-item reveal" style="transition-delay:.2s">
        <summary>Le service est-il vraiment gratuit ?</summary>
        <p>Oui, la recherche, la mise en relation et la messagerie sont 100 % gratuites. Seule la prestation réservée est payante.</p>
      </details>
    </div>
  </div>
</section>

<!-- ================= CTA FINAL ================= -->
<section class="how-cta">
  <div class="container">
    <h2 class="reveal">Prêt à passer à l'action ?</h2>
    <p class="reveal" style="transition-delay:.1s">Créez votre événement en 2 minutes et recevez vos premiers devis aujourd'hui.</p>
    <div class="cta-buttons">
      <a href="salle.php" class="btn btn-primary reveal" style="transition-delay:.2s">Trouver un lieu</a>
      <a href="cuisine.php" class="btn btn-outline reveal" style="transition-delay:.3s;background:transparent;color:#fff;border-color:rgba(255,255,255,.4);">Voir les traiteurs</a>
    </div>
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

</body>
</html>