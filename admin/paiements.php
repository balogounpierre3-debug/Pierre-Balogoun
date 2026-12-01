<?php
/* ============================================================
   admin/paiements.php — Paiements & commissions (admin)
   Les données ci-dessous seront remplacées par la base de données.
   ============================================================ */
$page_title = 'Paiements & commissions';
$load_chart = true;                 // charge Chart.js dans header.php

require __DIR__ . '/header.php';    // ← en-tête + menu admin + ouverture de <main>

/* ============================================================
   DONNÉES SIMULÉES
   ============================================================ */

$stats = [
  ['label' => 'Volume du mois',        'valeur' => '28 450 €', 'tendance' => '+24 % vs sept.', 'icone' => '💶'],
  ['label' => 'Commissions perçues',   'valeur' => '2 845 €',  'tendance' => '+24 % vs sept.', 'icone' => '💰'],
  ['label' => 'En attente de versement','valeur' => '6 120 €', 'tendance' => '12 prestataires', 'icone' => '⏳'],
  ['label' => 'Litiges ouverts',       'valeur' => '2',       'tendance' => '-1 vs sept.',    'icone' => '⚠️'],
];

$evolution = [
  'labels'       => ['Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.'],
  'volume'       => [18400, 21200, 24600, 28900, 27400, 28450],
  'commissions'  => [1840, 2120, 2460, 2890, 2740, 2845],
  'versements'   => [14200, 17800, 20100, 24500, 22000, 22330],
];

$filtres = [
  'tous'      => 'Tous',
  'paye'      => 'Payés',
  'attente'   => 'En attente',
  'litige'    => 'Litiges',
  'rembourse' => 'Remboursés',
];

