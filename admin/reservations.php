<?php
/* ============================================================
   admin/reservations.php — Réservations (admin) DYNAMIQUE
   BDD : ceremonie
   Pagination + liste complète des réservations
   Sans icônes / sans colonne actions
   ============================================================ */
$page_title  = 'Réservations';
$load_chart  = true;

require __DIR__ . '/header.php';
// $inscrit doit être exposé par header.php (PDO)

/* ============================================================
   1. STATISTIQUES GLOBALES
   ============================================================ */
$row = $inscrit->query("
  SELECT
    COUNT(*)                            AS total,
    SUM(statut = 'en_attente')          AS en_attente,
    SUM(statut = 'confirmee')           AS confirmee,
    SUM(statut = 'annulee')             AS annulee,
    SUM(statut = 'refusee')             AS refusee,
    SUM(statut = 'terminee')            AS terminee
  FROM reservation
")->fetch();

$stats = [
  ['label' => 'Total réservations', 'valeur' => (int)$row['total'],      'tendance' => ''],
  ['label' => 'En attente',         'valeur' => (int)$row['en_attente'], 'tendance' => 'À traiter'],
  ['label' => 'Confirmées',         'valeur' => (int)$row['confirmee'],  'tendance' => ''],
  ['label' => 'Annulées',           'valeur' => (int)$row['annulee'] + (int)$row['refusee'], 'tendance' => ''],
];

/* ============================================================
   2. ÉVOLUTION — 6 derniers mois (par date_evenement)
   ============================================================ */
$evolution = ['labels' => [], 'confirmees' => [], 'en_attente' => [], 'annulees' => []];
$mois_fr   = [1=>'Janv.',2=>'Févr.',3=>'Mars',4=>'Avr.',5=>'Mai',6=>'Juin',
              7=>'Juil.',8=>'Août',9=>'Sept.',10=>'Oct.',11=>'Nov.',12=>'Déc.'];

for ($i = 5; $i >= 0; $i--) {
  $start = (new DateTime("first day of -{$i} month"))->format('Y-m-d');
  $end   = (new DateTime("last day of -{$i} month"))->format('Y-m-d');

  $evolution['labels'][] = $mois_fr[(int)(new DateTime($start))->format('n')];

  $stmt = $inscrit->prepare("
    SELECT statut, COUNT(*) AS nb
    FROM reservation
    WHERE date_evenement BETWEEN :s AND :e
    GROUP BY statut
  ");
  $stmt->execute([':s' => $start, ':e' => $end]);
  $by = array_column($stmt->fetchAll(), 'nb', 'statut');

  $evolution['confirmees'][] = (int)($by['confirmee']  ?? 0);
  $evolution['en_attente'][] = (int)($by['en_attente'] ?? 0);
  $evolution['annulees'][]   = (int)(($by['annulee'] ?? 0) + ($by['refusee'] ?? 0));
}

/* ============================================================
   3. FILTRES + PAGINATION
   ============================================================ */
$filtres = [
  'toutes'     => 'Toutes',
  'en_attente' => 'En attente',
  'confirmee'  => 'Confirmées',
  'annulee'    => 'Annulées',
];

$statut_actif = $_GET['statut'] ?? 'toutes';
if (!array_key_exists($statut_actif, $filtres)) $statut_actif = 'toutes';

$par_page      = 10;
$page_courante = max(1, (int)($_GET['page'] ?? 1));

$where  = '';
$params = [];
if ($statut_actif === 'en_attente') {
  $where = "WHERE r.statut = 'en_attente'";
} elseif ($statut_actif === 'confirmee') {
  $where = "WHERE r.statut IN ('confirmee','terminee')";
} elseif ($statut_actif === 'annulee') {
  $where = "WHERE r.statut IN ('annulee','refusee')";
}

$counts = [
  'toutes'     => (int)$row['total'],
  'en_attente' => (int)$row['en_attente'],
  'confirmee'  => (int)$row['confirmee'] + (int)$row['terminee'],
  'annulee'    => (int)$row['annulee']   + (int)$row['refusee'],
];

$stmt = $inscrit->prepare("SELECT COUNT(*) FROM reservation r $where");
$stmt->execute($params);
$total_lignes  = (int)$stmt->fetchColumn();

$total_pages   = max(1, (int)ceil($total_lignes / $par_page));
$page_courante = min($page_courante, $total_pages);
$offset        = ($page_courante - 1) * $par_page;

/* ============================================================
   4. LISTE PAGINÉE DES RÉSERVATIONS
   ============================================================ */
$sql = "
  SELECT r.id, r.date_evenement, r.heure_evenement, r.type_evenement,
         r.nb_invites, r.prenom, r.nom, r.email, r.prix_base, r.statut,
         p.nom_public, p.prenom AS p_prenom, p.nom AS p_nom,
         pr.nom AS prestation_nom, pr.type AS prestation_type
  FROM reservation r
  JOIN prestataire p ON p.id = r.prestataire_id
  JOIN prestation  pr ON pr.id = r.prestation_id
  $where
  ORDER BY r.date_evenement DESC, r.id DESC
  LIMIT :lim OFFSET :off
";
$stmt = $inscrit->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $par_page, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
$stmt->execute();
$reservations = $stmt->fetchAll();

/* ============================================================
   5. FORMATAGE
   ============================================================ */
$statut_lib = [
  'en_attente' => 'En attente',
  'confirmee'  => 'Confirmée',
  'refusee'    => 'Refusée',
  'annulee'    => 'Annulée',
  'terminee'   => 'Terminée',
];
$mois_court = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
               'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

foreach ($reservations as &$r) {
  $r['ref'] = 'RES-' . str_pad($r['id'], 4, '0', STR_PAD_LEFT);

  $dt = new DateTime($r['date_evenement']);
  $r['date'] = $dt->format('j') . ' ' . $mois_court[(int)$dt->format('n')] . ' ' . $dt->format('Y');

  $r['client']      = trim($r['prenom'] . ' ' . $r['nom']);
  $r['init_client'] = strtoupper(mb_substr($r['prenom'], 0, 1) . mb_substr($r['nom'], 0, 1));

  $r['presta']      = $r['nom_public'] ?: trim($r['p_prenom'] . ' ' . $r['p_nom']);
  $r['init_presta'] = strtoupper(mb_substr($r['presta'], 0, 2));

  $r['categorie'] = ucfirst($r['prestation_type']);

  $r['montant']    = (float)$r['prix_base'];
  $r['commission'] = round($r['montant'] * 0.10, 2);

  $r['paiement_lib'] = match ($r['statut']) {
    'confirmee'          => 'Acompte 30%',
    'terminee'           => 'Payé',
    'annulee', 'refusee' => 'Remboursé',
    default              => 'Non payé',
  };

  $r['statut_filtre'] = match ($r['statut']) {
    'confirmee', 'terminee' => 'confirmee',
    'annulee', 'refusee'    => 'annulee',
    default                 => 'en_attente',
  };

  $r['lib'] = $statut_lib[$r['statut']] ?? $r['statut'];
}
unset($r);

/* ============================================================
   6. RÉPARTITION PAR CATÉGORIE
   ============================================================ */
$categories = $inscrit->query("
  SELECT pr.type AS label, COUNT(r.id) AS nb
  FROM reservation r
  JOIN prestation pr ON pr.id = r.prestation_id
  GROUP BY pr.type
  ORDER BY nb DESC
")->fetchAll();

$couleurs = ['salle' => '#C9A227', 'cuisine' => '#2A1B3D'];
$labels   = ['salle' => 'Salles', 'cuisine' => 'Cuisine'];
foreach ($categories as &$c) {
  $c['label']   = $labels[$c['label']] ?? ucfirst($c['label']);
  $c['couleur'] = $couleurs[$c['label']] ?? '#8A6F26';
}
unset($c);

$total_res = array_sum(array_column($categories, 'nb'));

/* ============================================================
   7. ALERTES DYNAMIQUES
   ============================================================ */
$alertes = [];

if ($counts['en_attente'] > 0) {
  $alertes[] = [
    'titre' => $counts['en_attente'] . ' réservation' . ($counts['en_attente'] > 1 ? 's' : '') . ' en attente',
    'desc'  => 'À traiter sous 48 h.',
    'lien'  => '#',
    'ton'   => 'warn',
  ];
}

$nb_prestataires_attente = (int)$inscrit->query("
  SELECT COUNT(*) FROM prestataire WHERE statut = 'en_attente'
")->fetchColumn();

if ($nb_prestataires_attente > 0) {
  $alertes[] = [
    'titre' => $nb_prestataires_attente . ' prestataire' . ($nb_prestataires_attente > 1 ? 's' : '') . ' à valider',
    'desc'  => 'Dossiers en attente de validation.',
    'lien'  => 'prestataires.php',
    'ton'   => 'bad',
  ];
}

/* Helper de construction d'URL de pagination */
function pagi_url(string $statut, int $page): string {
  $q = ['statut' => $statut];
  if ($page > 1) $q['page'] = $page;
  return '?' . http_build_query($q);
}
?>

    <div class="page-title">
      <h1>Réservations</h1>
      <div class="crumbs">Administration › <b>Réservations</b></div>
    </div>

    <!-- Statistiques -->
    <section class="stats">
      <?php foreach ($stats as $s): ?>
      <div class="card stat">
        <div><strong><?= e($s['valeur']) ?></strong><span><?= e($s['label']) ?></span><em>▲ <?= e($s['tendance']) ?></em></div>
      </div>
      <?php endforeach; ?>
    </section>

    <!-- Graphique + résumé statuts -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution des réservations</h3>
          <div class="legend">
            <span><i style="background:#C9A227"></i>Confirmées</span>
            <span><i style="background:#F59E0B"></i>En attente</span>
            <span><i style="background:#DC2626"></i>Annulées</span>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="resChart" role="img" aria-label="Évolution des réservations par statut"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Répartition par statut</h3></div>
        <div class="card-body">
          <div class="donut-wrap">
            <canvas id="statutChart" role="img" aria-label="Répartition des réservations par statut"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= (int)$counts['toutes'] ?></strong></div>
          </div>
          <div class="donut-legend">
            <span><i style="background:#10B981"></i>Confirmées (<?= (int)$counts['confirmee'] ?>)</span>
            <span><i style="background:#F59E0B"></i>En attente (<?= (int)$counts['en_attente'] ?>)</span>
            <span><i style="background:#DC2626"></i>Annulées (<?= (int)$counts['annulee'] ?>)</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Liste complète paginée + catégories -->
    <section class="row-3">
      <div class="card" style="grid-column: span 2;">
        <div class="card-head">
          <h3>Toutes les réservations</h3>
          <div class="filters-mini" id="resFilters">
            <?php foreach ($filtres as $key => $label): ?>
              <a class="chip <?= $statut_actif === $key ? 'is-active' : '' ?>"
                 href="<?= e(pagi_url($key, 1)) ?>">
                <?= e($label) ?> <b><?= (int)$counts[$key] ?></b>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-body tbl-scroll">
          <table id="resTable">
            <thead>
              <tr>
                <th>Réf.</th>
                <th>Client</th>
                <th>Prestataire</th>
                <th>Date événement</th>
                <th>Montant</th>
                <th>Statut</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reservations as $r): ?>
              <tr data-statut="<?= e($r['statut_filtre']) ?>" data-id="<?= (int)$r['id'] ?>">
                <td class="muted"><?= e($r['ref']) ?></td>
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:#2A1B3D"><?= e($r['init_client']) ?></span>
                    <div>
                      <strong><?= e($r['client']) ?></strong>
                      <div class="muted" style="font-size:.74rem"><?= e($r['type_evenement']) ?> · <?= (int)$r['nb_invites'] ?> invités</div>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:#C9A227"><?= e($r['init_presta']) ?></span>
                    <div>
                      <strong><?= e($r['presta']) ?></strong>
                      <div class="muted" style="font-size:.74rem"><?= e($r['prestation_nom']) ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <strong><?= e($r['date']) ?> · <?= e(substr($r['heure_evenement'], 0, 5)) ?></strong>
                  <div class="muted" style="font-size:.74rem"><?= e($r['type_evenement']) ?></div>
                </td>
                <td>
                  <strong><?= number_format($r['montant'], 0, ',', ' ') ?> FCFA</strong>
                  <div class="muted" style="font-size:.74rem">Comm. <?= number_format($r['commission'], 0, ',', ' ') ?> FCFA</div>
                </td>
                <td>
                  <span class="badge st-<?= e($r['statut_filtre']) ?>"><?= e($r['lib']) ?></span>
                  <div class="muted" style="font-size:.72rem;margin-top:2px;"><?= e($r['paiement_lib']) ?></div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($reservations)): ?>
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">Aucune réservation.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
          <span class="pagi-info">
            Page <?= $page_courante ?> / <?= $total_pages ?> · <?= $total_lignes ?> résultat<?= $total_lignes > 1 ? 's' : '' ?>
          </span>
          <div class="pagi-btns">
            <?php if ($page_courante > 1): ?>
              <a class="pagi-btn" href="<?= e(pagi_url($statut_actif, $page_courante - 1)) ?>" aria-label="Précédent">‹</a>
            <?php else: ?>
              <span class="pagi-btn is-disabled">‹</span>
            <?php endif; ?>

            <?php
              $start = max(1, $page_courante - 2);
              $end   = min($total_pages, $page_courante + 2);
              if ($start > 1) {
                echo '<a class="pagi-btn" href="' . e(pagi_url($statut_actif, 1)) . '">1</a>';
                if ($start > 2) echo '<span class="pagi-dots">…</span>';
              }
              for ($p = $start; $p <= $end; $p++) {
                $cls = $p === $page_courante ? 'pagi-btn is-active' : 'pagi-btn';
                echo '<a class="' . $cls . '" href="' . e(pagi_url($statut_actif, $p)) . '">' . $p . '</a>';
              }
              if ($end < $total_pages) {
                if ($end < $total_pages - 1) echo '<span class="pagi-dots">…</span>';
                echo '<a class="pagi-btn" href="' . e(pagi_url($statut_actif, $total_pages)) . '">' . $total_pages . '</a>';
              }
            ?>

            <?php if ($page_courante < $total_pages): ?>
              <a class="pagi-btn" href="<?= e(pagi_url($statut_actif, $page_courante + 1)) ?>" aria-label="Suivant">›</a>
            <?php else: ?>
              <span class="pagi-btn is-disabled">›</span>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head"><h3>Répartition par catégorie</h3></div>
        <div class="card-body">
          <div class="donut-wrap">
            <canvas id="catChart" role="img" aria-label="Répartition des réservations par catégorie"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= (int)$total_res ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($categories as $c): ?>
              <span><i style="background:<?= e($c['couleur']) ?>"></i><?= e($c['label']) ?> (<?= (int)$c['nb'] ?>)</span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- À surveiller -->
    <section class="card">
      <div class="card-head"><h3>À surveiller</h3></div>
      <div class="card-body">
        <div class="alerts">
          <?php foreach ($alertes as $a): ?>
          <a class="alert <?= e($a['ton']) ?>" href="<?= e($a['lien']) ?>">
            <span><strong><?= e($a['titre']) ?></strong><small><?= e($a['desc']) ?></small></span>
            <span class="go">→</span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<style>
  /* ---------- Styles page réservations admin ---------- */
  .filters-mini { display: flex; gap: 6px; flex-wrap: wrap; }
  .chip {
    padding: 6px 12px; border-radius: 999px; border: 1px solid var(--border);
    background: transparent; font-family: inherit; font-size: .78rem; font-weight: 700;
    color: var(--gray); cursor: pointer; transition: all .2s ease;
    display: inline-flex; align-items: center; gap: 6px; text-decoration: none;
  }
  .chip:hover { background: var(--champagne); color: var(--gold-deep); border-color: var(--gold-light); }
  .chip.is-active { background: var(--dark); color: #fff; border-color: var(--dark); }
  .chip b { font-size: .72rem; font-weight: 800; padding: 1px 7px; border-radius: 999px; background: var(--border); color: var(--gray); }
  .chip.is-active b { background: var(--gold); color: var(--dark); }

  .cell-user { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .cell-user > div { min-width: 0; }
  .cell-user strong { display: block; font-size: .86rem; }
  .cell-user .muted { font-size: .74rem; }

  .tbl-empty { text-align: center; padding: 28px 10px; color: var(--gray); font-size: .9rem; }

  /* Pagination */
  .pagination {
    display: flex; justify-content: space-between; align-items: center;
    gap: 12px; padding: 14px 16px; border-top: 1px solid var(--border);
    flex-wrap: wrap;
  }
  .pagi-info { font-size: .78rem; color: var(--gray); font-weight: 600; }
  .pagi-btns { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
  .pagi-btn {
    min-width: 34px; height: 34px; padding: 0 10px;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 8px; border: 1px solid var(--border);
    background: #fff; color: var(--dark);
    font-size: .82rem; font-weight: 700; text-decoration: none;
    transition: all .15s ease;
  }
  .pagi-btn:hover { background: var(--champagne); border-color: var(--gold); color: var(--gold-deep); }
  .pagi-btn.is-active { background: var(--dark); color: #fff; border-color: var(--dark); cursor: default; }
  .pagi-btn.is-disabled { opacity: .4; pointer-events: none; }
  .pagi-dots { padding: 0 6px; color: var(--gray); font-weight: 700; }

  .donut-wrap { position: relative; height: 190px; max-width: 220px; margin: 4px auto 14px; }
  .donut-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
  .donut-center small { font-size: .72rem; color: var(--gray); }
  .donut-center strong { font-size: 1.6rem; line-height: 1.1; }
  .donut-legend { display: flex; justify-content: center; gap: 6px 14px; flex-wrap: wrap; font-size: .76rem; color: var(--gray); font-weight: 600; }
  .donut-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }

  .alerts { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
  .alert { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 14px 16px; border-radius: 12px; border: 1px solid var(--border); background: var(--light); transition: all .2s ease; }
  .alert:hover { transform: translateY(-2px); box-shadow: var(--shadow); }
  .alert.bad { border-color: #FCA5A5; background: #FEF2F2; }
  .alert strong { display: block; font-size: .9rem; }
  .alert small { display: block; font-size: .76rem; color: var(--gray); margin-top: 2px; }
  .alert .go { font-weight: 800; color: var(--gold-deep); }

  @media (max-width: 980px) {
    .row-3 { grid-template-columns: 1fr !important; }
    .row-3 > .card { grid-column: auto !important; }
  }
</style>

<?php
/* JS propre à cette page — inséré par footer.php */
ob_start(); ?>
(function () {
  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  /* ---------- Évolution multi-lignes ---------- */
  new Chart(document.getElementById('resChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        { label: 'Confirmées', data: <?= json_encode($evolution['confirmees']) ?>, borderColor: '#C9A227', backgroundColor: 'rgba(201,162,39,.12)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#C9A227', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'En attente', data: <?= json_encode($evolution['en_attente']) ?>, borderColor: '#F59E0B', backgroundColor: 'rgba(245,158,11,.10)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#F59E0B', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Annulées',   data: <?= json_encode($evolution['annulees']) ?>,   borderColor: '#DC2626', backgroundColor: 'rgba(220,38,38,.10)',  tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#DC2626', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
      plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', titleColor: '#E8D48B', padding: 12, cornerRadius: 10 } },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, grid: { color: '#E8E1D0' }, ticks: { maxTicksLimit: 6, precision: 0 } }
      }
    }
  });

  /* ---------- Donut statuts ---------- */
  new Chart(document.getElementById('statutChart'), {
    type: 'doughnut',
    data: {
      labels: ['Confirmées', 'En attente', 'Annulées'],
      datasets: [{
        data: [<?= (int)$counts['confirmee'] ?>, <?= (int)$counts['en_attente'] ?>, <?= (int)$counts['annulee'] ?>],
        backgroundColor: ['#10B981', '#F59E0B', '#DC2626'],
        borderWidth: 3, borderColor: '#fff', hoverOffset: 6
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10 } } }
  });

  /* ---------- Donut catégories ---------- */
  new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($categories, 'label'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode(array_column($categories, 'nb')) ?>,
        backgroundColor: <?= json_encode(array_column($categories, 'couleur')) ?>,
        borderWidth: 3, borderColor: '#fff', hoverOffset: 6
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10 } } }
  });
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';