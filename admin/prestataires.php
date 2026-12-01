<?php
/* ============================================================
   admin/prestataires.php — Gestion des prestataires (admin)
   DYNAMIQUE — utilise $inscrit fourni par header.php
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

$page_title = 'Prestataires';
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
function human_diff_p(?string $dt): string {
    if (!$dt) return '—';
    $diff = time() - strtotime($dt);
    if ($diff < 60)      return "À l'instant";
    if ($diff < 3600)    return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400)   return 'Il y a ' . floor($diff / 3600) . ' h';
    if ($diff < 172800)  return 'Hier';
    if ($diff < 604800)  return 'Il y a ' . floor($diff / 86400) . ' jours';
    if ($diff < 2592000) return 'Il y a ' . floor($diff / 604800) . ' sem.';
    return 'Il y a ' . floor($diff / 2592000) . ' mois';
}

function mois_fr_p(string $date): string {
    $mois = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
             'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $ts = strtotime($date);
    return $ts ? $mois[(int)date('n', $ts)] . ' ' . date('Y', $ts) : '—';
}

function initiales_p(string $prenom, string $nom): string {
    $p = mb_strtoupper(mb_substr(trim($prenom), 0, 1));
    $n = mb_strtoupper(mb_substr(trim($nom),    0, 1));
    return ($p . $n) ?: '?';
}

function ville_de(string $localisation): string {
    if (trim($localisation) === '') return '—';
    return trim(explode(',', $localisation)[0]);
}

/* Mapping statut BDD → statut page */
function map_statut(string $db): string {
    return match($db) {
        'valide'             => 'actif',
        'en_attente',
        'incomplet'          => 'attente',
        'refuse'             => 'suspendu',
        default              => 'attente',
    };
}

/* ============================================================
   Mise à jour AJAX (POST) : valider / refuser / suspendre / réactiver
   ============================================================ */
if (($_POST['action'] ?? '') === 'set_statut') {
    header('Content-Type: application/json; charset=utf-8');
    $id  = (int)($_POST['id'] ?? 0);
    $st  = $_POST['statut'] ?? '';
    $map = [
        'valide'    => 'valide',
        'refuse'    => 'refuse',
        'en_attente'=> 'en_attente',
    ];
    if ($id <= 0 || !isset($map[$st])) {
        echo json_encode(['ok'=>false,'error'=>'paramètres invalides']); exit;
    }
    try {
        $stmt = $inscrit->prepare("UPDATE prestataire SET statut=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$map[$st], $id]);
        echo json_encode(['ok'=>true]);
    } catch (PDOException $ex) {
        echo json_encode(['ok'=>false,'error'=>'erreur SQL']); exit;
    }
    exit;
}

/* ============================================================
   1) Statistiques
   ============================================================ */
$total        = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire")->fetchColumn();
$actifs       = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut='valide'")->fetchColumn();
$attente      = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut IN ('en_attente','incomplet')")->fetchColumn();
$suspendus    = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut='refuse'")->fetchColumn();

$actifs_mois = (int)$inscrit->query(
    "SELECT COUNT(*) FROM prestataire
     WHERE statut='valide'
       AND YEAR(updated_at)=YEAR(NOW()) AND MONTH(updated_at)=MONTH(NOW())"
)->fetchColumn();

$stats = [
  ['label' => 'Total prestataires', 'valeur' => number_format($total, 0, ',', ' '),
   'tendance' => '+0 ce mois', 'icone' => '🎭'],
  ['label' => 'Actifs',             'valeur' => number_format($actifs, 0, ',', ' '),
   'tendance' => ($actifs_mois > 0 ? '+' : '') . $actifs_mois . ' ce mois', 'icone' => '✅'],
  ['label' => 'En attente',         'valeur' => number_format($attente, 0, ',', ' '),
   'tendance' => 'à traiter', 'icone' => '⏳'],
  ['label' => 'Refusés',            'valeur' => number_format($suspendus, 0, ',', ' '),
   'tendance' => 'statut = refuse', 'icone' => '🚫'],
];

/* ============================================================
   2) Évolution sur 6 mois (inscrits / validés / refusés)
   ============================================================ */
$mois_fr_court = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];
$labels = []; $serie_inscrits = []; $serie_valides = []; $serie_suspendus = [];

