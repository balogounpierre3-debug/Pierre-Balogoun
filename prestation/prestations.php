<?php
/* ============================================================
   prestations.php — Catalogue des prestations (salle / cuisine)
   Tables : prestation, prestation_image, categorie (liées à prestataire)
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

/* ---------- Réglages ---------- */
const UPLOAD_DIR_REL = 'uploads/prestations/';   // dossier relatif à ce fichier
const MAX_GALERIE    = 10;
const MAX_SIZE       = 5 * 1024 * 1024;          // 5 Mo par image
const TYPES          = ['salle' => 'Salle', 'cuisine' => 'Cuisine'];
const STATUTS        = ['en_attente' => 'En attente', 'valide' => 'Validée', 'rejete' => 'Rejetée'];

/* ---------- Helpers upload ---------- */
function enregistrer_image(array $f) {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if ($f['size'] > MAX_SIZE) throw new RuntimeException('Une image dépasse 5 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Format d’image non accepté (JPG, PNG ou WebP).');
    $dir = __DIR__ . '/' . UPLOAD_DIR_REL;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier d’upload inaccessible.');
    $nom = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $nom)) throw new RuntimeException('Échec de l’envoi de l’image.');
    return UPLOAD_DIR_REL . $nom;
}
function supprimer_fichier($rel) {
    if ($rel && strpos($rel, UPLOAD_DIR_REL) === 0 && is_file(__DIR__ . '/' . $rel)) { @unlink(__DIR__ . '/' . $rel); }
}
function fichiers_multiples(string $champ): array {
    $out = [];
    if (empty($_FILES[$champ]['name']) || !is_array($_FILES[$champ]['name'])) return $out;
    foreach ($_FILES[$champ]['name'] as $i => $n) {
        if ($_FILES[$champ]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'tmp_name' => $_FILES[$champ]['tmp_name'][$i], 'error' => $_FILES[$champ]['error'][$i], 'size' => $_FILES[$champ]['size'][$i]];
    }
    return $out;
}

