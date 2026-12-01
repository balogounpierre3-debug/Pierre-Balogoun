<?php
/* ============================================================
   reservations.php — Gestion des réservations du prestataire
   Tables : reservation, prestation, categorie
   Nouveauté : accepter une réservation crée/ouvre une conversation
               dans messages.php avec un message pré-rempli.
   ============================================================ */
ob_start();
session_start();

$page_title = 'Réservations';
require __DIR__ . '/header.php';

/* ------------------------------------------------------------
   1) Connexion BDD + session
   ------------------------------------------------------------ */
require_once __DIR__ . '/../include/connect.php';

$inscrit = $inscrit ?? $bdd ?? null;
if (!($inscrit instanceof PDO)) {
    die('Connexion base de données introuvable.');
}

if (empty($_SESSION['connecte']) || empty($_SESSION['user_id'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: connexion.php');
    exit;
}
$prestataire_id = (int)$_SESSION['user_id'];

/* Jeton CSRF */
if (empty($_SESSION['csrf_res'])) {
    $_SESSION['csrf_res'] = bin2hex(random_bytes(16));
}

/* ------------------------------------------------------------
   2) POST : Accepter / Refuser / Annuler / Terminer
   ------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id'], $_POST['statut'])) {

    $rid     = (int)$_POST['reservation_id'];
    $demande = (string)$_POST['statut'];

    $transitions = [
        'en_attente' => ['confirmee', 'refusee', 'annulee'],
        'confirmee'  => ['annulee', 'terminee'],
        'refusee'    => ['confirmee'],
        'annulee'    => ['confirmee'],
    ];
    $messages = [
        'confirmee' => 'Réservation acceptée ✓',
        'refusee'   => 'Réservation refusée',
        'annulee'   => 'Réservation annulée',
        'terminee'  => 'Réservation marquée terminée ✓',
    ];

    if (!hash_equals($_SESSION['csrf_res'], (string)($_POST['csrf'] ?? ''))) {
        $_SESSION['flash_res'] = ['err', 'Session expirée, veuillez réessayer.'];
    } else {
        try {
            $cur = $inscrit->prepare('SELECT * FROM reservation WHERE id = ? AND prestataire_id = ? LIMIT 1');
            $cur->execute([$rid, $prestataire_id]);
            $resa = $cur->fetch(PDO::FETCH_ASSOC);

            if (!$resa) {
                $_SESSION['flash_res'] = ['err', 'Réservation introuvable.'];
            } elseif (!in_array($demande, $transitions[$resa['statut']] ?? [], true)) {
                $_SESSION['flash_res'] = ['err', "Cette action n'est pas possible pour cette réservation."];
            } else {
                /* Mise à jour du statut */
                $up = $inscrit->prepare('UPDATE reservation SET statut = ? WHERE id = ? AND prestataire_id = ?');
                $up->execute([$demande, $rid, $prestataire_id]);
                $_SESSION['flash_res'] = ['ok', $messages[$demande]];

                /* Si on accepte → rediriger vers messages.php (créera la conversation) */
                if ($demande === 'confirmee') {
                    while (ob_get_level()) { ob_end_clean(); }
                    header('Location: messages.php?reservation=' . $rid);
                    exit;
                }
            }
        } catch (PDOException $e) {
            $_SESSION['flash_res'] = ['err', 'Erreur lors de la mise à jour.'];
        }
    }
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: reservations.php');
    exit;
}

/* ------------------------------------------------------------
   3) Fiche prestataire (pour le header)
   ------------------------------------------------------------ */
$page_title = 'Réservations';

$stmtP = $inscrit->prepare('SELECT * FROM prestataire WHERE id = ? LIMIT 1');
$stmtP->execute([$prestataire_id]);
$prestataire = $stmtP->fetch(PDO::FETCH_ASSOC) ?: [];
$lieuDefaut  = $prestataire['localisation'] ?? '';

$prestataire['categorie'] = 'Prestataire';
try {
    $stmtC = $inscrit->prepare('SELECT nom FROM categorie WHERE prestataire_id = ? ORDER BY id LIMIT 1');
    $stmtC->execute([$prestataire_id]);
    $catNom = $stmtC->fetchColumn();
    if ($catNom) $prestataire['categorie'] = $catNom;
} catch (Throwable $e) { /* facultatif */ }
$prestataire['ville'] = $prestataire['ville'] ?? ($prestataire['localisation'] ?? '');

/* ------------------------------------------------------------
   4) Réservations du prestataire
   ------------------------------------------------------------ */
