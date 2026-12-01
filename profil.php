<?php
session_start();

require('include/connect.php');
// Déconnexion (lien ?logout=1)
if (isset($_GET['logout'])) {
    unset($_SESSION['user_client']);
    header('Location: login.php');
    exit;
}

// Non connecté → login
if (!isset($_SESSION['user_client'])) {
    header('Location: login.php');
    exit;
}

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

$uid = (int) $_SESSION['user_client'];
if (empty($_SESSION['csrf_client'])) { $_SESSION['csrf_client'] = bin2hex(random_bytes(32)); }

// ------------------------------------------------------------
//  Traitement des formulaires (avant tout affichage)
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if (!hash_equals($_SESSION['csrf_client'], (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Session expirée, rechargez la page.');
        }

        if ($action === 'infos') {
            $prenom    = trim($_POST['prenom'] ?? '');
            $nom       = trim($_POST['nom'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $telephone = trim($_POST['telephone'] ?? '');

            if (mb_strlen($prenom) < 2 || !preg_match("/^[\p{L}\s'-]+$/u", $prenom)) throw new RuntimeException('Prénom invalide (2 caractères minimum, lettres uniquement).');
            if (mb_strlen($nom) < 2 || !preg_match("/^[\p{L}\s'-]+$/u", $nom))       throw new RuntimeException('Nom invalide (2 caractères minimum, lettres uniquement).');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL))                           throw new RuntimeException('Adresse e-mail invalide.');
            if ($telephone !== '' && !preg_match('/^[0-9+\s().-]{8,20}$/', $telephone)) throw new RuntimeException('Numéro de téléphone invalide.');

            $s = $inscrit->prepare('SELECT id FROM utilisateurs WHERE email = ? AND id <> ? LIMIT 1');
            $s->execute([$email, $uid]);
            if ($s->fetch()) throw new RuntimeException('Cette adresse e-mail est déjà utilisée.');

            $inscrit->prepare('UPDATE utilisateurs SET prenom = ?, nom = ?, email = ?, telephone = ? WHERE id = ?')
                    ->execute([$prenom, $nom, $email, $telephone, $uid]);
            $_SESSION['flash_client'] = ['ok', 'Informations enregistrées ✓'];

        } elseif ($action === 'password') {
            $old = $_POST['ancien'] ?? ''; $new = $_POST['nouveau'] ?? ''; $conf = $_POST['confirmation'] ?? '';
            $s = $inscrit->prepare('SELECT mdp FROM utilisateurs WHERE id = ?');
            $s->execute([$uid]);
            $hash = $s->fetchColumn();
            if (!$hash || !password_verify($old, $hash)) throw new RuntimeException('Mot de passe actuel incorrect.');
            if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
                throw new RuntimeException('Le nouveau mot de passe doit contenir 8 caractères minimum, avec une lettre et un chiffre.');
            }
            if ($new !== $conf) throw new RuntimeException('Les mots de passe ne correspondent pas.');
            $inscrit->prepare('UPDATE utilisateurs SET mdp = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            $_SESSION['flash_client'] = ['ok', 'Mot de passe mis à jour ✓'];

        } elseif ($action === 'cancel_reservation') {
            $rid = (int)($_POST['reservation_id'] ?? 0);
            $st = $inscrit->prepare(
                "UPDATE reservation SET statut = 'annulee'
                  WHERE id = ? AND utilisateur_id = ? AND statut IN ('en_attente','confirmee')"
            );
            $st->execute([$rid, $uid]);
            $_SESSION['flash_client'] = ['ok', 'Réservation annulée ✓'];
            header('Location: profil.php#bookings');
            exit;

        } elseif ($action === 'delete') {
            $s = $inscrit->prepare('SELECT mdp FROM utilisateurs WHERE id = ?');
            $s->execute([$uid]);
            $hash = $s->fetchColumn();
            if (!$hash || !password_verify($_POST['password'] ?? '', $hash)) throw new RuntimeException('Mot de passe incorrect : compte non supprimé.');
            $inscrit->prepare('DELETE FROM utilisateurs WHERE id = ?')->execute([$uid]);
            unset($_SESSION['user_client'], $_SESSION['csrf_client']);
            session_regenerate_id(true);
            setcookie('ceremonia_email', '', time() - 3600, '/');
            header('Location: index.php');
            exit;
        }
    } catch (RuntimeException | PDOException $ex) {
        $_SESSION['flash_client'] = ['err', $ex instanceof PDOException ? 'Erreur base de données.' : $ex->getMessage()];
    }
    header('Location: profil.php#' . ($action === 'password' || $action === 'infos' ? 'infos' : 'dashboard'));
    exit;
}

// ------------------------------------------------------------
//  Lecture du client connecté
// ------------------------------------------------------------
$s = $inscrit->prepare('SELECT id, prenom, nom, email, telephone, date_inscription FROM utilisateurs WHERE id = ? LIMIT 1');
$s->execute([$uid]);
$user = $s->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    unset($_SESSION['user_client']);
    header('Location: login.php');
    exit;
}

$nomComplet = trim($user['prenom'] . ' ' . $user['nom']);
$initiales  = mb_strtoupper(mb_substr($user['prenom'], 0, 1) . mb_substr($user['nom'], 0, 1)) ?: '?';
$flash      = $_SESSION['flash_client'] ?? null;
unset($_SESSION['flash_client']);

// ------------------------------------------------------------
//  Réservations du client connecté (table `reservation`)
// ------------------------------------------------------------
$s = $inscrit->prepare(
    "SELECT r.id, r.type_evenement, r.date_evenement, r.heure_evenement,
            r.nb_invites, r.prix_base, r.statut,
            p.nom AS prestation_nom, p.image_principale,
            pr.nom_public, pr.localisation
       FROM reservation r
       LEFT JOIN prestation  p  ON p.id  = r.prestation_id
       LEFT JOIN prestataire pr ON pr.id = r.prestataire_id
      WHERE r.utilisateur_id = ?
      ORDER BY r.date_evenement DESC, r.id DESC"
);
$s->execute([$uid]);

$mapStatut = [
    'en_attente' => 'pending',
    'confirmee'  => 'confirmed', 'confirme' => 'confirmed', 'acceptee' => 'confirmed',
    'terminee'   => 'done',      'termine'  => 'done',
    'annulee'    => 'cancelled', 'annule'   => 'cancelled', 'refusee'  => 'cancelled',
];

$reservations = [];
foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $statut = $mapStatut[$r['statut']] ?? 'pending';
    if ($statut === 'confirmed' && $r['date_evenement'] < date('Y-m-d')) $statut = 'done';

    $reservations[] = [
        'id'       => (string)$r['id'],
        'ref'      => 'CER-' . date('Y', strtotime($r['date_evenement'])) . '-' . str_pad($r['id'], 4, '0', STR_PAD_LEFT),
        'title'    => ($r['nom_public'] ?: $r['prestation_nom']) . ' — ' . $r['type_evenement'],
        'sub'      => trim(($r['prestation_nom'] ?? '') . ' · ' . ($r['localisation'] ?? ''), ' ·'),
        'date'     => $r['date_evenement'],
        'time'     => $r['heure_evenement'] ? str_replace(':', 'h', substr($r['heure_evenement'], 0, 5)) : '',
        'guests'   => (int)$r['nb_invites'],
        'services' => $r['prestation_nom'] ?: '—',
        'status'   => $statut,
        'price'    => (float)$r['prix_base'],
        'img'      => $r['image_principale'] ? 'prestation/' . $r['image_principale'] : '',
        'review'   => null,
    ];
}

