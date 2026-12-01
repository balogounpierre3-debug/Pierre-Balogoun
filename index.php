<?php 
require('header.php'); 

/* ============================================================
   RÉCUPÉRATION DES PRESTATIONS + AUTEUR (prestataire)
   $inscrit = connexion PDO (déjà dans header.php)
   Seulement les prestations VALIDÉES
   ============================================================ */

$sql = "
    SELECT
        p.id,
        p.nom,
        p.type,
        p.prix,
        p.description,
        p.image_principale,
        p.effectif,
        p.adresse,
        p.statut,
        p.created_at,
        pr.nom_public,
        pr.localisation AS localisation_presta,
        pr.logo_path,
        pr.email AS email_presta,
        pr.telephone AS tel_presta
    FROM prestation p
    INNER JOIN prestataire pr ON pr.id = p.prestataire_id
    WHERE p.statut = 'valide'
    ORDER BY p.created_at DESC
";

$stmt = $inscrit->prepare($sql);
$stmt->execute();
$prestations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$prestationsSalle   = array_values(array_filter($prestations, fn($p) => $p['type'] === 'salle'));
$prestationsCuisine = array_values(array_filter($prestations, fn($p) => $p['type'] === 'cuisine'));

/* Helpers */
function prixFcfa($montant) {
    return number_format((float)$montant, 0, ',', ' ') . ' FCFA';
}

function imageSrc($path) {
    $path = trim((string)$path);
    if ($path === '') {
        return 'prestation/assets/img/placeholder.png';
    }
    // La BDD stocke "uploads/prestations/xxx.png"
    // Le dossier réel est "prestation/uploads/prestations/xxx.png"
    return htmlspecialchars('prestation/' . ltrim($path, '/'), ENT_QUOTES, 'UTF-8');
}

function initialeAuteur($nom) {
    $nom = trim((string)$nom);
    return $nom === '' ? '?' : mb_strtoupper(mb_substr($nom, 0, 1));
}

