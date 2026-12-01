<?php
/* =============================================================
   RESERVATION.PHP — Formulaire de nouvelle réservation
   Récupère la prestation via ?id=... (ex : ?id=12)
   L'image provient directement de la BDD (colonne image_principale).
   Le récapitulatif (sidebar) est lié aux colonnes de la table `reservation`.
   ============================================================= */

ob_start(); // permet d'utiliser header() même si header.php affiche du HTML

require('header.php'); // doit fournir $inscrit (PDO) et démarrer la session

if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------- RÉCUPÉRATION DE LA PRESTATION ---------- */
$id = (int)($_GET['id'] ?? 0);
$p  = null;

if ($id > 0) {
    $s = $inscrit->prepare(
        "SELECT p.id, p.prestataire_id, p.nom, p.type, p.categorie_id, p.prix, p.effectif,
                p.description, p.image_principale, p.adresse, p.latitude, p.longitude,
                c.nom AS cat_nom,
                pr.nom_public, pr.logo_path, pr.localisation, pr.telephone,
                pr.description AS pr_description
           FROM prestation p
           JOIN prestataire pr ON pr.id = p.prestataire_id
           LEFT JOIN categorie c ON c.id = p.categorie_id
          WHERE p.id = ? AND p.statut = 'valide' AND pr.statut = 'valide'
          LIMIT 1"
    );
    $s->execute([$id]);
    $p = $s->fetch(PDO::FETCH_ASSOC);
}

// Si la prestation n'existe pas (ou invalide), on redirige vers la liste
if (!$p) {
    header('Location: salle.php');
    exit;
}

/* ---------- AUTHENTIFICATION CLIENT ---------- */
if (!isset($_SESSION['user_client'])) {
    $_SESSION['redirect_after_login'] = 'reservation.php?id=' . $id;
    header('Location: login.php');
    exit;
}

/* ---------- DONNÉES PRESTATAIRE (issues de la BDD) ---------- */
$prestataire = [
    'id'            => (int)$p['id'],
    'nom'           => $p['nom_public'] ?: $p['nom'],
    'nom_prestation'=> $p['nom'],
    'type'          => $p['type'] ?? '',
    'role'          => trim(($p['cat_nom'] ?? 'Prestation') . ' · ' . ($p['localisation'] ?? '')),
    'avatar'        => mb_substr($p['nom_public'] ?: $p['nom'], 0, 1),
    'note'          =>  4.9,   // à remplacer par une vraie note calculée en BDD
    'avis'          => 128,   // à remplacer par un COUNT réel
    'image'         => $p['image_principale'] ?? '', // valeur brute de la BDD
    'response'      => '30 min',
    'capacite_max'  => (int)($p['effectif'] ?: 500),
    'prix_base'     => (float)($p['prix'] ?: 0),
];

// ID numériques pour les clés étrangères
$prestataireId = (int)$p['prestataire_id'];
$prestationId  = (int)$p['id'];

/* ---------- TYPES D'ÉVÉNEMENTS ---------- */
$eventTypes = [
    'Mariage'      => '💍',
    'Dot'          => '🎎',
    'Anniversaire' => '🎂',
    'Baptême'      => '👶',
    'Autre'        => '🎉',
];

$errors    = [];
$success   = false;
$reference = '';

