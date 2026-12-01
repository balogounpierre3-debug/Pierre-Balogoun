<?php
/* ============================================================
   admin/categories.php — Gestion des catégories (admin)
   Version dynamique — utilise $inscrit fourni par header.php
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['admin_id'])) {
    header('Location: connexion.php');
    exit;
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!function_exists('e')) {
    function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

$page_title = 'Catégories';
$load_chart = true;

require __DIR__ . '/header.php';

if (!isset($inscrit) || !($inscrit instanceof PDO)) {
    echo '<div class="card"><div class="card-body"><p><strong>Erreur :</strong> connexion BDD ($inscrit) indisponible.</p></div></div>';
    require __DIR__ . '/footer.php';
    exit;
}

/* ============================================================
   Helpers de présentation (icône + couleur par nom / type)
   ============================================================ */
function cat_icone(string $nom, string $type): string {
    $n = mb_strtolower($nom, 'UTF-8');
    $map = [
        'mariage'     => '💍', 'dot'          => '🎁', 'anniversaire'=> '🎂',
        'bapteme'     => '🕊️', 'baptême'     => '🕊️', 'liberation'  => '🕊️',
        'libération'  => '🕊️', 'traiteur'     => '🍽️', 'cuisine'     => '🍲',
        'buffet'      => '🥘', 'cocktail'     => '🥂', 'boisson'     => '🍹',
        'salle'       => '🏛️', 'reception'    => '🏛️', 'réception'   => '🏛️',
        'jardin'      => '🌳', 'terrasse'     => '🌿', 'plage'       => '🏖️',
        'hotel'       => '🏨', 'hôtel'        => '🏨',
    ];
    foreach ($map as $k => $v) {
        if (mb_strpos($n, $k) !== false) return $v;
    }
    return $type === 'cuisine' ? '🍽️' : '🏛️';
}

function cat_couleur(int $id, string $type): string {
    // Palette déterministe : même id → même couleur
    $palette = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A', '#E8D48B', '#B45309', '#7C3AED', '#0EA5E9'];
    if ($type === 'cuisine') {
        $palette = ['#C9A227', '#B45309', '#DB2777', '#8A6F26', '#E8D48B'];
    } else {
        $palette = ['#2A1B3D', '#3E2A5A', '#0EA5E9', '#7C3AED', '#059669'];
    }
    return $palette[$id % count($palette)];
}

function cat_slug(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = preg_replace('~[^\p{L}\p{N}]+~u', '-', $s);
    return trim($s, '-');
}

function human_date_fr(string $dt): string {
    $mois = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
             'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $ts = strtotime($dt);
    return $ts ? $mois[(int)date('n', $ts)] . ' ' . date('Y', $ts) : '—';
}

/* ============================================================
   1) Statistiques
   ============================================================ */
$nb_categories    = (int)$inscrit->query("SELECT COUNT(*) FROM categorie")->fetchColumn();
$nb_types         = (int)$inscrit->query("SELECT COUNT(DISTINCT type) FROM categorie")->fetchColumn();
$nb_prestataires_class = (int)$inscrit->query(
    "SELECT COUNT(DISTINCT prestataire_id) FROM categorie"
)->fetchColumn();
$nb_prestataires_total = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire")->fetchColumn();
$nb_non_classes   = max(0, $nb_prestataires_total - $nb_prestataires_class);

$categories_ce_mois = (int)$inscrit->query(
    "SELECT COUNT(*) FROM categorie
     WHERE YEAR(created_at)=YEAR(NOW()) AND MONTH(created_at)=MONTH(NOW())"
)->fetchColumn();

$stats = [
  ['label' => 'Catégories',           'valeur' => number_format($nb_categories, 0, ',', ' '),
   'tendance' => ($categories_ce_mois > 0 ? '+' : '') . $categories_ce_mois . ' ce mois', 'icone' => '🗂️'],
  ['label' => 'Types distincts',      'valeur' => (string)$nb_types,
   'tendance' => 'salle / cuisine', 'icone' => '📁'],
  ['label' => 'Prestataires classés', 'valeur' => number_format($nb_prestataires_class, 0, ',', ' '),
   'tendance' => 'sur ' . $nb_prestataires_total, 'icone' => '🎭'],
  ['label' => 'Non classés',          'valeur' => number_format($nb_non_classes, 0, ',', ' '),
   'tendance' => $nb_non_classes === 0 ? '✅ à jour' : 'à traiter', 'icone' => $nb_non_classes === 0 ? '✅' : '⚠️'],
];