$JSON = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon profil — Cérémonia</title>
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
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif;
    --nav-h: 72px;
  }
  html { scroll-behavior: smooth; }
  body { font-family: var(--font); color: var(--dark); background: #fff; line-height: 1.6;
         -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  img { max-width: 100%; display: block; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes panelFade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes slideInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }
  @keyframes modalIn { from { opacity: 0; transform: translateY(16px) scale(.97); } to { opacity: 1; transform: none; } }

  .reveal { opacity: 1; transform: none; }
  body.js .reveal { opacity:0; transform:translateY(30px);
    transition: opacity .8s cubic-bezier(.2,.8,.2,1), transform .8s cubic-bezier(.2,.8,.2,1); }
  body.js .reveal.visible { opacity:1; transform:translateY(0); }

  /* ---------- NAVBAR ---------- */
  .navbar { position: sticky; top: 0; z-index: 100; background: rgba(255,255,255,0.96);
            backdrop-filter: blur(10px); border-bottom: 1px solid var(--border); }
  .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 72px; }
  .logo { font-size: 1.5rem; font-weight: 800; color: var(--gold); letter-spacing: -0.5px;
          position: relative; overflow: hidden; }
  .logo span { color: var(--dark); }
  .logo::after { content:""; position:absolute; top:0; left:-75%; width:50%; height:100%;
    background: linear-gradient(90deg, transparent, rgba(201,162,39,0.45), transparent);
    transform: skewX(-20deg); animation: shine 3.5s infinite; }
  .nav-links { display:flex; gap:28px; list-style:none; font-weight:500; font-size:0.95rem; }
  .nav-links a { color: var(--gray); transition: color .2s; position: relative; }
  .nav-links a::after { content:""; position:absolute; left:0; bottom:-6px; width:0; height:2px;
    background: var(--gold); transition: width .3s ease; }
  .nav-links a:hover { color: var(--gold-dark); }
  .nav-links a:hover::after { width: 100%; }
  .nav-actions { display:flex; gap:12px; align-items:center; }
  .btn { display:inline-block; padding:12px 24px; border-radius:10px; font-weight:700;
         font-size:0.95rem; cursor:pointer; border:none; transition: all .25s ease;
         text-align:center; position: relative; overflow: hidden; font-family: inherit; }
  .btn-ghost { background: transparent; color: var(--dark); }
  .btn-ghost:hover { color: var(--gold-dark); }
  .btn-primary { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-primary::after { content:""; position:absolute; top:0; left:-75%; width:50%; height:100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
    transform: skewX(-20deg); transition: left .5s; }
  .btn-primary:hover::after { left: 125%; }
  .btn-primary:hover { background: var(--dark); color: var(--gold); transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(42,27,61,0.30); }
  .btn-outline { background: transparent; color: var(--dark); border: 1px solid var(--border); }
  .btn-outline:hover { border-color: var(--gold); color: var(--gold-deep); background: rgba(201,162,39,.08); }
  .btn-danger { background: transparent; color: #B91C1C; border: 1px solid #FCA5A5; }
  .btn-danger:hover { background: #FEF2F2; border-color: #B91C1C; }
  .btn-danger-solid { background: #B91C1C; color: #fff; }
  .btn-danger-solid:hover { background: #991B1B; transform: translateY(-2px); }

  /* ---------- HERO PROFIL ---------- */
  .profile-hero {
    position: relative; padding: 60px 0 100px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.62) 45%, rgba(201,162,39,0.5)),
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color: #fff; overflow: hidden;
  }
  .profile-hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .profile-hero-inner { display: flex; align-items: center; gap: 30px; position: relative; z-index: 2; flex-wrap: wrap; }
  .profile-avatar {
    width: 120px; height: 120px; border-radius: 50%; flex-shrink: 0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    display: grid; place-items: center; color: var(--dark);
    font-size: 2.6rem; font-weight: 800;
    border: 4px solid rgba(255,255,255,0.85);
    box-shadow: 0 12px 32px rgba(0,0,0,0.35);
    animation: popIn .7s cubic-bezier(.2,.8,.2,1) both;
  }
  .profile-head-text { flex: 1; min-width: 240px; animation: fadeUp .8s .15s both; }
  .profile-head-text .badge-role {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 16px; border-radius: 999px;
    background: rgba(201,162,39,0.9); color: var(--dark);
    font-size: 0.78rem; font-weight: 700; letter-spacing: 0.4px;
    margin-bottom: 12px; box-shadow: var(--gold-shadow);
  }
  .profile-head-text h1 { font-size: clamp(1.6rem, 3.4vw, 2.3rem); font-weight: 800;
    letter-spacing: -0.6px; line-height: 1.15; margin-bottom: 8px; }
  .profile-head-text p { opacity: 0.92; font-size: 1rem; max-width: 560px; }
  .profile-head-meta { display: flex; flex-wrap: wrap; gap: 22px; margin-top: 18px; }
  .profile-head-meta div { display: flex; flex-direction: column; }
  .profile-head-meta strong { font-size: 1.15rem; font-weight: 800; color: var(--gold-light); }
  .profile-head-meta span { font-size: 0.8rem; opacity: 0.85; }

  /* ---------- LAYOUT PROFIL ---------- */
  .profile-layout {
    display: grid; grid-template-columns: 260px 1fr; gap: 36px;
    margin-top: -60px; position: relative; z-index: 5;
    align-items: start;
  }
  .profile-nav {
    background: #fff; border: 1px solid var(--border); border-radius: 20px;
    padding: 20px; box-shadow: var(--shadow-lg);
    position: sticky; top: calc(var(--nav-h) + 24px);
    animation: slideInLeft .8s .1s cubic-bezier(.2,.8,.2,1) both;
    margin: 16px 12px 16px 8px;
  }
  .profile-nav ul { list-style: none; display: grid; gap: 4px; }
  .profile-nav button {
    width: 100%; display: flex; align-items: center; gap: 12px;
    padding: 12px 16px; border-radius: 12px; border: none;
    background: transparent; font-family: inherit; font-size: 0.92rem; font-weight: 600;
    color: var(--gray); cursor: pointer; text-align: left;
    transition: all .25s cubic-bezier(.2,.8,.2,1);
  }
  .profile-nav button .nav-ico { font-size: 1.1rem; width: 20px; text-align: center; }
  .profile-nav button:hover { background: var(--champagne); color: var(--gold-deep); transform: translateX(3px); }
  .profile-nav button.is-current { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .profile-nav .nav-sep { height: 1px; background: var(--border); margin: 12px 6px; }

  .profile-content { min-width: 0; min-height: 520px; }
  .profile-panel { display: none; }
  .profile-panel.is-active { display: block; animation: panelFade .35s ease both; }

  .panel-head { margin-bottom: 26px; }
  .panel-head .eyebrow {
    display: inline-block; font-size: 0.78rem; font-weight: 800;
    letter-spacing: 1.4px; text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 40px; position: relative; padding-bottom: 8px;
  }
  .panel-head .eyebrow::after {
    content: ""; position: absolute; left: 0; bottom: 0;
    width: 30px; height: 2px; background: var(--gold);
    animation: pulseGold 2.5s infinite;
  }
  .panel-head h2 { font-size: clamp(1.3rem, 2.4vw, 1.75rem); font-weight: 800;
    letter-spacing: -0.4px; color: var(--dark); margin-bottom: 6px; }
  .panel-head p { color: var(--gray); font-size: 0.98rem; }

  /* ---------- CARTES STATS ---------- */
  .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 30px; }
  .stat-card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 22px 22px; position: relative; overflow: hidden;
    transition: all .3s cubic-bezier(.2,.8,.2,1);
  }
  .stat-card::before {
    content: ""; position: absolute; top: 0; left: 0; width: 4px; height: 100%;
    background: linear-gradient(180deg, var(--gold), var(--gold-light));
  }
  .stat-card.clickable { cursor: pointer; }
  .stat-card:hover { transform: translateY(-4px); box-shadow: var(--shadow); border-color: var(--gold-light); }
  .stat-card .stat-ico { font-size: 1.4rem; margin-bottom: 8px; display: block; }
  .stat-card strong { display: block; font-size: 1.55rem; font-weight: 800; color: var(--dark); }
  .stat-card span { font-size: 0.82rem; color: var(--gray); text-transform: uppercase; letter-spacing: 0.6px; }

  /* ---------- FORMULAIRE ---------- */
  .form-card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 32px 30px; box-shadow: var(--shadow);
  }
  .form-card + .form-card { margin-top: 22px; }
  .form-card h3 { font-size: 1.05rem; font-weight: 800; margin-bottom: 18px; }
  .form-card.danger-zone { border-color: #FCA5A5; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
  .form-card.danger-zone h3 { color: #B91C1C; margin-bottom: 4px; }
  .form-card.danger-zone p { color: var(--gray); font-size: .9rem; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  .form-field { display: flex; flex-direction: column; gap: 6px; }
  .form-field.full { grid-column: 1 / -1; }
  .form-field label {
    font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.6px; color: var(--gold-dark);
  }
  .form-field input, .form-field select, .form-field textarea {
    width: 100%; padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border);
    font-family: inherit; font-size: 0.95rem; color: var(--dark);
    background: var(--light); outline: none; transition: all .25s ease;
  }
  .form-field input:focus, .form-field select:focus, .form-field textarea:focus {
    border-color: var(--gold); background: #fff; box-shadow: 0 0 0 3px rgba(201,162,39,0.15);
  }
  .form-field textarea { resize: vertical; min-height: 90px; }
  .form-field.bad input { border-color: #DC2626; background: #FFF7F7; }
  .form-field .err { display: none; color: #B91C1C; font-size: .78rem; font-weight: 600; }
  .form-field.bad .err { display: block; }
  .form-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 24px; padding-top: 20px;
    border-top: 1px dashed var(--border); }

  .input-wrap { position: relative; }
  .input-wrap input { padding-right: 40px; }
  .clear-field {
    position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
    width: 26px; height: 26px; border-radius: 50%; border: none; cursor: pointer;
    background: transparent; color: var(--gray); font-size: .85rem;
    display: grid; place-items: center; transition: all .2s ease;
  }
  .clear-field:hover { background: #FEE2E2; color: #B91C1C; }

  /* ---------- RÉSERVATIONS ---------- */
  .booking-list { display: grid; gap: 16px; }
  .booking-item {
    display: grid; grid-template-columns: 120px 1fr auto; gap: 20px;
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    overflow: hidden; align-items: center;
    transition: all .3s cubic-bezier(.2,.8,.2,1); animation: fadeUp .5s both;
  }
  .booking-item:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .booking-item.is-cancelled { opacity: .7; }
  .booking-thumb { position: relative; height: 120px; overflow: hidden; background: var(--dark); }
  .booking-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform .8s ease; }
  .booking-item:hover .booking-thumb img { transform: scale(1.1); }
  .booking-body { padding: 18px 0; display: flex; flex-direction: column; gap: 6px; }
  .booking-body h3 { font-size: 1.05rem; font-weight: 700; color: var(--dark); }
  .booking-body p { font-size: 0.88rem; color: var(--gray); }
  .booking-ref { font-size: 0.72rem; font-weight: 800; letter-spacing: .5px; color: var(--gold-deep); }
  .booking-meta { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 4px; }
  .booking-meta div { display: flex; flex-direction: column; }
  .booking-meta strong { font-size: 0.92rem; font-weight: 800; color: var(--dark); }
  .booking-meta span { font-size: 0.7rem; color: var(--gray); text-transform: uppercase; letter-spacing: 0.5px; }
  .booking-side { padding: 18px 22px; display: flex; flex-direction: column; align-items: flex-end; gap: 10px; text-align: right; }
  .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.3px; }
  .status-confirmed { background: rgba(16,185,129,0.12); color: #047857; }
  .status-pending { background: rgba(201,162,39,0.18); color: var(--gold-deep); }
  .status-done { background: rgba(107,114,128,0.12); color: var(--gray); }
  .status-cancelled { background: rgba(185,28,28,0.1); color: #B91C1C; }
  .booking-side .booking-price { font-size: 1.15rem; font-weight: 800; color: var(--dark); }
  .booking-side .booking-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
  .mini-btn {
    padding: 6px 12px; border-radius: 8px; font-size: 0.78rem; font-weight: 700;
    border: 1px solid var(--border); background: #fff; color: var(--gray); cursor: pointer;
    font-family: inherit; transition: all .25s ease;
  }
  .mini-btn:hover { border-color: var(--gold); color: var(--gold-deep); background: var(--champagne); }
  .mini-btn.danger:hover { border-color: #B91C1C; color: #B91C1C; background: #FEF2F2; }

  /* ---------- BOUTON MESSAGE ---------- */
  .mini-btn.msg-btn {
    border-color: var(--gold);
    color: var(--gold-deep);
    background: var(--champagne);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
  }
  .mini-btn.msg-btn:hover {
    background: var(--gold);
    color: var(--dark);
    border-color: var(--gold);
  }
  .mini-btn.msg-btn::before {
    content: "💬";
    font-size: 0.9rem;
  }

  /* ---------- FAVORIS ---------- */
  .fav-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; }
  .fav-card {
    position: relative; border-radius: var(--radius); overflow: hidden;
    aspect-ratio: 4 / 5; box-shadow: var(--shadow); cursor: pointer;
    background: var(--dark); display: block; color: #fff;
    transition: transform .45s cubic-bezier(.2,.8,.2,1), box-shadow .45s ease, border-color .45s ease;
    border: 1px solid var(--border); animation: fadeUp .5s both;
  }
  .fav-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .fav-card img { width: 100%; height: 100%; object-fit: cover; transition: transform .8s ease; }
  .fav-card:hover img { transform: scale(1.1); }
  .fav-card .fav-overlay {
    position: absolute; inset: 0; z-index: 2;
    background: linear-gradient(180deg, transparent 30%, rgba(42,27,61,.55) 60%, rgba(42,27,61,.95) 100%);
    display: flex; flex-direction: column; justify-content: flex-end; padding: 18px;
  }
  .fav-card .fav-overlay h3 { font-size: 1.05rem; margin-bottom: 4px; }
  .fav-card .fav-overlay p { font-size: 0.82rem; opacity: 0.85; }
  .fav-remove {
    position: absolute; top: 12px; right: 12px; z-index: 4;
    width: 34px; height: 34px; border-radius: 50%;
    background: rgba(255,255,255,0.9); color: #B91C1C; border: none; cursor: pointer;
    display: grid; place-items: center; font-size: 0.95rem; transition: all .25s ease;
  }
  .fav-remove:hover { background: #B91C1C; color: #fff; transform: scale(1.1); }

  /* ---------- PAIEMENTS ---------- */
  .pay-table { width: 100%; border-collapse: collapse; background: #fff;
    border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); border: 1px solid var(--border); }
  .pay-table th, .pay-table td { padding: 14px 18px; text-align: left; font-size: 0.9rem; border-bottom: 1px solid var(--border); }
  .pay-table th { background: var(--light); color: var(--gold-dark); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.6px; font-weight: 800; }
  .pay-table tr:last-child td { border-bottom: none; }
  .pay-table tr:hover td { background: var(--champagne); }
  .pay-table .amount { font-weight: 800; color: var(--dark); }

  /* ---------- ÉTAT VIDE ---------- */
  .empty-state { text-align: center; padding: 60px 24px; background: var(--light); border-radius: var(--radius); border: 1px dashed var(--border); }
  .empty-state .empty-ico { font-size: 2.6rem; margin-bottom: 14px; }
  .empty-state h3 { font-size: 1.15rem; font-weight: 800; color: var(--dark); margin-bottom: 8px; }
  .empty-state p { color: var(--gray); font-size: 0.95rem; margin-bottom: 22px; max-width: 420px; margin-left: auto; margin-right: auto; }

  /* ---------- MODALE & TOAST ---------- */
  .modal-backdrop {
    position: fixed; inset: 0; z-index: 1000; background: rgba(42,27,61,.55);
    backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 20px;
  }
  .modal-backdrop.open { display: flex; }
  .modal {
    background: #fff; border-radius: 18px; padding: 30px 28px; width: 100%; max-width: 480px;
    max-height: 90vh; overflow-y: auto; box-shadow: var(--shadow-lg); position: relative;
    animation: modalIn .3s cubic-bezier(.2,.8,.2,1) both;
  }
  .modal-close { position: absolute; top: 14px; right: 14px; width: 32px; height: 32px; border-radius: 50%; border: none; background: var(--light); color: var(--gray); cursor: pointer; font-size: .9rem; }
  .modal-close:hover { background: var(--champagne); color: var(--dark); }
  .modal h3 { font-size: 1.2rem; font-weight: 800; margin-bottom: 8px; padding-right: 30px; }
  .modal p { color: var(--gray); font-size: .95rem; }
  .modal .modal-actions { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; margin-top: 24px; }
  .modal .form-field { margin-top: 16px; }
  .detail-list { display: grid; gap: 10px; margin-top: 16px; }
  .detail-list div { display: flex; justify-content: space-between; gap: 16px; padding-bottom: 10px; border-bottom: 1px dashed var(--border); font-size: .92rem; }
  .detail-list span { color: var(--gray); }
  .detail-list strong { text-align: right; }
  .stars { display: flex; gap: 6px; margin-top: 16px; }
  .stars button { background: none; border: none; font-size: 2rem; cursor: pointer; color: #D1D5DB; transition: transform .2s, color .2s; line-height: 1; }
  .stars button.on { color: var(--gold); }
  .stars button:hover { transform: scale(1.15); }
  .toast {
    position: fixed; bottom: 24px; left: 50%; transform: translate(-50%, 20px); z-index: 1100;
    background: var(--dark); color: #fff; padding: 12px 22px; border-radius: 999px;
    font-size: .9rem; font-weight: 600; box-shadow: var(--shadow-lg);
    opacity: 0; pointer-events: none; transition: all .3s ease; max-width: 90vw; text-align: center;
  }
  .toast.err { background: #991B1B; }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  /* ---------- CTA FINAL ---------- */
  .cta-final {
    background: linear-gradient(135deg, var(--dark), var(--dark-2) 40%, var(--gold-deep));
    background-size: 200% 200%; animation: gradientShift 8s ease infinite;
    color: #fff; text-align: center; position: relative; padding: 70px 0;
  }
  .cta-final h2 { font-size: clamp(1.6rem, 3vw, 2.3rem); font-weight: 800; margin-bottom: 14px; }
  .cta-final p { opacity: 0.92; margin-bottom: 32px; max-width: 520px; margin-left: auto; margin-right: auto; }

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: rgba(255,255,255,0.78); padding: 56px 0 28px; }
  .footer-grid { display: grid; grid-template-columns: 1.6fr 1fr 1fr 1fr; gap: 32px; }
  .footer-logo { font-size: 1.35rem; font-weight: 800; color: var(--gold); margin-bottom: 10px; }
  footer h4 { color: #fff; font-size: 0.95rem; margin-bottom: 14px; letter-spacing: .3px; }
  footer ul { list-style: none; display: grid; gap: 8px; }
  footer ul a { font-size: 0.88rem; color: rgba(255,255,255,0.72); transition: color .2s; }
  footer ul a:hover { color: var(--gold-light); }
  footer p { font-size: 0.9rem; line-height: 1.6; }
  .footer-bottom { margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.12);
    display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 0.82rem; opacity: .75; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .profile-layout { grid-template-columns: 1fr; margin-top: -40px; }
    .profile-nav { position: static; top: auto; margin: 0; }
    .profile-nav ul { display: flex; flex-wrap: wrap; gap: 6px; }
    .profile-nav button { width: auto; padding: 10px 14px; }
    .profile-nav .nav-sep { display: none; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    .profile-hero-inner { flex-direction: column; text-align: center; }
    .profile-head-meta { justify-content: center; }
    .form-grid { grid-template-columns: 1fr; }
    .booking-item { grid-template-columns: 1fr; }
    .booking-thumb { height: 160px; }
    .booking-body { padding: 0 18px; }
    .booking-side { align-items: flex-start; text-align: left; padding: 0 18px 18px; }
    .booking-side .booking-actions { justify-content: flex-start; }
    .pay-table { font-size: 0.82rem; }
    .pay-table th, .pay-table td { padding: 10px 12px; }
    .form-card { padding: 24px 20px; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .fav-grid { grid-template-columns: 1fr; }
    .footer-grid { grid-template-columns: 1fr; }
    .footer-bottom { flex-direction: column; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    body.js .reveal { opacity: 1; transform: none; }
  }
</style>
</head>
<body>

<header class="navbar">
  <div class="container nav-inner">
    <div class="logo">Céré<span>monia</span></div>
    <ul class="nav-links">
      <li><a href="comment.php">Comment ça marche</a></li>
      <li><a href="cuisine.php">Cuisine</a></li>
      <li><a href="salle.php">salle</a></li>
    </ul>
    <?php if (!isset($_SESSION['user_client'])): ?>
      <div class="nav-actions">
        <a href="login.php" class="btn btn-ghost">Connexion</a>
        <a href="inscription.php" class="btn btn-primary">Créer un compte</a>
      </div>
    <?php else: ?>
      <div class="nav-actions">
        <a href="profil.php" class="btn btn-primary">Mon profil</a>
      </div>
    <?php endif; ?>
  </div>
</header>

<!-- ================= HERO PROFIL ================= -->
<section class="profile-hero">
  <div class="container">
    <div class="profile-hero-inner">
      <div class="profile-avatar"><?= e($initiales) ?></div>
      <div class="profile-head-text">
        <span class="badge-role" id="memberSince">✨ Membre Cérémonia</span>
        <h1><?= e($nomComplet) ?></h1>
        <p><?= e($user['email']) ?><?= $user['telephone'] !== '' && $user['telephone'] !== null ? ' · ' . e($user['telephone']) : '' ?></p>
        <div class="profile-head-meta">
          <div><strong id="heroCount">0</strong><span>Événements organisés</span></div>
          <div><strong id="heroFav">0</strong><span>Favoris enregistrés</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= LAYOUT PROFIL ================= -->
<section style="padding: 0 0 80px;">
  <div class="container">
    <div class="profile-layout" id="profileLayout">

      <aside class="profile-nav" aria-label="Navigation du profil">
        <ul>
          <li><button class="is-current" type="button" data-panel="dashboard" aria-selected="true"><span class="nav-ico">📊</span> Tableau de bord</button></li>
          <li><button type="button" data-panel="infos"><span class="nav-ico">👤</span> Mes informations</button></li>
          <li><button type="button" data-panel="bookings"><span class="nav-ico">📅</span> Mes réservations</button></li>
          <li><button type="button" data-panel="favorites"><span class="nav-ico">❤️</span> Mes favoris</button></li>
          <li><button type="button" data-panel="payments"><span class="nav-ico">💳</span> Paiements</button></li>
          <li class="nav-sep" aria-hidden="true"></li>
          <li><button type="button" data-panel="logout"><span class="nav-ico">🚪</span> Déconnexion</button></li>
        </ul>
      </aside>

      <div class="profile-content">

        <!-- ===== TABLEAU DE BORD ===== -->
        <div class="profile-panel is-active" id="panel-dashboard">
          <div class="panel-head">
            <span class="eyebrow">Vue d'ensemble</span>
            <h2>Bonjour <?= e($user['prenom']) ?> 👋</h2>
            <p>Retrouvez ici un résumé de votre activité sur Cérémonia.</p>
          </div>

          <div class="stat-grid">
            <div class="stat-card clickable" data-goto="bookings" title="Voir mes réservations">
              <span class="stat-ico">📅</span><strong id="statUpcoming">0</strong><span>Réservations à venir</span>
            </div>
            <div class="stat-card clickable" data-goto="bookings" title="Voir mes réservations">
              <span class="stat-ico">✅</span><strong id="statDone">0</strong><span>Événements terminés</span>
            </div>
            <div class="stat-card clickable" data-goto="favorites" title="Voir mes favoris">
              <span class="stat-ico">❤️</span><strong id="statFav">0</strong><span>Favoris</span>
            </div>
            <div class="stat-card clickable" id="statMsgCard" title="Cliquer pour marquer comme lus">
              <span class="stat-ico">💬</span><strong id="statMsg">0</strong><span>Messages non lus</span>
            </div>
          </div>

          <div class="form-card">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;" id="nextBooking"></div>
          </div>
        </div>

        <!-- ===== MES INFORMATIONS ===== -->
        <div class="profile-panel" id="panel-infos">
          <div class="panel-head">
            <span class="eyebrow">Profil</span>
            <h2>Mes informations</h2>
            <p>Modifiez vos informations personnelles et votre mot de passe.</p>
          </div>

          <form class="form-card" id="infoForm" method="post" action="profil.php" novalidate>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_client']) ?>">
            <input type="hidden" name="action" value="infos">
            <div class="form-grid">
              <div class="form-field" id="gPrenom">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" value="<?= e($user['prenom']) ?>" autocomplete="given-name" required>
                <span class="err">Prénom requis (2 caractères minimum).</span>
              </div>
              <div class="form-field" id="gNom">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= e($user['nom']) ?>" autocomplete="family-name" required>
                <span class="err">Nom requis (2 caractères minimum).</span>
              </div>
              <div class="form-field" id="gEmail">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" autocomplete="email" required>
                <span class="err">Adresse e-mail invalide.</span>
              </div>
              <div class="form-field" id="gTel">
                <label for="telephone">Téléphone</label>
                <div class="input-wrap">
                  <input type="tel" id="telephone" name="telephone" value="<?= e($user['telephone']) ?>" autocomplete="tel">
                  <button type="button" class="clear-field" id="clearTel" title="Effacer le téléphone" aria-label="Effacer le téléphone">✕</button>
                </div>
                <span class="err">Numéro de téléphone invalide.</span>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
              <button type="reset" class="btn btn-outline">Annuler</button>
            </div>
          </form>

          <form class="form-card" id="pwdForm" method="post" action="profil.php" novalidate>
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_client']) ?>">
            <input type="hidden" name="action" value="password">
            <h3>Changer le mot de passe</h3>
            <div class="form-grid">
              <div class="form-field full" id="gOld">
                <label for="pOld">Mot de passe actuel</label>
                <input type="password" id="pOld" name="ancien" autocomplete="current-password">
                <span class="err">Saisissez votre mot de passe actuel.</span>
              </div>
              <div class="form-field" id="gNew">
                <label for="pNew">Nouveau mot de passe</label>
                <input type="password" id="pNew" name="nouveau" autocomplete="new-password">
                <span class="err">8 caractères minimum, avec une lettre et un chiffre.</span>
              </div>
              <div class="form-field" id="gConf">
                <label for="pConf">Confirmer</label>
                <input type="password" id="pConf" name="confirmation" autocomplete="new-password">
                <span class="err">Les mots de passe ne correspondent pas.</span>
              </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Mettre à jour</button></div>
          </form>

          <div class="form-card danger-zone">
            <div>
              <h3>Supprimer mon compte</h3>
              <p>Action définitive : votre compte et vos informations seront supprimés.</p>
            </div>
            <button type="button" class="btn btn-danger" id="deleteAccount">🗑 Supprimer mon compte</button>
          </div>
        </div>

        <!-- ===== MES RÉSERVATIONS ===== -->
        <div class="profile-panel" id="panel-bookings">
          <div class="panel-head">
            <span class="eyebrow">Historique</span>
            <h2>Mes réservations</h2>
            <p>Consultez ou annulez vos réservations en cours, et retrouvez les passées.</p>
          </div>
          <div class="booking-list" id="bookingList"></div>
        </div>

        <!-- ===== MES FAVORIS ===== -->
        <div class="profile-panel" id="panel-favorites">
          <div class="panel-head">
            <span class="eyebrow">Sélection</span>
            <h2>Mes favoris</h2>
            <p>Retrouvez les prestataires que vous avez enregistrés.</p>
          </div>
          <div id="favContainer"></div>
        </div>

        <!-- ===== PAIEMENTS ===== -->
        <div class="profile-panel" id="panel-payments">
          <div class="panel-head">
            <span class="eyebrow">Facturation</span>
            <h2>Paiements &amp; factures</h2>
            <p>Suivez l'historique de vos paiements et téléchargez vos factures.</p>
          </div>
          <div style="overflow-x:auto;" id="payContainer"></div>
        </div>

        <!-- ===== DÉCONNEXION ===== -->
        <div class="profile-panel" id="panel-logout">
          <div class="empty-state" style="margin-top:20px;">
            <div class="empty-ico">🚪</div>
            <h3>Vous allez être déconnecté</h3>
            <p>Souhaitez-vous vraiment vous déconnecter de votre compte Cérémonia ?</p>
            <a href="deconnexion.php" class="btn btn-primary">Se déconnecter</a>
            <button type="button" class="btn btn-outline" style="margin-left:10px;" data-goto="dashboard">Rester connecté</button>
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- ================= CTA FINAL ================= -->
<section class="cta-final">
  <div class="container">
    <h2 class="reveal">Prêt à organiser un nouvel événement ?</h2>
    <p class="reveal" style="transition-delay:.1s;">Découvrez de nouveaux prestataires et lancez votre prochaine réservation en quelques clics.</p>
    <a href="salle.php" class="btn btn-primary reveal" style="padding:16px 40px; font-size:1.05rem; transition-delay:.2s;">Explorer les prestataires</a>
  </div>
</section>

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
          <li><a href="salle.php">Lieux</a></li>
          <li><a href="cuisine.php">Traiteurs</a></li>
          <li><a href="detail.php?talent=dj">DJ</a></li>
          <li><a href="detail.php?talent=decorateur">Décorateurs</a></li>
        </ul>
      </div>
      <div>
        <h4>Pour les pros</h4>
        <ul>
          <li><a href="#">Devenir partenaire</a></li>
          <li><a href="#">Espace lieu</a></li>
          <li><a href="#">Espace traiteur</a></li>
          <li><a href="#">Espace DJ</a></li>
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

<!-- ================= MODALE / TOAST ================= -->
<div class="modal-backdrop" id="modalBackdrop">
  <div class="modal" role="dialog" aria-modal="true">
    <button type="button" class="modal-close" id="modalClose" aria-label="Fermer">✕</button>
    <div id="modalBody"></div>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<!-- ================= JS ================= -->
<script>
  document.body.classList.add('js');

  const USER     = <?= json_encode(['id' => (int)$user['id'], 'prenom' => $user['prenom'], 'nom' => $user['nom'], 'email' => $user['email'], 'tel' => $user['telephone'], 'since' => $user['date_inscription']], $JSON) ?>;
  const CSRF     = <?= json_encode($_SESSION['csrf_client']) ?>;
  const FLASH    = <?= json_encode($flash, $JSON) ?>;
  const BOOKINGS = <?= json_encode($reservations, $JSON) ?>;

  const KEY = 'ceremonia_profil_u' + USER.id;

  const defaults = () => ({
    messages: 2,
    reviews: {},
    bookings: [],
    favorites: [
      { id: 'f1', title: 'Château de Bellevue', sub: 'Château · Loire', href: 'salle.php?cat=chateau', img: 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=600&q=80' },
      { id: 'f2', title: 'Atelier Gourmand', sub: 'Traiteur · Lyon', href: 'cuisine.php?cat=gastronomie', img: 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=600&q=80' },
      { id: 'f3', title: 'DJ Marcus', sub: 'DJ & ambiance · Paris', href: 'detail.php?talent=dj', img: 'https://images.unsplash.com/photo-1571266028243-d220c9c3b2d3?auto=format&fit=crop&w=600&q=80' },
      { id: 'f4', title: 'Sky Terrace', sub: 'Rooftop · Marseille', href: 'salle.php?cat=rooftop', img: 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=600&q=80' }
    ],
    payments: [
      { id: 'p1', date: '2026-01-10', who: 'Domaine des Ors', label: 'Acompte mariage', amount: 1450, status: 'paid', method: '' },
      { id: 'p2', date: '2025-11-18', who: 'Atelier Gourmand', label: 'Traiteur séminaire', amount: 2100, status: 'paid', method: '' },
      { id: 'p3', date: '2025-11-03', who: 'DJ Marcus', label: 'Acompte anniversaire', amount: 200, status: 'pending', method: '' }
    ]
  });

  function load() {
    try { const r = localStorage.getItem(KEY); if (r) return Object.assign(defaults(), JSON.parse(r)); } catch (e) {}
    return defaults();
  }
  let S = load();

  S.reviews = S.reviews || {};
  S.bookings = BOOKINGS.map(b => ({ ...b, review: S.reviews[b.id] || null }));

  function save() {
    try {
      const { bookings, ...rest } = S;
      localStorage.setItem(KEY, JSON.stringify(rest));
    } catch (e) { toast('Impossible de sauvegarder (stockage indisponible)'); }
  }

  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const money = (n) => Number(n).toLocaleString('fr-FR') + ' FCFA';
  const fmtDate = (iso, long) => new Date(iso + 'T12:00:00').toLocaleDateString('fr-FR', long ? { day: 'numeric', month: 'long', year: 'numeric' } : { day: 'numeric', month: 'short', year: 'numeric' });
  const todayISO = () => new Date().toISOString().slice(0, 10);
  const STATUS = {
    confirmed: ['status-confirmed', 'Confirmée'], pending: ['status-pending', 'En attente'],
    done: ['status-done', 'Terminée'], cancelled: ['status-cancelled', 'Annulée']
  };

  let toastTimer;
  function toast(msg, err) {
    const t = $('toast'); t.textContent = msg; t.classList.toggle('err', !!err); t.classList.add('show');
    clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
  }

  function openModal(html) {
    $('modalBody').innerHTML = html;
    $('modalBackdrop').classList.add('open');
    return $('modalBody');
  }
  function closeModal() { $('modalBackdrop').classList.remove('open'); $('modalBody').innerHTML = ''; }
  $('modalClose').addEventListener('click', closeModal);
  $('modalBackdrop').addEventListener('click', e => { if (e.target === $('modalBackdrop')) closeModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

  function confirmDialog({ title, text, okLabel = 'Confirmer', danger = false, onOk }) {
    const body = openModal(`
      <h3>${esc(title)}</h3><p>${esc(text)}</p>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" data-m="cancel">Retour</button>
        <button type="button" class="btn ${danger ? 'btn-danger-solid' : 'btn-primary'}" data-m="ok">${esc(okLabel)}</button>
      </div>`);
    body.querySelector('[data-m=cancel]').onclick = closeModal;
    body.querySelector('[data-m=ok]').onclick = () => { closeModal(); onOk(); };
  }

  function renderHero() {
    $('heroCount').textContent = S.bookings.filter(b => b.status !== 'cancelled').length;
    $('heroFav').textContent = S.favorites.length;
  }

  function renderStats() {
    $('statUpcoming').textContent = S.bookings.filter(b => b.status === 'confirmed' || b.status === 'pending').length;
    $('statDone').textContent = S.bookings.filter(b => b.status === 'done').length;
    $('statFav').textContent = S.favorites.length;
    $('statMsg').textContent = S.messages;
  }

  function renderNext() {
    const up = S.bookings.filter(b => b.status === 'confirmed' || b.status === 'pending')
      .sort((a, b) => (a.status === b.status ? a.date.localeCompare(b.date) : (a.status === 'confirmed' ? -1 : 1)));
    const nb = up[0], box = $('nextBooking');
    if (!nb) {
      box.innerHTML = `<div><h3 style="font-size:1.1rem;font-weight:800;margin-bottom:4px;">Aucune réservation à venir</h3>
        <p style="color:var(--gray);font-size:.92rem;">Trouvez un lieu, un traiteur ou un DJ pour votre prochain événement.</p></div>
        <a href="salle.php" class="btn btn-primary">Explorer</a>`;
      return;
    }
    box.innerHTML = `<div><h3 style="font-size:1.1rem;font-weight:800;color:var(--dark);margin-bottom:4px;">Prochaine réservation</h3>
      <p style="color:var(--gray);font-size:.92rem;">${esc(nb.title)} · ${esc(fmtDate(nb.date, true))}${nb.time ? ' à ' + esc(nb.time) : ''}</p></div>
      <button type="button" class="btn btn-primary" data-detail="${esc(nb.id)}">Voir le détail</button>`;
  }

  /* =====================================================
     RÉSERVATIONS — avec bouton Message pour les confirmées
     ===================================================== */
  function renderBookings() {
    const list = $('bookingList');
    if (!S.bookings.length) {
      list.innerHTML = `<div class="empty-state"><div class="empty-ico">📅</div><h3>Aucune réservation</h3>
        <p>Vous n'avez pas encore de réservation. Lancez-vous !</p><a href="salle.php" class="btn btn-primary">Explorer les prestataires</a></div>`;
      return;
    }
    list.innerHTML = S.bookings.map((b, i) => {
      const [cls, lab] = STATUS[b.status] || STATUS.pending;

      // Actions
      let actions = `<button class="mini-btn" type="button" data-act="detail" data-id="${esc(b.id)}">Détails</button>`;

      // 💬 Bouton Message : réservations confirmées ou terminées
      if (b.status === 'confirmed' || b.status === 'done') {
        actions += `<a class="mini-btn msg-btn" href="messages.php?reservation=${encodeURIComponent(b.id)}" title="Discuter avec le prestataire">Message</a>`;
      }

      if (b.status === 'confirmed' || b.status === 'pending') {
        actions += `<button class="mini-btn danger" type="button" data-act="cancel" data-id="${esc(b.id)}">Annuler</button>`;
      }
      if (b.status === 'done') {
        actions += `<button class="mini-btn" type="button" data-act="invoice" data-id="${esc(b.id)}">Facture</button>
                    <button class="mini-btn" type="button" data-act="review" data-id="${esc(b.id)}">${b.review ? 'Avis ✓' : 'Avis'}</button>`;
      }

      return `<div class="booking-item ${b.status === 'cancelled' ? 'is-cancelled' : ''}" style="animation-delay:${i * 0.06}s">
        <div class="booking-thumb">${b.img ? `<img src="${esc(b.img)}" alt="${esc(b.title)}">` : ''}</div>
        <div class="booking-body">
          <span class="booking-ref">${esc(b.ref)}</span>
          <h3>${esc(b.title)}</h3><p>${esc(b.sub)}</p>
          <div class="booking-meta">
            <div><strong>${esc(fmtDate(b.date))}${b.time ? ' · ' + esc(b.time) : ''}</strong><span>Date</span></div>
            <div><strong>${esc(b.guests)}</strong><span>Invités</span></div>
            <div><strong>${esc(b.services)}</strong><span>Prestation</span></div>
          </div>
        </div>
        <div class="booking-side">
          <span class="status-badge ${cls}">● ${lab}</span>
          <span class="booking-price">${money(b.price)}</span>
          <div class="booking-actions">${actions}</div>
        </div></div>`;
    }).join('');
  }

  function renderFavs() {
    const c = $('favContainer');
    if (!S.favorites.length) {
      c.innerHTML = `<div class="empty-state"><div class="empty-ico">❤️</div><h3>Aucun favori</h3>
        <p>Enregistrez vos prestataires préférés pour les retrouver ici.</p><a href="salle.php" class="btn btn-primary">Découvrir les prestataires</a></div>`;
      return;
    }
    c.innerHTML = '<div class="fav-grid">' + S.favorites.map((f, i) => `
      <a class="fav-card" href="${esc(f.href)}" style="animation-delay:${i * 0.06}s">
        <button class="fav-remove" type="button" data-fav="${f.id}" aria-label="Retirer des favoris">✕</button>
        <img src="${esc(f.img)}" alt="${esc(f.title)}">
        <div class="fav-overlay"><h3>${esc(f.title)}</h3><p>${esc(f.sub)}</p></div>
      </a>`).join('') + '</div>';
  }

  function renderPayments() {
    const c = $('payContainer');
    if (!S.payments.length) {
      c.innerHTML = `<div class="empty-state"><div class="empty-ico">💳</div><h3>Aucun paiement</h3><p>Votre historique de paiements apparaîtra ici.</p></div>`;
      return;
    }
    c.innerHTML = `<table class="pay-table"><thead><tr><th>Date</th><th>Prestataire</th><th>Prestation</th><th>Montant</th><th>Statut</th><th></th></tr></thead><tbody>` +
      S.payments.map(p => `<tr>
        <td>${esc(fmtDate(p.date))}</td><td>${esc(p.who)}</td><td>${esc(p.label)}</td>
        <td class="amount">${money(p.amount)}</td>
        <td><span class="status-badge ${p.status === 'paid' ? 'status-confirmed' : 'status-pending'}">${p.status === 'paid' ? 'Payé' : 'En attente'}</span></td>
        <td>${p.status === 'paid'
          ? `<button class="mini-btn" type="button" data-pay="invoice" data-id="${p.id}">📄 Facture</button>`
          : `<button class="mini-btn" type="button" data-pay="pay" data-id="${p.id}">Régler</button>`}</td>
      </tr>`).join('') + `</tbody></table>`;
  }

  function renderAll() { renderHero(); renderStats(); renderNext(); renderBookings(); renderFavs(); renderPayments(); }

  /* =====================================================
     NAVIGATION ENTRE PANNEAUX
     ===================================================== */
  const navButtons = document.querySelectorAll('.profile-nav button[data-panel]');
  const panels = document.querySelectorAll('.profile-panel');
  const layout = $('profileLayout');

  function showPanel(name) {
    const panel = $('panel-' + name);
    if (!panel) return;
    navButtons.forEach(b => {
      const active = b.dataset.panel === name;
      b.classList.toggle('is-current', active);
      b.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    panels.forEach(p => p.classList.remove('is-active'));
    panel.classList.add('is-active');
    if (history.replaceState) history.replaceState(null, '', '#' + name);
    if (window.innerWidth < 980 && layout) {
      const top = layout.getBoundingClientRect().top + window.pageYOffset;
      if (window.pageYOffset > top - 90) window.scrollTo({ top: top - 90, behavior: 'smooth' });
    }
  }
  navButtons.forEach(btn => btn.addEventListener('click', () => showPanel(btn.dataset.panel)));
  document.addEventListener('click', e => {
    const g = e.target.closest('[data-goto]');
    if (g) showPanel(g.dataset.goto);
  });

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); } });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

  /* =====================================================
     TABLEAU DE BORD
     ===================================================== */
  $('statMsgCard').addEventListener('click', () => {
    if (!S.messages) { toast('Aucun nouveau message'); return; }
    S.messages = 0; save(); renderStats(); toast('Messages marqués comme lus');
  });

  /* =====================================================
     MES INFORMATIONS
     ===================================================== */
  if (USER.since) {
    const d = new Date(String(USER.since).replace(' ', 'T'));
    if (!isNaN(d)) $('memberSince').textContent = '✨ Membre depuis ' + d.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
  }

  $('clearTel').addEventListener('click', () => { $('telephone').value = ''; $('telephone').focus(); });

  $('infoForm').addEventListener('submit', e => {
    const okP = $('prenom').value.trim().length >= 2, okN = $('nom').value.trim().length >= 2;
    const okE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test($('email').value.trim());
    const t = $('telephone').value.trim(), okT = !t || /^[0-9+\s().-]{8,20}$/.test(t);
    $('gPrenom').classList.toggle('bad', !okP); $('gNom').classList.toggle('bad', !okN);
    $('gEmail').classList.toggle('bad', !okE); $('gTel').classList.toggle('bad', !okT);
    if (!(okP && okN && okE && okT)) e.preventDefault();
  });

  $('pwdForm').addEventListener('submit', e => {
    const o = $('pOld').value, n = $('pNew').value, c = $('pConf').value;
    const okN = n.length >= 8 && /[A-Za-z]/.test(n) && /\d/.test(n);
    $('gOld').classList.toggle('bad', !o);
    $('gNew').classList.toggle('bad', !okN);
    $('gConf').classList.toggle('bad', !c || c !== n);
    if (!(o && okN && c === n)) e.preventDefault();
  });

  $('deleteAccount').addEventListener('click', () => {
    const body = openModal(`<h3>Supprimer mon compte ?</h3>
      <p>Cette action est définitive. Confirmez avec votre mot de passe pour supprimer votre compte.</p>
      <form method="post" action="profil.php">
        <input type="hidden" name="csrf" value="${esc(CSRF)}"><input type="hidden" name="action" value="delete">
        <div class="form-field"><label for="delPwd">Mot de passe</label>
          <input type="password" id="delPwd" name="password" required autocomplete="current-password"></div>
        <div class="modal-actions">
          <button type="button" class="btn btn-outline" data-m="cancel">Retour</button>
          <button type="submit" class="btn btn-danger-solid">Supprimer définitivement</button>
        </div></form>`);
    body.querySelector('[data-m=cancel]').onclick = closeModal;
    setTimeout(() => { const i = $('delPwd'); if (i) i.focus(); }, 50);
  });

  /* =====================================================
     FACTURES
     ===================================================== */
  function openInvoice({ ref, date, label, who, amount, status }) {
    const client = (USER.prenom + ' ' + USER.nom).trim();
    const w = window.open('', '_blank');
    if (!w) { toast('Autorisez les fenêtres pop-up pour afficher la facture'); return; }
    w.document.write(`<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Facture ${esc(ref)}</title>
      <style>body{font-family:Segoe UI,system-ui,sans-serif;color:#2A1B3D;max-width:720px;margin:40px auto;padding:0 24px}
      h1{color:#C9A227;margin-bottom:4px}table{width:100%;border-collapse:collapse;margin-top:28px}
      th,td{padding:12px;border-bottom:1px solid #E8E1D0;text-align:left}th{font-size:.8rem;text-transform:uppercase;color:#A8873A}
      .tot{font-size:1.3rem;font-weight:800;text-align:right;margin-top:20px}.muted{color:#6B7280;font-size:.9rem}
      button{margin-top:30px;padding:10px 22px;border:none;border-radius:8px;background:#C9A227;font-weight:700;cursor:pointer}
      @media print{button{display:none}}</style></head><body>
      <h1>Cérémonia</h1><p class="muted">Facture n° ${esc(ref)} · ${esc(fmtDate(date, true))}</p>
      <p><strong>Client :</strong> ${esc(client)}<br>${esc(USER.email)}</p>
      <table><thead><tr><th>Prestataire</th><th>Prestation</th><th>Montant</th></tr></thead>
      <tbody><tr><td>${esc(who)}</td><td>${esc(label)}</td><td>${money(amount)}</td></tr></tbody></table>
      <p class="tot">Total : ${money(amount)}</p><p class="muted" style="text-align:right">Statut : ${esc(status)}</p>
      <button onclick="window.print()">🖨 Imprimer / Enregistrer en PDF</button></body></html>`);
    w.document.close();
  }

  /* =====================================================
     DÉTAIL RÉSERVATION (avec bouton Message)
     ===================================================== */
  function showBookingDetail(b) {
    const [cls, lab] = STATUS[b.status] || STATUS.pending;
    const canMessage = (b.status === 'confirmed' || b.status === 'done');
    const body = openModal(`<h3>${esc(b.title)}</h3><p>${esc(b.sub)}</p>
      <div class="detail-list">
        <div><span>Référence</span><strong>${esc(b.ref)}</strong></div>
        <div><span>Date</span><strong>${esc(fmtDate(b.date, true))}${b.time ? ' · ' + esc(b.time) : ''}</strong></div>
        <div><span>Invités</span><strong>${esc(b.guests)}</strong></div>
        <div><span>Prestation</span><strong>${esc(b.services)}</strong></div>
        <div><span>Montant</span><strong>${money(b.price)}</strong></div>
        <div><span>Statut</span><strong><span class="status-badge ${cls}">● ${lab}</span></strong></div>
        ${b.review ? `<div><span>Votre avis</span><strong>${'★'.repeat(b.review.rating)}${'☆'.repeat(5 - b.review.rating)}</strong></div>` : ''}
      </div>
      <div class="modal-actions">
        ${canMessage
          ? `<a class="btn btn-primary" href="messages.php?reservation=${encodeURIComponent(b.id)}">💬 Contacter le prestataire</a>`
          : ''}
        <button type="button" class="btn btn-outline" data-m="close">Fermer</button>
      </div>`);
    body.querySelector('[data-m=close]').onclick = closeModal;
  }

  function showReview(b) {
    let rating = b.review ? b.review.rating : 0;
    const body = openModal(`<h3>Votre avis</h3><p>${esc(b.title)}</p>
      <div class="stars" id="stars">${[1, 2, 3, 4, 5].map(n => `<button type="button" data-n="${n}" aria-label="${n} étoile(s)">★</button>`).join('')}</div>
      <div class="form-field"><label for="revText">Commentaire</label><textarea id="revText" placeholder="Partagez votre expérience…"></textarea></div>
      <div class="modal-actions">
        ${b.review ? '<button type="button" class="btn btn-danger" data-m="del">Supprimer mon avis</button>' : ''}
        <button type="button" class="btn btn-primary" data-m="ok">Publier</button>
      </div>`);
    const paint = () => body.querySelectorAll('.stars button').forEach(s => s.classList.toggle('on', +s.dataset.n <= rating));
    $('revText').value = b.review ? b.review.text : '';
    paint();
    body.querySelectorAll('.stars button').forEach(s => s.onclick = () => { rating = +s.dataset.n; paint(); });
    body.querySelector('[data-m=ok]').onclick = () => {
      if (!rating) { toast('Choisissez une note'); return; }
      b.review = { rating, text: $('revText').value.trim() };
      S.reviews[b.id] = b.review;
      save(); renderBookings(); closeModal(); toast('Merci pour votre avis ✓');
    };
    const del = body.querySelector('[data-m=del]');
    if (del) del.onclick = () => {
      b.review = null; delete S.reviews[b.id];
      save(); renderBookings(); closeModal(); toast('Avis supprimé');
    };
  }

  function cancelOnServer(id) {
    const f = document.createElement('form');
    f.method = 'post'; f.action = 'profil.php';
    f.innerHTML = `<input type="hidden" name="csrf" value="${esc(CSRF)}">
                   <input type="hidden" name="action" value="cancel_reservation">
                   <input type="hidden" name="reservation_id" value="${esc(id)}">`;
    document.body.appendChild(f);
    f.submit();
  }

  $('bookingList').addEventListener('click', e => {
    const btn = e.target.closest('[data-act]'); if (!btn) return;
    const b = S.bookings.find(x => x.id === btn.dataset.id); if (!b) return;
    switch (btn.dataset.act) {
      case 'detail': showBookingDetail(b); break;
      case 'review': showReview(b); break;
      case 'invoice': openInvoice({ ref: b.ref, date: b.date, label: b.services, who: b.title, amount: b.price, status: 'Prestation terminée' }); break;
      case 'cancel':
        confirmDialog({
          title: 'Annuler cette réservation ?', text: `« ${b.title} » du ${fmtDate(b.date, true)} sera annulée.`,
          okLabel: 'Annuler la réservation', danger: true,
          onOk: () => cancelOnServer(b.id)
        });
        break;
    }
  });

  document.addEventListener('click', e => {
    const d = e.target.closest('[data-detail]'); if (!d) return;
    const b = S.bookings.find(x => x.id === d.dataset.detail);
    if (b) showBookingDetail(b);
  });

  /* =====================================================
     FAVORIS
     ===================================================== */
  $('favContainer').addEventListener('click', e => {
    const btn = e.target.closest('[data-fav]'); if (!btn) return;
    e.preventDefault(); e.stopPropagation();
    S.favorites = S.favorites.filter(f => f.id !== btn.dataset.fav);
    save(); renderFavs(); renderStats(); renderHero(); toast('Retiré des favoris');
  });

  /* =====================================================
     PAIEMENTS
     ===================================================== */
  $('payContainer').addEventListener('click', e => {
    const btn = e.target.closest('[data-pay]'); if (!btn) return;
    const p = S.payments.find(x => x.id === btn.dataset.id); if (!p) return;
    if (btn.dataset.pay === 'invoice') {
      openInvoice({ ref: 'PAY-' + p.id.toUpperCase(), date: p.date, label: p.label, who: p.who, amount: p.amount, status: 'Payé' + (p.method ? ' (' + p.method + ')' : '') });
      return;
    }
    const body = openModal(`<h3>Régler ${money(p.amount)}</h3><p>${esc(p.who)} — ${esc(p.label)}</p>
      <div class="form-field"><label for="payMethod">Moyen de paiement</label>
        <select id="payMethod"><option>Mobile Money</option><option>Carte bancaire</option><option>PayPal</option><option>Virement</option></select></div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" data-m="cancel">Retour</button>
        <button type="button" class="btn btn-primary" data-m="ok">Payer ${money(p.amount)}</button>
      </div>`);
    body.querySelector('[data-m=cancel]').onclick = closeModal;
    body.querySelector('[data-m=ok]').onclick = () => {
      p.status = 'paid'; p.method = $('payMethod').value; p.date = todayISO();
      save(); renderPayments(); closeModal(); toast('Paiement enregistré ✓');
    };
  });

  /* =====================================================
     INITIALISATION
     ===================================================== */
  renderAll();
  const h = location.hash.replace('#', '');
  if (h && $('panel-' + h)) showPanel(h);
  if (FLASH) toast(FLASH[1], FLASH[0] === 'err');
</script>

</body>
</html>