for ($i = 5; $i >= 0; $i--) {
    $ts   = strtotime("first day of -$i month");
    $y    = (int)date('Y', $ts);
    $m    = (int)date('n', $ts);
    $deb  = date('Y-m-01 00:00:00', $ts);
    $fin  = date('Y-m-t 23:59:59', $ts);

    $stmt = $inscrit->prepare("SELECT COUNT(*) FROM prestataire WHERE created_at BETWEEN ? AND ?");
    $stmt->execute([$deb, $fin]); $inscrits = (int)$stmt->fetchColumn();

    $stmt = $inscrit->prepare("SELECT COUNT(*) FROM prestataire WHERE statut='valide' AND updated_at BETWEEN ? AND ?");
    $stmt->execute([$deb, $fin]); $valides = (int)$stmt->fetchColumn();

    $stmt = $inscrit->prepare("SELECT COUNT(*) FROM prestataire WHERE statut='refuse' AND updated_at BETWEEN ? AND ?");
    $stmt->execute([$deb, $fin]); $refuses = (int)$stmt->fetchColumn();

    $labels[]           = $mois_fr_court[$m] . '.';
    $serie_inscrits[]   = $inscrits;
    $serie_valides[]    = $valides;
    $serie_suspendus[]  = $refuses;
}

$evolution = [
  'labels'    => $labels,
  'inscrits'  => $serie_inscrits,
  'valides'   => $serie_valides,
  'suspendus' => $serie_suspendus,
];

/* ============================================================
   3) Liste des prestataires (avec agrégats)
   ============================================================ */
