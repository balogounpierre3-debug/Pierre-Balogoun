<?php
<?php require('header.php');?>

/* =============================================================
   FACTURE.PHP — Facture / Reçu d'une réservation
   =============================================================
   Affiche une facture professionnelle imprimable avec :
   - En-tête Cérémonia + coordonnées légales
   - Informations client et prestataire
   - Détail des prestations
   - Totaux HT / TVA / TTC
   - Mention du paiement (acompte, solde, total)
   - Actions : imprimer, télécharger PDF, envoyer par e-mail
   Récupère l'ID via ?id=... (ex : facture.php?id=42)
   ============================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$factureId = isset($_GET['id']) ? (int)$_GET['id'] : 1;

// Simulation : en production, ces données viendraient de la BDD
$facture = [
    'id'          => $factureId,
    'numero'      => 'FAC-2026-0042',
    'reference'   => 'CER-2026-0042',
    'date_emission' => '15 janvier 2026',
    'date_echeance' => '14 juin 2026',
    'statut'      => 'partiellement_payee', // payee | partiellement_payee | en_attente
    'client' => [
        'nom'     => 'Camille Moreau',
        'email'   => 'camille.moreau@email.fr',
        'tel'     => '06 12 34 56 78',
        'adresse' => '12 rue des Lilas',
        'cp'      => '75011',
        'ville'   => 'Paris',
        'pays'    => 'France',
    ],
    'prestataire' => [
        'nom'    => 'Domaine des Ors',
        'role'   => 'Salle de réception',
        'adresse'=> '45 route des Vignes',
        'cp'     => '33000',
        'ville'  => 'Bordeaux',
        'pays'   => 'France',
        'siret'  => '812 345 678 00012',
        'tva'    => 'FR 81 812345678',
        'email'  => 'contact@domaine-des-ors.fr',
        'tel'    => '+33 5 56 00 00 00',
    ],
    'evenement' => [
        'type'    => 'Mariage',
        'date'    => '14 juin 2026',
        'heure'   => '18:00',
        'invites' => 180,
        'lieu'    => 'Domaine des Ors, Bordeaux',
    ],
    'lignes' => [
        ['label' => 'Location de la salle (journée)', 'detail' => 'Salle principale + salon d\'honneur', 'qte' => 1, 'pu' => 2800, 'tva' => 20],
        ['label' => 'Décoration florale',             'detail' => 'Arches, centres de table, bouquet mariée', 'qte' => 1, 'pu' => 950, 'tva' => 20],
        ['label' => 'Éclairage scénographique',       'detail' => 'Guirlandes, projecteurs, LED', 'qte' => 1, 'pu' => 620, 'tva' => 20],
        ['label' => 'Service de sécurité',            'detail' => '2 agents · 20h-2h', 'qte' => 2, 'pu' => 240, 'tva' => 20],
    ],
    'paiements' => [
        ['date' => '10 janvier 2026', 'label' => 'Acompte (30 %)', 'method' => 'Carte bancaire', 'amount' => 1450],
    ],
];

// Calculs
$totalHT  = 0;
$totalTVA = 0;
foreach ($facture['lignes'] as $l) {
    $ht = $l['qte'] * $l['pu'];
    $totalHT  += $ht;
    $totalTVA += $ht * ($l['tva'] / 100);
}
$totalTTC = $totalHT + $totalTVA;
$totalPaye = array_sum(array_column($facture['paiements'], 'amount'));
$soldeDu  = $totalTTC - $totalPaye;

// Libellé du statut
$statutLabel = [
    'payee'                => ['label' => 'Payée',              'color' => 'success'],
    'partiellement_payee'  => ['label' => 'Partiellement payée','color' => 'warn'],
    'en_attente'           => ['label' => 'En attente',         'color' => 'danger'],
][$facture['statut']] ?? ['label' => 'Inconnu', 'color' => 'warn'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Facture <?= htmlspecialchars($facture['numero']) ?> — Cérémonia</title>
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
    --danger: #B91C1C; --danger-soft: #FEF2F2;
    --font: 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  html, body { background: #F5F5F7; }
  body { font-family: var(--font); color: var(--dark); line-height: 1.6;
         -webkit-font-smoothing: antialiased; overflow-x: hidden; }
  a { color: inherit; text-decoration: none; }
  img { max-width: 100%; display: block; }
  .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes fadeUp { from { opacity:0; transform:translateY(30px);} to { opacity:1; transform:translateY(0);} }
  @keyframes fadeIn { from { opacity:0;} to { opacity:1;} }
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }

  .reveal { opacity: 1; transform: none; }
  body.js .reveal { opacity:0; transform:translateY(30px);
    transition: opacity .8s cubic-bezier(.2,.8,.2,1), transform .8s cubic-bezier(.2,.8,.2,1); }
  body.js .reveal.visible { opacity:1; transform:translateY(0); }

  /* ---------- NAVBAR ---------- */
  .navbar { position: sticky; top: 0; z-index: 100; background: rgba(255,255,255,0.96);
            backdrop-filter: blur(10px); border-bottom: 1px solid var(--border);
            -webkit-print-color-adjust: exact; print-color-adjust: exact; }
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

  /* ---------- BARRE D'ACTIONS ---------- */
  .action-bar {
    background: #fff; border-bottom: 1px solid var(--border);
    padding: 20px 0;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  .action-bar-inner {
    display: flex; align-items: center; justify-content: space-between;
    gap: 20px; flex-wrap: wrap;
  }
  .action-bar .ref {
    display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
  }
  .action-bar .ref .badge {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 16px; border-radius: 999px;
    background: var(--gold); color: var(--dark);
    font-size: 0.78rem; font-weight: 800; letter-spacing: 0.4px;
    box-shadow: var(--gold-shadow);
  }
  .action-bar .ref h2 {
    font-size: 1.1rem; font-weight: 800; color: var(--dark);
    display: flex; align-items: center; gap: 8px;
  }
  .action-bar .ref h2 span { color: var(--gold-deep); }
  .action-bar .actions { display: flex; gap: 10px; flex-wrap: wrap; }
  .action-bar .btn { padding: 10px 20px; font-size: 0.88rem; }

  /* ---------- FACTURE ---------- */
  .invoice-wrap {
    padding: 40px 0 80px;
  }
  .invoice {
    background: #fff; border-radius: 20px;
    box-shadow: var(--shadow-lg);
    max-width: 900px; margin: 0 auto;
    overflow: hidden;
    animation: fadeUp .7s cubic-bezier(.2,.8,.2,1) both;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
    position: relative;
  }

  /* Bandeau doré supérieur */
  .invoice::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 6px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%;
    animation: gradientShift 5s ease infinite;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }

  .invoice-header {
    padding: 40px 48px 30px;
    display: flex; justify-content: space-between; align-items: flex-start;
    gap: 30px; flex-wrap: wrap;
    border-bottom: 2px solid var(--border);
  }
  .invoice-brand {
    display: flex; align-items: center; gap: 16px;
  }
  .invoice-brand .brand-logo {
    width: 60px; height: 60px; border-radius: 16px; flex-shrink: 0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    display: grid; place-items: center;
    color: var(--dark); font-size: 1.8rem; font-weight: 800;
    box-shadow: var(--gold-shadow);
  }
  .invoice-brand .brand-text h1 {
    font-size: 1.4rem; font-weight: 800; color: var(--dark);
    letter-spacing: -0.5px; margin-bottom: 2px;
  }
  .invoice-brand .brand-text h1 span { color: var(--gold-deep); }
  .invoice-brand .brand-text p {
    font-size: 0.82rem; color: var(--gray);
  }

  .invoice-title {
    text-align: right;
  }
  .invoice-title h2 {
    font-size: 1.8rem; font-weight: 800; color: var(--dark);
    letter-spacing: -0.6px; line-height: 1;
    margin-bottom: 10px;
  }
  .invoice-title .invoice-num {
    display: inline-block;
    font-size: 0.85rem; font-weight: 800;
    color: var(--gold-deep);
    background: var(--champagne);
    padding: 4px 12px; border-radius: 999px;
    margin-bottom: 8px;
  }
  .invoice-title .invoice-date {
    font-size: 0.82rem; color: var(--gray);
    line-height: 1.6;
  }
  .invoice-title .invoice-date strong { color: var(--dark); font-weight: 700; }

  /* Statut */
  .invoice-status {
    padding: 20px 48px;
    background: var(--light);
    border-bottom: 1px solid var(--border);
    display: flex; justify-content: space-between; align-items: center;
    gap: 20px; flex-wrap: wrap;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  .status-pill {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 10px 20px; border-radius: 999px;
    font-size: 0.88rem; font-weight: 800; letter-spacing: 0.3px;
  }
  .status-pill .dot {
    width: 10px; height: 10px; border-radius: 50%;
    background: currentColor;
    box-shadow: 0 0 0 3px rgba(255,255,255,0.6);
    animation: pulseGold 2s infinite;
  }
  .status-pill.success { background: var(--success-soft); color: var(--success); }
  .status-pill.warn    { background: var(--warn-soft);    color: var(--warn); }
  .status-pill.danger  { background: var(--danger-soft);  color: var(--danger); }

  .status-summary {
    display: flex; gap: 26px; flex-wrap: wrap;
  }
  .status-summary div { display: flex; flex-direction: column; }
  .status-summary strong { font-size: 1.05rem; font-weight: 800; color: var(--dark); }
  .status-summary span { font-size: 0.72rem; color: var(--gray);
    text-transform: uppercase; letter-spacing: 0.5px; }

  /* Adresses client / prestataire */
  .invoice-parties {
    display: grid; grid-template-columns: 1fr 1fr; gap: 30px;
    padding: 32px 48px;
    border-bottom: 1px solid var(--border);
  }
  .party-block h3 {
    font-size: 0.72rem; font-weight: 800; letter-spacing: 1.4px;
    text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 12px;
    display: flex; align-items: center; gap: 8px;
  }
  .party-block h3::before {
    content: ""; width: 20px; height: 2px; background: var(--gold);
  }
  .party-block .party-name {
    font-size: 1.05rem; font-weight: 800; color: var(--dark);
    margin-bottom: 6px;
  }
  .party-block .party-info {
    font-size: 0.85rem; color: var(--gray); line-height: 1.7;
  }
  .party-block .party-info strong { color: var(--dark); font-weight: 600; }
  .party-block .party-legal {
    margin-top: 10px; padding-top: 10px;
    border-top: 1px dashed var(--border);
    font-size: 0.78rem; color: var(--gray);
  }

  /* Détails événement */
  .event-strip {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 18px;
    padding: 24px 48px;
    background: var(--champagne);
    border-bottom: 1px solid var(--gold-light);
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  .event-strip div { display: flex; flex-direction: column; }
  .event-strip .ev-label {
    font-size: 0.7rem; font-weight: 800; letter-spacing: 1px;
    text-transform: uppercase; color: var(--gold-dark); margin-bottom: 4px;
  }
  .event-strip .ev-value {
    font-size: 0.95rem; font-weight: 800; color: var(--dark);
  }

  /* Tableau des lignes */
  .invoice-table-wrap {
    padding: 32px 48px 0;
  }
  .invoice-table {
    width: 100%; border-collapse: collapse;
    font-size: 0.9rem;
  }
  .invoice-table thead th {
    background: var(--dark);
    color: var(--gold-light);
    font-size: 0.72rem; font-weight: 800;
    letter-spacing: 1px; text-transform: uppercase;
    padding: 14px 14px;
    text-align: left;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  .invoice-table thead th:first-child { border-top-left-radius: 10px; }
  .invoice-table thead th:last-child  { border-top-right-radius: 10px; text-align: right; }
  .invoice-table thead th.num        { text-align: center; width: 60px; }
  .invoice-table thead th.pu,
  .invoice-table thead th.tva,
  .invoice-table thead th.total      { text-align: right; width: 110px; }

  .invoice-table tbody td {
    padding: 16px 14px;
    border-bottom: 1px solid var(--border);
    vertical-align: top;
  }
  .invoice-table tbody tr:last-child td { border-bottom: none; }
  .invoice-table tbody tr:hover td { background: rgba(245,237,216,0.35); }
  .invoice-table td.num   { text-align: center; color: var(--gray); font-weight: 700; }
  .invoice-table td.pu,
  .invoice-table td.tva,
  .invoice-table td.total { text-align: right; font-weight: 700; white-space: nowrap; }
  .invoice-table td.total { color: var(--dark); font-weight: 800; }
  .invoice-table .line-label {
    font-weight: 800; color: var(--dark); display: block; margin-bottom: 2px;
  }
  .invoice-table .line-detail {
    font-size: 0.82rem; color: var(--gray); line-height: 1.5;
  }

  /* Totaux */
  .invoice-totals {
    padding: 24px 48px 32px;
    display: flex; justify-content: flex-end;
  }
  .totals-box {
    width: 100%; max-width: 360px;
  }
  .total-line {
    display: flex; justify-content: space-between; align-items: center;
    padding: 10px 0;
    font-size: 0.92rem;
  }
  .total-line span { color: var(--gray); }
  .total-line strong { font-weight: 700; color: var(--dark); }
  .total-line.divider {
    padding-top: 16px; margin-top: 6px;
    border-top: 1px solid var(--border);
  }
  .total-line.total-ttc {
    padding-top: 16px; margin-top: 8px;
    border-top: 2px solid var(--gold);
  }
  .total-line.total-ttc span {
    font-size: 1.05rem; font-weight: 800; color: var(--dark);
    text-transform: uppercase; letter-spacing: 0.5px;
  }
  .total-line.total-ttc strong {
    font-size: 1.6rem; font-weight: 800; color: var(--gold-deep);
  }
  .total-line.paid strong { color: var(--success); }
  .total-line.due strong  { color: var(--warn); }

  /* Paiements */
  .payments-section {
    padding: 24px 48px 32px;
    border-top: 1px solid var(--border);
    background: var(--light);
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  .payments-section h3 {
    font-size: 0.72rem; font-weight: 800; letter-spacing: 1.4px;
    text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 14px;
    display: flex; align-items: center; gap: 8px;
  }
  .payments-section h3::before {
    content: ""; width: 20px; height: 2px; background: var(--gold);
  }
  .payments-list { display: grid; gap: 8px; }
  .payment-row {
    display: flex; align-items: center; gap: 16px;
    padding: 12px 16px; border-radius: 10px;
    background: #fff; border: 1px solid var(--border);
    font-size: 0.88rem;
  }
  .payment-row .pay-ico {
    width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
    background: var(--success-soft); color: var(--success);
    display: grid; place-items: center; font-size: 0.9rem; font-weight: 800;
  }
  .payment-row .pay-info { flex: 1; min-width: 0; }
  .payment-row .pay-info strong { display: block; font-size: 0.9rem;
    font-weight: 800; color: var(--dark); }
  .payment-row .pay-info span { font-size: 0.78rem; color: var(--gray); }
  .payment-row .pay-amount { font-weight: 800; color: var(--success);
    white-space: nowrap; }

  /* Notes & mentions */
  .invoice-footer {
    padding: 32px 48px 40px;
    border-top: 2px solid var(--border);
  }
  .invoice-footer .mentions {
    font-size: 0.78rem; color: var(--gray); line-height: 1.7;
    text-align: center;
  }
  .invoice-footer .mentions strong { color: var(--dark); font-weight: 700; }
  .invoice-footer .legal-links {
    display: flex; justify-content: center; gap: 18px; flex-wrap: wrap;
    margin-top: 12px; padding-top: 12px;
    border-top: 1px dashed var(--border);
    font-size: 0.75rem;
  }
  .invoice-footer .legal-links a {
    color: var(--gold-dark); font-weight: 600;
    transition: color .2s ease;
  }
  .invoice-footer .legal-links a:hover { color: var(--gold-deep); }

  /* Signature / cachet */
  .signature-area {
    display: flex; justify-content: space-between; align-items: flex-end;
    gap: 30px; margin-top: 26px; padding-top: 22px;
    border-top: 1px dashed var(--border);
  }
  .signature-block {
    flex: 1; text-align: center;
  }
  .signature-block .sig-label {
    font-size: 0.72rem; font-weight: 800; letter-spacing: 1px;
    text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 40px;
  }
  .signature-block .sig-line {
    border-top: 1px solid var(--border);
    padding-top: 6px;
    font-size: 0.72rem; color: var(--gray);
  }

  /* ---------- TOAST ---------- */
  .toast {
    position: fixed; bottom: 24px; right: 24px; z-index: 999;
    background: var(--dark); color: #fff; padding: 14px 20px;
    border-radius: 12px; box-shadow: var(--shadow-lg);
    display: flex; align-items: center; gap: 12px;
    font-size: 0.9rem; font-weight: 600;
    transform: translateY(140%); opacity: 0;
    transition: transform .45s cubic-bezier(.2,.8,.2,1), opacity .45s ease;
    border-left: 4px solid var(--gold); max-width: 340px;
  }
  .toast.show { transform: translateY(0); opacity: 1; }
  .toast .toast-ico {
    width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
    background: var(--gold); color: var(--dark);
    display: grid; place-items: center; font-size: 0.85rem; font-weight: 800;
  }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .invoice-header { flex-direction: column; align-items: flex-start; }
    .invoice-title { text-align: left; }
    .invoice-parties { grid-template-columns: 1fr; gap: 22px; }
    .signature-area { flex-direction: column; gap: 20px; }
  }
  @media (max-width: 700px) {
    .invoice-header,
    .invoice-parties,
    .event-strip,
    .invoice-table-wrap,
    .invoice-totals,
    .payments-section,
    .invoice-footer { padding-left: 22px; padding-right: 22px; }
    .invoice-table thead th { font-size: 0.65rem; padding: 10px 8px; }
    .invoice-table thead th.num,
    .invoice-table thead th.pu,
    .invoice-table thead th.tva { display: none; }
    .invoice-table tbody td { padding: 12px 8px; }
    .invoice-table td.num,
    .invoice-table td.pu,
    .invoice-table td.tva { display: none; }
    .invoice-table td.total { font-size: 0.9rem; }
    .action-bar-inner { flex-direction: column; align-items: stretch; }
    .action-bar .actions { justify-content: stretch; }
    .action-bar .btn { flex: 1; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .invoice { border-radius: 14px; }
    .invoice-brand .brand-logo { width: 50px; height: 50px; font-size: 1.5rem; }
    .invoice-title h2 { font-size: 1.5rem; }
  }

  /* ---------- IMPRESSION ---------- */
  @media print {
    html, body { background: #fff; }
    .navbar,
    .action-bar,
    .toast { display: none !important; }
    .invoice-wrap { padding: 0; }
    .invoice {
      box-shadow: none; border-radius: 0;
      max-width: 100%;
    }
    .invoice::before { display: none; }
    .invoice-table tbody tr:hover td { background: transparent; }
    .status-pill .dot { animation: none; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    body.js .reveal { opacity: 1; transform: none; }
  }
</style>
</head>
<body>

<!-- ================= NAVBAR ================= -->
<header class="navbar">
  <div class="container nav-inner">
    <a href="index.php" class="logo">Céré<span>monia</span></a>
    <ul class="nav-links">
      <li><a href="comment.php">Comment ça marche</a></li>
      <li><a href="cuisine.php">Cuisine</a></li>
      <li><a href="salle.php">Espace de réservation</a></li>
      <li><a href="detail.php">Détails</a></li>
    </ul>
    <div class="nav-actions">
      <a href="profil.php" class="btn btn-ghost">Mon profil</a>
      <a href="message.php" class="btn btn-ghost">💬 Messages</a>
    </div>
  </div>
</header>

<!-- ================= BARRE D'ACTIONS ================= -->
<div class="action-bar">
  <div class="container action-bar-inner">
    <div class="ref">
      <span class="badge">📄 Facture</span>
      <h2>N° <span><?= htmlspecialchars($facture['numero']) ?></span></h2>
    </div>
    <div class="actions">
      <button type="button" class="btn btn-outline" onclick="window.print()">🖨️ Imprimer</button>
      <button type="button" class="btn btn-outline" onclick="downloadPDF()">📥 Télécharger PDF</button>
      <button type="button" class="btn btn-primary" onclick="showToast('Facture envoyée à <?= htmlspecialchars($facture['client']['email']) ?>')">✉️ Envoyer par e-mail</button>
    </div>
  </div>
</div>

<!-- ================= FACTURE ================= -->
<div class="invoice-wrap">
  <div class="container">
    <div class="invoice" id="invoice">

      <!-- En-tête -->
      <div class="invoice-header">
        <div class="invoice-brand">
          <div class="brand-logo">C</div>
          <div class="brand-text">
            <h1>Céré<span>monia</span></h1>
            <p>Plateforme d'organisation d'événements</p>
          </div>
        </div>
        <div class="invoice-title">
          <h2>FACTURE</h2>
          <span class="invoice-num">N° <?= htmlspecialchars($facture['numero']) ?></span>
          <div class="invoice-date">
            <strong>Date d'émission :</strong> <?= htmlspecialchars($facture['date_emission']) ?><br>
            <strong>Date d'échéance :</strong> <?= htmlspecialchars($facture['date_echeance']) ?>
          </div>
        </div>
      </div>

      <!-- Statut -->
      <div class="invoice-status">
        <span class="status-pill <?= htmlspecialchars($statutLabel['color']) ?>">
          <span class="dot"></span> <?= htmlspecialchars($statutLabel['label']) ?>
        </span>
        <div class="status-summary">
          <div>
            <strong><?= number_format($totalTTC, 2, ',', ' ') ?> €</strong>
            <span>Total TTC</span>
          </div>
          <div>
            <strong style="color:var(--success)"><?= number_format($totalPaye, 2, ',', ' ') ?> €</strong>
            <span>Payé</span>
          </div>
          <div>
            <strong style="color:var(--warn)"><?= number_format($soldeDu, 2, ',', ' ') ?> €</strong>
            <span>Solde dû</span>
          </div>
        </div>
      </div>

      <!-- Adresses client / prestataire -->
      <div class="invoice-parties">
        <div class="party-block">
          <h3>Émis par</h3>
          <div class="party-name">Cérémonia SAS</div>
          <div class="party-info">
            48 avenue des Champs-Élysées<br>
            75008 Paris, France<br>
            <strong>SIRET :</strong> 901 234 567 00018<br>
            <strong>TVA :</strong> FR 42 901234567<br>
            <strong>E-mail :</strong> contact@ceremonia.fr
          </div>
        </div>
        <div class="party-block">
          <h3>Facturé à</h3>
          <div class="party-name"><?= htmlspecialchars($facture['client']['nom']) ?></div>
          <div class="party-info">
            <?= htmlspecialchars($facture['client']['adresse']) ?><br>
            <?= htmlspecialchars($facture['client']['cp']) ?> <?= htmlspecialchars($facture['client']['ville']) ?><br>
            <?= htmlspecialchars($facture['client']['pays']) ?><br>
            <strong>E-mail :</strong> <?= htmlspecialchars($facture['client']['email']) ?><br>
            <strong>Tél :</strong> <?= htmlspecialchars($facture['client']['tel']) ?>
          </div>
        </div>
      </div>

      <!-- Détails événement -->
      <div class="event-strip">
        <div>
          <span class="ev-label">Type d'événement</span>
          <span class="ev-value"><?= htmlspecialchars($facture['evenement']['type']) ?></span>
        </div>
        <div>
          <span class="ev-label">Date</span>
          <span class="ev-value"><?= htmlspecialchars($facture['evenement']['date']) ?></span>
        </div>
        <div>
          <span class="ev-label">Heure</span>
          <span class="ev-value"><?= htmlspecialchars($facture['evenement']['heure']) ?></span>
        </div>
        <div>
          <span class="ev-label">Invités</span>
          <span class="ev-value"><?= (int)$facture['evenement']['invites'] ?> personnes</span>
        </div>
        <div>
          <span class="ev-label">Lieu</span>
          <span class="ev-value"><?= htmlspecialchars($facture['evenement']['lieu']) ?></span>
        </div>
      </div>

      <!-- Tableau des lignes -->
      <div class="invoice-table-wrap">
        <table class="invoice-table">
          <thead>
            <tr>
              <th class="num">Qté</th>
              <th>Description</th>
              <th class="pu">P.U. HT</th>
              <th class="tva">TVA</th>
              <th class="total">Total HT</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($facture['lignes'] as $ligne): ?>
              <tr>
                <td class="num"><?= (int)$ligne['qte'] ?></td>
                <td>
                  <span class="line-label"><?= htmlspecialchars($ligne['label']) ?></span>
                  <span class="line-detail"><?= htmlspecialchars($ligne['detail']) ?></span>
                </td>
                <td class="pu"><?= number_format($ligne['pu'], 2, ',', ' ') ?> €</td>
                <td class="tva"><?= number_format($ligne['tva'], 0) ?> %</td>
                <td class="total"><?= number_format($ligne['qte'] * $ligne['pu'], 2, ',', ' ') ?> €</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Totaux -->
      <div class="invoice-totals">
        <div class="totals-box">
          <div class="total-line">
            <span>Sous-total HT</span>
            <strong><?= number_format($totalHT, 2, ',', ' ') ?> €</strong>
          </div>
          <div class="total-line">
            <span>TVA (20 %)</span>
            <strong><?= number_format($totalTVA, 2, ',', ' ') ?> €</strong>
          </div>
          <div class="total-line total-ttc">
            <span>Total TTC</span>
            <strong><?= number_format($totalTTC, 2, ',', ' ') ?> €</strong>
          </div>
          <div class="total-line paid divider">
            <span>Montant déjà réglé</span>
            <strong>− <?= number_format($totalPaye, 2, ',', ' ') ?> €</strong>
          </div>
          <div class="total-line due">
            <span>Solde restant dû</span>
            <strong><?= number_format($soldeDu, 2, ',', ' ') ?> €</strong>
          </div>
        </div>
      </div>

      <!-- Paiements enregistrés -->
      <?php if (!empty($facture['paiements'])): ?>
        <div class="payments-section">
          <h3>Paiements enregistrés</h3>
          <div class="payments-list">
            <?php foreach ($facture['paiements'] as $p): ?>
              <div class="payment-row">
                <span class="pay-ico">✓</span>
                <div class="pay-info">
                  <strong><?= htmlspecialchars($p['label']) ?></strong>
                  <span><?= htmlspecialchars($p['date']) ?> · <?= htmlspecialchars($p['method']) ?></span>
                </div>
                <span class="pay-amount"><?= number_format($p['amount'], 2, ',', ' ') ?> €</span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Signatures -->
      <div class="invoice-footer">
        <div class="signature-area">
          <div class="signature-block">
            <div class="sig-label">Signature du client</div>
            <div class="sig-line">Nom et date</div>
          </div>
          <div class="signature-block">
            <div class="sig-label">Pour Cérémonia</div>
            <div class="sig-line">Cachet et signature</div>
          </div>
        </div>

        <div class="mentions" style="margin-top:26px;">
          <strong>Mentions légales.</strong>
          Facture émise par Cérémonia SAS, société par actions simplifiée au capital de 10 000 €,
          immatriculée au RCS de Paris sous le numéro 901 234 567.<br>
          Siège social : 48 avenue des Champs-Élysées, 75008 Paris.<br>
          TVA intracommunautaire : FR 42 901234567. SIRET : 901 234 567 00018.<br>
          En cas de retard de paiement, des pénalités de retard au taux légal en vigueur seront applicables.
        </div>

        <div class="legal-links">
          <a href="cgu.php">CGU</a>
          <a href="confidentialite.php">Confidentialité</a>
          <a href="cgu.php#cgv">CGV</a>
          <a href="contact.php">Contact</a>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ================= TOAST ================= -->
<div class="toast" id="toast" role="status" aria-live="polite">
  <span class="toast-ico">✓</span>
  <span id="toastMsg">Enregistré !</span>
</div>

<!-- ================= FOOTER ================= -->
<footer style="background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem;
    border-top: 3px solid var(--gold); -webkit-print-color-adjust: exact; print-color-adjust: exact;">
  <div class="container">
    <div style="display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px;">
      <div>
        <div style="font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px;">Cérémonia</div>
        <p>La plateforme qui réunit lieux, traiteurs, DJ et décorateurs pour tous vos événements.</p>
      </div>
      <div>
        <h4 style="color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700;">Découvrir</h4>
        <ul style="list-style:none;">
          <li style="margin-bottom:10px;"><a href="salle.php">Lieux</a></li>
          <li style="margin-bottom:10px;"><a href="cuisine.php">Traiteurs</a></li>
          <li style="margin-bottom:10px;"><a href="detail.php?talent=dj">DJ</a></li>
          <li style="margin-bottom:10px;"><a href="detail.php?talent=decorateur">Décorateurs</a></li>
        </ul>
      </div>
      <div>
        <h4 style="color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700;">Pour les pros</h4>
        <ul style="list-style:none;">
          <li style="margin-bottom:10px;"><a href="#">Devenir partenaire</a></li>
          <li style="margin-bottom:10px;"><a href="#">Espace lieu</a></li>
          <li style="margin-bottom:10px;"><a href="#">Espace traiteur</a></li>
          <li style="margin-bottom:10px;"><a href="#">Espace DJ</a></li>
        </ul>
      </div>
      <div>
        <h4 style="color: var(--gold-light); font-size:0.95rem; margin-bottom:16px; font-weight:700;">Aide</h4>
        <ul style="list-style:none;">
          <li style="margin-bottom:10px;"><a href="centre-aide.php">Centre d'aide</a></li>
          <li style="margin-bottom:10px;"><a href="contact.php">Nous contacter</a></li>
          <li style="margin-bottom:10px;"><a href="cgu.php">CGU</a></li>
          <li style="margin-bottom:10px;"><a href="confidentialite.php">Confidentialité</a></li>
          <li style="margin-bottom:10px;"><a href="faq.php">FAQ</a></li>
        </ul>
      </div>
    </div>
    <div style="border-top:1px solid #4A3A63; padding-top:24px;
        display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem;">
      <span>© 2026 Cérémonia. Tous droits réservés.</span>
      <span>Fait avec ♥ pour vos plus beaux événements.</span>
    </div>
  </div>
</footer>

<!-- ================= JS ================= -->
<script>
  document.body.classList.add('js');

  // Reveal
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

  // Toast
  let toastTimer = null;
  function showToast(message) {
    const toast = document.getElementById('toast');
    const msg = document.getElementById('toastMsg');
    if (!toast || !msg) return;
    msg.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  }
  window.showToast = showToast;

  // Téléchargement PDF simulé
  function downloadPDF() {
    showToast('Préparation du PDF en cours…');

    // Simulation d'un téléchargement
    setTimeout(() => {
      showToast('Facture <?= htmlspecialchars($facture['numero']) ?>.pdf téléchargée.');
      // En production, on pourrait générer un vrai PDF via :
      // - une bibliothèque JS (jsPDF, html2pdf.js)
      // - ou une route backend (facture-pdf.php?id=...)
      //
      // Exemple avec html2pdf.js :
      // html2pdf().from(document.getElementById('invoice')).save('facture.pdf');
    }, 1200);
  }
  window.downloadPDF = downloadPDF;

  // Raccourci clavier : Ctrl/Cmd + P pour imprimer
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
      // On laisse le navigateur gérer l'impression native
    }
  });
</script>

</body>
</html>