/* ---------- Traitement des formulaires (avant tout affichage) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveaux = [];   // fichiers créés pendant cette requête (nettoyés en cas d'échec)
    $anciens  = [];   // fichiers à supprimer une fois la base mise à jour
    try {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Session expirée, rechargez la page.');
        }
        $s = $inscrit->prepare("SELECT statut FROM prestataire WHERE id = ? LIMIT 1");
        $s->execute([$user_id]);
        $stPrest = $s->fetchColumn();
        if (!$stPrest || in_array($stPrest, ['incomplet', 'en_attente', 'refuse'], true)) {
            throw new RuntimeException('Votre profil doit être validé pour gérer des prestations.');
        }

        $action = $_POST['action'] ?? '';
        $id     = (int)($_POST['id'] ?? 0);

        if ($action === 'delete') {
            $s = $inscrit->prepare("SELECT image_principale FROM prestation WHERE id = ? AND prestataire_id = ?");
            $s->execute([$id, $user_id]);
            $p = $s->fetch(PDO::FETCH_ASSOC);
            if (!$p) throw new RuntimeException('Prestation introuvable.');
            $s = $inscrit->prepare("SELECT image_path FROM prestation_image WHERE prestation_id = ?");
            $s->execute([$id]);
            $fichiers = $s->fetchAll(PDO::FETCH_COLUMN);
            $inscrit->prepare("DELETE FROM prestation WHERE id = ? AND prestataire_id = ?")->execute([$id, $user_id]);
            supprimer_fichier($p['image_principale']);
            foreach ($fichiers as $f) supprimer_fichier($f);
            $_SESSION['flash'] = ['ok', 'Prestation supprimée'];

        } elseif ($action === 'save') {
            $nom     = trim($_POST['nom'] ?? '');
            $type    = $_POST['type'] ?? '';
            $categorieId = (int)($_POST['categorie_id'] ?? 0);
            $prix    = $_POST['prix'] ?? '';
            $effectif = $_POST['effectif'] ?? '';
            $desc    = trim($_POST['description'] ?? '');
            $adresse = trim($_POST['adresse'] ?? '');
            $lat     = $_POST['latitude'] ?? '';
            $lng     = $_POST['longitude'] ?? '';

            if (mb_strlen($nom) < 3 || mb_strlen($nom) > 120) throw new RuntimeException('Le nom doit contenir 3 à 120 caractères.');
            if (!isset(TYPES[$type]))                        throw new RuntimeException('Type de prestation invalide.');
            if (!is_numeric($prix) || $prix < 0)             throw new RuntimeException('Prix invalide.');
            if (!ctype_digit((string)$effectif) || (int)$effectif < 1) throw new RuntimeException('Effectif invalide.');
            if ($desc === '' || mb_strlen($desc) > 2000)     throw new RuntimeException('Description obligatoire (2000 caractères max).');
            if ($adresse === '' || mb_strlen($adresse) > 255) throw new RuntimeException('L’adresse est obligatoire (255 caractères max).');
            if (!is_numeric($lat) || !is_numeric($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw new RuntimeException('Position invalide : placez le repère sur la carte.');
            }

            /* catégorie : doit appartenir au prestataire ET correspondre au type choisi */
            if ($categorieId < 1) throw new RuntimeException('Choisissez une catégorie.');
            $s = $inscrit->prepare("SELECT id FROM categorie WHERE id = ? AND prestataire_id = ? AND type = ?");
            $s->execute([$categorieId, $user_id, $type]);
            if (!$s->fetchColumn()) throw new RuntimeException('Catégorie invalide pour ce type de prestation.');

            $existant = null;
            if ($id) {
                $s = $inscrit->prepare("SELECT id, image_principale FROM prestation WHERE id = ? AND prestataire_id = ?");
                $s->execute([$id, $user_id]);
                $existant = $s->fetch(PDO::FETCH_ASSOC);
                if (!$existant) throw new RuntimeException('Prestation introuvable.');
            }

            /* image principale */
            $principale = $existant['image_principale'] ?? null;
            if (!empty($_FILES['image_principale']) && $_FILES['image_principale']['error'] !== UPLOAD_ERR_NO_FILE) {
                $nv = enregistrer_image($_FILES['image_principale']);
                if (!$nv) throw new RuntimeException('Image principale invalide.');
                $nouveaux[] = $nv;
                if ($principale) $anciens[] = $principale;
                $principale = $nv;
            }
            if (!$principale) throw new RuntimeException('L’image principale est obligatoire.');

            $inscrit->beginTransaction();
            if ($existant) {
                $inscrit->prepare("UPDATE prestation SET nom=?, type=?, categorie_id=?, prix=?, effectif=?, description=?, image_principale=?, adresse=?, latitude=?, longitude=?, statut='en_attente'
                                   WHERE id=? AND prestataire_id=?")
                        ->execute([$nom, $type, $categorieId, $prix, (int)$effectif, $desc, $principale, $adresse, $lat, $lng, $id, $user_id]);
            } else {
                $inscrit->prepare("INSERT INTO prestation (prestataire_id, nom, type, categorie_id, prix, effectif, description, image_principale, adresse, latitude, longitude)
                                   VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                        ->execute([$user_id, $nom, $type, $categorieId, $prix, (int)$effectif, $desc, $principale, $adresse, $lat, $lng]);
                $id = (int)$inscrit->lastInsertId();
            }

            /* galerie : suppressions */
            foreach ((array)($_POST['suppr_images'] ?? []) as $imgId) {
                $s = $inscrit->prepare("SELECT image_path FROM prestation_image WHERE id = ? AND prestation_id = ?");
                $s->execute([(int)$imgId, $id]);
                if ($path = $s->fetchColumn()) {
                    $inscrit->prepare("DELETE FROM prestation_image WHERE id = ?")->execute([(int)$imgId]);
                    $anciens[] = $path;
                }
            }
            /* galerie : ajouts */
            $s = $inscrit->prepare("SELECT COUNT(*) FROM prestation_image WHERE prestation_id = ?");
            $s->execute([$id]);
            $nb = (int)$s->fetchColumn();
            $ajouts = fichiers_multiples('galerie');
            if ($nb + count($ajouts) > MAX_GALERIE) throw new RuntimeException('La galerie est limitée à ' . MAX_GALERIE . ' images.');
            $ins = $inscrit->prepare("INSERT INTO prestation_image (prestation_id, image_path, ordre) VALUES (?,?,?)");
            foreach ($ajouts as $f) {
                $nv = enregistrer_image($f);
                if ($nv) { $nouveaux[] = $nv; $ins->execute([$id, $nv, ++$nb]); }
            }
            $inscrit->commit();
            foreach ($anciens as $f) supprimer_fichier($f);
            $_SESSION['flash'] = ['ok', $existant ? 'Prestation modifiée — en attente de nouvelle validation' : 'Prestation ajoutée — en attente de validation'];
        }
    } catch (RuntimeException | PDOException $ex) {
        if ($inscrit->inTransaction()) $inscrit->rollBack();
        foreach ($nouveaux as $f) supprimer_fichier($f);
        $_SESSION['flash'] = ['err', $ex instanceof PDOException ? 'Erreur base de données.' : $ex->getMessage()];
    }
    header('Location: prestations.php');
    exit;
}

