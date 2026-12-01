<?php
/* ============================================================
   admin/index.php — Tableau de bord de l'administration
   Version dynamique 100 % basée sur les tables existantes :
   categorie, prestataire, prestation, prestation_image,
   reservation, utilisateurs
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

function human_diff(string $datetime): string {
    $ts = strtotime($datetime);
    if ($ts === false) return '';
    $diff = time() - $ts;
    if ($diff < 60)     return "À l'instant";
    if ($diff < 3600)   return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400)  return 'Il y a ' . floor($diff / 3600) . ' h';
    if ($diff < 172800) return 'Hier';
    return 'Il y a ' . floor($diff / 86400) . ' jours';
}

require __DIR__ . '/header.php';

if (!isset($inscrit) || !($inscrit instanceof PDO)) {
    echo '<div class="card"><div class="card-body"><p><strong>Erreur :</strong> connexion BDD ($inscrit) indisponible.</p></div></div>';
    require __DIR__ . '/footer.php';
    exit;
}

/* ============================================================
   1) STATISTIQUES
   ============================================================ */
$total_prestataires    = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire")->fetchColumn();
$prestataires_valides  = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut='valide'")->fetchColumn();
$prestataires_ce_mois  = (int)$inscrit->query(
    "SELECT COUNT(*) FROM prestataire
     WHERE statut='valide'
       AND YEAR(created_at)=YEAR(NOW()) AND MONTH(created_at)=MONTH(NOW())"
)->fetchColumn();

$total_clients   = (int)$inscrit->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$clients_ce_mois = (int)$inscrit->query(
    "SELECT COUNT(*) FROM utilisateurs
     WHERE YEAR(date_inscription)=YEAR(NOW()) AND MONTH(date_inscription)=MONTH(NOW())"
)->fetchColumn();

$reservations_mois = (int)$inscrit->query(
    "SELECT COUNT(*) FROM reservation
     WHERE YEAR(date_evenement)=YEAR(NOW()) AND MONTH(date_evenement)=MONTH(NOW())"
)->fetchColumn();

$reservations_prev_mois = (int)$inscrit->query(
    "SELECT COUNT(*) FROM reservation
     WHERE date_evenement >= DATE_FORMAT(NOW() - INTERVAL 1 MONTH, '%Y-%m-01')
       AND date_evenement <  DATE_FORMAT(NOW(), '%Y-%m-01')"
)->fetchColumn();

$evol_reserv = $reservations_prev_mois > 0
    ? (int)round(($reservations_mois - $reservations_prev_mois) / $reservations_prev_mois * 100)
    : ($reservations_mois > 0 ? 100 : 0);

$ca_mois = (float)$inscrit->query(
    "SELECT COALESCE(SUM(prix_base),0) FROM reservation
     WHERE statut IN ('confirmee','terminee')
       AND YEAR(date_evenement)=YEAR(NOW()) AND MONTH(date_evenement)=MONTH(NOW())"
)->fetchColumn();
$commission_mois = $ca_mois * 0.10;

$ca_prev = (float)$inscrit->query(
    "SELECT COALESCE(SUM(prix_base),0) FROM reservation
     WHERE statut IN ('confirmee','terminee')
       AND date_evenement >= DATE_FORMAT(NOW() - INTERVAL 1 MONTH, '%Y-%m-01')
       AND date_evenement <  DATE_FORMAT(NOW(), '%Y-%m-01')"
)->fetchColumn();
$commission_prev = $ca_prev * 0.10;

$evol_comm = $commission_prev > 0
    ? (int)round(($commission_mois - $commission_prev) / $commission_prev * 100)
    : ($commission_mois > 0 ? 100 : 0);

