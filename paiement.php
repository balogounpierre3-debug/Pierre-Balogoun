<?php
/* =============================================================
   PAIEMENT.PHP — Paiement sécurisé d'une réservation
   =============================================================
   Affiche un récapitulatif de la réservation à payer, un
   formulaire de carte bancaire simulé, plusieurs moyens de
   paiement, et une confirmation animée après validation.
   Récupère l'ID via ?reservation=... (ex : paiement.php?reservation=42)
   ============================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$reservationId = isset($_GET['reservation']) ? (int)$_GET['reservation'] : 1;

// Simulation : en production, ces données viendraient de la BDD
$reservation = [
    'id'         => $reservationId,
    'reference'  => 'CER-2026-0042',
    'type'       => 'Mariage',
    'date'       => '14 juin 2026',
    'prestataire'=> [
        'nom'    => 'Domaine des Ors',
        'role'   => 'Salle de réception · Bordeaux',
        'avatar' => 'D',
        'image'  => 'https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=400&q=80',
    ],
    'sous_total' => 4850,
    'acompte'    => 1450,   // déjà versé
    'solde'      => 3400,   // reste à payer
];

// Types de paiement disponibles
$paymentTypes = [
    [
        'id'    => 'solde',
        'label' => 'Payer le solde',
        'desc'  => 'Régler la totalité du montant restant (3400 €).',
        'amount'=> 3400,
        'icon'  => '💰',
    ],
    [
        'id'    => 'acompte2',
        'label' => 'Payer un acompte',
        'desc'  => 'Verser un deuxième acompte de 30 % (1020 €).',
        'amount'=> 1020,
        'icon'  => '📅',
    ],
    [
        'id'    => 'libre',
        'label' => 'Montant libre',
        'desc'  => 'Choisir librement le montant à régler.',
        'amount'=> 0,
        'icon'  => '✏️',
    ],
];

$moyens = [
    ['id' => 'cb',      'label' => 'Carte bancaire',       'icon' => '💳', 'desc' => 'Visa, Mastercard, Amex'],
    ['id' => 'paypal',  'label' => 'PayPal',                'icon' => '🅿️', 'desc' => 'Paiement rapide et sécurisé'],
    ['id' => 'virement','label' => 'Virement bancaire',     'icon' => '🏦', 'desc' => 'IBAN communiqué par e-mail'],
    ['id' => 'apple',   'label' => 'Apple Pay',             'icon' => '',  'desc' => 'Paiement en un clic'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paiement — Cérémonia</title>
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
  @keyframes shine { 0%{left:-75%;} 100%{left:125%;} }
  @keyframes pulseGold { 0%,100%{box-shadow:0 0 0 0 rgba(201,162,39,0.45);} 50%{box-shadow:0 0 0 12px rgba(201,162,39,0);} }
  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }
  @keyframes drawCheck {
    0%   { stroke-dashoffset: 60; }
    100% { stroke-dashoffset: 0; }
  }
  @keyframes circleScale {
    0%   { transform: scale(0); opacity: 0; }
    60%  { transform: scale(1.15); opacity: 1; }
    100% { transform: scale(1); opacity: 1; }
  }
  @keyframes spinnerRotate {
    to { transform: rotate(360deg); }
  }
  @keyframes slideDown {
    from { opacity: 0; max-height: 0; }
    to   { opacity: 1; max-height: 400px; }
  }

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
  .btn-primary:disabled { opacity: .55; cursor: not-allowed; transform: none;
    box-shadow: none; }

  /* ---------- HERO PAIEMENT ---------- */
  .pay-hero {
    position: relative; padding: 56px 0 90px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.62) 45%, rgba(201,162,39,0.5)),
      url('https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color: #fff; overflow: hidden;
  }
  .pay-hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .breadcrumb {
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    font-size: 0.85rem; opacity: 0.85; margin-bottom: 18px;
    position: relative; z-index: 2;
  }
  .breadcrumb a { transition: color .2s ease; }
  .breadcrumb a:hover { color: var(--gold-light); }
  .breadcrumb span.sep { opacity: 0.5; }
  .breadcrumb span.current { color: var(--gold-light); font-weight: 700; }

  .pay-hero-inner { position: relative; z-index: 2;
    display: flex; align-items: center; gap: 30px; flex-wrap: wrap; }
  .pay-hero-icon {
    width: 80px; height: 80px; border-radius: 20px; flex-shrink: 0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    display: grid; place-items: center; font-size: 2.2rem;
    box-shadow: var(--gold-shadow);
    animation: popIn .7s cubic-bezier(.2,.8,.2,1) both;
  }
  .pay-hero-text { flex: 1; min-width: 260px; animation: fadeUp .8s .15s both; }
  .pay-hero-text h1 {
    font-size: clamp(1.7rem, 3.6vw, 2.3rem); font-weight: 800;
    letter-spacing: -0.6px; line-height: 1.15; margin-bottom: 8px;
  }
  .pay-hero-text h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .pay-hero-text h1 em::after { content:""; position:absolute; left:0; bottom:4px; width:100%; height:8px;
    background: rgba(201,162,39,0.25); z-index:-1; border-radius: 4px; }
  .pay-hero-text p { opacity: 0.95; font-size: 1rem; max-width: 560px; }

  /* ---------- TRUST BADGES ---------- */
  .trust-row {
    display: flex; flex-wrap: wrap; gap: 22px;
    margin-top: 26px; position: relative; z-index: 2;
    animation: fadeUp .8s .3s both;
  }
  .trust-badge {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 10px 16px; border-radius: 999px;
    background: rgba(255,255,255,0.10); border: 1px solid rgba(232,212,139,0.38);
    backdrop-filter: blur(10px); font-size: 0.85rem; font-weight: 700;
  }
  .trust-badge .ico {
    width: 26px; height: 26px; border-radius: 50%; flex-shrink: 0;
    background: var(--gold); color: var(--dark);
    display: grid; place-items: center; font-size: 0.85rem;
  }

  section { padding: 40px 0 80px; }

  /* ---------- LAYOUT ---------- */
  .pay-layout {
    display: grid; grid-template-columns: 1fr 360px; gap: 32px;
    margin-top: -60px; position: relative; z-index: 5;
  }

  /* ---------- CARTE ---------- */
  .card {
    background: #fff; border: 1px solid var(--border); border-radius: var(--radius);
    padding: 28px 26px; box-shadow: var(--shadow); margin-bottom: 22px;
  }
  .card:first-child { animation: fadeUp .7s .1s both; }
  .card:nth-child(2) { animation: fadeUp .7s .2s both; }
  .card:nth-child(3) { animation: fadeUp .7s .3s both; }

  .card-title {
    display: flex; align-items: center; gap: 12px; margin-bottom: 18px;
  }
  .card-title .card-ico {
    width: 40px; height: 40px; border-radius: 12px;
    background: var(--champagne); display: grid; place-items: center;
    font-size: 1.15rem; color: var(--gold-deep); flex-shrink: 0;
  }
  .card-title h3 { font-size: 1.05rem; font-weight: 800; color: var(--dark); }
  .card-title .step-num {
    margin-left: auto; font-size: 0.72rem; font-weight: 800;
    background: var(--light); color: var(--gold-deep);
    padding: 4px 12px; border-radius: 999px;
    border: 1px solid var(--border);
  }

  /* ---------- TYPES DE PAIEMENT ---------- */
  .pay-types { display: grid; gap: 12px; }
  .pay-type {
    display: flex; align-items: center; gap: 16px;
    padding: 16px 18px; border: 1px solid var(--border); border-radius: 14px;
    background: #fff; cursor: pointer; position: relative;
    transition: all .3s cubic-bezier(.2,.8,.2,1);
  }
  .pay-type:hover { border-color: var(--gold); box-shadow: var(--shadow); transform: translateY(-2px); }
  .pay-type input { position: absolute; opacity: 0; pointer-events: none; }
  .pay-type .pt-radio {
    width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0;
    border: 2px solid var(--border); background: #fff;
    display: grid; place-items: center; position: relative;
    transition: all .25s ease;
  }
  .pay-type .pt-radio::after {
    content: ""; width: 10px; height: 10px; border-radius: 50%;
    background: var(--gold); transform: scale(0); transition: transform .25s ease;
  }
  .pay-type input:checked ~ .pt-radio { border-color: var(--gold); }
  .pay-type input:checked ~ .pt-radio::after { transform: scale(1); }
  .pay-type.is-selected { border-color: var(--gold); background: linear-gradient(135deg, #fff, #FFFDF7); box-shadow: 0 6px 18px rgba(201,162,39,0.14); }
  .pay-type .pt-ico {
    width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
    background: var(--champagne); color: var(--gold-deep);
    display: grid; place-items: center; font-size: 1.2rem;
  }
  .pay-type .pt-body { flex: 1; min-width: 0; }
  .pay-type .pt-body strong { display: block; font-size: 1rem; font-weight: 800; color: var(--dark); }
  .pay-type .pt-body span { font-size: 0.85rem; color: var(--gray); }
  .pay-type .pt-amount {
    font-size: 1.1rem; font-weight: 800; color: var(--gold-deep); white-space: nowrap;
  }

  /* Montant libre */
  .free-amount { display: none; margin-top: 12px; animation: fadeIn .3s ease both; }
  .free-amount.show { display: block; }
  .free-amount label {
    font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.6px; color: var(--gold-dark); display: block; margin-bottom: 6px;
  }
  .free-input-wrap { position: relative; }
  .free-input-wrap input {
    width: 100%; padding: 14px 50px 14px 16px; border-radius: 12px;
    border: 1px solid var(--border); background: var(--light);
    font-size: 1rem; font-weight: 700; color: var(--dark);
    outline: none; font-family: inherit; transition: all .25s ease;
  }
  .free-input-wrap input:focus { border-color: var(--gold); background: #fff;
    box-shadow: 0 0 0 3px rgba(201,162,39,0.15); }
  .free-input-wrap .currency {
    position: absolute; right: 16px; top: 50%; transform: translateY(-50%);
    font-weight: 800; color: var(--gold-deep); pointer-events: none;
  }

  /* ---------- MOYENS DE PAIEMENT ---------- */
  .pay-methods { display: grid; gap: 12px; }
  .pay-method {
    display: flex; align-items: center; gap: 16px;
    padding: 16px 18px; border: 1px solid var(--border); border-radius: 14px;
    background: #fff; cursor: pointer; position: relative;
    transition: all .3s cubic-bezier(.2,.8,.2,1);
  }
  .pay-method:hover { border-color: var(--gold); box-shadow: var(--shadow); transform: translateY(-2px); }
  .pay-method input { position: absolute; opacity: 0; pointer-events: none; }
  .pay-method .pm-radio {
    width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0;
    border: 2px solid var(--border); background: #fff;
    display: grid; place-items: center; transition: all .25s ease;
  }
  .pay-method .pm-radio::after {
    content: ""; width: 10px; height: 10px; border-radius: 50%;
    background: var(--gold); transform: scale(0); transition: transform .25s ease;
  }
  .pay-method input:checked ~ .pm-radio { border-color: var(--gold); }
  .pay-method input:checked ~ .pm-radio::after { transform: scale(1); }
  .pay-method.is-selected { border-color: var(--gold); background: linear-gradient(135deg, #fff, #FFFDF7); box-shadow: 0 6px 18px rgba(201,162,39,0.14); }
  .pay-method .pm-ico {
    width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
    background: var(--champagne); color: var(--gold-deep);
    display: grid; place-items: center; font-size: 1.2rem;
  }
  .pay-method .pm-body { flex: 1; min-width: 0; }
  .pay-method .pm-body strong { display: block; font-size: 0.98rem; font-weight: 800; color: var(--dark); }
  .pay-method .pm-body span { font-size: 0.82rem; color: var(--gray); }

  /* ---------- FORMULAIRE CARTE ---------- */
  .card-form {
    display: none; margin-top: 20px; padding-top: 22px;
    border-top: 1px dashed var(--border);
    animation: slideDown .4s ease both;
  }
  .card-form.show { display: block; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-field { display: flex; flex-direction: column; gap: 6px; }
  .form-field.full { grid-column: 1 / -1; }
  .form-field label {
    font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.6px; color: var(--gold-dark);
  }
  .form-field input, .form-field select {
    padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border);
    font-family: inherit; font-size: 0.95rem; color: var(--dark);
    background: var(--light); outline: none;
    transition: all .25s ease;
  }
  .form-field input:focus, .form-field select:focus {
    border-color: var(--gold); background: #fff;
    box-shadow: 0 0 0 3px rgba(201,162,39,0.15);
  }
  .form-field .hint { font-size: 0.75rem; color: var(--gray); }
  .form-field input.valid { border-color: #10B981; background: #F0FDF4; }
  .form-field input.invalid { border-color: var(--danger-border); background: var(--danger-soft); }

  .card-number-wrap { position: relative; }
  .card-number-wrap input { width: 100%; padding-right: 70px; letter-spacing: 1px; }
  .card-brand {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    font-size: 1.4rem; pointer-events: none;
  }

  /* ---------- SIDEBAR ---------- */
  .pay-sidebar { position: sticky; top: 96px; height: fit-content; }
  .summary-card {
    background: linear-gradient(135deg, #fff 0%, #FFFDF7 60%, var(--champagne) 140%);
    border: 1px solid var(--border); border-radius: 20px;
    padding: 26px 24px; box-shadow: var(--shadow-lg);
    animation: fadeUp .7s .25s both; position: relative; overflow: hidden;
  }
  .summary-card::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%;
    animation: gradientShift 5s ease infinite;
  }
  .summary-card h3 {
    font-size: 1.05rem; font-weight: 800; color: var(--dark);
    margin-bottom: 18px; padding-bottom: 14px;
    border-bottom: 1px dashed var(--border);
    display: flex; align-items: center; gap: 8px;
  }

  .summary-provider {
    display: flex; align-items: center; gap: 12px;
    padding: 12px; border-radius: 12px; background: #fff;
    border: 1px solid var(--border); margin-bottom: 16px;
  }
  .summary-provider img {
    width: 52px; height: 52px; border-radius: 10px; object-fit: cover;
  }
  .summary-provider .sp-info strong { display: block; font-size: 0.92rem;
    font-weight: 800; color: var(--dark); }
  .summary-provider .sp-info span { font-size: 0.78rem; color: var(--gray); }

  .summary-line {
    display: flex; justify-content: space-between; align-items: center;
    padding: 8px 0; font-size: 0.9rem;
  }
  .summary-line span { color: var(--gray); }
  .summary-line strong { font-weight: 700; color: var(--dark); }
  .summary-line.paid strong { color: var(--success); }
  .summary-line.due strong { color: var(--warn); }
  .summary-line.total {
    padding-top: 16px; margin-top: 12px;
    border-top: 1px solid var(--border);
  }
  .summary-line.total span { font-size: 1rem; font-weight: 700; color: var(--dark); }
  .summary-line.total strong { font-size: 1.6rem; font-weight: 800; color: var(--gold-deep); }

  .summary-actions {
    display: grid; gap: 10px; margin-top: 20px;
    padding-top: 20px; border-top: 1px dashed var(--border);
  }
  .summary-actions .btn { width: 100%; }
  .summary-actions .btn-primary { padding: 16px 24px; font-size: 1rem; }

  .secure-note {
    display: flex; align-items: flex-start; gap: 10px;
    margin-top: 16px; padding: 12px 14px; border-radius: 12px;
    background: var(--success-soft); color: var(--success);
    font-size: 0.82rem; font-weight: 600; line-height: 1.5;
  }
  .secure-note .ico { font-size: 1.05rem; flex-shrink: 0; }

  .logos-row {
    display: flex; justify-content: center; gap: 14px; flex-wrap: wrap;
    margin-top: 18px; opacity: 0.7;
  }
  .logos-row span { font-size: 0.72rem; font-weight: 800; color: var(--gray);
    letter-spacing: 0.4px; }

  /* ---------- MODAL DE CONFIRMATION ---------- */
  .modal-overlay {
    position: fixed; inset: 0; z-index: 900;
    background: rgba(42,27,61,0.6); backdrop-filter: blur(6px);
    display: none; align-items: center; justify-content: center;
    padding: 24px;
  }
  .modal-overlay.show { display: flex; animation: fadeIn .25s ease both; }
  .modal {
    background: #fff; border-radius: 26px; max-width: 440px; width: 100%;
    padding: 44px 36px 36px; text-align: center;
    box-shadow: 0 30px 60px rgba(0,0,0,0.3);
    animation: popIn .5s cubic-bezier(.2,.8,.2,1) both; position: relative;
  }
  .modal::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px;
    border-top-left-radius: 26px; border-top-right-radius: 26px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%;
    animation: gradientShift 5s ease infinite;
  }
  .check-circle {
    width: 96px; height: 96px; margin: 0 auto 24px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    display: grid; place-items: center;
    box-shadow: 0 14px 32px rgba(201,162,39,0.40);
    animation: circleScale .6s cubic-bezier(.2,.8,.2,1) both;
    position: relative;
  }
  .check-circle::after {
    content: ""; position: absolute; inset: -10px;
    border-radius: 50%; border: 2px solid rgba(201,162,39,0.35);
    animation: pulseGold 2.5s infinite;
  }
  .check-circle svg { width: 46px; height: 46px; }
  .check-circle svg path {
    fill: none; stroke: var(--dark); stroke-width: 6;
    stroke-linecap: round; stroke-linejoin: round;
    stroke-dasharray: 60; stroke-dashoffset: 60;
    animation: drawCheck .7s .35s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .modal h2 { font-size: 1.5rem; font-weight: 800; color: var(--dark); margin-bottom: 10px; }
  .modal p { color: var(--gray); font-size: 0.95rem; margin-bottom: 8px; }
  .modal .modal-ref {
    display: inline-block; padding: 6px 16px; border-radius: 999px;
    background: var(--champagne); color: var(--gold-deep);
    font-size: 0.82rem; font-weight: 800; letter-spacing: 0.4px;
    margin: 8px 0 22px;
  }
  .modal-actions { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }
  .modal-actions .btn { min-width: 140px; }

  /* ---------- SPINNER ---------- */
  .spinner {
    display: none; width: 18px; height: 18px;
    border: 2px solid rgba(42,27,61,0.25);
    border-top-color: var(--dark);
    border-radius: 50%;
    animation: spinnerRotate .7s linear infinite;
    vertical-align: middle; margin-right: 8px;
  }
  .btn-primary.loading .spinner { display: inline-block; }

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

  /* ---------- FOOTER ---------- */
  footer { background: var(--dark); color: #B8AECB; padding: 56px 0 24px; font-size: 0.9rem;
    border-top: 3px solid var(--gold); }
  .footer-grid { display:grid; grid-template-columns: 2fr repeat(3, 1fr); gap:40px; margin-bottom:40px; }
  footer h4 { color: var(--gold-light); font-size:0.95rem; margin-bottom:16px;
    font-weight:700; letter-spacing:0.3px; }
  footer ul { list-style:none; }
  footer li { margin-bottom:10px; }
  footer a { transition: color .2s, padding-left .2s; }
  footer a:hover { color: var(--gold); padding-left: 4px; }
  .footer-logo { font-size:1.4rem; font-weight:800; color: var(--gold); margin-bottom:14px; }
  .footer-bottom { border-top:1px solid #4A3A63; padding-top:24px;
    display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:0.85rem; }

  /* ---------- RESPONSIVE ---------- */
  @media (max-width: 980px) {
    .nav-links { display: none; }
    .pay-layout { grid-template-columns: 1fr; margin-top: -40px; }
    .pay-sidebar { position: static; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    .pay-hero { padding: 46px 0 70px; }
    .pay-hero-inner { flex-direction: column; align-items: flex-start; }
    .card { padding: 22px 18px; }
    .form-grid { grid-template-columns: 1fr; }
    .pay-type, .pay-method { flex-wrap: wrap; }
    .pay-type .pt-amount { margin-left: 38px; }
    .modal { padding: 36px 24px 28px; }
  }
  @media (max-width: 600px) {
    .nav-actions .btn-ghost { display: none; }
    .footer-grid { grid-template-columns: 1fr; }
    .trust-row { gap: 12px; }
    .trust-badge { font-size: 0.78rem; padding: 8px 12px; }
    .check-circle { width: 80px; height: 80px; }
    .check-circle svg { width: 38px; height: 38px; }
    .modal-actions { flex-direction: column; }
    .modal-actions .btn { width: 100%; }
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

<!-- ================= HERO PAIEMENT ================= -->
<section class="pay-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="Fil d'Ariane">
      <a href="index.php">Accueil</a>
      <span class="sep">/</span>
      <a href="profil.php">Mon profil</a>
      <span class="sep">/</span>
      <a href="reservation.php?id=<?= (int)$reservation['id'] ?>">Réservation</a>
      <span class="sep">/</span>
      <span class="current">Paiement</span>
    </nav>

    <div class="pay-hero-inner">
      <div class="pay-hero-icon">💳</div>
      <div class="pay-hero-text">
        <h1>Paiement <em>sécurisé</em></h1>
        <p>Réglez le solde ou un acompte de votre réservation en toute confiance. Toutes les transactions sont cryptées et protégées.</p>
      </div>
    </div>

    <div class="trust-row">
      <span class="trust-badge"><span class="ico">🔒</span> Paiement 100 % sécurisé</span>
      <span class="trust-badge"><span class="ico">🛡️</span> Cryptage SSL 256 bits</span>
      <span class="trust-badge"><span class="ico">↩️</span> Remboursable sous conditions</span>
    </div>
  </div>
</section>

<!-- ================= LAYOUT ================= -->
<section style="padding-top: 0;">
  <div class="container">
    <div class="pay-layout">

      <!-- ========== COLONNE PRINCIPALE ========== -->
      <main>

        <!-- Étape 1 : Type de paiement -->
        <div class="card">
          <div class="card-title">
            <span class="card-ico">💰</span>
            <h3>Type de paiement</h3>
            <span class="step-num">Étape 1/3</span>
          </div>

          <div class="pay-types" id="payTypes">
            <?php foreach ($paymentTypes as $i => $pt): ?>
              <label class="pay-type <?= $i === 0 ? 'is-selected' : '' ?>">
                <input type="radio" name="payType" value="<?= htmlspecialchars($pt['id']) ?>"
                       data-amount="<?= (int)$pt['amount'] ?>"
                       <?= $i === 0 ? 'checked' : '' ?>>
                <span class="pt-radio"></span>
                <span class="pt-ico"><?= $pt['icon'] ?></span>
                <div class="pt-body">
                  <strong><?= htmlspecialchars($pt['label']) ?></strong>
                  <span><?= htmlspecialchars($pt['desc']) ?></span>
                </div>
                <?php if ($pt['amount'] > 0): ?>
                  <span class="pt-amount"><?= number_format($pt['amount'], 0, ',', ' ') ?> €</span>
                <?php endif; ?>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="free-amount" id="freeAmount">
            <label for="customAmount">Montant à régler</label>
            <div class="free-input-wrap">
              <input type="number" id="customAmount" min="100" max="<?= (int)$reservation['solde'] ?>"
                     step="50" value="<?= (int)$reservation['solde'] ?>"
                     placeholder="Ex. 1500">
              <span class="currency">€</span>
            </div>
            <span class="hint" style="font-size:0.78rem; color:var(--gray); margin-top:6px; display:block;">
              Minimum 100 € · Maximum <?= number_format($reservation['solde'], 0, ',', ' ') ?> €
            </span>
          </div>
        </div>

        <!-- Étape 2 : Moyen de paiement -->
        <div class="card">
          <div class="card-title">
            <span class="card-ico">🏦</span>
            <h3>Moyen de paiement</h3>
            <span class="step-num">Étape 2/3</span>
          </div>

          <div class="pay-methods" id="payMethods">
            <?php foreach ($moyens as $i => $m): ?>
              <label class="pay-method <?= $i === 0 ? 'is-selected' : '' ?>">
                <input type="radio" name="payMethod" value="<?= htmlspecialchars($m['id']) ?>"
                       <?= $i === 0 ? 'checked' : '' ?>>
                <span class="pm-radio"></span>
                <span class="pm-ico"><?= $m['icon'] ?></span>
                <div class="pm-body">
                  <strong><?= htmlspecialchars($m['label']) ?></strong>
                  <span><?= htmlspecialchars($m['desc']) ?></span>
                </div>
              </label>
            <?php endforeach; ?>
          </div>

          <!-- Formulaire carte bancaire -->
          <div class="card-form show" id="cardForm">
            <div class="form-grid">
              <div class="form-field full">
                <label for="cardName">Nom sur la carte</label>
                <input type="text" id="cardName" placeholder="Camille Moreau"
                       autocomplete="cc-name" required>
              </div>

              <div class="form-field full">
                <label for="cardNumber">Numéro de carte</label>
                <div class="card-number-wrap">
                  <input type="text" id="cardNumber" inputmode="numeric"
                         placeholder="1234 5678 9012 3456"
                         maxlength="19" autocomplete="cc-number" required>
                  <span class="card-brand" id="cardBrand">💳</span>
                </div>
                <span class="hint">Visa, Mastercard, American Express acceptées.</span>
              </div>

              <div class="form-field">
                <label for="cardExpiry">Date d'expiration</label>
                <input type="text" id="cardExpiry" inputmode="numeric"
                       placeholder="MM/AA" maxlength="5"
                       autocomplete="cc-exp" required>
              </div>

              <div class="form-field">
                <label for="cardCvc">Code de sécurité (CVC)</label>
                <input type="text" id="cardCvc" inputmode="numeric"
                       placeholder="123" maxlength="4"
                       autocomplete="cc-csc" required>
              </div>

              <div class="form-field full">
                <label style="display:flex; align-items:center; gap:10px; text-transform:none; letter-spacing:0; cursor:pointer;">
                  <input type="checkbox" id="saveCard" style="width:auto; margin:0;">
                  <span style="font-size:0.88rem; color:var(--dark); font-weight:600;">
                    Enregistrer cette carte pour mes prochains paiements
                  </span>
                </label>
              </div>
            </div>
          </div>

          <!-- Info virement bancaire -->
          <div class="card-form" id="virementForm">
            <div style="padding:16px; border-radius:12px; background:var(--champagne); border:1px solid var(--gold-light); font-size:0.9rem; color:var(--gold-deep); line-height:1.6;">
              <strong>Coordonnées bancaires Cérémonia</strong><br>
              IBAN : FR76 3000 4000 0300 0000 0000 123<br>
              BIC : BNPAFRPPXXX<br>
              Référence à indiquer : <strong><?= htmlspecialchars($reservation['reference']) ?></strong>
            </div>
          </div>
        </div>

        <!-- Étape 3 : Récapitulatif final -->
        <div class="card">
          <div class="card-title">
            <span class="card-ico">📋</span>
            <h3>Vérification finale</h3>
            <span class="step-num">Étape 3/3</span>
          </div>

          <div class="summary-provider" style="margin-bottom:0;">
            <img src="<?= htmlspecialchars($reservation['prestataire']['image']) ?>" alt="">
            <div class="sp-info">
              <strong><?= htmlspecialchars($reservation['prestataire']['nom']) ?></strong>
              <span><?= htmlspecialchars($reservation['type']) ?> · <?= htmlspecialchars($reservation['date']) ?></span>
            </div>
          </div>

          <div style="margin-top:18px;">
            <div class="summary-line">
              <span>Montant à régler aujourd'hui</span>
              <strong id="checkoutAmount" style="color:var(--gold-deep); font-size:1.15rem;">3 400 €</strong>
            </div>
            <div class="summary-line">
              <span>Moyen de paiement</span>
              <strong id="checkoutMethod">Carte bancaire</strong>
            </div>
            <div class="summary-line">
              <span>Référence</span>
              <strong><?= htmlspecialchars($reservation['reference']) ?></strong>
            </div>
          </div>
        </div>

      </main>

      <!-- ========== SIDEBAR ========== -->
      <aside class="pay-sidebar">
        <div class="summary-card">
          <h3>📄 Récapitulatif</h3>

          <div class="summary-provider">
            <img src="<?= htmlspecialchars($reservation['prestataire']['image']) ?>" alt="">
            <div class="sp-info">
              <strong><?= htmlspecialchars($reservation['prestataire']['nom']) ?></strong>
              <span><?= htmlspecialchars($reservation['prestataire']['role']) ?></span>
            </div>
          </div>

          <div class="summary-line"><span>Montant total</span><strong><?= number_format($reservation['sous_total'], 0, ',', ' ') ?> €</strong></div>
          <div class="summary-line paid"><span>Déjà payé</span><strong>− <?= number_format($reservation['acompte'], 0, ',', ' ') ?> €</strong></div>
          <div class="summary-line due"><span>Solde restant</span><strong><?= number_format($reservation['solde'], 0, ',', ' ') ?> €</strong></div>

          <div class="summary-line total">
            <span>À payer</span>
            <strong id="sidebarAmount"><?= number_format($reservation['solde'], 0, ',', ' ') ?> €</strong>
          </div>

          <div class="summary-actions">
            <button type="button" class="btn btn-primary" id="btnPay">
              <span class="spinner"></span>
              Payer <span id="btnAmount"><?= number_format($reservation['solde'], 0, ',', ' ') ?> €</span>
            </button>
            <a href="reservation.php?id=<?= (int)$reservation['id'] ?>" class="btn btn-outline">
              ← Retour à la réservation
            </a>
          </div>

          <div class="secure-note">
            <span class="ico">🔒</span>
            <div>
              <strong>Vos données sont protégées.</strong><br>
              Cérémonia n'enregistre jamais vos informations bancaires. Le paiement est traité par notre partenaire certifié PCI-DSS.
            </div>
          </div>

          <div class="logos-row">
            <span>VISA</span>
            <span>MASTERCARD</span>
            <span>AMEX</span>
            <span>PAYPAL</span>
          </div>
        </div>
      </aside>

    </div>
  </div>
</section>

<!-- ================= MODAL DE CONFIRMATION ================= -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="check-circle" aria-hidden="true">
      <svg viewBox="0 0 52 52">
        <path d="M14 27 L23 36 L38 18" />
      </svg>
    </div>
    <h2 id="modalTitle">Paiement réussi !</h2>
    <p>Votre paiement a bien été enregistré. Un reçu vous sera envoyé par e-mail dans quelques instants.</p>
    <span class="modal-ref" id="modalRef">Réf. CER-2026-0042</span>
    <div class="modal-actions">
      <a href="reservation.php?id=<?= (int)$reservation['id'] ?>" class="btn btn-primary">Voir la réservation</a>
      <a href="facture.php?id=<?= (int)$reservation['id'] ?>" class="btn btn-outline">📄 Télécharger le reçu</a>
    </div>
  </div>
</div>

<!-- ================= TOAST ================= -->
<div class="toast" id="toast" role="status" aria-live="polite">
  <span class="toast-ico">✓</span>
  <span id="toastMsg">Enregistré !</span>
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

<!-- ================= JS ================= -->
<script>
  document.body.classList.add('js');

  // ---------- Reveal ----------
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

  // ---------- Toast ----------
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

  // ---------- Formatage du montant ----------
  function formatEuro(n) {
    return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n) + ' €';
  }

  // ---------- Références ----------
  const payTypeInputs   = document.querySelectorAll('input[name="payType"]');
  const payMethodInputs = document.querySelectorAll('input[name="payMethod"]');
  const freeAmountBox   = document.getElementById('freeAmount');
  const customAmount    = document.getElementById('customAmount');
  const cardForm        = document.getElementById('cardForm');
  const virementForm    = document.getElementById('virementForm');

  const sidebarAmount   = document.getElementById('sidebarAmount');
  const checkoutAmount  = document.getElementById('checkoutAmount');
  const checkoutMethod  = document.getElementById('checkoutMethod');
  const btnAmount       = document.getElementById('btnAmount');

  // ---------- Mise à jour du montant ----------
  function currentAmount() {
    const selected = document.querySelector('input[name="payType"]:checked');
    if (!selected) return 0;
    if (selected.value === 'libre') {
      return parseInt(customAmount.value || 0, 10);
    }
    return parseInt(selected.dataset.amount, 10);
  }

  function updateAmounts() {
    const amount = currentAmount();
    const fmt = formatEuro(amount);
    if (sidebarAmount)  sidebarAmount.textContent  = fmt;
    if (checkoutAmount) checkoutAmount.textContent = fmt;
    if (btnAmount)      btnAmount.textContent      = fmt;
  }

  // ---------- Sélection type de paiement ----------
  payTypeInputs.forEach(input => {
    input.addEventListener('change', () => {
      // Styles
      document.querySelectorAll('.pay-type').forEach(el => el.classList.remove('is-selected'));
      input.closest('.pay-type').classList.add('is-selected');

      // Montant libre
      if (input.value === 'libre') {
        freeAmountBox.classList.add('show');
        customAmount.focus();
      } else {
        freeAmountBox.classList.remove('show');
      }

      updateAmounts();
    });
  });

  // ---------- Montant libre : saisie ----------
  if (customAmount) {
    customAmount.addEventListener('input', () => {
      let v = parseInt(customAmount.value || 0, 10);
      const max = parseInt(customAmount.getAttribute('max'), 10);
      if (v > max) { v = max; customAmount.value = max; }
      if (v < 0)   { customAmount.value = 0; }
      updateAmounts();
    });
  }

  // ---------- Sélection moyen de paiement ----------
  payMethodInputs.forEach(input => {
    input.addEventListener('change', () => {
      document.querySelectorAll('.pay-method').forEach(el => el.classList.remove('is-selected'));
      input.closest('.pay-method').classList.add('is-selected');

      // Affiche le bon sous-formulaire
      const val = input.value;
      cardForm.classList.toggle('show', val === 'cb' || val === 'apple');
      virementForm.classList.toggle('show', val === 'virement');
      if (val === 'paypal') {
        cardForm.classList.remove('show');
        virementForm.classList.remove('show');
      }

      // Libellé récap
      const label = input.closest('.pay-method').querySelector('.pm-body strong').textContent;
      if (checkoutMethod) checkoutMethod.textContent = label;
    });
  });

  // ---------- Formatage de la carte ----------
  const cardNumber = document.getElementById('cardNumber');
  const cardExpiry = document.getElementById('cardExpiry');
  const cardCvc    = document.getElementById('cardCvc');
  const cardBrand  = document.getElementById('cardBrand');

  function detectBrand(num) {
    const n = num.replace(/\s/g, '');
    if (/^4/.test(n)) return { label: 'VISA', icon: '💳' };
    if (/^5[1-5]/.test(n) || /^2[2-7]/.test(n)) return { label: 'MC', icon: '💳' };
    if (/^3[47]/.test(n)) return { label: 'AMEX', icon: '💳' };
    return { label: '', icon: '💳' };
  }

  if (cardNumber) {
    cardNumber.addEventListener('input', (e) => {
      let v = e.target.value.replace(/\D/g, '').slice(0, 16);
      e.target.value = v.replace(/(.{4})/g, '$1 ').trim();

      const brand = detectBrand(v);
      if (cardBrand) cardBrand.textContent = brand.label || '💳';

      // Validation basique
      if (v.length === 16) e.target.classList.add('valid');
      else e.target.classList.remove('valid');
    });
  }

  if (cardExpiry) {
    cardExpiry.addEventListener('input', (e) => {
      let v = e.target.value.replace(/\D/g, '').slice(0, 4);
      if (v.length >= 3) v = v.slice(0, 2) + '/' + v.slice(2);
      e.target.value = v;
      if (v.length === 5) e.target.classList.add('valid');
      else e.target.classList.remove('valid');
    });
  }

  if (cardCvc) {
    cardCvc.addEventListener('input', (e) => {
      e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
      if (e.target.value.length >= 3) e.target.classList.add('valid');
      else e.target.classList.remove('valid');
    });
  }

  // ---------- Bouton Payer ----------
  const btnPay = document.getElementById('btnPay');
  const modalOverlay = document.getElementById('modalOverlay');

  if (btnPay) {
    btnPay.addEventListener('click', () => {
      // Validation rapide si carte sélectionnée
      const method = document.querySelector('input[name="payMethod"]:checked').value;
      if (method === 'cb' || method === 'apple') {
        const cardName = document.getElementById('cardName');
        if (!cardName.value.trim()) { cardName.focus(); showToast('Veuillez saisir le nom sur la carte.'); return; }
        if (!cardNumber.value || cardNumber.value.replace(/\s/g,'').length < 16) {
          cardNumber.focus(); showToast('Numéro de carte incomplet.'); return;
        }
        if (!cardExpiry.value || cardExpiry.value.length < 5) {
          cardExpiry.focus(); showToast('Date d\'expiration invalide.'); return;
        }
        if (!cardCvc.value || cardCvc.value.length < 3) {
          cardCvc.focus(); showToast('Code CVC invalide.'); return;
        }
      }

      // Simulation du traitement
      btnPay.classList.add('loading');
      btnPay.disabled = true;

      setTimeout(() => {
        btnPay.classList.remove('loading');
        btnPay.disabled = false;
        if (modalOverlay) modalOverlay.classList.add('show');
      }, 1800);
    });
  }

  // Fermeture de la modal au clic sur l'overlay
  if (modalOverlay) {
    modalOverlay.addEventListener('click', (e) => {
      if (e.target === modalOverlay) modalOverlay.classList.remove('show');
    });
  }

  // ---------- Initialisation ----------
  updateAmounts();
</script>

</body>
</html>