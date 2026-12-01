<?php
/* ============================================================
   reservations.php — Gestion des réservations du prestataire
   Les données ci-dessous seront remplacées par la base de données.
   ============================================================ */
$page_title = 'Réservations';

require __DIR__ . '/header.php';

$reservations = [
  ['id' => 1, 'ref' => 'RES-1042', 'client' => 'Camille Moreau', 'titre' => 'Mariage — Camille & Lucas', 'type' => 'Mariage',      'date' => '2026-11-14', 'heure' => '20:00', 'lieu' => 'Domaine des Ors · Bordeaux', 'invites' => 180, 'montant' => 650, 'acompte' => 200, 'statut' => 'confirmed', 'note' => 'Souhaite échanger sur la playlist du mariage.'],
  ['id' => 2, 'ref' => 'RES-1038', 'client' => 'Julien Petit',   'titre' => 'Anniversaire — Soirée privée', 'type' => 'Anniversaire', 'date' => '2026-10-24', 'heure' => '21:00', 'lieu' => 'Paris 11e',                  'invites' => 80,  'montant' => 450, 'acompte' => 150, 'statut' => 'pending',   'note' => 'Demande de confirmation du tarif pour 80 invités.'],
  ['id' => 3, 'ref' => 'RES-1051', 'client' => 'Sophie Laurent', 'titre' => 'Soirée de fiançailles',        'type' => 'Anniversaire', 'date' => '2026-12-05', 'heure' => '19:30', 'lieu' => 'Lyon 6e',                    'invites' => 120, 'montant' => 500, 'acompte' => 250, 'statut' => 'confirmed', 'note' => ''],
  ['id' => 4, 'ref' => 'RES-1060', 'client' => 'Aline Bernard',  'titre' => 'Mariage — Aline & Karim',      'type' => 'Mariage',      'date' => '2026-11-28', 'heure' => '18:00', 'lieu' => 'Château de Pierre · Marseille','invites' => 140, 'montant' => 650, 'acompte' => 0,   'statut' => 'pending',   'note' => 'Attend un devis détaillé avec option éclairage.'],
  ['id' => 5, 'ref' => 'RES-0991', 'client' => 'TechCorp',       'titre' => 'Séminaire annuel',             'type' => 'Entreprise',   'date' => '2026-09-18', 'heure' => '19:00', 'lieu' => 'Lyon',                        'invites' => 200, 'montant' => 800, 'acompte' => 800, 'statut' => 'done',      'note' => ''],
  ['id' => 6, 'ref' => 'RES-0950', 'client' => 'Marc Dubois',    'titre' => 'Anniversaire 40 ans',          'type' => 'Anniversaire', 'date' => '2026-08-30', 'heure' => '20:30', 'lieu' => 'Lille',                       'invites' => 60,  'montant' => 400, 'acompte' => 400, 'statut' => 'done',      'note' => ''],
  ['id' => 7, 'ref' => 'RES-1029', 'client' => 'Paul Girard',    'titre' => 'Soirée d’entreprise',          'type' => 'Entreprise',   'date' => '2026-10-10', 'heure' => '20:00', 'lieu' => 'Paris 8e',                    'invites' => 90,  'montant' => 700, 'acompte' => 0,   'statut' => 'cancelled', 'note' => 'Annulée par le client.'],
];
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
  .st-cancelled { background: rgba(220,38,38,.1);   color: #B91C1C; }
  .mini-btn {
    height: 34px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark);
    font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; white-space: nowrap;
  }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }
  .empty-row { text-align: center; padding: 46px 16px !important; color: var(--gray); }

  /* ---------- Fenêtre détail ---------- */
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
  .d-item small { display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); margin-bottom: 2px; }
  .d-item b { font-size: .92rem; }
  .d-note { background: var(--light); border: 1px dashed var(--gold); border-radius: 12px; padding: 12px 14px; font-size: .86rem; color: var(--dark); }
  .d-pay { background: var(--champagne); border-radius: 12px; padding: 14px; }
  .d-pay .prog { margin-top: 8px; }
  .dialog-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 0 22px 22px; flex-wrap: wrap; }
  .btn-ghost, .btn-danger {
    height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--border); background: #fff;
    font-weight: 700; font-size: .88rem; cursor: pointer; color: var(--dark); display: inline-flex; align-items: center; justify-content: center; transition: all .2s ease;
  }
  .btn-ghost:hover { background: var(--champagne); border-color: var(--gold); }
  .btn-danger { color: #B91C1C; }
  .btn-danger:hover { background: #FEF2F2; border-color: #DC2626; }
  .dialog-foot .btn-gold { margin-left: 0; }

  .toast {
    position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center;
  }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  @media (max-width: 900px) {
    /* tableau → cartes */
    .r-table, .r-table tbody, .r-table tr, .r-table td { display: block; width: 100%; }
    .r-table thead { display: none; }
    .r-table tr { padding: 14px 4px; border-bottom: 1px solid var(--border); }
    .r-table tr:last-child { border-bottom: none; }
    .r-table td { border: none; padding: 5px 0; display: flex; justify-content: space-between; align-items: center; gap: 14px; text-align: right; }
    .r-table td::before { content: attr(data-label); font-weight: 700; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); text-align: left; flex-shrink: 0; }
    .r-table td.td-act { justify-content: flex-end; padding-top: 8px; }
    .r-table td.td-act::before { display: none; }
    .r-table .prog { min-width: 0; width: 150px; }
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

<!-- Statistiques (calculées en JS) -->
<section class="stats" id="rStats"></section>

<!-- Onglets + recherche -->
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

<!-- Tableau -->
<div class="card">
  <div class="card-body tbl-scroll" style="padding-top:8px">
    <table class="r-table">
      <thead>
        <tr><th>Client</th><th>Événement</th><th>Date</th><th>Lieu</th><th>Montant</th><th>Acompte</th><th>Statut</th><th></th></tr>
      </thead>
      <tbody id="rBody" aria-live="polite"></tbody>
    </table>
  </div>
</div>

<!-- Fenêtre détail -->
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
/* JS de la page — inséré par footer.php */
ob_start(); ?>
(function () {
  var data = <?= json_encode($reservations, JSON_UNESCAPED_UNICODE) ?>;
  var LABELS = { pending: 'En attente', confirmed: 'Confirmée', done: 'Terminée', cancelled: 'Annulée' };
  var TABS = [['all', 'Toutes'], ['pending', 'En attente'], ['confirmed', 'Confirmées'], ['done', 'Terminées'], ['cancelled', 'Annulées']];
  var tab = 'all', openId = null;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function eur(n) { return Number(n).toLocaleString('fr-FR') + ' €'; }
  function fdate(d) { return new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }); }
  function fdateLong(d) { return new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); }
  function pct(r) { return r.montant ? Math.round(r.acompte / r.montant * 100) : 0; }
  function byId(id) { return data.filter(function (r) { return r.id === id; })[0]; }
  function count(s) { return s === 'all' ? data.length : data.filter(function (r) { return r.statut === s; }).length; }

  /* ---------- Statistiques ---------- */
  function renderStats() {
    var conf = data.filter(function (r) { return r.statut === 'confirmed'; });
    var reste = conf.reduce(function (s, r) { return s + (r.montant - r.acompte); }, 0);
    var items = [
      ['En attente', count('pending'), '⏳'],
      ['Confirmées', count('confirmed'), '✅'],
      ['Terminées', count('done'), '🎉'],
      ['Reste à encaisser', eur(reste), '💶']
    ];
    $('rStats').innerHTML = items.map(function (i) {
      return '<div class="card stat"><div><strong>' + esc(i[1]) + '</strong><span>' + i[0] + '</span></div><div class="s-ico">' + i[2] + '</div></div>';
    }).join('');
  }

  /* ---------- Onglets ---------- */
  function renderTabs() {
    $('tabs').innerHTML = TABS.map(function (t) {
      return '<button type="button" role="tab" class="tab' + (tab === t[0] ? ' on' : '') + '" data-t="' + t[0] + '">' + t[1] + ' <span class="n">' + count(t[0]) + '</span></button>';
    }).join('');
  }
  $('tabs').addEventListener('click', function (e) {
    var b = e.target.closest('.tab'); if (!b) return;
    tab = b.getAttribute('data-t'); renderTabs(); renderTable();
  });

  /* ---------- Tableau ---------- */
  function renderTable() {
    var q = $('fSearch').value.trim().toLowerCase(), sort = $('fSort').value;
    var list = data.filter(function (r) {
      return (tab === 'all' || r.statut === tab) &&
             (!q || (r.client + ' ' + r.titre + ' ' + r.lieu + ' ' + r.ref).toLowerCase().indexOf(q) > -1);
    });
    list.sort(function (a, b) {
      if (sort === 'montant-desc') return b.montant - a.montant;
      return sort === 'date-desc' ? b.date.localeCompare(a.date) : a.date.localeCompare(b.date);
    });
    if (!list.length) { $('rBody').innerHTML = '<tr><td colspan="8" class="empty-row">🔎 Aucune réservation trouvée.</td></tr>'; return; }
    $('rBody').innerHTML = list.map(function (r) {
      return '<tr>' +
        '<td data-label="Client"><div class="cell-main">' + esc(r.client) + '</div><div class="cell-sub">' + esc(r.ref) + '</div></td>' +
        '<td data-label="Événement"><div class="cell-main">' + esc(r.type) + '</div><div class="cell-sub">👥 ' + r.invites + ' invités</div></td>' +
        '<td data-label="Date"><div class="cell-main">' + fdate(r.date) + '</div><div class="cell-sub">' + esc(r.heure) + '</div></td>' +
        '<td data-label="Lieu">' + esc(r.lieu) + '</td>' +
        '<td data-label="Montant"><b>' + eur(r.montant) + '</b></td>' +
        '<td data-label="Acompte"><div class="prog"><div class="bar"><i style="width:' + pct(r) + '%"></i></div><b>' + pct(r) + '%</b></div></td>' +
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
  function toast(msg) {
    var t = $('toast'); t.textContent = msg; t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2200);
  }

  /* ---------- Détail ---------- */
  function openModal(id) {
    var r = byId(id); if (!r) return; openId = id;
    $('dTitle').textContent = r.titre;
    $('dRef').innerHTML = esc(r.ref) + ' · <span class="badge st-' + r.statut + '">' + LABELS[r.statut] + '</span>';
    $('dBody').innerHTML =
      '<div class="d-grid">' +
        '<div class="d-item"><small>Client</small><b>' + esc(r.client) + '</b></div>' +
        '<div class="d-item"><small>Type</small><b>' + esc(r.type) + '</b></div>' +
        '<div class="d-item"><small>Date</small><b>' + fdateLong(r.date) + ' à ' + esc(r.heure) + '</b></div>' +
        '<div class="d-item"><small>Lieu</small><b>' + esc(r.lieu) + '</b></div>' +
        '<div class="d-item"><small>Invités</small><b>' + r.invites + '</b></div>' +
        '<div class="d-item"><small>Montant total</small><b>' + eur(r.montant) + '</b></div>' +
      '</div>' +
      '<div class="d-pay"><b>Acompte : ' + eur(r.acompte) + ' sur ' + eur(r.montant) + '</b>' +
        '<div class="prog"><div class="bar"><i style="width:' + pct(r) + '%"></i></div><b>' + pct(r) + '%</b></div></div>' +
      (r.note ? '<div class="d-note">💬 ' + esc(r.note) + '</div>' : '');

    var foot = '<a class="btn-ghost" href="messages.php">💬 Contacter</a>';
    if (r.statut === 'pending')   foot += '<button type="button" class="btn-danger" data-a="cancelled">Refuser</button><button type="button" class="btn-gold" data-a="confirmed">Accepter</button>';
    if (r.statut === 'confirmed') foot += '<button type="button" class="btn-danger" data-a="cancelled">Annuler</button><button type="button" class="btn-gold" data-a="done">Marquer terminée</button>';
    $('dFoot').innerHTML = foot;
    $('modal').classList.add('open'); document.body.style.overflow = 'hidden';
  }
  function closeModal() { $('modal').classList.remove('open'); document.body.style.overflow = ''; openId = null; }

  $('dFoot').addEventListener('click', function (e) {
    var b = e.target.closest('[data-a]'); if (!b) return;
    var r = byId(openId), a = b.getAttribute('data-a');
    if (a === 'cancelled' && !confirm('Confirmer cette action pour ' + r.client + ' ?')) return;
    r.statut = a;
    var msg = { confirmed: 'Réservation acceptée', done: 'Réservation marquée terminée', cancelled: 'Réservation annulée' }[a];
    closeModal(); renderAll(); toast(msg);
  });
  $('dClose').addEventListener('click', closeModal);
  $('modal').addEventListener('mousedown', function (e) { if (e.target === this) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  renderAll();
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';