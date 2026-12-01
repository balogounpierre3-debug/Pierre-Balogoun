<?php
/* ============================================================
   profil.php — Profil du prestataire (aperçu + modification)
   Les données ci-dessous seront remplacées par la base de données.
   ============================================================ */
$page_title = 'Mon profil';

require __DIR__ . '/header.php';

$profil = [
  'nom'          => $prestataire['nom'],
  'categorie'    => $prestataire['categorie'],
  'ville'        => $prestataire['ville'],
  'bio'          => 'DJ professionnel basé à Paris, spécialisé dans les mariages, anniversaires et soirées d’entreprise. 8 ans d’expérience au service de vos plus beaux moments : je prépare chaque soirée avec vous, de la cérémonie à la dernière danse.',
  'email'        => 'marcus@exemple.fr',
  'tel'          => '+33 6 12 34 56 78',
  'site'         => 'www.djmarcus.fr',
  'instagram'    => '@djmarcus',
  'zone'         => 'Île-de-France · déplacements dans toute la France',
  'specialites'  => ['Mariages', 'Anniversaires', 'Soirées d’entreprise', 'House', 'Années 80', 'Pop / Variété'],
  'membre'       => 'janvier 2024',
  'note'         => 4.9,
  'nb_avis'      => 37,
  'evenements'   => 42,
];

$galerie = [
  'https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=600&q=80',
  'https://images.unsplash.com/photo-1571266028243-d220c9c3b2d3?auto=format&fit=crop&w=600&q=80',
  'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=600&q=80',
];

$avis_recents = [
  ['client' => 'TechCorp',     'type' => 'Entreprise',   'note' => 5, 'texte' => 'Prestation irréprochable pour notre séminaire annuel. Tout le monde a dansé jusqu’à la fin !'],
  ['client' => 'Marc Dubois',  'type' => 'Anniversaire', 'note' => 5, 'texte' => 'Soirée mémorable pour mes 40 ans. Playlist au top, très professionnel et à l’écoute.'],
  ['client' => 'Léa Fontaine', 'type' => 'Mariage',      'note' => 5, 'texte' => 'Notre mariage était parfait grâce à Marcus. Merci pour tout !'],
];
?>