/* ---------- TRAITEMENT DU FORMULAIRE ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type_evenement  = trim($_POST['type_evenement'] ?? '');
    $date_evenement  = trim($_POST['date_evenement'] ?? '');
    $heure_evenement = trim($_POST['heure_evenement'] ?? '');
    $nb_invites      = (int)($_POST['nb_invites'] ?? 0);
    $prenom          = trim($_POST['prenom'] ?? '');
    $nom             = trim($_POST['nom'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $telephone       = trim($_POST['tel'] ?? '');
    $message         = trim($_POST['message'] ?? '');
    $prix_base       = $prestataire['prix_base']; // jamais lu depuis le client

    if ($type_evenement === '' || !array_key_exists($type_evenement, $eventTypes)) {
        $errors[] = "Choisissez un type d'événement.";
    }
    if ($date_evenement === '' || $date_evenement < date('Y-m-d')) {
        $errors[] = 'Choisissez une date valide.';
    }
    if ($nb_invites < 1 || $nb_invites > $prestataire['capacite_max']) {
        $errors[] = "Le nombre d'invités doit être compris entre 1 et " . $prestataire['capacite_max'] . '.';
    }
    if ($prenom === '' || $nom === '') {
        $errors[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    }
    if (empty($_POST['terms'])) {
        $errors[] = 'Veuillez accepter les conditions générales.';
    }

    if (empty($errors)) {
        try {
            $sql = "INSERT INTO reservation
                        (utilisateur_id, prestataire_id, prestation_id,
                         type_evenement, date_evenement, heure_evenement, nb_invites,
                         prenom, nom, email, telephone, message,
                         prix_base, statut)
                    VALUES
                        (:utilisateur_id, :prestataire_id, :prestation_id,
                         :type_evenement, :date_evenement, :heure_evenement, :nb_invites,
                         :prenom, :nom, :email, :telephone, :message,
                         :prix_base, :statut)";

            $stmt = $inscrit->prepare($sql);
            $stmt->execute([
                ':utilisateur_id'  => is_array($_SESSION['user_client'])
                                        ? (int)$_SESSION['user_client']['id']
                                        : (int)$_SESSION['user_client'],
                ':prestataire_id'  => $prestataireId,
                ':prestation_id'   => $prestationId,
                ':type_evenement'  => $type_evenement,
                ':date_evenement'  => $date_evenement,
                ':heure_evenement' => $heure_evenement !== '' ? $heure_evenement : null,
                ':nb_invites'      => $nb_invites,
                ':prenom'          => $prenom,
                ':nom'             => $nom,
                ':email'           => $email,
                ':telephone'       => $telephone,
                ':message'         => $message,
                ':prix_base'       => $prix_base,
                ':statut'          => 'en_attente',
            ]);

            $reservationId = (int)$inscrit->lastInsertId();
            $reference     = 'CER-' . date('Y') . '-' . str_pad($reservationId, 4, '0', STR_PAD_LEFT);
            $success       = true;

        } catch (PDOException $e) {
            error_log('Réservation INSERT : ' . $e->getMessage());
            $errors[] = "Erreur lors de l'enregistrement. Veuillez réessayer plus tard.";
        }
    }
}

/* ---------- AIDES D'AFFICHAGE ---------- */
$old = function (string $key, $default = '') {
    return htmlspecialchars((string)($_POST[$key] ?? $default), ENT_QUOTES, 'UTF-8');
};