$stats = [
  ['label' => 'Prestataires actifs',  'valeur' => number_format($prestataires_valides, 0, ',', ' '),
   'tendance' => ($prestataires_ce_mois > 0 ? '+' : '') . $prestataires_ce_mois . ' ce mois', 'icone' => '🎧'],
  ['label' => 'Clients inscrits',     'valeur' => number_format($total_clients, 0, ',', ' '),
   'tendance' => ($clients_ce_mois > 0 ? '+' : '') . $clients_ce_mois . ' ce mois', 'icone' => '👥'],
  ['label' => 'Réservations du mois', 'valeur' => number_format($reservations_mois, 0, ',', ' '),
   'tendance' => ($evol_reserv >= 0 ? '+' : '') . $evol_reserv . ' % vs mois -1', 'icone' => '📅'],
  ['label' => 'Commissions estimées', 'valeur' => number_format($commission_mois, 0, ',', ' ') . ' FCFA',
   'tendance' => ($evol_comm >= 0 ? '+' : '') . $evol_comm . ' % vs mois -1', 'icone' => '💶'],
];

/* ============================================================
   2) ÉVOLUTION SUR 6 MOIS
   - 3 séries : Clients / Prestataires / Réservations
   ============================================================ */
$mois_fr = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];

/* Clients inscrits par mois */
$stmt = $inscrit->prepare(
    "SELECT YEAR(date_inscription) y, MONTH(date_inscription) m, COUNT(*) n
     FROM utilisateurs
     WHERE date_inscription >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY y, m"
);
$stmt->execute();
$mapClients = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mapClients[$r['y'] . '-' . $r['m']] = (int)$r['n'];
}

/* Prestataires validés par mois */
$stmt = $inscrit->prepare(
    "SELECT YEAR(created_at) y, MONTH(created_at) m, COUNT(*) n
     FROM prestataire
     WHERE statut = 'valide'
       AND created_at >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY y, m"
);
$stmt->execute();
$mapPresta = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mapPresta[$r['y'] . '-' . $r['m']] = (int)$r['n'];
}

/* Réservations par mois */
$stmt = $inscrit->prepare(
    "SELECT YEAR(date_evenement) y, MONTH(date_evenement) m, COUNT(*) n
     FROM reservation
     WHERE date_evenement >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY y, m"
);
$stmt->execute();
$mapReserv = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $mapReserv[$r['y'] . '-' . $r['m']] = (int)$r['n'];
}

$labels          = [];
$serie_clients   = [];
$serie_prestas   = [];
$serie_reserv    = [];

for ($i = 5; $i >= 0; $i--) {
    $ts  = strtotime("first day of -$i month");
    $y   = (int)date('Y', $ts);
    $m   = (int)date('n', $ts);
    $key = "$y-$m";
    $labels[]        = $mois_fr[$m] . '.';
    $serie_clients[] = $mapClients[$key] ?? 0;
    $serie_prestas[] = $mapPresta[$key]  ?? 0;
    $serie_reserv[]  = $mapReserv[$key]  ?? 0;
}

$evolution = [
  'labels'        => $labels,
  'clients'       => $serie_clients,
  'prestataires'  => $serie_prestas,
  'reservations'  => $serie_reserv,
];

/* ============================================================
   3) PRESTATAIRES À VALIDER
   ============================================================ */
