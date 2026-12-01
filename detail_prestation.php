<?php
/* ============================================================
   detail_prestation.php?id=XX — Détail public d'une prestation
   Tables : prestation, prestation_image, categorie, prestataire
   ============================================================ */
require_once __DIR__ . '/include/connect.php';   // fournit $inscrit (PDO)

/* Dossier (depuis la racine) des uploads du tableau de bord prestataire */
if (!defined('PRESTA_DIR')) define('PRESTA_DIR', 'prestation/');

if (!function_exists('e')) { function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }
function media($rel) { return $rel ? PRESTA_DIR . ltrim($rel, '/') : ''; }
function fcfa($n) { return number_format((float)$n, 0, ',', ' ') . ' FCFA'; }
function adresse_courte($a) { return implode(', ', array_slice(array_map('trim', explode(',', (string)$a)), 0, 2)); }

$TYPES = ['salle' => 'Salle', 'cuisine' => 'Cuisine'];
$id = (int)($_GET['id'] ?? 0);

$p = null;
if ($id > 0) {
  $s = $inscrit->prepare(
    "SELECT p.id, p.prestataire_id, p.nom, p.type, p.categorie_id, p.prix, p.effectif, p.description,
            p.image_principale, p.adresse, p.latitude, p.longitude,
            c.nom AS cat_nom,
            pr.nom_public, pr.logo_path, pr.localisation, pr.telephone, pr.description AS pr_description
       FROM prestation p
       JOIN prestataire pr ON pr.id = p.prestataire_id
       LEFT JOIN categorie c ON c.id = p.categorie_id
      WHERE p.id = ? AND p.statut = 'valide' AND pr.statut = 'valide'
      LIMIT 1");
  $s->execute([$id]);
  $p = $s->fetch(PDO::FETCH_ASSOC);
}

if (!$p) {
  http_response_code(404);
  $page_404 = true;
} else {
  $page_404 = false;
  $s = $inscrit->prepare("SELECT image_path FROM prestation_image WHERE prestation_id = ? ORDER BY ordre, id");
  $s->execute([$p['id']]);
  $images = array_values(array_filter(array_merge([media($p['image_principale'])], array_map('media', $s->fetchAll(PDO::FETCH_COLUMN)))));

  /* prestations proposées : même prestataire d'abord, puis même catégorie */
  $s = $inscrit->prepare(
    "SELECT p2.id, p2.nom, p2.prix, p2.effectif, p2.image_principale, p2.adresse, c2.nom AS cat_nom
       FROM prestation p2
       JOIN prestataire pr2 ON pr2.id = p2.prestataire_id
       LEFT JOIN categorie c2 ON c2.id = p2.categorie_id
      WHERE p2.id <> ? AND p2.type = ? AND p2.statut = 'valide' AND pr2.statut = 'valide'
      ORDER BY (p2.prestataire_id = ?) DESC, (p2.categorie_id <=> ?) DESC, p2.created_at DESC
      LIMIT 3");
  $s->execute([$p['id'], $p['type'], $p['prestataire_id'], $p['categorie_id']]);
  $autres = $s->fetchAll(PDO::FETCH_ASSOC);

  $tel = trim((string)$p['telephone']);
  $wa  = preg_replace('/\D+/', '', $tel);
  if ($wa !== '' && strpos($wa, '229') !== 0) $wa = '229' . $wa;   // indicatif Bénin par défaut
  $hasMap = $p['latitude'] !== null && $p['longitude'] !== null;
  $listPage = $p['type'] === 'cuisine' ? 'cuisine.php' : 'salle.php';
}
?>
<?php require('header.php');?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_404 ? 'Prestation introuvable' : e($p['nom']) . ' — Cérémonia' ?></title>
<?php if (!$page_404 && $hasMap): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php endif; ?>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --gold: #C9A227; --gold-dark: #A8873A; --gold-deep: #8A6F26; --gold-light: #E8D48B; --champagne: #F5EDD8;
    --dark: #2A1B3D; --dark-2: #3E2A5A; --gray: #6B7280; --light: #FBF8F1; --border: #E8E1D0;
    --shadow: 0 8px 24px rgba(42,27,61,0.08); --shadow-lg: 0 16px 40px rgba(42,27,61,0.12);
    --gold-shadow: 0 6px 20px rgba(201,162,39,0.35);
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif; --nav-h: 72px;
  }
  body { font-family: var(--font); color: var(--dark); background: var(--light); line-height: 1.6; -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  img { max-width: 100%; display: block; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }
  .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 22px; border-radius: 10px; font-weight: 700; font-size: .95rem; cursor: pointer; border: none; transition: all .25s ease; font-family: inherit; }
  .btn-primary { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-primary:hover { background: var(--dark); color: var(--gold); transform: translateY(-2px); }
  .btn-outline { background: #fff; color: var(--dark); border: 1px solid var(--border); }
  .btn-outline:hover { border-color: var(--gold); color: var(--gold-deep); background: rgba(201,162,39,.08); }
  .btn-wa { background: #25D366; color: #fff; }
  .btn-wa:hover { background: #1ebe5b; transform: translateY(-2px); }

  .topbar { background: linear-gradient(135deg, var(--dark), var(--dark-2)); color: #fff; padding: 22px 0; position: relative; }
  .topbar::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold)); }
  .breadcrumb { font-size: .85rem; display: flex; gap: 8px; flex-wrap: wrap; opacity: .9; }
  .breadcrumb a:hover { color: var(--gold-light); }

  .detail { padding: 34px 0 80px; }
  .detail-grid { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 32px; align-items: start; }

  /* Galerie */
  .gallery { background: #fff; border: 1px solid var(--border); border-radius: 18px; overflow: hidden; box-shadow: var(--shadow); }
  .g-main { position: relative; aspect-ratio: 16 / 10; background: var(--dark); }
  .g-main img { width: 100%; height: 100%; object-fit: cover; }
  .g-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 42px; height: 42px; border-radius: 50%; border: none; background: rgba(255,255,255,.92); font-size: 1.1rem; cursor: pointer; box-shadow: var(--shadow); transition: all .2s; }
  .g-nav:hover { background: var(--gold); }
  .g-prev { left: 14px; } .g-next { right: 14px; }
  .g-count { position: absolute; right: 14px; bottom: 14px; background: rgba(42,27,61,.78); color: #fff; font-size: .76rem; font-weight: 700; padding: 4px 11px; border-radius: 999px; }
  .g-thumbs { display: flex; gap: 10px; padding: 12px; overflow-x: auto; }
  .g-thumb { flex: 0 0 84px; height: 64px; border-radius: 10px; overflow: hidden; border: 2px solid transparent; cursor: pointer; opacity: .7; transition: all .2s; padding: 0; background: none; }
  .g-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .g-thumb.on, .g-thumb:hover { opacity: 1; border-color: var(--gold); }

  .block { background: #fff; border: 1px solid var(--border); border-radius: 18px; padding: 26px; margin-top: 24px; box-shadow: var(--shadow); }
  .block h2 { font-size: 1.15rem; font-weight: 800; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
  .block h2::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--gold); box-shadow: 0 0 0 4px rgba(201,162,39,.2); }
  .desc { color: #4B5563; white-space: pre-line; }
  #dMap { height: 320px; border-radius: 12px; border: 1px solid var(--border); z-index: 0; isolation: isolate; }
  .addr { margin-top: 10px; font-size: .9rem; color: var(--gray); }
  .addr a { color: var(--gold-deep); font-weight: 700; }
  .addr a:hover { text-decoration: underline; }

  /* Panneau droit */
  .side { position: sticky; top: calc(var(--nav-h) + 16px); display: grid; gap: 18px; }
  .card { background: #fff; border: 1px solid var(--border); border-radius: 18px; padding: 24px; box-shadow: var(--shadow); }
  .tag { display: inline-block; padding: 5px 12px; border-radius: 999px; background: var(--champagne); border: 1px solid var(--gold-light); color: var(--gold-deep); font-size: .72rem; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; }
  .card h1 { font-size: 1.5rem; font-weight: 800; letter-spacing: -.4px; line-height: 1.25; margin: 12px 0 8px; }
  .loc { font-size: .9rem; color: var(--gray); }
  .price { font-size: 1.9rem; font-weight: 800; color: var(--dark); margin: 16px 0 4px; }
  .facts { display: flex; gap: 22px; padding: 14px 0; margin: 12px 0 16px; border-top: 1px dashed var(--border); border-bottom: 1px dashed var(--border); }
  .facts div { display: flex; flex-direction: column; }
  .facts strong { font-size: 1.05rem; font-weight: 800; }
  .facts span { font-size: .7rem; color: var(--gray); text-transform: uppercase; letter-spacing: .5px; }
  .actions { display: grid; gap: 10px; }
  .hint { font-size: .78rem; color: var(--gray); margin-top: 10px; text-align: center; }

  .prov { display: flex; gap: 14px; align-items: center; }
  .prov img, .prov .ph { width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid var(--gold-light); flex-shrink: 0; }
  .prov .ph { display: grid; place-items: center; background: var(--champagne); color: var(--gold-deep); font-weight: 800; font-size: 1.2rem; }
  .prov strong { display: block; font-size: 1.02rem; }
  .prov small { color: var(--gray); }
  .prov-desc { margin-top: 12px; font-size: .88rem; color: #4B5563; }

  /* Autres prestations */
  .more-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 18px; }
  .mini { background: #fff; border: 1px solid var(--border); border-radius: 14px; overflow: hidden; transition: all .3s ease; display: flex; flex-direction: column; }
  .mini:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .mini .im { aspect-ratio: 4 / 3; background: var(--dark); overflow: hidden; }
  .mini .im img { width: 100%; height: 100%; object-fit: cover; }
  .mini .tx { padding: 14px 16px 16px; display: grid; gap: 4px; }
  .mini .tx b { font-size: 1rem; }
  .mini .tx small { color: var(--gray); }
  .mini .tx .pr { color: var(--gold-deep); font-weight: 800; }
  .more-title { font-size: 1.25rem; font-weight: 800; margin: 44px 0 16px; }

  .notfound { text-align: center; padding: 110px 20px; }
  .notfound h1 { font-size: 1.6rem; margin-bottom: 10px; }
  .notfound p { color: var(--gray); margin-bottom: 22px; }

  @media (max-width: 960px) {
    .detail-grid { grid-template-columns: 1fr; }
    .side { position: static; }
  }
  @media (max-width: 560px) { .block, .card { padding: 20px; } .g-thumb { flex-basis: 70px; height: 54px; } }
</style>
</head>
<body>

<?php if ($page_404): ?>
  <div class="container notfound">
    <h1>Prestation introuvable</h1>
    <p>Cette prestation n'existe pas ou n'est plus disponible.</p>
    <a class="btn btn-primary" href="cuisine.php">Voir les prestations</a>
  </div>
<?php else: ?>

<section class="topbar">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Accueil</a><span>›</span>
      <a href="<?= e($listPage) ?>"><?= e($TYPES[$p['type']] ?? 'Prestations') ?></a><span>›</span>
      <span><?= e($p['nom']) ?></span>
    </div>
  </div>
</section>

<section class="detail">
  <div class="container">
    <div class="detail-grid">

      <!-- ========== COLONNE GAUCHE ========== -->
      <div>
        <div class="gallery">
          <div class="g-main">
            <img id="gMain" src="<?= e($images[0] ?? '') ?>" alt="<?= e($p['nom']) ?>"
                 onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1200&q=80'">
            <?php if (count($images) > 1): ?>
              <button class="g-nav g-prev" type="button" id="gPrev" aria-label="Précédente">‹</button>
              <button class="g-nav g-next" type="button" id="gNext" aria-label="Suivante">›</button>
              <span class="g-count" id="gCount">1 / <?= count($images) ?></span>
            <?php endif; ?>
          </div>
          <?php if (count($images) > 1): ?>
            <div class="g-thumbs" id="gThumbs">
              <?php foreach ($images as $i => $src): ?>
                <button type="button" class="g-thumb<?= $i === 0 ? ' on' : '' ?>" data-i="<?= $i ?>"><img src="<?= e($src) ?>" alt="" loading="lazy"></button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="block">
          <h2>Description</h2>
          <p class="desc"><?= e($p['description']) ?></p>
        </div>

        <?php if ($hasMap || $p['adresse']): ?>
        <div class="block">
          <h2>Localisation</h2>
          <?php if ($hasMap): ?><div id="dMap"></div><?php endif; ?>
          <p class="addr">📍 <?= e($p['adresse']) ?>
            <?php if ($hasMap): ?> — <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$p['latitude'] ?>&mlon=<?= (float)$p['longitude'] ?>#map=17/<?= (float)$p['latitude'] ?>/<?= (float)$p['longitude'] ?>">Ouvrir la carte</a><?php endif; ?>
          </p>
        </div>
        <?php endif; ?>
      </div>

      <!-- ========== COLONNE DROITE ========== -->
      <aside class="side" id="contact">
        <div class="card">
          <span class="tag"><?= e($TYPES[$p['type']] ?? '') ?><?= $p['cat_nom'] ? ' · ' . e($p['cat_nom']) : '' ?></span>
          <h1><?= e($p['nom']) ?></h1>
          <?php if ($p['adresse']): ?><div class="loc">📍 <?= e(adresse_courte($p['adresse'])) ?></div><?php endif; ?>
          <div class="price"><?= e(fcfa($p['prix'])) ?></div>
          <div class="facts">
            <div><strong><?= (int)$p['effectif'] ?></strong><span><?= $p['type'] === 'salle' ? 'Capacité' : 'Convives' ?></span></div>
            <?php if ($p['cat_nom']): ?><div><strong><?= e($p['cat_nom']) ?></strong><span>Catégorie</span></div><?php endif; ?>
          </div>
          <div class="actions">
            <?php if ($tel !== ''): ?>
              <a class="btn btn-primary" href="reservation.php?id=<?php echo $id?>">Faire la réservation</a>
             
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= e($listPage) ?>">← Retour aux résultats</a>
          </div>
          <p class="hint">Mentionnez Cérémonia lors de votre prise de contact.</p>
        </div>

        <div class="card">
          <div class="prov">
            <?php if ($p['logo_path']): ?>
              <img src="<?= e(media($p['logo_path'])) ?>" alt="" onerror="this.style.display='none'">
            <?php else: ?>
              <span class="ph"><?= e(mb_strtoupper(mb_substr($p['nom_public'], 0, 1))) ?></span>
            <?php endif; ?>
            <div>
              <strong><?= e($p['nom_public']) ?></strong>
              <?php if ($p['localisation']): ?><small>📍 <?= e($p['localisation']) ?></small><?php endif; ?>
            </div>
          </div>
          <?php if ($p['pr_description']): ?><p class="prov-desc"><?= e(mb_strimwidth($p['pr_description'], 0, 220, '…', 'UTF-8')) ?></p><?php endif; ?>
        </div>
      </aside>
    </div>

    <?php if ($autres): ?>
      <h2 class="more-title">Vous aimerez aussi</h2>
      <div class="more-grid">
        <?php foreach ($autres as $a): ?>
          <a class="mini" href="detail_prestation.php?id=<?= (int)$a['id'] ?>">
            <div class="im"><img src="<?= e(media($a['image_principale'])) ?>" alt="<?= e($a['nom']) ?>" loading="lazy"
                 onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=600&q=80'"></div>
            <div class="tx">
              <small><?= e($a['cat_nom'] ?: ($TYPES[$p['type']] ?? '')) ?></small>
              <b><?= e($a['nom']) ?></b>
              <small>👥 <?= (int)$a['effectif'] ?> · <?= e(adresse_courte($a['adresse'])) ?></small>
              <span class="pr"><?= e(fcfa($a['prix'])) ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($hasMap): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<script>
(function () {
  var imgs = <?= json_encode($images, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var cur = 0, main = document.getElementById('gMain');
  function show(i) {
    cur = (i + imgs.length) % imgs.length;
    main.src = imgs[cur];
    var c = document.getElementById('gCount'); if (c) c.textContent = (cur + 1) + ' / ' + imgs.length;
    document.querySelectorAll('.g-thumb').forEach(function (t) { t.classList.toggle('on', parseInt(t.dataset.i, 10) === cur); });
  }
  var pv = document.getElementById('gPrev'), nx = document.getElementById('gNext');
  if (pv) pv.addEventListener('click', function () { show(cur - 1); });
  if (nx) nx.addEventListener('click', function () { show(cur + 1); });
  var th = document.getElementById('gThumbs');
  if (th) th.addEventListener('click', function (e) { var b = e.target.closest('.g-thumb'); if (b) show(parseInt(b.dataset.i, 10)); });

  <?php if ($hasMap): ?>
  var lat = <?= (float)$p['latitude'] ?>, lng = <?= (float)$p['longitude'] ?>;
  var m = L.map('dMap').setView([lat, lng], 15);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(m);
  L.marker([lat, lng]).addTo(m);
  <?php endif; ?>
})();
</script>
<?php endif; ?>

<?php require('footer.php');?>
</body>
</html>