/* ============================================================
   2) Évolution sur 6 mois (catégories créées + prestataires cumulés)
   ============================================================ */
$mois_fr_court = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];

$stmt = $inscrit->prepare(
    "SELECT YEAR(created_at) y, MONTH(created_at) m, COUNT(*) n
     FROM categorie
     WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY y, m"
);
$stmt->execute();
$mapCat = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $mapCat[$row['y'] . '-' . $row['m']] = (int)$row['n'];
}

// Prestataires cumulés à la fin de chaque mois
$labels = []; $serie_cat = []; $serie_presta_cum = [];
for ($i = 5; $i >= 0; $i--) {
    $ts   = strtotime("first day of -$i month");
    $y    = (int)date('Y', $ts);
    $m    = (int)date('n', $ts);
    $key  = "$y-$m";
    $fin  = date('Y-m-t 23:59:59', $ts);

    $stmt2 = $inscrit->prepare("SELECT COUNT(*) FROM prestataire WHERE created_at <= ?");
    $stmt2->execute([$fin]);
    $cumul = (int)$stmt2->fetchColumn();

    $labels[]           = $mois_fr_court[$m] . '.';
    $serie_cat[]        = $mapCat[$key] ?? 0;
    $serie_presta_cum[] = $cumul;
}

$evolution = [
  'labels'       => $labels,
  'prestataires' => $serie_presta_cum,
  'categories'   => $serie_cat,
];

/* ============================================================
   3) Liste des catégories + agrégats
   ============================================================ */
