<?php
/* ============================================================
   header.php — commun à toutes les pages
   Variables optionnelles à définir AVANT l'include :
     $page_title  (string) : titre de l'onglet
     $load_chart  (bool)   : charger Chart.js (pages avec graphiques)
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Connexion BDD ---------- */
require_once __DIR__ . '/../include/connect.php';   // adapte le chemin si besoin

/* ---------- Helper d'échappement ---------- */
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* ---------- Garde-fou : utilisateur connecté ? ---------- */
if (empty($_SESSION['connecte']) || empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* ---------- Récupération du prestataire depuis la BDD ---------- */
try {
    $stmt = $inscrit->prepare("
        SELECT id, prenom, nom, nom_public, email, telephone,
               logo_path, localisation, description, statut
          FROM prestataire
         WHERE id = ?
         LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $prestataire_db = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prestataire_db) {
        session_destroy();
        header('Location: connexion.php');
        exit;
    }
} catch (PDOException $ex) {
    // En cas d'erreur BDD, on ne bloque pas, on met un fallback
    $prestataire_db = [
        'prenom' => '', 'nom' => '', 'nom_public' => '',
        'email' => '', 'telephone' => '',
        'logo_path' => null, 'localisation' => '', 'description' => '',
        'statut' => 'incomplet',
    ];
}

$statut = $prestataire_db['statut'] ?? 'incomplet';

/* ---------- Redirection forcée si profil incomplet ---------- */
if ($statut === 'incomplet') {
    // Exception : ne pas rediriger si on est déjà sur completer.php
    $current_file = basename($_SERVER['SCRIPT_NAME']);
    if ($current_file !== 'completer.php') {
        header('Location: completer.php');
        exit;
    }
}

/* ---------- Bandeau bloquant si en_attente ou refuse ---------- */
$show_blocking_banner = in_array($statut, ['en_attente', 'refuse'], true);

/* ---------- Préparation des données d'affichage ---------- */
$nom_affiche = $prestataire_db['nom_public'] ?: trim(($prestataire_db['prenom'] ?? '') . ' ' . ($prestataire_db['nom'] ?? ''));
if ($nom_affiche === '') { $nom_affiche = 'Mon compte'; }

$initiales = '';
$parts = preg_split('/\s+/', trim($nom_affiche));
if (!empty($parts[0])) $initiales .= mb_strtoupper(mb_substr($parts[0], 0, 1));
if (!empty($parts[1])) $initiales .= mb_strtoupper(mb_substr($parts[1], 0, 1));
if ($initiales === '') $initiales = '??';

if (!isset($prestataire)) {
    $prestataire = [
        'nom'        => $nom_affiche,
        'initiales'  => $initiales,
        'categorie'  => $prestataire_db['description'] ? mb_substr($prestataire_db['description'], 0, 40) . '…' : 'Prestataire événementiel',
        'ville'      => $prestataire_db['localisation'] ?: '—',
        'statut'     => $statut,
    ];
}

$page_title = $page_title ?? 'Tableau de bord';
$load_chart = $load_chart ?? false;

/* ---------- Menu ---------- */
$menu = [
    'index.php'        => ['📊', 'Tableau de bord', null],
    'categories.php'  => ['🎧', 'Mes Catégories', null],
    'prestations.php'  => ['🎧', 'Mes prestations', null],
    'reservations.php' => ['📅', 'Réservations', 3],
    'messages.php'     => ['💬', 'Messages', 2],
    'paiements.php'    => ['💳', 'Paiements', null],
    'avis.php'         => ['⭐', 'Avis clients', null],
    'parametres.php'   => ['⚙️', 'Paramètres', null],
    'logout.php'       => ['🚪', 'Déconnexion', null],
];
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> — Cérémonia</title>
<?php if ($load_chart): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<style>
  :root {
    --gold: #C9A227; --gold-dark: #A8873A; --gold-deep: #8A6F26;
    --gold-light: #E8D48B; --champagne: #F5EDD8;
    --dark: #2A1B3D; --dark-2: #3E2A5A;
    --gray: #6B7280; --light: #FBF8F1; --border: #E8E1D0;
    --radius: 14px;
    --shadow: 0 6px 20px rgba(42,27,61,0.07);
    --shadow-lg: 0 16px 40px rgba(42,27,61,0.14);
    --gold-shadow: 0 6px 18px rgba(201,162,39,0.35);
    --top-h: 64px; --side-w: 250px;
  }
  *, *::before, *::after { box-sizing: border-box; }
  html { -webkit-text-size-adjust: 100%; }
  body {
    margin: 0; font-family: 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
    background: var(--light); color: var(--dark); font-size: 15px; line-height: 1.45;
  }
  button, input, select { font-family: inherit; }
  a { color: inherit; text-decoration: none; }
  h1, h2, h3, h4, p { margin: 0; }

  /* ============ APP SHELL ============ */
  .app { display: grid; grid-template-columns: var(--side-w) minmax(0, 1fr); grid-template-rows: var(--top-h) 1fr; min-height: 100vh; }

  /* ---------- TOPBAR ---------- */
  .topbar {
    grid-column: 1 / -1; position: sticky; top: 0; z-index: 50; height: var(--top-h);
    display: flex; align-items: center; gap: 16px; padding: 0 22px;
    background: linear-gradient(90deg, var(--dark), var(--dark-2) 70%, var(--gold-deep));
    color: #fff; box-shadow: 0 4px 18px rgba(42,27,61,0.25);
  }
  .burger {
    display: none; width: 40px; height: 40px; border-radius: 10px; border: 1px solid rgba(255,255,255,.25);
    background: rgba(255,255,255,.08); color: #fff; font-size: 1.2rem; cursor: pointer; flex-shrink: 0;
  }
  .logo { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 1.15rem; letter-spacing: -.3px; width: calc(var(--side-w) - 22px); flex-shrink: 0; }
  .logo-mark {
    width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center;
    background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--dark); font-size: 1.05rem; box-shadow: var(--gold-shadow);
  }
  .logo b { color: var(--gold-light); }
  .search { flex: 1; max-width: 460px; position: relative; }
  .search input {
    width: 100%; height: 40px; border-radius: 999px; border: 1px solid rgba(255,255,255,.2);
    background: rgba(255,255,255,.1); color: #fff; padding: 0 16px 0 40px; font-size: .9rem; transition: all .2s ease;
  }
  .search input::placeholder { color: rgba(255,255,255,.65); }
  .search input:focus { outline: none; background: rgba(255,255,255,.18); border-color: var(--gold-light); }
  .search .s-ico { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); opacity: .8; font-size: .9rem; pointer-events: none; }
  .top-actions { margin-left: auto; display: flex; align-items: center; gap: 14px; }
  .icon-btn {
    position: relative; width: 40px; height: 40px; border-radius: 50%; border: none; cursor: pointer;
    background: rgba(255,255,255,.1); color: #fff; font-size: 1.05rem; transition: background .2s ease;
  }
  .icon-btn:hover { background: rgba(255,255,255,.2); }
  .icon-btn .pip { position: absolute; top: 8px; right: 9px; width: 9px; height: 9px; border-radius: 50%; background: var(--gold); border: 2px solid var(--dark-2); }
  .avatar-sm {
    width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; font-size: .85rem;
    background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--dark); border: 2px solid rgba(255,255,255,.7);
  }

  /* ---------- SIDEBAR ---------- */
  .sidebar {
    background: #fff; border-right: 1px solid var(--border); padding: 24px 16px 20px;
    position: sticky; top: var(--top-h); height: calc(100vh - var(--top-h)); overflow-y: auto;
    display: flex; flex-direction: column; gap: 20px;
  }
  .profile { text-align: center; }
  .avatar-lg {
    width: 76px; height: 76px; border-radius: 50%; margin: 0 auto 10px; display: grid; place-items: center;
    font-size: 1.6rem; font-weight: 800; color: var(--dark); border: 3px solid var(--champagne);
    background: linear-gradient(135deg, var(--gold), var(--gold-light)); box-shadow: var(--gold-shadow);
  }
  .profile h3 { font-size: 1rem; color: var(--gold-deep); }
  .profile span { font-size: .78rem; color: var(--gray); }
  .side-nav { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
  .side-nav a {
    display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 10px;
    font-size: .9rem; font-weight: 600; color: var(--gray); transition: all .2s ease;
  }
  .side-nav a .ico { width: 20px; text-align: center; }
  .side-nav a:hover { background: var(--champagne); color: var(--gold-deep); }
  .side-nav a.active { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .side-nav .count { margin-left: auto; background: var(--dark); color: var(--gold-light); font-size: .68rem; font-weight: 800; padding: 2px 8px; border-radius: 999px; }
  .promo {
    margin-top: auto; border-radius: var(--radius); padding: 18px 14px; text-align: center;
    background: linear-gradient(160deg, var(--champagne), #fff); border: 1px dashed var(--gold);
  }
  .promo .p-ico { width: 44px; height: 44px; margin: 0 auto 8px; border-radius: 12px; display: grid; place-items: center; background: var(--gold); font-size: 1.3rem; }
  .promo h4 { font-size: .92rem; }
  .promo p { font-size: .72rem; color: var(--gray); margin: 4px 0 12px; }
  .promo button {
    width: 100%; border: none; border-radius: 8px; padding: 9px; font-weight: 800; font-size: .8rem; cursor: pointer;
    background: var(--dark); color: var(--gold-light); transition: all .2s ease;
  }
  .promo button:hover { background: var(--gold); color: var(--dark); }

  /* ---------- MAIN ---------- */
  .main { min-width: 0; padding: 22px 26px 0; display: flex; flex-direction: column; gap: 22px; }

  .toolbar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
  .toolbar select, .toolbar input[type="date"] {
    height: 40px; padding: 0 12px; border: 1px solid var(--border); border-radius: 10px; background: #fff; color: var(--dark); font-size: .88rem;
  }
  .toolbar select:focus, .toolbar input:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .btn-gold {
    height: 40px; padding: 0 18px; border: none; border-radius: 10px; background: var(--gold); color: var(--dark);
    font-weight: 800; font-size: .88rem; cursor: pointer; box-shadow: var(--gold-shadow); transition: all .2s ease; margin-left: auto; white-space: nowrap;
  }
  .btn-gold:hover { background: var(--dark); color: var(--gold-light); transform: translateY(-2px); }

  .page-title { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
  .page-title h1 { font-size: 1.25rem; font-weight: 800; letter-spacing: -.3px; }
  .crumbs { font-size: .8rem; color: var(--gray); }
  .crumbs b { color: var(--gold-deep); }

  /* ---------- CARTES ---------- */
  .card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); min-width: 0; }
  .card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 16px 20px 0; flex-wrap: wrap; }
  .card-head h3 { font-size: .98rem; font-weight: 800; }
  .card-body { padding: 14px 20px 20px; }

  .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
  .stat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px; transition: all .25s ease; position: relative; overflow: hidden; }
  .stat::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: linear-gradient(180deg, var(--gold), var(--gold-light)); }
  .stat:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
  .stat strong { display: block; font-size: 1.5rem; font-weight: 800; }
  .stat span { font-size: .8rem; color: var(--gray); }
  .stat .s-ico { width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center; background: var(--champagne); font-size: 1.2rem; flex-shrink: 0; }

  .row-2 { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 16px; }
  .row-3 { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr) minmax(0, 1fr); gap: 16px; }

  .chart-box { position: relative; height: 290px; }
  .legend { display: flex; gap: 14px; font-size: .78rem; color: var(--gray); font-weight: 600; flex-wrap: wrap; }
  .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }
  .seg { display: inline-flex; background: var(--light); border: 1px solid var(--border); border-radius: 999px; padding: 3px; }
  .seg button { border: none; background: transparent; padding: 5px 12px; border-radius: 999px; font-size: .75rem; font-weight: 700; color: var(--gray); cursor: pointer; }
  .seg button.on { background: var(--gold); color: var(--dark); }

  /* ---------- ZONES ---------- */
  .zone { margin-bottom: 14px; }
  .zone:last-child { margin-bottom: 0; }
  .zone-top { display: flex; justify-content: space-between; font-size: .85rem; font-weight: 600; margin-bottom: 6px; }
  .zone-top span:last-child { color: var(--gold-deep); font-weight: 800; }
  .bar { height: 8px; border-radius: 999px; background: var(--champagne); overflow: hidden; }
  .bar i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--gold), var(--gold-light)); }

  /* ---------- TABLE ---------- */
  .tbl-scroll { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; min-width: 340px; }
  th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); padding: 8px 8px 10px 0; border-bottom: 1px solid var(--border); }
  td { padding: 11px 8px 11px 0; border-bottom: 1px solid var(--border); font-size: .86rem; vertical-align: middle; }
  tr:last-child td { border-bottom: none; }
  .who { display: flex; align-items: center; gap: 10px; font-weight: 700; white-space: nowrap; }
  .dot-av { width: 28px; height: 28px; border-radius: 50%; color: #fff; display: grid; place-items: center; font-size: .72rem; font-weight: 800; flex-shrink: 0; }
  .ref { color: var(--gray); white-space: nowrap; }
  .prog { display: flex; align-items: center; gap: 8px; min-width: 120px; }
  .prog .bar { flex: 1; height: 6px; }
  .prog b { font-size: .78rem; color: var(--gold-deep); min-width: 34px; text-align: right; }

  /* ---------- DONUT ---------- */
  .donut-wrap { position: relative; height: 190px; max-width: 220px; margin: 4px auto 14px; }
  .donut-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
  .donut-center small { font-size: .72rem; color: var(--gray); }
  .donut-center strong { font-size: 1.6rem; line-height: 1.1; }
  .donut-legend { display: flex; justify-content: center; gap: 8px 14px; flex-wrap: wrap; font-size: .76rem; color: var(--gray); font-weight: 600; }
  .donut-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }

  /* ---------- PAIEMENTS ---------- */
  .pay { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-bottom: 1px solid var(--border); }
  .pay:last-child { border-bottom: none; }
  .pay .dot-av { width: 34px; height: 34px; font-size: .8rem; }
  .pay-info { flex: 1; min-width: 0; }
  .pay-info h4 { font-size: .86rem; }
  .pay-info p { font-size: .74rem; color: var(--gray); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pay-amt { font-weight: 800; font-size: .88rem; color: var(--gold-deep); white-space: nowrap; }

  /* ---------- FOOTER ---------- */
  .foot {
    margin: auto -26px 0; padding: 16px 26px; border-top: 1px solid var(--border); background: #fff;
    display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: .78rem; color: var(--gray);
  }
  .overlay { display: none; }

  /* ============ BANDEAU BLOQUANT (en_attente / refuse) ============ */
  .blocking-banner {
    position: fixed; inset: 0; z-index: 9000;
    background: rgba(42, 27, 61, .78);
    backdrop-filter: blur(6px);
    display: flex; align-items: center; justify-content: center;
    padding: 20px;
    animation: fadeInBanner .3s ease;
  }
  @keyframes fadeInBanner {
    from { opacity: 0; } to { opacity: 1; }
  }
  .blocking-card {
    background: #fff;
    border-radius: 20px;
    max-width: 520px; width: 100%;
    box-shadow: 0 30px 80px rgba(0,0,0,.45);
    overflow: hidden;
    animation: slideUpBanner .35s ease;
    border: 1px solid var(--gold);
  }
  @keyframes slideUpBanner {
    from { transform: translateY(40px); opacity: 0; }
    to   { transform: none; opacity: 1; }
  }
  .blocking-head {
    padding: 26px 28px 18px;
    background: linear-gradient(160deg, var(--dark) 0%, var(--dark-2) 100%);
    color: #fff;
    text-align: center;
    position: relative;
  }
  .blocking-head::after {
    content: ''; position: absolute; left: 0; right: 0; bottom: -1px; height: 4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
  }
  .blocking-ico {
    width: 68px; height: 68px; margin: 0 auto 14px;
    border-radius: 50%; display: grid; place-items: center;
    font-size: 1.9rem;
    background: rgba(201,162,39,.18);
    border: 2px solid var(--gold);
    color: var(--gold-light);
  }
  .blocking-head h2 {
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 1.35rem; margin: 0 0 6px; color: #fff;
  }
  .blocking-head p { font-size: .85rem; color: rgba(255,255,255,.7); }

  .blocking-body {
    padding: 24px 28px 26px;
    text-align: center;
  }
  .blocking-body p {
    font-size: .92rem; color: var(--dark); line-height: 1.55;
    margin-bottom: 8px;
  }
  .blocking-body p.small {
    font-size: .8rem; color: var(--gray); margin-top: 12px;
  }
  .blocking-status-pill {
    display: inline-block;
    padding: 6px 16px;
    border-radius: 999px;
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .3px;
    margin: 14px 0 6px;
  }
  .pill-attente { background: #FEF3C7; color: #92400E; border: 1px solid #FCD34D; }
  .pill-refuse  { background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5; }

  .blocking-actions {
    display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;
    margin-top: 18px;
  }
  .blocking-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 22px; border-radius: 10px; font-weight: 800; font-size: .9rem;
    cursor: pointer; border: none; text-decoration: none;
    transition: all .2s ease;
  }
  .blocking-btn-primary {
    background: var(--gold); color: var(--dark);
    box-shadow: 0 6px 18px rgba(201,162,39,.4);
  }
  .blocking-btn-primary:hover { background: var(--gold-light); transform: translateY(-1px); }
  .blocking-btn-ghost {
    background: #fff; color: var(--dark); border: 1px solid var(--border);
  }
  .blocking-btn-ghost:hover { border-color: var(--gold); background: var(--champagne); }

  /* Floute le contenu de la page quand le bandeau est actif */
  body.blocked .app {
    filter: blur(3px);
    pointer-events: none;
    user-select: none;
  }
  body.blocked { overflow: hidden; }

  /* ============ RESPONSIVE ============ */
  @media (max-width: 1280px) {
    .row-3 { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .row-3 > :first-child { grid-column: 1 / -1; }
  }

  @media (max-width: 1100px) {
    .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .row-2 { grid-template-columns: 1fr; }
  }

  @media (max-width: 1024px) {
    .app { grid-template-columns: minmax(0, 1fr); }
    .burger { display: block; }
    .logo { width: auto; }
    .sidebar {
      position: fixed; z-index: 70; top: 0; left: 0; width: 280px; max-width: 84vw; height: 100vh;
      transform: translateX(-100%); transition: transform .3s cubic-bezier(.2,.8,.2,1); box-shadow: var(--shadow-lg); padding-top: 28px;
    }
    body.menu-open .sidebar { transform: none; }
    .overlay { position: fixed; inset: 0; z-index: 60; background: rgba(42,27,61,.5); opacity: 0; pointer-events: none; transition: opacity .3s ease; display: block; }
    body.menu-open .overlay { opacity: 1; pointer-events: auto; }
    body.menu-open { overflow: hidden; }
  }

  @media (max-width: 720px) {
    .topbar { padding: 0 12px; gap: 10px; }
    .search { display: none; }
    .top-actions { gap: 8px; }
    .main { padding: 16px 14px 0; gap: 16px; }
    .toolbar > * { flex: 1 1 calc(50% - 6px); min-width: 0; }
    .toolbar .btn-gold { flex-basis: 100%; margin-left: 0; }
    .page-title { flex-direction: column; align-items: flex-start; }
    .row-3 { grid-template-columns: 1fr; }
    .stat { padding: 14px; gap: 8px; }
    .stat strong { font-size: 1.2rem; }
    .stat .s-ico { width: 38px; height: 38px; font-size: 1rem; }
    .chart-box { height: 240px; }
    .card-head { padding: 14px 14px 0; }
    .card-body { padding: 12px 14px 16px; }
    .foot { margin: auto -14px 0; padding: 14px; flex-direction: column; text-align: center; }
  }

  @media (max-width: 420px) {
    .stats { grid-template-columns: 1fr; }
    .toolbar > * { flex-basis: 100%; }
  }

  @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
</head>
<body class="<?= $show_blocking_banner ? 'blocked' : '' ?>">

<?php if ($show_blocking_banner): ?>
  <!-- ============ BANDEAU BLOQUANT ============ -->
  <div class="blocking-banner" role="dialog" aria-modal="true" aria-labelledby="blockingTitle">
    <div class="blocking-card">

      <div class="blocking-head">
        <div class="blocking-ico">
          <?= $statut === 'refuse' ? '✕' : '⏳' ?>
        </div>
        <h2 id="blockingTitle">
          <?= $statut === 'refuse' ? 'Profil refusé' : 'Profil en attente de validation' ?>
        </h2>
        <p>Cérémonia — Espace prestataire</p>
      </div>

      <div class="blocking-body">
        <?php if ($statut === 'refuse'): ?>
          <p>
            Votre dossier a été <b>refusé</b> par notre équipe.
            Vous ne pouvez pas accéder à votre espace pour le moment.
          </p>
          <span class="blocking-status-pill pill-refuse">Statut : Refusé</span>
          <p class="small">
            Contactez notre support à <b>support@ceremonia.com</b> pour plus d'informations.
          </p>
        <?php else: ?>
          <p>
            Votre dossier est actuellement <b>en cours de vérification</b> par notre équipe.
            Vous recevrez une notification dès qu'il sera validé.
          </p>
          <span class="blocking-status-pill pill-attente">Statut : En attente</span>
          <p class="small">
            Le délai de validation est généralement de <b>24 à 48 h</b>.
          </p>
        <?php endif; ?>

        <div class="blocking-actions">
          <a href="logout.php" class="blocking-btn blocking-btn-ghost">
            🚪 Se déconnecter
          </a>
        </div>
      </div>

    </div>
  </div>
<?php endif; ?>

<div class="app">

  <!-- ================= TOPBAR ================= -->
  <header class="topbar">
    <button class="burger" id="burger" type="button" aria-label="Ouvrir le menu">☰</button>
    <a href="index.php" class="logo"><span class="logo-mark">✦</span><span>Cérémo<b>nia</b></span></a>
    <label class="search">
      <span class="s-ico">🔍</span>
      <input type="search" placeholder="Rechercher une réservation, un client…">
    </label>
    <div class="top-actions">
      <button class="icon-btn" type="button" aria-label="Notifications">🔔<span class="pip"></span></button>
      <div class="avatar-sm" title="<?= e($prestataire['nom']) ?>"><?= e($prestataire['initiales']) ?></div>
    </div>
  </header>

  <!-- ================= SIDEBAR ================= -->
  <aside class="sidebar" id="sidebar" aria-label="Menu principal">
    <div class="profile">
      <div class="avatar-lg"><?= e($prestataire['initiales']) ?></div>
      <h3><?= e($prestataire['nom']) ?></h3>
      <span><?= e($prestataire['categorie']) ?></span>
    </div>

    <ul class="side-nav">
      <?php foreach ($menu as $fichier => $item): ?>
      <li>
        <a href="<?= e($fichier) ?>" class="<?= $current_page === $fichier ? 'active' : '' ?>">
          <span class="ico"><?= $item[0] ?></span> <?= e($item[1]) ?>
          <?php if ($item[2]): ?><span class="count"><?= (int)$item[2] ?></span><?php endif; ?>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>

    <div class="promo">
      <div class="p-ico">🎶</div>
      <h4>Nouvelle prestation</h4>
      <p>Ajoutez un pack pour recevoir plus de réservations.</p>
      <button type="button" onclick="location.href='prestations.php'">Ajouter</button>
    </div>
  </aside>

  <!-- ================= CONTENU (fermé dans footer.php) ================= -->
  <main class="main">