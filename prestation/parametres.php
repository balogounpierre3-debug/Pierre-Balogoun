<?php
/* ============================================================
   parametres.php — Mes informations + mot de passe
   Table utilisée : prestataire (uniquement)
   ============================================================ */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../include/connect.php';   // fournit $inscrit (PDO)

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

if (empty($_SESSION['connecte']) || empty($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}
$user_id = (int) $_SESSION['user_id'];
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }

/* ---------- Réglages ---------- */
const LOGO_DIR_REL = 'uploads/logos/';
const MAX_LOGO     = 2 * 1024 * 1024;   // 2 Mo

/* ---------- Helpers ---------- */
function enregistrer_logo(array $f) {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Échec de l’envoi du logo.');
    if ($f['size'] > MAX_LOGO) throw new RuntimeException('Le logo dépasse 2 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Format du logo non accepté (JPG, PNG ou WebP).');
    $dir = __DIR__ . '/' . LOGO_DIR_REL;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier d’upload inaccessible.');
    $nom = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $nom)) throw new RuntimeException('Échec de l’envoi du logo.');
    return LOGO_DIR_REL . $nom;
}
function supprimer_logo($rel) {   // ne supprime que les fichiers de ce dossier
    if ($rel && strpos($rel, LOGO_DIR_REL) === 0 && is_file(__DIR__ . '/' . $rel)) { @unlink(__DIR__ . '/' . $rel); }
}