function extrait($texte, $max = 80) {
    $texte = trim(strip_tags((string)$texte));
    if (mb_strlen($texte) <= $max) return $texte;
    return mb_substr($texte, 0, $max) . '…';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cérémonia — Organisez votre événement sans stress</title>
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
  @keyframes imageZoomIn { from { transform: scale(1.25); opacity: 0; } to { transform: scale(1); opacity: 1; } }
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

  /* ---------- HERO ---------- */
  .hero { position: relative; padding: 80px 0 100px;
    background: linear-gradient(135deg, rgba(42,27,61,0.88), rgba(42,27,61,0.55) 45%, rgba(201,162,39,0.55)),
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color:#fff; overflow:hidden; }
  .hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .hero-content { max-width:720px; position: relative; z-index:2; }
  .hero h1 { font-size: clamp(2rem, 4.5vw, 3.25rem); font-weight: 800; line-height: 1.15;
    letter-spacing:-1px; margin-bottom:20px; animation: fadeUp .9s .1s both; }
  .hero h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .hero h1 em::after { content:""; position:absolute; left:0; bottom:4px; width:100%; height:8px;
    background: rgba(201,162,39,0.25); z-index:-1; border-radius: 4px; }
  .hero p.subtitle { font-size:1.15rem; opacity:0.95; margin-bottom:32px; max-width:560px;
    animation: fadeUp .9s .25s both; }
  .search-bar { background:#fff; border-radius: var(--radius); padding:10px;
    display:grid; grid-template-columns: 1.2fr 1fr 1fr auto; gap:8px;
    box-shadow: var(--shadow-lg); max-width:820px; border:1px solid var(--gold-light);
    animation: fadeUp .9s .4s both; }
  .search-field { display:flex; flex-direction:column; padding:8px 14px; border-right:1px solid var(--border); }
  .search-field:last-of-type { border-right:none; }
  .search-field label { font-size:0.72rem; font-weight:700; text-transform:uppercase;
    letter-spacing:0.5px; color: var(--gold-dark); }
  .search-field input, .search-field select { border:none; outline:none; font-size:0.92rem;
    color: var(--gray); background: transparent; font-family: inherit; padding: 4px 0; width: 100%; }
  .search-bar .btn-primary { padding:14px 26px; font-size:1rem; }
  .hero-stats { display:flex; gap:40px; margin-top:40px; flex-wrap:wrap;
    animation: fadeUp .9s .55s both; }
  .hero-stat { animation: fadeUp .9s both; }
  .hero-stat:nth-child(1) { animation-delay: .6s; }
  .hero-stat:nth-child(2) { animation-delay: .7s; }
  .hero-stat:nth-child(3) { animation-delay: .8s; }
  .hero-stat strong { display:block; font-size:1.6rem; font-weight:800; color: var(--gold-light); }
  .hero-stat span { font-size:0.88rem; opacity:0.9; }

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

  /* ---------- STEPS ---------- */
  .steps { display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:28px; }
  .step { background: var(--light); border-radius: var(--radius); padding:36px 28px;
    position: relative; transition: transform .25s, box-shadow .25s, border-color .25s;
    border:1px solid var(--border); }
  .step:hover { transform: translateY(-6px); box-shadow: var(--shadow); border-color: var(--gold); }
  .step-num { display:inline-flex; align-items:center; justify-content:center;
    width:44px; height:44px; border-radius:12px; background: var(--gold); color: var(--dark);
    font-weight:800; font-size:1.1rem; margin-bottom:20px; box-shadow: var(--gold-shadow);
    transition: transform .3s; }
  .step:hover .step-num { transform: scale(1.1) rotate(-4deg); animation: pulseGold 1.5s infinite; }
  .step h3 { font-size:1.15rem; margin-bottom:10px; }
  .step p { color: var(--gray); font-size:0.95rem; }

  /* ---------- OFFRES ---------- */
  .prestations { background: var(--light); position: relative; overflow: hidden; }
  .prestations-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
  .presta-card { position: relative; border-radius: var(--radius); overflow: hidden;
    aspect-ratio: 4 / 5; box-shadow: var(--shadow); cursor: pointer; border: 1px solid var(--border);
    background: var(--dark); display: block; color: #fff;
    transition: transform .45s cubic-bezier(.2,.8,.2,1), box-shadow .45s ease, border-color .45s ease; }
  .presta-card:hover { transform: translateY(-10px) scale(1.01); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .presta-card img { width: 100%; height: 100%; object-fit: cover;
    transition: transform .8s cubic-bezier(.2,.8,.2,1), filter .6s ease; }
  .presta-card:hover img { transform: scale(1.12) rotate(1deg); filter: brightness(1.05) saturate(1.15); }
  .presta-card::after { content: ""; position: absolute; top: 0; left: -75%; width: 50%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
    transform: skewX(-20deg); transition: left .7s ease; z-index: 3; pointer-events: none; }
  .presta-card:hover::after { left: 125%; }
  .presta-overlay { position: absolute; inset: 0;
    background: linear-gradient(180deg, transparent 25%, rgba(42,27,61,0.55) 60%, rgba(42,27,61,0.92) 100%);
    display: flex; flex-direction: column; justify-content: flex-end; padding: 24px; color: #fff; z-index: 2; }
  .presta-icon { width: 48px; height: 48px; border-radius: 50%; background: var(--gold); color: var(--dark);
    display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 12px;
    box-shadow: var(--gold-shadow); transform: translateY(20px) scale(.8); opacity: 0;
    transition: transform .45s .05s cubic-bezier(.2,.8,.2,1), opacity .45s .05s ease; }
  .presta-card:hover .presta-icon { transform: translateY(0) scale(1); opacity: 1; }
  .presta-overlay h3 { font-size: 1.3rem; margin-bottom: 6px; transform: translateY(10px);
    transition: transform .45s cubic-bezier(.2,.8,.2,1); }
  .presta-overlay p { font-size: 0.9rem; opacity: 0; max-height: 0; overflow: hidden; transform: translateY(10px);
    transition: max-height .45s ease, opacity .45s ease, transform .45s cubic-bezier(.2,.8,.2,1); }
  .presta-card:hover .presta-overlay h3 { transform: translateY(0); }
  .presta-card:hover .presta-overlay p { opacity: 1; max-height: 100px; transform: translateY(0); }

  .suggestions { margin-top: 48px; background: #fff; border: 1px solid var(--border);
    border-radius: var(--radius); padding: 28px 26px; box-shadow: var(--shadow);
    position: relative; overflow: hidden; }
  .suggestions::before { content: ""; position: absolute; top: 0; left: 0; width: 4px; height: 100%;
    background: linear-gradient(180deg, var(--gold), var(--gold-light)); }
  .suggestions h3 { font-size: 1.2rem; margin-bottom: 8px; color: var(--dark); }
  .suggestions p { color: var(--gray); font-size: 0.95rem; margin-bottom: 18px; }
  .suggestion-chips { display: flex; flex-wrap: wrap; gap: 12px; }
  .chip { padding: 10px 18px; border-radius: 999px; background: var(--champagne);
    color: var(--gold-deep); border: 1px solid var(--gold-light); font-weight: 600;
    font-size: 0.9rem; cursor: pointer; transition: all .3s cubic-bezier(.2,.8,.2,1); animation: fadeIn .6s both; }
  .chip:nth-child(1) { animation-delay: .05s; } .chip:nth-child(2) { animation-delay: .10s; }
  .chip:nth-child(3) { animation-delay: .15s; } .chip:nth-child(4) { animation-delay: .20s; }
  .chip:nth-child(5) { animation-delay: .25s; }
  .chip:hover { background: var(--gold); color: var(--dark); transform: translateY(-3px) scale(1.04);
    box-shadow: var(--gold-shadow); }

  /* ---------- SLIDERS ---------- */
  .gallery-section { position: relative; overflow: hidden; }
  .gallery-section.alt-bg { background: var(--light); }
  .gallery-section::before { content:""; position:absolute; width:620px; height:620px;
    border-radius:50%; top:-240px; right:-220px;
    background: radial-gradient(circle, rgba(201,162,39,.16), transparent 70%); pointer-events: none; }
  .gallery-section::after { content:""; position:absolute; width:520px; height:520px;
    border-radius:50%; bottom:-260px; left:-200px;
    background: radial-gradient(circle, rgba(42,27,61,.10), transparent 70%); pointer-events: none; }
  .gallery-section .container { position: relative; z-index: 1; }
  .gallery-filters { display:flex; flex-wrap:wrap; justify-content:center; gap:10px;
    margin: -22px auto 34px; max-width:940px; position: relative; z-index:3; }
  .filter-chip { padding:9px 18px; border-radius:999px; background:#fff;
    border:1px solid var(--border); color: var(--gray); font-weight:600; font-size:0.85rem;
    font-family: inherit; cursor: pointer; transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .filter-chip:hover { border-color: var(--gold); color: var(--gold-deep);
    transform: translateY(-2px); box-shadow: var(--shadow); }
  .filter-chip.is-current { background: var(--gold); border-color: var(--gold);
    color: var(--dark); box-shadow: var(--gold-shadow); }

  .media-slider { position: relative; max-width:1180px; margin: 0 auto; padding: 0 64px; z-index:2; }
  .media-slider:focus-visible { outline: 2px solid var(--gold); outline-offset: 10px; border-radius: 30px; }
  .media-stage { position: relative; }
  .media-viewport { overflow: hidden; border-radius: 26px; box-shadow: var(--shadow-lg);
    cursor: grab; touch-action: pan-y; background: #150C22; }
  .media-slider.is-dragging .media-viewport { cursor: grabbing; }
  .media-track { display:flex; will-change: transform;
    transition: transform .95s cubic-bezier(.65,.05,.36,1); }
  .media-slider.is-dragging .media-track { transition: none; }
  .media-slide { flex: 0 0 100%; min-width: 100%; position: relative; }
  .media-slide[data-href] { cursor: pointer; }

  .media-frame { position: relative; aspect-ratio: 16 / 9; overflow: hidden; background: #150C22; }
  .media-frame img, .media-frame video { position:absolute; inset:0; width:100%; height:100%;
    object-fit: cover; display: block; will-change: transform; -webkit-user-drag: none; user-select: none; }
  .media-frame video { opacity: 0; transition: opacity .7s ease; z-index: 1; }
  .media-frame video.is-ready { opacity: 1; }
  .media-shade { position: absolute; inset: 0; z-index: 2; pointer-events: none;
    background: linear-gradient(180deg,
      rgba(21,12,34,.55) 0%, rgba(21,12,34,.06) 26%,
      rgba(21,12,34,.10) 48%, rgba(21,12,34,.94) 100%); }
  .media-frame::before { content:""; position:absolute; top:0; left:0; width:4px; height:100%;
    z-index:6; background: linear-gradient(180deg, var(--gold-light), var(--gold), var(--gold-deep));
    transform: scaleY(0); transform-origin: top; transition: transform 1s cubic-bezier(.2,.8,.2,1) .12s; }
  .media-slide.is-active .media-frame::before { transform: scaleY(1); }
  .media-badge { position:absolute; top:22px; left:22px; z-index:5;
    display:inline-flex; align-items:center; gap:8px; padding:9px 18px; border-radius:999px;
    background: rgba(201,162,39,.95); color: var(--dark); font-weight:700; font-size:.82rem;
    letter-spacing:.3px; box-shadow: var(--gold-shadow); backdrop-filter: blur(6px); }
  .media-sound { position:absolute; top:20px; right:20px; z-index:6; width:44px; height:44px;
    border-radius:50%; display:grid; place-items:center;
    border:1px solid rgba(255,255,255,.35); background: rgba(21,12,34,.5);
    backdrop-filter: blur(8px); color:#fff; font-size:1rem; line-height:1; cursor:pointer;
    transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .media-sound:hover { background: var(--gold); border-color: var(--gold);
    color: var(--dark); transform: scale(1.1); }
  .media-slide[data-type="image"] .media-sound { display: none; }

  .media-content { position:absolute; left:0; right:0; bottom:0; z-index:5;
    padding: 46px 48px; color:#fff; max-width: 760px; pointer-events: none; }
  .media-content > * { pointer-events: auto; }
  .media-cat { display:inline-flex; align-items:center; gap:10px; font-size:.76rem;
    font-weight:800; letter-spacing:1.6px; text-transform:uppercase;
    color: var(--gold-light); margin-bottom:12px; }
  .media-cat::before { content:""; width:28px; height:2px; background: var(--gold); display:inline-block; }
  .media-content h3 { font-size: clamp(1.4rem, 2.7vw, 2.05rem); font-weight:800;
    line-height:1.2; letter-spacing:-.6px; margin-bottom:10px; text-shadow: 0 2px 24px rgba(0,0,0,.35); }
  .media-content p { font-size:1rem; color: rgba(255,255,255,.84); max-width: 580px; margin-bottom: 14px; }
  .media-provider { display:inline-flex; align-items:center; gap:11px;
    padding:8px 18px 8px 8px; border-radius:999px; background: rgba(255,255,255,.10);
    border:1px solid rgba(232,212,139,.38); backdrop-filter: blur(10px);
    font-size:.85rem; font-weight:700; }
  .media-provider .p-avatar { width:32px; height:32px; border-radius:50%;
    display:grid; place-items:center; flex-shrink:0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); font-weight:800; font-size:.82rem; }
  .media-provider em { font-style: normal; font-weight: 500; color: rgba(255,255,255,.72); }
  .media-slide [data-anim] { opacity: 0; }

  .media-link {
    display: inline-flex; align-items: center; gap: 8px;
    margin-top: 14px; padding: 10px 22px; border-radius: 999px;
    background: var(--gold); color: var(--dark);
    font-weight: 700; font-size: .85rem;
    box-shadow: var(--gold-shadow);
    transition: all .3s cubic-bezier(.2,.8,.2,1);
    cursor: pointer;
  }
  .media-link::after { content: "→"; transition: transform .3s; }
  .media-link:hover { background: #fff; color: var(--gold-deep); transform: translateY(-2px); }
  .media-link:hover::after { transform: translateX(4px); }

  .slider-btn { position:absolute; top:50%; transform: translateY(-50%);
    width:56px; height:56px; border-radius:50%; display:grid; place-items:center;
    background: rgba(255,255,255,.92); color: var(--gold-dark);
    border:1px solid rgba(255,255,255,.6); box-shadow: var(--shadow-lg);
    font-size:1.8rem; line-height:1; padding-bottom:4px; cursor:pointer; z-index:8;
    transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .slider-btn:hover { background: var(--gold); border-color: var(--gold);
    color: var(--dark); transform: translateY(-50%) scale(1.12); box-shadow: var(--gold-shadow); }
  .slider-btn:active { transform: translateY(-50%) scale(.95); }
  .slider-prev { left: 16px; }
  .slider-next { right: 16px; }

  .slider-controls { display:flex; align-items:center; justify-content:space-between;
    gap:20px; margin-top:26px; padding: 0 6px; }
  .slider-dots { display:flex; align-items:center; gap:10px; }
  .dot { position: relative; width:12px; height:12px; border-radius:999px;
    border:1.5px solid var(--gold-dark); background: transparent; padding:0;
    cursor: pointer; overflow: hidden;
    transition: width .5s cubic-bezier(.2,.8,.2,1), background .3s, border-color .3s, transform .3s; }
  .dot::after { content:""; position:absolute; left:0; top:0; bottom:0;
    width: var(--dot-fill, 0%); border-radius: inherit;
    background: linear-gradient(90deg, var(--gold-dark), var(--gold)); }
  .dot.active { width: 62px; border-color: var(--gold); background: rgba(201,162,39,.16); }
  .dot:hover { border-color: var(--gold); background: rgba(201,162,39,.28); transform: scale(1.18); }
  .slider-counter { display:flex; align-items:center; gap:6px; font-size:0.85rem;
    font-weight:700; letter-spacing:1.5px; color: var(--gray); }
  .slider-counter .current { color: var(--gold-dark); font-size:1.25rem; font-weight:800; }

  /* ---------- CARTES TALENTS ---------- */
  .actor-card { display: grid; grid-template-columns: 1.05fr 1fr; min-height: 440px;
    background: #fff; border-radius: 26px; overflow: hidden; border: 1px solid var(--border); }
  .actor-media { position: relative; overflow: hidden; background: var(--dark); }
  .actor-media img { width: 100%; height: 100%; object-fit: cover;
    transition: transform 1.2s cubic-bezier(.2,.8,.2,1); }
  .media-slide.is-active .actor-media img { transform: scale(1.06); }
  .actor-media::after { content: ""; position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(42,27,61,.05) 0%, rgba(42,27,61,.75) 100%); }
  .actor-badge { position: absolute; bottom: 24px; left: 24px; z-index: 3;
    display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px;
    border-radius: 999px; background: rgba(201,162,39,.96); color: var(--dark);
    font-weight: 700; font-size: .82rem; box-shadow: var(--gold-shadow); }
  .actor-body { position: relative; padding: 48px 44px; display: flex;
    flex-direction: column; justify-content: center; gap: 14px;
    background: linear-gradient(135deg, #ffffff 0%, #FFFDF7 55%, var(--champagne) 160%); }
  .actor-body > * { opacity: 0; transform: translateY(24px);
    transition: opacity .7s ease, transform .75s cubic-bezier(.2,.8,.2,1); }
  .media-slide.is-active .actor-body > * { opacity: 1; transform: none; }
  .media-slide.is-active .actor-body > *:nth-child(1) { transition-delay: .10s; }
  .media-slide.is-active .actor-body > *:nth-child(2) { transition-delay: .20s; }
  .media-slide.is-active .actor-body > *:nth-child(3) { transition-delay: .30s; }
  .media-slide.is-active .actor-body > *:nth-child(4) { transition-delay: .40s; }
  .media-slide.is-active .actor-body > *:nth-child(5) { transition-delay: .50s; }
  .media-slide.is-active .actor-body > *:nth-child(6) { transition-delay: .60s; }
  .media-slide.is-active .actor-body > *:nth-child(7) { transition-delay: .70s; }

  .actor-role { display: inline-flex; align-items: center; gap: 10px;
    font-size: .76rem; font-weight: 800; letter-spacing: 1.6px; text-transform: uppercase;
    color: var(--gold-dark); }
  .actor-role::before { content: ""; width: 28px; height: 2px; background: var(--gold); display: inline-block; }
  .actor-body h3 { font-size: clamp(1.4rem, 2.4vw, 1.85rem); font-weight: 800;
    letter-spacing: -.5px; line-height: 1.2; color: var(--dark); }
  .actor-body p { color: var(--gray); font-size: .98rem; max-width: 520px; }
  .actor-tags { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
  .actor-tags span { padding: 6px 13px; border-radius: 999px;
    background: var(--champagne); border: 1px solid var(--gold-light);
    color: var(--gold-deep); font-weight: 600; font-size: .8rem; }
  .actor-meta { display: flex; gap: 22px; flex-wrap: wrap;
    padding-top: 16px; margin-top: 6px; border-top: 1px dashed var(--border); }
  .actor-meta div { display: flex; flex-direction: column; }
  .actor-meta strong { font-size: 1.05rem; font-weight: 800; color: var(--dark); }
  .actor-meta span { font-size: .76rem; color: var(--gray); text-transform: uppercase; letter-spacing: .8px; }

  .btn-details { display: inline-flex; align-items: center; gap: 8px;
    padding: 11px 20px; border-radius: 999px; background: transparent; color: var(--gold-deep);
    border: 1px solid var(--gold); font-weight: 700; font-size: .85rem; cursor: pointer;
    align-self: flex-start; transition: all .3s cubic-bezier(.2,.8,.2,1); font-family: inherit; }
  .btn-details::after { content: "→"; transition: transform .3s; }
  .btn-details:hover { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-details:hover::after { transform: translateX(4px); }

  /* ---------- DÉTAILS TALENT ---------- */
  .talent-detail {
    background: linear-gradient(135deg, var(--light) 0%, #ffffff 50%, var(--champagne) 100%);
    position: relative; overflow: hidden; padding: 80px 0;
  }
  .talent-detail::before {
    content: ""; position: absolute; width: 620px; height: 620px; border-radius: 50%;
    top: -240px; right: -220px;
    background: radial-gradient(circle, rgba(201,162,39,.18), transparent 70%);
    pointer-events: none; animation: fadeIn 1.2s ease both;
  }
  .talent-detail::after {
    content: ""; position: absolute; width: 520px; height: 520px; border-radius: 50%;
    bottom: -260px; left: -200px;
    background: radial-gradient(circle, rgba(42,27,61,.10), transparent 70%);
    pointer-events: none; animation: fadeIn 1.2s ease both;
  }
  .talent-detail .container { position: relative; z-index: 1; }

  .talent-detail-head {
    text-align: center; max-width: 640px; margin: 0 auto 40px;
    animation: fadeUp .7s cubic-bezier(.2,.8,.2,1) both;
  }
  .talent-detail-head .eyebrow {
    display: inline-block; font-size: 0.8rem; font-weight: 700;
    letter-spacing: 1.5px; text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 12px; position: relative; padding-bottom: 8px;
  }
  .talent-detail-head .eyebrow::after {
    content: ""; position: absolute; left: 50%; bottom: 0;
    transform: translateX(-50%); width: 34px; height: 2px; background: var(--gold);
    animation: pulseGold 2.5s infinite;
  }
  .talent-detail-head h2 {
    font-size: clamp(1.5rem, 2.8vw, 2rem); font-weight: 800;
    letter-spacing: -0.5px; color: var(--dark); margin-bottom: 10px;
  }
  .talent-detail-head p { color: var(--gray); font-size: 1rem; }

  .talent-detail-tabs {
    display: flex; flex-wrap: wrap; justify-content: center; gap: 10px;
    margin: 0 auto 40px; max-width: 900px;
    animation: fadeUp .8s .1s cubic-bezier(.2,.8,.2,1) both;
  }
  .talent-tab {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 20px; border-radius: 999px;
    background: #fff; border: 1px solid var(--border);
    color: var(--gray); font-weight: 700; font-size: .88rem;
    font-family: inherit; cursor: pointer;
    transition: all .3s cubic-bezier(.2,.8,.2,1);
  }
  .talent-tab:hover {
    border-color: var(--gold); color: var(--gold-deep);
    transform: translateY(-2px); box-shadow: var(--shadow);
  }
  .talent-tab.is-current {
    background: var(--gold); border-color: var(--gold);
    color: var(--dark); box-shadow: var(--gold-shadow);
    transform: translateY(-2px);
  }

  .talent-detail-panel {
    position: relative; display: grid;
    grid-template-columns: 1fr 1.15fr;
    background: #fff; border-radius: 26px; overflow: hidden;
    border: 1px solid var(--border); box-shadow: var(--shadow-lg);
    animation: fadeUp .8s cubic-bezier(.2,.8,.2,1) both;
  }

  .talent-detail-media {
    position: relative; min-height: 100%; overflow: hidden; background: var(--dark);
  }
  .talent-detail-media img {
    width: 100%; height: 100%; object-fit: cover;
    animation: imageZoomIn 1.1s cubic-bezier(.2,.8,.2,1) both;
  }
  .talent-detail-media::after {
    content: ""; position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(42,27,61,.05), rgba(42,27,61,.6));
  }
  .talent-detail-badge {
    position: absolute; bottom: 24px; left: 24px; z-index: 2;
    padding: 10px 20px; border-radius: 999px;
    background: rgba(201,162,39,.96); color: var(--dark);
    font-weight: 700; font-size: .85rem; box-shadow: var(--gold-shadow);
    animation: popIn .6s .5s cubic-bezier(.2,.8,.2,1) both;
  }

  .talent-detail-body {
    padding: 48px 44px 40px;
    display: flex; flex-direction: column; gap: 18px;
    background: linear-gradient(135deg, #ffffff 0%, #FFFDF7 55%, var(--champagne) 160%);
  }
  .talent-detail-body > * { animation: slideInRight .7s cubic-bezier(.2,.8,.2,1) both; }
  .talent-detail-body > *:nth-child(1) { animation-delay: .20s; }
  .talent-detail-body > *:nth-child(2) { animation-delay: .30s; }
  .talent-detail-body > *:nth-child(3) { animation-delay: .40s; }
  .talent-detail-body > *:nth-child(4) { animation-delay: .50s; }
  .talent-detail-body > *:nth-child(5) { animation-delay: .60s; }
  .talent-detail-body > *:nth-child(6) { animation-delay: .70s; }

  .talent-detail-role {
    font-size: .76rem; font-weight: 800; letter-spacing: 1.6px;
    text-transform: uppercase; color: var(--gold-dark);
    display: inline-flex; align-items: center; gap: 10px;
  }
  .talent-detail-role::before { content: ""; width: 28px; height: 2px; background: var(--gold); }
  .talent-detail-body h3 {
    font-size: clamp(1.3rem, 2.2vw, 1.75rem); font-weight: 800;
    line-height: 1.2; letter-spacing: -.5px; color: var(--dark);
  }
  .talent-detail-desc { color: var(--gray); font-size: .98rem; }

  .talent-detail-block h4 {
    font-size: .8rem; font-weight: 800; letter-spacing: 1.4px;
    text-transform: uppercase; color: var(--gold-dark); margin-bottom: 10px;
  }
  .talent-detail-list { list-style: none; display: grid; gap: 8px; }
  .talent-detail-list li {
    display: flex; align-items: center; gap: 10px;
    font-size: .92rem; color: var(--dark);
    opacity: 0; transform: translateX(-12px);
    animation: slideInLeft .55s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .talent-detail-list li:nth-child(1) { animation-delay: .55s; }
  .talent-detail-list li:nth-child(2) { animation-delay: .65s; }
  .talent-detail-list li:nth-child(3) { animation-delay: .75s; }
  .talent-detail-list li:nth-child(4) { animation-delay: .85s; }
  .talent-detail-list li::before {
    content: "✓"; display: grid; place-items: center;
    width: 20px; height: 20px; border-radius: 50%;
    background: var(--gold); color: var(--dark);
    font-size: .75rem; font-weight: 800; flex-shrink: 0;
  }
  .talent-detail-pricing {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px;
  }
  .talent-detail-price {
    background: #fff; border: 1px solid var(--border);
    border-radius: 12px; padding: 14px 16px;
    transition: all .3s ease;
    opacity: 0; transform: translateY(14px);
    animation: fadeUp .55s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .talent-detail-price:nth-child(1) { animation-delay: .70s; }
  .talent-detail-price:nth-child(2) { animation-delay: .80s; }
  .talent-detail-price:nth-child(3) { animation-delay: .90s; }
  .talent-detail-price:hover { border-color: var(--gold); box-shadow: var(--shadow); transform: translateY(-3px); }
  .talent-detail-price strong { display: block; font-size: 1.15rem; font-weight: 800; color: var(--dark); margin-bottom: 2px; }
  .talent-detail-price span { font-size: .78rem; color: var(--gray); text-transform: uppercase; letter-spacing: .6px; }

  .talent-detail-actions {
    display: flex; gap: 12px; flex-wrap: wrap;
    margin-top: 8px; padding-top: 20px;
    border-top: 1px dashed var(--border);
  }
  .talent-detail-actions .btn { flex: 1; min-width: 140px; }

  .talent-detail-gallery { margin-top: 56px; animation: fadeUp .8s .3s cubic-bezier(.2,.8,.2,1) both; }
  .talent-detail-gallery-head { display: flex; align-items: center; gap: 16px; margin-bottom: 22px; }
  .talent-detail-gallery-head h4 {
    font-size: .82rem; font-weight: 800; letter-spacing: 1.4px;
    text-transform: uppercase; color: var(--gold-dark); white-space: nowrap;
  }
  .talent-detail-gallery-head::after {
    content: ""; flex: 1; height: 1px;
    background: linear-gradient(90deg, var(--border), transparent);
  }

  .talent-detail-gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
  }
  .talent-detail-gallery-item {
    position: relative; aspect-ratio: 4 / 3; border-radius: 16px; overflow: hidden;
    background: var(--dark); border: 1px solid var(--border); cursor: pointer;
    box-shadow: var(--shadow);
    transition: transform .45s cubic-bezier(.2,.8,.2,1), box-shadow .45s ease, border-color .45s ease;
    opacity: 0; transform: scale(.92) translateY(20px);
    animation: popIn .65s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .talent-detail-gallery-item:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: var(--shadow-lg); border-color: var(--gold);
  }
  .talent-detail-gallery-item img {
    width: 100%; height: 100%; object-fit: cover;
    transition: transform .8s cubic-bezier(.2,.8,.2,1), filter .5s ease;
  }
  .talent-detail-gallery-item:hover img { transform: scale(1.10); filter: brightness(1.06) saturate(1.12); }
  .talent-detail-gallery-item::after {
    content: ""; position: absolute; inset: 0;
    background: linear-gradient(180deg, transparent 55%, rgba(42,27,61,.75) 100%);
    opacity: 0; transition: opacity .4s ease; pointer-events: none;
  }
  .talent-detail-gallery-item:hover::after { opacity: 1; }
  .talent-detail-gallery-item .gallery-tag {
    position: absolute; left: 14px; bottom: 14px; z-index: 2;
    padding: 6px 12px; border-radius: 999px;
    background: rgba(201,162,39,.95); color: var(--dark);
    font-size: .72rem; font-weight: 700; letter-spacing: .3px;
    opacity: 0; transform: translateY(8px);
    transition: opacity .4s ease, transform .4s ease;
  }
  .talent-detail-gallery-item:hover .gallery-tag { opacity: 1; transform: translateY(0); }

  /* ---------- FAQ ---------- */
  .faq { background: var(--light); }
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
    .search-bar { grid-template-columns: 1fr 1fr; }
    .search-bar .btn-primary { grid-column: span 2; }
    .search-field { border-right:none; border-bottom:1px solid var(--border); }
    .search-field:last-of-type { border-bottom:none; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
    .actor-card { grid-template-columns: 1fr; min-height: 0; }
    .actor-media { height: 240px; }
    .actor-body { padding: 34px 28px 38px; }
    .prestations-grid { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
  }
  @media (max-width: 860px) {
    .media-content { padding: 34px 30px; }
    .media-content p { font-size:.94rem; }
    .slider-btn { width:48px; height:48px; font-size:1.5rem; }
    .talent-detail-panel { grid-template-columns: 1fr; }
    .talent-detail-media { min-height: 260px; height: 260px; }
    .talent-detail-body { padding: 32px 26px 28px; }
    .talent-detail { padding: 56px 0; }
  }
  @media (max-width: 700px) {
    .media-slider { padding: 0 16px; }
    .media-frame { aspect-ratio: 4 / 5; }
    .media-content { padding: 28px 24px; max-width: 100%; }
    .media-content h3 { font-size: 1.3rem; }
    .media-content p { font-size: .9rem; margin-bottom: 12px; }
    .media-badge { top:14px; left:14px; padding:7px 14px; font-size:.74rem; }
    .media-sound { top:14px; right:14px; width:38px; height:38px; font-size:.9rem; }
    .media-provider { font-size:.78rem; padding:6px 14px 6px 6px; }
    .media-provider .p-avatar { width:28px; height:28px; font-size:.75rem; }
    .slider-btn { width:42px; height:42px; font-size:1.35rem; }
    .slider-prev { left:10px; }
    .slider-next { right:10px; }
    .dot.active { width:44px; }
    .gallery-filters { margin-top: -14px; gap:8px; }
    .filter-chip { padding:7px 14px; font-size:.8rem; }
    .prestations-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .presta-overlay { padding: 18px; }
    .presta-overlay h3 { font-size: 1.05rem; }
    .presta-overlay p { font-size: .82rem; }
    .presta-icon { width: 40px; height: 40px; font-size: 1.15rem; }
    .talent-detail-gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .talent-tab { padding: 8px 16px; font-size: .82rem; }
    .media-link { padding: 8px 16px; font-size: .8rem; }
  }
  @media (max-width: 600px) {
    .search-bar { grid-template-columns: 1fr; }
    .hero { padding: 56px 0 72px; }
    .hero-stats { gap:24px; }
    .nav-actions .btn-ghost { display: none; }
    .footer-grid { grid-template-columns: 1fr; }
    section { padding: 56px 0; }
    .media-viewport { border-radius: 18px; }
    .talent-detail-actions { flex-direction: column; }
    .talent-detail-actions .btn { width: 100%; }
  }
  @media (max-width: 480px) {
    .prestations-grid { grid-template-columns: 1fr; }
    .presta-card { aspect-ratio: 16 / 10; }
    .suggestions { padding: 22px 18px; }
    .talent-detail-gallery-grid { grid-template-columns: 1fr; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    body.js .reveal { opacity: 1; transform: none; }
    .media-slide [data-anim] { opacity: 1 !important; }
    .actor-body > * { opacity: 1 !important; transform: none !important; }
    .talent-detail-gallery-item,
    .talent-detail-list li,
    .talent-detail-price { opacity: 1 !important; transform: none !important; }
  }
</style>
</head>
<body>



<!-- ================= HERO ================= -->
<section class="hero">
  <div class="container">
    <div class="hero-content">
      <h1>Organisez un événement <em>inoubliable</em>, sans stress.</h1>
      <p class="subtitle">Trouvez le lieu, le traiteur, le DJ et le décorateur idéal en quelques clics. Comparez, réservez et payez en toute sécurité.</p>
      <form class="search-bar" action="salle.php" method="get">
        <div class="search-field">
          <label for="type">Type d'événement</label>
          <select id="type" name="type">
            <option>Mariage</option><option>Anniversaire</option>
            <option>Séminaire d'entreprise</option><option>Baby shower</option><option>Autre</option>
          </select>
        </div>
        <div class="search-field">
          <label for="lieu">Lieu</label>
          <input type="text" id="lieu" name="lieu" placeholder="Ville ou région">
        </div>
        <div class="search-field">
          <label for="date">Date</label>
          <input type="date" id="date" name="date">
        </div>
        <button type="submit" class="btn btn-primary">Rechercher</button>
      </form>
      <div class="hero-stats">
        <div class="hero-stat"><strong>+2 000</strong><span>prestataires vérifiés</span></div>
        <div class="hero-stat"><strong>4,8/5</strong><span>note moyenne clients</span></div>
        <div class="hero-stat"><strong>100 %</strong><span>paiement sécurisé</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= COMMENT ÇA MARCHE ================= -->
<section id="how">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">En 3 étapes</span>
      <h2>Comment ça marche ?</h2>
      <p>Organisez votre événement de A à Z, sans multiplier les appels et les devis.</p>
    </div>
    <div class="steps">
      <div class="step reveal" style="transition-delay:.05s">
        <div class="step-num">1</div>
        <h3>Décrivez votre événement</h3>
        <p>Type, date, lieu, nombre d'invités, budget : indiquez vos besoins en quelques secondes.</p>
      </div>
      <div class="step reveal" style="transition-delay:.15s">
        <div class="step-num">2</div>
        <h3>Recevez des propositions</h3>
        <p>Les prestataires disponibles vous envoient leurs offres et devis personnalisés.</p>
      </div>
      <div class="step reveal" style="transition-delay:.25s">
        <div class="step-num">3</div>
        <h3>Réservez et payez en ligne</h3>
        <p>Validez votre prestataire, signez le contrat et réglez en toute sécurité.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= OFFRES (DYNAMIQUE) ================= -->
<section id="prestations" class="prestations">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Nos offres</span>
      <h2>Cuisine &amp; salles : l'essentiel pour votre événement</h2>
      <p>Explorez nos univers culinaires et nos espaces de réception, sélectionnés pour sublimer chaque instant.</p>
    </div>

    <div class="prestations-grid">
    <?php if (empty($prestations)): ?>
      <p style="grid-column:1/-1; text-align:center; color:var(--gray); padding:40px 0;">
        Aucune prestation validée disponible pour le moment.
      </p>
    <?php else: ?>
      <?php foreach ($prestations as $i => $p): ?>
        <a class="presta-card reveal"
           href="<?= $p['type'] === 'salle' ? 'salle.php' : 'cuisine.php' ?>?id=<?= (int)$p['id'] ?>"
           style="transition-delay:<?= 0.05 * $i ?>s">

          <img src="<?= imageSrc($p['image_principale']) ?>"
               alt="<?= htmlspecialchars($p['nom']) ?>"
               loading="lazy">

          <div class="presta-overlay">
            <div class="presta-icon">
              <?= $p['type'] === 'salle' ? '🏛️' : '🍽️' ?>
            </div>

            <h3><?= htmlspecialchars($p['nom']) ?></h3>
            <p><?= htmlspecialchars(extrait($p['description'], 65)) ?></p>
            <p style="font-size:.82rem; opacity:.92; margin-top:8px; display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
              <strong style="color:var(--gold-light);"><?= prixFcfa($p['prix']) ?></strong>
              <span>·</span>
              <span><?= (int)$p['effectif'] ?> pers.</span>
              <span>·</span>
              <span><?= htmlspecialchars($p['nom_public'] ?? 'Prestataire') ?></span>
            </p>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
    </div>

    <div class="suggestions reveal" style="transition-delay:.2s">
      <h3>✨ Suggestions pour vous</h3>
      <p>Inspirez-vous de nos combinaisons les plus demandées :</p>
      <div class="suggestion-chips">
        <a class="chip" href="salle.php?theme=bohème">Mariage bohème</a>
        <a class="chip" href="salle.php?theme=seminaire">Séminaire élégant</a>
        <a class="chip" href="cuisine.php?theme=anniversaire">Anniversaire doré</a>
        <a class="chip" href="salle.php?theme=baby-shower">Baby shower champêtre</a>
        <a class="chip" href="detail.php?theme=soiree-dj">Soirée DJ &amp; cocktail</a>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     CUISINE (DYNAMIQUE — image BDD + auteur + type)
     ========================================================= -->
<section id="cuisine" class="gallery-section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Cuisine</span>
      <h2>Des saveurs qui racontent votre événement</h2>
      <p>Chefs, traiteurs, pâtissiers : plongez dans les coulisses de leurs créations.</p>
    </div>
  </div>

  <div class="gallery-filters reveal" role="tablist" aria-label="Filtrer la cuisine par catégorie">
  <?php if (empty($prestationsCuisine)): ?>
    <button class="filter-chip is-current" type="button">Aucune prestation</button>
  <?php else: ?>
    <?php foreach ($prestationsCuisine as $i => $p): ?>
      <button class="filter-chip <?= $i === 0 ? 'is-current' : '' ?>"
              type="button"
              data-jump="<?= htmlspecialchars($p['nom']) ?>">
        🍽️ <?= htmlspecialchars($p['nom']) ?>
      </button>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>

  <div class="media-slider reveal" id="sliderCuisine" tabindex="0"
       role="region" aria-roledescription="carrousel" aria-label="Galerie cuisine">
    <div class="media-stage">
      <div class="media-viewport">
        <div class="media-track">

        <?php if (empty($prestationsCuisine)): ?>
          <article class="media-slide is-active">
            <div class="media-frame" style="display:flex; align-items:center; justify-content:center;">
              <p style="color:#fff; text-align:center; padding:40px;">
                Aucune prestation cuisine validée disponible pour le moment.
              </p>
            </div>
          </article>
        <?php else: ?>
          <?php foreach ($prestationsCuisine as $i => $p): ?>
            <article class="media-slide <?= $i === 0 ? 'is-active' : '' ?>"
                     data-type="image"
                     data-cat="<?= htmlspecialchars($p['nom']) ?>"
                     data-href="cuisine.php?id=<?= (int)$p['id'] ?>">
              <div class="media-frame">
                <img class="media-zoom"
                     src="<?= imageSrc($p['image_principale']) ?>"
                     alt="<?= htmlspecialchars($p['nom']) ?>"
                     loading="lazy">

                <div class="media-shade"></div>

                <span class="media-badge">
                  🍽️ <?= htmlspecialchars(ucfirst($p['type'])) ?>
                </span>

                <div class="media-content">
                  <span class="media-cat" data-anim>
                    <?= htmlspecialchars(ucfirst($p['type'])) ?> · <?= htmlspecialchars($p['nom']) ?>
                  </span>
                  <h3 data-anim><?= htmlspecialchars($p['nom']) ?></h3>
                  <p data-anim>
                    <?= htmlspecialchars(extrait($p['description'], 150)) ?>
                    — <?= (int)$p['effectif'] ?> personnes · <?= prixFcfa($p['prix']) ?>
                  </p>
                  <div class="media-provider" data-anim>
                    <span class="p-avatar">
                      <?= initialeAuteur($p['nom_public'] ?? 'P') ?>
                    </span>
                    <?= htmlspecialchars($p['nom_public'] ?? 'Prestataire') ?>
                    <em>· <?= htmlspecialchars($p['adresse'] ?? $p['localisation_presta'] ?? 'Bénin') ?></em>
                  </div>
                  <a class="media-link"
                     href="cuisine.php?id=<?= (int)$p['id'] ?>"
                     data-anim>
                    Voir la fiche
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>

        </div>
      </div>
      <button class="slider-btn slider-prev" type="button" aria-label="Média précédent">‹</button>
      <button class="slider-btn slider-next" type="button" aria-label="Média suivant">›</button>
    </div>
    <div class="slider-controls">
      <div class="slider-dots" role="tablist" aria-label="Navigation cuisine"></div>
      <div class="slider-counter">
        <span class="current">01</span> /
        <span class="total"><?= str_pad(max(1, count($prestationsCuisine)), 2, '0', STR_PAD_LEFT) ?></span>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     ESPACE DE RÉSERVATION (DYNAMIQUE)
     ========================================================= -->
<section id="reservation" class="gallery-section alt-bg">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Espace de réservation</span>
      <h2>Salles, jardins, châteaux : trouvez le lieu qui vous ressemble</h2>
      <p>Sélectionnez vos lieux préférés et réservez en quelques clics, en toute sérénité.</p>
    </div>
  </div>

  <div class="gallery-filters reveal" role="tablist" aria-label="Filtrer les lieux par catégorie">
  <?php if (empty($prestationsSalle)): ?>
    <button class="filter-chip is-current" type="button">Aucune salle</button>
  <?php else: ?>
    <?php foreach ($prestationsSalle as $i => $p): ?>
      <button class="filter-chip <?= $i === 0 ? 'is-current' : '' ?>"
              type="button"
              data-jump="<?= htmlspecialchars($p['nom']) ?>">
        🏛️ <?= htmlspecialchars($p['nom']) ?>
      </button>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>

  <div class="media-slider reveal" id="sliderReservation" tabindex="0"
       role="region" aria-roledescription="carrousel" aria-label="Espace de réservation">
    <div class="media-stage">
      <div class="media-viewport">
        <div class="media-track">

        <?php if (empty($prestationsSalle)): ?>
          <article class="media-slide is-active">
            <div class="media-frame" style="display:flex; align-items:center; justify-content:center;">
              <p style="color:#fff; text-align:center; padding:40px;">
                Aucune salle validée disponible pour le moment.
              </p>
            </div>
          </article>
        <?php else: ?>
          <?php foreach ($prestationsSalle as $i => $p): ?>
            <article class="media-slide <?= $i === 0 ? 'is-active' : '' ?>"
                     data-type="image"
                     data-cat="<?= htmlspecialchars($p['nom']) ?>"
                     data-href="salle.php?id=<?= (int)$p['id'] ?>">
              <div class="media-frame">
                <img class="media-zoom"
                     src="<?= imageSrc($p['image_principale']) ?>"
                     alt="<?= htmlspecialchars($p['nom']) ?>"
                     loading="lazy">

                <div class="media-shade"></div>

                <span class="media-badge">🏛️ Salle</span>

                <div class="media-content">
                  <span class="media-cat" data-anim>
                    Salle de réception · <?= htmlspecialchars($p['nom']) ?>
                  </span>
                  <h3 data-anim><?= htmlspecialchars($p['nom']) ?></h3>
                  <p data-anim>
                    <?= htmlspecialchars(extrait($p['description'], 150)) ?>
                    — Capacité : <?= (int)$p['effectif'] ?> personnes · <?= prixFcfa($p['prix']) ?>
                  </p>
                  <div class="media-provider" data-anim>
                    <span class="p-avatar">
                      <?= initialeAuteur($p['nom_public'] ?? 'P') ?>
                    </span>
                    <?= htmlspecialchars($p['nom_public'] ?? 'Prestataire') ?>
                    <em>· <?= htmlspecialchars($p['adresse'] ?? 'Bénin') ?></em>
                  </div>
                  <a class="media-link"
                     href="salle.php?id=<?= (int)$p['id'] ?>"
                     data-anim>
                    Voir la fiche
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>

        </div>
      </div>
      <button class="slider-btn slider-prev" type="button" aria-label="Lieu précédent">‹</button>
      <button class="slider-btn slider-next" type="button" aria-label="Lieu suivant">›</button>
    </div>
    <div class="slider-controls">
      <div class="slider-dots" role="tablist" aria-label="Navigation réservation"></div>
      <div class="slider-counter">
        <span class="current">01</span> /
        <span class="total"><?= str_pad(max(1, count($prestationsSalle)), 2, '0', STR_PAD_LEFT) ?></span>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     TALENTS (statique — inchangé)
     ========================================================= -->
<section id="talents" class="gallery-section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Les talents de votre événement</span>
      <h2>DJ, décorateurs, fleuristes, photographes, orchestres…</h2>
      <p>Découvrez les talents qui donnent vie à chaque instant — et leurs offres en détail.</p>
    </div>
  </div>

  <div class="gallery-filters reveal" role="tablist" aria-label="Filtrer les talents par métier">
    <button class="filter-chip is-current" type="button" data-jump="dj">🎧 DJ</button>
    <button class="filter-chip" type="button" data-jump="decorateur">✨ Décorateur</button>
    <button class="filter-chip" type="button" data-jump="fleuriste">💐 Fleuriste</button>
    <button class="filter-chip" type="button" data-jump="photographe">📷 Photographe</button>
    <button class="filter-chip" type="button" data-jump="orchestre">🎻 Orchestre</button>
  </div>

  <div class="media-slider reveal" id="sliderTalents" tabindex="0"
       role="region" aria-roledescription="carrousel" aria-label="Talents de l'événement">
    <div class="media-stage">
      <div class="media-viewport">
        <div class="media-track">

          <article class="media-slide is-active" data-type="image" data-cat="dj">
            <div class="actor-card">
              <div class="actor-media">
                <img src="https://images.unsplash.com/photo-1571266028243-d220c9c3b2d3?auto=format&fit=crop&w=1200&q=80"
                     alt="DJ en action pendant une soirée" loading="lazy">
                <span class="actor-badge">🎧 DJ</span>
              </div>
              <div class="actor-body">
                <span class="actor-role">DJ &amp; ambiance</span>
                <h3>Faites vibrer votre soirée jusqu'au bout de la nuit</h3>
                <p>Sets sur mesure, matériel pro, éclairage scénique et machine à fumée : le DJ s'adapte à votre public et à votre style musical.</p>
                <div class="actor-tags">
                  <span>Mariage</span><span>Anniversaire</span><span>Club</span><span>Corporate</span>
                </div>
                <div class="actor-meta">
                  <div><strong>4 h</strong><span>Set standard</span></div>
                  <div><strong>4 kW</strong><span>Sonorisation</span></div>
                  <div><strong>dès 650 €</strong><span>Soirée</span></div>
                </div>
                <a class="btn-details" href="detail.php?talent=dj">Voir les détails</a>
              </div>
            </div>
          </article>

          <article class="media-slide" data-type="image" data-cat="decorateur">
            <div class="actor-card">
              <div class="actor-media">
                <img src="https://images.unsplash.com/photo-1478146896981-b80fe463b330?auto=format&fit=crop&w=1200&q=80"
                     alt="Décorateur préparant une scénographie florale" loading="lazy">
                <span class="actor-badge">✨ Décorateur</span>
              </div>
              <div class="actor-body">
                <span class="actor-role">Scénographie</span>
                <h3>Une scénographie sur mesure, pensée pour vos invités</h3>
                <p>Arches, suspensions florales, jeux de lumière et mobilier chiné : le décorateur compose un univers unique, du concept à l'installation.</p>
                <div class="actor-tags">
                  <span>Mariage</span><span>Baptême</span><span>Gala</span><span>Baby shower</span>
                </div>
                <div class="actor-meta">
                  <div><strong>48 h</strong><span>Installation</span></div>
                  <div><strong>2 devis</strong><span>Offres au choix</span></div>
                  <div><strong>dès 900 €</strong><span>Prestation</span></div>
                </div>
                <a class="btn-details" href="detail.php?talent=decorateur">Voir les détails</a>
              </div>
            </div>
          </article>

          <article class="media-slide" data-type="image" data-cat="fleuriste">
            <div class="actor-card">
              <div class="actor-media">
                <img src="https://images.unsplash.com/photo-1509718443690-d8e2fb3474b7?auto=format&fit=crop&w=1200&q=80"
                     alt="Bouquet de fleurs pour un mariage" loading="lazy">
                <span class="actor-badge">💐 Fleuriste</span>
              </div>
              <div class="actor-body">
                <span class="actor-role">Art floral</span>
                <h3>Des fleurs fraîches qui subliment chaque instant</h3>
                <p>Bouquets de mariée, centres de table, arches et couronnes : le fleuriste travaille en circuit court et livre sur site le jour J.</p>
                <div class="actor-tags">
                  <span>Mariage</span><span>Baptême</span><span>Corporate</span><span>Saison</span>
                </div>
                <div class="actor-meta">
                  <div><strong>J-1</strong><span>Livraison</span></div>
                  <div><strong>100 %</strong><span>Fleurs fraîches</span></div>
                  <div><strong>dès 250 €</strong><span>Prestation</span></div>
                </div>
                <a class="btn-details" href="detail.php?talent=fleuriste">Voir les détails</a>
              </div>
            </div>
          </article>

          <article class="media-slide" data-type="image" data-cat="photographe">
            <div class="actor-card">
              <div class="actor-media">
                <img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80"
                     alt="Photographe prenant un mariage" loading="lazy">
                <span class="actor-badge">📷 Photographe</span>
              </div>
              <div class="actor-body">
                <span class="actor-role">Reportage photo &amp; vidéo</span>
                <h3>Des souvenirs qui traversent les années</h3>
                <p>Reportage discret, retouches haut de gamme, galerie en ligne privée : le photographe capture l'émotion sans jamais la déranger.</p>
                <div class="actor-tags">
                  <span>Mariage</span><span>Baptême</span><span>Anniversaire</span><span>Corporate</span>
                </div>
                <div class="actor-meta">
                  <div><strong>10 h</strong><span>Couverture</span></div>
                  <div><strong>300+</strong><span>Photos retouchées</span></div>
                  <div><strong>dès 1 200 €</strong><span>Forfait</span></div>
                </div>
                <a class="btn-details" href="detail.php?talent=photographe">Voir les détails</a>
              </div>
            </div>
          </article>

          <article class="media-slide" data-type="video" data-cat="orchestre">
            <div class="actor-card">
              <div class="actor-media">
                <img src="https://images.unsplash.com/photo-1501612780327-45045538702b?auto=format&fit=crop&w=1200&q=80"
                     alt="Orchestre en live lors d'une réception" loading="lazy">
                <video muted loop playsinline preload="none"
                       style="position:absolute; inset:0; width:100%; height:100%; object-fit:cover; opacity:0; transition:opacity .6s;"
                       poster="https://images.unsplash.com/photo-1501612780327-45045538702b?auto=format&fit=crop&w=1200&q=80"
                       data-src="https://videos.pexels.com/video-files/2022395/2022395-hd_1920_1080_30fps.mp4"></video>
                <span class="actor-badge">🎻 Orchestre</span>
              </div>
              <div class="actor-body">
                <span class="actor-role">Musique live</span>
                <h3>Un orchestre live pour une ambiance inoubliable</h3>
                <p>Duo jazz, quatuor à cordes ou groupe pop : l'orchestre joue vos morceaux préférés et s'adapte à chaque moment de la soirée.</p>
                <div class="actor-tags">
                  <span>Cérémonie</span><span>Cocktail</span><span>Dîner</span><span>Soirée</span>
                </div>
                <div class="actor-meta">
                  <div><strong>3 h</strong><span>Live</span></div>
                  <div><strong>2–8</strong><span>Musiciens</span></div>
                  <div><strong>dès 1 500 €</strong><span>Formation</span></div>
                </div>
                <a class="btn-details" href="detail.php?talent=orchestre">Voir les détails</a>
              </div>
            </div>
          </article>

        </div>
      </div>
      <button class="slider-btn slider-prev" type="button" aria-label="Talent précédent">‹</button>
      <button class="slider-btn slider-next" type="button" aria-label="Talent suivant">›</button>
    </div>
    <div class="slider-controls">
      <div class="slider-dots" role="tablist" aria-label="Navigation talents"></div>
      <div class="slider-counter"><span class="current">01</span> / <span class="total">05</span></div>
    </div>
  </div>
</section>

<!-- =========================================================
     DÉTAILS TALENT (statique)
     ========================================================= -->
<section id="talentDetail" class="talent-detail" aria-live="polite">
  <div class="container">
    <div class="talent-detail-head">
      <span class="eyebrow">Détails du talent</span>
      <h2>Tout savoir avant de réserver</h2>
      <p>Services, tarifs et galerie complète : salles de fête, cuisine, jardin, DJ, serveur, gala, séminaire, décoration, photographe et vidéaste.</p>
    </div>

    <div class="talent-detail-tabs" role="tablist" aria-label="Choisir un talent">
      <button class="talent-tab is-current" type="button" data-tab-talent="dj">🎧 DJ</button>
      <button class="talent-tab" type="button" data-tab-talent="decorateur">✨ Décorateur</button>
      <button class="talent-tab" type="button" data-tab-talent="fleuriste">💐 Fleuriste</button>
      <button class="talent-tab" type="button" data-tab-talent="photographe">📷 Photographe</button>
      <button class="talent-tab" type="button" data-tab-talent="orchestre">🎻 Orchestre</button>
    </div>

    <div class="talent-detail-panel">
      <div class="talent-detail-media">
        <img id="detailImage" src="" alt="">
        <span class="talent-detail-badge" id="detailBadge"></span>
      </div>

      <div class="talent-detail-body">
        <span class="talent-detail-role" id="detailRole"></span>
        <h3 id="detailTitle"></h3>
        <p class="talent-detail-desc" id="detailDesc"></p>

        <div class="talent-detail-block">
          <h4>Services inclus</h4>
          <ul class="talent-detail-list" id="detailServices"></ul>
        </div>

        <div class="talent-detail-block">
          <h4>Tarifs indicatifs</h4>
          <div class="talent-detail-pricing" id="detailPricing"></div>
        </div>

        <div class="talent-detail-actions">
          <a class="btn btn-primary" id="detailReserveLink" href="salle.php">Réserver</a>
          <a class="btn btn-outline" id="detailContactLink" href="contact.php">Contacter</a>
        </div>
      </div>
    </div>

    <div class="talent-detail-gallery">
      <div class="talent-detail-gallery-head">
        <h4>Galerie complète du talent</h4>
      </div>
      <div class="talent-detail-gallery-grid" id="detailGallery"></div>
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
<footer>
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-logo">Cérémonia</div>
        <p>La plateforme qui réunit lieux, traiteurs, DJ et décorateurs pour tous vos événements.</p>
      </div>
      <div>
        <h4>Découvrir</h4>
        <ul>
          <li><a href="salle.php">Lieux</a></li>
          <li><a href="cuisine.php">Traiteurs</a></li>
          <li><a href="detail.php?talent=dj">DJ</a></li>
          <li><a href="detail.php?talent=decorateur">Décorateurs</a></li>
        </ul>
      </div>
      <div>
        <h4>Pour les pros</h4>
        <ul>
          <li><a href="#">Devenir partenaire</a></li>
          <li><a href="#">Espace lieu</a></li>
          <li><a href="#">Espace traiteur</a></li>
          <li><a href="#">Espace DJ</a></li>
        </ul>
      </div>
      <div>
        <h4>Aide</h4>
        <ul>
          <li><a href="#">Centre d'aide</a></li>
          <li><a href="contact.php">Nous contacter</a></li>
          <li><a href="cgu.php">CGU</a></li>
          <li><a href="confidentialite.php">Confidentialité</a></li>
          <li><a href="faq.php">faq</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 Cérémonia. Tous droits réservés.</span>
      <span>Fait avec ♥ pour vos plus beaux événements.</span>
    </div>
  </div>
</footer>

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
   SLIDER RÉUTILISABLE + REDIRECTION AU CLIC
   ============================================================= */
(function () {
  'use strict';
  const DURATION = 7000;
  const SWIPE_MIN = 60;
  const CLICK_TOLERANCE = 6;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initSlider(rootId) {
    const slider = document.getElementById(rootId);
    if (!slider) return;
    const track    = slider.querySelector('.media-track');
    const viewport = slider.querySelector('.media-viewport');
    if (!track || !viewport) return;
    const slides   = Array.from(track.children);
    if (!slides.length) return;

    const dotsBox  = slider.querySelector('.slider-dots');
    const curEl    = slider.querySelector('.slider-counter .current');
    const totEl    = slider.querySelector('.slider-counter .total');
    const section  = slider.closest('.gallery-section');
    const chips    = section ? Array.from(section.querySelectorAll('[data-jump]')) : [];

    let index = 0;
    let hoverHold = false;
    let dragHold = false;
    let rafId = null;
    let elapsed = 0;
    let lastTs = 0;

    slides.forEach(slide => {
      const video = slide.querySelector('video');
      if (!video) return;
      video.muted = true; video.loop = true; video.playsInline = true;
      video.addEventListener('canplay', () => video.classList.add('is-ready'), { once: true });
      video.addEventListener('error', () => {
        video.style.display = 'none';
        const btn = slide.querySelector('.media-sound');
        if (btn) btn.style.display = 'none';
      }, { once: true });
    });

    function loadVideo(slide) {
      const video = slide.querySelector('video');
      if (!video || video.src) return video;
      const src = video.dataset.src;
      if (src) { video.src = src; video.load(); }
      return video;
    }

    if (totEl) totEl.textContent = String(slides.length).padStart(2, '0');
    if (dotsBox) {
      slides.forEach((_, i) => {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'dot';
        dot.setAttribute('role', 'tab');
        dot.setAttribute('aria-label', 'Afficher l\'élément ' + (i + 1));
        dot.style.setProperty('--dot-fill', '0%');
        dot.addEventListener('click', (e) => { e.stopPropagation(); goTo(i); });
        dotsBox.appendChild(dot);
      });
    }
    const dots = dotsBox ? Array.from(dotsBox.children) : [];

    function animateContent(slide) {
      if (reduceMotion) {
        slide.querySelectorAll('[data-anim]').forEach(el => { el.style.opacity = 1; });
        return;
      }
      slide.querySelectorAll('[data-anim]').forEach((el, i) => {
        el.getAnimations().forEach(a => a.cancel());
        el.animate(
          [ { opacity: 0, transform: 'translateY(30px)' },
            { opacity: 1, transform: 'translateY(0)' } ],
          { duration: 750, delay: 130 + i * 115, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'forwards' }
        );
      });
    }

    const mediaAnimMap = new WeakMap();
    function startMediaAnimation(slide) {
      if (reduceMotion) return;
      const media = slide.querySelector('.media-zoom, .actor-media img');
      if (!media) return;
      const prev = mediaAnimMap.get(media);
      if (prev) prev.cancel();
      let anim;
      if (media.tagName === 'IMG') {
        anim = media.animate(
          [ { transform: 'scale(1.02)' }, { transform: 'scale(1.10)' } ],
          { duration: 14000, easing: 'ease-out', fill: 'forwards' });
      } else {
        anim = media.animate(
          [ { transform: 'scale(1.02) translate3d(0,0,0)' },
            { transform: 'scale(1.16) translate3d(-1.6%,-1.6%,0)' } ],
          { duration: 15000, easing: 'ease-out', fill: 'forwards' });
      }
      mediaAnimMap.set(media, anim);
    }
    function stopMediaAnimation(slide) {
      const media = slide.querySelector('.media-zoom, .actor-media img');
      if (!media) return;
      const anim = mediaAnimMap.get(media);
      if (anim) { anim.cancel(); mediaAnimMap.delete(media); }
    }

    function refreshSoundButtons() {
      slides.forEach(slide => {
        const video = slide.querySelector('video');
        const btn = slide.querySelector('.media-sound');
        if (!video || !btn) return;
        btn.textContent = video.muted ? '🔇' : '🔊';
      });
    }
    function muteAllExcept(keep) {
      slides.forEach(slide => {
        const v = slide.querySelector('video');
        if (v && v !== keep) v.muted = true;
      });
    }
    slides.forEach(slide => {
      const btn = slide.querySelector('.media-sound');
      if (!btn) return;
      btn.addEventListener('click', e => {
        e.stopPropagation();
        const video = slide.querySelector('video');
        if (!video) return;
        video.muted = !video.muted;
        if (!video.muted) muteAllExcept(video);
        refreshSoundButtons();
      });
      btn.addEventListener('pointerdown', e => e.stopPropagation());
    });

    function render() {
      track.style.transform = 'translateX(-' + (index * 100) + '%)';
      slides.forEach((slide, i) => {
        const active = i === index;
        slide.classList.toggle('is-active', active);
        const video = slide.querySelector('video');
        if (active) {
          loadVideo(slide);
          if (video && video.src) {
            try { video.currentTime = 0; } catch (_) {}
            const p = video.play();
            if (p && p.catch) p.catch(() => {});
          }
          animateContent(slide);
          startMediaAnimation(slide);
        } else {
          if (video) { try { video.pause(); } catch (_) {} }
          stopMediaAnimation(slide);
        }
      });
      dots.forEach((dot, i) => {
        const active = i === index;
        dot.classList.toggle('active', active);
        dot.setAttribute('aria-selected', active ? 'true' : 'false');
        dot.style.setProperty('--dot-fill', '0%');
      });
      if (curEl) curEl.textContent = String(index + 1).padStart(2, '0');
      const cat = slides[index].dataset.cat;
      chips.forEach(c => c.classList.toggle('is-current', c.dataset.jump === cat));
      refreshSoundButtons();
    }

    function goTo(i) { index = (i + slides.length) % slides.length; elapsed = 0; render(); }
    function next() { goTo(index + 1); }
    function prev() { goTo(index - 1); }
    function isPaused() { return hoverHold || dragHold || document.hidden; }

    function loop(ts) {
      if (!lastTs) lastTs = ts;
      const dt = ts - lastTs; lastTs = ts;
      if (!isPaused()) {
        elapsed += dt;
        const p = Math.min(elapsed / DURATION, 1);
        if (dots[index]) dots[index].style.setProperty('--dot-fill', (p * 100) + '%');
        if (p >= 1) {
          elapsed = 0;
          index = (index + 1) % slides.length;
          render();
          rafId = requestAnimationFrame(loop);
          return;
        }
      }
      rafId = requestAnimationFrame(loop);
    }
    function startLoop() {
      if (rafId) cancelAnimationFrame(rafId);
      lastTs = 0;
      rafId = requestAnimationFrame(loop);
    }

    if (window.matchMedia('(hover: hover)').matches) {
      slider.addEventListener('mouseenter', () => { hoverHold = true; });
      slider.addEventListener('mouseleave', () => { hoverHold = false; });
    }
    slider.addEventListener('focusin', () => { hoverHold = true; });
    slider.addEventListener('focusout', () => { hoverHold = false; });
    document.addEventListener('visibilitychange', () => { lastTs = 0; });

    const prevBtn = slider.querySelector('.slider-prev');
    const nextBtn = slider.querySelector('.slider-next');
    if (prevBtn) prevBtn.addEventListener('click', prev);
    if (nextBtn) nextBtn.addEventListener('click', next);
    slider.addEventListener('keydown', e => {
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev(); }
      if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
    });

    chips.forEach(chip => {
      chip.addEventListener('click', () => {
        const cat = chip.dataset.jump;
        const i = slides.findIndex(s => s.dataset.cat === cat);
        if (i > -1) goTo(i);
      });
    });

    /* ---------- Drag / Swipe + Click redirection ---------- */
    let startX = 0, dx = 0, dragging = false, moved = false;

    viewport.addEventListener('pointerdown', e => {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      if (e.target.closest('.media-sound, .btn-details, a, button')) return;
      dragging = true; dragHold = true;
      startX = e.clientX; dx = 0; moved = false;
      slider.classList.add('is-dragging');
    });

    window.addEventListener('pointermove', e => {
      if (!dragging) return;
      dx = e.clientX - startX;
      if (Math.abs(dx) > CLICK_TOLERANCE) moved = true;
      track.style.transform = 'translateX(calc(-' + (index * 100) + '% + ' + dx + 'px))';
    });

    function endDrag() {
      if (!dragging) return;
      dragging = false; dragHold = false;
      slider.classList.remove('is-dragging');

      if (Math.abs(dx) > SWIPE_MIN) {
        dx < 0 ? next() : prev();
      } else if (!moved) {
        const href = slides[index].dataset.href;
        if (href) { window.location.href = href; return; }
        render();
      } else {
        render();
      }
      dx = 0;
    }

    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);
    window.addEventListener('blur', endDrag);

    render();
    startLoop();
  }

  initSlider('sliderCuisine');
  initSlider('sliderReservation');
  initSlider('sliderTalents');
})();

/* =============================================================
   SECTION DÉTAILS TALENT (statique — inchangé)
   ============================================================= */
(function () {
  'use strict';

  const TALENT_DATA = {
    dj: {
      badge: "🎧 DJ",
      role: "DJ & ambiance",
      title: "Faites vibrer votre soirée jusqu'au bout de la nuit",
      image: "https://images.unsplash.com/photo-1571266028243-d220c9c3b2d3?auto=format&fit=crop&w=1200&q=80",
      description: "Sets sur mesure, matériel pro, éclairage scénique et machine à fumée : le DJ s'adapte à votre public et à votre style musical, du cocktail au dancefloor.",
      services: [
        "Playlist personnalisée selon vos goûts",
        "Sonorisation 4 kW + éclairage scénique",
        "Machine à fumée et effets lumineux",
        "Animation micro tout au long de la soirée"
      ],
      pricing: [
        { value: "dès 650 €", label: "Soirée 4 h" },
        { value: "dès 950 €", label: "Mariage 8 h" },
        { value: "Sur devis", label: "Corporate" }
      ],
      images: [
        { src: "https://images.unsplash.com/photo-1571266028243-d220c9c3b2d3?auto=format&fit=crop&w=800&q=80", tag: "DJ live" },
        { src: "https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=800&q=80", tag: "Console DJ" },
        { src: "https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?auto=format&fit=crop&w=800&q=80", tag: "Ambiance" },
        { src: "https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?auto=format&fit=crop&w=800&q=80", tag: "Salle de fête" },
        { src: "https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=800&q=80", tag: "Dancefloor" }
      ]
    },
    decorateur: {
      badge: "✨ Décorateur",
      role: "Scénographie",
      title: "Une scénographie sur mesure, pensée pour vos invités",
      image: "https://images.unsplash.com/photo-1478146896981-b80fe463b330?auto=format&fit=crop&w=1200&q=80",
      description: "Arches, suspensions florales, jeux de lumière et mobilier chiné : le décorateur compose un univers unique, du concept à l'installation.",
      services: ["Concept 3D", "Installation sur site", "Mobilier et fleurs", "Démontage inclus"],
      pricing: [
        { value: "dès 900 €", label: "Forfait standard" },
        { value: "Sur devis", label: "Sur mesure" }
      ],
      images: [
        { src: "https://images.unsplash.com/photo-1478146896981-b80fe463b330?auto=format&fit=crop&w=800&q=80", tag: "Décor floral" }
      ]
    },
    fleuriste: {
      badge: "💐 Fleuriste",
      role: "Art floral",
      title: "Des fleurs fraîches qui subliment chaque instant",
      image: "https://images.unsplash.com/photo-1509718443690-d8e2fb3474b7?auto=format&fit=crop&w=1200&q=80",
      description: "Bouquets de mariée, centres de table, arches et couronnes : fleurs fraîches livrées le jour J.",
      services: ["Bouquet de mariée", "Centres de table", "Arche florale", "Livraison J-1"],
      pricing: [
        { value: "dès 250 €", label: "Bouquet" },
        { value: "Sur devis", label: "Décoration complète" }
      ],
      images: [
        { src: "https://images.unsplash.com/photo-1509718443690-d8e2fb3474b7?auto=format&fit=crop&w=800&q=80", tag: "Bouquet" }
      ]
    },
    photographe: {
      badge: "📷 Photographe",
      role: "Reportage photo & vidéo",
      title: "Des souvenirs qui traversent les années",
      image: "https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80",
      description: "Reportage discret, retouches haut de gamme, galerie en ligne privée.",
      services: ["Reportage 10 h", "300+ photos retouchées", "Galerie privée", "Album HD"],
      pricing: [
        { value: "dès 1 200 €", label: "Forfait mariage" },
        { value: "Sur devis", label: "Événement pro" }
      ],
      images: [
        { src: "https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=800&q=80", tag: "Mariage" }
      ]
    },
    orchestre: {
      badge: "🎻 Orchestre",
      role: "Musique live",
      title: "Un orchestre live pour une ambiance inoubliable",
      image: "https://images.unsplash.com/photo-1501612780327-45045538702b?auto=format&fit=crop&w=1200&q=80",
      description: "Duo jazz, quatuor à cordes ou groupe pop : l'orchestre joue vos morceaux préférés.",
      services: ["Répertoire personnalisé", "2 à 8 musiciens", "Sonorisation incluse", "Live 3 h"],
      pricing: [
        { value: "dès 1 500 €", label: "Duo" },
        { value: "Sur devis", label: "Groupe complet" }
      ],
      images: [
        { src: "https://images.unsplash.com/photo-1501612780327-45045538702b?auto=format&fit=crop&w=800&q=80", tag: "Live" }
      ]
    }
  };

  const tabs = document.querySelectorAll('[data-tab-talent]');
  const detailImage = document.getElementById('detailImage');
  const detailBadge = document.getElementById('detailBadge');
  const detailRole = document.getElementById('detailRole');
  const detailTitle = document.getElementById('detailTitle');
  const detailDesc = document.getElementById('detailDesc');
  const detailServices = document.getElementById('detailServices');
  const detailPricing = document.getElementById('detailPricing');
  const detailGallery = document.getElementById('detailGallery');

  function renderTalent(key) {
    const t = TALENT_DATA[key];
    if (!t) return;
    detailImage.src = t.image;
    detailImage.alt = t.title;
    detailBadge.textContent = t.badge;
    detailRole.textContent = t.role;
    detailTitle.textContent = t.title;
    detailDesc.textContent = t.description;

    detailServices.innerHTML = '';
    t.services.forEach(s => {
      const li = document.createElement('li');
      li.textContent = s;
      detailServices.appendChild(li);
    });

    detailPricing.innerHTML = '';
    t.pricing.forEach(p => {
      const div = document.createElement('div');
      div.className = 'talent-detail-price';
      div.innerHTML = `<strong>${p.value}</strong><span>${p.label}</span>`;
      detailPricing.appendChild(div);
    });

    detailGallery.innerHTML = '';
    t.images.forEach(img => {
      const a = document.createElement('div');
      a.className = 'talent-detail-gallery-item';
      a.innerHTML = `<img src="${img.src}" alt="${img.tag}" loading="lazy"><span class="gallery-tag">${img.tag}</span>`;
      detailGallery.appendChild(a);
    });
  }

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('is-current'));
      tab.classList.add('is-current');
      renderTalent(tab.dataset.tabTalent);
    });
  });

  renderTalent('dj');
})();
</script>

</body>
</html>