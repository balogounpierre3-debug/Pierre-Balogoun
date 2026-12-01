<?php
/* ============================================================
   index.php — Tableau de bord (données 100% dynamiques)
   ============================================================ */

$page_title  = 'Tableau de bord';
$load_chart  = true;

// --- Connexion BDD AVANT header.php (permet les redirections) ---
try {
    $inscrit = new PDO(
        'mysql:host=127.0.0.1;dbname=ceremonie;charset=utf8mb4',
        'root', '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Erreur BDD : ' . $e->getMessage());
}

session_start();
$currentUserId = (int)($_SESSION['user_id'] ?? 1);

/* ---------- Helpers ---------- */
function tableExists(PDO $db, string $t): bool {
    $s = $db->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $s->execute([$t]);
    return (bool)$s->fetchColumn();
}
function colsOf(PDO $db, string $t): array {
    $s = $db->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $s->execute([$t]);
    return array_column($s->fetchAll(), 'COLUMN_NAME');
}
function pickCol(array $cols, array $candidates): ?string {
    foreach ($candidates as $c) if (in_array($c, $cols, true)) return $c;
    return null;
}
function initialsOf(string $prenom, string $nom): string {
    return strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}
function colorFromName(string $name): string {
    $colors = ['#C9A227','#2A1B3D','#8A6F26','#3E2A5A','#5A3E7A','#7A3E5A'];
    $h = 0; for ($i = 0; $i < strlen($name); $i++) $h = ord($name[$i]) + (($h << 5) - $h);
    return $colors[abs($h) % count($colors)];
}

/* ============================================================
   1) STATS GLOBALES
   ============================================================ */
$stats = [];