/* ---------- Traitement des formulaires (avant tout affichage) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $nouveauLogo = null;
    try {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Session expirée, rechargez la page.');
        }

        if ($action === 'profil') {
            $prenom = trim($_POST['prenom'] ?? '');
            $nom    = trim($_POST['nom'] ?? '');
            $public = trim($_POST['nom_public'] ?? '');
            $email  = mb_strtolower(trim($_POST['email'] ?? ''));
            $tel    = trim($_POST['telephone'] ?? '');
            $loc    = trim($_POST['localisation'] ?? '');
            $desc   = trim($_POST['description'] ?? '');
            $lat    = trim($_POST['latitude'] ?? '');
            $lng    = trim($_POST['longitude'] ?? '');

            if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 60) throw new RuntimeException('Prénom invalide (2 à 60 caractères).');
            if (mb_strlen($nom) < 2 || mb_strlen($nom) > 60)       throw new RuntimeException('Nom invalide (2 à 60 caractères).');
            if (mb_strlen($public) > 100)                           throw new RuntimeException('Le nom public est limité à 100 caractères.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL))         throw new RuntimeException('Adresse e-mail invalide.');
            if (!preg_match('/^[0-9+\s().-]{6,20}$/', $tel))        throw new RuntimeException('Numéro de téléphone invalide.');
            if ($loc === '' || mb_strlen($loc) > 255)               throw new RuntimeException('La localisation est obligatoire (255 caractères max).');
            if (mb_strlen($desc) > 1000)                            throw new RuntimeException('La description est limitée à 1000 caractères.');

            if ($lat === '' && $lng === '') { $lat = $lng = null; }
            elseif (!is_numeric($lat) || !is_numeric($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw new RuntimeException('Position invalide : replacez le repère sur la carte.');
            }

            $s = $inscrit->prepare("SELECT id FROM prestataire WHERE email = ? AND id <> ? LIMIT 1");
            $s->execute([$email, $user_id]);
            if ($s->fetchColumn()) throw new RuntimeException('Cette adresse e-mail est déjà utilisée.');

            $s = $inscrit->prepare("SELECT logo_path FROM prestataire WHERE id = ?");
            $s->execute([$user_id]);
            $ancienLogo = $s->fetchColumn();
            $logo = $ancienLogo;
            if (!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $nouveauLogo = enregistrer_logo($_FILES['logo']);
                $logo = $nouveauLogo;
            }

            $inscrit->prepare("UPDATE prestataire SET prenom=?, nom=?, nom_public=?, email=?, telephone=?, localisation=?, latitude=?, longitude=?, description=?, logo_path=? WHERE id=?")
                    ->execute([$prenom, $nom, $public, $email, $tel, $loc, $lat, $lng, $desc, $logo, $user_id]);
            if ($nouveauLogo && $ancienLogo) supprimer_logo($ancienLogo);
            $_SESSION['flash'] = ['ok', 'Informations enregistrées'];

        } elseif ($action === 'password') {
            $old = $_POST['ancien'] ?? ''; $new = $_POST['nouveau'] ?? ''; $conf = $_POST['confirmation'] ?? '';
            $s = $inscrit->prepare("SELECT password_hash FROM prestataire WHERE id = ?");
            $s->execute([$user_id]);
            $hash = $s->fetchColumn();
            if (!$hash || !password_verify($old, $hash)) throw new RuntimeException('Mot de passe actuel incorrect.');
            if (strlen($new) < 8)   throw new RuntimeException('Le nouveau mot de passe doit contenir au moins 8 caractères.');
            if ($new !== $conf)     throw new RuntimeException('Les mots de passe ne correspondent pas.');
            $inscrit->prepare("UPDATE prestataire SET password_hash = ? WHERE id = ?")
                    ->execute([password_hash($new, PASSWORD_DEFAULT), $user_id]);
            session_regenerate_id(true);
            $_SESSION['flash'] = ['ok', 'Mot de passe mis à jour'];
        }
    } catch (RuntimeException | PDOException $ex) {
        if ($inscrit->inTransaction()) $inscrit->rollBack();
        if ($nouveauLogo) supprimer_logo($nouveauLogo);
        if ($ex instanceof PDOException) { error_log($ex->getMessage()); }
        $_SESSION['flash'] = ['err', $ex instanceof PDOException ? 'Erreur base de données.' : $ex->getMessage()];
    }
    header('Location: parametres.php');
    exit;
}

/* ---------- Lecture ---------- */
$s = $inscrit->prepare("SELECT prenom, nom, nom_public, email, telephone, logo_path, localisation, latitude, longitude, description
                          FROM prestataire WHERE id = ? LIMIT 1");
$s->execute([$user_id]);
$profil = $s->fetch(PDO::FETCH_ASSOC) ?: [];

$initiales = mb_strtoupper(mb_substr($profil['prenom'] ?? '', 0, 1) . mb_substr($profil['nom'] ?? '', 0, 1));

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$page_title = 'Paramètres';
require __DIR__ . '/header.php';

$pLat = isset($profil['latitude'])  && $profil['latitude']  !== null ? (float)$profil['latitude']  : null;
$pLng = isset($profil['longitude']) && $profil['longitude'] !== null ? (float)$profil['longitude'] : null;
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
  .set-wrap { display: grid; gap: 20px; max-width: 900px; }
  .card-head .sub { font-size: .8rem; color: var(--gray); font-weight: 600; }

  .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
  .fld { display: flex; flex-direction: column; gap: 6px; }
  .fld.full { grid-column: 1 / -1; }
  .fld label { font-size: .8rem; font-weight: 700; }
  .fld input[type="text"], .fld input[type="email"], .fld input[type="tel"], .fld input[type="password"], .fld select, .fld textarea {
    width: 100%; padding: 0 13px; height: 44px; border: 1px solid var(--border); border-radius: 10px; background: var(--light);
    font-family: inherit; font-size: .92rem; color: var(--dark); transition: all .2s ease;
  }
  .fld textarea { height: auto; min-height: 96px; padding: 11px 13px; resize: vertical; }
  .fld input:focus, .fld select:focus, .fld textarea:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 4px rgba(201,162,39,.18); }
  .fld .hint { font-size: .74rem; color: var(--gray); }
  .fld .err { color: #B91C1C; font-size: .74rem; display: none; }
  .fld.bad input, .fld.bad textarea { border-color: #DC2626; }
  .fld.bad .err { display: block; }
  .form-foot { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
  .form-foot .btn-gold { margin-left: 0; }
  .btn-ghost {
    height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--border); background: #fff; font-weight: 700; font-size: .88rem;
    cursor: pointer; color: var(--dark); display: inline-flex; align-items: center; justify-content: center; transition: all .2s ease;
  }
  .btn-ghost:hover { background: var(--champagne); border-color: var(--gold); }

  /* Logo */
  .logo-row { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
  .logo-prev { width: 72px; height: 72px; border-radius: 50%; overflow: hidden; display: grid; place-items: center; font-weight: 800; font-size: 1.4rem;
    background: linear-gradient(135deg, var(--gold), var(--gold-light)); color: var(--dark); border: 3px solid var(--champagne); flex-shrink: 0; }
  .logo-prev img { width: 100%; height: 100%; object-fit: cover; display: block; }

  .meter { height: 6px; border-radius: 999px; background: var(--champagne); overflow: hidden; margin-top: 4px; }
  .meter i { display: block; height: 100%; width: 0; border-radius: 999px; transition: all .3s ease; }
  .meter-lbl { font-size: .74rem; font-weight: 700; color: var(--gray); }

  /* Carte */
  #pPicker { height: 260px; z-index: 0; isolation: isolate; border: 1px solid var(--border); border-radius: 10px; }
  .loc-row { display: flex; gap: 8px; flex-wrap: wrap; }
  .loc-row input { flex: 1 1 200px; }
  .loc-row .btn-ghost { flex-shrink: 0; }
  .results { display: grid; gap: 4px; }
  .results button { text-align: left; border: 1px solid var(--border); background: #fff; border-radius: 8px; padding: 8px 10px; font-size: .8rem; cursor: pointer; color: var(--dark); }
  .results button:hover { background: var(--champagne); border-color: var(--gold); }

  .toast {
    position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 30px); z-index: 120; opacity: 0; pointer-events: none;
    background: var(--dark); color: var(--gold-light); padding: 12px 20px; border-radius: 999px; font-size: .86rem; font-weight: 700;
    box-shadow: var(--shadow-lg); transition: all .3s ease; max-width: calc(100vw - 32px); text-align: center;
  }
  .toast.err { background: #991B1B; color: #fff; }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  @media (max-width: 720px) {
    .form-grid { grid-template-columns: 1fr; }
    .form-foot > * { flex: 1 1 100%; }
  }
</style>

<div class="page-title">
  <h1>Paramètres</h1>
  <div class="crumbs">Cérémonia › <b>Paramètres</b></div>
</div>

<div class="set-wrap">

  <!-- ===== MES INFORMATIONS ===== -->
  <form class="card" id="fProfil" method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="profil">
    <div class="card-head"><h3>Mes informations</h3></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="fld full">
          <label>Logo</label>
          <div class="logo-row">
            <div class="logo-prev" id="logoPrev">
              <?php if (!empty($profil['logo_path'])): ?><img src="<?= e($profil['logo_path']) ?>" alt="Logo"><?php else: ?><?= e($initiales) ?><?php endif; ?>
            </div>
            <div>
              <input id="pLogo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
              <div class="hint">JPG, PNG ou WebP — 2 Mo max. Laissez vide pour conserver le logo actuel.</div>
            </div>
          </div>
        </div>
        <div class="fld" id="gPrenom"><label for="pPrenom">Prénom</label><input id="pPrenom" name="prenom" type="text" maxlength="60" value="<?= e($profil['prenom'] ?? '') ?>"><span class="err">Prénom obligatoire.</span></div>
        <div class="fld" id="gNom"><label for="pNom">Nom</label><input id="pNom" name="nom" type="text" maxlength="60" value="<?= e($profil['nom'] ?? '') ?>"><span class="err">Nom obligatoire.</span></div>
        <div class="fld full"><label for="pPublic">Nom public (affiché aux clients)</label><input id="pPublic" name="nom_public" type="text" maxlength="100" value="<?= e($profil['nom_public'] ?? '') ?>" placeholder="Ex. Chez Marcus Traiteur"></div>
        <div class="fld" id="gEmail"><label for="pEmail">Adresse e-mail</label><input id="pEmail" name="email" type="email" value="<?= e($profil['email'] ?? '') ?>"><span class="err">Adresse e-mail invalide.</span></div>
        <div class="fld" id="gTel"><label for="pTel">Téléphone</label><input id="pTel" name="telephone" type="tel" maxlength="20" value="<?= e($profil['telephone'] ?? '') ?>"><span class="err">Numéro invalide.</span></div>
        <div class="fld full"><label for="pDesc">Description</label><textarea id="pDesc" name="description" maxlength="1000" placeholder="Présentez votre activité…"><?= e($profil['description'] ?? '') ?></textarea></div>

        <div class="fld full" id="gLoc">
          <label>Localisation</label>
          <div class="seg" id="locSeg" style="align-self:flex-start">
            <button type="button" class="on" data-m="auto">📡 Automatique</button>
            <button type="button" data-m="manual">✍️ Manuelle</button>
          </div>
          <div class="loc-row" id="locAuto"><button type="button" class="btn-ghost" id="btnGeo">📍 Utiliser ma position actuelle</button></div>
          <div class="loc-row" id="locManual" style="display:none">
            <input type="text" id="pSearch" placeholder="Rechercher une adresse, un quartier, une ville…">
            <button type="button" class="btn-ghost" id="btnSearch">Rechercher</button>
          </div>
          <div class="results" id="pResults"></div>
          <div id="pPicker"></div>
          <span class="hint" id="pCoords"><?= $pLat !== null ? '📌 ' . e(number_format($pLat, 5, '.', '')) . ', ' . e(number_format($pLng, 5, '.', '')) : 'Aucune position choisie' ?></span>
          <span class="hint">Cliquez sur la carte ou déplacez le repère pour ajuster la position.</span>
          <span class="hint" id="pLocMsg"></span>
          <label for="pLoc">Adresse (modifiable)</label>
          <input id="pLoc" name="localisation" type="text" maxlength="255" value="<?= e($profil['localisation'] ?? '') ?>" placeholder="Ex. Quartier Fidjrossè, Cotonou">
          <input type="hidden" name="latitude" id="pLat" value="<?= $pLat !== null ? e($pLat) : '' ?>">
          <input type="hidden" name="longitude" id="pLng" value="<?= $pLng !== null ? e($pLng) : '' ?>">
          <span class="err">L’adresse est obligatoire.</span>
        </div>
      </div>
      <div class="form-foot"><button type="submit" class="btn-gold">Enregistrer</button></div>
    </div>
  </form>

  <!-- ===== MOT DE PASSE ===== -->
  <form class="card" id="fPwd" method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="password">
    <div class="card-head"><h3>Changer le mot de passe</h3></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="fld full" id="gOld"><label for="pOld">Mot de passe actuel</label><input id="pOld" name="ancien" type="password" autocomplete="current-password"><span class="err">Saisissez votre mot de passe actuel.</span></div>
        <div class="fld" id="gNew"><label for="pNew">Nouveau mot de passe</label><input id="pNew" name="nouveau" type="password" autocomplete="new-password">
          <div class="meter"><i id="meterBar"></i></div><span class="meter-lbl" id="meterLbl">8 caractères minimum</span>
          <span class="err">Le mot de passe doit contenir au moins 8 caractères.</span></div>
        <div class="fld" id="gConf"><label for="pConf">Confirmer</label><input id="pConf" name="confirmation" type="password" autocomplete="new-password"><span class="err">Les mots de passe ne correspondent pas.</span></div>
      </div>
      <div class="form-foot"><button type="submit" class="btn-gold">Mettre à jour</button></div>
    </div>
  </form>

</div>

<div class="toast" id="toast" role="status"></div>

<?php
ob_start(); ?>
(function () {
  var flash = <?= json_encode($flash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var START = <?= json_encode($pLat !== null ? [$pLat, $pLng] : null) ?>;
  var DEF = [6.3703, 2.3912];   // Cotonou, par défaut
  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function toast(msg, err) {
    var t = $('toast'); t.textContent = msg; t.classList.toggle('err', !!err); t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }

  /* ---------- Profil : aperçu logo + contrôles ---------- */
  $('pLogo').addEventListener('change', function () {
    if (!this.files[0]) return;
    $('logoPrev').innerHTML = '<img src="' + URL.createObjectURL(this.files[0]) + '" alt="">';
  });
  $('fProfil').addEventListener('submit', function (e) {
    var okP = $('pPrenom').value.trim().length >= 2, okN = $('pNom').value.trim().length >= 2;
    var okE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($('pEmail').value.trim());
    var okT = /^[0-9+\s().-]{6,20}$/.test($('pTel').value.trim());
    var okL = $('pLoc').value.trim() !== '';
    $('gPrenom').classList.toggle('bad', !okP); $('gNom').classList.toggle('bad', !okN);
    $('gEmail').classList.toggle('bad', !okE); $('gTel').classList.toggle('bad', !okT);
    $('gLoc').classList.toggle('bad', !okL);
    if (!(okP && okN && okE && okT && okL)) e.preventDefault();
  });

  /* ---------- Mot de passe ---------- */
  function strength(v) {
    var s = 0;
    if (v.length >= 8) s++; if (v.length >= 12) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
    return Math.min(s, 4);
  }
  $('pNew').addEventListener('input', function () {
    var s = this.value ? strength(this.value) : 0;
    var cols = ['#E5E7EB', '#DC2626', '#F59E0B', '#C9A227', '#10B981'], lbl = ['8 caractères minimum', 'Faible', 'Moyen', 'Bon', 'Excellent'];
    $('meterBar').style.width = (s * 25) + '%'; $('meterBar').style.background = cols[s]; $('meterLbl').textContent = lbl[s];
  });
  $('fPwd').addEventListener('submit', function (e) {
    var o = $('pOld').value, n = $('pNew').value, c = $('pConf').value;
    $('gOld').classList.toggle('bad', !o);
    $('gNew').classList.toggle('bad', n.length < 8);
    $('gConf').classList.toggle('bad', c !== n || !c);
    if (!(o && n.length >= 8 && c === n)) e.preventDefault();
  });

  /* ---------- Carte : position (OpenStreetMap + Nominatim) ---------- */
  var map = null, marker = null;
  function msg(t) { $('pLocMsg').textContent = t || ''; }
  function setPoint(lat, lng, o) {
    o = o || {};
    $('pLat').value = lat.toFixed(7); $('pLng').value = lng.toFixed(7);
    $('pCoords').textContent = '📌 ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
    if (!marker) {
      marker = L.marker([lat, lng], { draggable: true }).addTo(map);
      marker.on('dragend', function () { var c = marker.getLatLng(); setPoint(c.lat, c.lng, { reverse: true }); });
    } else { marker.setLatLng([lat, lng]); }
    if (o.zoom) map.setView([lat, lng], o.zoom); else map.panTo([lat, lng]);
    if (o.reverse) reverseGeocode(lat, lng);
  }
  function reverseGeocode(lat, lng) {
    msg('Recherche de l’adresse…');
    fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=fr&zoom=18&lat=' + lat + '&lon=' + lng)
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j && j.display_name) { $('pLoc').value = j.display_name.slice(0, 255); $('gLoc').classList.remove('bad'); msg(''); }
        else { msg('Adresse introuvable : saisissez-la à la main.'); }
      })
      .catch(function () { msg('Adresse introuvable : saisissez-la à la main.'); });
  }
  function searchAddress() {
    var q = $('pSearch').value.trim(); if (!q) return;
    msg('Recherche…'); $('pResults').innerHTML = '';
    fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&accept-language=fr&limit=5&q=' + encodeURIComponent(q))
      .then(function (r) { return r.json(); })
      .then(function (rs) {
        if (!rs.length) { msg('Aucun résultat.'); return; }
        msg(''); $('pResults')._r = rs;
        $('pResults').innerHTML = rs.map(function (r, i) { return '<button type="button" data-i="' + i + '">' + esc(r.display_name) + '</button>'; }).join('');
      })
      .catch(function () { msg('Recherche indisponible, réessayez.'); });
  }
  $('btnSearch').addEventListener('click', searchAddress);
  $('pSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); searchAddress(); } });
  $('pResults').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var r = this._r[parseInt(b.getAttribute('data-i'), 10)];
    $('pLoc').value = r.display_name.slice(0, 255); $('gLoc').classList.remove('bad');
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
  $('locSeg').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var auto = b.getAttribute('data-m') === 'auto';
    Array.prototype.forEach.call(this.children, function (x) { x.classList.toggle('on', x === b); });
    $('locAuto').style.display = auto ? '' : 'none'; $('locManual').style.display = auto ? 'none' : '';
  });
  function initMap() {
    map = L.map('pPicker').setView(START || DEF, START ? 16 : 12);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
    map.on('click', function (e) { setPoint(e.latlng.lat, e.latlng.lng, { reverse: true }); });
    if (START) setPoint(START[0], START[1], { zoom: 16 });
  }

  /* ---------- Démarrage ---------- */
  initMap();
  if (flash) toast(flash[1], flash[0] === 'err');
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';