$paiements = [
  [
    'ref'        => 'PAY-2041',
    'client'     => 'Aline Bernard',
    'init_client'=> 'AB',
    'presta'     => 'DJ Marcus',
    'init_presta'=> 'DM',
    'event'      => 'Mariage · 28 nov. 2026',
    'montant'    => 650,
    'commission' => 65,
    'net'        => 585,
    'methode'    => 'Carte bancaire',
    'statut'     => 'paye',
    'lib'        => 'Payé',
    'date'       => '15 nov. 2026',
    'couleur'    => '#C9A227',
  ],
  [
    'ref'        => 'PAY-2040',
    'client'     => 'Sophie Laurent',
    'init_client'=> 'SL',
    'presta'     => 'Traiteur Saveurs',
    'init_presta'=> 'TS',
    'event'      => 'Mariage · 5 déc. 2026',
    'montant'    => 1800,
    'commission' => 180,
    'net'        => 1620,
    'methode'    => 'Virement',
    'statut'     => 'paye',
    'lib'        => 'Payé',
    'date'       => '12 nov. 2026',
    'couleur'    => '#2A1B3D',
  ],
  [
    'ref'        => 'PAY-2039',
    'client'     => 'Camille Moreau',
    'init_client'=> 'CM',
    'presta'     => 'DJ Marcus',
    'init_presta'=> 'DM',
    'event'      => 'Mariage · 14 nov. 2026',
    'montant'    => 650,
    'commission' => 65,
    'net'        => 585,
    'methode'    => 'Carte bancaire',
    'statut'     => 'attente',
    'lib'        => 'En attente',
    'date'       => 'Prévu 20 nov.',
    'couleur'    => '#C9A227',
  ],
  [
    'ref'        => 'PAY-2038',
    'client'     => 'Julien Petit',
    'init_client'=> 'JP',
    'presta'     => 'Studio Pixel',
    'init_presta'=> 'SP',
    'event'      => 'Anniversaire · 24 oct. 2026',
    'montant'    => 450,
    'commission' => 45,
    'net'        => 405,
    'methode'    => 'Carte bancaire',
    'statut'     => 'litige',
    'lib'        => 'Litige',
    'date'       => '24 oct. 2026',
    'couleur'    => '#8A6F26',
  ],
  [
    'ref'        => 'PAY-2037',
    'client'     => 'Paul Girard',
    'init_client'=> 'PG',
    'presta'     => 'Déco Élégance',
    'init_presta'=> 'DE',
    'event'      => 'Anniversaire · 10 oct. 2026',
    'montant'    => 700,
    'commission' => 70,
    'net'        => 630,
    'methode'    => 'Carte bancaire',
    'statut'     => 'rembourse',
    'lib'        => 'Remboursé',
    'date'       => '10 oct. 2026',
    'couleur'    => '#3E2A5A',
  ],
  [
    'ref'        => 'PAY-2036',
    'client'     => 'Marie Dupont',
    'init_client'=> 'MD',
    'presta'     => 'Studio Lumière',
    'init_presta'=> 'SL',
    'event'      => 'Mariage · 2 nov. 2026',
    'montant'    => 950,
    'commission' => 95,
    'net'        => 855,
    'methode'    => 'Virement',
    'statut'     => 'paye',
    'lib'        => 'Payé',
    'date'       => '30 oct. 2026',
    'couleur'    => '#2A1B3D',
  ],
  [
    'ref'        => 'PAY-2035',
    'client'     => 'Lucas Martin',
    'init_client'=> 'LM',
    'presta'     => 'Orchestre Jazz Live',
    'init_presta'=> 'OJ',
    'event'      => 'Gala · 18 déc. 2026',
    'montant'    => 2200,
    'commission' => 220,
    'net'        => 1980,
    'methode'    => 'Virement',
    'statut'     => 'attente',
    'lib'        => 'En attente',
    'date'       => 'Prévu 25 nov.',
    'couleur'    => '#2A1B3D',
  ],
  [
    'ref'        => 'PAY-2034',
    'client'     => 'Nadia Benali',
    'init_client'=> 'NB',
    'presta'     => 'Fleurs & Co',
    'init_presta'=> 'FC',
    'event'      => 'Mariage · 30 nov. 2026',
    'montant'    => 380,
    'commission' => 38,
    'net'        => 342,
    'methode'    => 'Carte bancaire',
    'statut'     => 'paye',
    'lib'        => 'Payé',
    'date'       => '28 oct. 2026',
    'couleur'    => '#3E2A5A',
  ],
];

$counts = [
  'tous'      => count($paiements),
  'paye'      => 0,
  'attente'   => 0,
  'litige'    => 0,
  'rembourse' => 0,
];
foreach ($paiements as $p) {
  if (isset($counts[$p['statut']])) $counts[$p['statut']]++;
}

$top_prestataires = [
  ['nom' => 'Traiteur Saveurs', 'init' => 'TS', 'revenu' => 48200, 'commission' => 4820, 'couleur' => '#2A1B3D'],
  ['nom' => 'DJ Marcus',        'init' => 'DM', 'revenu' => 21400, 'commission' => 2140, 'couleur' => '#C9A227'],
  ['nom' => 'Déco Élégance',    'init' => 'DE', 'revenu' => 17300, 'commission' => 1730, 'couleur' => '#3E2A5A'],
  ['nom' => 'Studio Pixel',     'init' => 'SP', 'revenu' => 15800, 'commission' => 1580, 'couleur' => '#8A6F26'],
];

$methodes = [
  ['label' => 'Carte bancaire', 'nb' => 62, 'montant' => 18450, 'couleur' => '#C9A227'],
  ['label' => 'Virement',       'nb' => 18, 'montant' => 8600,  'couleur' => '#2A1B3D'],
  ['label' => 'PayPal',         'nb' => 6,  'montant' => 1400,  'couleur' => '#8A6F26'],
];
$total_montant = array_sum(array_column($methodes, 'montant'));

