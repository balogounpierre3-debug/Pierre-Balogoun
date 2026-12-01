<?php
/* ============================================================
   admin/signalements.php — Retours & modération (admin)
   BDD : ceremonie — utilise uniquement les tables existantes
   Source : table `reservation` (+ prestataire)
   ============================================================ */
$page_title = 'Avis & signalements';
$load_chart = true;

require __DIR__ . '/header.php';
// $inscrit = PDO exposé par header.php

/* ============================================================
   1) STATISTIQUES GLOBALES (sur reservation)
   ============================================================ */
$row = $inscrit->query("
  SELECT
    COUNT(*)                                   AS total,
    SUM(statut = 'confirmee')                  AS confirmee,
    SUM(statut = 'en_attente')                 AS en_attente,
    SUM(statut = 'annulee')                    AS annulee,
    SUM(statut = 'refusee')                    AS refusee,
    SUM(statut = 'terminee')                   AS terminee,
    SUM(statut IN ('annulee','refusee'))       AS signale
  FROM reservation
")->fetch();

$stats = [
  ['label' => 'Retours clients',       'valeur' => number_format((int)$row['total'], 0, ',', ' '),
   'tendance' => 'réservations', 'icone' => '💬'],
  ['label' => 'Confirmées',            'valeur' => number_format((int)$row['confirmee'] + (int)$row['terminee'], 0, ',', ' '),
   'tendance' => 'traitées', 'icone' => '✅'],
  ['label' => 'Refusées / annulées',   'valeur' => number_format((int)$row['signale'], 0, ',', ' '),
   'tendance' => 'à modérer', 'icone' => '🚩'],
  ['label' => 'En attente',            'valeur' => number_format((int)$row['en_attente'], 0, ',', ' '),
   'tendance' => 'validation requise', 'icone' => '⏳'],
];

/* ============================================================
   2) ÉVOLUTION — 6 derniers mois (par date_evenement)
   ============================================================ */
$evolution = ['labels' => [], 'total' => [], 'confirmee' => [], 'signale' => []];
$mois_fr   = [1=>'Janv.',2=>'Févr.',3=>'Mars',4=>'Avr.',5=>'Mai',6=>'Juin',
              7=>'Juil.',8=>'Août',9=>'Sept.',10=>'Oct.',11=>'Nov.',12=>'Déc.'];

for ($i = 5; $i >= 0; $i--) {
  $ts    = strtotime("first day of -$i month");
  $start = date('Y-m-01', $ts);
  $end   = date('Y-m-t', $ts);
  $evolution['labels'][] = $mois_fr[(int)date('n', $ts)];

  $stmt = $inscrit->prepare("
    SELECT
      COUNT(*)                                 AS total,
      SUM(statut IN ('confirmee','terminee'))  AS confirmee,
      SUM(statut IN ('annulee','refusee'))     AS signale
    FROM reservation
    WHERE date_evenement BETWEEN :s AND :e
  ");
  $stmt->execute([':s' => $start, ':e' => $end]);
  $m = $stmt->fetch();

  $evolution['total'][]     = (int)($m['total']     ?? 0);
  $evolution['confirmee'][] = (int)($m['confirmee'] ?? 0);
  $evolution['signale'][]   = (int)($m['signale']   ?? 0);
}

/* ============================================================
   3) FILTRES + PAGINATION
   ============================================================ */
$filtres = [
  'tous'      => 'Tous',
  'confirmee' => 'Confirmées',
  'attente'   => 'En attente',
  'signale'   => 'Signalées',
  'annulee'   => 'Annulées',
];

$statut_actif = $_GET['statut'] ?? 'tous';
if (!array_key_exists($statut_actif, $filtres)) $statut_actif = 'tous';

$par_page      = 10;
$page_courante = max(1, (int)($_GET['page'] ?? 1));

$where  = '';
$params = [];
switch ($statut_actif) {
  case 'confirmee': $where = "WHERE r.statut IN ('confirmee','terminee')"; break;
  case 'attente':   $where = "WHERE r.statut = 'en_attente'";               break;
  case 'signale':   $where = "WHERE r.statut IN ('annulee','refusee')";     break;
  case 'annulee':   $where = "WHERE r.statut = 'annulee'";                  break;
}

/* Compteurs chips */
$counts = [
  'tous'      => (int)$row['total'],
  'confirmee' => (int)$row['confirmee'] + (int)$row['terminee'],
  'attente'   => (int)$row['en_attente'],
  'signale'   => (int)$row['signale'],
  'annulee'   => (int)$row['annulee'],
];

$stmt = $inscrit->prepare("SELECT COUNT(*) FROM reservation r $where");
$stmt->execute($params);
$total_lignes  = (int)$stmt->fetchColumn();
$total_pages   = max(1, (int)ceil($total_lignes / $par_page));
$page_courante = min($page_courante, $total_pages);
$offset        = ($page_courante - 1) * $par_page;

/* ============================================================
   4) LISTE PAGINÉE
   ============================================================ */
$sql = "
  SELECT r.id, r.date_evenement, r.heure_evenement, r.type_evenement,
         r.nb_invites, r.prenom, r.nom, r.email, r.message,
         r.prix_base, r.statut,
         p.nom_public, p.prenom AS p_prenom, p.nom AS p_nom
  FROM reservation r
  LEFT JOIN prestataire p ON p.id = r.prestataire_id
  $where
  ORDER BY r.date_evenement DESC, r.id DESC
  LIMIT :lim OFFSET :off
";
$stmt = $inscrit->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $par_page, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

/* Formatage */
$palette = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A', '#E8D48B'];

function temps_relatif(?string $dt): string {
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

$mois_court = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
               'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

$statut_map = [
  'en_attente' => ['label' => '⏳ En attente', 'filtre' => 'attente'],
  'confirmee'  => ['label' => '✅ Confirmée',  'filtre' => 'confirmee'],
  'terminee'   => ['label' => '✅ Terminée',   'filtre' => 'confirmee'],
  'annulee'    => ['label' => '🚩 Annulée',    'filtre' => 'signale'],
  'refusee'    => ['label' => '🚩 Refusée',    'filtre' => 'signale'],
];

$avis = [];
foreach ($rows as $r) {
  $auteur_prenom = $r['prenom'] ?? '';
  $auteur_nom    = $r['nom']    ?? '';
  $auteur        = trim($auteur_prenom . ' ' . $auteur_nom) ?: 'Client #' . $r['id'];
  $init_auteur   = mb_strtoupper(mb_substr($auteur_prenom, 0, 1) . mb_substr($auteur_nom, 0, 1)) ?: 'CL';

  $presta      = $r['nom_public'] ?: trim(($r['p_prenom'] ?? '') . ' ' . ($r['p_nom'] ?? '')) ?: 'Prestataire';
  $init_presta = mb_strtoupper(mb_substr($presta, 0, 2));

  $dt = new DateTime($r['date_evenement']);
  $date_event = $dt->format('j') . ' ' . $mois_court[(int)$dt->format('n')] . ' ' . $dt->format('Y');

  $st = $statut_map[$r['statut']] ?? ['label' => $r['statut'], 'filtre' => 'attente'];

  $avis[] = [
    'id'          => (int)$r['id'],
    'ref'         => 'RES-' . str_pad($r['id'], 4, '0', STR_PAD_LEFT),
    'auteur'      => $auteur,
    'initiales'   => $init_auteur,
    'presta'      => $presta,
    'init_presta' => $init_presta,
    'couleur'     => $palette[$r['id'] % count($palette)],
    'titre'       => $r['type_evenement'] ?: 'Réservation',
    'texte'       => $r['message'] ?: '(aucun message client)',
    'date'        => $date_event,
    'statut'      => $st['filtre'],
    'statut_db'   => $r['statut'],
    'statut_lib'  => $st['label'],
  ];
}

/* ============================================================
   5) RÉPARTITION PAR STATUT
   ============================================================ */
$distribution = [
  'Confirmée' => (int)$row['confirmee'],
  'Terminée'  => (int)$row['terminee'],
  'En attente'=> (int)$row['en_attente'],
  'Annulée'   => (int)$row['annulee'],
  'Refusée'   => (int)$row['refusee'],
];

/* ============================================================
   6) RÉPARTITION DES TYPES D'ÉVÉNEMENT (proxy des "raisons")
   ============================================================ */
$raisons = [];
$q = $inscrit->query("
  SELECT type_evenement, COUNT(*) AS nb
  FROM reservation
  GROUP BY type_evenement
  ORDER BY nb DESC
");
$palette_raison = ['#DC2626', '#C9A227', '#2A1B3D', '#8A6F26', '#6B7280'];
$i = 0;
foreach ($q->fetchAll() as $r) {
  $raisons[] = [
    'label'   => $r['type_evenement'] ?: 'Non précisé',
    'couleur' => $palette_raison[$i % count($palette_raison)],
    'nb'      => (int)$r['nb'],
  ];
  $i++;
}

/* ============================================================
   7) ALERTES DYNAMIQUES
   ============================================================ */
$alertes = [];

if ((int)$row['signale'] > 0) {
  $alertes[] = [
    'icone' => '🚩',
    'titre' => $row['signale'] . ' réservation' . ((int)$row['signale'] > 1 ? 's' : '') . ' annulée' . ((int)$row['signale'] > 1 ? 's' : '') . ' / refusée' . ((int)$row['signale'] > 1 ? 's' : ''),
    'desc'  => 'À examiner avec le prestataire.',
    'lien'  => '?statut=signale',
    'ton'   => 'bad',
  ];
}

if ((int)$row['en_attente'] > 0) {
  $alertes[] = [
    'icone' => '⏳',
    'titre' => $row['en_attente'] . ' réservation' . ((int)$row['en_attente'] > 1 ? 's' : '') . ' en attente',
    'desc'  => 'Validation manuelle requise.',
    'lien'  => '?statut=attente',
    'ton'   => 'warn',
  ];
}

if ((int)$row['confirmee'] + (int)$row['terminee'] > 0) {
  $alertes[] = [
    'icone' => '✅',
    'titre' => ((int)$row['confirmee'] + (int)$row['terminee']) . ' réservations validées',
    'desc'  => 'Traitement conforme.',
    'lien'  => '?statut=confirmee',
    'ton'   => 'ok',
  ];
}

function pagi_url_sig(string $statut, int $page): string {
  $q = ['statut' => $statut];
  if ($page > 1) $q['page'] = $page;
  return '?' . http_build_query($q);
}
?>

    <div class="page-title">
      <h1>Retours &amp; modération</h1>
      <div class="crumbs">Administration › <b>Retours clients</b></div>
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

    <!-- Graphique + Répartition -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution des réservations</h3>
          <div class="legend">
            <span><i style="background:#C9A227"></i>Total</span>
            <span><i style="background:#10B981"></i>Confirmées</span>
            <span><i style="background:#DC2626"></i>Annulées/Refusées</span>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="aviChart" role="img" aria-label="Évolution des réservations"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Répartition par statut</h3></div>
        <div class="card-body">
          <div class="dist-list">
            <?php
              $total_statuts = array_sum($distribution);
              foreach ($distribution as $label => $nb):
                $pct = $total_statuts > 0 ? ($nb / $total_statuts) * 100 : 0;
            ?>
              <div class="dist-row">
                <span class="dist-label"><?= e($label) ?></span>
                <div class="bar"><i style="width:<?= round($pct) ?>%"></i></div>
                <span class="dist-nb"><?= number_format($nb, 0, ',', ' ') ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="dist-foot">
            <strong><?= number_format($total_statuts, 0, ',', ' ') ?></strong> réservations au total
          </div>
        </div>
      </div>
    </section>

    <!-- Liste + types d'événement -->
    <section class="row-3">
      <div class="card" style="grid-column: span 2;">
        <div class="card-head">
          <h3>Retours &amp; modération</h3>
          <div class="filters-mini" id="aviFilters">
            <?php foreach ($filtres as $key => $label): ?>
              <a class="chip <?= $statut_actif === $key ? 'is-active' : '' ?>"
                 href="<?= e(pagi_url_sig($key, 1)) ?>">
                <?= e($label) ?> <b><?= (int)$counts[$key] ?></b>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-body tbl-scroll">
          <table id="aviTable">
            <thead>
              <tr>
                <th>Client</th>
                <th>Prestataire</th>
                <th>Événement</th>
                <th>Message</th>
                <th>Statut</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($avis as $a): ?>
              <tr data-statut="<?= e($a['statut']) ?>" data-id="<?= (int)$a['id'] ?>">
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:#2A1B3D"><?= e($a['initiales']) ?></span>
                    <div>
                      <strong><?= e($a['auteur']) ?></strong>
                      <div class="muted" style="font-size:.72rem"><?= e($a['ref']) ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:<?= e($a['couleur']) ?>"><?= e($a['init_presta']) ?></span>
                    <div><strong><?= e($a['presta']) ?></strong></div>
                  </div>
                </td>
                <td class="muted" style="font-size:.8rem"><?= e($a['date']) ?></td>
                <td class="avis-cell">
                  <strong><?= e($a['titre']) ?></strong>
                  <p class="muted avis-txt"><?= e($a['texte']) ?></p>
                </td>
                <td>
                  <span class="badge st-<?= e($a['statut']) ?>"><?= e($a['statut_lib']) ?></span>
                </td>
                <td>
                  <div class="row-actions">
                    <?php if ($a['statut_db'] === 'en_attente'): ?>
                      <button type="button" class="ic ok" data-a="confirmer" data-id="<?= (int)$a['id'] ?>" title="Confirmer">✓</button>
                      <button type="button" class="ic no" data-a="refuser"   data-id="<?= (int)$a['id'] ?>" title="Refuser">✕</button>
                    <?php elseif ($a['statut_db'] === 'confirmee' || $a['statut_db'] === 'terminee'): ?>
                      <button type="button" class="ic no" data-a="annuler" data-id="<?= (int)$a['id'] ?>" title="Annuler">✕</button>
                    <?php else: ?>
                      <span class="muted" style="font-size:.72rem">—</span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($avis)): ?>
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">Aucune réservation dans cette catégorie.</td></tr>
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
              <a class="pagi-btn" href="<?= e(pagi_url_sig($statut_actif, $page_courante - 1)) ?>">‹</a>
            <?php else: ?>
              <span class="pagi-btn is-disabled">‹</span>
            <?php endif; ?>

            <?php
              $start = max(1, $page_courante - 2);
              $end   = min($total_pages, $page_courante + 2);
              if ($start > 1) {
                echo '<a class="pagi-btn" href="' . e(pagi_url_sig($statut_actif, 1)) . '">1</a>';
                if ($start > 2) echo '<span class="pagi-dots">…</span>';
              }
              for ($p = $start; $p <= $end; $p++) {
                $cls = $p === $page_courante ? 'pagi-btn is-active' : 'pagi-btn';
                echo '<a class="' . $cls . '" href="' . e(pagi_url_sig($statut_actif, $p)) . '">' . $p . '</a>';
              }
              if ($end < $total_pages) {
                if ($end < $total_pages - 1) echo '<span class="pagi-dots">…</span>';
                echo '<a class="pagi-btn" href="' . e(pagi_url_sig($statut_actif, $total_pages)) . '">' . $total_pages . '</a>';
              }
            ?>

            <?php if ($page_courante < $total_pages): ?>
              <a class="pagi-btn" href="<?= e(pagi_url_sig($statut_actif, $page_courante + 1)) ?>">›</a>
            <?php else: ?>
              <span class="pagi-btn is-disabled">›</span>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head"><h3>Types d'événement</h3></div>
        <div class="card-body">
          <?php if (empty($raisons)): ?>
            <p class="muted" style="text-align:center;padding:20px">Aucune donnée.</p>
          <?php else: ?>
          <div class="donut-wrap">
            <canvas id="raisonChart" role="img" aria-label="Répartition des types d'événement"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= array_sum(array_column($raisons, 'nb')) ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($raisons as $r): ?>
              <span><i style="background:<?= e($r['couleur']) ?>"></i><?= e($r['label']) ?> (<?= (int)$r['nb'] ?>)</span>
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

  .avis-cell { max-width: 320px; }
  .avis-cell strong { display: block; font-size: .86rem; margin-bottom: 3px; }
  .avis-txt {
    font-size: .8rem; line-height: 1.4;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden; white-space: normal;
  }

  .badge.st-confirmee { background: rgba(16,185,129,.14);  color: #047857; }
  .badge.st-attente   { background: rgba(201,162,39,.2);   color: var(--gold-deep); }
  .badge.st-signale   { background: rgba(220,38,38,.12);   color: #B91C1C; }

  .row-actions { display: flex; gap: 6px; }
  .ic { width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: .9rem; font-weight: 800; transition: all .2s ease; }
  .ic.ok:hover { background: #10B981; border-color: #10B981; color: #fff; }
  .ic.no:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
  .ic:hover { background: var(--champagne); border-color: var(--gold); }

  .pagination {
    display: flex; justify-content: space-between; align-items: center;
    gap: 12px; padding: 14px 16px; border-top: 1px solid var(--border); flex-wrap: wrap;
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

  .dist-list { display: grid; gap: 10px; margin-bottom: 16px; }
  .dist-row { display: grid; grid-template-columns: 90px 1fr 56px; gap: 10px; align-items: center; font-size: .82rem; }
  .dist-label { color: var(--gold-deep); font-weight: 800; font-size: .78rem; }
  .dist-nb { text-align: right; color: var(--gray); font-weight: 700; font-size: .78rem; }
  .dist-foot {
    text-align: center; padding-top: 12px; border-top: 1px solid var(--border);
    font-size: .82rem; color: var(--gray);
  }
  .dist-foot strong { color: var(--dark); }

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
  /* ---------- Actions modération (AJAX) ---------- */
  var table = document.getElementById('aviTable');
  if (table) {
    table.addEventListener('click', function (e) {
      var b = e.target.closest('[data-a]'); if (!b) return;
      var action = b.getAttribute('data-a');
      var id     = b.getAttribute('data-id');

      if (action === 'refuser' && !confirm('Refuser cette réservation ?')) return;
      if (action === 'annuler' && !confirm('Annuler cette réservation ?')) return;

      fetch('signalements_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=' + encodeURIComponent(action) + '&id=' + encodeURIComponent(id)
      })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) { window.toast(res.msg || 'Erreur'); return; }
        window.toast(res.msg || 'Mis à jour');
        setTimeout(function () { window.location.reload(); }, 500);
      })
      .catch(function () { window.toast('Erreur réseau'); });
    });
  }

  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  /* ---------- Évolution ---------- */
  new Chart(document.getElementById('aviChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        { label: 'Total', data: <?= json_encode($evolution['total']) ?>,
          borderColor: '#C9A227', backgroundColor: 'rgba(201,162,39,.12)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#C9A227', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Confirmées', data: <?= json_encode($evolution['confirmee']) ?>,
          borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,.10)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#10B981', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Annulées/Refusées', data: <?= json_encode($evolution['signale']) ?>,
          borderColor: '#DC2626', backgroundColor: 'rgba(220,38,38,.10)', tension: .35, borderWidth: 3, fill: true,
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

  /* ---------- Donut types événement ---------- */
  var elR = document.getElementById('raisonChart');
  if (elR) {
    new Chart(elR, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($raisons, 'label'), JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
          data: <?= json_encode(array_column($raisons, 'nb')) ?>,
          backgroundColor: <?= json_encode(array_column($raisons, 'couleur')) ?>,
          borderWidth: 3, borderColor: '#fff', hoverOffset: 6
        }]
      },
      options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10 } } }
    });
  }
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';