$rows = $inscrit->query(
    "SELECT c.id, c.prestataire_id, c.nom, c.type, c.description, c.created_at,
            p.nom_public, p.prenom AS p_prenom, p.nom AS p_nom, p.statut AS presta_statut,
            (SELECT COUNT(*) FROM prestation pr
             WHERE pr.prestataire_id = c.prestataire_id AND pr.type = c.type) AS nb_prestations,
            (SELECT COUNT(*) FROM reservation r
             WHERE r.prestataire_id = c.prestataire_id) AS nb_reservations
     FROM categorie c
     LEFT JOIN prestataire p ON p.id = c.prestataire_id
     ORDER BY c.created_at DESC, c.id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

/* Détermination des "vedettes" : 3 catégories les plus peuplées */
$par_id_nb = [];
foreach ($rows as $r) { $par_id_nb[$r['id']] = (int)$r['nb_prestations']; }
arsort($par_id_nb);
$vedette_ids = array_slice(array_keys($par_id_nb), 0, 3, true);

$categories = [];
foreach ($rows as $r) {
    // Statut dérivé du prestataire propriétaire (catégorie sans prestataire valide = inactive)
    $statut = ($r['presta_statut'] === 'valide') ? 'active' : 'inactive';

    $owner = trim(($r['nom_public'] ?? '') ?: (($r['p_prenom'] ?? '') . ' ' . ($r['p_nom'] ?? '')));
    if ($owner === '') $owner = 'Prestataire #' . $r['prestataire_id'];

    $categories[] = [
        'id'          => (int)$r['id'],
        'nom'         => $r['nom'],
        'slug'        => cat_slug($r['nom']),
        'icone'       => cat_icone($r['nom'], $r['type']),
        'description' => $r['description'] ?: ('Catégorie ' . $r['type'] . ' de ' . $owner),
        'couleur'     => cat_couleur((int)$r['id'], $r['type']),
        'type'        => $r['type'],
        'prestataires'=> 1, // une catégorie appartient à 1 prestataire
        'sous_cat'    => (int)$r['nb_prestations'], // on réutilise la colonne : nb de prestations liées
        'reservations'=> (int)$r['nb_reservations'],
        'statut'      => $statut,
        'vedette'     => in_array((int)$r['id'], $vedette_ids, true),
        'cree'        => human_date_fr($r['created_at']),
        'proprietaire'=> $owner,
        'presta_id'   => (int)$r['prestataire_id'],
    ];
}

/* Compteurs pour les filtres */
$counts = ['tous' => count($categories), 'active' => 0, 'inactive' => 0, 'vedette' => 0];
foreach ($categories as $c) {
    if (isset($counts[$c['statut']])) $counts[$c['statut']]++;
    if ($c['vedette']) $counts['vedette']++;
}

$filtres = [
  'tous'     => 'Toutes',
  'active'   => 'Actives',
  'inactive' => 'Inactives',
  'vedette'  => 'En vedette',
];

$total_prestataires = array_sum(array_column($categories, 'prestataires'));
$total_reservations = array_sum(array_column($categories, 'reservations'));

/* ============================================================
   4) Alertes
   ============================================================ */
$alertes = [];

$cats_sans_prestation = (int)$inscrit->query(
    "SELECT COUNT(*) FROM categorie c
     WHERE NOT EXISTS (
       SELECT 1 FROM prestation p
       WHERE p.prestataire_id = c.prestataire_id AND p.type = c.type
     )"
)->fetchColumn();
if ($cats_sans_prestation > 0) {
    $alertes[] = ['icone'=>'📁','titre'=>$cats_sans_prestation.' catégorie(s) sans prestation',
                  'desc'=>'Ces catégories ne sont liées à aucune prestation active.',
                  'lien'=>'#','ton'=>'warn'];
}
if ($nb_non_classes > 0) {
    $alertes[] = ['icone'=>'⚠️','titre'=>$nb_non_classes.' prestataire(s) sans catégorie',
                  'desc'=>'Ils ne peuvent pas être filtrés dans le catalogue.',
                  'lien'=>'prestataires.php','ton'=>'warn'];
} else {
    $alertes[] = ['icone'=>'✅','titre'=>'Tous les prestataires sont classés',
                  'desc'=>'Aucun prestataire orphelin détecté.',
                  'lien'=>'#','ton'=>'ok'];
}
if ($nb_categories === 0) {
    $alertes[] = ['icone'=>'🗂️','titre'=>'Aucune catégorie en BDD',
                  'desc'=>'Créez-en une pour démarrer le catalogue.',
                  'lien'=>'#','ton'=>'warn'];
}
?>

    <div class="page-title">
      <h1>Catégories</h1>
      <div class="crumbs">Administration › <b>Catégories</b></div>
    </div>

    <!-- Statistiques -->
    <section class="stats">
      <?php foreach ($stats as $s): ?>
      <div class="card stat">
        <div><strong><?= e($s['valeur']) ?></strong><span><?= e($s['label']) ?></span><em>▲ <?= e($s['tendance']) ?></em></div>
        <div class="s-ico"><?= $s['icone'] ?></div>
      </div>
      <?php endforeach; ?>
    </section>

    <!-- Graphique + Ajout rapide -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution du catalogue</h3>
          <div class="legend">
            <span><i style="background:#C9A227"></i>Prestataires (cumul)</span>
            <span><i style="background:#2A1B3D"></i>Catégories créées / mois</span>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="catEvoChart" role="img" aria-label="Évolution des catégories et prestataires"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head"><h3>➕ Ajouter une catégorie</h3></div>
        <div class="card-body">
          <form class="quick-add" id="catAddForm" onsubmit="event.preventDefault(); catQuickAdd(this);">
            <div class="field">
              <label for="catNom">Nom de la catégorie</label>
              <input type="text" id="catNom" placeholder="Ex : Voitures de collection" required maxlength="80">
            </div>
            <div class="field-2">
              <div class="field">
                <label for="catType">Type</label>
                <select id="catType" required style="height:40px;padding:0 12px;border-radius:10px;border:1px solid var(--border);background:var(--light);font-family:inherit;font-size:.9rem;">
                  <option value="salle">Salle</option>
                  <option value="cuisine">Cuisine</option>
                </select>
              </div>
              <div class="field">
                <label for="catPrestataire">Prestataire</label>
                <select id="catPrestataire" required style="height:40px;padding:0 12px;border-radius:10px;border:1px solid var(--border);background:var(--light);font-family:inherit;font-size:.9rem;">
                  <?php
                    $prestas = $inscrit->query(
                      "SELECT id, COALESCE(NULLIF(nom_public,''), CONCAT(COALESCE(prenom,''),' ',COALESCE(nom,''))) AS nom
                       FROM prestataire WHERE statut IN ('valide','en_attente') ORDER BY nom"
                    )->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($prestas as $p):
                  ?>
                    <option value="<?= (int)$p['id'] ?>"><?= e(trim($p['nom'])) ?> (#<?= (int)$p['id'] ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="field">
              <label for="catDesc">Description courte</label>
              <input type="text" id="catDesc" placeholder="Décrivez cette catégorie…" maxlength="255">
            </div>
            <button type="submit" class="btn-gold" style="width:100%;">Créer la catégorie</button>
          </form>
        </div>
      </div>
    </section>

    <!-- Liste des catégories + Répartition -->
    <section class="row-3">
      <div class="card" style="grid-column: span 2;">
        <div class="card-head">
          <h3>Toutes les catégories</h3>
          <div class="filters-mini" id="catFilters">
            <?php foreach ($filtres as $key => $label): ?>
              <button type="button" class="chip <?= $key === 'tous' ? 'is-active' : '' ?>" data-filter="<?= e($key) ?>">
                <?= e($label) ?> <b><?= (int)$counts[$key] ?></b>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-body tbl-scroll">
          <table id="catTable">
            <thead>
              <tr>
                <th>Catégorie</th>
                <th>Propriétaire</th>
                <th>Type</th>
                <th>Prestations</th>
                <th>Réservations</th>
                <th>Créée</th>
                <th>Statut</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categories as $c): ?>
              <tr data-statut="<?= e($c['statut']) ?>" data-vedette="<?= $c['vedette'] ? '1' : '0' ?>" data-id="<?= (int)$c['id'] ?>">
                <td>
                  <div class="cell-user">
                    <span class="cat-ico" style="background:<?= e($c['couleur']) ?>20; color:<?= e($c['couleur']) ?>; border:2px solid <?= e($c['couleur']) ?>40;">
                      <?= e($c['icone']) ?>
                    </span>
                    <div>
                      <strong>
                        <?= e($c['nom']) ?>
                        <?php if ($c['vedette']): ?><span class="star-badge" title="En vedette">⭐</span><?php endif; ?>
                      </strong>
                      <div class="muted" style="font-size:.74rem">/<?= e($c['slug']) ?></div>
                    </div>
                  </div>
                </td>
                <td class="muted" style="font-size:.78rem"><?= e($c['proprietaire']) ?></td>
                <td><span class="badge sub"><?= e($c['type']) ?></span></td>
                <td><strong><?= (int)$c['sous_cat'] ?></strong></td>
                <td><strong><?= (int)$c['reservations'] ?></strong></td>
                <td class="muted"><?= e($c['cree']) ?></td>
                <td>
                  <?php if ($c['statut'] === 'active'): ?>
                    <span class="badge st-actif">✅ Active</span>
                  <?php else: ?>
                    <span class="badge st-inactif">😴 Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="row-actions">
                    <button type="button" class="ic" data-a="see" data-id="<?= (int)$c['id'] ?>" title="Voir">👁</button>
                    <button type="button" class="ic" data-a="edit" data-id="<?= (int)$c['id'] ?>" title="Modifier">✎</button>
                    <button type="button" class="ic no" data-a="delete" data-id="<?= (int)$c['id'] ?>" title="Supprimer">🗑</button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($categories)): ?>
              <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">Aucune catégorie enregistrée.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
          <div class="tbl-empty" id="catEmpty" hidden>🔍 Aucune catégorie dans ce filtre.</div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Répartition par prestataire</h3></div>
        <div class="card-body">
          <?php if (empty($categories)): ?>
            <p class="muted" style="text-align:center;padding:20px">Pas encore de données.</p>
          <?php else: ?>
          <div class="donut-wrap">
            <canvas id="catRepChart" role="img" aria-label="Répartition des catégories par prestataire"></canvas>
            <div class="donut-center"><small>Catégories</small><strong><?= (int)$total_prestataires ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php
              // Regroupement par prestataire pour le donut
              $par_presta = [];
              foreach ($categories as $c) {
                  $k = $c['proprietaire'];
                  if (!isset($par_presta[$k])) $par_presta[$k] = ['nb'=>0,'couleur'=>$c['couleur']];
                  $par_presta[$k]['nb']++;
              }
              arsort($par_presta);
              foreach ($par_presta as $nom => $info):
            ?>
              <span><i style="background:<?= e($info['couleur']) ?>"></i><?= e($nom) ?> (<?= (int)$info['nb'] ?>)</span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- À surveiller -->
    <section class="card">
      <div class="card-head"><h3>⚡ À surveiller</h3></div>
      <div class="card-body">
        <div class="alerts">
          <?php foreach ($alertes as $a): ?>
          <a class="alert <?= e($a['ton']) ?>" href="<?= e($a['lien']) ?>">
            <span class="a-ico"><?= $a['icone'] ?></span>
            <span><strong><?= e($a['titre']) ?></strong><small><?= e($a['desc']) ?></small></span>
            <span class="go">→</span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<style>
  .filters-mini { display: flex; gap: 6px; flex-wrap: wrap; }
  .chip { padding: 6px 12px; border-radius: 999px; border: 1px solid var(--border); background: transparent; font-family: inherit; font-size: .78rem; font-weight: 700; color: var(--gray); cursor: pointer; transition: all .2s ease; display: inline-flex; align-items: center; gap: 6px; }
  .chip:hover { background: var(--champagne); color: var(--gold-deep); border-color: var(--gold-light); }
  .chip.is-active { background: var(--dark); color: #fff; border-color: var(--dark); }
  .chip b { font-size: .72rem; font-weight: 800; padding: 1px 7px; border-radius: 999px; background: var(--border); color: var(--gray); }
  .chip.is-active b { background: var(--gold); color: var(--dark); }
  .cell-user { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .cell-user > div { min-width: 0; }
  .cell-user strong { display: flex; align-items: center; gap: 6px; font-size: .86rem; }
  .cell-user .muted { font-size: .74rem; }
  .cat-ico { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; font-size: 1.05rem; flex-shrink: 0; }
  .star-badge { font-size: .7rem; display: inline-block; padding: 1px 6px; border-radius: 999px; background: rgba(201,162,39,.18); color: var(--gold-deep); font-weight: 800; }
  .badge.sub { background: rgba(42,27,61,.08); color: var(--dark); font-weight: 700; text-transform: none; letter-spacing: 0; }
  .badge.st-actif   { background: rgba(16,185,129,.14);  color: #047857; }
  .badge.st-inactif { background: rgba(107,114,128,.14); color: var(--gray); }
  .row-actions { display: flex; gap: 6px; flex-wrap: wrap; }
  .ic { width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: .9rem; font-weight: 800; transition: all .2s ease; }
  .ic.ok:hover { background: #10B981; border-color: #10B981; color: #fff; }
  .ic.no:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
  .ic:hover { background: var(--champagne); border-color: var(--gold); }
  .tbl-empty { text-align: center; padding: 28px 10px; color: var(--gray); font-size: .9rem; }
  .quick-add { display: grid; gap: 12px; }
  .field { display: grid; gap: 6px; }
  .field-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .field label { font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--gray); }
  .field input[type="text"], .field input[type="color"], .field select {
    height: 40px; padding: 0 12px; border-radius: 10px; border: 1px solid var(--border);
    background: var(--light); font-family: inherit; font-size: .9rem; color: var(--dark);
    transition: all .2s ease; width: 100%;
  }
  .field input:focus, .field select:focus { outline: none; background: #fff; border-color: var(--gold); box-shadow: 0 0 0 4px rgba(201,162,39,.15); }
  .donut-wrap { position: relative; height: 190px; max-width: 220px; margin: 4px auto 14px; }
  .donut-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
  .donut-center small { font-size: .72rem; color: var(--gray); }
  .donut-center strong { font-size: 1.6rem; line-height: 1.1; }
  .donut-legend { display: flex; justify-content: center; gap: 6px 14px; flex-wrap: wrap; font-size: .76rem; color: var(--gray); font-weight: 600; }
  .donut-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }
  .alerts { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
  .alert { display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 14px 16px; border-radius: 12px; border: 1px solid var(--border); background: var(--light); transition: all .2s ease; }
  .alert:hover { transform: translateY(-2px); box-shadow: var(--shadow); }
  .alert .a-ico { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; background: var(--champagne); }
  .alert.bad { border-color: #FCA5A5; background: #FEF2F2; }
  .alert.bad .a-ico { background: #FEE2E2; }
  .alert.ok { border-color: #A7F3D0; background: #F0FDF4; }
  .alert.ok .a-ico { background: #D1FAE5; }
  .alert strong { display: block; font-size: .9rem; }
  .alert small { display: block; font-size: .76rem; color: var(--gray); margin-top: 2px; }
  .alert .go { font-weight: 800; color: var(--gold-deep); }
  @media (max-width: 980px) {
    .row-3 { grid-template-columns: 1fr !important; }
    .row-3 > .card { grid-column: auto !important; }
    .field-2 { grid-template-columns: 1fr; }
  }
</style>

<?php
ob_start(); ?>
(function () {
  /* ---------- Filtres ---------- */
  var filterBtns = document.querySelectorAll('#catFilters .chip');
  var rows       = document.querySelectorAll('#catTable tbody tr');
  var empty      = document.getElementById('catEmpty');

  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var f = btn.getAttribute('data-filter');
      filterBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      var visible = 0;
      rows.forEach(function (row) {
        var st = row.getAttribute('data-statut');
        var vd = row.getAttribute('data-vedette');
        var match = (f === 'tous') ? true
                  : (f === 'vedette') ? (vd === '1')
                  : (st === f);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      empty.hidden = visible !== 0;
    });
  });

  /* ---------- Actions sur les lignes ---------- */
  document.getElementById('catTable').addEventListener('click', function (e) {
    var b = e.target.closest('[data-a]'); if (!b) return;
    var action = b.getAttribute('data-a');
    var id     = b.getAttribute('data-id');
    var row    = b.closest('tr');
    var name   = row.querySelector('.cell-user strong').childNodes[0].textContent.trim();

    if (action === 'see') {
      window.toast('Ouverture de « ' + name + ' »…');
    }
    else if (action === 'edit') {
      window.toast('Édition de « ' + name + ' »…');
    }
    else if (action === 'delete') {
      if (!confirm('Supprimer définitivement « ' + name + ' » ?')) return;
      fetch('api/categorie_delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ id: id }).toString()
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (!data.ok) { window.toast('Erreur : ' + (data.error || 'inconnue')); return; }
        row.remove();
        window.toast(name + ' supprimée');
      }).catch(function () { window.toast('Erreur réseau'); });
    }
  });

  /* ---------- Ajout rapide ---------- */
  window.catQuickAdd = function (form) {
    var nom  = form.querySelector('#catNom').value.trim();
    var type = form.querySelector('#catType').value;
    var pid  = form.querySelector('#catPrestataire').value;
    var desc = form.querySelector('#catDesc').value.trim();
    if (!nom || !pid) return;

    fetch('api/categorie_add.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ nom: nom, type: type, prestataire_id: pid, description: desc }).toString()
    }).then(function (r) { return r.json(); }).then(function (data) {
      if (!data.ok) { window.toast('Erreur : ' + (data.error || 'inconnue')); return; }
      window.toast('Catégorie « ' + nom + ' » créée');
      // Rechargement simple pour refléter la nouvelle ligne
      setTimeout(function () { location.reload(); }, 400);
    }).catch(function () { window.toast('Erreur réseau'); });
  };

  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  new Chart(document.getElementById('catEvoChart'), {
    data: {
      labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        { type: 'bar',  label: 'Prestataires', data: <?= json_encode($evolution['prestataires']) ?>,
          yAxisID: 'y1', backgroundColor: 'rgba(201,162,39,.88)', borderRadius: 8, maxBarThickness: 34, order: 2 },
        { type: 'line', label: 'Catégories',   data: <?= json_encode($evolution['categories']) ?>,
          yAxisID: 'y', borderColor: '#2A1B3D', backgroundColor: '#2A1B3D', tension: .35, borderWidth: 3,
          pointBackgroundColor: '#fff', pointBorderColor: '#2A1B3D', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6, order: 1 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
      plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', titleColor: '#E8D48B', padding: 12, cornerRadius: 10 } },
      scales: {
        x:  { grid: { display: false } },
        y:  { beginAtZero: true, position: 'left',  grid: { display: false }, ticks: { maxTicksLimit: 6, precision: 0 } },
        y1: { beginAtZero: true, position: 'right', grid: { color: '#E8E1D0' }, ticks: { maxTicksLimit: 6, precision: 0 } }
      }
    }
  });

  <?php if (!empty($categories)): ?>
  var parPresta = <?= json_encode(
      (function() use ($categories) {
          $g = [];
          foreach ($categories as $c) {
              $k = $c['proprietaire'];
              if (!isset($g[$k])) $g[$k] = ['nb'=>0,'couleur'=>$c['couleur']];
              $g[$k]['nb']++;
          }
          arsort($g);
          return [
              'labels'  => array_keys($g),
              'data'    => array_column($g, 'nb'),
              'couleurs'=> array_column($g, 'couleur'),
          ];
      })(), JSON_UNESCAPED_UNICODE) ?>;

  new Chart(document.getElementById('catRepChart'), {
    type: 'doughnut',
    data: {
      labels: parPresta.labels,
      datasets: [{ data: parPresta.data, backgroundColor: parPresta.couleurs, borderWidth: 3, borderColor: '#fff', hoverOffset: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10 } } }
  });
  <?php endif; ?>
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';