$rows = $inscrit->query(
    "SELECT p.id, p.email, p.prenom, p.nom, p.nom_public, p.localisation,
            p.statut, p.piece_path, p.logo_path, p.created_at, p.updated_at,
            (SELECT COUNT(*) FROM reservation r WHERE r.prestataire_id = p.id) AS nb_reservations,
            (SELECT COALESCE(SUM(pa.montant),0) FROM paiements pa
             WHERE pa.prestataire_id = p.id AND pa.statut='paye') AS revenu,
            (SELECT pr.type FROM prestation pr
             WHERE pr.prestataire_id = p.id
             GROUP BY pr.type ORDER BY COUNT(*) DESC LIMIT 1) AS type_maj
     FROM prestataire p
     ORDER BY p.created_at DESC, p.id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$palette = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A', '#E8D48B', '#B45309', '#7C3AED', '#0EA5E9'];
$libelle_type = ['salle' => 'Salle', 'cuisine' => 'Cuisine'];

$prestataires = [];
foreach ($rows as $r) {
    $nom = trim($r['nom_public'] ?: ($r['prenom'] . ' ' . $r['nom']));
    if ($nom === '') $nom = 'Prestataire #' . $r['id'];

    $categorie = $r['type_maj'] ? ($libelle_type[$r['type_maj']] ?? ucfirst($r['type_maj'])) : '—';

    $prestataires[] = [
        'id'          => (int)$r['id'],
        'nom'         => $nom,
        'initiales'   => initiales_p((string)$r['prenom'], (string)$r['nom']),
        'email'       => $r['email'],
        'categorie'   => $categorie,
        'ville'       => ville_de((string)$r['localisation']),
        'reservations'=> (int)$r['nb_reservations'],
        'revenu'      => (float)$r['revenu'],
        'inscription' => mois_fr_p($r['created_at']),
        'statut'      => map_statut($r['statut']),
        'statut_db'   => $r['statut'],
        'verifie'     => !empty($r['piece_path']),
        'couleur'     => $palette[$r['id'] % count($palette)],
    ];
}

/* Compteurs filtres */
$counts = ['tous'=>count($prestataires), 'actif'=>0, 'attente'=>0, 'suspendu'=>0, 'verifie'=>0, 'non_verifie'=>0];
foreach ($prestataires as $p) {
    if (isset($counts[$p['statut']])) $counts[$p['statut']]++;
    if ($p['verifie']) $counts['verifie']++;
    else               $counts['non_verifie']++;
}

$filtres = [
  'tous'        => 'Tous',
  'actif'       => 'Actifs',
  'attente'     => 'En attente',
  'suspendu'    => 'Refusés',
  'verifie'     => 'Vérifiés',
  'non_verifie' => 'Non vérifiés',
];

/* ============================================================
   4) Répartition par type de prestation
   ============================================================ */
$categories = [];
$couleurs_type = ['salle' => '#2A1B3D', 'cuisine' => '#C9A227'];
$rows_t = $inscrit->query(
    "SELECT p.type, COUNT(DISTINCT p.prestataire_id) n
     FROM prestation p
     GROUP BY p.type
     ORDER BY n DESC"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows_t as $r) {
    $categories[] = [
        'label'   => $libelle_type[$r['type']] ?? ucfirst($r['type']),
        'nb'      => (int)$r['n'],
        'couleur' => $couleurs_type[$r['type']] ?? '#8A6F26',
    ];
}
$total_presta = array_sum(array_column($categories, 'nb'));

/* ============================================================
   5) Prestataires à valider (panneau latéral)
   ============================================================ */
$a_valider = [];
$rows = $inscrit->query(
    "SELECT id, COALESCE(NULLIF(nom_public,''), CONCAT(COALESCE(prenom,''),' ',COALESCE(nom,''))) AS nom,
            localisation, statut, created_at,
            (SELECT pr.type FROM prestation pr WHERE pr.prestataire_id = prestataire.id
             GROUP BY pr.type ORDER BY COUNT(*) DESC LIMIT 1) AS type_maj
     FROM prestataire
     WHERE statut IN ('en_attente','incomplet')
     ORDER BY created_at DESC
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $i => $r) {
    $nom = trim($r['nom']) ?: ('Prestataire #' . $r['id']);
    $a_valider[] = [
        'id'        => (int)$r['id'],
        'nom'       => $nom,
        'categorie' => $r['type_maj'] ? ($libelle_type[$r['type_maj']] ?? ucfirst($r['type_maj'])) : ($r['statut'] === 'incomplet' ? 'Profil incomplet' : 'En attente'),
        'ville'     => ville_de((string)$r['localisation']),
        'date'      => human_diff_p($r['created_at']),
        'couleur'   => $palette[$i % count($palette)],
    ];
}

/* ============================================================
   6) Alertes
   ============================================================ */
$alertes = [];
if ($attente > 0) {
    $alertes[] = ['icone'=>'⏳','titre'=>$attente . ' prestataire(s) en attente',
                  'desc'=>'Demandes d’inscription à valider.', 'lien'=>'#','ton'=>'warn'];
}
$incomplets = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE statut='incomplet'")->fetchColumn();
if ($incomplets > 0) {
    $alertes[] = ['icone'=>'📝','titre'=>$incomplets . ' profil(s) incomplet(s)',
                  'desc'=>'Pièce d’identité ou informations manquantes.', 'lien'=>'#','ton'=>'warn'];
}
$sans_piece = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire WHERE piece_path IS NULL OR piece_path=''")->fetchColumn();
if ($sans_piece > 0) {
    $alertes[] = ['icone'=>'🚩','titre'=>$sans_piece . ' prestataire(s) non vérifié(s)',
                  'desc'=>'Aucune pièce justificative fournie.', 'lien'=>'#','ton'=>'bad'];
}
if (empty($alertes)) {
    $alertes[] = ['icone'=>'✅','titre'=>'Tout est à jour','desc'=>'Aucune action en attente.','lien'=>'#','ton'=>'ok'];
}
?>

    <div class="page-title">
      <h1>Prestataires</h1>
      <div class="crumbs">Administration › <b>Prestataires</b></div>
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

    <!-- Graphique + À valider -->
    <section class="row-2">
      <div class="card">
        <div class="card-head">
          <h3>Évolution des inscriptions</h3>
          <div class="legend">
            <span><i style="background:#C9A227"></i>Inscrits</span>
            <span><i style="background:#10B981"></i>Validés</span>
            <span><i style="background:#DC2626"></i>Refusés</span>
          </div>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="prestaChart" role="img" aria-label="Évolution des inscriptions de prestataires"></canvas></div></div>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>À valider <span class="count-pill" id="pendCount"><?= count($a_valider) ?></span></h3>
          <a href="#" style="font-size:.8rem;font-weight:700;color:var(--gold-deep)">Tout voir</a>
        </div>
        <div class="card-body" id="pendList">
          <?php foreach ($a_valider as $p): ?>
          <div class="pend" data-id="<?= (int)$p['id'] ?>">
            <span class="dot-av" style="background:<?= e($p['couleur']) ?>"><?= e(mb_substr($p['nom'], 0, 1)) ?></span>
            <div class="pend-info"><h4><?= e($p['nom']) ?></h4><p><?= e($p['categorie']) ?> · <?= e($p['ville']) ?> · <?= e($p['date']) ?></p></div>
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

    <!-- Liste des prestataires + Répartition -->
    <section class="row-3">
      <div class="card" style="grid-column: span 2;">
        <div class="card-head">
          <h3>Tous les prestataires</h3>
          <div class="filters-mini" id="prestaFilters">
            <?php foreach ($filtres as $key => $label): ?>
              <button type="button" class="chip <?= $key === 'tous' ? 'is-active' : '' ?>" data-filter="<?= e($key) ?>">
                <?= e($label) ?> <b><?= (int)$counts[$key] ?></b>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card-body tbl-scroll">
          <table id="prestaTable">
            <thead>
              <tr>
                <th>Prestataire</th>
                <th>Catégorie</th>
                <th>Ville</th>
                <th>Résa.</th>
                <th>Revenu</th>
                <th>Inscription</th>
                <th>Statut</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($prestataires as $p): ?>
              <tr data-statut="<?= e($p['statut']) ?>" data-verifie="<?= $p['verifie'] ? '1' : '0' ?>" data-id="<?= (int)$p['id'] ?>">
                <td>
                  <div class="cell-user">
                    <span class="dot-av" style="background:<?= e($p['couleur']) ?>">
                      <?= e($p['initiales']) ?>
                      <?php if ($p['verifie']): ?><i class="v-badge">✓</i><?php endif; ?>
                    </span>
                    <div>
                      <strong><?= e($p['nom']) ?></strong>
                      <div class="muted" style="font-size:.74rem"><?= e($p['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><span class="badge cat"><?= e($p['categorie']) ?></span></td>
                <td><?= e($p['ville']) ?></td>
                <td><strong><?= (int)$p['reservations'] ?></strong></td>
                <td><strong style="color:var(--gold-deep)"><?= number_format($p['revenu'], 0, ',', ' ') ?> FCFA</strong></td>
                <td class="muted"><?= e($p['inscription']) ?></td>
                <td>
                  <?php
                    $statusLabel = match($p['statut']) {
                      'actif'    => '✅ Actif',
                      'attente'  => '⏳ En attente',
                      'suspendu' => '🚫 Refusé',
                      default    => $p['statut'],
                    };
                  ?>
                  <span class="badge st-<?= e($p['statut']) ?>"><?= $statusLabel ?></span>
                </td>
                <td>
                  <div class="row-actions">
                    <?php if ($p['statut'] === 'attente'): ?>
                      <button type="button" class="ic ok" data-a="ok" data-id="<?= (int)$p['id'] ?>" title="Valider">✓</button>
                      <button type="button" class="ic no" data-a="no" data-id="<?= (int)$p['id'] ?>" title="Refuser">✕</button>
                    <?php elseif ($p['statut'] === 'actif'): ?>
                      <button type="button" class="ic" data-a="see" data-id="<?= (int)$p['id'] ?>" title="Voir">👁</button>
                      <button type="button" class="ic no" data-a="suspend" data-id="<?= (int)$p['id'] ?>" title="Refuser/Suspendre">🚫</button>
                    <?php elseif ($p['statut'] === 'suspendu'): ?>
                      <button type="button" class="ic ok" data-a="reactiver" data-id="<?= (int)$p['id'] ?>" title="Réactiver">↻</button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($prestataires)): ?>
              <tr><td colspan="8" class="muted" style="text-align:center;padding:20px">Aucun prestataire enregistré.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
          <div class="tbl-empty" id="prestaEmpty" hidden>🔍 Aucun prestataire dans cette catégorie.</div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Par type de prestation</h3></div>
        <div class="card-body">
          <?php if (empty($categories)): ?>
            <p class="muted" style="text-align:center;padding:20px">Pas de données.</p>
          <?php else: ?>
          <div class="donut-wrap">
            <canvas id="catChart" role="img" aria-label="Répartition des prestataires par type"></canvas>
            <div class="donut-center"><small>Prestataires</small><strong><?= (int)$total_presta ?></strong></div>
          </div>
          <div class="donut-legend">
            <?php foreach ($categories as $c): ?>
              <span><i style="background:<?= e($c['couleur']) ?>"></i><?= e($c['label']) ?> (<?= (int)$c['nb'] ?>)</span>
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
  .dot-av { position: relative; }
  .v-badge { position: absolute; bottom: -3px; right: -3px; width: 14px; height: 14px; border-radius: 50%; background: #10B981; color: #fff; font-size: .6rem; display: grid; place-items: center; border: 2px solid #fff; font-style: normal; font-weight: 800; }
  .rating-cell { display: flex; align-items: center; gap: 5px; }
  .rating-cell .stars { color: var(--gold); font-size: .82rem; letter-spacing: 1px; }
  .rating-cell strong { color: var(--dark); font-size: .84rem; font-weight: 800; }
  .badge.cat { background: var(--champagne); color: var(--gold-deep); border: none; font-weight: 700; }
  .badge.st-actif    { background: rgba(16,185,129,.14);  color: #10B981; }
  .badge.st-attente  { background: rgba(245,158,11,.14);  color: #F59E0B; }
  .badge.st-suspendu { background: rgba(220,38,38,.14);   color: #DC2626; }
  .row-actions { display: flex; gap: 6px; }
  .ic { width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: .9rem; font-weight: 800; transition: all .2s ease; }
  .ic.ok:hover { background: #10B981; border-color: #10B981; color: #fff; }
  .ic.no:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
  .ic:hover { background: var(--champagne); border-color: var(--gold); }
  .tbl-empty { text-align: center; padding: 28px 10px; color: var(--gray); font-size: .9rem; }
  .pend { display: grid; grid-template-columns: 30px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 11px 0; border-bottom: 1px solid var(--border); transition: opacity .3s ease, transform .3s ease; }
  .pend:last-of-type { border-bottom: none; }
  .pend.gone { opacity: 0; transform: translateX(20px); }
  .pend-info { min-width: 0; }
  .pend-info h4 { font-size: .88rem; }
  .pend-info p { font-size: .76rem; color: var(--gray); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pend-act { display: flex; gap: 6px; }
  .pend-empty { text-align: center; padding: 28px 10px; color: var(--gray); font-size: .9rem; }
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
  .alert.ok  { border-color: #A7F3D0; background: #F0FDF4; }
  .alert.ok  .a-ico { background: #D1FAE5; }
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
  /* ---------- Helpers ---------- */
  function postStatut(id, statut, cb) {
    fetch('api/prestataire_statut.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ id: id, statut: statut }).toString()
    }).then(function (r) { return r.json(); })
      .then(function (d) { if (d.ok) cb(); else window.toast('Erreur : ' + (d.error || 'inconnue')); })
      .catch(function () { window.toast('Erreur réseau'); });
  }

  /* ---------- Panneau "À valider" ---------- */
  var left = <?= count($a_valider) ?>;
  var pendList = document.getElementById('pendList');
  if (pendList) {
    pendList.addEventListener('click', function (e) {
      var b = e.target.closest('[data-a]'); if (!b) return;
      var row = b.closest('.pend');
      var id  = row.getAttribute('data-id') || b.getAttribute('data-id');
      var name = row.querySelector('h4').textContent;
      var ok = b.getAttribute('data-a') === 'ok';
      if (!ok && !confirm('Refuser la demande de « ' + name + ' » ?')) return;

      postStatut(id, ok ? 'valide' : 'refuse', function () {
        row.classList.add('gone');
        setTimeout(function () {
          row.remove(); left--;
          document.getElementById('pendCount').textContent = left;
          var empty = document.getElementById('pendEmpty');
          if (left === 0 && empty) empty.hidden = false;
        }, 300);
        window.toast(ok ? name + ' validé' : name + ' refusé');
      });
    });
  }

  /* ---------- Filtres table ---------- */
  var filterBtns = document.querySelectorAll('#prestaFilters .chip');
  var rows       = document.querySelectorAll('#prestaTable tbody tr');
  var empty      = document.getElementById('prestaEmpty');

  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var f = btn.getAttribute('data-filter');
      filterBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
      var visible = 0;
      rows.forEach(function (row) {
        var st = row.getAttribute('data-statut');
        var vf = row.getAttribute('data-verifie');
        var match = (f === 'tous') ? true
                  : (f === 'verifie') ? (vf === '1')
                  : (f === 'non_verifie') ? (vf === '0')
                  : (st === f);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      empty.hidden = visible !== 0;
    });
  });

  /* ---------- Actions table ---------- */
  document.getElementById('prestaTable').addEventListener('click', function (e) {
    var b = e.target.closest('[data-a]'); if (!b) return;
    var action = b.getAttribute('data-a');
    var id     = b.getAttribute('data-id');
    var row    = b.closest('tr');
    var name   = row.querySelector('.cell-user strong').textContent;
    var badge  = row.querySelector('.badge.st-attente, .badge.st-actif, .badge.st-suspendu');
    var actions = row.querySelector('.row-actions');

    function refresh(newStatut) {
      row.setAttribute('data-statut', newStatut);
      if (newStatut === 'actif') {
        badge.className = 'badge st-actif'; badge.textContent = '✅ Actif';
        actions.innerHTML =
          '<button type="button" class="ic" data-a="see" data-id="' + id + '" title="Voir">👁</button>' +
          '<button type="button" class="ic no" data-a="suspend" data-id="' + id + '" title="Refuser/Suspendre">🚫</button>';
      } else if (newStatut === 'suspendu') {
        badge.className = 'badge st-suspendu'; badge.textContent = '🚫 Refusé';
        actions.innerHTML =
          '<button type="button" class="ic ok" data-a="reactiver" data-id="' + id + '" title="Réactiver">↻</button>';
      } else {
        badge.className = 'badge st-attente'; badge.textContent = '⏳ En attente';
        actions.innerHTML =
          '<button type="button" class="ic ok" data-a="ok" data-id="' + id + '" title="Valider">✓</button>' +
          '<button type="button" class="ic no" data-a="no" data-id="' + id + '" title="Refuser">✕</button>';
      }
    }

    if (action === 'ok' || action === 'no') {
      var ok = action === 'ok';
      if (!ok && !confirm('Refuser la demande de « ' + name + ' » ?')) return;
      postStatut(id, ok ? 'valide' : 'refuse', function () {
        refresh(ok ? 'actif' : 'suspendu');
        window.toast(ok ? name + ' validé' : name + ' refusé');
      });
    } else if (action === 'suspend') {
      if (!confirm('Refuser/Suspendre « ' + name + ' » ?')) return;
      postStatut(id, 'refuse', function () {
        refresh('suspendu');
        window.toast(name + ' refusé');
      });
    } else if (action === 'reactiver') {
      postStatut(id, 'valide', function () {
        refresh('actif');
        window.toast(name + ' réactivé');
      });
    } else if (action === 'see') {
      window.toast('Ouverture de la fiche de ' + name + '…');
    }
  });

  if (!window.Chart) return;
  Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
  Chart.defaults.color = '#6B7280';

  /* ---------- Graphique évolution ---------- */
  new Chart(document.getElementById('prestaChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($evolution['labels'], JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        { label: 'Inscrits',  data: <?= json_encode($evolution['inscrits']) ?>,  borderColor: '#C9A227', backgroundColor: 'rgba(201,162,39,.12)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#C9A227', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Validés',   data: <?= json_encode($evolution['valides']) ?>,   borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,.10)', tension: .35, borderWidth: 3, fill: true,
          pointBackgroundColor: '#fff', pointBorderColor: '#10B981', pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6 },
        { label: 'Refusés',   data: <?= json_encode($evolution['suspendus']) ?>, borderColor: '#DC2626', backgroundColor: 'rgba(220,38,38,.10)',  tension: .35, borderWidth: 3, fill: true,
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

  <?php if (!empty($categories)): ?>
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
  <?php endif; ?>
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';