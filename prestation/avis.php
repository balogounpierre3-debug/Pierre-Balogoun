<?php
/* ============================================================
   avis.php — Avis clients du prestataire
   Les données ci-dessous seront remplacées par la base de données.
   ============================================================ */
$page_title = 'Avis clients';

require __DIR__ . '/header.php';

/* Répartition de TOUS les avis reçus (note => nombre) */
$repartition = [5 => 33, 4 => 4, 3 => 0, 2 => 0, 1 => 0];

/* Avis récents affichés dans la liste */
$avis = [
  ['id' => 1, 'client' => 'TechCorp',        'type' => 'Entreprise',   'date' => '2026-09-20', 'note' => 5, 'texte' => 'Prestation irréprochable pour notre séminaire annuel. Marcus a parfaitement lu l’ambiance de la salle et tout le monde a dansé jusqu’à la fin. Nous reviendrons !', 'reponse' => ''],
  ['id' => 2, 'client' => 'Marc Dubois',     'type' => 'Anniversaire', 'date' => '2026-09-01', 'note' => 5, 'texte' => 'Soirée mémorable pour mes 40 ans. Playlist au top, très professionnel et à l’écoute.', 'reponse' => 'Merci beaucoup Marc, ce fut un plaisir de partager cette soirée avec vous et vos proches !'],
  ['id' => 3, 'client' => 'Léa Fontaine',    'type' => 'Mariage',      'date' => '2026-07-14', 'note' => 5, 'texte' => 'Notre mariage était parfait grâce à Marcus. Il a su accompagner chaque moment, de la cérémonie à la soirée dansante. Merci pour tout !', 'reponse' => 'Merci Léa ! Tous mes vœux de bonheur à vous deux.'],
  ['id' => 4, 'client' => 'Thomas Roux',     'type' => 'Anniversaire', 'date' => '2026-06-22', 'note' => 4, 'texte' => 'Très bonne ambiance et bon matériel. Petit bémol sur l’installation qui a un peu retardé le début de la soirée, mais le résultat était super.', 'reponse' => ''],
  ['id' => 5, 'client' => 'Nadia Benali',    'type' => 'Mariage',      'date' => '2026-05-26', 'note' => 5, 'texte' => 'Un DJ exceptionnel, humain et disponible. Il a pris le temps de comprendre nos goûts musicaux avant le jour J.', 'reponse' => 'Merci Nadia, c’était un honneur d’animer votre mariage.'],
  ['id' => 6, 'client' => 'Groupe Altis',    'type' => 'Entreprise',   'date' => '2026-04-19', 'note' => 5, 'texte' => 'Soirée de lancement réussie, son impeccable et excellente communication en amont.', 'reponse' => ''],
  ['id' => 7, 'client' => 'Hugo Lambert',    'type' => 'Anniversaire', 'date' => '2026-03-10', 'note' => 4, 'texte' => 'Très bon moment, les invités ont adoré. Je recommande.', 'reponse' => 'Merci Hugo, ravi que la soirée vous ait plu !'],
  ['id' => 8, 'client' => 'Claire Dupuis',   'type' => 'Mariage',      'date' => '2026-02-16', 'note' => 5, 'texte' => 'Une organisation parfaite et une ambiance de folie. Marcus a rendu notre mariage inoubliable.', 'reponse' => ''],
];

$total_avis = array_sum($repartition);
$somme = 0; foreach ($repartition as $n => $nb) { $somme += $n * $nb; }
$moyenne = $total_avis ? $somme / $total_avis : 0;
?>