$u = is_array($_SESSION['user_client'] ?? null) ? $_SESSION['user_client'] : [];
$selectedType = $_POST['type_evenement'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Réserver <?= htmlspecialchars($prestataire['nom']) ?> — Cérémonia</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --gold: #C9A227; --gold-dark: #A8873A; --gold-deep: #8A6F26;
    --gold-light: #E8D48B; --champagne: #F5EDD8;
    --dark: #2A1B3D; --dark-2: #3E2A5A;
    --gray: #6B7280; --light: #FBF8F1; --border: #E8E1D0;
    --radius: 14px;
    --shadow: 0 8px 24px rgba(42,27,61,0.08);
    --shadow-lg: 0 16px 40px rgba(42,27,61,0.12);
    --gold-shadow: 0 6px 20px rgba(201,162,39,0.35);
    --success: #047857; --success-soft: rgba(16,185,129,0.12);
    --warn: #B45309; --warn-soft: rgba(201,162,39,0.18);
    --danger: #B91C1C; --danger-soft: #FEF2F2; --danger-border: #FCA5A5;
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  body { font-family: var(--font); color: var(--dark); background: #fff; line-height: 1.6;
         -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  img { max-width: 100%; display: block; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes fadeIn { from { opacity:0;} to { opacity:1;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }
  @keyframes drawCheck { 0% { stroke-dashoffset: 60; } 100% { stroke-dashoffset: 0; } }
  @keyframes circleScale {
    0%   { transform: scale(0); opacity: 0; }
    60%  { transform: scale(1.15); opacity: 1; }
    100% { transform: scale(1); opacity: 1; }
  }
  @keyframes spinnerRotate { to { transform: rotate(360deg); } }
  @keyframes flashValue { 0% { background: rgba(201,162,39,.35); } 100% { background: transparent; } }

  /* ---------- BOUTONS ---------- */
  .btn { display:inline-block; padding:12px 24px; border-radius:10px; font-weight:700;
         font-size:0.95rem; cursor:pointer; border:none; transition: all .25s ease;
         text-align:center; position: relative; overflow: hidden; font-family: inherit; }
  .btn-primary { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-primary::after { content:""; position:absolute; top:0; left:-75%; width:50%; height:100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
    transform: skewX(-20deg); transition: left .5s; }
  .btn-primary:hover::after { left: 125%; }
  .btn-primary:hover { background: var(--dark); color: var(--gold); transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(42,27,61,0.30); }
  .btn-outline { background: transparent; color: var(--dark); border: 1px solid var(--border); }
  .btn-outline:hover { border-color: var(--gold); color: var(--gold-deep); background: rgba(201,162,39,.08); }
  .btn-primary:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }

  /* ---------- HERO ---------- */
  .res-hero {
    position: relative; padding: 56px 0 100px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.62) 45%, rgba(201,162,39,0.5)),
      url('<?= htmlspecialchars($prestataire['image']) ?>') center/cover no-repeat;
    color: #fff; overflow: hidden;
  }
  .res-hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .breadcrumb {
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    font-size: 0.85rem; opacity: 0.85; margin-bottom: 18px; position: relative; z-index: 2;
  }
  .breadcrumb a { transition: color .2s ease; }
  .breadcrumb a:hover { color: var(--gold-light); }
  .breadcrumb span.sep { opacity: 0.5; }
  .breadcrumb span.current { color: var(--gold-light); font-weight: 700; }

  .res-hero-text { position: relative; z-index: 2; max-width: 640px; animation: fadeUp .8s .1s both; }
  .res-hero-text h1 {
    font-size: clamp(1.7rem, 3.6vw, 2.4rem); font-weight: 800;
    letter-spacing: -0.6px; line-height: 1.15; margin-bottom: 10px;
  }
  .res-hero-text h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .res-hero-text h1 em::after { content:""; position:absolute; left:0; bottom:4px; width:100%; height:8px;
    background: rgba(201,162,39,0.25); z-index:-1; border-radius: 4px; }
  .res-hero-text p { opacity: 0.95; font-size: 1rem; }

  section { padding: 40px 0 80px; }

  /* ---------- LAYOUT ---------- */
  .res-layout {
    display: grid; grid-template-columns: 1fr 340px; gap: 32px;
    margin-top: -60px; position: relative; z-index: 5;
  }

  /* ---------- ERREURS ---------- */
  .error-box {
    background: var(--danger-soft); border: 1px solid var(--danger-border);
    color: var(--danger); border-radius: var(--radius);
    padding: 16px 20px; margin-bottom: 22px; font-size: 0.9rem; font-weight: 600;
    box-shadow: var(--shadow);
  }

  /* ---------- CARTE FORMULAIRE ---------- */
  .form-card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 28px 26px; box-shadow: var(--shadow); margin-bottom: 22px; animation: fadeUp .7s both;
  }
  .form-card-title { display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
  .form-card-title .card-ico {
    width: 42px; height: 42px; border-radius: 12px; background: var(--champagne);
    display: grid; place-items: center; font-size: 1.15rem; color: var(--gold-deep); flex-shrink: 0;
  }
  .form-card-title h3 { font-size: 1.05rem; font-weight: 800; color: var(--dark); }
  .form-card-desc { color: var(--gray); font-size: 0.88rem; margin-bottom: 20px; }

  .form-subtitle {
    display: flex; align-items: center; gap: 10px;
    margin: 26px 0 14px; padding-top: 22px; border-top: 1px dashed var(--border);
    font-size: 0.78rem; font-weight: 800; text-transform: uppercase;
    letter-spacing: 0.8px; color: var(--gold-deep);
  }

  /* ---------- TYPES D'ÉVÉNEMENT ---------- */
  .event-types { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; }
  .event-type {
    padding: 14px 12px; border-radius: 12px; border: 1px solid var(--border); background: #fff;
    text-align: center; cursor: pointer; transition: all .25s cubic-bezier(.2,.8,.2,1); position: relative;
  }
  .event-type input { position: absolute; opacity: 0; pointer-events: none; }
  .event-type .et-ico { font-size: 1.5rem; display: block; margin-bottom: 6px; }
  .event-type .et-label { font-size: 0.82rem; font-weight: 700; color: var(--dark); }
  .event-type:hover { border-color: var(--gold); transform: translateY(-2px); box-shadow: var(--shadow); }
  .event-type.is-selected {
    border-color: var(--gold); background: linear-gradient(135deg, #fff, #FFFDF7);
    box-shadow: 0 6px 18px rgba(201,162,39,0.18);
  }
  .event-type.is-selected .et-label { color: var(--gold-deep); }

  /* ---------- FORMULAIRE ---------- */
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-field { display: flex; flex-direction: column; gap: 6px; }
  .form-field.full { grid-column: 1 / -1; }
  .form-field label {
    font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.6px; color: var(--gold-dark);
  }
  .form-field label .req { color: var(--danger); margin-left: 3px; }
  .form-field input, .form-field select, .form-field textarea {
    padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border);
    font-family: inherit; font-size: 0.95rem; color: var(--dark);
    background: var(--light); outline: none; transition: all .25s ease;
  }
  .form-field input:focus, .form-field select:focus, .form-field textarea:focus {
    border-color: var(--gold); background: #fff; box-shadow: 0 0 0 3px rgba(201,162,39,0.15);
  }
  .form-field textarea { resize: vertical; min-height: 100px; }
  .form-field .hint { font-size: 0.75rem; color: var(--gray); }

  .guests-control {
    display: flex; align-items: center; gap: 8px; border: 1px solid var(--border);
    border-radius: 10px; background: var(--light); padding: 4px; transition: all .25s ease;
  }
  .guests-control:focus-within { border-color: var(--gold); background: #fff; box-shadow: 0 0 0 3px rgba(201,162,39,0.15); }
  .guests-control button {
    width: 36px; height: 36px; border-radius: 8px; border: none; background: #fff;
    color: var(--gold-deep); cursor: pointer; font-size: 1.1rem; font-weight: 800;
    transition: all .25s ease; font-family: inherit;
  }
  .guests-control button:hover { background: var(--gold); color: var(--dark); }
  .guests-control input {
    flex: 1; text-align: center; border: none; background: transparent;
    font-size: 1rem; font-weight: 800; color: var(--dark); padding: 8px 0; min-width: 0;
  }
  .guests-control input:focus { background: transparent; box-shadow: none; }

  /* ---------- CONDITIONS ---------- */
  .terms-check {
    display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; border-radius: 12px;
    background: var(--light); border: 1px solid var(--border);
    font-size: 0.85rem; color: var(--gray); cursor: pointer; margin-top: 20px;
  }
  .terms-check input { width: 18px; height: 18px; margin-top: 2px; flex-shrink: 0; accent-color: var(--gold); cursor: pointer; }
  .terms-check a { color: var(--gold-dark); font-weight: 700; }
  .terms-check a:hover { color: var(--gold-deep); text-decoration: underline; }

  /* ---------- SIDEBAR RÉCAP ---------- */
  .res-sidebar { position: sticky; top: 96px; height: fit-content; }
  .recap-card {
    background: linear-gradient(135deg, #fff 0%, #FFFDF7 60%, var(--champagne) 140%);
    border: 1px solid var(--border); border-radius: 20px;
    padding: 26px 24px; box-shadow: var(--shadow-lg);
    animation: fadeUp .7s .25s both; position: relative; overflow: hidden;
  }
  .recap-card::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite;
  }
  .recap-card h3 {
    font-size: 1.05rem; font-weight: 800; color: var(--dark);
    margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px dashed var(--border);
    display: flex; align-items: center; gap: 8px;
  }
  .recap-provider {
    display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 12px;
    background: #fff; border: 1px solid var(--border); margin-bottom: 18px;
  }
  .recap-provider img { width: 56px; height: 56px; border-radius: 10px; object-fit: cover; }
  .recap-provider .rp-info { flex: 1; min-width: 0; }
  .recap-provider .rp-info strong { display: block; font-size: 0.92rem; font-weight: 800; color: var(--dark); }
  .recap-provider .rp-info span { font-size: 0.75rem; color: var(--gray); }
  .recap-provider .rp-rating { font-size: 0.75rem; color: var(--gold-dark); font-weight: 700; margin-top: 2px; }

  .recap-line { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 8px 0; font-size: 0.88rem; }
  .recap-line > span { color: var(--gray); flex-shrink: 0; }
  .recap-line strong {
    font-weight: 700; color: var(--dark); text-align: right; max-width: 62%;
    overflow-wrap: anywhere; border-radius: 4px;
  }
  .recap-line strong.is-empty { color: #A8A29E; font-weight: 600; font-style: italic; }
  .recap-line strong.flash { animation: flashValue .7s ease; }
  .recap-divider { height: 1px; background: var(--border); margin: 14px 0; }

  .recap-status {
    display: inline-block; padding: 3px 12px; border-radius: 999px;
    background: var(--warn-soft); color: var(--warn); font-size: 0.75rem; font-weight: 800;
  }
  .recap-total {
    display: flex; justify-content: space-between; align-items: center;
    padding-top: 16px; margin-top: 6px; border-top: 2px solid var(--gold);
  }
  .recap-total span { font-size: 1rem; font-weight: 800; color: var(--dark); text-transform: uppercase; letter-spacing: 0.5px; }
  .recap-total strong { font-size: 1.5rem; font-weight: 800; color: var(--gold-deep); }

  .recap-note {
    display: flex; align-items: flex-start; gap: 8px; margin-top: 14px; padding: 10px 12px;
    border-radius: 10px; background: var(--warn-soft); color: var(--warn); font-size: 0.78rem; line-height: 1.5;
  }
  .recap-note .ico { font-size: 1rem; flex-shrink: 0; }
  .recap-actions { display: grid; gap: 10px; margin-top: 22px; padding-top: 20px; border-top: 1px dashed var(--border); }
  .recap-actions .btn { width: 100%; }
  .recap-actions .btn-primary { padding: 15px 24px; font-size: 0.98rem; }
  .secure-note {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    margin-top: 14px; font-size: 0.78rem; color: var(--success); font-weight: 600;
  }

  /* ---------- SPINNER ---------- */
  .spinner {
    display: none; width: 18px; height: 18px;
    border: 2px solid rgba(42,27,61,0.25); border-top-color: var(--dark);
    border-radius: 50%; animation: spinnerRotate .7s linear infinite;
    vertical-align: middle; margin-right: 8px;
  }
  .btn-primary.loading .spinner { display: inline-block; }

  /* ---------- MODAL CONFIRMATION ---------- */
  .modal-overlay {
    position: fixed; inset: 0; z-index: 900; background: rgba(42,27,61,0.6); backdrop-filter: blur(6px);
    display: none; align-items: center; justify-content: center; padding: 24px;
  }
  .modal-overlay.show { display: flex; animation: fadeIn .25s ease both; }
  .modal {
    background: #fff; border-radius: 26px; max-width: 480px; width: 100%;
    padding: 44px 36px 36px; text-align: center; box-shadow: 0 30px 60px rgba(0,0,0,0.3);
    animation: popIn .5s cubic-bezier(.2,.8,.2,1) both; position: relative;
  }
  .modal::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px;
    border-top-left-radius: 26px; border-top-right-radius: 26px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite;
  }
  .check-circle {
    width: 96px; height: 96px; margin: 0 auto 24px; border-radius: 50%;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    display: grid; place-items: center; box-shadow: 0 14px 32px rgba(201,162,39,0.40);
    animation: circleScale .6s cubic-bezier(.2,.8,.2,1) both; position: relative;
  }
  .check-circle::after {
    content: ""; position: absolute; inset: -10px; border-radius: 50%;
    border: 2px solid rgba(201,162,39,0.35); animation: pulseGold 2.5s infinite;
  }
  .check-circle svg { width: 46px; height: 46px; }
  .check-circle svg path {
    fill: none; stroke: var(--dark); stroke-width: 6; stroke-linecap: round; stroke-linejoin: round;
    stroke-dasharray: 60; stroke-dashoffset: 60; animation: drawCheck .7s .35s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .modal h2 { font-size: 1.5rem; font-weight: 800; color: var(--dark); margin-bottom: 10px; }
  .modal p { color: var(--gray); font-size: 0.95rem; margin-bottom: 8px; line-height: 1.6; }
  .modal .modal-ref {
    display: inline-block; padding: 6px 16px; border-radius: 999px;
    background: var(--champagne); color: var(--gold-deep);
    font-size: 0.82rem; font-weight: 800; letter-spacing: 0.4px; margin: 10px 0 22px;
  }
  .modal-actions { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }
  .modal-actions .btn { min-width: 140px; }

  /* ---------- TOAST ---------- */
  .toast {
    position: fixed; bottom: 24px; right: 24px; z-index: 999;
    background: var(--dark); color: #fff; padding: 14px 20px; border-radius: 12px; box-shadow: var(--shadow-lg);
    display: flex; align-items: center; gap: 12px; font-size: 0.9rem; font-weight: 600;
    transform: translateY(140%); opacity: 0;
    transition: transform .45s cubic-bezier(.2,.8,.2,1), opacity .45s ease;
    border-left: 4px solid var(--gold); max-width: 340px;
  }
  .toast.show { transform: translateY(0); opacity: 1; }
  .toast .toast-ico {
    width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; background: var(--gold); color: var(--dark);
    display: grid; place-items: center; font-size: 0.85rem; font-weight: 800;
  }

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem; border-top: 3px solid var(--gold); }
  .footer-grid { display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px; }
  footer h4 { color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700; letter-spacing:0.3px; }
  footer ul { list-style:none; }
  footer li { margin-bottom:10px; }
  footer a { transition: color .2s, padding-left .2s; }
  footer a:hover { color: var(--gold); padding-left: 4px; }
  .footer-logo { font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px; }
  .footer-bottom { border-top:1px solid #4A3A63; padding-top:24px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .res-layout { grid-template-columns: 1fr; margin-top: -40px; }
    .res-sidebar { position: static; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    .res-hero { padding: 46px 0 70px; }
    .form-grid { grid-template-columns: 1fr; }
    .event-types { grid-template-columns: repeat(2, 1fr); }
    .form-card { padding: 22px 18px; }
  }
  @media (max-width: 600px) {
    .footer-grid { grid-template-columns: 1fr; }
    .modal { padding: 36px 24px 28px; }
    .modal-actions { flex-direction: column; }
    .modal-actions .btn { width: 100%; }
    .event-types { grid-template-columns: 1fr; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
  }
</style>
</head>
<body>

<!-- ================= HERO ================= -->
<section class="res-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="Fil d'Ariane">
      <a href="index.php">Accueil</a>
      <span class="sep">/</span>
      <a href="salle.php">Prestataires</a>
      <span class="sep">/</span>
      <a href="detail_prestation.php?id=<?= $prestationId ?>"><?= htmlspecialchars($prestataire['nom']) ?></a>
      <span class="sep">/</span>
      <span class="current">Réservation</span>
    </nav>

    <div class="res-hero-text">
      <h1>Réservez votre <em>événement</em> au <?= htmlspecialchars($prestataire['nom']) ?></h1>
      <p>Remplissez le formulaire. Le prestataire vous répondra sous 24 à 48 h avec un devis personnalisé.</p>
    </div>
  </div>
</section>

<!-- ================= LAYOUT ================= -->
<section style="padding-top: 0;">
  <div class="container">
    <form method="post" id="reservationForm" action="">
    <div class="res-layout">

      <!-- ========== COLONNE PRINCIPALE ========== -->
      <main>

        <?php if (!empty($errors)): ?>
          <div class="error-box" role="alert">
            <?php foreach ($errors as $err): ?>
              <div>• <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- ===== Vos coordonnées ===== -->
        <div class="form-card">
          <div class="form-card-title">
            <span class="card-ico">👤</span>
            <h3>Vos coordonnées</h3>
          </div>
          <p class="form-card-desc">Ces informations permettent au prestataire de vous recontacter pour finaliser votre devis.</p>

          <div class="form-grid">
            <div class="form-field">
              <label for="prenom">Prénom <span class="req">*</span></label>
              <input type="text" id="prenom" name="prenom" placeholder="Camille"
                     value="<?= $old('prenom', $u['prenom'] ?? '') ?>" required>
            </div>
            <div class="form-field">
              <label for="nom">Nom <span class="req">*</span></label>
              <input type="text" id="nom" name="nom" placeholder="Moreau"
                     value="<?= $old('nom', $u['nom'] ?? '') ?>" required>
            </div>
            <div class="form-field">
              <label for="email">E-mail <span class="req">*</span></label>
              <input type="email" id="email" name="email" placeholder="camille.moreau@email.fr"
                     value="<?= $old('email', $u['email'] ?? '') ?>" required>
            </div>
            <div class="form-field">
              <label for="tel">Téléphone</label>
              <input type="tel" id="tel" name="tel" placeholder="06 12 34 56 78"
                     value="<?= $old('tel', $u['tel'] ?? $u['telephone'] ?? '') ?>">
            </div>
          </div>

          <!-- Événement -->
          <div class="form-subtitle">🎉 Votre événement</div>

          <div class="event-types" id="eventTypes">
            <?php foreach ($eventTypes as $label => $ico): ?>
              <label class="event-type <?= $selectedType === $label ? 'is-selected' : '' ?>">
                <input type="radio" name="type_evenement" value="<?= htmlspecialchars($label) ?>"
                       <?= $selectedType === $label ? 'checked' : '' ?>>
                <span class="et-ico"><?= $ico ?></span>
                <span class="et-label"><?= htmlspecialchars($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="form-grid" style="margin-top:18px;">
            <div class="form-field">
              <label for="date">Date <span class="req">*</span></label>
              <input type="date" id="date" name="date_evenement" min="<?= date('Y-m-d') ?>"
                     value="<?= $old('date_evenement') ?>" required>
            </div>
            <div class="form-field">
              <label for="heure">Heure</label>
              <input type="time" id="heure" name="heure_evenement" value="<?= $old('heure_evenement', '18:00') ?>">
            </div>
            <div class="form-field full">
              <label for="guests">Nombre d'invités</label>
              <div class="guests-control">
                <button type="button" id="guestsMinus" aria-label="Moins d'invités">−</button>
                <input type="number" id="guests" name="nb_invites" min="1" max="<?= (int)$prestataire['capacite_max'] ?>"
                       value="<?= $old('nb_invites', '100') ?>">
                <button type="button" id="guestsPlus" aria-label="Plus d'invités">+</button>
              </div>
              <span class="hint">Jusqu'à <?= (int)$prestataire['capacite_max'] ?> invités</span>
            </div>

            <div class="form-field full">
              <label for="message">Message au prestataire</label>
              <textarea id="message" name="message"
                        placeholder="Décrivez votre projet, vos envies, vos contraintes particulières…"><?= $old('message') ?></textarea>
              <span class="hint">Restez concis : le prestataire vous répondra pour affiner les détails.</span>
            </div>
          </div>

          <label class="terms-check">
            <input type="checkbox" id="terms" name="terms" value="1" <?= !empty($_POST['terms']) ? 'checked' : '' ?>>
            <span>J'accepte les <a href="cgu.php" target="_blank">conditions générales</a> et la <a href="confidentialite.php" target="_blank">politique de confidentialité</a>.</span>
          </label>
        </div>

      </main>

      <!-- ========== SIDEBAR RÉCAP ========== -->
      <aside class="res-sidebar">
        <div class="recap-card">
          <h3>📋 Récapitulatif</h3>

          <div class="recap-provider">
            <img src="prestation/<?= htmlspecialchars($prestataire['image']) ?>"
                 alt="<?= htmlspecialchars($prestataire['nom']) ?>">
            <div class="rp-info">
              <strong><?= htmlspecialchars($prestataire['nom']) ?></strong>
              <span><?= htmlspecialchars($prestataire['nom_prestation'] ?: $prestataire['type']) ?></span>
              <div class="rp-rating">⭐ <?= htmlspecialchars(number_format($prestataire['note'], 1, ',', '')) ?> · <?= (int)$prestataire['avis'] ?> avis</div>
            </div>
          </div>

          <div class="recap-line">
            <span>Événement</span>
            <strong data-bind="type_evenement" data-empty="Non défini">—</strong>
          </div>
          <div class="recap-line">
            <span>Date</span>
            <strong data-bind="date_evenement" data-format="date" data-empty="Non définie">—</strong>
          </div>
          <div class="recap-line">
            <span>Heure</span>
            <strong data-bind="heure_evenement" data-format="time" data-empty="Non définie">—</strong>
          </div>
          <div class="recap-line">
            <span>Invités</span>
            <strong data-bind="nb_invites" data-format="guests" data-empty="Non défini">—</strong>
          </div>

          <div class="recap-divider"></div>

          <div class="recap-line">
            <span>Client</span>
            <strong data-bind="prenom,nom" data-empty="À renseigner">—</strong>
          </div>
          <div class="recap-line">
            <span>E-mail</span>
            <strong data-bind="email" data-empty="À renseigner">—</strong>
          </div>
          <div class="recap-line">
            <span>Téléphone</span>
            <strong data-bind="tel" data-empty="Non renseigné">—</strong>
          </div>

          <div class="recap-divider"></div>

          <div class="recap-line">
            <span>Location de base</span>
            <strong><?= number_format($prestataire['prix_base'], 0, ',', ' ') ?> FCFA</strong>
          </div>
          <div class="recap-line">
            <span>Statut</span>
            <strong><span class="recap-status">En attente</span></strong>
          </div>

          <div class="recap-total">
            <span>Total estimé</span>
            <strong id="recapTotal"><?= number_format($prestataire['prix_base'], 0, ',', ' ') ?> FCFA</strong>
          </div>

          <div class="recap-note">
            <span class="ico">ℹ️</span>
            <div>Estimation indicative. Le prestataire vous enverra un devis personnalisé sous 24 à 48 h.</div>
          </div>

          <div class="recap-actions">
            <button type="submit" class="btn btn-primary" id="btnSubmit">
              <span class="spinner"></span>
              Envoyer ma demande
            </button>
            <a href="detail_prestation.php?id=<?= $prestationId ?>" class="btn btn-outline">
              ← Retour à la fiche
            </a>
          </div>

          <div class="secure-note">
            🔒 Données sécurisées · Sans engagement
          </div>
        </div>
      </aside>

    </div>
    </form>
  </div>
</section>

<!-- ================= MODAL CONFIRMATION ================= -->
<div class="modal-overlay <?= $success ? 'show' : '' ?>" id="modalOverlay">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="check-circle" aria-hidden="true">
      <svg viewBox="0 0 52 52">
        <path d="M14 27 L23 36 L38 18" />
      </svg>
    </div>
    <h2 id="modalTitle">Demande envoyée !</h2>
    <p>Votre demande de réservation a bien été transmise à <strong><?= htmlspecialchars($prestataire['nom']) ?></strong>. Vous recevrez une réponse sous 24 à 48 h.</p>
    <span class="modal-ref" id="modalRef">Réf. <?= htmlspecialchars($reference) ?></span>
    <div class="modal-actions">
      <a href="profil.php#bookings" class="btn btn-primary">Voir mes réservations</a>
      <a href="message.php" class="btn btn-outline">💬 Ouvrir la messagerie</a>
    </div>
  </div>
</div>

<!-- ================= TOAST ================= -->
<div class="toast" id="toast" role="status" aria-live="polite">
  <span class="toast-ico">✓</span>
  <span id="toastMsg">Action effectuée.</span>
</div>

<!-- ================= FOOTER ================= -->
<footer>
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-logo">Cérémonia</div>
        <p>La plateforme qui réunit lieux, traiteurs, DJ et décorateurs pour tous vos événements.</p>
      </div>
      <div>
        <h4>Découvrir</h4>
        <ul>
          <li><a href="salle.php">salle</a></li>
          <li><a href="cuisine.php">cuisine</a></li>
        </ul>
      </div>
      <div>
        <h4>Aide</h4>
        <ul>
          <li><a href="centre-aide.php">Centre d'aide</a></li>
          <li><a href="contact.php">Nous contacter</a></li>
          <li><a href="cgu.php">CGU</a></li>
          <li><a href="confidentialite.php">Confidentialité</a></li>
          <li><a href="faq.php">FAQ</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 Cérémonia. Tous droits réservés.</span>
      <span>Fait avec ♥ pour vos plus beaux événements.</span>
    </div>
  </div>
</footer>

<!-- ================= JS ================= -->
<script>
  const form         = document.getElementById('reservationForm');
  const btnSubmit    = document.getElementById('btnSubmit');
  const modalOverlay = document.getElementById('modalOverlay');
  const guestsInput  = document.getElementById('guests');

  const CAPACITE_MAX = <?= (int)$prestataire['capacite_max'] ?>;

  // ---------- Toast ----------
  let toastTimer = null;
  function showToast(message) {
    const toast = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  }

  // ---------- RÉCAP DYNAMIQUE ----------
  function fieldValue(name) {
    const f = form.elements[name];
    return f ? String(f.value || '').trim() : '';
  }

  const formatters = {
    date: (v) => {
      const d = new Date(v + 'T00:00:00');
      return isNaN(d) ? v : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
    },
    time:   (v) => v.replace(':', 'h'),
    guests: (v) => v + ' personne' + (parseInt(v, 10) > 1 ? 's' : '')
  };

  function renderBinding(el) {
    const names = el.dataset.bind.split(',');
    const raw = names.map(fieldValue).filter(Boolean).join(' ');
    const fmt = formatters[el.dataset.format];
    const out = raw && fmt ? fmt(raw) : raw;
    const text = out || el.dataset.empty || '—';

    if (el.textContent !== text) {
      el.textContent = text;
      el.classList.remove('flash');
      void el.offsetWidth;
      if (out) el.classList.add('flash');
    }
    el.classList.toggle('is-empty', !out);
  }

  function refreshRecap() {
    document.querySelectorAll('[data-bind]').forEach(renderBinding);
  }

  form.addEventListener('input',  refreshRecap);
  form.addEventListener('change', refreshRecap);

  // ---------- Sélection visuelle du type d'événement ----------
  form.addEventListener('change', (e) => {
    if (e.target.name === 'type_evenement') {
      document.querySelectorAll('.event-type').forEach(el => el.classList.remove('is-selected'));
      e.target.closest('.event-type').classList.add('is-selected');
    }
  });

  // ---------- Invités +/- ----------
  function updateGuests(delta) {
    let v = parseInt(guestsInput.value || 0, 10) + delta;
    v = Math.max(1, Math.min(CAPACITE_MAX, v));
    guestsInput.value = v;
    guestsInput.dispatchEvent(new Event('input', { bubbles: true }));
  }
  document.getElementById('guestsMinus').addEventListener('click', () => updateGuests(-10));
  document.getElementById('guestsPlus').addEventListener('click', () => updateGuests(10));

  // ---------- Soumission ----------
  form.addEventListener('submit', (e) => {
    if (!fieldValue('type_evenement')) {
      e.preventDefault();
      showToast("Choisissez un type d'événement.");
      document.getElementById('eventTypes').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (!fieldValue('date_evenement')) {
      e.preventDefault();
      document.getElementById('date').focus();
      showToast('Veuillez sélectionner une date.');
      return;
    }
    const nb = parseInt(fieldValue('nb_invites'), 10);
    if (!nb || nb < 1 || nb > CAPACITE_MAX) {
      e.preventDefault();
      guestsInput.focus();
      showToast("Nombre d'invités : entre 1 et " + CAPACITE_MAX + '.');
      return;
    }
    if (!document.getElementById('terms').checked) {
      e.preventDefault();
      showToast('Veuillez accepter les conditions générales.');
      return;
    }
    btnSubmit.classList.add('loading');
  });

  modalOverlay.addEventListener('click', (e) => {
    if (e.target === modalOverlay) modalOverlay.classList.remove('show');
  });

  refreshRecap();
</script>

</body>
</html>
<?php ob_end_flush(); ?>