$alertes = [
  ['icone' => '⚠️', 'titre' => '2 litiges ouverts',              'desc' => 'Réservations contestées par des clients.',       'lien' => '#', 'ton' => 'bad'],
  ['icone' => '⏳', 'titre' => '12 versements à effectuer',      'desc' => 'Prestataires en attente de paiement.',          'lien' => '#', 'ton' => 'warn'],
  ['icone' => '✅', 'titre' => 'Tous les paiements du mois réglés','desc' => 'Aucun impayé côté client.',                    'lien' => '#', 'ton' => 'ok'],
];
?>

    <div class="page-title">
      <h1>Paiements &amp; commissions</h1>
      <div class="crumbs">Administration › <b>Paiements</b></div>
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

    <!-- Graphique + Méthodes de paiement -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Flux financiers</h3>
          <div class="legend">
            <span><i style="background:#C9A227"></i>Volume</span>
            <span><i style="background:#10B981"></i>Commissions</span>
            <span><i style="background:#2A1B3D"></i>Versements</span>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="payChart" role="img" aria-label="Flux financiers mensuels"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Méthodes de paiement</h3></div>
        <div class="card-body">
          <div class="donut-wrap">
            <canvas id="methodeChart" role="img" aria-label="Répartition des méthodes de paiement"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= number_format($total_montant, 0, ',', ' ') ?> €</strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($methodes as $m): ?>
              <span><i style="background:<?= e($m['couleur']) ?>"></i><?= e($m['label']) ?> (<?= (int)$m['nb'] ?>)</span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- Liste des paiements + Top prestataires -->
    <section class="row-3">
      <div class="card" style="grid-column: span 2;">
        <div class="card-head">
          <h3>Derniers paiements</h3>
          <div class="filters-mini" id="payFilters">
            <?php foreach ($filtres as $key => $label): ?>
              <button type="button" class="chip <?= $key === 'tous' ? 'is-active' : '' ?>" data-filter="<?= e($key) ?>">
                <?= e($label) ?> <b><?= (int)$counts[$key] ?></b>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-body tbl-scroll">
          <table id="payTable">
            <thead>
              <tr>
                <th>Réf.</th>
                <th>Client</th>
                <th>Prestataire</th>
                <th>Montant</th>
                <th>Commission</th>
                <th>Net prestataire</th>
                <th>Méthode</th>
                <th>Statut</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($paiements as $p): ?>
              <tr data-statut="<?= e($p['statut']) ?>" data-id="<?= e($p['ref']) ?>">
                <td class="muted"><?= e($p['ref']) ?></td>
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:#2A1B3D"><?= e($p['init_client']) ?></span>
                    <div><strong><?= e($p['client']) ?></strong></div>
                  </div>
                </td>
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:<?= e($p['couleur']) ?>"><?= e($p['init_presta']) ?></span>
                    <div>
                      <strong><?= e($p['presta']) ?></strong>
                      <div class="muted" style="font-size:.72rem"><?= e($p['event']) ?></div>
                    </div>
                  </div>
                </td>
                <td><strong><?= number_format($p['montant'], 0, ',', ' ') ?> €</strong></td>
                <td><strong style="color:var(--gold-deep)"><?= number_format($p['commission'], 0, ',', ' ') ?> €</strong></td>
                <td><?= number_format($p['net'], 0, ',', ' ') ?> €</td>
                <td class="muted"><?= e($p['methode']) ?></td>
                <td>
                  <?php
                    $statusLabel = match($p['statut']) {
                      'paye'      => '✅ Payé',
                      'attente'   => '⏳ En attente',
                      'litige'    => '⚠️ Litige',
                      'rembourse' => '↩️ Remboursé',
                      default     => $p['statut'],
                    };
                  ?>
                  <span class="badge st-<?= e($p['statut']) ?>"><?= $statusLabel ?></span>
                  <div class="muted" style="font-size:.72rem;margin-top:2px;"><?= e($p['date']) ?></div>
                </td>
                <td>
                  <div class="row-actions">
                    <button type="button" class="ic" data-a="see" data-id="<?= e($p['ref']) ?>" title="Voir le détail">👁</button>
                    <?php if ($p['statut'] === 'attente'): ?>
                      <button type="button" class="ic ok" data-a="valider" data-id="<?= e($p['ref']) ?>" title="Valider le versement">✓</button>
                      <button type="button" class="ic no" data-a="refuser" data-id="<?= e($p['ref']) ?>" title="Refuser">✕</button>
                    <?php elseif ($p['statut'] === 'litige'): ?>
                      <button type="button" class="ic ok" data-a="resoudre" data-id="<?= e($p['ref']) ?>" title="Résoudre le litige">✓</button>
                      <button type="button" class="ic no" data-a="rembourser" data-id="<?= e($p['ref']) ?>" title="Rembourser">↩</button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="tbl-empty" id="payEmpty" hidden>🔍 Aucun paiement dans cette catégorie.</div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>🏆 Top prestataires</h3></div>
        <div class="card-body">
          <?php foreach ($top_prestataires as $i => $t): ?>
          <div class="toprow">
            <span class="rank"><?= $i + 1 ?></span>
            <span class="dot-av" style="background:<?= e($t['couleur']) ?>"><?= e($t['init']) ?></span>
            <div class="top-info">
              <h4><?= e($t['nom']) ?></h4>
              <p>Comm. <?= number_format($t['commission'], 0, ',', ' ') ?> €</p>
            </div>
            <span class="top-amt"><?= number_format($t['revenu'], 0, ',', ' ') ?> €</span>
          </div>
          <?php endforeach; ?>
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
  /* ---------- Styles propres à la page paiements admin ---------- */
  .filters-mini { display: flex; gap: 6px; flex-wrap: wrap; }
  .chip {
    padding: 6px 12px; border-radius: 999px; border: 1px solid var(--border);
    background: transparent; font-family: inherit; font-size: .78rem; font-weight: 700;
    color: var(--gray); cursor: pointer; transition: all .2s ease;
    display: inline-flex; align-items: center; gap: 6px;
  }
  .chip:hover { background: var(--champagne); color: var(--gold-deep); border-color: var(--gold-light); }
  .chip.is-active { background: var(--dark); color: #fff; border-color: var(--dark); }
  .chip b { font-size: .72rem; font-weight: 800; padding: 1px 7px; border-radius: 999px; background: var(--border); color: var(--gray); }
  .chip.is-active b { background: var(--gold); color: var(--dark); }

  .cell-user { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .cell-user > div { min-width: 0; }
  .cell-user strong { display: block; font-size: .86rem; }
  .cell-user .muted { font-size: .74rem; }

  .badge.st-paye      { background: rgba(16,185,129,.14);  color: #047857; }
  .badge.st-attente   { background: rgba(201,162,39,.2);   color: var(--gold-deep); }
  .badge.st-litige    { background: rgba(220,38,38,.12);   color: #B91C1C; }
  .badge.st-rembourse { background: rgba(107,114,128,.14); color: var(--gray); }

  .row-actions { display: flex; gap: 6px; }
  .ic { width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: .9rem; font-weight: 800; transition: all .2s ease; }
  .ic.ok:hover { background: #10B981; border-color: #10B981; color: #fff; }
  .ic.no:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
  .ic:hover { background: var(--champagne); border-color: var(--gold); }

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
  .donut-center strong { font-size: 1.2rem; line-height: 1.1; }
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
/* JS propre à cette page — inséré par footer.php */
ob_start(); ?>
(function () {
  /* ---------- Filtres de la table ---------- */
  var filterBtns = document.querySelectorAll('#payFilters .chip');
  var rows       = document.querySelectorAll('#payTable tbody tr');
  var empty      = document.getElementById('payEmpty');

  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var f = btn.getAttribute('data-filter');
      filterBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });

      var visible = 0;
      rows.forEach(function (row) {
        var st = row.getAttribute('data-statut');
        var match = (f === 'tous') || (st === f);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      empty.hidden = visible !== 0;
    });
  });

  /* ---------- Actions sur les lignes ---------- */
  document.getElementById('payTable').addEventListener('click', function (e) {
    var b = e.target.closest('[data-a]'); if (!b) return;
    var action = b.getAttribute('data-a');
    var ref    = b.getAttribute('data-id');
    var row    = b.closest('tr');
    var badge  = row.querySelector('.badge');
    var actions = row.querySelector('.row-actions');

    if (action === 'valider') {
      badge.className = 'badge st-paye';
      badge.textContent = '✅ Payé';
      row.setAttribute('data-statut', 'paye');
      actions.innerHTML = '<button type="button" class="ic" data-a="see" data-id="' + ref + '" title="Voir le détail">👁</button>';
      window.toast(ref + ' validé et versé');
    }
    else if (action === 'refuser') {
      if (!confirm('Refuser le paiement ' + ref + ' ?')) return;
      badge.className = 'badge st-rembourse';
      badge.textContent = '↩️ Remboursé';
      row.setAttribute('data-statut', 'rembourse');
      actions.innerHTML = '<button type="button" class="ic" data-a="see" data-id="' + ref + '" title="Voir le détail">👁</button>';
      window.toast(ref + ' refusé');
    }
    else if (action === 'resoudre') {
      badge.className = 'badge st-paye';
      badge.textContent = '✅ Payé';
      row.setAttribute('data-statut', 'paye');
      actions.innerHTML = '<button type="button" class="ic" data-a="see" data-id="' + ref + '" title="Voir le détail">👁</button>';
      window.toast('Litige ' + ref + ' résolu');
    }
    else if (action === 'rembourser') {
      if (!confirm('Rembourser le client pour ' + ref + ' ?')) return;
      badge.className = 'badge st-rembourse';
      badge.textContent = '↩️ Remboursé';
      row.setAttribute('data-statut', 'rembourse');
      actions.innerHTML = '<button type="button" class="ic" data-a="see" data-id="' + ref + '" title="Voir le détail">👁</button>';
      window.toast('Client remboursé pour ' + ref);
    }
    else if (action === 'see') {
      window.toast('Ouverture du détail ' + ref + '…');
    }
  });

  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  /* ---------- Flux financiers ---------- */
  new Chart(document.getElementById('payChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        { label: 'Volume',      data: <?= json_encode($evolution['volume']) ?>,      borderColor: '#C9A227', backgroundColor: 'rgba(201,162,39,.12)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#C9A227', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Commissions', data: <?= json_encode($evolution['commissions']) ?>, borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,.10)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#10B981', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Versements',  data: <?= json_encode($evolution['versements']) ?>,  borderColor: '#2A1B3D', backgroundColor: 'rgba(42,27,61,.08)',   tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#2A1B3D', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
      plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', titleColor: '#E8D48B', padding: 12, cornerRadius: 10,
        callbacks: { label: function (c) { return ' ' + c.parsed.y.toLocaleString('fr-FR') + ' €'; } } } },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, grid: { color: '#E8E1D0' }, ticks: { maxTicksLimit: 6, callback: function (v) { return (v / 1000) + ' k€'; } } }
      }
    }
  });

  /* ---------- Donut méthodes ---------- */
  new Chart(document.getElementById('methodeChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($methodes, 'label'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode(array_column($methodes, 'montant')) ?>,
        backgroundColor: <?= json_encode(array_column($methodes, 'couleur')) ?>,
        borderWidth: 3, borderColor: '#fff', hoverOffset: 6
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2A1B3D', padding: 10, cornerRadius: 10,
      callbacks: { label: function (c) { return ' ' + c.parsed.toLocaleString('fr-FR') + ' €'; } } } } }
  });
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';    // ← pied de page + fermeture de <main> + scripts