<style>
  /* ---------- Styles propres à la page Avis ---------- */
  .stars { color: var(--gold); letter-spacing: 2px; white-space: nowrap; }
  .stars .off { color: var(--border); }

  .avis-layout { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 20px; align-items: start; }

  /* Résumé */
  .summary { padding: 24px 22px; position: sticky; top: calc(var(--top-h) + 20px); }
  .sum-note { text-align: center; padding-bottom: 18px; border-bottom: 1px solid var(--border); margin-bottom: 18px; }
  .sum-note strong { display: block; font-size: 3.2rem; font-weight: 800; line-height: 1; color: var(--dark); }
  .sum-note .stars { font-size: 1.3rem; display: block; margin: 8px 0 4px; }
  .sum-note span { font-size: .82rem; color: var(--gray); }
  .dist { display: grid; gap: 10px; }
  .dist-row { display: grid; grid-template-columns: 34px minmax(0, 1fr) 30px; gap: 10px; align-items: center; font-size: .82rem; font-weight: 700; }
  .dist-row .bar { height: 8px; }
  .dist-row span:last-child { text-align: right; color: var(--gray); }

  /* Filtres */
  .a-filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
  .a-filters input[type="search"], .a-filters select {
    height: 40px; border: 1px solid var(--border); border-radius: 10px; background: #fff; padding: 0 12px; font-size: .86rem; color: var(--dark);
  }
  .a-filters input[type="search"] { flex: 1 1 200px; min-width: 0; }
  .a-filters input:focus, .a-filters select:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }

  /* Cartes d'avis */
  .a-list { display: grid; gap: 14px; }
  .a-card { padding: 20px 22px; position: relative; transition: all .25s ease; }
  .a-card:hover { box-shadow: var(--shadow-lg); border-color: var(--gold-light); }
  .a-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
  .a-av { width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center; font-weight: 800; color: #fff; flex-shrink: 0; }
  .a-who { flex: 1; min-width: 150px; }
  .a-who h4 { font-size: .95rem; font-weight: 800; }
  .a-who small { font-size: .76rem; color: var(--gray); }
  .a-rate { text-align: right; }
  .a-rate .stars { font-size: 1.05rem; display: block; }
  .tag { display: inline-flex; padding: 3px 10px; border-radius: 999px; font-size: .68rem; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; background: var(--champagne); color: var(--gold-deep); }
  .a-text { margin: 14px 0 0; font-size: .92rem; color: var(--dark); line-height: 1.55; }
  .a-reply { margin-top: 14px; padding: 12px 14px; border-left: 4px solid var(--gold); background: var(--light); border-radius: 0 12px 12px 0; font-size: .88rem; }
  .a-reply b { display: block; font-size: .74rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gold-deep); margin-bottom: 4px; }
  .a-actions { display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }
  .mini-btn {
    height: 34px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark);
    font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; white-space: nowrap;
  }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }
  .mini-btn.gold { background: var(--gold); border-color: var(--gold); box-shadow: var(--gold-shadow); }
  .mini-btn.gold:hover { background: var(--dark); color: var(--gold-light); border-color: var(--dark); }
  .reply-form { margin-top: 14px; display: grid; gap: 10px; }
  .reply-form textarea {
    width: 100%; min-height: 84px; resize: vertical; padding: 11px 13px; border: 1px solid var(--border); border-radius: 10px;
    background: var(--light); font-family: inherit; font-size: .9rem; color: var(--dark);
  }
  .reply-form textarea:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 4px rgba(201,162,39,.18); }
  .reply-form .row { display: flex; gap: 8px; justify-content: flex-end; flex-wrap: wrap; }
  .a-empty { text-align: center; padding: 46px 16px; color: var(--gray); }

  .toast {
    position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center;
  }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  @media (max-width: 1100px) {
    .avis-layout { grid-template-columns: 1fr; }
    .summary { position: static; display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 24px; align-items: center; }
    .sum-note { border-bottom: none; border-right: 1px solid var(--border); margin: 0; padding: 0 24px 0 0; }
  }
  @media (max-width: 720px) {
    .summary { grid-template-columns: 1fr; gap: 18px; padding: 18px 16px; }
    .sum-note { border-right: none; border-bottom: 1px solid var(--border); padding: 0 0 16px; }
    .a-filters > * { flex: 1 1 100% !important; }
    .a-card { padding: 16px; }
    .a-rate { text-align: left; width: 100%; display: flex; align-items: center; gap: 10px; }
    .reply-form .row > * { flex: 1 1 100%; }
  }
</style>

<div class="page-title">
  <h1>Avis clients</h1>
  <div class="crumbs">Cérémonia › <b>Avis</b></div>
</div>

<!-- Statistiques (calculées en JS) -->
<section class="stats" id="aStats"></section>

<div class="avis-layout">

  <!-- Résumé -->
  <aside class="card summary">
    <div class="sum-note">
      <strong id="sumNote"></strong>
      <span class="stars" id="sumStars"></span>
      <span id="sumTotal"></span>
    </div>
    <div class="dist" id="dist"></div>
  </aside>

  <!-- Liste -->
  <section>
    <div class="a-filters">
      <input type="search" id="fSearch" placeholder="Rechercher dans les avis…">
      <select id="fNote" aria-label="Note">
        <option value="">Toutes les notes</option>
        <option value="5">5 étoiles</option>
        <option value="4">4 étoiles</option>
        <option value="3">3 étoiles et moins</option>
      </select>
      <select id="fRep" aria-label="Réponse">
        <option value="">Avec ou sans réponse</option>
        <option value="no">Sans réponse</option>
        <option value="yes">Avec réponse</option>
      </select>
      <select id="fSort" aria-label="Trier">
        <option value="recent">Plus récents</option>
        <option value="best">Meilleures notes</option>
        <option value="worst">Notes les plus basses</option>
      </select>
    </div>
    <div class="a-list" id="aList" aria-live="polite"></div>
  </section>
</div>

<div class="toast" id="toast" role="status"></div>