$a_valider = [];
$rows = $inscrit->query(
    "SELECT id, nom_public, prenom, nom, localisation, statut, created_at
     FROM prestataire
     WHERE statut IN ('en_attente','incomplet')
     ORDER BY created_at DESC
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

$palette = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A', '#E8D48B', '#6B4423'];
foreach ($rows as $i => $r) {
    $nom = trim($r['nom_public'] ?: ($r['prenom'] . ' ' . $r['nom']));
    if ($nom === '') $nom = 'Prestataire #' . $r['id'];
    $ville = $r['localisation'] ?: '—';
    $ville = trim(explode(',', $ville)[0]);
    $a_valider[] = [
        'id'        => (int)$r['id'],
        'nom'       => $nom,
        'categorie' => $r['statut'] === 'en_attente' ? 'En attente de validation' : 'Profil incomplet',
        'ville'     => $ville,
        'date'      => human_diff($r['created_at']),
        'couleur'   => $palette[$i % count($palette)],
    ];
}

/* ============================================================
   4) DERNIÈRES RÉSERVATIONS
   ============================================================ */
$libelles_statut = [
    'en_attente' => ['pending',   'En attente'],
    'confirmee'  => ['confirmed', 'Confirmée'],
    'refusee'    => ['cancelled', 'Refusée'],
    'annulee'    => ['cancelled', 'Annulée'],
    'terminee'   => ['confirmed', 'Terminée'],
];

$reservations = [];
$rows = $inscrit->query(
    "SELECT r.id, r.utilisateur_id, r.prestataire_id, r.date_evenement, r.prix_base, r.statut,
            u.prenom AS u_prenom, u.nom AS u_nom,
            p.nom_public, p.prenom AS p_prenom, p.nom AS p_nom
     FROM reservation r
     LEFT JOIN utilisateurs u ON u.id = r.utilisateur_id
     LEFT JOIN prestataire p ON p.id = r.prestataire_id
     ORDER BY r.id DESC
     LIMIT 8"
)->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $r) {
    $client = trim(($r['u_prenom'] ?? '') . ' ' . ($r['u_nom'] ?? '')) ?: 'Client #' . $r['utilisateur_id'];
    $presta = trim(($r['nom_public'] ?? '') ?: (($r['p_prenom'] ?? '') . ' ' . ($r['p_nom'] ?? ''))) ?: 'Prestataire #' . $r['prestataire_id'];
    [$statut, $lib] = $libelles_statut[$r['statut']] ?? ['pending', $r['statut']];
    $reservations[] = [
        'ref'     => 'RES-' . str_pad((string)$r['id'], 4, '0', STR_PAD_LEFT),
        'client'  => $client,
        'presta'  => $presta,
        'date'    => date('d M Y', strtotime($r['date_evenement'])),
        'montant' => (float)$r['prix_base'],
        'statut'  => $statut,
        'lib'     => $lib,
    ];
}

/* ============================================================
   5) PRESTATIONS PAR TYPE
   ============================================================ */
$categories = [];
$rows = $inscrit->query(
    "SELECT type, COUNT(*) n FROM prestation WHERE statut='valide' GROUP BY type ORDER BY n DESC"
)->fetchAll(PDO::FETCH_ASSOC);
$couleurs_type = ['salle' => '#2A1B3D', 'cuisine' => '#C9A227'];
foreach ($rows as $r) {
    $categories[] = [
        'label'   => ucfirst($r['type']),
        'nb'      => (int)$r['n'],
        'couleur' => $couleurs_type[$r['type']] ?? '#8A6F26',
    ];
}
$total_presta = array_sum(array_column($categories, 'nb'));

/* ============================================================
   6) MEILLEURS PRESTATAIRES
   ============================================================ */
$top = [];
$rows = $inscrit->query(
    "SELECT p.id, p.nom_public, p.prenom, p.nom,
            COUNT(r.id) AS nb_events,
            COALESCE(SUM(CASE WHEN r.statut IN ('confirmee','terminee')
                              THEN r.prix_base ELSE 0 END),0) AS revenu
     FROM prestataire p
     LEFT JOIN reservation r ON r.prestataire_id = p.id
     WHERE p.statut='valide'
     GROUP BY p.id, p.nom_public, p.prenom, p.nom
     ORDER BY nb_events DESC, revenu DESC
     LIMIT 4"
)->fetchAll(PDO::FETCH_ASSOC);

$paletteTop = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A'];
foreach ($rows as $i => $r) {
    $nom = trim($r['nom_public'] ?: ($r['prenom'] . ' ' . $r['nom']));
    if ($nom === '') $nom = 'Prestataire #' . $r['id'];
    $top[] = [
        'nom'     => $nom,
        'events'  => (int)$r['nb_events'],
        'revenu'  => (float)$r['revenu'],
        'inits'   => mb_strtoupper(mb_substr($nom, 0, 1)),
        'couleur' => $paletteTop[$i % count($paletteTop)],
    ];
}