$sql = "
    SELECT  r.id,
            r.date_evenement,
            r.heure_evenement,
            r.nb_invites,
            r.prenom,
            r.nom           AS nom_client,
            r.email,
            r.telephone,
            r.message,
            r.prix_base     AS montant,
            r.statut,
            r.type_evenement,
            p.nom           AS prestation_nom,
            p.adresse       AS lieu,
            c.nom           AS categorie_nom
    FROM reservation r
    LEFT JOIN prestation p ON p.id = r.prestation_id
    LEFT JOIN categorie  c ON c.id = p.categorie_id
    WHERE r.prestataire_id = :pid
    ORDER BY r.date_evenement DESC, r.id DESC
";
$stmt = $inscrit->prepare($sql);
$stmt->execute([':pid' => $prestataire_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$mapStatut = [
    'en_attente' => 'pending',
    'confirmee'  => 'confirmed',
    'terminee'   => 'done',
    'annulee'    => 'cancelled',
    'refusee'    => 'refused',
];

$reservations = [];
$today = date('Y-m-d');

foreach ($rows as $r) {
    $statut = $mapStatut[$r['statut']] ?? 'pending';
    $date   = $r['date_evenement'] ? substr((string)$r['date_evenement'], 0, 10) : '';

    $client = trim(($r['prenom'] ?? '') . ' ' . ($r['nom_client'] ?? ''));
    if ($client === '') $client = 'Client';

    $type  = $r['type_evenement'] ?: ($r['categorie_nom'] ?: ($r['prestation_nom'] ?: 'Événement'));
    $annee = $date !== '' ? date('Y', strtotime($date)) : date('Y');

    $reservations[] = [
        'id'         => (int)$r['id'],
        'ref'        => 'RES-' . $annee . '-' . str_pad((string)$r['id'], 4, '0', STR_PAD_LEFT),
        'client'     => $client,
        'email'      => (string)($r['email'] ?? ''),
        'telephone'  => (string)($r['telephone'] ?? ''),
        'titre'      => $type . ' — ' . $client,
        'type'       => $type,
        'prestation' => $r['prestation_nom'] ?: '—',
        'categorie'  => $r['categorie_nom'] ?: '—',
        'date'       => $date,
        'heure'      => $r['heure_evenement'] ? substr((string)$r['heure_evenement'], 0, 5) : '',
        'lieu'       => $r['lieu'] ?: ($lieuDefaut ?: '—'),
        'invites'    => (int)$r['nb_invites'],
        'montant'    => (float)$r['montant'],
        'statut'     => $statut,
        'note'       => (string)($r['message'] ?? ''),
    ];
}

$flash = $_SESSION['flash_res'] ?? null;
unset($_SESSION['flash_res']);
?>

<style>
  /* ---------- Styles propres à la page Réservations ---------- */
  .r-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; justify-content: space-between; }
  .tabs { display: flex; gap: 6px; flex-wrap: wrap; }
  .tab {
    height: 38px; padding: 0 14px; border-radius: 999px; border: 1px solid var(--border); background: #fff; cursor: pointer;
    font-size: .82rem; font-weight: 700; color: var(--gray); display: inline-flex; align-items: center; gap: 8px; transition: all .2s ease;
  }
  .tab:hover { border-color: var(--gold); color: var(--gold-deep); }
  .tab.on { background: var(--gold); border-color: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .tab .n { background: var(--champagne); color: var(--gold-deep); border-radius: 999px; padding: 1px 8px; font-size: .7rem; font-weight: 800; }
  .tab.on .n { background: var(--dark); color: var(--gold-light); }
  .r-tools { display: flex; gap: 10px; flex-wrap: wrap; flex: 1 1 280px; justify-content: flex-end; }
  .r-tools input[type="search"], .r-tools select {
    height: 38px; border: 1px solid var(--border); border-radius: 10px; background: #fff; padding: 0 12px; font-size: .86rem; color: var(--dark);
  }
  .r-tools input[type="search"] { flex: 1 1 200px; max-width: 320px; }
  .r-tools input:focus, .r-tools select:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }

  .r-table td, .r-table th { padding-right: 14px; }
  .r-table { min-width: 0; }
  .r-table tbody tr { transition: background .2s ease; }
  .r-table tbody tr:hover { background: var(--light); }
  .cell-main { font-weight: 700; }
  .cell-sub { font-size: .76rem; color: var(--gray); }
  .badge { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; white-space: nowrap; }
  .st-confirmed { background: rgba(16,185,129,.12); color: #047857; }
  .st-pending   { background: rgba(201,162,39,.2);  color: var(--gold-deep); }
  .st-done      { background: rgba(107,114,128,.14); color: var(--gray); }
  .st-cancelled, .st-refused { background: rgba(220,38,38,.1); color: #B91C1C; }
  .mini-btn {
    height: 34px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark);
    font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; white-space: nowrap;
  }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }
  .empty-row { text-align: center; padding: 46px 16px !important; color: var(--gray); }

  .modal { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(42,27,61,.55); }
  .modal.open { display: flex; }
  .dialog { width: 100%; max-width: 560px; max-height: calc(100vh - 32px); overflow-y: auto; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); animation: pop .25s ease both; }
  @keyframes pop { from { opacity: 0; transform: translateY(14px) scale(.98); } to { opacity: 1; transform: none; } }
  .dialog-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 18px 22px; border-bottom: 1px solid var(--border); background: linear-gradient(90deg, var(--champagne), #fff); border-radius: 18px 18px 0 0; }
  .dialog-head h3 { font-size: 1.05rem; font-weight: 800; }
  .x-btn { width: 36px; height: 36px; border-radius: 50%; border: none; background: transparent; font-size: 1.1rem; cursor: pointer; color: var(--gray); flex-shrink: 0; }
  .x-btn:hover { background: var(--champagne); color: var(--dark); }
  .d-body { padding: 20px 22px; display: grid; gap: 18px; }
  .d-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; }
  .d-item { min-width: 0; }
  .d-item small { display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); margin-bottom: 2px; }
  .d-item b { font-size: .92rem; overflow-wrap: anywhere; }
  .d-item a { color: var(--gold-deep); text-decoration: none; }
  .d-item a:hover { text-decoration: underline; }
  .d-note { background: var(--light); border: 1px dashed var(--gold); border-radius: 12px; padding: 12px 14px; font-size: .86rem; color: var(--dark); overflow-wrap: anywhere; }
  .dialog-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 0 22px 22px; flex-wrap: wrap; }
  .btn-ghost, .btn-danger {
    height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--border); background: #fff;
    font-weight: 700; font-size: .88rem; cursor: pointer; color: var(--dark); display: inline-flex; align-items: center; justify-content: center; transition: all .2s ease;
    text-decoration: none;
  }
  .btn-ghost:hover { background: var(--champagne); border-color: var(--gold); }
  .btn-danger { color: #B91C1C; }
  .btn-danger:hover { background: #FEF2F2; border-color: #DC2626; }
  .dialog-foot .btn-gold { margin-left: 0; }
  .dialog-foot .btn-link {
    height: 40px; padding: 0 18px; border-radius: 10px; font-weight: 700; font-size: .88rem;
    display: inline-flex; align-items: center; justify-content: center; text-decoration: none;
  }

  .toast {
    position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center;
  }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }
  .toast.err { background: #991B1B; color: #fff; }

  @media (max-width: 900px) {
    .r-table, .r-table tbody, .r-table tr, .r-table td { display: block; width: 100%; }
    .r-table thead { display: none; }
    .r-table tr { padding: 14px 4px; border-bottom: 1px solid var(--border); }
    .r-table tr:last-child { border-bottom: none; }
    .r-table td { border: none; padding: 5px 0; display: flex; justify-content: space-between; align-items: center; gap: 14px; text-align: right; }
    .r-table td::before { content: attr(data-label); font-weight: 700; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); text-align: left; flex-shrink: 0; }
    .r-table td.td-act { justify-content: flex-end; padding-top: 8px; }
    .r-table td.td-act::before { display: none; }
    .r-table td.empty-row { display: block; text-align: center; }
    .r-table td.empty-row::before { display: none; }
  }
  @media (max-width: 720px) {
    .r-bar { flex-direction: column; align-items: stretch; }
    .tabs { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; scrollbar-width: none; }
    .tabs::-webkit-scrollbar { display: none; }
    .tab { flex-shrink: 0; }
    .r-tools { justify-content: stretch; }
    .r-tools > * { flex: 1 1 100% !important; max-width: none !important; }
    .modal { padding: 0; align-items: flex-end; }
    .dialog { max-width: none; max-height: 94vh; border-radius: 18px 18px 0 0; }
    .d-body { padding: 16px; }
    .d-grid { grid-template-columns: 1fr; }
    .dialog-foot { padding: 0 16px 18px; }
    .dialog-foot > * { flex: 1 1 100%; }
  }
</style>

<div class="page-title">
  <h1>Réservations</h1>
  <div class="crumbs">Cérémonia › <b>Réservations</b></div>
</div>

<section class="stats" id="rStats"></section>

<div class="r-bar">
  <div class="tabs" id="tabs" role="tablist"></div>
  <div class="r-tools">
    <input type="search" id="fSearch" placeholder="Rechercher un client, un lieu…">
    <select id="fSort" aria-label="Trier">
      <option value="date-asc">Date : la plus proche</option>
      <option value="date-desc">Date : la plus lointaine</option>
      <option value="montant-desc">Montant : le plus élevé</option>
    </select>
  </div>
</div>

<div class="card">
  <div class="card-body tbl-scroll" style="padding-top:8px">
    <table class="r-table">
      <thead>
        <tr><th>Client</th><th>Événement</th><th>Date</th><th>Lieu</th><th>Montant</th><th>Statut</th><th></th></tr>
      </thead>
      <tbody id="rBody" aria-live="polite"></tbody>
    </table>
  </div>
</div>

<div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="dTitle">
  <div class="dialog">
    <div class="dialog-head">
      <div><h3 id="dTitle"></h3><div class="cell-sub" id="dRef"></div></div>
      <button type="button" class="x-btn" id="dClose" aria-label="Fermer">✕</button>
    </div>
    <div class="d-body" id="dBody"></div>
    <div class="dialog-foot" id="dFoot"></div>
  </div>
</div>

<div class="toast" id="toast" role="status"></div>

<?php
ob_start(); ?>
(function () {
  var data   = <?= json_encode($reservations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var FLASH  = <?= json_encode($flash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var CSRF   = <?= json_encode($_SESSION['csrf_res']) ?>;
  var LABELS = { pending: 'En attente', confirmed: 'Confirmée', done: 'Terminée', cancelled: 'Annulée', refused: 'Refusée' };
  var TABS   = [['all', 'Toutes'], ['pending', 'En attente'], ['confirmed', 'Confirmées'], ['done', 'Terminées'], ['cancelled', 'Annulées'], ['refused', 'Refusées']];
  var tab = 'all', openId = null;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function money(n) { return Number(n).toLocaleString('fr-FR') + ' FCFA'; }
  function fdate(d) { return d ? new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'; }
  function fdateLong(d) { return d ? new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : '—'; }
  function byId(id) { return data.filter(function (r) { return r.id === id; })[0]; }
  function count(s) { return s === 'all' ? data.length : data.filter(function (r) { return r.statut === s; }).length; }

  function renderStats() {
    var revenu = data.filter(function (r) { return r.statut === 'confirmed' || r.statut === 'done'; })
                     .reduce(function (s, r) { return s + r.montant; }, 0);
    var items = [
      ['En attente', count('pending'), '⏳'],
      ['Confirmées', count('confirmed'), '✅'],
      ['Terminées', count('done'), '🎉'],
      ['Revenus confirmés', money(revenu), '💰']
    ];
    $('rStats').innerHTML = items.map(function (i) {
      return '<div class="card stat"><div><strong>' + esc(i[1]) + '</strong><span>' + i[0] + '</span></div><div class="s-ico">' + i[2] + '</div></div>';
    }).join('');
  }

  function renderTabs() {
    $('tabs').innerHTML = TABS.map(function (t) {
      return '<button type="button" role="tab" class="tab' + (tab === t[0] ? ' on' : '') + '" data-t="' + t[0] + '">' + t[1] + ' <span class="n">' + count(t[0]) + '</span></button>';
    }).join('');
  }
  $('tabs').addEventListener('click', function (e) {
    var b = e.target.closest('.tab'); if (!b) return;
    tab = b.getAttribute('data-t'); renderTabs(); renderTable();
  });

  function renderTable() {
    var q = $('fSearch').value.trim().toLowerCase(), sort = $('fSort').value;
    var list = data.filter(function (r) {
      return (tab === 'all' || r.statut === tab) &&
             (!q || (r.client + ' ' + r.titre + ' ' + r.lieu + ' ' + r.ref + ' ' + r.email).toLowerCase().indexOf(q) > -1);
    });
    list.sort(function (a, b) {
      if (sort === 'montant-desc') return b.montant - a.montant;
      return sort === 'date-desc' ? b.date.localeCompare(a.date) : a.date.localeCompare(b.date);
    });
    if (!list.length) { $('rBody').innerHTML = '<tr><td colspan="7" class="empty-row">🔎 Aucune réservation trouvée.</td></tr>'; return; }
    $('rBody').innerHTML = list.map(function (r) {
      return '<tr>' +
        '<td data-label="Client"><div class="cell-main">' + esc(r.client) + '</div><div class="cell-sub">' + esc(r.ref) + '</div></td>' +
        '<td data-label="Événement"><div class="cell-main">' + esc(r.type) + '</div><div class="cell-sub">👥 ' + r.invites + ' invités</div></td>' +
        '<td data-label="Date"><div class="cell-main">' + fdate(r.date) + '</div><div class="cell-sub">' + esc(r.heure) + '</div></td>' +
        '<td data-label="Lieu">' + esc(r.lieu) + '</td>' +
        '<td data-label="Montant"><b>' + money(r.montant) + '</b></td>' +
        '<td data-label="Statut"><span class="badge st-' + r.statut + '">' + LABELS[r.statut] + '</span></td>' +
        '<td class="td-act"><button type="button" class="mini-btn" data-id="' + r.id + '">Détails</button></td>' +
      '</tr>';
    }).join('');
  }
  $('rBody').addEventListener('click', function (e) {
    var b = e.target.closest('[data-id]'); if (b) openModal(parseInt(b.getAttribute('data-id'), 10));
  });
  $('fSearch').addEventListener('input', renderTable);
  $('fSort').addEventListener('change', renderTable);

  function renderAll() { renderStats(); renderTabs(); renderTable(); }
  function toast(msg, err) {
    var t = $('toast'); t.textContent = msg; t.classList.toggle('err', !!err); t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2600);
  }

  function openModal(id) {
    var r = byId(id); if (!r) return; openId = id;
    $('dTitle').textContent = r.titre;
    $('dRef').innerHTML = esc(r.ref) + ' · <span class="badge st-' + r.statut + '">' + LABELS[r.statut] + '</span>';
    $('dBody').innerHTML =
      '<div class="d-grid">' +
        '<div class="d-item"><small>Client</small><b>' + esc(r.client) + '</b></div>' +
        '<div class="d-item"><small>Téléphone</small><b>' + (r.telephone ? '<a href="tel:' + esc(r.telephone.replace(/\s+/g, '')) + '">' + esc(r.telephone) + '</a>' : '—') + '</b></div>' +
        '<div class="d-item"><small>E-mail</small><b>' + (r.email ? '<a href="mailto:' + esc(r.email) + '">' + esc(r.email) + '</a>' : '—') + '</b></div>' +
        '<div class="d-item"><small>Type</small><b>' + esc(r.type) + '</b></div>' +
        '<div class="d-item"><small>Prestation</small><b>' + esc(r.prestation) + '</b></div>' +
        '<div class="d-item"><small>Catégorie</small><b>' + esc(r.categorie) + '</b></div>' +
        '<div class="d-item"><small>Date</small><b>' + fdateLong(r.date) + (r.heure ? ' à ' + esc(r.heure) : '') + '</b></div>' +
        '<div class="d-item"><small>Lieu</small><b>' + esc(r.lieu) + '</b></div>' +
        '<div class="d-item"><small>Invités</small><b>' + r.invites + '</b></div>' +
        '<div class="d-item"><small>Montant total</small><b>' + money(r.montant) + '</b></div>' +
      '</div>' +
      (r.note ? '<div class="d-note">💬 ' + esc(r.note) + '</div>' : '');

    var foot = '<a class="btn-ghost" href="messages.php">💬 Contacter</a>';
    if (r.statut === 'pending') {
      foot += '<button type="button" class="btn-danger" data-a="refusee">Refuser</button>' +
              '<button type="button" class="btn-gold" data-a="confirmee">Accepter</button>';
    }
    if (r.statut === 'confirmed') {
      foot += '<button type="button" class="btn-danger" data-a="annulee">Annuler</button>';
    }
    $('dFoot').innerHTML = foot;
    $('modal').classList.add('open'); document.body.style.overflow = 'hidden';
  }
  function closeModal() { $('modal').classList.remove('open'); document.body.style.overflow = ''; openId = null; }

  function submitStatut(rid, statut) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'reservations.php';
    form.innerHTML =
      '<input type="hidden" name="reservation_id" value="' + rid + '">' +
      '<input type="hidden" name="statut" value="' + statut + '">' +
      '<input type="hidden" name="csrf" value="' + esc(CSRF) + '">';
    document.body.appendChild(form);
    form.submit();
  }

  $('dFoot').addEventListener('click', function (e) {
    var b = e.target.closest('[data-a]'); if (!b) return;
    var r = byId(openId), a = b.getAttribute('data-a');
    if ((a === 'annulee' || a === 'refusee') && !confirm('Confirmer cette action pour ' + r.client + ' ?')) return;
    submitStatut(r.id, a);
  });
  $('dClose').addEventListener('click', closeModal);
  $('modal').addEventListener('mousedown', function (e) { if (e.target === this) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  renderAll();
  if (FLASH) toast(FLASH[1], FLASH[0] === 'err');
})();
<?php
$page_script = ob_get_clean();
require __DIR__ . '/footer.php';