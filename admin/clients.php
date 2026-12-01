<?php
/* ============================================================
   admin/clients.php — Gestion des clients (admin)
   Version dynamique — BDD ceremonie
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

$page_title = 'Clients';
$load_chart = true;

require __DIR__ . '/header.php';

if (!isset($inscrit) || !($inscrit instanceof PDO)) {
    echo '<div class="card"><div class="card-body"><p><strong>Erreur :</strong> connexion BDD ($inscrit) indisponible.</p></div></div>';
    require __DIR__ . '/footer.php';
    exit;
}

/* ============================================================
   Helpers
   ============================================================ */
function human_diff_client(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    if (!$ts) return '—';
    $diff = time() - $ts;
    if ($diff < 60)      return "À l'instant";
    if ($diff < 3600)    return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400)   return 'Il y a ' . floor($diff / 3600) . ' h';
    if ($diff < 172800)  return 'Hier';
    if ($diff < 604800)  return 'Il y a ' . floor($diff / 86400) . ' jours';
    if ($diff < 2592000) return 'Il y a ' . floor($diff / 604800) . ' sem.';
    return 'Il y a ' . floor($diff / 2592000) . ' mois';
}

function mois_fr_client(?string $date): string {
    if (!$date) return '—';
    $mois = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
             'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $ts = strtotime($date);
    return $ts ? $mois[(int)date('n', $ts)] . ' ' . date('Y', $ts) : '—';
}

function initiales(string $prenom, string $nom): string {
    $p = mb_strtoupper(mb_substr(trim($prenom), 0, 1));
    $n = mb_strtoupper(mb_substr(trim($nom),    0, 1));
    return ($p . $n) ?: '?';
}

function tel_fr($tel): string {
    $t = preg_replace('/\D+/', '', (string)$tel);
    if ($t === '') return '—';
    if (strlen($t) >= 11 && substr($t, 0, 3) === '229') {
        $t = substr($t, 3);
        return '+229 ' . trim(chunk_split($t, 2, ' '));
    }
    return trim(chunk_split($t, 2, ' '));
}

/* ============================================================
   1) Statistiques générales
   ============================================================ */
$total_clients = (int)$inscrit->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();

$nouveaux_mois = (int)$inscrit->query(
    "SELECT COUNT(*) FROM utilisateurs
     WHERE YEAR(date_inscription)=YEAR(NOW())
       AND MONTH(date_inscription)=MONTH(NOW())"
)->fetchColumn();

/* Clients actifs = ont réservé sur les 90 derniers jours (par date_evenement) */
$clients_actifs = (int)$inscrit->query(
    "SELECT COUNT(DISTINCT utilisateur_id) FROM reservation
     WHERE date_evenement >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)"
)->fetchColumn();

/* Clients VIP = ≥ 3 réservations confirmées/terminées
   OU dépense totale ≥ 2 000 000 FCFA */
$vip_sub = $inscrit->query(
    "SELECT utilisateur_id
     FROM reservation
     WHERE statut IN ('confirmee','terminee')
     GROUP BY utilisateur_id
     HAVING COUNT(*) >= 3 OR SUM(prix_base) >= 2000000"
)->fetchAll(PDO::FETCH_COLUMN);
$nb_vip = count($vip_sub);
$clients_vip_ids = array_flip(array_map('intval', $vip_sub));

$stats = [
  ['label' => 'Clients inscrits', 'valeur' => number_format($total_clients, 0, ',', ' '),
   'tendance' => ($nouveaux_mois > 0 ? '+' : '') . $nouveaux_mois . ' ce mois', 'icone' => '👥'],
  ['label' => 'Clients actifs',   'valeur' => number_format($clients_actifs, 0, ',', ' '),
   'tendance' => '90 derniers jours', 'icone' => '✅'],
  ['label' => 'Nouveaux ce mois', 'valeur' => number_format($nouveaux_mois, 0, ',', ' '),
   'tendance' => 'inscriptions', 'icone' => '🆕'],
  ['label' => 'Clients VIP',      'valeur' => number_format($nb_vip, 0, ',', ' '),
   'tendance' => '≥ 3 résa confirmées', 'icone' => '⭐'],
];