/* ============================================================
   7) ALERTES
   ============================================================ */
$prestataires_incomplets = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut='incomplet'")->fetchColumn();
$prestataires_attente    = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut='en_attente'")->fetchColumn();
$reserv_en_attente       = (int)$inscrit->query("SELECT COUNT(*) FROM reservation WHERE statut='en_attente'")->fetchColumn();
$reserv_a_venir          = (int)$inscrit->query(
    "SELECT COUNT(*) FROM reservation
     WHERE statut = 'en_attente'
       AND date_evenement >= CURDATE()
       AND date_evenement <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)"
)->fetchColumn();

$alertes = [];

if ($prestataires_incomplets > 0) {
    $alertes[] = ['icone'=>'⏳','titre'=>$prestataires_incomplets.' prestataire(s) avec profil incomplet',
                  'desc'=>'À relancer pour finaliser leur inscription.','lien'=>'prestataires.php','ton'=>'warn'];
}
if ($prestataires_attente > 0) {
    $alertes[] = ['icone'=>'📝','titre'=>$prestataires_attente.' prestataire(s) en attente de validation',
                  'desc'=>'Dossiers à examiner.','lien'=>'prestataires.php','ton'=>'warn'];
}
if ($reserv_en_attente > 0) {
    $alertes[] = ['icone'=>'📅','titre'=>$reserv_en_attente.' réservation(s) en attente de confirmation',
                  'desc'=>'À traiter depuis la page réservations.','lien'=>'reservations.php','ton'=>'bad'];
}
if ($reserv_a_venir > 0) {
    $alertes[] = ['icone'=>'⏰','titre'=>$reserv_a_venir.' réservation(s) imminente(s) non confirmée(s)',
                  'desc'=>'Événement dans les 7 prochains jours.','lien'=>'reservations.php','ton'=>'bad'];
}
if (empty($alertes)) {
    $alertes[] = ['icone'=>'✅','titre'=>'Aucune alerte','desc'=>'Tout est sous contrôle.','lien'=>'#','ton'=>'ok'];
}
?>

    <div class="page-title">
      <h1>Tableau de bord</h1>
      <div class="crumbs">Administration › <b>Vue d'ensemble</b></div>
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

    <!-- Évolution de la plateforme + prestataires à valider -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution de la plateforme</h3>
          <div class="legend">
            <span><i style="background:#2A1B3D"></i>Clients inscrits</span>
            <span><i style="background:#C9A227"></i>Prestataires validés</span>
            <span><i style="background:#10B981"></i>Réservations</span>
          </div>
        </div>
        <div class="card-body">
          <div class="chart-box">
            <canvas id="evoChart" role="img" aria-label="Évolution mensuelle des clients, prestataires et réservations"></canvas>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>À valider <span class="count-pill" id="pendCount"><?= count($a_valider) ?></span></h3>
          <a href="prestataires.php" style="font-size:.8rem;font-weight:700;color:var(--gold-deep)">Tout voir</a>
        </div>
        <div class="card-body" id="pendList">
          <?php foreach ($a_valider as $p): ?>
          <div class="pend" data-id="<?= (int)$p['id'] ?>">
            <span class="dot-av" style="background:<?= e($p['couleur']) ?>"><?= e(mb_substr($p['nom'], 0, 1)) ?></span>
            <div class="pend-info">
              <h4><?= e($p['nom']) ?></h4>
              <p><?= e($p['categorie']) ?> · <?= e($p['ville']) ?> · <?= e($p['date']) ?></p>
            </div>
            <div class="pend-act">
              <button type="button" class="ic ok" data-a="ok" data-id="<?= (int)$p['id'] ?>" aria-label="Valider <?= e($p['nom']) ?>" title="Valider">✓</button>
              <button type="button" class="ic no" data-a="no" data-id="<?= (int)$p['id'] ?>" aria-label="Refuser <?= e($p['nom']) ?>" title="Refuser">✕</button>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (empty($a_valider)): ?>
          <div class="pend-empty">🎉 Tout est validé, rien en attente.</div>
          <?php else: ?>
          <div class="pend-empty" id="pendEmpty" hidden>🎉 Tout est validé, rien en attente.</div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Réservations + catégories + top prestataires -->
    <section class="row-3">
      <div class="card">
        <div class="card-head">
          <h3>Dernières réservations</h3>
          <a href="reservations.php" style="font-size:.8rem;font-weight:700;color:var(--gold-deep)">Tout voir</a>
        </div>
        <div class="card-body tbl-scroll">
          <table>
            <thead><tr><th>Réf.</th><th>Client</th><th>Prestataire</th><th>Montant</th><th>Statut</th></tr></thead>
            <tbody>
              <?php foreach ($reservations as $r): ?>
              <tr>
                <td class="muted"><?= e($r['ref']) ?></td>
                <td><strong><?= e($r['client']) ?></strong><div class="muted" style="font-size:.74rem"><?= e($r['date']) ?></div></td>
                <td><?= e($r['presta']) ?></td>
                <td><strong><?= number_format($r['montant'], 0, ',', ' ') ?> FCFA</strong></td>
                <td><span class="badge st-<?= e($r['statut']) ?>"><?= e($r['lib']) ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($reservations)): ?>
              <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">Aucune réservation pour le moment.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Prestations par type</h3></div>
        <div class="card-body">
          <?php if (empty($categories)): ?>
            <p class="muted" style="text-align:center;padding:20px">Aucune prestation validée.</p>
          <?php else: ?>
          <div class="donut-wrap">
            <canvas id="catChart" role="img" aria-label="Répartition des prestations par type"></canvas>
            <div class="donut-center"><small>Total</small><strong><?= (int)$total_presta ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($categories as $c): ?>
              <span><i style="background:<?= e($c['couleur']) ?>"></i><?= e($c['label']) ?> (<?= (int)$c['nb'] ?>)</span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Meilleurs prestataires</h3></div>
        <div class="card-body">
          <?php if (empty($top)): ?>
            <p class="muted" style="text-align:center;padding:20px">Pas encore de données.</p>
          <?php else: ?>
          <?php foreach ($top as $i => $t): ?>
          <div class="toprow">
            <span class="rank"><?= $i + 1 ?></span>
            <span class="dot-av" style="background:<?= e($t['couleur']) ?>"><?= e($t['inits']) ?></span>
            <div class="top-info">
              <h4><?= e($t['nom']) ?></h4>
              <p><?= (int)$t['events'] ?> événement<?= $t['events'] > 1 ? 's' : '' ?></p>
            </div>
            <span class="top-amt"><?= number_format($t['revenu'], 0, ',', ' ') ?> FCFA</span>
          </div>
          <?php endforeach; ?>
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
  .pend { display: grid; grid-template-columns: 30px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 11px 0; border-bottom: 1px solid var(--border); transition: opacity .3s ease, transform .3s ease; }
  .pend:last-of-type { border-bottom: none; }
  .pend.gone { opacity: 0; transform: translateX(20px); }
  .pend-info { min-width: 0; }
  .pend-info h4 { font-size: .88rem; }
  .pend-info p { font-size: .76rem; color: var(--gray); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pend-act { display: flex; gap: 6px; }
  .ic { width: 34px; height: 34px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: .95rem; font-weight: 800; transition: all .2s ease; }
  .ic.ok:hover { background: #10B981; border-color: #10B981; color: #fff; }
  .ic.no:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
  .pend-empty { text-align: center; padding: 28px 10px; color: var(--gray); font-size: .9rem; }
  .donut-wrap { position: relative; height: 190px; max-width: 220px; margin: 4px auto 14px; }
  .donut-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
  .donut-center small { font-size: .72rem; color: var(--gray); }
  .donut-center strong { font-size: 1.6rem; line-height: 1.1; }
  .donut-legend { display: flex; justify-content: center; gap: 6px 14px; flex-wrap: wrap; font-size: .76rem; color: var(--gray); font-weight: 600; }
  .donut-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }
  .toprow { display: grid; grid-template-columns: 22px 30px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border); }
  .toprow:last-child { border-bottom: none; }
  .rank { font-weight: 800; color: var(--gold-deep); font-size: .9rem; text-align: center; }
  .top-info { min-width: 0; }
  .top-info h4 { font-size: .86rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .top-info p { font-size: .74rem; color: var(--gray); }
  .top-amt { font-weight: 800; font-size: .84rem; color: var(--gold-deep); white-space: nowrap; }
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
  @media (max-width: 720px) { .pend { grid-template-columns: 30px minmax(0, 1fr) auto; gap: 10px; } }
</style>

<?php
ob_start(); ?>
(function () {
  /* ---------- Validation / refus prestataires ---------- */
  var left = <?= count($a_valider) ?>;
  var list = document.getElementById('pendList');
  if (list) {
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-a]'); if (!b) return;
      var row  = b.closest('.pend');
      var name = row.querySelector('h4').textContent;
      var ok   = b.getAttribute('data-a') === 'ok';
      var id   = row.getAttribute('data-id');
      if (!ok && !confirm('Refuser la demande de « ' + name + ' » ?')) return;

      var body = new URLSearchParams({ id: id, statut: ok ? 'valide' : 'refuse' });
      fetch('api/prestataire_statut.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (!data.ok) { window.toast && window.toast('Erreur : ' + (data.error || 'inconnue')); return; }
        row.classList.add('gone');
        setTimeout(function () {
          row.remove(); left--;
          var cnt = document.getElementById('pendCount'); if (cnt) cnt.textContent = left;
          var empty = document.getElementById('pendEmpty'); if (!left && empty) empty.hidden = false;
        }, 300);
        window.toast && window.toast(ok ? name + ' validé' : name + ' refusé');
      }).catch(function () { window.toast && window.toast('Erreur réseau'); });
    });
  }

  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  /* ---------- Graphique Évolution multi-lignes ---------- */
  var elEvo = document.getElementById('evoChart');
  if (elEvo) {
    new Chart(elEvo, {
      type: 'line',
      data: {
        labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
        datasets: [
          {
            label: 'Clients inscrits',
            data: <?= json_encode($evolution['clients']) ?>,
            borderColor: '#2A1B3D',
            backgroundColor: 'rgba(42,27,61,.10)',
            tension: .35, borderWidth: 3, fill: true,
            pointBackgroundColor: '#fff', pointBorderColor: '#2A1B3D',
            pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6
          },
          {
            label: 'Prestataires validés',
            data: <?= json_encode($evolution['prestataires']) ?>,
            borderColor: '#C9A227',
            backgroundColor: 'rgba(201,162,39,.10)',
            tension: .35, borderWidth: 3, fill: true,
            pointBackgroundColor: '#fff', pointBorderColor: '#C9A227',
            pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6
          },
          {
            label: 'Réservations',
            data: <?= json_encode($evolution['reservations']) ?>,
            borderColor: '#10B981',
            backgroundColor: 'rgba(16,185,129,.10)',
            tension: .35, borderWidth: 3, fill: true,
            pointBackgroundColor: '#fff', pointBorderColor: '#10B981',
            pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#2A1B3D',
            titleColor: '#E8D48B',
            padding: 12,
            cornerRadius: 10,
            callbacks: {
              label: function (c) { return ' ' + c.dataset.label + ' : ' + c.parsed.y; }
            }
          }
        },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, grid: { color: '#E8E1D0' },
               ticks: { maxTicksLimit: 6, precision: 0 } }
        }
      }
    });
  }

  /* ---------- Donut prestations par type ---------- */
  var elCat = document.getElementById('catChart');
  if (elCat) {
    new Chart(elCat, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($categories, 'label'), JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
          data: <?= json_encode(array_column($categories, 'nb')) ?>,
          backgroundColor: <?= json_encode(array_column($categories, 'couleur')) ?>,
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