/* ---------- Lecture ---------- */
$s = $inscrit->prepare("SELECT p.id, p.nom, p.type, p.categorie_id, c.nom AS categorie_nom, p.prix, p.description, p.image_principale,
                               p.effectif, p.adresse, p.latitude, p.longitude, p.statut
                          FROM prestation p
                          LEFT JOIN categorie c ON c.id = p.categorie_id
                         WHERE p.prestataire_id = ? ORDER BY p.created_at DESC, p.id DESC");
$s->execute([$user_id]);
$prestations = $s->fetchAll(PDO::FETCH_ASSOC);

/* catégories du prestataire (alimentent la liste déroulante du formulaire) */
$s = $inscrit->prepare("SELECT id, nom, type FROM categorie WHERE prestataire_id = ? ORDER BY nom");
$s->execute([$user_id]);
$categories = $s->fetchAll(PDO::FETCH_ASSOC);
foreach ($categories as &$c) { $c['id'] = (int)$c['id']; }
unset($c);

$galeries = [];
if ($prestations) {
    $ids = array_column($prestations, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $s = $inscrit->prepare("SELECT id, prestation_id, image_path FROM prestation_image WHERE prestation_id IN ($in) ORDER BY ordre, id");
    $s->execute($ids);
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $g) { $galeries[$g['prestation_id']][] = ['id' => (int)$g['id'], 'path' => $g['image_path']]; }
}
foreach ($prestations as &$p) {
    $p['id'] = (int)$p['id']; $p['prix'] = (float)$p['prix']; $p['effectif'] = (int)$p['effectif'];
    $p['categorie_id'] = $p['categorie_id'] !== null ? (int)$p['categorie_id'] : null;
    $p['latitude']  = $p['latitude']  !== null ? (float)$p['latitude']  : null;
    $p['longitude'] = $p['longitude'] !== null ? (float)$p['longitude'] : null;
    $p['galerie'] = $galeries[$p['id']] ?? [];
}
unset($p);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$page_title = 'Mes prestations';
require __DIR__ . '/header.php';
?>

<style>
  .p-filters { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
  .p-filters .field-s { position: relative; flex: 1 1 240px; max-width: 360px; }
  .p-filters .field-s span { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); opacity: .6; pointer-events: none; }
  .p-filters input[type="search"], .p-filters select {
    width: 100%; height: 40px; border: 1px solid var(--border); border-radius: 10px; background: #fff;
    padding: 0 12px; font-size: .88rem; color: var(--dark);
  }
  .p-filters input[type="search"] { padding-left: 38px; }
  .p-filters select { width: auto; }
  .p-filters input:focus, .p-filters select:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .p-filters .btn-gold { margin-left: auto; }

  .p-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }
  .p-card { display: flex; flex-direction: column; overflow: hidden; transition: all .25s ease; }
  .p-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: var(--gold-light); }
  .p-cover { position: relative; height: 170px; background: var(--champagne); }
  .p-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .p-cover .badge { position: absolute; top: 12px; right: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  .p-cover .count-img { position: absolute; left: 12px; bottom: 12px; background: rgba(42,27,61,.75); color: #fff; font-size: .72rem; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
  .p-body { display: flex; flex-direction: column; gap: 10px; padding: 18px 20px 20px; flex: 1; }
  .badge { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; white-space: nowrap; }
  .badge.valide { background: #D1FAE5; color: #047857; }
  .badge.en_attente { background: #FEF3C7; color: #92400E; }
  .badge.rejete { background: #FEE2E2; color: #991B1B; }
  .p-cat { font-size: .74rem; font-weight: 700; color: var(--gold-deep); text-transform: uppercase; letter-spacing: .8px; }
  .p-card h3 { font-size: 1.08rem; font-weight: 800; }
  .p-desc { font-size: .88rem; color: var(--gray); flex: 1; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
  .p-meta { font-size: .8rem; color: var(--gray); font-weight: 600; }
  .p-price { font-size: 1.3rem; font-weight: 800; }
  .p-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-top: 12px; border-top: 1px solid var(--border); }
  .p-actions { display: flex; gap: 6px; margin-left: auto; }
  .mini-btn { height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark); font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }
  .mini-btn.danger:hover { border-color: #DC2626; background: #FEF2F2; color: #B91C1C; }

  .empty { text-align: center; padding: 50px 20px; color: var(--gray); grid-column: 1 / -1; }
  .empty .e-ico { font-size: 2.4rem; display: block; margin-bottom: 8px; }

  /* Fenêtre */
  .modal { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(42,27,61,.55); }
  .modal.open { display: flex; }
  .dialog { width: 100%; max-width: 620px; max-height: calc(100vh - 32px); overflow-y: auto; background: #fff; border-radius: 18px; box-shadow: var(--shadow-lg); animation: pop .25s ease both; }
  @keyframes pop { from { opacity: 0; transform: translateY(14px) scale(.98); } to { opacity: 1; transform: none; } }
  .dialog-head { display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid var(--border); background: linear-gradient(90deg, var(--champagne), #fff); border-radius: 18px 18px 0 0; position: sticky; top: 0; z-index: 2; }
  .dialog-head h3 { font-size: 1.05rem; font-weight: 800; }
  .x-btn { width: 36px; height: 36px; border-radius: 50%; border: none; background: transparent; font-size: 1.1rem; cursor: pointer; color: var(--gray); }
  .x-btn:hover { background: var(--champagne); color: var(--dark); }
  .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; padding: 22px; }
  .fld { display: flex; flex-direction: column; gap: 6px; }
  .fld.full { grid-column: 1 / -1; }
  .fld label { font-size: .8rem; font-weight: 700; }
  .fld input[type="text"], .fld input[type="number"], .fld select, .fld textarea {
    width: 100%; padding: 11px 13px; border: 1px solid var(--border); border-radius: 10px; background: var(--light);
    font-size: .92rem; color: var(--dark); transition: all .2s ease;
  }
  .fld input[type="file"] { font-size: .85rem; }
  .fld textarea { min-height: 96px; resize: vertical; }
  .fld input:focus, .fld select:focus, .fld textarea:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 4px rgba(201,162,39,.18); }
  .fld .hint { font-size: .72rem; color: var(--gray); }
  .fld .hint a { color: var(--gold-deep); font-weight: 700; text-decoration: underline; }
  .fld .err { color: #B91C1C; font-size: .74rem; display: none; }
  .fld.bad input, .fld.bad textarea, .fld.bad select { border-color: #DC2626; }
  .fld.bad .err { display: block; }
  .thumbs { display: flex; gap: 10px; flex-wrap: wrap; }
  .thumb { position: relative; width: 78px; height: 78px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); background: var(--champagne); }
  .thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .thumb label { position: absolute; inset: auto 0 0 0; background: rgba(42,27,61,.75); color: #fff; font-size: .62rem; font-weight: 700; text-align: center; padding: 2px 0; cursor: pointer; }
  .thumb label input { margin-right: 3px; vertical-align: middle; }
  .thumb.marked { opacity: .45; }
  .note-box { grid-column: 1 / -1; background: var(--champagne); border: 1px dashed var(--gold); border-radius: 10px; padding: 10px 12px; font-size: .78rem; color: var(--gold-deep); font-weight: 600; }
  .dialog-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 0 22px 22px; flex-wrap: wrap; }
  .btn-ghost { height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--border); background: #fff; font-weight: 700; font-size: .88rem; cursor: pointer; color: var(--dark); }
  .btn-ghost:hover { background: var(--champagne); border-color: var(--gold); }
  .dialog-foot .btn-gold { margin-left: 0; }

  /* Localisation / cartes */
  #mPicker, #pMap { z-index: 0; isolation: isolate; border: 1px solid var(--border); border-radius: 10px; }
  #mPicker { height: 260px; }
  #pMap { display: none; height: 520px; border-radius: var(--radius); box-shadow: var(--shadow); }
  .loc-row { display: flex; gap: 8px; flex-wrap: wrap; }
  .loc-row input { flex: 1 1 200px; }
  .loc-row .btn-ghost { flex-shrink: 0; }
  .results { display: grid; gap: 4px; }
  .results button { text-align: left; border: 1px solid var(--border); background: #fff; border-radius: 8px; padding: 8px 10px; font-size: .8rem; cursor: pointer; color: var(--dark); }
  .results button:hover { background: var(--champagne); border-color: var(--gold); }
  .p-loc { font-size: .8rem; font-weight: 600; color: var(--gold-deep); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .p-loc:hover { text-decoration: underline; }
  .toast { position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center; }
  .toast.err { background: #991B1B; color: #fff; }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  @media (max-width: 720px) {
    .p-filters > * { flex: 1 1 100%; max-width: none !important; }
    .p-filters select { width: 100%; }
    .p-filters .btn-gold { margin-left: 0; }
    .p-grid { grid-template-columns: 1fr; }
    .modal { padding: 0; align-items: flex-end; }
    .dialog { max-width: none; max-height: 94vh; border-radius: 18px 18px 0 0; }
    .form-grid { grid-template-columns: 1fr; padding: 16px; }
    .dialog-foot { padding: 0 16px 18px; }
    .dialog-foot > * { flex: 1 1 100%; }
  }
</style>

<div class="page-title">
  <h1>Mes prestations</h1>
  <div class="crumbs">Cérémonia › <b>Prestations</b></div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<section class="stats" id="pStats"></section>

<div class="p-filters">
  <label class="field-s"><span>🔍</span><input type="search" id="fSearch" placeholder="Rechercher une prestation…"></label>
  <select id="fType" aria-label="Type">
    <option value="">Tous les types</option>
    <?php foreach (TYPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <select id="fStatus" aria-label="Statut">
    <option value="">Tous les statuts</option>
    <?php foreach (STATUTS as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
  </select>
  <div class="seg" id="viewSeg"><button type="button" class="on" data-v="list">🗂️ Liste</button><button type="button" data-v="map">🗺️ Carte</button></div>
  <button class="btn-gold" type="button" id="btnNew">＋ Nouvelle prestation</button>
</div>

<section class="p-grid" id="pGrid" aria-live="polite"></section>
<div id="pMap" aria-label="Carte de mes prestations"></div>

<!-- Fenêtre ajout / modification -->
<div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="mTitle">
  <form class="dialog" id="pForm" method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" id="mId" value="">
    <div class="dialog-head">
      <h3 id="mTitle">Nouvelle prestation</h3>
      <button type="button" class="x-btn" id="mClose" aria-label="Fermer">✕</button>
    </div>
    <div class="form-grid">
      <div class="fld full" id="gNom">
        <label for="mNom">Nom de la prestation</label>
        <input id="mNom" name="nom" type="text" maxlength="120" placeholder="Ex. Salle Royale">
        <span class="err">Le nom est obligatoire (3 caractères minimum).</span>
      </div>
      <div class="fld">
        <label for="mType">Type</label>
        <select id="mType" name="type">
          <?php foreach (TYPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld" id="gCat">
        <label for="mCat">Catégorie</label>
        <select id="mCat" name="categorie_id"></select>
        <span class="hint" id="mCatHint"></span>
        <span class="err">Choisissez une catégorie.</span>
      </div>
      <div class="fld" id="gPrix">
        <label for="mPrix">Prix (FCFA)</label>
        <input id="mPrix" name="prix" type="number" min="0" step="500" placeholder="150000">
        <span class="err">Indiquez un prix valide.</span>
      </div>
      <div class="fld" id="gEff">
        <label for="mEff">Effectif / contenance (personnes)</label>
        <input id="mEff" name="effectif" type="number" min="1" step="1" placeholder="200">
        <span class="err">Indiquez un effectif (1 minimum).</span>
      </div>
      <div class="fld full" id="gImg">
        <label for="mImg">Image principale</label>
        <input id="mImg" name="image_principale" type="file" accept="image/jpeg,image/png,image/webp">
        <span class="hint">JPG, PNG ou WebP — 5 Mo max.</span>
        <span class="err">L’image principale est obligatoire.</span>
      </div>
      <div class="fld full" id="mCoverWrap" style="display:none">
        <label>Image principale actuelle</label>
        <div class="thumbs" id="mCover"></div>
      </div>
      <div class="fld full" id="gDesc">
        <label for="mDesc">Description</label>
        <textarea id="mDesc" name="description" maxlength="2000" placeholder="Décrivez ce qui est inclus…"></textarea>
        <span class="err">Ajoutez une description.</span>
      </div>
      <div class="fld full" id="mOldWrap" style="display:none">
        <label>Galerie actuelle <span class="hint">(cochez pour supprimer)</span></label>
        <div class="thumbs" id="mOld"></div>
      </div>
      <div class="fld full">
        <label for="mGal">Galerie d’images</label>
        <input id="mGal" name="galerie[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
        <span class="hint">Jusqu’à <?= MAX_GALERIE ?> images au total.</span>
        <div class="thumbs" id="mNew"></div>
      </div>
      <div class="fld full" id="gLoc">
        <label>Localisation</label>
        <div class="seg" id="locSeg" style="align-self:flex-start">
          <button type="button" class="on" data-m="auto">📡 Automatique</button>
          <button type="button" data-m="manual">✍️ Manuelle</button>
        </div>
        <div class="loc-row" id="locAuto"><button type="button" class="btn-ghost" id="btnGeo">📍 Utiliser ma position actuelle</button></div>
        <div class="loc-row" id="locManual" style="display:none">
          <input type="text" id="mSearch" placeholder="Rechercher une adresse, un quartier, une ville…">
          <button type="button" class="btn-ghost" id="btnSearch">Rechercher</button>
        </div>
        <div class="results" id="mResults"></div>
        <div id="mPicker"></div>
        <span class="hint" id="mCoords">Aucune position choisie</span>
        <span class="hint">Cliquez sur la carte ou déplacez le repère pour ajuster la position.</span>
        <span class="hint" id="mLocMsg"></span>
        <label for="mAdresse">Adresse (modifiable)</label>
        <input id="mAdresse" name="adresse" type="text" maxlength="255" placeholder="Ex. Quartier Fidjrossè, Cotonou">
        <input type="hidden" name="latitude" id="mLat">
        <input type="hidden" name="longitude" id="mLng">
        <span class="err">Choisissez une position sur la carte et renseignez l’adresse.</span>
      </div>
      <div class="note-box">ℹ️ Toute prestation ajoutée ou modifiée repasse « En attente » jusqu’à validation par notre équipe.</div>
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
  var data  = <?= json_encode($prestations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var CATS  = <?= json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var flash = <?= json_encode($flash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var TYPES = <?= json_encode(TYPES, JSON_UNESCAPED_UNICODE) ?>;
  var STATUTS = <?= json_encode(STATUTS, JSON_UNESCAPED_UNICODE) ?>;
  var editing = null;

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function fcfa(n) { return Number(n).toLocaleString('fr-FR') + ' FCFA'; }

  /* ---------- Catégories : liste filtrée selon le type choisi ---------- */
  function fillCats(type, selected) {
    var list = CATS.filter(function (c) { return c.type === type; });
    var sel = $('mCat');
    if (!list.length) {
      sel.innerHTML = '<option value="">— Aucune catégorie —</option>';
      $('mCatHint').innerHTML = 'Aucune catégorie « ' + esc(TYPES[type]) + ' ». <a href="categories.php">Créer une catégorie</a>';
      return;
    }
    sel.innerHTML = '<option value="">— Choisir —</option>' + list.map(function (c) {
      return '<option value="' + c.id + '"' + (selected && c.id === selected ? ' selected' : '') + '>' + esc(c.nom) + '</option>';
    }).join('');
    $('mCatHint').innerHTML = '<a href="categories.php">Gérer mes catégories</a>';
  }
  $('mType').addEventListener('change', function () { fillCats(this.value, null); $('gCat').classList.remove('bad'); });

  function renderStats() {
    var c = function (s) { return data.filter(function (p) { return p.statut === s; }).length; };
    var items = [['Prestations', data.length, '🎧'], ['Validées', c('valide'), '✅'], ['En attente', c('en_attente'), '⏳'], ['Rejetées', c('rejete'), '✕']];
    $('pStats').innerHTML = items.map(function (i) {
      return '<div class="card stat"><div><strong>' + i[1] + '</strong><span>' + i[0] + '</span></div><div class="s-ico">' + i[2] + '</div></div>';
    }).join('');
  }

  function renderGrid() {
    var q = $('fSearch').value.trim().toLowerCase(), t = $('fType').value, st = $('fStatus').value;
    var list = data.filter(function (p) {
      return (!q || (p.nom + ' ' + p.description + ' ' + (p.categorie_nom || '')).toLowerCase().indexOf(q) > -1) && (!t || p.type === t) && (!st || p.statut === st);
    });
    if (!list.length) {
      $('pGrid').innerHTML = '<div class="empty card"><span class="e-ico">🔎</span>' + (data.length ? 'Aucune prestation trouvée.' : 'Vous n’avez pas encore de prestation. Cliquez sur « Nouvelle prestation ».') + '</div>';
      return;
    }
    $('pGrid').innerHTML = list.map(function (p) {
      return '<article class="card p-card" data-id="' + p.id + '">' +
        '<div class="p-cover"><img src="' + esc(p.image_principale) + '" alt="' + esc(p.nom) + '" loading="lazy">' +
          '<span class="badge ' + p.statut + '">' + esc(STATUTS[p.statut]) + '</span>' +
          (p.galerie.length ? '<span class="count-img">🖼️ ' + p.galerie.length + ' photo(s)</span>' : '') + '</div>' +
        '<div class="p-body">' +
          '<div><div class="p-cat">' + esc(TYPES[p.type]) + (p.categorie_nom ? ' · ' + esc(p.categorie_nom) : '') + '</div><h3>' + esc(p.nom) + '</h3></div>' +
          '<p class="p-desc">' + esc(p.description) + '</p>' +
          '<div class="p-meta">👥 ' + p.effectif + ' personne(s)</div>' +
          (p.latitude !== null ? '<a class="p-loc" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=' + p.latitude + '&mlon=' + p.longitude + '#map=17/' + p.latitude + '/' + p.longitude + '">📍 ' + esc(p.adresse || 'Voir sur la carte') + '</a>' : '') +
          '<div class="p-price">' + fcfa(p.prix) + '</div>' +
          '<div class="p-foot"><div class="p-actions">' +
            '<button type="button" class="mini-btn" data-act="edit">✏️ Modifier</button>' +
            '<button type="button" class="mini-btn danger" data-act="del" aria-label="Supprimer">🗑️</button>' +
          '</div></div></div></article>';
    }).join('');
  }

  function toast(msg, err) {
    var t = $('toast'); t.textContent = msg; t.classList.toggle('err', !!err); t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }

  $('pGrid').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-act]'); if (!btn) return;
    var id = parseInt(btn.closest('.p-card').getAttribute('data-id'), 10);
    var p = data.filter(function (x) { return x.id === id; })[0];
    if (btn.getAttribute('data-act') === 'edit') openModal(p);
    if (btn.getAttribute('data-act') === 'del' && confirm('Supprimer « ' + p.nom + ' » et toutes ses images ?')) {
      $('delId').value = id; $('delForm').submit();
    }
  });
  ['fSearch', 'fType', 'fStatus'].forEach(function (id) { $(id).addEventListener('input', renderGrid); });

  /* aperçu des nouvelles images */
  $('mGal').addEventListener('change', function () {
    $('mNew').innerHTML = '';
    Array.prototype.forEach.call(this.files, function (f) {
      var d = document.createElement('div'); d.className = 'thumb';
      var i = document.createElement('img'); i.src = URL.createObjectURL(f); d.appendChild(i); $('mNew').appendChild(d);
    });
  });

  function openModal(p) {
    editing = p || null;
    $('mTitle').textContent = p ? 'Modifier la prestation' : 'Nouvelle prestation';
    $('mId').value = p ? p.id : '';
    $('mNom').value = p ? p.nom : '';
    $('mType').value = p ? p.type : 'salle';
    fillCats($('mType').value, p ? p.categorie_id : null);
    $('mPrix').value = p ? p.prix : '';
    $('mEff').value = p ? p.effectif : '';
    $('mDesc').value = p ? p.description : '';
    $('mImg').value = ''; $('mGal').value = ''; $('mNew').innerHTML = '';
    $('mCoverWrap').style.display = p ? '' : 'none';
    $('mCover').innerHTML = p ? '<div class="thumb"><img src="' + esc(p.image_principale) + '" alt=""></div>' : '';
    $('mOldWrap').style.display = (p && p.galerie.length) ? '' : 'none';
    $('mOld').innerHTML = p ? p.galerie.map(function (g) {
      return '<div class="thumb"><img src="' + esc(g.path) + '" alt=""><label><input type="checkbox" name="suppr_images[]" value="' + g.id + '"> Suppr.</label></div>';
    }).join('') : '';
    ['gNom', 'gCat', 'gPrix', 'gEff', 'gImg', 'gDesc'].forEach(function (g) { $(g).classList.remove('bad'); });
    $('modal').classList.add('open'); document.body.style.overflow = 'hidden';
    setTimeout(function () { $('mNom').focus(); showPicker(p); }, 50);
  }
  function closeModal() { $('modal').classList.remove('open'); document.body.style.overflow = ''; }

  $('mOld').addEventListener('change', function (e) {
    if (e.target.type === 'checkbox') e.target.closest('.thumb').classList.toggle('marked', e.target.checked);
  });
  $('btnNew').addEventListener('click', function () { openModal(null); });
  $('mClose').addEventListener('click', closeModal);
  $('mCancel').addEventListener('click', closeModal);
  $('modal').addEventListener('mousedown', function (e) { if (e.target === this) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  $('pForm').addEventListener('submit', function (e) {
    var nom = $('mNom').value.trim(), desc = $('mDesc').value.trim(), prix = parseFloat($('mPrix').value), eff = parseInt($('mEff').value, 10);
    var okN = nom.length >= 3, okP = !isNaN(prix) && prix >= 0, okE = !isNaN(eff) && eff >= 1, okD = desc.length > 0;
    var okC = $('mCat').value !== '';
    var okI = !!editing || $('mImg').files.length > 0;
    var okL = $('mLat').value !== '' && $('mLng').value !== '' && $('mAdresse').value.trim() !== '';
    $('gLoc').classList.toggle('bad', !okL);
    $('gNom').classList.toggle('bad', !okN);
    $('gCat').classList.toggle('bad', !okC);
    $('gPrix').classList.toggle('bad', !okP);
    $('gEff').classList.toggle('bad', !okE);
    $('gImg').classList.toggle('bad', !okI);
    $('gDesc').classList.toggle('bad', !okD);
    if (!(okN && okC && okP && okE && okI && okD && okL)) e.preventDefault();
  });

  /* ---------- Carte : sélecteur de position (OpenStreetMap + Nominatim) ---------- */
  var DEF = [6.3703, 2.3912];   // Cotonou, par défaut
  var pickerMap = null, marker = null;
  function addTiles(m) {
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(m);
  }
  function msg(t) { $('mLocMsg').textContent = t || ''; }

  function setPoint(lat, lng, o) {
    o = o || {};
    $('mLat').value = lat.toFixed(7); $('mLng').value = lng.toFixed(7);
    $('mCoords').textContent = '📌 ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
    $('gLoc').classList.remove('bad');
    if (!marker) {
      marker = L.marker([lat, lng], { draggable: true }).addTo(pickerMap);
      marker.on('dragend', function () { var c = marker.getLatLng(); setPoint(c.lat, c.lng, { reverse: true }); });
    } else { marker.setLatLng([lat, lng]); }
    if (o.zoom) pickerMap.setView([lat, lng], o.zoom); else pickerMap.panTo([lat, lng]);
    if (o.reverse) reverseGeocode(lat, lng);
  }

  function reverseGeocode(lat, lng) {
    msg('Recherche de l’adresse…');
    fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=fr&zoom=18&lat=' + lat + '&lon=' + lng)
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j && j.display_name) { $('mAdresse').value = j.display_name.slice(0, 255); msg(''); }
        else { msg('Adresse introuvable : saisissez-la à la main.'); }
      })
      .catch(function () { msg('Adresse introuvable : saisissez-la à la main.'); });
  }

  function searchAddress() {
    var q = $('mSearch').value.trim(); if (!q) return;
    msg('Recherche…'); $('mResults').innerHTML = '';
    fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&accept-language=fr&limit=5&q=' + encodeURIComponent(q))
      .then(function (r) { return r.json(); })
      .then(function (rs) {
        if (!rs.length) { msg('Aucun résultat.'); return; }
        msg('');
        $('mResults')._r = rs;
        $('mResults').innerHTML = rs.map(function (r, i) { return '<button type="button" data-i="' + i + '">' + esc(r.display_name) + '</button>'; }).join('');
      })
      .catch(function () { msg('Recherche indisponible, réessayez.'); });
  }
  $('btnSearch').addEventListener('click', searchAddress);
  $('mSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); searchAddress(); } });
  $('mResults').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var r = this._r[parseInt(b.getAttribute('data-i'), 10)];
    $('mAdresse').value = r.display_name.slice(0, 255);
    setPoint(parseFloat(r.lat), parseFloat(r.lon), { zoom: 17 });
    this.innerHTML = '';
  });

  $('btnGeo').addEventListener('click', function () {
    if (!navigator.geolocation) { msg('Géolocalisation non supportée par ce navigateur.'); return; }
    msg('Localisation en cours…');
    navigator.geolocation.getCurrentPosition(function (pos) {
      setPoint(pos.coords.latitude, pos.coords.longitude, { zoom: 17, reverse: true });
    }, function () { msg('Position refusée ou indisponible. Utilisez le mode manuel.'); }, { enableHighAccuracy: true, timeout: 15000 });
  });

  function setMode(mode) {
    Array.prototype.forEach.call($('locSeg').children, function (x) { x.classList.toggle('on', x.getAttribute('data-m') === mode); });
    $('locAuto').style.display = mode === 'auto' ? '' : 'none';
    $('locManual').style.display = mode === 'auto' ? 'none' : '';
  }
  $('locSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setMode(b.getAttribute('data-m')); });

  function showPicker(p) {
    if (!pickerMap) {
      pickerMap = L.map('mPicker').setView(DEF, 12);
      addTiles(pickerMap);
      pickerMap.on('click', function (e) { setPoint(e.latlng.lat, e.latlng.lng, { reverse: true }); });
    }
    pickerMap.invalidateSize();
    if (marker) { pickerMap.removeLayer(marker); marker = null; }
    setMode('auto'); msg(''); $('mSearch').value = ''; $('mResults').innerHTML = '';
    if (p && p.latitude !== null) {
      $('mAdresse').value = p.adresse || '';
      setPoint(p.latitude, p.longitude, { zoom: 16 });
    } else {
      $('mAdresse').value = ''; $('mLat').value = ''; $('mLng').value = '';
      $('mCoords').textContent = 'Aucune position choisie';
      pickerMap.setView(DEF, 12);
    }
  }

  /* ---------- Vue Carte (toutes mes prestations) ---------- */
  var viewMap = null, viewLayer = null;
  function filtered() {
    var q = $('fSearch').value.trim().toLowerCase(), t = $('fType').value, st = $('fStatus').value;
    return data.filter(function (p) {
      return (!q || (p.nom + ' ' + p.description + ' ' + (p.categorie_nom || '')).toLowerCase().indexOf(q) > -1) && (!t || p.type === t) && (!st || p.statut === st);
    });
  }
  function renderMap() {
    if (!viewMap) { viewMap = L.map('pMap').setView(DEF, 11); addTiles(viewMap); viewLayer = L.layerGroup().addTo(viewMap); }
    viewLayer.clearLayers();
    var pts = [];
    filtered().forEach(function (p) {
      if (p.latitude === null) return;
      L.marker([p.latitude, p.longitude]).addTo(viewLayer)
        .bindPopup('<b>' + esc(p.nom) + '</b><br>' + esc(TYPES[p.type]) + (p.categorie_nom ? ' · ' + esc(p.categorie_nom) : '') + ' · ' + fcfa(p.prix) + '<br>' + esc(p.adresse || ''));
      pts.push([p.latitude, p.longitude]);
    });
    viewMap.invalidateSize();
    if (pts.length) viewMap.fitBounds(pts, { padding: [40, 40], maxZoom: 16 });
  }
  $('viewSeg').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var map = b.getAttribute('data-v') === 'map';
    Array.prototype.forEach.call(this.children, function (x) { x.classList.toggle('on', x === b); });
    $('pGrid').style.display = map ? 'none' : '';
    $('pMap').style.display = map ? 'block' : 'none';
    if (map) renderMap();
  });
  ['fSearch', 'fType', 'fStatus'].forEach(function (id) {
    $(id).addEventListener('input', function () { if ($('pMap').style.display === 'block') renderMap(); });
  });

  renderStats(); renderGrid();
  if (flash) toast(flash[1], flash[0] === 'err');
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';