/* ============================================================
   2) Évolution sur 6 mois
   ============================================================ */
$mois_fr_court = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];
$labels = []; $serie_inscrits = []; $serie_actifs = []; $serie_vip = [];

for ($i = 5; $i >= 0; $i--) {
    $ts    = strtotime("first day of -$i month");
    $m     = (int)date('n', $ts);
    $debut = date('Y-m-01', $ts);
    $fin   = date('Y-m-t', $ts);

    $stmt = $inscrit->prepare("SELECT COUNT(*) FROM utilisateurs WHERE date_inscription BETWEEN ? AND ?");
    $stmt->execute([$debut, $fin]);
    $inscrits = (int)$stmt->fetchColumn();

    $stmt = $inscrit->prepare(
        "SELECT COUNT(DISTINCT utilisateur_id) FROM reservation
         WHERE date_evenement BETWEEN ? AND ?"
    );
    $stmt->execute([$debut, $fin]);
    $actifs = (int)$stmt->fetchColumn();

    $stmt = $inscrit->prepare(
        "SELECT utilisateur_id FROM reservation
         WHERE statut IN ('confirmee','terminee')
           AND date_evenement BETWEEN ? AND ?
         GROUP BY utilisateur_id
         HAVING COUNT(*) >= 3 OR SUM(prix_base) >= 2000000"
    );
    $stmt->execute([$debut, $fin]);
    $vip = count($stmt->fetchAll());

    $labels[]         = $mois_fr_court[$m] . '.';
    $serie_inscrits[] = $inscrits;
    $serie_actifs[]   = $actifs;
    $serie_vip[]      = $vip;
}

$evolution = [
  'labels'   => $labels,
  'inscrits' => $serie_inscrits,
  'actifs'   => $serie_actifs,
  'vip'      => $serie_vip,
];

/* ============================================================
   3) Liste des clients
   ============================================================ */
