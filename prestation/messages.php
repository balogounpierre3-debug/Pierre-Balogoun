<?php
/* ============================================================
   messages.php — CÔTÉ PRESTATAIRE  (à placer dans le dossier prestataire)
   - Discussion avec le client
   - Boutons Valider / Rejeter (reservation.statut_demande)
   - AUCUN paiement ici : seul le client paie (messages.php côté client)
   ============================================================ */
$page_title = 'Messages';

session_start();

require_once __DIR__ . '/../include/connect.php';
$inscrit = $inscrit ?? $bdd ?? null;
if (!($inscrit instanceof PDO)) die('Connexion base de données introuvable.');

if (empty($_SESSION['connecte']) || empty($_SESSION['user_id'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: connexion.php'); exit;
}
$currentUserId = (int)$_SESSION['user_id'];   // = prestataire_id

/* ---------- Auto-détection des colonnes ---------- */
function tableColumns(PDO $pdo, string $table): array {
    $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $stmt->execute([$table]);
    return array_column($stmt->fetchAll(), 'COLUMN_NAME');
}
$convCols = tableColumns($inscrit, 'conversations');
$msgCols  = tableColumns($inscrit, 'messages');
if (!$convCols) die("La table 'conversations' n'existe pas.");
if (!$msgCols)  die("La table 'messages' n'existe pas.");

$CLIENT_COL = null;
foreach (['utilisateurs_id','client_id','utilisateur_id','user_id','client','utilisateur'] as $c) {
    if (in_array($c, $convCols, true)) { $CLIENT_COL = $c; break; }
}
if (!$CLIENT_COL) die("Colonne 'client' introuvable.");
$PRO_COL = null;
foreach (['prestataire_id','provider_id','prestataire'] as $c) {
    if (in_array($c, $convCols, true)) { $PRO_COL = $c; break; }
}
if (!$PRO_COL) die("Colonne 'prestataire' introuvable.");
$AUTHOR_COL = null;
foreach (['utilisateurs_id','expediteur_id','auteur_id','sender_id','user_id','utilisateur_id','prestataire_id'] as $c) {
    if (in_array($c, $msgCols, true)) { $AUTHOR_COL = $c; break; }
}
if (!$AUTHOR_COL) die("Colonne 'auteur' introuvable.");
$LU_COL = in_array('lu', $msgCols, true) ? 'lu' : null;

/* ---------- Helpers ---------- */
function postMessage(PDO $pdo, string $authorCol, int $convId, int $proId, int $authorId, string $text): void {
    $pdo->prepare("INSERT INTO messages (conversation_id, prestataire_id, $authorCol, contenu) VALUES (?,?,?,?)")
        ->execute([$convId, $proId, $authorId, $text]);
    $pdo->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);
}
/** Conversation + réservation, uniquement si elle appartient à CE prestataire. */
function loadConv(PDO $pdo, string $clientCol, string $proCol, int $convId, int $proId): ?array {
    $s = $pdo->prepare("
        SELECT c.id AS conv_id, c.$clientCol AS client_id, c.$proCol AS pro_id, c.reservation_id,
               r.statut, r.statut_demande, r.paye, r.prix_base
        FROM conversations c
        LEFT JOIN reservation r ON r.id = c.reservation_id
        WHERE c.id = ? AND c.$proCol = ? LIMIT 1");
    $s->execute([$convId, $proId]);
    return $s->fetch() ?: null;
}
function stateFromRow(array $row): array {
    return [
        'has'            => !empty($row['reservation_id']),
        'reservation_id' => (int)($row['reservation_id'] ?? 0),
        'statut'         => (string)($row['statut'] ?? ''),
        'statut_demande' => (string)($row['statut_demande'] ?? 'en_attente'),
        'paye'           => (int)($row['paye'] ?? 0),
        'montant'        => (float)($row['prix_base'] ?? 0),
    ];
}

/* ------------------------------------------------------------
   Création auto de conversation depuis ?reservation=<id>
   (appelé par reservations.php après acceptation)
   ------------------------------------------------------------ */
if (!empty($_GET['reservation']) && empty($_GET['conv'])) {
    $rid = (int)$_GET['reservation'];
    $st = $inscrit->prepare('SELECT * FROM reservation WHERE id = ? AND prestataire_id = ? LIMIT 1');
    $st->execute([$rid, $currentUserId]);
    $resa = $st->fetch();

    if ($resa && in_array($resa['statut'], ['confirmee', 'en_cours', 'terminee'], true)) {
        $stC = $inscrit->prepare('SELECT id, prenom, nom FROM utilisateurs WHERE email = ? LIMIT 1');
        $stC->execute([$resa['email'] ?? '']);
        $client = $stC->fetch();

        if ($client) {
            $stConv = $inscrit->prepare('SELECT id FROM conversations WHERE reservation_id = ? AND prestataire_id = ? LIMIT 1');
            $stConv->execute([$rid, $currentUserId]);
            $convId = (int)$stConv->fetchColumn();

            if (!$convId) {
                $sujet = trim(($resa['type_evenement'] ?? 'Réservation') . ' — ' . $client['prenom'] . ' ' . $client['nom']);
                $inscrit->prepare("INSERT INTO conversations (reservation_id, $CLIENT_COL, $PRO_COL, sujet) VALUES (?,?,?,?)")
                        ->execute([$rid, $client['id'], $currentUserId, $sujet]);
                $convId = (int)$inscrit->lastInsertId();

                $texte = "Bonjour " . $client['prenom'] . ",\n\n"
                       . "Votre réservation est bien confirmée. Je vous remercie pour votre confiance "
                       . "et reste à votre disposition pour préparer votre événement.\n\n"
                       . "N'hésitez pas à me répondre ici pour toute question.\n\n"
                       . "Bien à vous.";
                postMessage($inscrit, $AUTHOR_COL, $convId, $currentUserId, $currentUserId, $texte);
            }
            while (ob_get_level()) { ob_end_clean(); }
            header('Location: messages.php?conv=' . $convId);
            exit;
        }
    }
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: messages.php'); exit;
}

/* ---------- Conversations du prestataire ---------- */
$nonLusSql = $LU_COL
    ? "AND m.$LU_COL = 0 AND m.$AUTHOR_COL <> :uid_lu"
    : "AND m.$AUTHOR_COL <> :uid_lu";
$sql = "
    SELECT c.id, c.sujet, c.reservation_id, c.updated_at,
           u.id AS other_id, u.prenom, u.nom,
           (SELECT contenu FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) AS last_msg,
           (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) AS last_at,
           (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id $nonLusSql) AS non_lus
    FROM conversations c
    JOIN utilisateurs u ON u.id = c.$CLIENT_COL
    WHERE c.$PRO_COL = :uid_pro
    ORDER BY c.updated_at DESC";
$stmt = $inscrit->prepare($sql);
$stmt->execute(['uid_lu' => $currentUserId, 'uid_pro' => $currentUserId]);
$conversations = $stmt->fetchAll();

/* ---------- AJAX ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $action = $_POST['action'];
        $convId = (int)($_POST['conversation_id'] ?? 0);

        if ($action === 'send') {
            $text = trim($_POST['contenu'] ?? '');
            if (!$convId || $text === '') throw new Exception('Message vide');
            $conv = loadConv($inscrit, $CLIENT_COL, $PRO_COL, $convId, $currentUserId);
            if (!$conv) throw new Exception('Conversation introuvable');
            postMessage($inscrit, $AUTHOR_COL, $convId, $currentUserId, $currentUserId, $text);
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'fetch') {
            $conv = loadConv($inscrit, $CLIENT_COL, $PRO_COL, $convId, $currentUserId);
            if (!$conv) throw new Exception('Conversation introuvable');
            $stmt = $inscrit->prepare("
                SELECT m.id, m.$AUTHOR_COL AS author_id, m.contenu, m.created_at
                FROM messages m WHERE m.conversation_id = ? ORDER BY m.created_at ASC");
            $stmt->execute([$convId]);
            $msgs = $stmt->fetchAll();
            if ($LU_COL) {
                $inscrit->prepare("UPDATE messages SET $LU_COL = 1 WHERE conversation_id = ? AND $AUTHOR_COL <> ?")
                        ->execute([$convId, $currentUserId]);
            }
            echo json_encode(['success' => true, 'messages' => $msgs, 'state' => stateFromRow($conv)]);
        }
        elseif ($action === 'decision') {
            $decision = (string)($_POST['decision'] ?? '');
            if (!in_array($decision, ['acceptee', 'refusee'], true)) throw new Exception('Décision invalide');
            $conv = loadConv($inscrit, $CLIENT_COL, $PRO_COL, $convId, $currentUserId);
            if (!$conv || !$conv['reservation_id']) throw new Exception('Conversation introuvable');
            if ((int)$conv['paye'] === 1) throw new Exception('Le paiement a déjà été effectué.');
            if ($conv['statut'] !== 'confirmee') throw new Exception("Cette réservation n'est plus modifiable.");

            if ($conv['statut_demande'] !== $decision) {
                $inscrit->prepare('UPDATE reservation SET statut_demande = ? WHERE id = ?')
                        ->execute([$decision, (int)$conv['reservation_id']]);
                $txt = $decision === 'acceptee'
                    ? "✅ Le prestataire a validé la demande. Le client peut maintenant procéder au paiement."
                    : "❌ Le prestataire a rejeté la demande.";
                postMessage($inscrit, $AUTHOR_COL, $convId, $currentUserId, $currentUserId, $txt);
            }
            $conv = loadConv($inscrit, $CLIENT_COL, $PRO_COL, $convId, $currentUserId);
            echo json_encode(['success' => true, 'state' => stateFromRow($conv)]);
        }
        else throw new Exception('Action inconnue');
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } catch (Throwable $e) {
        error_log('[messages prestataire FATAL] ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    }
    exit;
}

require __DIR__ . '/header.php';
?>

<style>
  .chat { display: grid; grid-template-columns: 340px minmax(0, 1fr); overflow: hidden; height: calc(100vh - var(--top-h) - 170px); min-height: 520px; }
  .chat-list { border-right: 1px solid var(--border); display: flex; flex-direction: column; min-height: 0; }
  .chat-list-head { padding: 16px; border-bottom: 1px solid var(--border); display: grid; gap: 12px; }
  .chat-list-head h3 { font-size: 1rem; font-weight: 800; display: flex; align-items: center; justify-content: space-between; }
  .chat-list-head .tot { background: var(--gold); color: var(--dark); border-radius: 999px; font-size: .7rem; font-weight: 800; padding: 2px 9px; }
  .chat-list-head input { width: 100%; height: 38px; border: 1px solid var(--border); border-radius: 10px; background: var(--light); padding: 0 12px; font-size: .86rem; color: var(--dark); }
  .chat-list-head input:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .convs { overflow-y: auto; flex: 1; }
  .conv { width: 100%; display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 12px; align-items: center; text-align: left;
    padding: 14px 16px; border: none; border-bottom: 1px solid var(--border); background: #fff; cursor: pointer; transition: background .2s ease; color: inherit; }
  .conv:hover { background: var(--light); }
  .conv.active { background: var(--champagne); box-shadow: inset 4px 0 0 var(--gold); }
  .av { width: 44px; height: 44px; border-radius: 50%; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: .95rem; flex-shrink: 0; }
  .conv h4 { font-size: .9rem; font-weight: 700; }
  .conv p { font-size: .8rem; color: var(--gray); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .conv.unread h4, .conv.unread p { color: var(--dark); font-weight: 800; }
  .conv-side { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; }
  .conv-side .time { font-size: .7rem; color: var(--gray); white-space: nowrap; }
  .conv-side .pill { background: var(--gold); color: var(--dark); border-radius: 999px; font-size: .68rem; font-weight: 800; min-width: 20px; padding: 1px 7px; text-align: center; }
  .no-conv { padding: 40px 16px; text-align: center; color: var(--gray); font-size: .88rem; }

  .thread { display: flex; flex-direction: column; min-width: 0; min-height: 0; background: var(--light); }
  .thread-head { display: flex; align-items: center; gap: 12px; padding: 12px 18px; background: #fff; border-bottom: 1px solid var(--border); flex-wrap: wrap; }
  .thread-head .av { width: 40px; height: 40px; font-size: .85rem; }
  .thread-head .who2 { flex: 1; min-width: 140px; }
  .thread-head h3 { font-size: .95rem; font-weight: 800; }
  .thread-head small { font-size: .76rem; color: var(--gray); display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .back-btn { display: none; width: 38px; height: 38px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: 1rem; flex-shrink: 0; }
  .mini-btn { height: 34px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark); font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; white-space: nowrap; display: inline-flex; align-items: center; }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }

  .dec-btn { height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid var(--border); font-family: inherit; font-size: .8rem; font-weight: 800; cursor: pointer; transition: all .2s ease; white-space: nowrap; }
  .dec-ok { background: var(--gold); border-color: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .dec-ok:hover:not(:disabled) { background: var(--dark); color: var(--gold-light); border-color: var(--dark); }
  .dec-ko { background: #fff; color: #B91C1C; }
  .dec-ko:hover:not(:disabled) { background: #FEF2F2; border-color: #DC2626; }
  .dec-btn:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
  .dec-btn[hidden] { display: none; }

  .st-bar { display: none; padding: 10px 18px; font-size: .84rem; font-weight: 700; border-bottom: 1px solid var(--border); }
  .st-bar.show { display: block; }
  .st-bar.st-wait { background: var(--champagne); color: var(--gold-deep); }
  .st-bar.st-pay  { background: rgba(201,162,39,.18); color: var(--gold-deep); }
  .st-bar.st-ok   { background: rgba(16,185,129,.12); color: #047857; }
  .st-bar.st-ko   { background: rgba(220,38,38,.08); color: #B91C1C; }

  .msgs { flex: 1; overflow-y: auto; padding: 20px 18px; display: flex; flex-direction: column; gap: 8px; scroll-behavior: smooth; }
  .day { align-self: center; font-size: .72rem; font-weight: 700; color: var(--gray); background: #fff; border: 1px solid var(--border); border-radius: 999px; padding: 3px 12px; margin: 8px 0; }
  .bubble { max-width: min(72%, 520px); padding: 10px 14px; border-radius: 16px; font-size: .9rem; line-height: 1.45; word-wrap: break-word; overflow-wrap: anywhere; white-space: pre-wrap; box-shadow: 0 2px 8px rgba(42,27,61,.05); }
  .bubble small { display: block; margin-top: 4px; font-size: .68rem; opacity: .7; text-align: right; }
  .bubble.other { align-self: flex-start; background: #fff; border: 1px solid var(--border); border-bottom-left-radius: 4px; }
  .bubble.me { align-self: flex-end; background: linear-gradient(135deg, var(--dark), var(--dark-2)); color: #fff; border-bottom-right-radius: 4px; }
  .bubble.me small { color: var(--gold-light); opacity: .9; }

  .quick { display: flex; gap: 8px; padding: 10px 18px 0; overflow-x: auto; scrollbar-width: none; background: var(--light); }
  .quick::-webkit-scrollbar { display: none; }
  .quick button { flex-shrink: 0; border: 1px solid var(--gold); background: #fff; color: var(--gold-deep); border-radius: 999px; padding: 6px 12px; font-size: .76rem; font-weight: 700; cursor: pointer; transition: all .2s ease; }
  .quick button:hover { background: var(--gold); color: var(--dark); }

  .composer { display: flex; gap: 10px; align-items: flex-end; padding: 12px 18px 16px; background: var(--light); }
  .composer textarea { flex: 1; resize: none; max-height: 120px; min-height: 44px; padding: 11px 14px; border: 1px solid var(--border); border-radius: 22px; background: #fff; font-family: inherit; font-size: .92rem; color: var(--dark); line-height: 1.35; }
  .composer textarea:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .send { width: 44px; height: 44px; border-radius: 50%; border: none; background: var(--gold); color: var(--dark); font-size: 1.1rem; cursor: pointer; box-shadow: var(--gold-shadow); transition: all .2s ease; flex-shrink: 0; }
  .send:hover:not(:disabled) { background: var(--dark); color: var(--gold-light); transform: translateY(-2px); }
  .send:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
  .placeholder { margin: auto; text-align: center; color: var(--gray); padding: 30px; }
  .placeholder .big { font-size: 2.6rem; display: block; margin-bottom: 8px; }

  @media (max-width: 1100px) { .chat { grid-template-columns: 290px minmax(0, 1fr); } }
  @media (max-width: 820px) {
    .chat { grid-template-columns: 1fr; height: calc(100vh - var(--top-h) - 150px); min-height: 460px; }
    .chat .thread { display: none; }
    .chat.show-thread .chat-list { display: none; }
    .chat.show-thread .thread { display: flex; }
    .chat-list { border-right: none; }
    .back-btn { display: inline-grid; place-items: center; }
    .bubble { max-width: 86%; }
    .thread-head { padding: 10px 12px; }
    .msgs { padding: 16px 12px; }
    .quick { padding: 10px 12px 0; }
    .composer { padding: 10px 12px 14px; }
    .mini-btn .lbl { display: none; }
  }
</style>

<div class="page-title">
  <h1>Messages</h1>
  <div class="crumbs">Cérémonia › <b>Messages</b></div>
</div>

<section class="card chat" id="chat">
  <aside class="chat-list" aria-label="Conversations">
    <div class="chat-list-head">
      <h3>Conversations <span class="tot" id="totUnread">0</span></h3>
      <input type="search" id="fSearch" placeholder="Rechercher un client…">
    </div>
    <div class="convs" id="convs"></div>
  </aside>
  <section class="thread" id="thread" aria-live="polite"></section>
</section>

<?php
ob_start(); ?>
(function () {
  var conversations = <?= json_encode($conversations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var CURRENT_USER_ID = <?= (int)$currentUserId ?>;
  var urlConv = (new URLSearchParams(window.location.search)).get('conv');
  var initialConvId = urlConv ? parseInt(urlConv, 10) : null;
  var activeId = null, pollTimer = null, curState = null;

  var QUICK = [
    'Bonjour, merci pour votre message !',
    'Je reviens vers vous très vite.',
    'Pouvez-vous me préciser le nombre d’invités ?',
    'Je vous envoie le devis aujourd’hui.'
  ];

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s || '').replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function money(n) { return Number(n).toLocaleString('fr-FR') + ' FCFA'; }
  function byId(id) { return conversations.filter(function (c) { return c.id == id; })[0]; }
  function isMobile() { return window.innerWidth <= 820; }
  function initials(p, n) { return ((p || ' ')[0] + (n || ' ')[0]).toUpperCase(); }
  function colorFromName(name) {
    var colors = ['#C9A227','#2A1B3D','#8A6F26','#3E2A5A','#5A3E7A','#7A3E5A'];
    var h = 0; for (var i = 0; i < name.length; i++) h = name.charCodeAt(i) + ((h << 5) - h);
    return colors[Math.abs(h) % colors.length];
  }
  function fmtDate(s) {
    if (!s) return '';
    var d = new Date(s.replace(' ', 'T')), now = new Date(), diff = (now - d) / 1000;
    if (diff < 86400 && d.getDate() === now.getDate()) return 'Aujourd’hui';
    if (diff < 172800) return 'Hier';
    if (diff < 604800) return 'Il y a ' + Math.floor(diff/86400) + ' j';
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
  }
  function fmtTime(s) { if (!s) return ''; var d = new Date(s.replace(' ', 'T')); return ('0'+d.getHours()).slice(-2) + ':' + ('0'+d.getMinutes()).slice(-2); }

  function post(params, cb) {
    var fd = new FormData();
    Object.keys(params).forEach(function (k) { fd.append(k, params[k]); });
    fetch(window.location.href, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(cb)
      .catch(function () { cb({ success: false, error: 'Erreur réseau' }); });
  }
  function loadMessages(convId, cb) {
    post({ action: 'fetch', conversation_id: convId }, function (d) { cb(d.success ? d.messages : [], d.success ? d.state : null); });
  }

  function renderList() {
    var q = $('fSearch').value.trim().toLowerCase();
    var total = conversations.reduce(function (s, c) { return s + parseInt(c.non_lus || 0); }, 0);
    $('totUnread').textContent = total;
    var list = conversations.filter(function (c) { return !q || ((c.prenom + ' ' + c.nom + ' ' + (c.sujet || '')).toLowerCase().indexOf(q) > -1); });
    if (!list.length) { $('convs').innerHTML = '<div class="no-conv">Aucune conversation trouvée.<br>Acceptez une réservation pour démarrer un échange.</div>'; return; }
    $('convs').innerHTML = list.map(function (c) {
      var name = (c.prenom || '') + ' ' + (c.nom || '');
      return '<button type="button" class="conv' + (c.id == activeId ? ' active' : '') + (parseInt(c.non_lus) ? ' unread' : '') + '" data-id="' + c.id + '">' +
        '<span class="av" style="background:' + colorFromName(name) + '">' + esc(initials(c.prenom, c.nom)) + '</span>' +
        '<span style="min-width:0"><h4>' + esc(name) + '</h4><p>' + esc(c.last_msg || 'Aucun message') + '</p></span>' +
        '<span class="conv-side"><span class="time">' + esc(c.last_at ? fmtDate(c.last_at) : '') + '</span>' + (parseInt(c.non_lus) ? '<span class="pill">' + c.non_lus + '</span>' : '') + '</span>' +
      '</button>';
    }).join('');
  }
  $('convs').addEventListener('click', function (e) { var b = e.target.closest('.conv'); if (b) openConv(parseInt(b.getAttribute('data-id'), 10)); });
  $('fSearch').addEventListener('input', renderList);

  /* ---------- État + Valider / Rejeter ---------- */
  function applyState(st) {
    curState = st;
    var bar = $('stBar'), ok = $('btnOk'), ko = $('btnKo');
    if (!bar || !ok || !ko) return;
    bar.className = 'st-bar'; bar.textContent = '';
    if (!st || !st.has) { ok.hidden = true; ko.hidden = true; return; }
    if (st.paye === 1) {
      ok.hidden = true; ko.hidden = true;
      bar.className = 'st-bar show st-ok';
      bar.textContent = '✅ Paiement reçu du client (' + money(st.montant) + ') — réservation en cours';
      return;
    }
    var finished = st.statut !== 'confirmee';
    ok.hidden = finished; ko.hidden = finished;
    ok.disabled = st.statut_demande === 'acceptee';
    ko.disabled = st.statut_demande === 'refusee';
    if (finished) return;
    if (st.statut_demande === 'acceptee') {
      bar.className = 'st-bar show st-pay';
      bar.textContent = '⏳ Demande validée — en attente du paiement du client (' + money(st.montant) + ')';
    } else if (st.statut_demande === 'refusee') {
      bar.className = 'st-bar show st-ko'; bar.textContent = '❌ Demande rejetée';
    } else {
      bar.className = 'st-bar show st-wait'; bar.textContent = '⏳ En attente de validation — validez ou rejetez cette demande';
    }
  }
  function decide(decision) {
    if (!activeId) return;
    if (decision === 'refusee' && !confirm('Rejeter cette demande ?')) return;
    post({ action: 'decision', conversation_id: activeId, decision: decision }, function (res) {
      if (res.success) {
        applyState(res.state);
        loadMessages(activeId, function (msgs, st) { renderThread(msgs, st); });
      } else alert('Erreur : ' + (res.error || 'action impossible'));
    });
  }

  function renderThread(msgs, st) {
    var c = byId(activeId), t = $('thread');
    if (st) curState = st;
    if (!c) { t.innerHTML = '<div class="placeholder"><span class="big">💬</span>Sélectionnez une conversation pour afficher les messages.</div>'; return; }
    var name = (c.prenom || '') + ' ' + (c.nom || '');
    var html = '', prevDay = '';
    (msgs || []).forEach(function (m) {
      var dayLabel = fmtDate(m.created_at);
      if (dayLabel !== prevDay) { html += '<div class="day">' + esc(dayLabel) + '</div>'; prevDay = dayLabel; }
      var mine = parseInt(m.author_id) === CURRENT_USER_ID;
      html += '<div class="bubble ' + (mine ? 'me' : 'other') + '">' + esc(m.contenu) + '<small>' + esc(fmtTime(m.created_at)) + '</small></div>';
    });
    t.innerHTML =
      '<div class="thread-head">' +
        '<button type="button" class="back-btn" id="backBtn" aria-label="Retour">←</button>' +
        '<span class="av" style="background:' + colorFromName(name) + '">' + esc(initials(c.prenom, c.nom)) + '</span>' +
        '<div class="who2"><h3>' + esc(name) + '</h3><small>' + esc(c.sujet || 'Conversation') + (c.reservation_id ? ' · RES-' + esc(c.reservation_id) : '') + '</small></div>' +
        '<button type="button" class="dec-btn dec-ok" id="btnOk" hidden>✔ Valider</button>' +
        '<button type="button" class="dec-btn dec-ko" id="btnKo" hidden>✖ Rejeter</button>' +
      '</div>' +
      '<div class="st-bar" id="stBar"></div>' +
      '<div class="msgs" id="msgs">' + (html || '<div class="placeholder">Aucun message pour le moment.</div>') + '</div>' +
      '<div class="quick" id="quick">' + QUICK.map(function (q) { return '<button type="button">' + esc(q) + '</button>'; }).join('') + '</div>' +
      '<form class="composer" id="composer">' +
        '<textarea id="txt" rows="1" placeholder="Écrire un message…" aria-label="Votre message"></textarea>' +
        '<button type="submit" class="send" id="sendBtn" aria-label="Envoyer" disabled>➤</button>' +
      '</form>';

    applyState(curState);
    $('btnOk').addEventListener('click', function () { decide('acceptee'); });
    $('btnKo').addEventListener('click', function () { decide('refusee'); });

    var box = $('msgs'); box.scrollTop = box.scrollHeight;
    var txt = $('txt'), btn = $('sendBtn');
    function sync() { btn.disabled = !txt.value.trim(); txt.style.height = 'auto'; txt.style.height = Math.min(txt.scrollHeight, 120) + 'px'; }
    txt.addEventListener('input', sync);
    txt.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); $('composer').requestSubmit(); } });
    $('composer').addEventListener('submit', function (e) {
      e.preventDefault();
      var v = txt.value.trim(); if (!v) return;
      btn.disabled = true;
      post({ action: 'send', conversation_id: activeId, contenu: v }, function (res) {
        if (res.success) {
          txt.value = ''; sync();
          loadMessages(activeId, renderThread);
          var c2 = byId(activeId);
          if (c2) { c2.last_msg = v; c2.last_at = new Date().toISOString().slice(0,19).replace('T',' '); }
          renderList();
        } else { alert('Erreur : ' + (res.error || 'envoi impossible')); btn.disabled = false; }
      });
    });
    $('quick').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; txt.value = b.textContent; sync(); txt.focus(); });
    $('backBtn').addEventListener('click', function () { $('chat').classList.remove('show-thread'); });
  }

  function openConv(id) {
    activeId = id;
    var c = byId(id); if (c) c.non_lus = 0;
    curState = null;
    renderList();
    $('thread').innerHTML = '<div class="placeholder">Chargement…</div>';
    loadMessages(id, function (msgs, st) { renderThread(msgs, st); if (isMobile()) $('chat').classList.add('show-thread'); });
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(function () {
      if (activeId === id && document.visibilityState === 'visible') {
        loadMessages(id, function (msgs, st) {
          if (activeId !== id) return;
          var box = $('msgs'); if (!box) return;
          if (st && JSON.stringify(st) !== JSON.stringify(curState)) applyState(st);
          if (msgs.length !== box.querySelectorAll('.bubble').length) {
            var atBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 60;
            renderThread(msgs, st);
            if (atBottom) { var b = $('msgs'); b.scrollTop = b.scrollHeight; }
          }
        });
      }
    }, 4000);
  }

  renderList();
  if (initialConvId && byId(initialConvId)) openConv(initialConvId);
  else if (!isMobile() && conversations.length) {
    var first = conversations.filter(function (c) { return parseInt(c.non_lus); })[0] || conversations[0];
    openConv(first.id);
  } else renderThread([]);

  window.addEventListener('resize', function () {
    if (!isMobile()) $('chat').classList.remove('show-thread');
    else if (activeId) $('chat').classList.add('show-thread');
  });
})();
<?php
$page_script = ob_get_clean();
require __DIR__ . '/footer.php';