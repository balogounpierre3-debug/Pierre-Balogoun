<?php
/* ============================================================
   categories.php — Catégories de prestations (par type : salle / cuisine)
   Table : categorie (liée à prestataire)
   ============================================================ */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../include/connect.php';   // fournit $inscrit (PDO)

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* ---------- Garde-fou ---------- */
if (empty($_SESSION['connecte']) || empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}
$user_id = (int) $_SESSION['user_id'];
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }

const TYPES = ['salle' => 'Salle', 'cuisine' => 'Cuisine'];

/* ---------- Traitement des formulaires ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Session expirée, rechargez la page.');
        }
        $s = $inscrit->prepare("SELECT statut FROM prestataire WHERE id = ? LIMIT 1");
        $s->execute([$user_id]);
        $stPrest = $s->fetchColumn();
        if (!$stPrest || in_array($stPrest, ['incomplet', 'en_attente', 'refuse'], true)) {
            throw new RuntimeException('Votre profil doit être validé pour gérer des catégories.');
        }

        $action = $_POST['action'] ?? '';
        $id     = (int)($_POST['id'] ?? 0);

        if ($action === 'delete') {
            $s = $inscrit->prepare("DELETE FROM categorie WHERE id = ? AND prestataire_id = ?");
            $s->execute([$id, $user_id]);
            if (!$s->rowCount()) throw new RuntimeException('Catégorie introuvable.');
            $_SESSION['flash'] = ['ok', 'Catégorie supprimée'];

        } elseif ($action === 'save') {
            $nom  = trim($_POST['nom'] ?? '');
            $type = $_POST['type'] ?? '';
            $desc = trim($_POST['description'] ?? '');

            if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) throw new RuntimeException('Le nom doit contenir 2 à 80 caractères.');
            if (!isset(TYPES[$type]))                        throw new RuntimeException('Type invalide.');
            if (mb_strlen($desc) > 255)                      throw new RuntimeException('Description trop longue (255 caractères max).');
            $desc = $desc === '' ? null : $desc;

            if ($id) {
                $s = $inscrit->prepare("SELECT type FROM categorie WHERE id = ? AND prestataire_id = ?");
                $s->execute([$id, $user_id]);
                $ancienType = $s->fetchColumn();
                if ($ancienType === false) throw new RuntimeException('Catégorie introuvable.');
                if ($ancienType !== $type) {
                    $s = $inscrit->prepare("SELECT COUNT(*) FROM prestation WHERE categorie_id = ?");
                    $s->execute([$id]);
                    if ((int)$s->fetchColumn() > 0) {
                        throw new RuntimeException('Impossible de changer le type : des prestations utilisent cette catégorie.');
                    }
                }
                $inscrit->prepare("UPDATE categorie SET nom=?, type=?, description=? WHERE id=? AND prestataire_id=?")
                        ->execute([$nom, $type, $desc, $id, $user_id]);
                $_SESSION['flash'] = ['ok', 'Catégorie modifiée'];
            } else {
                $inscrit->prepare("INSERT INTO categorie (prestataire_id, nom, type, description) VALUES (?,?,?,?)")
                        ->execute([$user_id, $nom, $type, $desc]);
                $_SESSION['flash'] = ['ok', 'Catégorie ajoutée'];
            }
        }
    } catch (RuntimeException $ex) {
        $_SESSION['flash'] = ['err', $ex->getMessage()];
    } catch (PDOException $ex) {
        $dup = isset($ex->errorInfo[1]) && (int)$ex->errorInfo[1] === 1062;
        $_SESSION['flash'] = ['err', $dup ? 'Cette catégorie existe déjà pour ce type.' : 'Erreur base de données.'];
    }
    header('Location: categories.php');
    exit;
}

/* ---------- Lecture ---------- */
$s = $inscrit->prepare("SELECT c.id, c.nom, c.type, c.description, COUNT(p.id) AS nb
                          FROM categorie c
                          LEFT JOIN prestation p ON p.categorie_id = c.id
                         WHERE c.prestataire_id = ?
                         GROUP BY c.id, c.nom, c.type, c.description
                         ORDER BY c.type, c.nom");
$s->execute([$user_id]);
$categories = $s->fetchAll(PDO::FETCH_ASSOC);
foreach ($categories as &$c) { $c['id'] = (int)$c['id']; $c['nb'] = (int)$c['nb']; }
unset($c);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$page_title = 'Catégories';
require __DIR__ . '/header.php';
?>

<style>
  .c-filters { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
  .c-filters select, .c-filters input[type="search"] {
    height: 40px; border: 1px solid var(--border); border-radius: 10px; background: #fff; padding: 0 12px; font-size: .88rem; color: var(--dark);
  }
  .c-filters input[type="search"] { flex: 1 1 240px; max-width: 360px; }
  .c-filters input:focus, .c-filters select:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .c-filters .btn-gold { margin-left: auto; }

  .c-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; margin-top: 18px; }
  .c-card { display: flex; flex-direction: column; gap: 8px; padding: 18px 20px; transition: all .25s ease; }
  .c-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: var(--gold-light); }
  .c-type { font-size: .72rem; font-weight: 800; color: var(--gold-deep); text-transform: uppercase; letter-spacing: .8px; }
  .c-card h3 { font-size: 1.05rem; font-weight: 800; }
  .c-desc { font-size: .86rem; color: var(--gray); flex: 1; }
  .c-meta { font-size: .8rem; color: var(--gray); font-weight: 600; }
  .c-foot { display: flex; gap: 6px; justify-content: flex-end; padding-top: 12px; border-top: 1px solid var(--border); }
  .mini-btn { height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark); font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }
  .mini-btn.danger:hover { border-color: #DC2626; background: #FEF2F2; color: #B91C1C; }
  .empty { text-align: center; padding: 50px 20px; color: var(--gray); grid-column: 1 / -1; }
  .empty .e-ico { font-size: 2.4rem; display: block; margin-bottom: 8px; }

  .modal { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(42,27,61,.55); }
  .modal.open { display: flex; }
  .dialog { width: 100%; max-width: 480px; max-height: calc(100vh - 32px); overflow-y: auto; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); }
  .dialog-head { display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid var(--border); background: linear-gradient(90deg, var(--champagne), #fff); border-radius: 18px 18px 0 0; }
  .dialog-head h3 { font-size: 1.05rem; font-weight: 800; }
  .x-btn { width: 36px; height: 36px; border-radius: 50%; border: none; background: transparent; font-size: 1.1rem; cursor: pointer; color: var(--gray); }
  .x-btn:hover { background: var(--champagne); color: var(--dark); }
  .form-grid { display: grid; gap: 16px; padding: 22px; }
  .fld { display: flex; flex-direction: column; gap: 6px; }
  .fld label { font-size: .8rem; font-weight: 700; }
  .fld input[type="text"], .fld select, .fld textarea {
    width: 100%; padding: 11px 13px; border: 1px solid var(--border); border-radius: 10px; background: var(--light); font-size: .92rem; color: var(--dark);
  }
  .fld textarea { min-height: 80px; resize: vertical; }
  .fld input:focus, .fld select:focus, .fld textarea:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 4px rgba(201,162,39,.18); }
  .fld .err { color: #B91C1C; font-size: .74rem; display: none; }
  .fld.bad input { border-color: #DC2626; }
  .fld.bad .err { display: block; }
  .dialog-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 0 22px 22px; flex-wrap: wrap; }
  .btn-ghost { height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--border); background: #fff; font-weight: 700; font-size: .88rem; cursor: pointer; color: var(--dark); }
  .btn-ghost:hover { background: var(--champagne); border-color: var(--gold); }
  .dialog-foot .btn-gold { margin-left: 0; }

  .toast { position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center; }
  .toast.err { background: #991B1B; color: #fff; }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  @media (max-width: 720px) {
    .c-filters > * { flex: 1 1 100%; max-width: none !important; }
    .c-filters .btn-gold { margin-left: 0; }
    .c-grid { grid-template-columns: 1fr; }
    .modal { padding: 0; align-items: flex-end; }
    .dialog { max-width: none; border-radius: 18px 18px 0 0; }
    .dialog-foot > * { flex: 1 1 100%; }
  }
</style>

<div class="page-title">
  <h1>Catégories</h1>
  <div class="crumbs">Cérémonia › <b>Catégories</b></div>
</div>

<section class="stats" id="cStats"></section>

<div class="c-filters">
  <input type="search" id="fSearch" placeholder="🔍 Rechercher une catégorie…">
  <select id="fType" aria-label="Type">
    <option value="">Tous les types</option>
    <?php foreach (TYPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <button class="btn-gold" type="button" id="btnNew">＋ Nouvelle catégorie</button>
</div>

<section class="c-grid" id="cGrid" aria-live="polite"></section>

<!-- Fenêtre ajout / modification -->
<div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="mTitle">
  <form class="dialog" id="cForm" method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" id="mId" value="">
    <div class="dialog-head">
      <h3 id="mTitle">Nouvelle catégorie</h3>
      <button type="button" class="x-btn" id="mClose" aria-label="Fermer">✕</button>
    </div>
    <div class="form-grid">
      <div class="fld">
        <label for="mType">Type</label>
        <select id="mType" name="type">
          <?php foreach (TYPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld" id="gNom">
        <label for="mNom">Nom de la catégorie</label>
        <input id="mNom" name="nom" type="text" maxlength="80" placeholder="Ex. Salle de mariage / Cuisine béninoise">
        <span class="err">Le nom est obligatoire (2 caractères minimum).</span>
      </div>
      <div class="fld">
        <label for="mDesc">Description (facultatif)</label>
        <textarea id="mDesc" name="description" maxlength="255" placeholder="Quelques mots sur cette catégorie…"></textarea>
      </div>
    </div>
    <div class="dialog-foot">
      <button type="button" class="btn-ghost" id="mCancel">Annuler</button>
      <button type="submit" class="btn-gold">Enregistrer</button>
    </div>
  </form>
</div>

<form id="delForm" method="post" style="display:none">
  <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" id="delId">
</form>

<div class="toast" id="toast" role="status"></div>

<?php
ob_start(); ?>
(function () {
  var data  = <?= json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var flash = <?= json_encode($flash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var TYPES = <?= json_encode(TYPES, JSON_UNESCAPED_UNICODE) ?>;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

  function renderStats() {
    var c = function (t) { return data.filter(function (x) { return x.type === t; }).length; };
    var items = [['Catégories', data.length, '🏷️'], ['Salle', c('salle'), '🏛️'], ['Cuisine', c('cuisine'), '🍽️']];
    $('cStats').innerHTML = items.map(function (i) {
      return '<div class="card stat"><div><strong>' + i[1] + '</strong><span>' + i[0] + '</span></div><div class="s-ico">' + i[2] + '</div></div>';
    }).join('');
  }

  function renderGrid() {
    var q = $('fSearch').value.trim().toLowerCase(), t = $('fType').value;
    var list = data.filter(function (c) {
      return (!q || (c.nom + ' ' + (c.description || '')).toLowerCase().indexOf(q) > -1) && (!t || c.type === t);
    });
    if (!list.length) {
      $('cGrid').innerHTML = '<div class="empty card"><span class="e-ico">🏷️</span>' + (data.length ? 'Aucune catégorie trouvée.' : 'Aucune catégorie pour le moment. Cliquez sur « Nouvelle catégorie ».') + '</div>';
      return;
    }
    $('cGrid').innerHTML = list.map(function (c) {
      return '<article class="card c-card" data-id="' + c.id + '">' +
        '<div class="c-type">' + esc(TYPES[c.type]) + '</div>' +
        '<h3>' + esc(c.nom) + '</h3>' +
        '<p class="c-desc">' + esc(c.description || '—') + '</p>' +
        '<div class="c-meta">📦 ' + c.nb + ' prestation(s)</div>' +
        '<div class="c-foot">' +
          '<button type="button" class="mini-btn" data-act="edit">✏️ Modifier</button>' +
          '<button type="button" class="mini-btn danger" data-act="del" aria-label="Supprimer">🗑️</button>' +
        '</div></article>';
    }).join('');
  }

  function toast(msg, err) {
    var t = $('toast'); t.textContent = msg; t.classList.toggle('err', !!err); t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }

  function openModal(c) {
    $('mTitle').textContent = c ? 'Modifier la catégorie' : 'Nouvelle catégorie';
    $('mId').value = c ? c.id : '';
    $('mType').value = c ? c.type : 'salle';
    $('mNom').value = c ? c.nom : '';
    $('mDesc').value = c ? (c.description || '') : '';
    $('gNom').classList.remove('bad');
    $('modal').classList.add('open'); document.body.style.overflow = 'hidden';
    setTimeout(function () { $('mNom').focus(); }, 50);
  }
  function closeModal() { $('modal').classList.remove('open'); document.body.style.overflow = ''; }

  $('cGrid').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-act]'); if (!btn) return;
    var id = parseInt(btn.closest('.c-card').getAttribute('data-id'), 10);
    var c = data.filter(function (x) { return x.id === id; })[0];
    if (btn.getAttribute('data-act') === 'edit') openModal(c);
    if (btn.getAttribute('data-act') === 'del') {
      var msg = c.nb > 0
        ? 'Supprimer « ' + c.nom + ' » ? Les ' + c.nb + ' prestation(s) liées n’auront plus de catégorie.'
        : 'Supprimer « ' + c.nom + ' » ?';
      if (confirm(msg)) { $('delId').value = id; $('delForm').submit(); }
    }
  });
  ['fSearch', 'fType'].forEach(function (id) { $(id).addEventListener('input', renderGrid); });
  $('btnNew').addEventListener('click', function () { openModal(null); });
  $('mClose').addEventListener('click', closeModal);
  $('mCancel').addEventListener('click', closeModal);
  $('modal').addEventListener('mousedown', function (e) { if (e.target === this) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  $('cForm').addEventListener('submit', function (e) {
    var ok = $('mNom').value.trim().length >= 2;
    $('gNom').classList.toggle('bad', !ok);
    if (!ok) e.preventDefault();
  });

  renderStats(); renderGrid();
  if (flash) toast(flash[1], flash[0] === 'err');
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';