$rows = $inscrit->query(
    "SELECT u.id, u.prenom, u.nom, u.email, u.telephone, u.date_inscription,
            COUNT(r.id) AS nb_reservations,
            COALESCE(SUM(CASE WHEN r.statut IN ('confirmee','terminee') THEN r.prix_base ELSE 0 END), 0) AS depense,
            MAX(r.date_evenement) AS derniere_date_event
     FROM utilisateurs u
     LEFT JOIN reservation r ON r.utilisateur_id = u.id
     GROUP BY u.id, u.prenom, u.nom, u.email, u.telephone, u.date_inscription
     ORDER BY u.date_inscription DESC, u.id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$palette = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A', '#E8D48B', '#B45309', '#7C3AED', '#0EA5E9'];

$clients = [];
foreach ($rows as $r) {
    $id = (int)$r['id'];

    if (isset($clients_vip_ids[$id])) {
        $statut = 'vip';
    } else {
        $inscription_ts = strtotime($r['date_inscription']) ?: 0;
        $ce_mois = ($inscription_ts && date('Y-m', $inscription_ts) === date('Y-m'));
        $derniere = $r['derniere_date_event'] ? strtotime($r['derniere_date_event']) : null;
        if ($ce_mois) {
            $statut = 'nouveau';
        } elseif ($derniere && (time() - $derniere) < 90 * 86400) {
            $statut = 'actif';
        } elseif ((int)$r['nb_reservations'] > 0) {
            $statut = 'actif';
        } else {
            $statut = 'inactif';
        }
    }

    $candidats = array_filter([$r['derniere_date_event'], $r['date_inscription']]);
    $dernier_contact = $candidats ? max($candidats) : null;

    $clients[] = [
        'id'              => $id,
        'nom'             => trim($r['prenom'] . ' ' . $r['nom']) ?: 'Client #' . $id,
        'initiales'       => initiales((string)$r['prenom'], (string)$r['nom']),
        'email'           => $r['email'],
        'telephone'       => tel_fr($r['telephone']),
        'reservations'    => (int)$r['nb_reservations'],
        'depense'         => (float)$r['depense'],
        'inscription'     => mois_fr_client($r['date_inscription']),
        'inscription_raw' => $r['date_inscription'],
        'dernier'         => human_diff_client($dernier_contact),
        'statut'          => $statut,
        'couleur'         => $palette[$id % count($palette)],
    ];
}

$counts = ['tous' => count($clients), 'actif' => 0, 'inactif' => 0, 'vip' => 0, 'nouveau' => 0];
foreach ($clients as $c) {
    if (isset($counts[$c['statut']])) $counts[$c['statut']]++;
}

$filtres = [
  'tous'    => 'Tous',
  'actif'   => 'Actifs',
  'inactif' => 'Inactifs',
  'vip'     => 'VIP',
  'nouveau' => 'Nouveaux',
];

/* ============================================================
   4) Top clients
   ============================================================ */
$clients_tries = $clients;
usort($clients_tries, function ($a, $b) {
    if ($b['reservations'] !== $a['reservations']) return $b['reservations'] <=> $a['reservations'];
    return $b['depense'] <=> $a['depense'];
});
$top_clients = array_slice($clients_tries, 0, 4);

/* ============================================================
   5) Répartition par ancienneté
   ============================================================ */
$tranches = [
    'Ce mois'         => ['nb'=>0, 'couleur'=>'#C9A227'],
    'Moins de 6 mois' => ['nb'=>0, 'couleur'=>'#2A1B3D'],
    "Moins d'un an"   => ['nb'=>0, 'couleur'=>'#8A6F26'],
    "Plus d'un an"    => ['nb'=>0, 'couleur'=>'#3E2A5A'],
];
$maintenant = time();
foreach ($clients as $c) {
    $ts = strtotime((string)$c['inscription_raw']);
    if (!$ts) { $tranches["Plus d'un an"]['nb']++; continue; }
    $mois = ($maintenant - $ts) / 2592000;
    if (date('Y-m', $ts) === date('Y-m'))      $tranches['Ce mois']['nb']++;
    elseif ($mois < 6)                         $tranches['Moins de 6 mois']['nb']++;
    elseif ($mois < 12)                        $tranches["Moins d'un an"]['nb']++;
    else                                       $tranches["Plus d'un an"]['nb']++;
}

$villes = [];
foreach ($tranches as $label => $info) {
    if ($info['nb'] > 0) {
        $villes[] = ['label' => $label, 'nb' => $info['nb'], 'couleur' => $info['couleur']];
    }
}
$total_clients_par_tranche = array_sum(array_column($villes, 'nb'));

/* ============================================================
   6) Alertes
   ============================================================ */
$alertes = [];

if ($nouveaux_mois > 0) {
    $alertes[] = ['icone'=>'🆕','titre'=>$nouveaux_mois.' nouveau(x) client(s) ce mois',
                  'desc'=>'Pensez à les accueillir avec une offre de bienvenue.',
                  'lien'=>'#','ton'=>'warn'];
}

$sans_reservation = (int)$inscrit->query(
    "SELECT COUNT(*) FROM utilisateurs u
     WHERE NOT EXISTS (SELECT 1 FROM reservation r WHERE r.utilisateur_id = u.id)"
)->fetchColumn();

if ($sans_reservation > 0) {
    $alertes[] = ['icone'=>'😴','titre'=>$sans_reservation.' client(s) sans réservation',
                  'desc'=>'À relancer par email pour les activer.',
                  'lien'=>'#','ton'=>'warn'];
}

$impayes = (int)$inscrit->query(
    "SELECT COUNT(*) FROM reservation
     WHERE statut IN ('confirmee','terminee')"
)->fetchColumn();

if ($impayes > 0) {
    $alertes[] = ['icone'=>'💳','titre'=>$impayes.' réservation(s) à encaisser',
                  'desc'=>'Statut confirmé ou terminé.',
                  'lien'=>'paiements.php','ton'=>'bad'];
}

if (empty($alertes)) {
    $alertes[] = ['icone'=>'✅','titre'=>'Aucune alerte','desc'=>'Tout est sous contrôle.','lien'=>'#','ton'=>'ok'];
}
?>

    <div class="page-title">
      <h1>Clients</h1>
      <div class="crumbs">Administration › <b>Clients</b></div>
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

    <!-- Graphique + Top clients -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution des inscriptions clients</h3>
          <div class="legend">
            <span><i style="background:#C9A227"></i>Inscrits</span>
            <span><i style="background:#10B981"></i>Actifs</span>
            <span><i style="background:#3B82F6"></i>VIP</span>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="cliChart" role="img" aria-label="Évolution des inscriptions clients"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head"><h3>🏆 Top clients</h3><a href="#" style="font-size:.8rem;font-weight:700;color:var(--gold-deep)">Tout voir</a></div>
        <div class="card-body">
          <?php if (empty($top_clients)): ?>
            <p class="muted" style="text-align:center;padding:20px">Pas encore de données.</p>
          <?php else: ?>
          <?php foreach ($top_clients as $i => $t): ?>
          <div class="toprow">
            <span class="rank"><?= $i + 1 ?></span>
            <span class="dot-av" style="background:<?= e($t['couleur']) ?>"><?= e($t['initiales']) ?></span>
            <div class="top-info">
              <h4><?= e($t['nom']) ?></h4>
              <p>📅 <?= (int)$t['reservations'] ?> réservations</p>
            </div>
            <span class="top-amt"><?= number_format($t['depense'], 0, ',', ' ') ?> FCFA</span>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Liste des clients + Répartition -->
    <section class="row-3">
      <div class="card" style="grid-column: span 2;">
        <div class="card-head">
          <h3>Tous les clients</h3>
          <div class="filters-mini" id="cliFilters">
            <?php foreach ($filtres as $key => $label): ?>
              <button type="button" class="chip <?= $key === 'tous' ? 'is-active' : '' ?>" data-filter="<?= e($key) ?>">
                <?= e($label) ?> <b><?= (int)$counts[$key] ?></b>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-body tbl-scroll">
          <table id="cliTable">
            <thead>
              <tr>
                <th>Client</th>
                <th>Téléphone</th>
                <th>Résa.</th>
                <th>Dépense totale</th>
                <th>Inscription</th>
                <th>Dernier contact</th>
                <th>Statut</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($clients as $c): ?>
              <tr data-statut="<?= e($c['statut']) ?>" data-id="<?= (int)$c['id'] ?>">
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:<?= e($c['couleur']) ?>"><?= e($c['initiales']) ?></span>
                    <div>
                      <strong><?= e($c['nom']) ?></strong>
                      <div class="muted" style="font-size:.74rem"><?= e($c['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td class="muted" style="font-size:.78rem"><?= e($c['telephone']) ?></td>
                <td><strong><?= (int)$c['reservations'] ?></strong></td>
                <td><strong style="color:var(--gold-deep)"><?= number_format($c['depense'], 0, ',', ' ') ?> FCFA</strong></td>
                <td class="muted"><?= e($c['inscription']) ?></td>
                <td class="muted"><?= e($c['dernier']) ?></td>
                <td>
                  <?php
                    $statusLabel = match($c['statut']) {
                      'vip'     => '⭐ VIP',
                      'actif'   => '✅ Actif',
                      'inactif' => '😴 Inactif',
                      'nouveau' => '🆕 Nouveau',
                      default   => $c['statut'],
                    };
                  ?>
                  <span class="badge st-<?= e($c['statut']) ?>"><?= $statusLabel ?></span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($clients)): ?>
              <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">Aucun client enregistré.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
          <div class="tbl-empty" id="cliEmpty" hidden>🔍 Aucun client dans cette catégorie.</div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Par ancienneté</h3></div>
        <div class="card-body">
          <?php if (empty($villes)): ?>
            <p class="muted" style="text-align:center;padding:20px">Pas encore de données.</p>
          <?php else: ?>
          <div class="donut-wrap">
            <canvas id="villeChart" role="img" aria-label="Répartition des clients par ancienneté"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= (int)$total_clients_par_tranche ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($villes as $v): ?>
              <span><i style="background:<?= e($v['couleur']) ?>"></i><?= e($v['label']) ?> (<?= (int)$v['nb'] ?>)</span>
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
  .cell-user strong { display: block; font-size: .86rem; }
  .cell-user .muted { font-size: .74rem; }
  .badge.st-vip     { background: rgba(201,162,39,.18);  color: var(--gold-deep); }
  .badge.st-actif   { background: rgba(16,185,129,.14);  color: #047857; }
  .badge.st-inactif { background: rgba(107,114,128,.14); color: var(--gray); }
  .badge.st-nouveau { background: rgba(59,130,246,.14);  color: #1D4ED8; }
  .tbl-empty { text-align: center; padding: 28px 10px; color: var(--gray); font-size: .9rem; }
  .toprow { display: grid; grid-template-columns: 22px 30px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border); }
  .toprow:last-child { border-bottom: none; }
  .rank { font-weight: 800; color: var(--gold-deep); font-size: .9rem; text-align: center; }
  .top-info { min-width: 0; }
  .top-info h4 { font-size: .86rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .top-info p { font-size: .74rem; color: var(--gray); }
  .top-amt { font-weight: 800; font-size: .84rem; color: var(--gold-deep); white-space: nowrap; }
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
  }
</style>

<?php
ob_start(); ?>
(function () {
  /* ---------- Filtres ---------- */
  var filterBtns = document.querySelectorAll('#cliFilters .chip');
  var rows       = document.querySelectorAll('#cliTable tbody tr');
  var empty      = document.getElementById('cliEmpty');

  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var f = btn.getAttribute('data-filter');
      filterBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      var visible = 0;
      rows.forEach(function (row) {
        if (!row.hasAttribute('data-statut')) return;
        var st = row.getAttribute('data-statut');
        var match = (f === 'tous') || (st === f);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      if (empty) empty.hidden = visible !== 0;
    });
  });

  /* ---------- Graphiques ---------- */
  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  var elCli = document.getElementById('cliChart');
  if (elCli) {
    new Chart(elCli, {
      type: 'line',
      data: {
        labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
        datasets: [
          { label: 'Inscrits', data: <?= json_encode($evolution['inscrits']) ?>,
            borderColor: '#C9A227', backgroundColor: 'rgba(201,162,39,.12)',
            tension: .35, borderWidth: 3, fill: true,
            pointBackgroundColor: '#fff', pointBorderColor: '#C9A227', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
          { label: 'Actifs', data: <?= json_encode($evolution['actifs']) ?>,
            borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,.10)',
            tension: .35, borderWidth: 3, fill: true,
            pointBackgroundColor: '#fff', pointBorderColor: '#10B981', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
          { label: 'VIP', data: <?= json_encode($evolution['vip']) ?>,
            borderColor: '#3B82F6', backgroundColor: 'rgba(59,130,246,.10)',
            tension: .35, borderWidth: 3, fill: true,
            pointBackgroundColor: '#fff', pointBorderColor: '#3B82F6', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 }
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#2A1B3D', titleColor: '#E8D48B', padding: 12, cornerRadius: 10 }
        },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, grid: { color: '#E8E1D0' }, ticks: { maxTicksLimit: 6, precision: 0 } }
        }
      }
    });
  }

  var elVille = document.getElementById('villeChart');
  if (elVille) {
    new Chart(elVille, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($villes, 'label'), JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
          data: <?= json_encode(array_column($villes, 'nb')) ?>,
          backgroundColor: <?= json_encode(array_column($villes, 'couleur')) ?>,
          borderWidth: 3, borderColor: '#fff', hoverOffset: 6
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false, cutout: '70%',
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10 }
        }
      }
    });
  }
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';