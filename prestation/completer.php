<?php
/* ============================================================
   completer.php — Compléter le profil (suite de inscription.php)
   Layout deux colonnes : formulaire à gauche, marque à droite.
   Formulaire en 2 étapes :
     1. Identité      : logo, nom_public (établissement), localisation
     2. Vérification  : pièce justificative, description
   → UPDATE de la table prestataire (même ligne que l'inscription)
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Helper d'échappement local. */
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

/* Connexion BDD */
require __DIR__ . '/../include/connect.php';

/* ---------- Garde-fous : accès obligatoire via inscription ---------- */
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* ---------- Récupération des infos depuis la BDD ---------- */
try {
    $stmt = $inscrit->prepare("
        SELECT id, prenom, nom, email, telephone, statut,
               nom_public, logo_path, piece_path, localisation, description
          FROM prestataire
         WHERE id = ?
         LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $compte = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$compte) {
        /* Utilisateur fantôme → on nettoie et renvoie vers inscription */
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: inscription.php');
        exit;
    }
} catch (PDOException $e) {
    /* Fallback : évite les warnings sur $compte['prenom'] */
    $compte = [
        'id' => $user_id, 'prenom' => '', 'nom' => '', 'email' => '',
        'telephone' => '', 'statut' => 'incomplet',
        'nom_public' => '', 'logo_path' => null, 'piece_path' => null,
        'localisation' => '', 'description' => '',
    ];
}

/* ---------- Synchronisation de la session avec le statut BDD ---------- */
/* Cas 1 : login.php a redirigé ici car statut = 'incomplet'
   → il faut (re)créer les flags de session. */
if ($compte['statut'] === 'incomplet') {
    $_SESSION['connecte']            = true;
    $_SESSION['profil_a_completer']  = true;
} elseif (empty($_SESSION['profil_a_completer'])) {
    /* Cas 2 : profil déjà complété (statut != 'incomplet') → dashboard */
    header('Location: index.php');
    exit;
}