<?php
/* JS de la page — inséré par footer.php */
ob_start(); ?>
(function () {
  var data = <?= json_encode($avis, JSON_UNESCAPED_UNICODE) ?>;
  var repart = <?= json_encode($repartition) ?>;
  var COLORS = ['#C9A227', '#2A1B3D', '#8A6F26', '#3E2A5A'];
  var editing = null;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function fdate(d) { return new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' }); }
  function stars(n) { var s = ''; for (var i = 1; i <= 5; i++) s += i <= n ? '★' : '<span class="off">★</span>'; return s; }
  function byId(id) { return data.filter(function (a) { return a.id === id; })[0]; }
  function toast(msg) {
    var t = $('toast'); t.textContent = msg; t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2200);
  }

  /* ---------- Résumé ---------- */
  var total = 0, somme = 0;
  Object.keys(repart).forEach(function (n) { total += repart[n]; somme += n * repart[n]; });
  var moy = total ? somme / total : 0;

  function renderSummary() {
    $('sumNote').textContent = moy.toFixed(1).replace('.', ',');
    $('sumStars').innerHTML = stars(Math.round(moy));
    $('sumTotal').textContent = 'Basé sur ' + total + ' avis';
    $('dist').innerHTML = [5, 4, 3, 2, 1].map(function (n) {
      var p = total ? Math.round(repart[n] / total * 100) : 0;
      return '<div class="dist-row"><span>' + n + ' ★</span><div class="bar"><i style="width:' + p + '%"></i></div><span>' + repart[n] + '</span></div>';
    }).join('');
  }

  function renderStats() {
    var sans = data.filter(function (a) { return !a.reponse; }).length;
    var pct5 = total ? Math.round(repart[5] / total * 100) : 0;
    var items = [
      ['Note moyenne', moy.toFixed(1).replace('.', ',') + '/5', '⭐'],
      ['Avis reçus', total, '💬'],
      ['Avis 5 étoiles', pct5 + ' %', '🏆'],
      ['Sans réponse', sans, '✍️']
    ];
    $('aStats').innerHTML = items.map(function (i) {
      return '<div class="card stat"><div><strong>' + esc(i[1]) + '</strong><span>' + i[0] + '</span></div><div class="s-ico">' + i[2] + '</div></div>';
    }).join('');
  }

  /* ---------- Liste ---------- */
  function renderList() {
    var q = $('fSearch').value.trim().toLowerCase(), nf = $('fNote').value, rf = $('fRep').value, sort = $('fSort').value;
    var list = data.filter(function (a) {
      return (!q || (a.client + ' ' + a.texte + ' ' + a.type).toLowerCase().indexOf(q) > -1) &&
             (!nf || (nf === '3' ? a.note <= 3 : a.note === parseInt(nf, 10))) &&
             (!rf || (rf === 'yes') === !!a.reponse);
    });
    list.sort(function (a, b) {
      if (sort === 'best') return b.note - a.note || b.date.localeCompare(a.date);
      if (sort === 'worst') return a.note - b.note || b.date.localeCompare(a.date);
      return b.date.localeCompare(a.date);
    });
    if (!list.length) { $('aList').innerHTML = '<div class="card a-empty">🔎 Aucun avis ne correspond à votre recherche.</div>'; return; }

    $('aList').innerHTML = list.map(function (a) {
      var color = COLORS[a.id % COLORS.length];
      var reply = '';
      if (editing === a.id) {
        reply = '<form class="reply-form" data-id="' + a.id + '"><textarea maxlength="400" placeholder="Votre réponse publique…">' + esc(a.reponse) + '</textarea>' +
                '<div class="row"><button type="button" class="mini-btn" data-act="cancel">Annuler</button><button type="submit" class="mini-btn gold">Publier la réponse</button></div></form>';
      } else if (a.reponse) {
        reply = '<div class="a-reply"><b>Votre réponse</b>' + esc(a.reponse) + '</div>' +
                '<div class="a-actions"><button type="button" class="mini-btn" data-act="reply" data-id="' + a.id + '">✏️ Modifier la réponse</button></div>';
      } else {
        reply = '<div class="a-actions"><button type="button" class="mini-btn gold" data-act="reply" data-id="' + a.id + '">💬 Répondre</button></div>';
      }
      return '<article class="card a-card">' +
        '<div class="a-head">' +
          '<span class="a-av" style="background:' + color + '">' + esc(a.client.charAt(0)) + '</span>' +
          '<div class="a-who"><h4>' + esc(a.client) + '</h4><small>' + fdate(a.date) + ' · <span class="tag">' + esc(a.type) + '</span></small></div>' +
          '<div class="a-rate"><span class="stars">' + stars(a.note) + '</span></div>' +
        '</div>' +
        '<p class="a-text">' + esc(a.texte) + '</p>' + reply +
      '</article>';
    }).join('');
  }

  function renderAll() { renderStats(); renderList(); }

  $('aList').addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'); if (!b) return;
    var act = b.getAttribute('data-act');
    if (act === 'reply') { editing = parseInt(b.getAttribute('data-id'), 10); renderList(); var ta = document.querySelector('.reply-form textarea'); if (ta) ta.focus(); }
    if (act === 'cancel') { editing = null; renderList(); }
  });
  $('aList').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = e.target, id = parseInt(form.getAttribute('data-id'), 10), v = form.querySelector('textarea').value.trim();
    if (!v) { form.querySelector('textarea').focus(); return; }
    byId(id).reponse = v; editing = null; renderAll(); toast('Réponse publiée');
  });
  ['fSearch', 'fNote', 'fRep', 'fSort'].forEach(function (id) { $(id).addEventListener('input', renderList); });

  renderSummary(); renderAll();
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';