<?php 
session_start();
require('include/connect.php');
 ?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title></title>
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
  @keyframes imageZoomIn { from { transform: scale(1.25); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  @keyframes slideInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes slideInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
  @keyframes popIn { 0% { opacity: 0; transform: scale(.6); } 60% { transform: scale(1.08); } 100% { opacity: 1; transform: scale(1); } }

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

  /* ---------- HERO ---------- */
  .hero { position: relative; padding: 80px 0 100px;
    background: linear-gradient(135deg, rgba(42,27,61,0.88), rgba(42,27,61,0.55) 45%, rgba(201,162,39,0.55)),
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color:#fff; overflow:hidden; }
  .hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .hero-content { max-width:720px; position: relative; z-index:2; }
  .hero h1 { font-size: clamp(2rem, 4.5vw, 3.25rem); font-weight: 800; line-height: 1.15;
    letter-spacing:-1px; margin-bottom:20px; animation: fadeUp .9s .1s both; }
  .hero h1 em { font-style: normal; color: var(--gold-light); position: relative; }
  .hero h1 em::after { content:""; position:absolute; left:0; bottom:4px; width:100%; height:8px;
    background: rgba(201,162,39,0.25); z-index:-1; border-radius: 4px; }
  .hero p.subtitle { font-size:1.15rem; opacity:0.95; margin-bottom:32px; max-width:560px;
    animation: fadeUp .9s .25s both; }
  .search-bar { background:#fff; border-radius: var(--radius); padding:10px;
    display:grid; grid-template-columns: 1.2fr 1fr 1fr auto; gap:8px;
    box-shadow: var(--shadow-lg); max-width:820px; border:1px solid var(--gold-light);
    animation: fadeUp .9s .4s both; }
  .search-field { display:flex; flex-direction:column; padding:8px 14px; border-right:1px solid var(--border); }
  .search-field:last-of-type { border-right:none; }
  .search-field label { font-size:0.72rem; font-weight:700; text-transform:uppercase;
    letter-spacing:0.5px; color: var(--gold-dark); }
  .search-field input, .search-field select { border:none; outline:none; font-size:0.92rem;
    color: var(--gray); background: transparent; font-family: inherit; padding: 4px 0; width: 100%; }
  .search-bar .btn-primary { padding:14px 26px; font-size:1rem; }
  .hero-stats { display:flex; gap:40px; margin-top:40px; flex-wrap:wrap;
    animation: fadeUp .9s .55s both; }
  .hero-stat { animation: fadeUp .9s both; }
  .hero-stat:nth-child(1) { animation-delay: .6s; }
  .hero-stat:nth-child(2) { animation-delay: .7s; }
  .hero-stat:nth-child(3) { animation-delay: .8s; }
  .hero-stat strong { display:block; font-size:1.6rem; font-weight:800; color: var(--gold-light); }
  .hero-stat span { font-size:0.88rem; opacity:0.9; }

  section { padding: 80px 0; }
  .section-head { text-align:center; max-width:640px; margin: 0 auto 56px; }
  .section-head .eyebrow { display:inline-block; font-size:0.8rem; font-weight:700;
    letter-spacing:1.5px; text-transform:uppercase; color: var(--gold-dark);
    margin-bottom:12px; position: relative; padding-bottom:8px; }
  .section-head .eyebrow::after { content:""; position:absolute; left:50%; bottom:0;
    transform: translateX(-50%); width:34px; height:2px; background: var(--gold);
    animation: pulseGold 2.5s infinite; }
  .section-head h2 { font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight:800;
    letter-spacing:-0.5px; margin-bottom:12px; color: var(--dark); }
  .section-head p { color: var(--gray); font-size:1.05rem; }

  /* ---------- STEPS ---------- */
  .steps { display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:28px; }
  .step { background: var(--light); border-radius: var(--radius); padding:36px 28px;
    position: relative; transition: transform .25s, box-shadow .25s, border-color .25s;
    border:1px solid var(--border); }
  .step:hover { transform: translateY(-6px); box-shadow: var(--shadow); border-color: var(--gold); }
  .step-num { display:inline-flex; align-items:center; justify-content:center;
    width:44px; height:44px; border-radius:12px; background: var(--gold); color: var(--dark);
    font-weight:800; font-size:1.1rem; margin-bottom:20px; box-shadow: var(--gold-shadow);
    transition: transform .3s; }
  .step:hover .step-num { transform: scale(1.1) rotate(-4deg); animation: pulseGold 1.5s infinite; }
  .step h3 { font-size:1.15rem; margin-bottom:10px; }
  .step p { color: var(--gray); font-size:0.95rem; }

  /* ---------- OFFRES ---------- */
  .prestations { background: var(--light); position: relative; overflow: hidden; }
  .prestations-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
  .presta-card { position: relative; border-radius: var(--radius); overflow: hidden;
    aspect-ratio: 4 / 5; box-shadow: var(--shadow); cursor: pointer; border: 1px solid var(--border);
    background: var(--dark); display: block; color: #fff;
    transition: transform .45s cubic-bezier(.2,.8,.2,1), box-shadow .45s ease, border-color .45s ease; }
  .presta-card:hover { transform: translateY(-10px) scale(1.01); box-shadow: var(--shadow-lg); border-color: var(--gold); }
  .presta-card img { width: 100%; height: 100%; object-fit: cover;
    transition: transform .8s cubic-bezier(.2,.8,.2,1), filter .6s ease; }
  .presta-card:hover img { transform: scale(1.12) rotate(1deg); filter: brightness(1.05) saturate(1.15); }
  .presta-card::after { content: ""; position: absolute; top: 0; left: -75%; width: 50%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
    transform: skewX(-20deg); transition: left .7s ease; z-index: 3; pointer-events: none; }
  .presta-card:hover::after { left: 125%; }
  .presta-overlay { position: absolute; inset: 0;
    background: linear-gradient(180deg, transparent 25%, rgba(42,27,61,0.55) 60%, rgba(42,27,61,0.92) 100%);
    display: flex; flex-direction: column; justify-content: flex-end; padding: 24px; color: #fff; z-index: 2; }
  .presta-icon { width: 48px; height: 48px; border-radius: 50%; background: var(--gold); color: var(--dark);
    display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 12px;
    box-shadow: var(--gold-shadow); transform: translateY(20px) scale(.8); opacity: 0;
    transition: transform .45s .05s cubic-bezier(.2,.8,.2,1), opacity .45s .05s ease; }
  .presta-card:hover .presta-icon { transform: translateY(0) scale(1); opacity: 1; }
  .presta-overlay h3 { font-size: 1.3rem; margin-bottom: 6px; transform: translateY(10px);
    transition: transform .45s cubic-bezier(.2,.8,.2,1); }
  .presta-overlay p { font-size: 0.9rem; opacity: 0; max-height: 0; overflow: hidden; transform: translateY(10px);
    transition: max-height .45s ease, opacity .45s ease, transform .45s cubic-bezier(.2,.8,.2,1); }
  .presta-card:hover .presta-overlay h3 { transform: translateY(0); }
  .presta-card:hover .presta-overlay p { opacity: 1; max-height: 100px; transform: translateY(0); }

  .suggestions { margin-top: 48px; background: #fff; border: 1px solid var(--border);
    border-radius: var(--radius); padding: 28px 26px; box-shadow: var(--shadow);
    position: relative; overflow: hidden; }
  .suggestions::before { content: ""; position: absolute; top: 0; left: 0; width: 4px; height: 100%;
    background: linear-gradient(180deg, var(--gold), var(--gold-light)); }
  .suggestions h3 { font-size: 1.2rem; margin-bottom: 8px; color: var(--dark); }
  .suggestions p { color: var(--gray); font-size: 0.95rem; margin-bottom: 18px; }
  .suggestion-chips { display: flex; flex-wrap: wrap; gap: 12px; }
  .chip { padding: 10px 18px; border-radius: 999px; background: var(--champagne);
    color: var(--gold-deep); border: 1px solid var(--gold-light); font-weight: 600;
    font-size: 0.9rem; cursor: pointer; transition: all .3s cubic-bezier(.2,.8,.2,1); animation: fadeIn .6s both; }
  .chip:nth-child(1) { animation-delay: .05s; } .chip:nth-child(2) { animation-delay: .10s; }
  .chip:nth-child(3) { animation-delay: .15s; } .chip:nth-child(4) { animation-delay: .20s; }
  .chip:nth-child(5) { animation-delay: .25s; }
  .chip:hover { background: var(--gold); color: var(--dark); transform: translateY(-3px) scale(1.04);
    box-shadow: var(--gold-shadow); }

  /* ---------- SLIDERS ---------- */
  .gallery-section { position: relative; overflow: hidden; }
  .gallery-section.alt-bg { background: var(--light); }
  .gallery-section::before { content:""; position:absolute; width:620px; height:620px;
    border-radius:50%; top:-240px; right:-220px;
    background: radial-gradient(circle, rgba(201,162,39,.16), transparent 70%); pointer-events: none; }
  .gallery-section::after { content:""; position:absolute; width:520px; height:520px;
    border-radius:50%; bottom:-260px; left:-200px;
    background: radial-gradient(circle, rgba(42,27,61,.10), transparent 70%); pointer-events: none; }
  .gallery-section .container { position: relative; z-index: 1; }
  .gallery-filters { display:flex; flex-wrap:wrap; justify-content:center; gap:10px;
    margin: -22px auto 34px; max-width:940px; position: relative; z-index:3; }
  .filter-chip { padding:9px 18px; border-radius:999px; background:#fff;
    border:1px solid var(--border); color: var(--gray); font-weight:600; font-size:0.85rem;
    font-family: inherit; cursor: pointer; transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .filter-chip:hover { border-color: var(--gold); color: var(--gold-deep);
    transform: translateY(-2px); box-shadow: var(--shadow); }
  .filter-chip.is-current { background: var(--gold); border-color: var(--gold);
    color: var(--dark); box-shadow: var(--gold-shadow); }

  .media-slider { position: relative; max-width:1180px; margin: 0 auto; padding: 0 64px; z-index:2; }
  .media-slider:focus-visible { outline: 2px solid var(--gold); outline-offset: 10px; border-radius: 30px; }
  .media-stage { position: relative; }
  .media-viewport { overflow: hidden; border-radius: 26px; box-shadow: var(--shadow-lg);
    cursor: grab; touch-action: pan-y; background: #150C22; }
  .media-slider.is-dragging .media-viewport { cursor: grabbing; }
  .media-track { display:flex; will-change: transform;
    transition: transform .95s cubic-bezier(.65,.05,.36,1); }
  .media-slider.is-dragging .media-track { transition: none; }
  .media-slide { flex: 0 0 100%; min-width: 100%; position: relative; }
  .media-slide[data-href] { cursor: pointer; }

  .media-frame { position: relative; aspect-ratio: 16 / 9; overflow: hidden; background: #150C22; }
  .media-frame img, .media-frame video { position:absolute; inset:0; width:100%; height:100%;
    object-fit: cover; display: block; will-change: transform; -webkit-user-drag: none; user-select: none; }
  .media-frame video { opacity: 0; transition: opacity .7s ease; z-index: 1; }
  .media-frame video.is-ready { opacity: 1; }
  .media-shade { position: absolute; inset: 0; z-index: 2; pointer-events: none;
    background: linear-gradient(180deg,
      rgba(21,12,34,.55) 0%, rgba(21,12,34,.06) 26%,
      rgba(21,12,34,.10) 48%, rgba(21,12,34,.94) 100%); }
  .media-frame::before { content:""; position:absolute; top:0; left:0; width:4px; height:100%;
    z-index:6; background: linear-gradient(180deg, var(--gold-light), var(--gold), var(--gold-deep));
    transform: scaleY(0); transform-origin: top; transition: transform 1s cubic-bezier(.2,.8,.2,1) .12s; }
  .media-slide.is-active .media-frame::before { transform: scaleY(1); }
  .media-badge { position:absolute; top:22px; left:22px; z-index:5;
    display:inline-flex; align-items:center; gap:8px; padding:9px 18px; border-radius:999px;
    background: rgba(201,162,39,.95); color: var(--dark); font-weight:700; font-size:.82rem;
    letter-spacing:.3px; box-shadow: var(--gold-shadow); backdrop-filter: blur(6px); }
  .media-sound { position:absolute; top:20px; right:20px; z-index:6; width:44px; height:44px;
    border-radius:50%; display:grid; place-items:center;
    border:1px solid rgba(255,255,255,.35); background: rgba(21,12,34,.5);
    backdrop-filter: blur(8px); color:#fff; font-size:1rem; line-height:1; cursor:pointer;
    transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .media-sound:hover { background: var(--gold); border-color: var(--gold);
    color: var(--dark); transform: scale(1.1); }
  .media-slide[data-type="image"] .media-sound { display: none; }

  .media-content { position:absolute; left:0; right:0; bottom:0; z-index:5;
    padding: 46px 48px; color:#fff; max-width: 760px; pointer-events: none; }
  .media-content > * { pointer-events: auto; }
  .media-cat { display:inline-flex; align-items:center; gap:10px; font-size:.76rem;
    font-weight:800; letter-spacing:1.6px; text-transform:uppercase;
    color: var(--gold-light); margin-bottom:12px; }
  .media-cat::before { content:""; width:28px; height:2px; background: var(--gold); display:inline-block; }
  .media-content h3 { font-size: clamp(1.4rem, 2.7vw, 2.05rem); font-weight:800;
    line-height:1.2; letter-spacing:-.6px; margin-bottom:10px; text-shadow: 0 2px 24px rgba(0,0,0,.35); }
  .media-content p { font-size:1rem; color: rgba(255,255,255,.84); max-width: 580px; margin-bottom: 14px; }
  .media-provider { display:inline-flex; align-items:center; gap:11px;
    padding:8px 18px 8px 8px; border-radius:999px; background: rgba(255,255,255,.10);
    border:1px solid rgba(232,212,139,.38); backdrop-filter: blur(10px);
    font-size:.85rem; font-weight:700; }
  .media-provider .p-avatar { width:32px; height:32px; border-radius:50%;
    display:grid; place-items:center; flex-shrink:0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); font-weight:800; font-size:.82rem; }
  .media-provider em { font-style: normal; font-weight: 500; color: rgba(255,255,255,.72); }
  .media-slide [data-anim] { opacity: 0; }

  /* Nouveau bouton "Voir la fiche" dans les slides cuisine / salle */
  .media-link {
    display: inline-flex; align-items: center; gap: 8px;
    margin-top: 14px; padding: 10px 22px; border-radius: 999px;
    background: var(--gold); color: var(--dark);
    font-weight: 700; font-size: .85rem;
    box-shadow: var(--gold-shadow);
    transition: all .3s cubic-bezier(.2,.8,.2,1);
    cursor: pointer;
  }
  .media-link::after { content: "→"; transition: transform .3s; }
  .media-link:hover { background: #fff; color: var(--gold-deep); transform: translateY(-2px); }
  .media-link:hover::after { transform: translateX(4px); }

  .slider-btn { position:absolute; top:50%; transform: translateY(-50%);
    width:56px; height:56px; border-radius:50%; display:grid; place-items:center;
    background: rgba(255,255,255,.92); color: var(--gold-dark);
    border:1px solid rgba(255,255,255,.6); box-shadow: var(--shadow-lg);
    font-size:1.8rem; line-height:1; padding-bottom:4px; cursor:pointer; z-index:8;
    transition: all .3s cubic-bezier(.2,.8,.2,1); }
  .slider-btn:hover { background: var(--gold); border-color: var(--gold);
    color: var(--dark); transform: translateY(-50%) scale(1.12); box-shadow: var(--gold-shadow); }
  .slider-btn:active { transform: translateY(-50%) scale(.95); }
  .slider-prev { left: 16px; }
  .slider-next { right: 16px; }

  .slider-controls { display:flex; align-items:center; justify-content:space-between;
    gap:20px; margin-top:26px; padding: 0 6px; }
  .slider-dots { display:flex; align-items:center; gap:10px; }
  .dot { position: relative; width:12px; height:12px; border-radius:999px;
    border:1.5px solid var(--gold-dark); background: transparent; padding:0;
    cursor: pointer; overflow: hidden;
    transition: width .5s cubic-bezier(.2,.8,.2,1), background .3s, border-color .3s, transform .3s; }
  .dot::after { content:""; position:absolute; left:0; top:0; bottom:0;
    width: var(--dot-fill, 0%); border-radius: inherit;
    background: linear-gradient(90deg, var(--gold-dark), var(--gold)); }
  .dot.active { width: 62px; border-color: var(--gold); background: rgba(201,162,39,.16); }
  .dot:hover { border-color: var(--gold); background: rgba(201,162,39,.28); transform: scale(1.18); }
  .slider-counter { display:flex; align-items:center; gap:6px; font-size:0.85rem;
    font-weight:700; letter-spacing:1.5px; color: var(--gray); }
  .slider-counter .current { color: var(--gold-dark); font-size:1.25rem; font-weight:800; }

  /* ---------- CARTES TALENTS ---------- */
  .actor-card { display: grid; grid-template-columns: 1.05fr 1fr; min-height: 440px;
    background: #fff; border-radius: 26px; overflow: hidden; border: 1px solid var(--border); }
  .actor-media { position: relative; overflow: hidden; background: var(--dark); }
  .actor-media img { width: 100%; height: 100%; object-fit: cover;
    transition: transform 1.2s cubic-bezier(.2,.8,.2,1); }
  .media-slide.is-active .actor-media img { transform: scale(1.06); }
  .actor-media::after { content: ""; position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(42,27,61,.05) 0%, rgba(42,27,61,.75) 100%); }
  .actor-badge { position: absolute; bottom: 24px; left: 24px; z-index: 3;
    display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px;
    border-radius: 999px; background: rgba(201,162,39,.96); color: var(--dark);
    font-weight: 700; font-size: .82rem; box-shadow: var(--gold-shadow); }
  .actor-body { position: relative; padding: 48px 44px; display: flex;
    flex-direction: column; justify-content: center; gap: 14px;
    background: linear-gradient(135deg, #ffffff 0%, #FFFDF7 55%, var(--champagne) 160%); }
  .actor-body > * { opacity: 0; transform: translateY(24px);
    transition: opacity .7s ease, transform .75s cubic-bezier(.2,.8,.2,1); }
  .media-slide.is-active .actor-body > * { opacity: 1; transform: none; }
  .media-slide.is-active .actor-body > *:nth-child(1) { transition-delay: .10s; }
  .media-slide.is-active .actor-body > *:nth-child(2) { transition-delay: .20s; }
  .media-slide.is-active .actor-body > *:nth-child(3) { transition-delay: .30s; }
  .media-slide.is-active .actor-body > *:nth-child(4) { transition-delay: .40s; }
  .media-slide.is-active .actor-body > *:nth-child(5) { transition-delay: .50s; }
  .media-slide.is-active .actor-body > *:nth-child(6) { transition-delay: .60s; }
  .media-slide.is-active .actor-body > *:nth-child(7) { transition-delay: .70s; }

  .actor-role { display: inline-flex; align-items: center; gap: 10px;
    font-size: .76rem; font-weight: 800; letter-spacing: 1.6px; text-transform: uppercase;
    color: var(--gold-dark); }
  .actor-role::before { content: ""; width: 28px; height: 2px; background: var(--gold); display: inline-block; }
  .actor-body h3 { font-size: clamp(1.4rem, 2.4vw, 1.85rem); font-weight: 800;
    letter-spacing: -.5px; line-height: 1.2; color: var(--dark); }
  .actor-body p { color: var(--gray); font-size: .98rem; max-width: 520px; }
  .actor-tags { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
  .actor-tags span { padding: 6px 13px; border-radius: 999px;
    background: var(--champagne); border: 1px solid var(--gold-light);
    color: var(--gold-deep); font-weight: 600; font-size: .8rem; }
  .actor-meta { display: flex; gap: 22px; flex-wrap: wrap;
    padding-top: 16px; margin-top: 6px; border-top: 1px dashed var(--border); }
  .actor-meta div { display: flex; flex-direction: column; }
  .actor-meta strong { font-size: 1.05rem; font-weight: 800; color: var(--dark); }
  .actor-meta span { font-size: .76rem; color: var(--gray); text-transform: uppercase; letter-spacing: .8px; }

  .btn-details { display: inline-flex; align-items: center; gap: 8px;
    padding: 11px 20px; border-radius: 999px; background: transparent; color: var(--gold-deep);
    border: 1px solid var(--gold); font-weight: 700; font-size: .85rem; cursor: pointer;
    align-self: flex-start; transition: all .3s cubic-bezier(.2,.8,.2,1); font-family: inherit; }
  .btn-details::after { content: "→"; transition: transform .3s; }
  .btn-details:hover { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .btn-details:hover::after { transform: translateX(4px); }

  /* ---------- DÉTAILS TALENT ---------- */
  .talent-detail {
    background: linear-gradient(135deg, var(--light) 0%, #ffffff 50%, var(--champagne) 100%);
    position: relative; overflow: hidden; padding: 80px 0;
  }
  .talent-detail::before {
    content: ""; position: absolute; width: 620px; height: 620px; border-radius: 50%;
    top: -240px; right: -220px;
    background: radial-gradient(circle, rgba(201,162,39,.18), transparent 70%);
    pointer-events: none; animation: fadeIn 1.2s ease both;
  }
  .talent-detail::after {
    content: ""; position: absolute; width: 520px; height: 520px; border-radius: 50%;
    bottom: -260px; left: -200px;
    background: radial-gradient(circle, rgba(42,27,61,.10), transparent 70%);
    pointer-events: none; animation: fadeIn 1.2s ease both;
  }
  .talent-detail .container { position: relative; z-index: 1; }

  .talent-detail-head {
    text-align: center; max-width: 640px; margin: 0 auto 40px;
    animation: fadeUp .7s cubic-bezier(.2,.8,.2,1) both;
  }
  .talent-detail-head .eyebrow {
    display: inline-block; font-size: 0.8rem; font-weight: 700;
    letter-spacing: 1.5px; text-transform: uppercase; color: var(--gold-dark);
    margin-bottom: 12px; position: relative; padding-bottom: 8px;
  }
  .talent-detail-head .eyebrow::after {
    content: ""; position: absolute; left: 50%; bottom: 0;
    transform: translateX(-50%); width: 34px; height: 2px; background: var(--gold);
    animation: pulseGold 2.5s infinite;
  }
  .talent-detail-head h2 {
    font-size: clamp(1.5rem, 2.8vw, 2rem); font-weight: 800;
    letter-spacing: -0.5px; color: var(--dark); margin-bottom: 10px;
  }
  .talent-detail-head p { color: var(--gray); font-size: 1rem; }

  .talent-detail-tabs {
    display: flex; flex-wrap: wrap; justify-content: center; gap: 10px;
    margin: 0 auto 40px; max-width: 900px;
    animation: fadeUp .8s .1s cubic-bezier(.2,.8,.2,1) both;
  }
  .talent-tab {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 20px; border-radius: 999px;
    background: #fff; border: 1px solid var(--border);
    color: var(--gray); font-weight: 700; font-size: .88rem;
    font-family: inherit; cursor: pointer;
    transition: all .3s cubic-bezier(.2,.8,.2,1);
  }
  .talent-tab:hover {
    border-color: var(--gold); color: var(--gold-deep);
    transform: translateY(-2px); box-shadow: var(--shadow);
  }
  .talent-tab.is-current {
    background: var(--gold); border-color: var(--gold);
    color: var(--dark); box-shadow: var(--gold-shadow);
    transform: translateY(-2px);
  }

  .talent-detail-panel {
    position: relative; display: grid;
    grid-template-columns: 1fr 1.15fr;
    background: #fff; border-radius: 26px; overflow: hidden;
    border: 1px solid var(--border); box-shadow: var(--shadow-lg);
    animation: fadeUp .8s cubic-bezier(.2,.8,.2,1) both;
  }

  .talent-detail-media {
    position: relative; min-height: 100%; overflow: hidden; background: var(--dark);
  }
  .talent-detail-media img {
    width: 100%; height: 100%; object-fit: cover;
    animation: imageZoomIn 1.1s cubic-bezier(.2,.8,.2,1) both;
  }
  .talent-detail-media::after {
    content: ""; position: absolute; inset: 0;
    background: linear-gradient(180deg, rgba(42,27,61,.05), rgba(42,27,61,.6));
  }
  .talent-detail-badge {
    position: absolute; bottom: 24px; left: 24px; z-index: 2;
    padding: 10px 20px; border-radius: 999px;
    background: rgba(201,162,39,.96); color: var(--dark);
    font-weight: 700; font-size: .85rem; box-shadow: var(--gold-shadow);
    animation: popIn .6s .5s cubic-bezier(.2,.8,.2,1) both;
  }

  .talent-detail-body {
    padding: 48px 44px 40px;
    display: flex; flex-direction: column; gap: 18px;
    background: linear-gradient(135deg, #ffffff 0%, #FFFDF7 55%, var(--champagne) 160%);
  }
  .talent-detail-body > * { animation: slideInRight .7s cubic-bezier(.2,.8,.2,1) both; }
  .talent-detail-body > *:nth-child(1) { animation-delay: .20s; }
  .talent-detail-body > *:nth-child(2) { animation-delay: .30s; }
  .talent-detail-body > *:nth-child(3) { animation-delay: .40s; }
  .talent-detail-body > *:nth-child(4) { animation-delay: .50s; }
  .talent-detail-body > *:nth-child(5) { animation-delay: .60s; }
  .talent-detail-body > *:nth-child(6) { animation-delay: .70s; }

  .talent-detail-role {
    font-size: .76rem; font-weight: 800; letter-spacing: 1.6px;
    text-transform: uppercase; color: var(--gold-dark);
    display: inline-flex; align-items: center; gap: 10px;
  }
  .talent-detail-role::before { content: ""; width: 28px; height: 2px; background: var(--gold); }
  .talent-detail-body h3 {
    font-size: clamp(1.3rem, 2.2vw, 1.75rem); font-weight: 800;
    line-height: 1.2; letter-spacing: -.5px; color: var(--dark);
  }
  .talent-detail-desc { color: var(--gray); font-size: .98rem; }

  .talent-detail-block h4 {
    font-size: .8rem; font-weight: 800; letter-spacing: 1.4px;
    text-transform: uppercase; color: var(--gold-dark); margin-bottom: 10px;
  }
  .talent-detail-list { list-style: none; display: grid; gap: 8px; }
  .talent-detail-list li {
    display: flex; align-items: center; gap: 10px;
    font-size: .92rem; color: var(--dark);
    opacity: 0; transform: translateX(-12px);
    animation: slideInLeft .55s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .talent-detail-list li:nth-child(1) { animation-delay: .55s; }
  .talent-detail-list li:nth-child(2) { animation-delay: .65s; }
  .talent-detail-list li:nth-child(3) { animation-delay: .75s; }
  .talent-detail-list li:nth-child(4) { animation-delay: .85s; }
  .talent-detail-list li::before {
    content: "✓"; display: grid; place-items: center;
    width: 20px; height: 20px; border-radius: 50%;
    background: var(--gold); color: var(--dark);
    font-size: .75rem; font-weight: 800; flex-shrink: 0;
  }
  .talent-detail-pricing {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px;
  }
  .talent-detail-price {
    background: #fff; border: 1px solid var(--border);
    border-radius: 12px; padding: 14px 16px;
    transition: all .3s ease;
    opacity: 0; transform: translateY(14px);
    animation: fadeUp .55s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .talent-detail-price:nth-child(1) { animation-delay: .70s; }
  .talent-detail-price:nth-child(2) { animation-delay: .80s; }
  .talent-detail-price:nth-child(3) { animation-delay: .90s; }
  .talent-detail-price:hover { border-color: var(--gold); box-shadow: var(--shadow); transform: translateY(-3px); }
  .talent-detail-price strong { display: block; font-size: 1.15rem; font-weight: 800; color: var(--dark); margin-bottom: 2px; }
  .talent-detail-price span { font-size: .78rem; color: var(--gray); text-transform: uppercase; letter-spacing: .6px; }

  .talent-detail-actions {
    display: flex; gap: 12px; flex-wrap: wrap;
    margin-top: 8px; padding-top: 20px;
    border-top: 1px dashed var(--border);
  }
  .talent-detail-actions .btn { flex: 1; min-width: 140px; }

  .talent-detail-gallery { margin-top: 56px; animation: fadeUp .8s .3s cubic-bezier(.2,.8,.2,1) both; }
  .talent-detail-gallery-head { display: flex; align-items: center; gap: 16px; margin-bottom: 22px; }
  .talent-detail-gallery-head h4 {
    font-size: .82rem; font-weight: 800; letter-spacing: 1.4px;
    text-transform: uppercase; color: var(--gold-dark); white-space: nowrap;
  }
  .talent-detail-gallery-head::after {
    content: ""; flex: 1; height: 1px;
    background: linear-gradient(90deg, var(--border), transparent);
  }

  .talent-detail-gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
  }
  .talent-detail-gallery-item {
    position: relative; aspect-ratio: 4 / 3; border-radius: 16px; overflow: hidden;
    background: var(--dark); border: 1px solid var(--border); cursor: pointer;
    box-shadow: var(--shadow);
    transition: transform .45s cubic-bezier(.2,.8,.2,1), box-shadow .45s ease, border-color .45s ease;
    opacity: 0; transform: scale(.92) translateY(20px);
    animation: popIn .65s cubic-bezier(.2,.8,.2,1) forwards;
  }
  .talent-detail-gallery-item:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: var(--shadow-lg); border-color: var(--gold);
  }
  .talent-detail-gallery-item img {
    width: 100%; height: 100%; object-fit: cover;
    transition: transform .8s cubic-bezier(.2,.8,.2,1), filter .5s ease;
  }
  .talent-detail-gallery-item:hover img { transform: scale(1.10); filter: brightness(1.06) saturate(1.12); }
  .talent-detail-gallery-item::after {
    content: ""; position: absolute; inset: 0;
    background: linear-gradient(180deg, transparent 55%, rgba(42,27,61,.75) 100%);
    opacity: 0; transition: opacity .4s ease; pointer-events: none;
  }
  .talent-detail-gallery-item:hover::after { opacity: 1; }
  .talent-detail-gallery-item .gallery-tag {
    position: absolute; left: 14px; bottom: 14px; z-index: 2;
    padding: 6px 12px; border-radius: 999px;
    background: rgba(201,162,39,.95); color: var(--dark);
    font-size: .72rem; font-weight: 700; letter-spacing: .3px;
    opacity: 0; transform: translateY(8px);
    transition: opacity .4s ease, transform .4s ease;
  }
  .talent-detail-gallery-item:hover .gallery-tag { opacity: 1; transform: translateY(0); }

  /* ---------- FAQ ---------- */
  .faq { background: var(--light); }
  .faq-list { max-width: 800px; margin: 0 auto; }
  .faq-item { background:#fff; border:1px solid var(--border); border-radius: var(--radius);
    margin-bottom:14px; overflow: hidden;
    transition: box-shadow .25s, border-color .25s, transform .25s; }
  .faq-item:hover { box-shadow: var(--shadow); border-color: var(--gold-light); transform: translateX(4px); }
  .faq-item[open] { border-color: var(--gold); }
  .faq-item summary { padding:20px 24px; font-weight:700; font-size:1rem; cursor:pointer;
    list-style:none; display:flex; justify-content:space-between; align-items:center; gap:16px; }
  .faq-item summary::-webkit-details-marker { display: none; }
  .faq-item summary::after { content:"+"; font-size:1.6rem; color: var(--gold);
    font-weight:400; transition: transform .25s; line-height:1; }
  .faq-item[open] summary::after { transform: rotate(45deg); }
  .faq-item p { padding: 0 24px 22px; color: var(--gray); font-size:0.95rem;
    animation: fadeUp .35s ease; }

  /* ---------- CTA FINAL ---------- */
  .cta-final { background: linear-gradient(135deg, var(--dark), var(--dark-2) 40%, var(--gold-deep));
    background-size: 200% 200%; animation: gradientShift 8s ease infinite;
    color:#fff; text-align:center; position: relative; }
  .cta-final::before { content:""; position:absolute; top:0; left:0; right:0; height:4px;
    background: linear-gradient(90deg, var(--gold-deep), var(--gold-light), var(--gold-deep)); }
  .cta-final h2 { font-size: clamp(1.6rem, 3vw, 2.3rem); font-weight:800;
    margin-bottom:14px; color:#fff; }
  .cta-final p { opacity:0.92; margin-bottom:32px; max-width:520px;
    margin-left: auto; margin-right: auto; }
  .cta-final .btn-primary { background: var(--gold); color: var(--dark);
    padding:16px 40px; font-size:1.05rem; }
  .cta-final .btn-primary:hover { background: #fff; color: var(--gold-deep); transform: translateY(-2px); }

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
    .search-bar { grid-template-columns: 1fr 1fr; }
    .search-bar .btn-primary { grid-column: span 2; }
    .search-field { border-right:none; border-bottom:1px solid var(--border); }
    .search-field:last-of-type { border-bottom:none; }
    .footer-grid { grid-template-columns: 1fr 1fr; }
    .actor-card { grid-template-columns: 1fr; min-height: 0; }
    .actor-media { height: 240px; }
    .actor-body { padding: 34px 28px 38px; }
    .prestations-grid { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
  }
  @media (max-width: 860px) {
    .media-content { padding: 34px 30px; }
    .media-content p { font-size:.94rem; }
    .slider-btn { width:48px; height:48px; font-size:1.5rem; }
    .talent-detail-panel { grid-template-columns: 1fr; }
    .talent-detail-media { min-height: 260px; height: 260px; }
    .talent-detail-body { padding: 32px 26px 28px; }
    .talent-detail { padding: 56px 0; }
  }
  @media (max-width: 700px) {
    .media-slider { padding: 0 16px; }
    .media-frame { aspect-ratio: 4 / 5; }
    .media-content { padding: 28px 24px; max-width: 100%; }
    .media-content h3 { font-size: 1.3rem; }
    .media-content p { font-size: .9rem; margin-bottom: 12px; }
    .media-badge { top:14px; left:14px; padding:7px 14px; font-size:.74rem; }
    .media-sound { top:14px; right:14px; width:38px; height:38px; font-size:.9rem; }
    .media-provider { font-size:.78rem; padding:6px 14px 6px 6px; }
    .media-provider .p-avatar { width:28px; height:28px; font-size:.75rem; }
    .slider-btn { width:42px; height:42px; font-size:1.35rem; }
    .slider-prev { left:10px; }
    .slider-next { right:10px; }
    .dot.active { width:44px; }
    .gallery-filters { margin-top: -14px; gap:8px; }
    .filter-chip { padding:7px 14px; font-size:.8rem; }
    .prestations-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .presta-overlay { padding: 18px; }
    .presta-overlay h3 { font-size: 1.05rem; }
    .presta-overlay p { font-size: .82rem; }
    .presta-icon { width: 40px; height: 40px; font-size: 1.15rem; }
    .talent-detail-gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .talent-tab { padding: 8px 16px; font-size: .82rem; }
    .media-link { padding: 8px 16px; font-size: .8rem; }
  }
  @media (max-width: 600px) {
    .search-bar { grid-template-columns: 1fr; }
    .hero { padding: 56px 0 72px; }
    .hero-stats { gap:24px; }
    .nav-actions .btn-ghost { display: none; }
    .footer-grid { grid-template-columns: 1fr; }
    section { padding: 56px 0; }
    .media-viewport { border-radius: 18px; }
    .talent-detail-actions { flex-direction: column; }
    .talent-detail-actions .btn { width: 100%; }
  }
  @media (max-width: 480px) {
    .prestations-grid { grid-template-columns: 1fr; }
    .presta-card { aspect-ratio: 16 / 10; }
    .suggestions { padding: 22px 18px; }
    .talent-detail-gallery-grid { grid-template-columns: 1fr; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: .01ms !important;
      animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
    body.js .reveal { opacity: 1; transform: none; }
    .media-slide [data-anim] { opacity: 1 !important; }
    .actor-body > * { opacity: 1 !important; transform: none !important; }
    .talent-detail-gallery-item,
    .talent-detail-list li,
    .talent-detail-price { opacity: 1 !important; transform: none !important; }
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
     <!--  <li><a href="detail.php">Détails</a></li> -->
     
    </ul>
    <?php
     if (!isset($_SESSION['user_client'])) {
    
     echo' <div class="nav-actions">
      <a href="login.php" class="btn btn-ghost">Connexion</a>
      <a href="inscription.php" class="btn btn-primary">Créer un compte</a>
    </div>';
}
if (isset($_SESSION['user_client'])) { 
  echo'  <div class="nav-actions">
      <a href="profil.php" class="btn btn-primary">Mon PRofil</a>
    </div>';
  
  
    
}
?>
    
  </div>
</header>

</body>
</html>