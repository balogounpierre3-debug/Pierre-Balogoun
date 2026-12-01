<?php
/* ============================================================
   cuisine.php — Liste publique des prestations de type « cuisine »
   Données : prestation + prestataire + categorie (statut = valide)
   ============================================================ */
require_once __DIR__ . '/include/connect.php';   // fournit $inscrit (PDO)

/* Dossier (depuis la racine) où se trouvent les uploads du tableau de bord prestataire.
   Les chemins en base sont de la forme « uploads/prestations/xxx.jpg ».
   Adaptez si votre dossier prestataire porte un autre nom. */
if (!defined('PRESTA_DIR')) define('PRESTA_DIR', 'prestation/');
const TYPE_PAGE = 'cuisine';

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function media($rel) { return $rel ? PRESTA_DIR . ltrim($rel, '/') : ''; }
function adresse_courte($a) { return implode(', ', array_slice(array_map('trim', explode(',', (string)$a)), 0, 2)); }

$s = $inscrit->prepare(
  "SELECT p.id, p.nom, p.prix, p.effectif, p.description, p.image_principale, p.adresse, p.created_at,
          c.id AS cat_id, c.nom AS cat_nom,
          pr.nom_public, pr.logo_path
     FROM prestation p
     JOIN prestataire pr ON pr.id = p.prestataire_id
     LEFT JOIN categorie c ON c.id = p.categorie_id
    WHERE p.type = ? AND p.statut = 'valide' AND pr.statut = 'valide'
    ORDER BY p.created_at DESC, p.id DESC");
$s->execute([TYPE_PAGE]);
$rows = $s->fetchAll(PDO::FETCH_ASSOC);

$rooms = []; $cats = [];
foreach ($rows as $r) {
  $catId = $r['cat_id'] !== null ? (string)(int)$r['cat_id'] : '';
  if ($catId !== '') {
    if (!isset($cats[$catId])) $cats[$catId] = ['nom' => $r['cat_nom'], 'n' => 0];
    $cats[$catId]['n']++;
  }
  $rooms[] = [
    'id'       => (int)$r['id'],
    'name'     => $r['nom'],
    'catId'    => $catId,
    'catLabel' => $r['cat_nom'] ?: 'Cuisine',
    'addr'     => adresse_courte($r['adresse']),
    'guests'   => (int)$r['effectif'],
    'price'    => (float)$r['prix'],
    'img'      => media($r['image_principale']),
    'provider' => $r['nom_public'],
    'logo'     => media($r['logo_path']),
    'desc'     => mb_strimwidth((string)$r['description'], 0, 110, '…', 'UTF-8'),
  ];
}
$prices   = array_column($rooms, 'price');
$priceMin = $prices ? (int)(floor(min($prices) / 500) * 500) : 0;
$priceMax = $prices ? (int)(ceil(max($prices) / 500) * 500) : 500;
if ($priceMax <= $priceMin) $priceMax = $priceMin + 500;
?>
<?php require('header.php');?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cérémonia — Tous nos traiteurs & cuisines</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --gold: #C9A227; --gold-dark: #A8873A; --gold-deep: #8A6F26;
    --gold-light: #E8D48B; --champagne: #F5EDD8;
    --dark: #2A1B3D; --dark-2: #3E2A5A;
    --gray: #6B7280; --gray-2: #9CA3AF; --light: #FBF8F1; --border: #E8E1D0;
    --radius: 14px;
    --shadow: 0 8px 24px rgba(42,27,61,0.08);
    --shadow-lg: 0 16px 40px rgba(42,27,61,0.12);
    --gold-shadow: 0 6px 20px rgba(201,162,39,0.35);
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif;
    --nav-h: 72px;
  }
  body { font-family: var(--font); color: var(--dark); background: #fff; line-height: 1.6; -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  img { max-width: 100%; display: block; }
  .container { max-width: 1280px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(20px);} to { opacity:1; transform:translateY(0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes popIn { 0% { opacity:0; transform: scale(.92) translateY(16px); } 100% { opacity:1; transform: scale(1) translateY(0); } }

  .btn { display:inline-block; padding:12px 24px; border-radius:10px; font-weight:700; font-size:0.95rem; cursor:pointer; border:none; transition: all .25s ease; text-align:center; position: relative; overflow: hidden; font-family: inherit; }
  .btn-primary { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-primary:hover { background: var(--dark); color: var(--gold); transform: translateY(-2px); box-shadow: 0 8px 22px rgba(42,27,61,0.30); }
  .btn-outline { background: transparent; color: var(--dark); border: 1px solid var(--border); }
  .btn-outline:hover { border-color: var(--gold); color: var(--gold-deep); background: rgba(201,162,39,.08); }

  /* ---------- PAGE HEADER ---------- */
  .page-header { background: linear-gradient(135deg, var(--dark) 0%, var(--dark-2) 55%, var(--gold-deep) 130%); background-size: 200% 200%; animation: gradientShift 10s ease infinite; color: #fff; padding: 64px 0 72px; position: relative; overflow: hidden; }
  .page-header::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold)); }
  .page-header::before { content:""; position:absolute; width: 520px; height: 520px; border-radius: 50%; top: -260px; right: -200px; background: radial-gradient(circle, rgba(201,162,39,.35), transparent 70%); }
  .page-header .container { position: relative; z-index: 1; }
  .breadcrumb { font-size: .85rem; opacity: .8; margin-bottom: 14px; display:flex; align-items:center; gap: 8px; }
  .breadcrumb a:hover { color: var(--gold-light); }
  .page-header h1 { font-size: clamp(1.8rem, 3.6vw, 2.6rem); font-weight: 800; letter-spacing: -.6px; margin-bottom: 10px; animation: fadeUp .8s both; }
  .page-header h1 em { font-style: normal; color: var(--gold-light); }
  .page-header p { opacity: .92; max-width: 620px; font-size: 1.05rem; animation: fadeUp .8s .1s both; }

  /* ---------- LAYOUT ---------- */
  .listing { padding: 40px 0 90px; background: var(--light); }
  .listing-grid { display: grid; grid-template-columns: 300px 1fr; gap: 32px; align-items: start; }

  /* ---------- FILTRES ---------- */
  .filters { position: sticky; top: calc(var(--nav-h) + 20px); background: #fff; border: 1px solid var(--border); border-radius: 18px; padding: 24px 22px; box-shadow: var(--shadow); max-height: calc(100vh - var(--nav-h) - 40px); overflow-y: auto; }
  .filters::-webkit-scrollbar { width: 6px; }
  .filters::-webkit-scrollbar-thumb { background: var(--gold-light); border-radius: 3px; }
  .filters-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--border); }
  .filters-head h3 { font-size: 1.05rem; font-weight: 800; color: var(--dark); display: inline-flex; align-items: center; gap: 8px; }
  .filters-head h3::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--gold); box-shadow: 0 0 0 4px rgba(201,162,39,.2); }
  .filters-reset { background: none; border: none; color: var(--gold-deep); font-size: .78rem; font-weight: 700; cursor: pointer; font-family: inherit; padding: 4px 8px; border-radius: 6px; transition: background .2s; }
  .filters-reset:hover { background: rgba(201,162,39,.1); }
  .filter-group { margin-bottom: 22px; }
  .filter-group:last-child { margin-bottom: 0; }
  .filter-group-title { font-size: .78rem; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: var(--gold-dark); margin-bottom: 10px; }
  .filter-list { display: flex; flex-direction: column; gap: 6px; }
  .filter-option { display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px 10px; border-radius: 10px; font-size: .9rem; color: var(--dark); transition: background .2s; user-select: none; }
  .filter-option:hover { background: var(--champagne); }
  .filter-option input { position: absolute; opacity: 0; pointer-events: none; }
  .filter-option .check { width: 18px; height: 18px; border-radius: 5px; border: 1.5px solid var(--border); background: #fff; display: grid; place-items: center; flex-shrink: 0; transition: all .2s; }
  .filter-option input:checked ~ .check { background: var(--gold); border-color: var(--gold); }
  .filter-option input:checked ~ .check::after { content: "✓"; color: var(--dark); font-size: .72rem; font-weight: 800; line-height: 1; }
  .filter-option .label { flex: 1; }
  .filter-option .count { font-size: .78rem; color: var(--gray); font-weight: 600; }
  .filter-option input:checked ~ .label { color: var(--gold-deep); font-weight: 700; }
  .filter-empty { font-size: .85rem; color: var(--gray); }
  .search-input { width: 100%; height: 42px; padding: 0 14px; border-radius: 10px; border: 1px solid var(--border); font-family: inherit; font-size: .9rem; color: var(--dark); }
  .search-input:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }

  .price-range { padding: 0 4px; }
  .price-values { display: flex; justify-content: space-between; font-size: .82rem; font-weight: 700; color: var(--gold-deep); margin-bottom: 10px; }
  .range-input { -webkit-appearance: none; appearance: none; width: 100%; height: 4px; border-radius: 4px; background: linear-gradient(90deg, var(--gold) 0%, var(--gold) var(--p, 50%), var(--border) var(--p, 50%), var(--border) 100%); outline: none; cursor: pointer; }
  .range-input::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 20px; height: 20px; border-radius: 50%; background: #fff; border: 3px solid var(--gold); cursor: pointer; box-shadow: var(--gold-shadow); }
  .range-input::-moz-range-thumb { width: 20px; height: 20px; border-radius: 50%; background: #fff; border: 3px solid var(--gold); cursor: pointer; }

  .chip-list { display: flex; flex-wrap: wrap; gap: 8px; }
  .chip-filter { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 999px; background: #fff; border: 1px solid var(--border); color: var(--gray); font-size: .8rem; font-weight: 700; font-family: inherit; cursor: pointer; transition: all .25s cubic-bezier(.2,.8,.2,1); }
  .chip-filter:hover { border-color: var(--gold); color: var(--gold-deep); transform: translateY(-1px); }
  .chip-filter.is-active { background: var(--gold); border-color: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }

  /* ---------- CONTENU ---------- */
  .content-topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
  .results-info { font-size: .95rem; color: var(--gray); }
  .results-info strong { color: var(--dark); font-weight: 800; }
  .sort-select { padding: 10px 16px; border-radius: 10px; border: 1px solid var(--border); background: #fff; font-family: inherit; font-size: .88rem; font-weight: 700; color: var(--dark); cursor: pointer; }
  .sort-select:hover, .sort-select:focus { border-color: var(--gold); outline: none; }
  .mobile-filter-btn { display: none; padding: 10px 16px; border-radius: 10px; background: var(--dark); color: #fff; border: none; font-family: inherit; font-weight: 700; font-size: .88rem; cursor: pointer; align-items: center; gap: 8px; }

  /* ---------- GRILLE ---------- */
  .rooms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px; }
  .room-card { position: relative; background: #fff; border-radius: 18px; overflow: hidden; border: 1px solid var(--border); box-shadow: var(--shadow); transition: transform .4s cubic-bezier(.2,.8,.2,1), box-shadow .4s ease, border-color .4s ease; animation: popIn .5s cubic-bezier(.2,.8,.2,1) both; display: flex; flex-direction: column; }
  .room-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .room-media { position: relative; aspect-ratio: 4 / 3; overflow: hidden; background: var(--dark); display: block; }
  .room-media img { width: 100%; height: 100%; object-fit: cover; transition: transform .8s cubic-bezier(.2,.8,.2,1), filter .6s ease; }
  .room-card:hover .room-media img { transform: scale(1.08); filter: brightness(1.05) saturate(1.1); }
  .room-badge { position: absolute; top: 14px; left: 14px; z-index: 2; padding: 6px 12px; border-radius: 999px; background: rgba(201,162,39,.96); color: var(--dark); font-size: .74rem; font-weight: 800; letter-spacing: .3px; box-shadow: var(--gold-shadow); }
  .room-price-badge { position: absolute; bottom: 14px; right: 14px; z-index: 2; padding: 8px 14px; border-radius: 10px; background: rgba(21,12,34,.85); color: var(--gold-light); font-size: .85rem; font-weight: 800; border: 1px solid rgba(232,212,139,.35); }
  .room-body { padding: 20px 20px 22px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
  .room-cat { font-size: .74rem; font-weight: 800; letter-spacing: 1.4px; text-transform: uppercase; color: var(--gold-dark); }
  .room-title { font-size: 1.15rem; font-weight: 800; letter-spacing: -.3px; color: var(--dark); line-height: 1.25; }
  .room-title a:hover { color: var(--gold-deep); }
  .room-location { font-size: .88rem; color: var(--gray); display: flex; align-items: center; gap: 6px; }
  .room-location svg { flex-shrink: 0; }
  .room-provider { display: flex; align-items: center; gap: 8px; font-size: .85rem; font-weight: 700; color: var(--dark); }
  .room-provider img, .room-provider .ph { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border); flex-shrink: 0; }
  .room-provider .ph { display: grid; place-items: center; background: var(--champagne); color: var(--gold-deep); font-size: .72rem; }
  .room-desc { font-size: .86rem; color: var(--gray); }
  .room-meta { display: flex; gap: 14px; flex-wrap: wrap; padding-top: 12px; margin-top: auto; border-top: 1px dashed var(--border); font-size: .82rem; }
  .room-meta div { display: flex; flex-direction: column; gap: 2px; }
  .room-meta strong { font-size: .92rem; font-weight: 800; color: var(--dark); }
  .room-meta span { color: var(--gray); text-transform: uppercase; letter-spacing: .5px; font-size: .7rem; }
  .room-cta { display: flex; gap: 10px; margin-top: 12px; }
  .room-cta .btn { flex: 1; padding: 10px 16px; font-size: .85rem; }

  .empty-state { display: none; grid-column: 1 / -1; text-align: center; padding: 80px 20px; background: #fff; border-radius: 18px; border: 1px dashed var(--border); }
  .empty-state.is-visible { display: block; }
  .empty-state svg { margin: 0 auto 20px; color: var(--gold-light); }
  .empty-state h3 { font-size: 1.2rem; font-weight: 800; margin-bottom: 8px; }
  .empty-state p { color: var(--gray); margin-bottom: 20px; }

  /* ---------- PAGINATION ---------- */
  .pagination { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 40px; flex-wrap: wrap; }
  .pagination:empty { display: none; }
  .page-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 42px; height: 42px; padding: 0 12px; border-radius: 12px; border: 1px solid var(--border); background: #fff; color: var(--dark); font-family: inherit; font-weight: 700; font-size: .9rem; cursor: pointer; transition: all .25s cubic-bezier(.2,.8,.2,1); user-select: none; }
  .page-btn:hover:not(:disabled):not(.is-active) { border-color: var(--gold); color: var(--gold-deep); transform: translateY(-2px); box-shadow: var(--shadow); }
  .page-btn.is-active { background: var(--gold); border-color: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); cursor: default; }
  .page-btn:disabled { opacity: .4; cursor: not-allowed; background: var(--light); }
  .page-btn.page-prev, .page-btn.page-next { gap: 6px; padding: 0 16px; font-size: .85rem; }
  .page-ellipsis { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 42px; color: var(--gray); font-weight: 700; user-select: none; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 1024px) { .listing-grid { grid-template-columns: 260px 1fr; gap: 24px; } }
  @media (max-width: 900px) {
    .listing-grid { grid-template-columns: 1fr; }
    .mobile-filter-btn { display: inline-flex; }
    .filters { position: fixed; top: 0; left: 0; bottom: 0; width: 320px; max-width: 88vw; max-height: 100vh; border-radius: 0 22px 22px 0; z-index: 200; transform: translateX(-105%); transition: transform .4s cubic-bezier(.2,.8,.2,1); padding: 26px 22px; }
    .filters.is-open { transform: translateX(0); box-shadow: 0 0 60px rgba(0,0,0,.35); }
    .filters-close { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: var(--light); border: 1px solid var(--border); cursor: pointer; color: var(--dark); font-size: 1rem; }
    .filters-backdrop { position: fixed; inset: 0; background: rgba(21,12,34,.55); backdrop-filter: blur(4px); z-index: 199; opacity: 0; visibility: hidden; transition: opacity .3s, visibility .3s; }
    .filters-backdrop.is-open { opacity: 1; visibility: visible; }
  }
  @media (min-width: 901px) { .filters-close { display: none; } .filters-backdrop { display: none; } }
  @media (max-width: 600px) {
    .page-header { padding: 46px 0 56px; }
    .rooms-grid { grid-template-columns: 1fr; gap: 18px; }
    .content-topbar { flex-direction: column; align-items: stretch; }
    .sort-select { width: 100%; }
    .pagination { gap: 6px; }
    .page-btn { min-width: 38px; height: 38px; font-size: .85rem; padding: 0 10px; }
    .page-btn.page-prev span, .page-btn.page-next span { display: none; }
  }
  @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
</style>
</head>
<body>

<!-- ================= EN-TÊTE PAGE ================= -->
<section class="page-header">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Accueil</a><span>›</span><span>Cuisine</span>
    </div>
    <h1>Nos <em>traiteurs</em> &amp; cuisines d'exception</h1>
    <p>Gastronomie, pâtisserie, buffet, cocktails, cuisine du marché… Trouvez le traiteur qui régalera vos convives.</p>
  </div>
</section>

<!-- ================= LISTING ================= -->
<section class="listing">
  <div class="container">
    <div class="listing-grid">

      <!-- ========== FILTRES ========== -->
      <div class="filters-backdrop" id="filtersBackdrop"></div>
      <aside class="filters" id="filtersPanel" aria-label="Filtres">
        <div class="filters-head">
          <h3>Filtres</h3>
          <div style="display:flex; gap:8px; align-items:center;">
            <button class="filters-reset" type="button" id="resetFilters">Réinitialiser</button>
            <button class="filters-close" type="button" id="closeFilters" aria-label="Fermer">✕</button>
          </div>
        </div>

        <div class="filter-group">
          <div class="filter-group-title">Recherche</div>
          <input type="search" class="search-input" id="searchInput" placeholder="Nom, prestataire, lieu…">
        </div>

        <div class="filter-group">
          <div class="filter-group-title">Catégorie</div>
          <div class="filter-list" data-filter="type">
            <?php if (!$cats): ?>
              <div class="filter-empty">Aucune catégorie pour le moment.</div>
            <?php else: foreach ($cats as $cid => $c): ?>
              <label class="filter-option">
                <input type="checkbox" value="<?= e($cid) ?>">
                <span class="check"></span>
                <span class="label"><?= e($c['nom']) ?></span>
                <span class="count"><?= (int)$c['n'] ?></span>
              </label>
            <?php endforeach; endif; ?>
          </div>
        </div>

        <div class="filter-group">
          <div class="filter-group-title">Convives minimum</div>
          <div class="chip-list" data-filter="guests">
            <button class="chip-filter" type="button" data-value="50">50+</button>
            <button class="chip-filter" type="button" data-value="100">100+</button>
            <button class="chip-filter" type="button" data-value="200">200+</button>
            <button class="chip-filter" type="button" data-value="500">500+</button>
          </div>
        </div>

        <div class="filter-group">
          <div class="filter-group-title">Budget maximum</div>
          <div class="price-range">
            <div class="price-values">
              <span id="priceMinLabel"></span>
              <span id="priceLabel"></span>
            </div>
            <input type="range" class="range-input" id="priceRange"
                   min="<?= $priceMin ?>" max="<?= $priceMax ?>" step="500" value="<?= $priceMax ?>">
          </div>
        </div>
      </aside>

      <!-- ========== CONTENU ========== -->
      <div class="listing-content">
        <div class="content-topbar">
          <div class="results-info"><strong id="roomsCount">0</strong> prestations trouvées</div>
          <div style="display:flex; gap:12px; align-items:center;">
            <button class="mobile-filter-btn" type="button" id="openFilters">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
              Filtres
            </button>
            <select class="sort-select" id="sortSelect">
              <option value="reco">Plus récentes</option>
              <option value="price-asc">Prix croissant</option>
              <option value="price-desc">Prix décroissant</option>
              <option value="guests-desc">Grande capacité</option>
            </select>
          </div>
        </div>

        <div class="rooms-grid" id="roomsGrid"></div>
        <nav class="pagination" id="pagination" aria-label="Pagination des prestations"></nav>

        <div class="empty-state" id="emptyState">
          <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <h3>Aucune prestation ne correspond</h3>
          <p>Essayez d'élargir vos critères ou de réinitialiser les filtres.</p>
          <button class="btn btn-primary" type="button" id="emptyReset">Réinitialiser les filtres</button>
        </div>
      </div>

    </div>
  </div>
</section>

<script>
/* Données issues de la base (prestations validées de type cuisine) */
const ROOMS = <?= json_encode($rooms, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const PRICE_MIN = <?= $priceMin ?>, PRICE_MAX = <?= $priceMax ?>;
const FALLBACK_IMG = 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=800&q=80';

const state = { types: [], guests: null, priceMax: PRICE_MAX, q: '', sort: 'reco', currentPage: 1, perPage: 6 };

const $ = id => document.getElementById(id);
const roomsGrid = $('roomsGrid'), roomsCount = $('roomsCount'), emptyState = $('emptyState'),
      priceRange = $('priceRange'), priceLabel = $('priceLabel'), sortSelect = $('sortSelect'),
      filtersPanel = $('filtersPanel'), filtersBackdrop = $('filtersBackdrop'), paginationEl = $('pagination');

function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
function formatPrice(v) { return new Intl.NumberFormat('fr-FR').format(v) + ' FCFA'; }

/* ---------- Filtrage + tri ---------- */
function getFilteredRooms() {
  let list = ROOMS.slice();
  if (state.types.length) list = list.filter(r => state.types.includes(r.catId));
  if (state.guests) list = list.filter(r => r.guests >= state.guests);
  list = list.filter(r => r.price <= state.priceMax);
  if (state.q) {
    const q = state.q.toLowerCase();
    list = list.filter(r => (r.name + ' ' + r.provider + ' ' + r.catLabel + ' ' + r.addr).toLowerCase().includes(q));
  }
  switch (state.sort) {
    case 'price-asc':   list.sort((a, b) => a.price - b.price); break;
    case 'price-desc':  list.sort((a, b) => b.price - a.price); break;
    case 'guests-desc': list.sort((a, b) => b.guests - a.guests); break;
    default: break; /* ordre SQL : plus récentes d'abord */
  }
  return list;
}

/* ---------- Carte ---------- */
function createRoomCard(r, i) {
  const card = document.createElement('article');
  card.className = 'room-card';
  card.style.animationDelay = (i * 0.04) + 's';
  const url = 'detail_prestation.php?id=' + r.id;
  const logo = r.logo
    ? '<img src="' + esc(r.logo) + '" alt="" onerror="this.style.display=\'none\'">'
    : '<span class="ph">' + esc((r.provider || '?').charAt(0).toUpperCase()) + '</span>';
  card.innerHTML =
    '<a class="room-media" href="' + url + '">' +
      '<img src="' + esc(r.img || FALLBACK_IMG) + '" alt="' + esc(r.name) + '" loading="lazy" onerror="this.onerror=null;this.src=\'' + FALLBACK_IMG + '\'">' +
      '<span class="room-badge">🍽️ ' + esc(r.catLabel) + '</span>' +
      '<span class="room-price-badge">' + formatPrice(r.price) + '</span>' +
    '</a>' +
    '<div class="room-body">' +
      '<span class="room-cat">' + esc(r.catLabel) + '</span>' +
      '<h3 class="room-title"><a href="' + url + '">' + esc(r.name) + '</a></h3>' +
      (r.addr ? '<div class="room-location"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>' + esc(r.addr) + '</div>' : '') +
      '<div class="room-provider">' + logo + '<span>' + esc(r.provider) + '</span></div>' +
      '<p class="room-desc">' + esc(r.desc) + '</p>' +
      '<div class="room-meta">' +
        '<div><strong>' + r.guests + '</strong><span>Convives</span></div>' +
        '<div><strong>' + formatPrice(r.price) + '</strong><span>Tarif</span></div>' +
      '</div>' +
      '<div class="room-cta">' +
        '<a class="btn btn-primary" href="' + url + '#contact">Demander un devis</a>' +
        '<a class="btn btn-outline" href="' + url + '">Détails</a>' +
      '</div>' +
    '</div>';
  return card;
}

/* ---------- Pagination ---------- */
function buildPageList(current, total) {
  const pages = [], delta = 1;
  if (total <= 7) { for (let i = 1; i <= total; i++) pages.push(i); return pages; }
  pages.push(1);
  if (current - delta > 2) pages.push('…');
  for (let i = Math.max(2, current - delta); i <= Math.min(total - 1, current + delta); i++) pages.push(i);
  if (current + delta < total - 1) pages.push('…');
  pages.push(total);
  return pages;
}
function renderPagination(totalPages) {
  paginationEl.innerHTML = '';
  if (totalPages <= 1) return;
  const cur = state.currentPage;
  const mk = (cls, html, disabled, fn) => { const b = document.createElement('button'); b.type = 'button'; b.className = cls; b.innerHTML = html; b.disabled = !!disabled; if (fn) b.addEventListener('click', fn); return b; };
  paginationEl.appendChild(mk('page-btn page-prev', '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg><span>Précédent</span>', cur === 1, () => goToPage(cur - 1)));
  buildPageList(cur, totalPages).forEach(p => {
    if (p === '…') { const s = document.createElement('span'); s.className = 'page-ellipsis'; s.textContent = '…'; paginationEl.appendChild(s); return; }
    const b = mk('page-btn' + (p === cur ? ' is-active' : ''), String(p), false, p === cur ? null : () => goToPage(p));
    b.setAttribute('aria-label', 'Aller à la page ' + p);
    if (p === cur) b.setAttribute('aria-current', 'page');
    paginationEl.appendChild(b);
  });
  paginationEl.appendChild(mk('page-btn page-next', '<span>Suivant</span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>', cur === totalPages, () => goToPage(cur + 1)));
}
function goToPage(p) {
  const totalPages = Math.max(1, Math.ceil(getFilteredRooms().length / state.perPage));
  if (p < 1 || p > totalPages) return;
  state.currentPage = p; render();
  window.scrollTo({ top: document.querySelector('.listing').getBoundingClientRect().top + window.pageYOffset - 100, behavior: 'smooth' });
}

/* ---------- Rendu ---------- */
function render() {
  const list = getFilteredRooms(), total = list.length;
  const totalPages = Math.max(1, Math.ceil(total / state.perPage));
  if (state.currentPage > totalPages) state.currentPage = totalPages;
  roomsCount.textContent = total;
  roomsGrid.innerHTML = '';
  if (!total) { emptyState.classList.add('is-visible'); paginationEl.innerHTML = ''; return; }
  emptyState.classList.remove('is-visible');
  const start = (state.currentPage - 1) * state.perPage;
  list.slice(start, start + state.perPage).forEach((r, i) => roomsGrid.appendChild(createRoomCard(r, i)));
  renderPagination(totalPages);
}

/* ---------- Écouteurs ---------- */
document.querySelectorAll('[data-filter="type"] input').forEach(input => {
  input.addEventListener('change', () => {
    if (input.checked) state.types.push(input.value); else state.types = state.types.filter(t => t !== input.value);
    state.currentPage = 1; render();
  });
});
document.querySelectorAll('[data-filter="guests"] .chip-filter').forEach(btn => {
  btn.addEventListener('click', () => {
    const was = btn.classList.contains('is-active');
    document.querySelectorAll('[data-filter="guests"] .chip-filter').forEach(b => b.classList.remove('is-active'));
    if (was) state.guests = null; else { btn.classList.add('is-active'); state.guests = parseInt(btn.dataset.value, 10); }
    state.currentPage = 1; render();
  });
});
function updatePriceUI() {
  const min = parseInt(priceRange.min, 10), max = parseInt(priceRange.max, 10), val = parseInt(priceRange.value, 10);
  priceRange.style.setProperty('--p', ((val - min) / (max - min)) * 100 + '%');
  $('priceMinLabel').textContent = formatPrice(min);
  priceLabel.textContent = formatPrice(val);
}
priceRange.addEventListener('input', () => { state.priceMax = parseInt(priceRange.value, 10); state.currentPage = 1; updatePriceUI(); render(); });
$('searchInput').addEventListener('input', function () { state.q = this.value.trim(); state.currentPage = 1; render(); });
sortSelect.addEventListener('change', () => { state.sort = sortSelect.value; state.currentPage = 1; render(); });

function resetAll() {
  Object.assign(state, { types: [], guests: null, priceMax: PRICE_MAX, q: '', sort: 'reco', currentPage: 1 });
  document.querySelectorAll('[data-filter="type"] input').forEach(i => i.checked = false);
  document.querySelectorAll('.chip-filter').forEach(b => b.classList.remove('is-active'));
  $('searchInput').value = ''; priceRange.value = PRICE_MAX; sortSelect.value = 'reco';
  updatePriceUI(); render();
}
$('resetFilters').addEventListener('click', resetAll);
$('emptyReset').addEventListener('click', resetAll);

/* ---------- Tiroir filtres mobile ---------- */
function openFilters()  { filtersPanel.classList.add('is-open'); filtersBackdrop.classList.add('is-open'); document.body.style.overflow = 'hidden'; }
function closeFilters() { filtersPanel.classList.remove('is-open'); filtersBackdrop.classList.remove('is-open'); document.body.style.overflow = ''; }
$('openFilters').addEventListener('click', openFilters);
$('closeFilters').addEventListener('click', closeFilters);
filtersBackdrop.addEventListener('click', closeFilters);
document.addEventListener('keydown', e => { if (e.key === 'Escape' && filtersPanel.classList.contains('is-open')) closeFilters(); });

updatePriceUI();
render();
</script>

<?php require('footer.php');?>
</body>
</html>