<style>
  /* ---------- Styles propres à la page Profil ---------- */
  .stars { color: var(--gold); letter-spacing: 2px; white-space: nowrap; }
  .stars .off { color: var(--border); }

  /* Carte d'en-tête */
  .hero { overflow: hidden; }
  .cover {
    height: 130px; position: relative;
    background: linear-gradient(135deg, rgba(42,27,61,.95), rgba(62,42,90,.9) 55%, rgba(201,162,39,.8)),
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1400&q=70') center/cover;
  }
  .cover::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4px; background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold)); }
  .hero-body { display: flex; align-items: flex-end; gap: 22px; padding: 0 28px 24px; flex-wrap: wrap; }
  .big-av {
    width: 120px; height: 120px; border-radius: 50%; margin-top: -60px; flex-shrink: 0; position: relative;
    display: grid; place-items: center; font-size: 2.6rem; font-weight: 800; color: var(--dark);
    background: linear-gradient(135deg, var(--gold), var(--gold-light)); border: 5px solid #fff; box-shadow: var(--shadow-lg);
  }
  .big-av .ok { position: absolute; right: 2px; bottom: 4px; width: 32px; height: 32px; border-radius: 50%; background: #fff; color: #10B981; display: grid; place-items: center; font-size: .95rem; border: 3px solid #fff; box-shadow: 0 3px 10px rgba(0,0,0,.15); }
  .hero-info { flex: 1; min-width: 220px; padding-top: 14px; }
  .hero-info h2 { font-size: 1.5rem; font-weight: 800; letter-spacing: -.4px; }
  .hero-info .sub { display: flex; gap: 6px 14px; flex-wrap: wrap; color: var(--gray); font-size: .88rem; margin-top: 4px; font-weight: 600; }
  .chip-ok { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: rgba(16,185,129,.12); color: #047857; font-size: .7rem; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; }
  .hero-actions { display: flex; gap: 10px; flex-wrap: wrap; padding-top: 14px; }
  .btn-ghost {
    height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--border); background: #fff; font-weight: 700; font-size: .88rem;
    cursor: pointer; color: var(--dark); display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: all .2s ease;
  }
  .btn-ghost:hover { background: var(--champagne); border-color: var(--gold); }
  .hero-actions .btn-gold { margin-left: 0; }
  .strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid var(--border); }
  .strip div { padding: 16px 12px; text-align: center; border-right: 1px solid var(--border); }
  .strip div:last-child { border-right: none; }
  .strip strong { display: block; font-size: 1.25rem; font-weight: 800; color: var(--dark); }
  .strip span { font-size: .76rem; color: var(--gray); text-transform: uppercase; letter-spacing: .6px; }

  /* Mise en page */
  .pf-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 20px; align-items: start; }
  .col { display: grid; gap: 20px; min-width: 0; }
  .bio { font-size: .95rem; line-height: 1.65; color: var(--dark); white-space: pre-line; }

  .tags { display: flex; gap: 8px; flex-wrap: wrap; }
  .tag { display: inline-flex; padding: 6px 13px; border-radius: 999px; background: var(--champagne); color: var(--gold-deep); font-size: .8rem; font-weight: 700; border: 1px solid var(--gold-light); }

  .gallery { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
  .gallery .ph { aspect-ratio: 4 / 3; border-radius: 12px; overflow: hidden; background: var(--champagne); }
  .gallery img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s ease; }
  .gallery .ph:hover img { transform: scale(1.06); }

  .rv { padding: 14px 0; border-bottom: 1px solid var(--border); }
  .rv:last-of-type { border-bottom: none; }
  .rv-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 6px; }
  .rv-top b { font-size: .9rem; }
  .rv-top small { color: var(--gray); font-size: .76rem; margin-left: 6px; }
  .rv p { font-size: .88rem; color: var(--dark); }
  .link-more { display: inline-block; margin-top: 8px; font-size: .84rem; font-weight: 800; color: var(--gold-deep); }
  .link-more:hover { text-decoration: underline; }

  /* Infos */
  .info { display: grid; gap: 14px; }
  .info-row { display: grid; grid-template-columns: 30px minmax(0, 1fr); gap: 10px; align-items: start; }
  .info-row .i { width: 30px; height: 30px; border-radius: 8px; background: var(--champagne); display: grid; place-items: center; font-size: .9rem; }
  .info-row small { display: block; font-size: .7rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gray); }
  .info-row b { font-size: .9rem; word-break: break-word; }

  /* Complétion */
  .compl-top { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 8px; }
  .compl-top strong { font-size: 1.6rem; font-weight: 800; color: var(--gold-deep); }
  .check { list-style: none; margin: 14px 0 0; padding: 0; display: grid; gap: 8px; font-size: .84rem; }
  .check li { display: flex; align-items: center; gap: 9px; color: var(--gray); font-weight: 600; }
  .check li.done { color: var(--dark); }
  .check .dot { width: 18px; height: 18px; border-radius: 50%; border: 2px solid var(--border); display: grid; place-items: center; font-size: .65rem; flex-shrink: 0; }
  .check li.done .dot { background: var(--gold); border-color: var(--gold); color: var(--dark); font-weight: 800; }

  /* Modal */
  .modal { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(42,27,61,.55); }
  .modal.open { display: flex; }
  .dialog { width: 100%; max-width: 640px; max-height: calc(100vh - 32px); overflow-y: auto; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); animation: pop .25s ease both; }
  @keyframes pop { from { opacity: 0; transform: translateY(14px) scale(.98); } to { opacity: 1; transform: none; } }
  .dialog-head { display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid var(--border); background: linear-gradient(90deg, var(--champagne), #fff); border-radius: 18px 18px 0 0; position: sticky; top: 0; z-index: 2; }
  .dialog-head h3 { font-size: 1.05rem; font-weight: 800; }
  .x-btn { width: 36px; height: 36px; border-radius: 50%; border: none; background: transparent; font-size: 1.1rem; cursor: pointer; color: var(--gray); }
  .x-btn:hover { background: var(--champagne); color: var(--dark); }
  .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 22px; }
  .fld { display: flex; flex-direction: column; gap: 6px; }
  .fld.full { grid-column: 1 / -1; }
  .fld label { font-size: .8rem; font-weight: 700; }
  .fld input, .fld select, .fld textarea {
    width: 100%; padding: 11px 13px; border: 1px solid var(--border); border-radius: 10px; background: var(--light);
    font-family: inherit; font-size: .92rem; color: var(--dark); transition: all .2s ease;
  }
  .fld textarea { min-height: 120px; resize: vertical; }
  .fld input:focus, .fld select:focus, .fld textarea:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 4px rgba(201,162,39,.18); }
  .fld .hint { font-size: .74rem; color: var(--gray); }
  .fld .err { color: #B91C1C; font-size: .74rem; display: none; }
  .fld.bad input, .fld.bad textarea { border-color: #DC2626; }
  .fld.bad .err { display: block; }
  .dialog-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 0 22px 22px; flex-wrap: wrap; }
  .dialog-foot .btn-gold { margin-left: 0; }

  .toast {
    position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center;
  }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  @media (max-width: 1000px) { .pf-grid { grid-template-columns: 1fr; } }
  @media (max-width: 720px) {
    .cover { height: 100px; }
    .hero-body { flex-direction: column; align-items: center; text-align: center; padding: 0 16px 20px; gap: 10px; }
    .hero-info { padding-top: 0; min-width: 0; width: 100%; }
    .hero-info .sub { justify-content: center; }
    .hero-actions { justify-content: center; width: 100%; padding-top: 6px; }
    .hero-actions > * { flex: 1 1 100%; }
    .strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .strip div:nth-child(2) { border-right: none; }
    .strip div:nth-child(-n+2) { border-bottom: 1px solid var(--border); }
    .gallery { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .modal { padding: 0; align-items: flex-end; }
    .dialog { max-width: none; max-height: 94vh; border-radius: 18px 18px 0 0; }
    .form-grid { grid-template-columns: 1fr; padding: 16px; }
    .dialog-foot { padding: 0 16px 18px; }
    .dialog-foot > * { flex: 1 1 100%; }
  }
</style>

<div class="page-title">
  <h1>Mon profil</h1>
  <div class="crumbs">Cérémonia › <b>Profil</b></div>
</div>

<!-- En-tête du profil -->
<section class="card hero">
  <div class="cover"></div>
  <div class="hero-body">
    <div class="big-av"><span id="hInits"></span><span class="ok" title="Prestataire vérifié">✓</span></div>
    <div class="hero-info">
      <h2 id="hNom"></h2>
      <div class="sub">
        <span>🎧 <span id="hCat"></span></span>
        <span>📍 <span id="hVille"></span></span>
        <span class="chip-ok">✓ Vérifié</span>
      </div>
    </div>
    <div class="hero-actions">
      <button type="button" class="btn-ghost" id="btnShare">🔗 Partager</button>
      <button type="button" class="btn-gold" id="btnEdit">✏️ Modifier le profil</button>
    </div>
  </div>
  <div class="strip">
    <div><strong id="sEvt"></strong><span>Événements</span></div>
    <div><strong id="sNote"></strong><span>Note moyenne</span></div>
    <div><strong id="sAvis"></strong><span>Avis clients</span></div>
    <div><strong id="sMembre"></strong><span>Membre depuis</span></div>
  </div>
</section>

<div class="pf-grid">

  <!-- Colonne principale -->
  <div class="col">
    <section class="card">
      <div class="card-head"><h3>À propos</h3></div>
      <div class="card-body"><p class="bio" id="pBio"></p></div>
    </section>

    <section class="card">
      <div class="card-head"><h3>Galerie</h3></div>
      <div class="card-body">
        <div class="gallery">
          <?php foreach ($galerie as $i => $src): ?>
          <div class="ph"><img src="<?= e($src) ?>" alt="Réalisation <?= $i + 1 ?>" loading="lazy"></div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="card">
      <div class="card-head"><h3>Derniers avis</h3><span class="stars" id="avgStars"></span></div>
      <div class="card-body">
        <?php foreach ($avis_recents as $a): ?>
        <div class="rv">
          <div class="rv-top">
            <span><b><?= e($a['client']) ?></b><small><?= e($a['type']) ?></small></span>
            <span class="stars"><?= str_repeat('★', (int)$a['note']) ?><span style="color:var(--border)"><?= str_repeat('★', 5 - (int)$a['note']) ?></span></span>
          </div>
          <p><?= e($a['texte']) ?></p>
        </div>
        <?php endforeach; ?>
        <a class="link-more" href="avis.php">Voir tous les avis →</a>
      </div>
    </section>
  </div>

  <!-- Colonne latérale -->
  <div class="col">
    <section class="card">
      <div class="card-head"><h3>Profil complété</h3></div>
      <div class="card-body">
        <div class="compl-top"><strong id="cPct"></strong><span style="font-size:.78rem;color:var(--gray)">Un profil complet attire plus de clients</span></div>
        <div class="bar"><i id="cBar" style="width:0"></i></div>
        <ul class="check" id="cList"></ul>
      </div>
    </section>

    <section class="card">
      <div class="card-head"><h3>Informations</h3></div>
      <div class="card-body info" id="pInfo"></div>
    </section>

    <section class="card">
      <div class="card-head"><h3>Spécialités</h3></div>
      <div class="card-body"><div class="tags" id="pTags"></div></div>
    </section>
  </div>
</div>

<!-- Fenêtre de modification -->
<div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="mTitle">
  <form class="dialog" id="pForm" novalidate>
    <div class="dialog-head">
      <h3 id="mTitle">Modifier mon profil</h3>
      <button type="button" class="x-btn" id="mClose" aria-label="Fermer">✕</button>
    </div>
    <div class="form-grid">
      <div class="fld" id="gNom"><label for="mNom">Nom d'affichage</label><input id="mNom" type="text" maxlength="50"><span class="err">Le nom est obligatoire.</span></div>
      <div class="fld"><label for="mCat">Catégorie</label>
        <select id="mCat"><option>DJ &amp; ambiance</option><option>Traiteur</option><option>Décoration</option><option>Photographe</option><option>Lieu de réception</option></select>
      </div>
      <div class="fld" id="gEmail"><label for="mEmail">E-mail</label><input id="mEmail" type="email"><span class="err">Adresse e-mail invalide.</span></div>
      <div class="fld"><label for="mTel">Téléphone</label><input id="mTel" type="tel"></div>
      <div class="fld"><label for="mVille">Ville</label><input id="mVille" type="text"></div>
      <div class="fld"><label for="mZone">Zone d'intervention</label><input id="mZone" type="text"></div>
      <div class="fld"><label for="mSite">Site web</label><input id="mSite" type="text" placeholder="www.monsite.fr"></div>
      <div class="fld"><label for="mInsta">Instagram</label><input id="mInsta" type="text" placeholder="@moncompte"></div>
      <div class="fld full"><label for="mSpec">Spécialités</label><input id="mSpec" type="text" placeholder="Mariages, Anniversaires, House…"><span class="hint">Séparez-les par des virgules.</span></div>
      <div class="fld full" id="gBio"><label for="mBio">Présentation</label><textarea id="mBio" maxlength="600"></textarea><span class="err">Écrivez une courte présentation.</span></div>
    </div>
    <div class="dialog-foot">
      <button type="button" class="btn-ghost" id="mCancel">Annuler</button>
      <button type="submit" class="btn-gold">Enregistrer</button>
    </div>
  </form>
</div>

<div class="toast" id="toast" role="status"></div>

<?php
/* JS de la page — inséré par footer.php */
ob_start(); ?>
(function () {
  var p = <?= json_encode($profil, JSON_UNESCAPED_UNICODE) ?>;
  var nbPhotos = <?= count($galerie) ?>;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function stars(n) { var s = ''; for (var i = 1; i <= 5; i++) s += i <= n ? '★' : '<span class="off">★</span>'; return s; }
  function initials(n) {
    var w = n.replace(/[^A-Za-zÀ-ÿ0-9 ]/g, ' ').trim().split(/\s+/).filter(Boolean);
    if (!w.length) return '?';
    return (w.length > 1 ? w[0][0] + w[1][0] : w[0].slice(0, 2)).toUpperCase();
  }
  function toast(msg) {
    var t = $('toast'); t.textContent = msg; t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2200);
  }

  /* ---------- Affichage ---------- */
  function render() {
    $('hInits').textContent = initials(p.nom);
    $('hNom').textContent = p.nom; $('hCat').textContent = p.categorie; $('hVille').textContent = p.ville;
    $('sEvt').textContent = p.evenements; $('sNote').textContent = String(p.note).replace('.', ',') + '/5';
    $('sAvis').textContent = p.nb_avis; $('sMembre').textContent = p.membre;
    $('avgStars').innerHTML = stars(Math.round(p.note));
    $('pBio').textContent = p.bio;
    $('pTags').innerHTML = p.specialites.length
      ? p.specialites.map(function (t) { return '<span class="tag">' + esc(t) + '</span>'; }).join('')
      : '<span style="color:var(--gray);font-size:.86rem">Aucune spécialité renseignée.</span>';

    var rows = [['✉️', 'E-mail', p.email], ['📞', 'Téléphone', p.tel], ['📍', 'Zone d’intervention', p.zone], ['🌐', 'Site web', p.site], ['📸', 'Instagram', p.instagram]];
    $('pInfo').innerHTML = rows.filter(function (r) { return r[2]; }).map(function (r) {
      return '<div class="info-row"><span class="i">' + r[0] + '</span><div><small>' + r[1] + '</small><b>' + esc(r[2]) + '</b></div></div>';
    }).join('');

    var checks = [
      ['Nom et catégorie', !!p.nom && !!p.categorie],
      ['Présentation détaillée', p.bio.length >= 60],
      ['E-mail et téléphone', !!p.email && !!p.tel],
      ['Site web ou Instagram', !!p.site || !!p.instagram],
      ['Au moins 3 spécialités', p.specialites.length >= 3],
      ['Au moins 3 photos', nbPhotos >= 3]
    ];
    var done = checks.filter(function (c) { return c[1]; }).length, pct = Math.round(done / checks.length * 100);
    $('cPct').textContent = pct + ' %'; $('cBar').style.width = pct + '%';
    $('cList').innerHTML = checks.map(function (c) {
      return '<li class="' + (c[1] ? 'done' : '') + '"><span class="dot">' + (c[1] ? '✓' : '') + '</span>' + c[0] + '</li>';
    }).join('');
  }

  /* ---------- Modal ---------- */
  function openModal() {
    $('mNom').value = p.nom; $('mCat').value = p.categorie; $('mEmail').value = p.email; $('mTel').value = p.tel;
    $('mVille').value = p.ville; $('mZone').value = p.zone; $('mSite').value = p.site; $('mInsta').value = p.instagram;
    $('mSpec').value = p.specialites.join(', '); $('mBio').value = p.bio;
    ['gNom', 'gEmail', 'gBio'].forEach(function (g) { $(g).classList.remove('bad'); });
    $('modal').classList.add('open'); document.body.style.overflow = 'hidden';
    setTimeout(function () { $('mNom').focus(); }, 50);
  }
  function closeModal() { $('modal').classList.remove('open'); document.body.style.overflow = ''; }

  $('btnEdit').addEventListener('click', openModal);
  $('mClose').addEventListener('click', closeModal);
  $('mCancel').addEventListener('click', closeModal);
  $('modal').addEventListener('mousedown', function (e) { if (e.target === this) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  $('pForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var nom = $('mNom').value.trim(), email = $('mEmail').value.trim(), bio = $('mBio').value.trim();
    var okN = nom.length > 0, okE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email), okB = bio.length > 0;
    $('gNom').classList.toggle('bad', !okN); $('gEmail').classList.toggle('bad', !okE); $('gBio').classList.toggle('bad', !okB);
    if (!(okN && okE && okB)) return;

    p.nom = nom; p.categorie = $('mCat').value; p.email = email; p.tel = $('mTel').value.trim();
    p.ville = $('mVille').value.trim(); p.zone = $('mZone').value.trim(); p.site = $('mSite').value.trim(); p.instagram = $('mInsta').value.trim();
    p.bio = bio;
    p.specialites = $('mSpec').value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    closeModal(); render(); toast('Profil mis à jour');
  });

  /* ---------- Partager ---------- */
  $('btnShare').addEventListener('click', function () {
    var url = window.location.href;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () { toast('Lien copié'); }, function () { toast('Copie impossible'); });
    } else {
      var t = document.createElement('textarea'); t.value = url; document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); toast('Lien copié'); } catch (x) { toast('Copie impossible'); }
      document.body.removeChild(t);
    }
  });

  render();
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';