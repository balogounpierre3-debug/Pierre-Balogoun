<?php
/* ============================================================
   admin/header.php — commun à toutes les pages du dossier admin
   Variables optionnelles à définir AVANT l'include :
     $page_title  (string) : titre de l'onglet
     $load_chart  (bool)   : charger Chart.js (pages avec graphiques)
   ============================================================ */

/* ---------- Protection de l'espace admin ----------
   Passe ADMIN_AUTH à true quand ton système de connexion sera prêt :
   seules les sessions avec $_SESSION['role'] === 'admin' pourront entrer. */

   require_once __DIR__ . '/../include/connect.php'; 
const ADMIN_AUTH = false;
if (ADMIN_AUTH) {
  session_start();
  if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
  }
}

if (!function_exists('e')) {
  function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* Administrateur connecté (à remplacer plus tard par la session) */
$admin = ['nom' => 'Administrateur', 'initiales' => 'AD', 'role' => 'Super admin'];

$page_title = $page_title ?? 'Administration';
$load_chart = $load_chart ?? false;

/* Menu : fichier => [icône, libellé, badge] */
$menu = [
  'index.php'          => ['📊', 'Tableau de bord', null],
  'prestataires.php'   => ['🎧', 'Prestataires', 4],
  'clients.php'        => ['👥', 'Clients', null],
  'reservations.php'   => ['📅', 'Réservations', null],
  'paiements.php'      => ['💳', 'Paiements & commissions', null],
  'categories.php'     => ['🗂️', 'Catégories', null],
  'signalements.php'   => ['🚩', 'Avis & signalements', 3],
  'parametres.php'     => ['⚙️', 'Paramètres', null],
];
$current_page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($page_title) ?> — Administration Cérémonia</title>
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
    --top-h: 64px; --side-w: 262px;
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
    background: linear-gradient(90deg, #1B112B, var(--dark) 40%, var(--dark-2) 75%, var(--gold-deep));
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
  .admin-tag { font-size: .62rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; padding: 3px 8px; border-radius: 6px; background: var(--gold); color: var(--dark); }
  .search { flex: 1; max-width: 460px; position: relative; }
  .search input {
    width: 100%; height: 40px; border-radius: 999px; border: 1px solid rgba(255,255,255,.2);
    background: rgba(255,255,255,.1); color: #fff; padding: 0 16px 0 40px; font-size: .9rem; transition: all .2s ease;
  }
  .search input::placeholder { color: rgba(255,255,255,.65); }
  .search input:focus { outline: none; background: rgba(255,255,255,.18); border-color: var(--gold-light); }
  .search .s-ico { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); opacity: .8; font-size: .9rem; pointer-events: none; }
  .top-actions { margin-left: auto; display: flex; align-items: center; gap: 12px; }
  .icon-btn {
    position: relative; width: 40px; height: 40px; border-radius: 50%; border: none; cursor: pointer;
    background: rgba(255,255,255,.1); color: #fff; font-size: 1.05rem; transition: background .2s ease;
  }
  .icon-btn:hover { background: rgba(255,255,255,.2); }
  .icon-btn .pip { position: absolute; top: 8px; right: 9px; width: 9px; height: 9px; border-radius: 50%; background: var(--gold); border: 2px solid var(--dark-2); }
  .site-link { font-size: .8rem; font-weight: 700; color: var(--gold-light); padding: 8px 12px; border-radius: 999px; border: 1px solid rgba(232,212,139,.4); white-space: nowrap; transition: all .2s ease; }
  .site-link:hover { background: rgba(232,212,139,.15); }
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
    width: 72px; height: 72px; border-radius: 50%; margin: 0 auto 10px; display: grid; place-items: center;
    font-size: 1.5rem; font-weight: 800; color: var(--gold-light); border: 3px solid var(--champagne);
    background: linear-gradient(135deg, var(--dark), var(--dark-2)); box-shadow: var(--shadow);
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
  .side-nav .sep { height: 1px; background: var(--border); margin: 8px 6px; }
  .side-nav a.out:hover { background: #FEF2F2; color: #B91C1C; }

  /* ---------- MAIN ---------- */
  .main { min-width: 0; padding: 22px 26px 0; display: flex; flex-direction: column; gap: 22px; }
  .page-title { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
  .page-title h1 { font-size: 1.25rem; font-weight: 800; letter-spacing: -.3px; }
  .crumbs { font-size: .8rem; color: var(--gray); }
  .crumbs b { color: var(--gold-deep); }

  .btn-gold {
    height: 40px; padding: 0 18px; border: none; border-radius: 10px; background: var(--gold); color: var(--dark);
    font-weight: 800; font-size: .88rem; cursor: pointer; box-shadow: var(--gold-shadow); transition: all .2s ease; white-space: nowrap;
  }
  .btn-gold:hover { background: var(--dark); color: var(--gold-light); transform: translateY(-2px); }

  /* ---------- CARTES ---------- */
  .card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); min-width: 0; }
  .card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 16px 20px 0; flex-wrap: wrap; }
  .card-head h3 { font-size: .98rem; font-weight: 800; display: flex; align-items: center; gap: 8px; }
  .card-body { padding: 14px 20px 20px; }
  .count-pill { background: var(--gold); color: var(--dark); border-radius: 999px; font-size: .7rem; font-weight: 800; padding: 2px 9px; }

  .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
  .stat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px; transition: all .25s ease; position: relative; overflow: hidden; }
  .stat::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: linear-gradient(180deg, var(--gold), var(--gold-light)); }
  .stat:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
  .stat strong { display: block; font-size: 1.5rem; font-weight: 800; }
  .stat span { font-size: .8rem; color: var(--gray); }
  .stat em { display: block; font-style: normal; font-size: .72rem; font-weight: 800; color: #047857; margin-top: 2px; }
  .stat .s-ico { width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center; background: var(--champagne); font-size: 1.2rem; flex-shrink: 0; }

  .row-2 { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 16px; }
  .row-3 { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr) minmax(0, 1fr); gap: 16px; }

  .chart-box { position: relative; height: 290px; }
  .legend { display: flex; gap: 14px; font-size: .78rem; color: var(--gray); font-weight: 600; flex-wrap: wrap; }
  .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }

  .bar { height: 8px; border-radius: 999px; background: var(--champagne); overflow: hidden; }
  .bar i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--gold), var(--gold-light)); }

  /* ---------- TABLE ---------- */
  .tbl-scroll { overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; min-width: 340px; }
  th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); padding: 8px 10px 10px 0; border-bottom: 1px solid var(--border); }
  td { padding: 11px 10px 11px 0; border-bottom: 1px solid var(--border); font-size: .86rem; vertical-align: middle; }
  tr:last-child td { border-bottom: none; }
  .who { display: flex; align-items: center; gap: 10px; font-weight: 700; white-space: nowrap; }
  .dot-av { width: 30px; height: 30px; border-radius: 50%; color: #fff; display: grid; place-items: center; font-size: .75rem; font-weight: 800; flex-shrink: 0; }
  .muted { color: var(--gray); white-space: nowrap; }
  .badge { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; white-space: nowrap; }
  .st-confirmed { background: rgba(16,185,129,.12); color: #047857; }
  .st-pending   { background: rgba(201,162,39,.2);  color: var(--gold-deep); }
  .st-done      { background: rgba(107,114,128,.14); color: var(--gray); }
  .st-cancelled { background: rgba(220,38,38,.1);   color: #B91C1C; }

  /* ---------- FOOTER ---------- */
  .foot {
    margin: auto -26px 0; padding: 16px 26px; border-top: 1px solid var(--border); background: #fff;
    display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: .78rem; color: var(--gray);
  }
  .overlay { display: none; }

  .toast {
    position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center;
  }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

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
      position: fixed; z-index: 70; top: 0; left: 0; width: 290px; max-width: 86vw; height: 100vh;
      transform: translateX(-100%); transition: transform .3s cubic-bezier(.2,.8,.2,1); box-shadow: var(--shadow-lg); padding-top: 28px;
    }
    body.menu-open .sidebar { transform: none; }
    .overlay { position: fixed; inset: 0; z-index: 60; background: rgba(42,27,61,.5); opacity: 0; pointer-events: none; transition: opacity .3s ease; display: block; }
    body.menu-open .overlay { opacity: 1; pointer-events: auto; }
    body.menu-open { overflow: hidden; }
  }
  @media (max-width: 720px) {
    .topbar { padding: 0 12px; gap: 10px; }
    .search, .site-link { display: none; }
    .top-actions { gap: 8px; }
    .main { padding: 16px 14px 0; gap: 16px; }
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
  @media (max-width: 420px) { .stats { grid-template-columns: 1fr; } }
  @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
</style>
</head>
<body>

<div class="app">

  <!-- ================= TOPBAR ================= -->
  <header class="topbar">
    <button class="burger" id="burger" type="button" aria-label="Ouvrir le menu">☰</button>
    <a href="index.php" class="logo"><span class="logo-mark">✦</span><span>Cérémo<b>nia</b></span><span class="admin-tag">Admin</span></a>
    <label class="search">
      <span class="s-ico">🔍</span>
      <input type="search" placeholder="Rechercher un prestataire, un client, une réservation…">
    </label>
    <div class="top-actions">
      <a class="site-link" href="../index.php" target="_blank" rel="noopener">↗ Voir le site</a>
      <button class="icon-btn" type="button" aria-label="Notifications">🔔<span class="pip"></span></button>
      <div class="avatar-sm" title="<?= e($admin['nom']) ?>"><?= e($admin['initiales']) ?></div>
    </div>
  </header>

  <!-- ================= SIDEBAR ================= -->
  <aside class="sidebar" id="sidebar" aria-label="Menu administration">
    <div class="profile">
      <div class="avatar-lg"><?= e($admin['initiales']) ?></div>
      <h3><?= e($admin['nom']) ?></h3>
      <span><?= e($admin['role']) ?></span>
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
      <li class="sep" aria-hidden="true"></li>
      <li><a href="../logout.php" class="out"><span class="ico">🚪</span> Déconnexion</a></li>
    </ul>
  </aside>

  <!-- ================= CONTENU (fermé dans footer.php) ================= -->
  <main class="main">