// Revenus du mois (depuis paiements si dispo, sinon depuis reservation.montant)
$revenusMois = 0;
if (tableExists($inscrit, 'paiements')) {
    $pCols = colsOf($inscrit, 'paiements');
    $dateCol = pickCol($pCols, ['date_paiement','created_at','date']);
    $montCol = pickCol($pCols, ['montant','prix','total']);
    if ($dateCol && $montCol) {
        $q = $inscrit->prepare("SELECT COALESCE(SUM($montCol),0) FROM paiements
                                WHERE YEAR($dateCol)=YEAR(NOW()) AND MONTH($dateCol)=MONTH(NOW())");
        $q->execute();
        $revenusMois = (float)$q->fetchColumn();
    }
} else {
    $rCols = colsOf($inscrit, 'reservation');
    $montCol = pickCol($rCols, ['montant','prix','total']);
    $dateCol = pickCol($rCols, ['date_evenement','created_at','date_reservation']);
    if ($montCol && $dateCol) {
        $q = $inscrit->prepare("SELECT COALESCE(SUM($montCol),0) FROM reservation
                                WHERE statut='confirmee' AND YEAR($dateCol)=YEAR(NOW()) AND MONTH($dateCol)=MONTH(NOW())");
        $q->execute();
        $revenusMois = (float)$q->fetchColumn();
    }
}

// Réservations à venir
$resaCols = colsOf($inscrit, 'reservation');
$dateResa = pickCol($resaCols, ['date_evenement','date_reservation','created_at']);
$q = $inscrit->prepare("SELECT COUNT(*) FROM reservation
                        WHERE statut='confirmee' AND $dateResa >= CURDATE()");
$q->execute();
$resaAVenir = (int)$q->fetchColumn();

// Événements terminés
$q = $inscrit->prepare("SELECT COUNT(*) FROM reservation
                        WHERE statut IN ('terminee','terminée','confirmee')
                          AND $dateResa < CURDATE()");
$q->execute();
$eventsTermines = (int)$q->fetchColumn();

// Note moyenne (si table avis existe)
$noteMoy = '—';
if (tableExists($inscrit, 'avis')) {
    $aCols = colsOf($inscrit, 'avis');
    $noteCol = pickCol($aCols, ['note','rating','etoiles']);
    $proColA = pickCol($aCols, ['prestataire_id','provider_id']);
    if ($noteCol && $proColA) {
        $q = $inscrit->prepare("SELECT ROUND(AVG($noteCol),1) FROM avis WHERE $proColA = ?");
        $q->execute([$currentUserId]);
        $n = $q->fetchColumn();
        if ($n) $noteMoy = number_format((float)$n, 1, ',', '') . '/5';
    }
}

$stats = [
  ['label' => 'Revenus du mois',      'valeur' => number_format($revenusMois, 0, ',', ' ') . ' €', 'icone' => '💶'],
  ['label' => 'Réservations à venir', 'valeur' => (string)$resaAVenir,                              'icone' => '📅'],
  ['label' => 'Événements terminés',  'valeur' => (string)$eventsTermines,                          'icone' => '✅'],
  ['label' => 'Note moyenne',         'valeur' => $noteMoy,                                         'icone' => '⭐'],
];

/* ============================================================
   2) ÉVOLUTION DES REVENUS (6 derniers mois)
   ============================================================ */
$labels6  = [];
$revenus6 = [];
$obj6     = []; // objectif = revenus moyens des 6 mois (à adapter)
$objValue = 0;

for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -$i month");
    $labels6[] = ucfirst(strftime('%b.', $ts)); // ex: "Sept."
    $y = (int)date('Y', $ts);
    $m = (int)date('n', $ts);

    $val = 0;
    if (tableExists($inscrit, 'paiements')) {
        $pCols = colsOf($inscrit, 'paiements');
        $dateCol = pickCol($pCols, ['date_paiement','created_at','date']);
        $montCol = pickCol($pCols, ['montant','prix','total']);
        if ($dateCol && $montCol) {
            $q = $inscrit->prepare("SELECT COALESCE(SUM($montCol),0) FROM paiements
                                    WHERE YEAR($dateCol)=? AND MONTH($dateCol)=?");
            $q->execute([$y, $m]);
            $val = (float)$q->fetchColumn();
        }
    } else {
        $rCols = colsOf($inscrit, 'reservation');
        $montCol = pickCol($rCols, ['montant','prix','total']);
        $dateCol = pickCol($rCols, ['date_evenement','created_at','date_reservation']);
        if ($montCol && $dateCol) {
            $q = $inscrit->prepare("SELECT COALESCE(SUM($montCol),0) FROM reservation
                                    WHERE statut='confirmee' AND YEAR($dateCol)=? AND MONTH($dateCol)=?");
            $q->execute([$y, $m]);
            $val = (float)$q->fetchColumn();
        }
    }
    $revenus6[] = (int)$val;
}

// Objectif = moyenne des revenus (ou constante si tout à 0)
$objValue = (int)(array_sum($revenus6) / max(count(array_filter($revenus6)), 1));
if ($objValue === 0) $objValue = 2500;
$obj6 = array_fill(0, 6, $objValue);

$evolution = [
  'labels'   => $labels6,
  'revenus'  => $revenus6,
  'objectif' => $obj6,
];

/* ============================================================
   3) ZONES D'INTERVENTION (par ville)
   ============================================================ */
$zones = [];
$villeCol = pickCol($resaCols, ['ville','city','lieu']);
if ($villeCol) {
    $q = $inscrit->prepare("SELECT $villeCol AS ville, COUNT(*) AS nb
                            FROM reservation
                            WHERE $villeCol IS NOT NULL AND $villeCol <> ''
                            GROUP BY $villeCol
                            ORDER BY nb DESC
                            LIMIT 5");
    $q->execute();
    $zones = $q->fetchAll();
}
if (!$zones) {
    // fallback visuel : pas de données
    $zones = [['ville' => 'Aucune donnée', 'nb' => 0]];
}
$max_zone = max(array_column($zones, 'nb')) ?: 1;

/* ============================================================
   4) RÉSERVATIONS RÉCENTES (avec progression acompte)
   ============================================================ */
$reservations = [];
$emailCol = pickCol($resaCols, ['email','email_client','client_email']);
$montColR = pickCol($resaCols, ['montant','prix','total','montant_total']);
$acompteCol = pickCol($resaCols, ['acompte','acompte_paye','montant_paye']);

$sqlResa = "SELECT r.id AS reservation_id";
if ($emailCol) $sqlResa .= ", r.$emailCol AS email";
if ($montColR) $sqlResa .= ", r.$montColR AS montant";
if ($acompteCol) $sqlResa .= ", r.$acompteCol AS acompte";
$sqlResa .= " FROM reservation r
              WHERE r.prestataire_id = ?
              ORDER BY r.id DESC
              LIMIT 4";
$q = $inscrit->prepare($sqlResa);
$q->execute([$currentUserId]);
$rows = $q->fetchAll();

foreach ($rows as $r) {
    $prenom = ''; $nom = '';
    if (!empty($r['email'])) {
        $qC = $inscrit->prepare("SELECT prenom, nom FROM utilisateurs WHERE email = ? LIMIT 1");
        $qC->execute([$r['email']]);
        $client = $qC->fetch();
        if ($client) { $prenom = $client['prenom']; $nom = $client['nom']; }
    }
    $nomComplet = trim($prenom . ' ' . $nom) ?: 'Client';
    $pct = 0;
    if (!empty($r['montant']) && (float)$r['montant'] > 0 && isset($r['acompte'])) {
        $pct = min(100, round(((float)$r['acompte'] / (float)$r['montant']) * 100));
    }
    $reservations[] = [
        'client'   => $nomComplet,
        'ref'      => '#RES-' . str_pad((string)$r['reservation_id'], 4, '0', STR_PAD_LEFT),
        'inits'    => initialsOf($prenom ?: 'C', $nom ?: 'X'),
        'progress' => $pct,
        'couleur'  => colorFromName($nomComplet),
    ];
}
if (!$reservations) {
    $reservations = [['client' => 'Aucune réservation', 'ref' => '—', 'inits' => '—', 'progress' => 0, 'couleur' => '#ccc']];
}

/* ============================================================
   5) TYPES D'ÉVÉNEMENTS (donut)
   ============================================================ */
$types = [];
$typeCol = pickCol($resaCols, ['type_evenement','type','categorie']);
if ($typeCol) {
    $q = $inscrit->prepare("SELECT $typeCol AS label, COUNT(*) AS nb
                            FROM reservation
                            WHERE prestataire_id = ? AND $typeCol IS NOT NULL AND $typeCol <> ''
                            GROUP BY $typeCol
                            ORDER BY nb DESC
                            LIMIT 6");
    $q->execute([$currentUserId]);
    $types = $q->fetchAll();
}
if (!$types) $types = [['label' => 'Aucun événement', 'nb' => 0]];

$palette = ['#C9A227','#2A1B3D','#E8D48B','#8A6F26','#3E2A5A','#5A3E7A'];
foreach ($types as $i => &$t) $t['couleur'] = $palette[$i % count($palette)];
unset($t);

$total_events = array_sum(array_column($types, 'nb'));

/* ============================================================
   6) PAIEMENTS RÉCENTS
   ============================================================ */
$paiements = [];
if (tableExists($inscrit, 'paiements')) {
    $pCols = colsOf($inscrit, 'paiements');
    $montCol = pickCol($pCols, ['montant','prix','total']);
    $dateCol = pickCol($pCols, ['date_paiement','created_at','date']);
    $libCol  = pickCol($pCols, ['libelle','description','ref','motif']);
    $resaFk  = pickCol($pCols, ['reservation_id','resa_id']);
    if ($montCol && $dateCol) {
        $q = $inscrit->prepare("SELECT p.$montCol AS montant, p.$dateCol AS date_p
                                " . ($libCol ? ", p.$libCol AS libelle" : "") . "
                                " . ($resaFk ? ", p.$resaFk AS reservation_id" : "") . "
                                FROM paiements p
                                ORDER BY p.$dateCol DESC LIMIT 4");
        $q->execute();
        foreach ($q->fetchAll() as $p) {
            // Récupérer le client de la réservation liée
            $nomClient = 'Client'; $inits = 'C';
            if (!empty($p['reservation_id']) && $emailCol) {
                $qR = $inscrit->prepare("SELECT $emailCol AS email FROM reservation WHERE id = ? LIMIT 1");
                $qR->execute([$p['reservation_id']]);
                $email = $qR->fetchColumn();
                if ($email) {
                    $qU = $inscrit->prepare("SELECT prenom, nom FROM utilisateurs WHERE email = ? LIMIT 1");
                    $qU->execute([$email]);
                    if ($u = $qU->fetch()) {
                        $nomClient = trim($u['prenom'] . ' ' . $u['nom']);
                        $inits = initialsOf($u['prenom'], $u['nom']);
                    }
                }
            }
            $paiements[] = [
                'nom'     => $nomClient,
                'ref'     => $p['libelle'] ?? 'Paiement',
                'montant' => (float)$p['montant'],
                'inits'   => $inits,
                'couleur' => colorFromName($nomClient),
            ];
        }
    }
}
if (!$paiements) {
    $paiements = [['nom' => 'Aucun paiement', 'ref' => '—', 'montant' => 0, 'inits' => '—', 'couleur' => '#ccc']];
}

require __DIR__ . '/header.php';
?>

    <div class="toolbar">
      <select aria-label="Période">
        <option>Aujourd'hui</option><option>7 derniers jours</option><option selected>Ce mois-ci</option><option>Cette année</option>
      </select>
      <input type="date" aria-label="Du">
      <input type="date" aria-label="Au">
      <button class="btn-gold" type="button">＋ Nouvelle réservation</button>
    </div>

    <div class="page-title">
      <h1>Tableau de bord</h1>
      <div class="crumbs">Cérémonia › <b>Analyses</b></div>
    </div>

    <!-- Stats -->
    <section class="stats">
      <?php foreach ($stats as $s): ?>
      <div class="card stat">
        <div><strong><?= e($s['valeur']) ?></strong><span><?= e($s['label']) ?></span></div>
        <div class="s-ico"><?= $s['icone'] ?></div>
      </div>
      <?php endforeach; ?>
    </section>

    <!-- Graphique + zones -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution des revenus</h3>
          <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
            <div class="legend"><span><i style="background:#C9A227"></i>Revenus</span><span><i style="background:#E8D48B"></i>Objectif</span></div>
            <div class="seg" id="seg"><button type="button" data-n="3">3 mois</button><button type="button" data-n="6" class="on">6 mois</button></div>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="revChart" role="img" aria-label="Graphique des revenus par mois"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Zones d'intervention</h3><span style="font-size:.78rem;color:var(--gray)">Événements réalisés</span></div>
        <div class="card-body">
          <?php foreach ($zones as $z): ?>
          <div class="zone">
            <div class="zone-top"><span>📍 <?= e($z['ville']) ?></span><span><?= (int)$z['nb'] ?></span></div>
            <div class="bar"><i style="width:<?= round($z['nb'] / $max_zone * 100) ?>%"></i></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Tableau + donut + paiements -->
    <section class="row-3">
      <div class="card">
        <div class="card-head"><h3>Réservations récentes</h3><a href="reservations.php" style="font-size:.8rem;font-weight:700;color:var(--gold-deep)">Tout voir</a></div>
        <div class="card-body tbl-scroll">
          <table>
            <thead><tr><th>Client</th><th>Réf.</th><th>Acompte payé</th></tr></thead>
            <tbody>
              <?php foreach ($reservations as $r): ?>
              <tr>
                <td><div class="who"><span class="dot-av" style="background:<?= e($r['couleur']) ?>"><?= e($r['inits']) ?></span><?= e($r['client']) ?></div></td>
                <td class="ref"><?= e($r['ref']) ?></td>
                <td><div class="prog"><div class="bar"><i style="width:<?= (int)$r['progress'] ?>%"></i></div><b><?= (int)$r['progress'] ?>%</b></div></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Types d'événements</h3></div>
        <div class="card-body">
          <div class="donut-wrap">
            <canvas id="donutChart" role="img" aria-label="Répartition des types d'événements"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= (int)$total_events ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($types as $t): ?><span><i style="background:<?= e($t['couleur']) ?>"></i><?= e($t['label']) ?></span><?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Paiements récents</h3></div>
        <div class="card-body">
          <?php foreach ($paiements as $p): ?>
          <div class="pay">
            <span class="dot-av" style="background:<?= e($p['couleur']) ?>"><?= e($p['inits']) ?></span>
            <div class="pay-info"><h4><?= e($p['nom']) ?></h4><p><?= e($p['ref']) ?></p></div>
            <span class="pay-amt">+<?= number_format((float)$p['montant'], 0, ',', ' ') ?> €</span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php
ob_start(); ?>
(function () {
  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  var labels   = <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>;
  var revenus  = <?= json_encode($evolution['revenus']) ?>;
  var objectif = <?= json_encode($evolution['objectif']) ?>;

  var chart = new Chart(document.getElementById('revChart'), {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [
        { label: 'Revenus',  data: revenus,  backgroundColor: '#C9A227', borderRadius: 8, maxBarThickness: 34 },
        { label: 'Objectif', data: objectif, backgroundColor: '#E8D48B', borderRadius: 8, maxBarThickness: 34 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: { backgroundColor: '#2A1B3D', titleColor: '#E8D48B', padding: 12, cornerRadius: 10,
          callbacks: { label: function (c) { return ' ' + c.dataset.label + ' : ' + c.parsed.y.toLocaleString('fr-FR') + ' €'; } } }
      },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, grid: { color: '#E8E1D0' }, ticks: { maxTicksLimit: 6, callback: function (v) { return v.toLocaleString('fr-FR'); } } }
      }
    }
  });

  document.querySelectorAll('#seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      var n = parseInt(b.getAttribute('data-n'), 10);
      document.querySelectorAll('#seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
      chart.data.labels = labels.slice(-n);
      chart.data.datasets[0].data = revenus.slice(-n);
      chart.data.datasets[1].data = objectif.slice(-n);
      chart.update();
    });
  });

  new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($types, 'label'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{ data: <?= json_encode(array_column($types, 'nb')) ?>, backgroundColor: <?= json_encode(array_column($types, 'couleur')) ?>, borderWidth: 3, borderColor: '#fff', hoverOffset: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false },
      tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10 } } }
  });
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';