/* ---------- CSRF ---------- */
if (empty($_SESSION['csrf_completer'])) {
    $_SESSION['csrf_completer'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_completer'];

$page_title = 'Compléter mon profil';

$errors     = [];
$start_step = 1;
$old = [
    'nom_public'   => (string)($compte['nom_public']   ?? ''),
    'description'  => (string)($compte['description']  ?? ''),
    'localisation' => (string)($compte['localisation'] ?? ''),
];

/* Existant en base (utile si l'utilisateur ne re-télécharge pas) */
$logo_existant  = !empty($compte['logo_path']);
$piece_existante = !empty($compte['piece_path']);

/* Limites / MIME */
const LOGO_MAX_SIZE  = 2 * 1024 * 1024;
const PIECE_MAX_SIZE = 5 * 1024 * 1024;
const LOGO_MIMES     = ['image/jpeg', 'image/png', 'image/webp'];
const PIECE_MIMES    = ['application/pdf', 'image/jpeg', 'image/png'];
const UPLOAD_DIR     = __DIR__ . '/uploads';

function real_mime(string $tmp): string {
    $f = new finfo(FILEINFO_MIME_TYPE);
    return (string) $f->file($tmp);
}

function ext_from_mime(string $mime): string {
    return [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ][$mime] ?? 'bin';
}

function ensure_upload_dir(string $dir): void {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        file_put_contents($dir . '/.htaccess', "php_flag engine off\nOptions -Indexes\n");
    }
}

/* ---------- Traitement du formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $errors[] = 'Session expirée. Merci de recharger la page.';
    } else {

        /* Récupération des champs texte */
        $old['nom_public']   = trim($_POST['nom_public']   ?? '');
        $old['localisation'] = trim($_POST['localisation'] ?? '');
        $old['description']  = trim($_POST['description']  ?? '');

        $errors1 = [];
        $errors2 = [];

        /* ---------- Étape 1 : Nom public ---------- */
        if ($old['nom_public'] === '') {
            $errors1[] = 'Le nom de l\'établissement est obligatoire.';
        } elseif (mb_strlen($old['nom_public']) > 120) {
            $errors1[] = 'Le nom ne doit pas dépasser 120 caractères.';
        }

        /* ---------- Étape 1 : Logo ---------- */
        $logo = $_FILES['logo'] ?? null;
        $logo_new_uploaded = ($logo && $logo['error'] !== UPLOAD_ERR_NO_FILE);

        if ($logo_new_uploaded) {
            if ($logo['error'] !== UPLOAD_ERR_OK) {
                $errors1[] = 'Erreur lors de l\'envoi du logo.';
            } elseif ($logo['size'] > LOGO_MAX_SIZE) {
                $errors1[] = 'Le logo ne doit pas dépasser 2 Mo.';
            } elseif (!in_array(real_mime($logo['tmp_name']), LOGO_MIMES, true)) {
                $errors1[] = 'Le logo doit être une image JPG, PNG ou WebP.';
            }
        } elseif (!$logo_existant) {
            /* Pas de nouveau fichier ET rien en base → obligatoire */
            $errors1[] = 'Le logo est obligatoire.';
        }

        /* ---------- Étape 1 : Localisation ---------- */
        if ($old['localisation'] === '') {
            $errors1[] = 'La localisation est obligatoire.';
        } elseif (mb_strlen($old['localisation']) > 200) {
            $errors1[] = 'La localisation ne doit pas dépasser 200 caractères.';
        }

        /* ---------- Étape 2 : Pièce justificative ---------- */
        $piece = $_FILES['piece'] ?? null;
        $piece_new_uploaded = ($piece && $piece['error'] !== UPLOAD_ERR_NO_FILE);

        if ($piece_new_uploaded) {
            if ($piece['error'] !== UPLOAD_ERR_OK) {
                $errors2[] = 'Erreur lors de l\'envoi de la pièce justificative.';
            } elseif ($piece['size'] > PIECE_MAX_SIZE) {
                $errors2[] = 'La pièce justificative ne doit pas dépasser 5 Mo.';
            } elseif (!in_array(real_mime($piece['tmp_name']), PIECE_MIMES, true)) {
                $errors2[] = 'La pièce justificative doit être un PDF, JPG ou PNG.';
            }
        } elseif (!$piece_existante) {
            $errors2[] = 'La pièce justificative est obligatoire.';
        }

        /* ---------- Étape 2 : Description ---------- */
        if (mb_strlen($old['description']) < 30) {
            $errors2[] = 'La description doit contenir au moins 30 caractères.';
        } elseif (mb_strlen($old['description']) > 1000) {
            $errors2[] = 'La description ne doit pas dépasser 1000 caractères.';
        }

        $errors     = array_merge($errors1, $errors2);
        $start_step = empty($errors1) ? 2 : 1;

        /* ---------- Enregistrement ---------- */
        if (empty($errors)) {
            $logoPath  = null;
            $piecePath = null;
            $logoFile  = null;
            $pieceFile = null;

            try {
                ensure_upload_dir(UPLOAD_DIR);

                /* ----- Logo ----- */
                if ($logo_new_uploaded) {
                    $logoMime = real_mime($logo['tmp_name']);
                    $logoFile = 'logo_'  . bin2hex(random_bytes(16)) . '.' . ext_from_mime($logoMime);
                    $logoPath = UPLOAD_DIR . '/' . $logoFile;

                    if (!is_uploaded_file($logo['tmp_name'])) {
                        throw new RuntimeException('Fichier logo invalide.');
                    }
                    if (!move_uploaded_file($logo['tmp_name'], $logoPath)) {
                        throw new RuntimeException('Impossible d\'enregistrer le logo.');
                    }
                }

                /* ----- Pièce ----- */
                if ($piece_new_uploaded) {
                    $pieceMime = real_mime($piece['tmp_name']);
                    $pieceFile = 'piece_' . bin2hex(random_bytes(16)) . '.' . ext_from_mime($pieceMime);
                    $piecePath = UPLOAD_DIR . '/' . $pieceFile;

                    if (!is_uploaded_file($piece['tmp_name'])) {
                        if ($logoPath && file_exists($logoPath)) @unlink($logoPath);
                        throw new RuntimeException('Fichier pièce invalide.');
                    }
                    if (!move_uploaded_file($piece['tmp_name'], $piecePath)) {
                        if ($logoPath && file_exists($logoPath)) @unlink($logoPath);
                        throw new RuntimeException('Impossible d\'enregistrer la pièce justificative.');
                    }
                }

                /* ---------- UPDATE ---------- */
                $inscrit->beginTransaction();

                /* On garde les anciens chemins si pas de nouveau fichier */
                $logoFinal  = $logoFile  ? 'uploads/' . $logoFile  : $compte['logo_path'];
                $pieceFinal = $pieceFile ? 'uploads/' . $pieceFile : $compte['piece_path'];

                $sql = "
                    UPDATE prestataire
                       SET nom_public   = :nom_public,
                           logo_path    = :logo,
                           piece_path   = :piece,
                           description  = :descr,
                           localisation = :loc,
                           statut       = 'en_attente'
                     WHERE id = :id
                ";
                $upd = $inscrit->prepare($sql);
                $upd->execute([
                    ':nom_public' => $old['nom_public'],
                    ':logo'       => $logoFinal,
                    ':piece'      => $pieceFinal,
                    ':descr'      => $old['description'],
                    ':loc'        => $old['localisation'],
                    ':id'         => $user_id,
                ]);

                if ($upd->rowCount() === 0) {
                    throw new RuntimeException('Utilisateur introuvable.');
                }

                $inscrit->commit();

                /* ---------- Suppression des anciens fichiers remplacés ---------- */
                if ($logoFile && !empty($compte['logo_path'])) {
                    $old_logo = __DIR__ . '/../' . $compte['logo_path'];
                    if (is_file($old_logo)) @unlink($old_logo);
                }
                if ($pieceFile && !empty($compte['piece_path'])) {
                    $old_piece = __DIR__ . '/../' . $compte['piece_path'];
                    if (is_file($old_piece)) @unlink($old_piece);
                }

                /* ---------- Fin de la complétion ---------- */
                $_SESSION['connecte']           = true;
                $_SESSION['profil_a_completer'] = false;
                unset($_SESSION['csrf_completer']);

                header('Location: index.php');
                exit;

            } catch (Throwable $ex) {
                if ($inscrit->inTransaction()) {
                    $inscrit->rollBack();
                }
                if ($logoPath  && file_exists($logoPath))  @unlink($logoPath);
                if ($piecePath && file_exists($piecePath)) @unlink($piecePath);

                $errors[] = 'Une erreur est survenue lors de l\'enregistrement. Merci de réessayer.';
                /* En prod : error_log($ex->getMessage()); */
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> — Cérémonia</title>
  <style>
    :root {
      --purple:    #2A1B3D;
      --purple-2:  #1A1029;
      --gold:      #C9A227;
      --gold-deep: #8A6F26;
      --gold-soft: #E8D48B;
      --gray:      #6B7280;
      --border:    #E8E1D0;
      --bg:        #FAF7EF;
      --card:      #FFFFFF;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: var(--bg); color: var(--purple); line-height: 1.5; min-height: 100vh;
    }
    .signup-layout {
      display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); min-height: 100vh;
    }
    .signup-left {
      padding: 50px clamp(24px, 5vw, 80px) 60px;
      display: flex; flex-direction: column; justify-content: flex-start; overflow-y: auto;
    }
    .signup-right {
      background: linear-gradient(160deg, var(--purple) 0%, var(--purple-2) 100%);
      color: #fff; padding: 60px clamp(32px, 5vw, 80px);
      display: flex; flex-direction: column; justify-content: center;
      position: relative; overflow: hidden;
    }
    .signup-right::before, .signup-right::after {
      content: ''; position: absolute; border-radius: 50%; pointer-events: none;
    }
    .signup-right::before {
      width: 480px; height: 480px;
      border: 1px solid rgba(201,162,39,.18);
      top: -160px; right: -140px;
    }
    .signup-right::after {
      width: 340px; height: 340px;
      border: 1px solid rgba(201,162,39,.12);
      bottom: -110px; left: -110px;
    }
    .brand-mark { position: relative; z-index: 1; max-width: 440px; }
    .brand-label {
      display: inline-block; font-size: .72rem; letter-spacing: .32em;
      text-transform: uppercase; color: var(--gold); margin-bottom: 26px;
      padding-left: 44px; position: relative;
    }
    .brand-label::before {
      content: ''; position: absolute; left: 0; top: 50%;
      width: 32px; height: 1px; background: var(--gold);
    }
    .brand-name {
      font-family: Georgia, 'Times New Roman', serif;
      font-size: clamp(2.8rem, 5vw, 4.4rem);
      font-weight: 400; line-height: 1; letter-spacing: -0.015em; margin: 0 0 22px;
    }
    .brand-name span {
      background: linear-gradient(135deg, #F4E4A8 0%, #C9A227 55%, #8A6F26 100%);
      -webkit-background-clip: text; background-clip: text; color: transparent;
      display: inline-block;
    }
    .brand-tagline {
      font-size: 1.02rem; color: rgba(255,255,255,.72);
      line-height: 1.7; max-width: 380px; margin: 0 0 44px;
    }
    .brand-features {
      list-style: none; margin: 0; padding: 0;
      display: flex; flex-direction: column; gap: 18px;
    }
    .brand-features li {
      display: flex; align-items: center; gap: 14px;
      color: rgba(255,255,255,.85); font-size: .92rem;
    }
    .feature-ico {
      width: 32px; height: 32px; border-radius: 50%;
      background: rgba(201,162,39,.15); border: 1px solid rgba(201,162,39,.4);
      display: flex; align-items: center; justify-content: center;
      color: var(--gold-soft); font-size: .8rem; flex-shrink: 0;
    }
    .card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 16px; box-shadow: 0 6px 24px rgba(42,27,61,0.06);
    }
    .btn-gold {
      background: var(--gold); color: #fff; border: none; border-radius: 10px;
      font-weight: 700; cursor: pointer; transition: background .15s, transform .05s;
    }
    .btn-gold:hover { background: var(--gold-deep); }
    .btn-gold:active { transform: translateY(1px); }
    .btn-gold:disabled { opacity: .6; cursor: not-allowed; }
    .btn-ghost {
      background: #fff; color: var(--purple); border: 1px solid var(--border);
      border-radius: 10px; font-weight: 700; cursor: pointer;
      transition: border-color .15s, background .15s;
    }
    .btn-ghost:hover { border-color: var(--gold); background: #FBF6E6; }
    .page-title { max-width: 640px; margin: 0 auto 24px; }
    .page-title h1 { font-family: Georgia, serif; font-size: 1.8rem; color: var(--purple); margin: 0 0 6px; }
    .crumbs { font-size: .85rem; color: var(--gray); }
    .crumbs b { color: var(--gold-deep); }
    .welcome-badge {
      display: inline-block; background: #FBF6E6; color: var(--gold-deep);
      border: 1px solid var(--border); border-radius: 999px;
      padding: 4px 12px; font-size: .75rem; font-weight: 700; margin-bottom: 10px;
    }
    .stepper { display: flex; align-items: center; margin: 0 0 26px; }
    .step-item { display: flex; align-items: center; gap: 10px; }
    .step-dot {
      width: 32px; height: 32px; border-radius: 50%;
      border: 1.5px solid var(--border); background: #fff; color: var(--gray);
      display: flex; align-items: center; justify-content: center;
      font-size: .82rem; font-weight: 700; transition: all .2s; flex-shrink: 0;
    }
    .step-label { font-size: .82rem; font-weight: 700; color: var(--gray); transition: color .2s; }
    .step-line { flex: 1; height: 1px; background: var(--border); margin: 0 14px; min-width: 24px; }
    .step-item.active .step-dot { background: var(--gold); border-color: var(--gold); color: #fff; }
    .step-item.active .step-label { color: var(--purple); }
    .step-item.done .step-dot { background: var(--purple); border-color: var(--purple); color: var(--gold-soft); }
    .step-item.done .step-label { color: var(--purple); }
    @media (max-width: 480px) { .step-label { display: none; } }
    .signup-wrap { max-width: 640px; margin: 0 auto; }
    .signup-card { padding: 34px 32px; }
    .signup-card h2 { font-family: Georgia, serif; font-size: 1.5rem; color: var(--purple); margin: 0 0 6px; }
    .signup-card p.sub { color: var(--gray); font-size: .9rem; margin: 0 0 22px; }
    .form-grid { display: grid; grid-template-columns: 1fr; gap: 18px; }
    .step-panel { display: none; }
    .step-panel.active { display: block; animation: fadeIn .25s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
    .form-field label.lbl, .form-field span.lbl {
      display: block; font-size: .82rem; font-weight: 700;
      color: var(--purple); margin-bottom: 6px;
    }
    .form-field .hint { font-size: .75rem; color: #9A9384; margin-top: 5px; }
    .form-field input[type="text"], .form-field textarea {
      width: 100%; padding: 12px 14px;
      border: 1px solid var(--border); border-radius: 10px;
      font-size: .95rem; background: #fff;
      font-family: inherit; color: var(--purple);
      transition: border-color .15s, box-shadow .15s;
    }
    .form-field textarea { resize: vertical; min-height: 150px; line-height: 1.55; }
    .form-field input:focus, .form-field textarea:focus {
      outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.15);
    }
    .form-field.invalid input[type="text"], .form-field.invalid textarea,
    .form-field.invalid .upload-box { border-color: #E08A8A; }
    .field-error { font-size: .75rem; color: #9B1C1C; margin-top: 5px; display: none; }
    .form-field.invalid .field-error { display: block; }
    .counter { text-align: right; font-size: .75rem; color: #9A9384; margin-top: 5px; }
    .upload-box {
      display: flex; align-items: center; gap: 16px;
      border: 1.5px dashed var(--border); border-radius: 12px; padding: 16px;
      background: #FDFBF5; cursor: pointer; position: relative;
      transition: border-color .15s, background .15s;
    }
    .upload-box:hover, .upload-box:focus-within { border-color: var(--gold); background: #FBF6E6; }
    .upload-box input[type="file"] {
      position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden;
    }
    .upload-preview {
      width: 72px; height: 72px; flex-shrink: 0; border-radius: 14px;
      border: 1px solid var(--border); background: #fff;
      display: flex; align-items: center; justify-content: center;
      color: var(--gold-deep); font-size: 1.5rem; overflow: hidden;
    }
    .upload-preview img { width: 100%; height: 100%; object-fit: cover; display: none; }
    .upload-preview.has-img img { display: block; }
    .upload-preview.has-img .ph { display: none; }
    .upload-text { min-width: 0; }
    .upload-text strong { display: block; font-size: .9rem; color: var(--purple); }
    .upload-text strong u { color: var(--gold-deep); text-decoration: none; }
    .upload-text small {
      display: block; font-size: .78rem; color: var(--gray);
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .form-nav { display: flex; gap: 12px; margin-top: 26px; }
    .form-nav button { padding: 13px 20px; font-size: .95rem; }
    .form-nav .btn-gold { flex: 1; }
    .alert { padding: 12px 16px; border-radius: 10px; font-size: .87rem; margin-bottom: 18px; }
    .alert-error { background: #FDECEC; color: #9B1C1C; border: 1px solid #F5C2C2; }
    .alert-error ul { margin: 0; padding-left: 18px; }
    .signup-foot { text-align: center; font-size: .85rem; color: var(--gray); margin-top: 22px; }
    .signup-foot a { color: var(--gold-deep); font-weight: 700; text-decoration: none; }
    .signup-foot a:hover { text-decoration: underline; }
    @media (max-width: 960px) {
      .signup-layout { grid-template-columns: 1fr; }
      .signup-right { padding: 50px 32px; min-height: auto; order: 2; }
      .brand-name { font-size: 2.6rem; }
      .brand-tagline { margin-bottom: 28px; }
    }
    @media (max-width: 600px) {
      .brand-features { display: none; }
      .signup-left { padding: 32px 20px 44px; }
      .signup-card { padding: 26px 20px; }
    }
  </style>
</head>
<body>

  <div class="signup-layout">

    <main class="signup-left">

      <div class="page-title">
        <span class="welcome-badge">Bienvenue <?= e($compte['prenom'] ?? '') ?> 👋</span>
        <h1>Mon profil prestataire</h1>
        <div class="crumbs">Cérémonia › <b>Compléter mon profil</b></div>
      </div>

      <div class="signup-wrap">
        <div class="card signup-card">

          <div class="stepper" id="stepper" aria-label="Progression">
            <div class="step-item" data-step="1">
              <span class="step-dot">1</span>
              <span class="step-label">Identité</span>
            </div>
            <div class="step-line"></div>
            <div class="step-item" data-step="2">
              <span class="step-dot">2</span>
              <span class="step-label">Vérification</span>
            </div>
          </div>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
              <ul>
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="completer.php" enctype="multipart/form-data" id="profilForm" novalidate>
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

            <!-- Étape 1 -->
            <section class="step-panel" data-step="1">
              <h2>Votre identité professionnelle</h2>
              <p class="sub">Le logo, le nom de votre activité et votre localisation.</p>

              <div class="form-grid">

                <div class="form-field" data-required="logo">
                  <span class="lbl">Logo<?= $logo_existant ? ' (déjà enregistré — laissez vide pour conserver)' : '' ?></span>
                  <label class="upload-box" for="logo">
                    <span class="upload-preview <?= $logo_existant ? 'has-img' : '' ?>" id="logoPreview">
                      <span class="ph">🖼</span>
                      <img alt="Aperçu du logo" id="logoImg"
                           src="<?= $logo_existant ? e('../' . $compte['logo_path']) : '' ?>">
                    </span>
                    <span class="upload-text">
                      <strong><u>Choisir un fichier</u></strong>
                      <small id="logoName">
                        <?= $logo_existant
                            ? 'Logo actuel — remplacer si besoin'
                            : 'JPG, PNG ou WebP — 2 Mo max.' ?>
                      </small>
                    </span>
                    <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp"
                           <?= $logo_existant ? '' : 'required' ?>>
                  </label>
                  <div class="field-error">Veuillez choisir un logo (2 Mo max.).</div>
                </div>

                <div class="form-field" data-required="nom_public">
                  <label class="lbl" for="nom_public">Nom de l'établissement / activité</label>
                  <input type="text" id="nom_public" name="nom_public"
                         placeholder="Ex. Traiteur Royal, Studio Photo Lumière…"
                         value="<?= e($old['nom_public']) ?>"
                         maxlength="120" autocomplete="organization" required>
                  <div class="field-error">Le nom est obligatoire.</div>
                </div>

                <div class="form-field" data-required="localisation">
                  <label class="lbl" for="localisation">Localisation</label>
                  <input type="text" id="localisation" name="localisation"
                         placeholder="Quartier, ville, pays"
                         value="<?= e($old['localisation']) ?>"
                         maxlength="200" autocomplete="street-address" required>
                  <div class="hint">Indiquez l'adresse ou la zone où vous exercez.</div>
                  <div class="field-error">La localisation est obligatoire.</div>
                </div>

              </div>

              <div class="form-nav">
                <button type="button" class="btn-gold" data-next>Continuer →</button>
              </div>
            </section>

            <!-- Étape 2 -->
            <section class="step-panel" data-step="2">
              <h2>Vérification et présentation</h2>
              <p class="sub">Un justificatif et une description pour valider votre profil.</p>

              <div class="form-grid">

                <div class="form-field" data-required="piece">
                  <span class="lbl">Pièce justificative<?= $piece_existante ? ' (déjà enregistrée — laissez vide pour conserver)' : '' ?></span>
                  <label class="upload-box" for="piece">
                    <span class="upload-preview">📄</span>
                    <span class="upload-text">
                      <strong><u>Choisir un fichier</u></strong>
                      <small id="pieceName">
                        <?= $piece_existante
                            ? 'Pièce actuelle — remplacer si besoin'
                            : 'PDF, JPG ou PNG — 5 Mo max.' ?>
                      </small>
                    </span>
                    <input type="file" id="piece" name="piece" accept="application/pdf,image/jpeg,image/png"
                           <?= $piece_existante ? '' : 'required' ?>>
                  </label>
                  <div class="hint">Document officiel attestant de votre activité (registre de commerce, IFU, pièce d'identité…).</div>
                  <div class="field-error">Veuillez joindre une pièce justificative (5 Mo max.).</div>
                </div>

                <div class="form-field" data-required="description">
                  <label class="lbl" for="description">Description</label>
                  <textarea id="description" name="description" maxlength="1000"
                            placeholder="Décrivez vos services, votre expérience, ce qui vous distingue…"
                            required><?= e($old['description']) ?></textarea>
                  <div class="counter"><span id="descCount"><?= mb_strlen($old['description']) ?></span> / 1000</div>
                  <div class="field-error">La description doit contenir au moins 30 caractères.</div>
                </div>

              </div>

              <div class="form-nav">
                <button type="button" class="btn-ghost" data-prev>← Retour</button>
                <button type="submit" class="btn-gold" id="submitBtn">Enregistrer mon profil</button>
              </div>
            </section>

          </form>

          <p class="signup-foot">
            Vous pourrez modifier ces informations plus tard depuis votre
            <a href="index.php">tableau de bord</a>.
          </p>
        </div>
      </div>
    </main>

    <aside class="signup-right" aria-label="Présentation de Cérémonia">
      <div class="brand-mark">
        <span class="brand-label">Plateforme événementielle</span>
        <h2 class="brand-name"><span>Cérémonia</span></h2>
        <p class="brand-tagline">
          Un profil complet inspire confiance : faites-vous remarquer par les
          organisateurs de mariages, anniversaires et séminaires.
        </p>
        <ul class="brand-features">
          <li><span class="feature-ico">✦</span> Profil vérifié et mis en avant</li>
          <li><span class="feature-ico">✦</span> Visibilité auprès de nouveaux clients</li>
          <li><span class="feature-ico">✦</span> Données protégées et confidentielles</li>
        </ul>
      </div>
    </aside>

  </div>

  <script>
    (function () {
      var form    = document.getElementById('profilForm');
      var panels  = form.querySelectorAll('.step-panel');
      var items   = document.querySelectorAll('#stepper .step-item');
      var submit  = document.getElementById('submitBtn');
      var current = <?= (int)$start_step ?>;

      var logoExistant  = <?= $logo_existant  ? 'true' : 'false' ?>;
      var pieceExistante = <?= $piece_existante ? 'true' : 'false' ?>;

      function show(step) {
        current = step;
        panels.forEach(function (p) {
          p.classList.toggle('active', Number(p.dataset.step) === step);
        });
        items.forEach(function (it) {
          var n = Number(it.dataset.step);
          it.classList.toggle('active', n === step);
          it.classList.toggle('done', n < step);
          it.querySelector('.step-dot').textContent = n < step ? '✓' : n;
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }

      var MAX_LOGO = 2 * 1024 * 1024, MAX_PIECE = 5 * 1024 * 1024;

      function fieldOk(name) {
        var el = form.elements[name];
        if (name === 'logo') {
          if (el.files.length === 0) return logoExistant;
          return el.files[0].size <= MAX_LOGO;
        }
        if (name === 'piece') {
          if (el.files.length === 0) return pieceExistante;
          return el.files[0].size <= MAX_PIECE;
        }
        if (name === 'description') return el.value.trim().length >= 30;
        return el.value.trim() !== '';
      }

      function validateStep(step) {
        var ok = true;
        var panel = form.querySelector('.step-panel[data-step="' + step + '"]');
        panel.querySelectorAll('[data-required]').forEach(function (f) {
          var valid = fieldOk(f.dataset.required);
          f.classList.toggle('invalid', !valid);
          if (!valid) ok = false;
        });
        return ok;
      }

      form.querySelector('[data-next]').addEventListener('click', function () {
        if (validateStep(1)) show(2);
      });
      form.querySelector('[data-prev]').addEventListener('click', function () { show(1); });

      form.addEventListener('submit', function (ev) {
        if (!validateStep(1)) { ev.preventDefault(); show(1); return; }
        if (!validateStep(2)) { ev.preventDefault(); return; }
        submit.disabled = true;
        submit.textContent = 'Enregistrement…';
      });

      form.addEventListener('input', function (ev) {
        var f = ev.target.closest('.form-field');
        if (f) f.classList.remove('invalid');
      });
      form.addEventListener('change', function (ev) {
        var f = ev.target.closest('.form-field');
        if (f) f.classList.remove('invalid');
      });

      var logo = document.getElementById('logo');
      var img  = document.getElementById('logoImg');
      var box  = document.getElementById('logoPreview');
      var name = document.getElementById('logoName');
      logo.addEventListener('change', function () {
        var f = logo.files[0];
        if (!f) {
          if (!logoExistant) box.classList.remove('has-img');
          return;
        }
        name.textContent = f.name;
        var r = new FileReader();
        r.onload = function (ev) { img.src = ev.target.result; box.classList.add('has-img'); };
        r.readAsDataURL(f);
      });

      var piece = document.getElementById('piece');
      var pname = document.getElementById('pieceName');
      piece.addEventListener('change', function () {
        if (piece.files[0]) pname.textContent = piece.files[0].name;
      });

      var d = document.getElementById('description');
      var c = document.getElementById('descCount');
      d.addEventListener('input', function () { c.textContent = d.value.length; });

      show(current);
    })();
  </script>

</body>
</html>