<?php
/* ============================================================
   messages.php — Messagerie côté PRESTATAIRE
   - Accepter → statut_demande='acceptee'
   - Refuser  → statut_demande='refusee' + masque côté client
   ============================================================ */
$page_title = 'Messages';

session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/messages_error.log');

// --- Connexion BDD AVANT header.php (permet les redirections) ---
try {
    $inscrit = new PDO(
        'mysql:host=127.0.0.1;dbname=ceremonie;charset=utf8mb4',
        'root', '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Erreur BDD : ' . $e->getMessage());
}

/* ---------- Auto-détection des colonnes ---------- */
if (!function_exists('tableColumns')) {
    function tableColumns(PDO $pdo, string $table): array {
        $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $stmt->execute([$table]);
        return array_column($stmt->fetchAll(), 'COLUMN_NAME');
    }
}

$convCols = tableColumns($inscrit, 'conversations');
$msgCols  = tableColumns($inscrit, 'messages');
$resaCols = tableColumns($inscrit, 'reservation');
if (!$convCols) die("La table 'conversations' n'existe pas.");
if (!$msgCols)  die("La table 'messages' n'existe pas.");

/* ---------- Migration douce ---------- */
foreach ([
    ['reservation',  'statut_demande', "ALTER TABLE reservation ADD COLUMN statut_demande ENUM('en_attente','acceptee','refusee') DEFAULT 'en_attente'"],
    ['reservation',  'paye',           "ALTER TABLE reservation ADD COLUMN paye TINYINT(1) DEFAULT 0"],
    ['reservation',  'paye_le',        "ALTER TABLE reservation ADD COLUMN paye_le DATETIME NULL"],
    ['reservation',  'fedapay_txid',   "ALTER TABLE reservation ADD COLUMN fedapay_txid VARCHAR(64) NULL"],
    ['conversations','masquee_client', "ALTER TABLE conversations ADD COLUMN masquee_client TINYINT(1) DEFAULT 0"],
    ['conversations','masquee_pro',    "ALTER TABLE conversations ADD COLUMN masquee_pro    TINYINT(1) DEFAULT 0"],
] as $mig) {
    [$tbl, $col, $sql] = $mig;
    $cols = ($tbl === 'reservation') ? $resaCols : $convCols;
    if (!in_array($col, $cols, true)) {
        try {
            $inscrit->exec($sql);
            if ($tbl === 'reservation') $resaCols[] = $col; else $convCols[] = $col;
        } catch (Throwable $e) { error_log('[messages migrate] ' . $e->getMessage()); }
    }
}

/* ---------- Détection colonnes clés ---------- */
$CLIENT_COL = null;
foreach (['utilisateurs_id','client_id','utilisateur_id','user_id','client','utilisateur'] as $c) {
    if (in_array($c, $convCols, true)) { $CLIENT_COL = $c; break; }
}
if (!$CLIENT_COL) die("Colonne 'client' introuvable. Vues : " . implode(', ', $convCols));

$PRO_COL = null;
foreach (['prestataire_id','provider_id','prestataire'] as $c) {
    if (in_array($c, $convCols, true)) { $PRO_COL = $c; break; }
}
if (!$PRO_COL) die("Colonne 'prestataire' introuvable. Vues : " . implode(', ', $convCols));

$AUTHOR_COL = null;
foreach (['utilisateurs_id','expediteur_id','auteur_id','sender_id','user_id','utilisateur_id','prestataire_id'] as $c) {
    if (in_array($c, $msgCols, true)) { $AUTHOR_COL = $c; break; }
}
if (!$AUTHOR_COL) die("Colonne 'auteur' introuvable. Vues : " . implode(', ', $msgCols));

$LU_COL          = in_array('lu', $msgCols, true) ? 'lu' : null;
$MASK_CLIENT_COL = in_array('masquee_client', $convCols, true) ? 'masquee_client' : null;
$MASK_PRO_COL    = in_array('masquee_pro', $convCols, true)    ? 'masquee_pro'    : null;

/* ---------- Utilisateur courant (PRESTATAIRE) ---------- */
$currentUserId = 0;
$isPrestataire = false;
if (!empty($_SESSION['user_id'])) {
    $currentUserId = (int)$_SESSION['user_id'];
    $isPrestataire = true;
} elseif (!empty($_SESSION['user_client'])) {
    // Un client qui ouvre cette page est redirigé vers SA messagerie
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: message1.php'); exit;
} else {
    header('Location: login.php'); exit;
}

/* ------------------------------------------------------------
   ?reservation=<id> : création auto de conversation (côté prestataire)
   ------------------------------------------------------------ */
if (!empty($_GET['reservation']) && empty($_GET['conv'])) {
    $rid = (int)$_GET['reservation'];

    $st = $inscrit->prepare('SELECT * FROM reservation WHERE id = ? AND prestataire_id = ? LIMIT 1');
    $st->execute([$rid, $currentUserId]);
    $resa = $st->fetch();

    if ($resa && $resa['statut'] === 'confirmee') {
        $stC = $inscrit->prepare('SELECT id, prenom, nom FROM utilisateurs WHERE email = ? LIMIT 1');
        $stC->execute([$resa['email'] ?? '']);
        $client = $stC->fetch();

        if ($client) {
            $stConv = $inscrit->prepare('SELECT id FROM conversations WHERE reservation_id = ? AND prestataire_id = ? LIMIT 1');
            $stConv->execute([$rid, $currentUserId]);
            $convId = (int)$stConv->fetchColumn();

            if (!$convId) {
                $sujet = trim(($resa['type_evenement'] ?? 'Réservation') . ' — ' . $client['prenom'] . ' ' . $client['nom']);
                $insC = $inscrit->prepare("INSERT INTO conversations (reservation_id, $CLIENT_COL, $PRO_COL, sujet) VALUES (?,?,?,?)");
                $insC->execute([$rid, $client['id'], $currentUserId, $sujet]);
                $convId = (int)$inscrit->lastInsertId();

                $texte = "Bonjour " . $client['prenom'] . ",\n\n"
                       . "Votre réservation est bien confirmée. Je vous remercie pour votre confiance "
                       . "et reste à votre disposition pour préparer votre événement.\n\n"
                       . "N'hésitez pas à me répondre ici pour toute question.\n\n"
                       . "Bien à vous.";

                $insM = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu" . ($LU_COL ? ", $LU_COL" : "") . ") VALUES (?,?,?,?" . ($LU_COL ? ",0" : "") . ")");
                $insM->execute([$convId, $currentUserId, $currentUserId, $texte]);
            }

            while (ob_get_level()) { ob_end_clean(); }
            header('Location: messages.php?conv=' . $convId);
            exit;
        }
    }
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: messages.php'); exit;
}

/* ---------- Liste des conversations (masquage appliqué) ---------- */
$nonLusSql = $LU_COL
    ? "AND m.$LU_COL = 0 AND m.$AUTHOR_COL <> :uid_lu"
    : "AND m.$AUTHOR_COL <> :uid_lu";

$maskClientSql = $MASK_CLIENT_COL ? "AND (c.$MASK_CLIENT_COL IS NULL OR c.$MASK_CLIENT_COL = 0)" : "";
$maskProSql    = $MASK_PRO_COL    ? "AND (c.$MASK_PRO_COL    IS NULL OR c.$MASK_PRO_COL    = 0)" : "";

$sql = "
    SELECT c.id, c.sujet, c.reservation_id, c.updated_at,
           u.id AS other_id, u.prenom, u.nom, u.email,
           (SELECT contenu FROM messages m WHERE m.conversation_id = c.id
             ORDER BY m.created_at DESC LIMIT 1) AS last_msg,
           (SELECT created_at FROM messages m WHERE m.conversation_id = c.id
             ORDER BY m.created_at DESC LIMIT 1) AS last_at,
           (SELECT COUNT(*) FROM messages m
             WHERE m.conversation_id = c.id
               $nonLusSql) AS non_lus
    FROM conversations c
    JOIN utilisateurs u
      ON u.id = IF(c.$CLIENT_COL = :uid_if, c.$PRO_COL, c.$CLIENT_COL)
    WHERE (c.$CLIENT_COL = :uid_cli OR c.$PRO_COL = :uid_pro)
      $maskClientSql
      $maskProSql
    ORDER BY c.updated_at DESC
";
$stmt = $inscrit->prepare($sql);
$stmt->execute([
    'uid_lu'  => $currentUserId,
    'uid_if'  => $currentUserId,
    'uid_cli' => $currentUserId,
    'uid_pro' => $currentUserId,
]);
$conversations = $stmt->fetchAll();

/* ---------- AJAX ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $action = $_POST['action'];

        /* -------- Envoi message -------- */
        if ($action === 'send') {
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $text   = trim($_POST['contenu'] ?? '');
            if (!$convId || $text === '') throw new Exception('Message vide');

            $cv = $inscrit->prepare("SELECT $PRO_COL AS pro FROM conversations WHERE id = ? AND ($CLIENT_COL = ? OR $PRO_COL = ?) LIMIT 1");
            $cv->execute([$convId, $currentUserId, $currentUserId]);
            $row = $cv->fetch();
            if (!$row) throw new Exception('Conversation introuvable');
            $proprietaire = (int)$row['pro'];

            $ins = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu) VALUES (?,?,?,?)");
            $ins->execute([$convId, $proprietaire, $currentUserId, $text]);
            $inscrit->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);

            echo json_encode(['success' => true, 'id' => (int)$inscrit->lastInsertId()]);
        }

        /* -------- Fetch messages + statut résa -------- */
        elseif ($action === 'fetch') {
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if (!$convId) throw new Exception('Conversation manquante');

            $v = $inscrit->prepare("SELECT c.reservation_id FROM conversations c
                                    WHERE c.id = ? AND (c.$CLIENT_COL = ? OR c.$PRO_COL = ?) LIMIT 1");
            $v->execute([$convId, $currentUserId, $currentUserId]);
            $conv = $v->fetch();
            if (!$conv) throw new Exception('Conversation introuvable');

            $stmt = $inscrit->prepare("
                SELECT m.id, m.$AUTHOR_COL AS author_id, m.contenu, m.created_at,
                       " . ($LU_COL ? "m.$LU_COL AS lu" : "0 AS lu") . ",
                       u.prenom, u.nom
                FROM messages m
                JOIN utilisateurs u ON u.id = m.$AUTHOR_COL
                WHERE m.conversation_id = ?
                ORDER BY m.created_at ASC
            ");
            $stmt->execute([$convId]);
            $msgs = $stmt->fetchAll();

            if ($LU_COL) {
                $inscrit->prepare("UPDATE messages SET $LU_COL = 1 WHERE conversation_id = ? AND $AUTHOR_COL <> ?")
                    ->execute([$convId, $currentUserId]);
            }

            $statut = null;
            if (!empty($conv['reservation_id'])) {
                $rs = $inscrit->prepare("SELECT id, statut, statut_demande, paye, paye_le, fedapay_txid, montant
                                         FROM reservation WHERE id = ? LIMIT 1");
                $rs->execute([$conv['reservation_id']]);
                $statut = $rs->fetch() ?: null;
            }

            echo json_encode([
                'success'     => true,
                'messages'    => $msgs,
                'reservation' => $statut,
            ]);
        }

        /* ============================================================
           ACCEPTER / REFUSER (prestataire uniquement)
           - acceptee → statut_demande='acceptee'
           - refusee  → statut_demande='refusee' + masque côté client
           ============================================================ */
        elseif ($action === 'update_status') {
            $convId    = (int)($_POST['conversation_id'] ?? 0);
            $newStatut = $_POST['statut'] ?? '';
            if (!$convId || !in_array($newStatut, ['acceptee','refusee'], true)) {
                throw new Exception('Paramètres invalides');
            }

            // Vérifier que le prestataire appartient bien à la conversation
            $v = $inscrit->prepare("SELECT c.reservation_id FROM conversations c
                                    WHERE c.id = ? AND c.$PRO_COL = ? LIMIT 1");
            $v->execute([$convId, $currentUserId]);
            $conv = $v->fetch();
            if (!$conv || empty($conv['reservation_id'])) throw new Exception('Action réservée au prestataire');

            $rid = (int)$conv['reservation_id'];
            $inscrit->prepare("UPDATE reservation SET statut_demande = ? WHERE id = ?")
                    ->execute([$newStatut, $rid]);

            // Si refus → masque la conv côté client
            if ($newStatut === 'refusee' && $MASK_CLIENT_COL) {
                $inscrit->prepare("UPDATE conversations SET $MASK_CLIENT_COL = 1 WHERE id = ?")
                        ->execute([$convId]);
            }

            $proStmt = $inscrit->prepare("SELECT $PRO_COL AS pro FROM conversations WHERE id = ? LIMIT 1");
            $proStmt->execute([$convId]);
            $proprio = (int)$proStmt->fetchColumn();

            $txt = $newStatut === 'acceptee'
                 ? "✅ Demande acceptée. Le client peut maintenant procéder au paiement."
                 : "❌ Demande refusée. La conversation est clôturée côté client.";
            $ins = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu) VALUES (?,?,?,?)");
            $ins->execute([$convId, $proprio, $currentUserId, $txt]);
            $inscrit->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);

            echo json_encode(['success' => true, 'statut' => $newStatut]);
        }

        /* -------- Marquer lu -------- */
        elseif ($action === 'mark_read') {
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if ($LU_COL) {
                $inscrit->prepare("UPDATE messages SET $LU_COL = 1 WHERE conversation_id = ? AND $AUTHOR_COL <> ?")
                    ->execute([$convId, $currentUserId]);
            }
            echo json_encode(['success' => true]);
        }

        else throw new Exception('Action inconnue');
    } catch (Exception $e) {
        error_log('[messages AJAX] ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } catch (Throwable $e) {
        error_log('[messages FATAL] ' . $e->getMessage() . ' line ' . $e->getLine());
        echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    }
    exit;
}

/* À ce stade seulement, on inclut le header */
require __DIR__ . '/header.php';
?>

<style>
  /* ---------- Styles de la page Messages ---------- */
  .chat {
    display: grid; grid-template-columns: 340px minmax(0, 1fr); overflow: hidden;
    height: calc(100vh - var(--top-h) - 170px); min-height: 520px;
  }
  .chat-list { border-right: 1px solid var(--border); display: flex; flex-direction: column; min-height: 0; }
  .chat-list-head { padding: 16px; border-bottom: 1px solid var(--border); display: grid; gap: 12px; }
  .chat-list-head h3 { font-size: 1rem; font-weight: 800; display: flex; align-items: center; justify-content: space-between; }
  .chat-list-head .tot { background: var(--gold); color: var(--dark); border-radius: 999px; font-size: .7rem; font-weight: 800; padding: 2px 9px; }
  .chat-list-head input {
    width: 100%; height: 38px; border: 1px solid var(--border); border-radius: 10px; background: var(--light); padding: 0 12px; font-size: .86rem; color: var(--dark);
  }
  .chat-list-head input:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .convs { overflow-y: auto; flex: 1; }
  .conv {
    width: 100%; display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 12px; align-items: center; text-align: left;
    padding: 14px 16px; border: none; border-bottom: 1px solid var(--border); background: #fff; cursor: pointer; transition: background .2s ease; color: inherit;
  }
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
  .thread-head { display: flex; align-items: center; gap: 12px; padding: 12px 18px; background: #fff; border-bottom: 1px solid var(--border); }
  .thread-head .av { width: 40px; height: 40px; font-size: .85rem; }
  .thread-head .who2 { flex: 1; min-width: 0; }
  .thread-head h3 { font-size: .95rem; font-weight: 800; }
  .thread-head small { font-size: .76rem; color: var(--gray); display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .back-btn { display: none; width: 38px; height: 38px; border-radius: 50%; border: 1px solid var(--border); background: #fff; cursor: pointer; font-size: 1rem; flex-shrink: 0; }
  .mini-btn {
    height: 34px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--dark);
    font-size: .78rem; font-weight: 700; cursor: pointer; transition: all .2s ease; white-space: nowrap; display: inline-flex; align-items: center;
  }
  .mini-btn:hover { border-color: var(--gold); background: var(--champagne); }

  /* ---------- Barre d'actions Accepter / Refuser ---------- */
  .msg-actionbar {
    display: flex; align-items: center; justify-content: space-between;
    gap: 12px; flex-wrap: wrap;
    background: linear-gradient(135deg, var(--champagne), #FFFDF7);
    border: 1px solid var(--gold);
    border-radius: 14px; padding: 12px 16px; margin: 12px 18px 4px;
    box-shadow: 0 4px 14px rgba(201,162,39,.15);
  }
  .msg-actionbar .ma-info { font-size: .86rem; font-weight: 600; color: var(--dark); flex: 1; min-width: 180px; }
  .msg-actionbar .ma-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
  .ma-btn {
    border: none; padding: 9px 18px; border-radius: 10px; cursor: pointer;
    font-size: .82rem; font-weight: 800; font-family: inherit;
    transition: all .2s ease;
  }
  .ma-accept { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .ma-accept:hover { background: var(--dark); color: var(--gold-light); transform: translateY(-1px); }
  .ma-refuse { background: #fff; color: #B91C1C; border: 1px solid #FECACA; }
  .ma-refuse:hover { background: #FEF2F2; }
  .msg-actionbar-done { background: #ECFDF5; border-color: #A7F3D0; }
  .msg-actionbar-refused { background: #FEF2F2; border-color: #FECACA; }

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
  .composer textarea {
    flex: 1; resize: none; max-height: 120px; min-height: 44px; padding: 11px 14px; border: 1px solid var(--border); border-radius: 22px;
    background: #fff; font-family: inherit; font-size: .92rem; color: var(--dark); line-height: 1.35;
  }
  .composer textarea:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201,162,39,.2); }
  .send {
    width: 44px; height: 44px; border-radius: 50%; border: none; background: var(--gold); color: var(--dark); font-size: 1.1rem; cursor: pointer;
    box-shadow: var(--gold-shadow); transition: all .2s ease; flex-shrink: 0;
  }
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
    .msg-actionbar { margin: 10px 12px 4px; }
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
      <input type="search" id="fSearch" placeholder="Rechercher un contact…">
    </div>
    <div class="convs" id="convs"></div>
  </aside>
  <section class="thread" id="thread" aria-live="polite"></section>
</section>

<?php
ob_start(); ?>
(function () {
  var conversations = <?= json_encode($conversations, JSON_UNESCAPED_UNICODE) ?>;
  var CURRENT_USER_ID = <?= (int)$currentUserId ?>;
  var urlConv = (new URLSearchParams(window.location.search)).get('conv');
  var initialConvId = urlConv ? parseInt(urlConv, 10) : null;
  var activeId = null;
  var activeReservation = null;
  var pollTimer = null;

  var QUICK = [
    'Bonjour, merci pour votre message !',
    'Je reviens vers vous très vite.',
    'Pouvez-vous me préciser le nombre d’invités ?',
    'Je vous envoie le devis aujourd’hui.'
  ];

  var $ = function (id) { return document.getElementById(id); };
  function esc(s) { return String(s || '').replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function byId(id) { return conversations.filter(function (c) { return c.id === id; })[0]; }
  function isMobile() { return window.innerWidth <= 820; }
  function initials(prenom, nom) { return ((prenom || ' ')[0] + (nom || ' ')[0]).toUpperCase(); }
  function colorFromName(name) {
    var colors = ['#C9A227','#2A1B3D','#8A6F26','#3E2A5A','#5A3E7A','#7A3E5A'];
    var h = 0; for (var i = 0; i < name.length; i++) h = name.charCodeAt(i) + ((h << 5) - h);
    return colors[Math.abs(h) % colors.length];
  }
  function fmtDate(dateStr) {
    if (!dateStr) return '';
    var d = new Date(dateStr.replace(' ', 'T'));
    var now = new Date();
    var diff = (now - d) / 1000;
    if (diff < 86400 && d.getDate() === now.getDate()) return 'Aujourd’hui';
    if (diff < 172800) return 'Hier';
    if (diff < 604800) return 'Il y a ' + Math.floor(diff/86400) + ' j';
    return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
  }
  function fmtTime(dateStr) {
    if (!dateStr) return '';
    var d = new Date(dateStr.replace(' ', 'T'));
    return ('0'+d.getHours()).slice(-2) + ':' + ('0'+d.getMinutes()).slice(-2);
  }

  function renderList() {
    var q = $('fSearch').value.trim().toLowerCase();
    var total = conversations.reduce(function (s, c) { return s + parseInt(c.non_lus || 0); }, 0);
    $('totUnread').textContent = total;
    var list = conversations.filter(function (c) {
      return !q || ((c.prenom + ' ' + c.nom + ' ' + (c.sujet || '')).toLowerCase().indexOf(q) > -1);
    });
    if (!list.length) {
      $('convs').innerHTML = '<div class="no-conv">Aucune conversation trouvée.</div>';
      return;
    }
    $('convs').innerHTML = list.map(function (c) {
      var name = (c.prenom || '') + ' ' + (c.nom || '');
      var when = c.last_at ? fmtDate(c.last_at) : '';
      var preview = c.last_msg || 'Aucun message';
      return '<button type="button" class="conv' + (c.id === activeId ? ' active' : '') + (parseInt(c.non_lus) ? ' unread' : '') + '" data-id="' + c.id + '">' +
        '<span class="av" style="background:' + colorFromName(name) + '">' + esc(initials(c.prenom, c.nom)) + '</span>' +
        '<span style="min-width:0"><h4>' + esc(name) + '</h4><p>' + esc(preview) + '</p></span>' +
        '<span class="conv-side"><span class="time">' + esc(when) + '</span>' + (parseInt(c.non_lus) ? '<span class="pill">' + c.non_lus + '</span>' : '') + '</span>' +
      '</button>';
    }).join('');
  }
  $('convs').addEventListener('click', function (e) {
    var b = e.target.closest('.conv');
    if (b) openConv(parseInt(b.getAttribute('data-id'), 10));
  });
  $('fSearch').addEventListener('input', renderList);

  function loadMessages(convId, cb) {
    var fd = new FormData();
    fd.append('action', 'fetch');
    fd.append('conversation_id', convId);
    fetch(window.location.href, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.success) cb(data.messages, data.reservation);
        else cb([], null);
      })
      .catch(function () { cb([], null); });
  }

  /* ============================================================
     Barre d'actions Accepter / Refuser (côté prestataire)
     ============================================================ */
  function buildActionBar(reservation) {
    if (!reservation) return '';
    if (reservation.statut_demande === 'en_attente') {
      return '<div class="msg-actionbar" id="msgActionbar">' +
          '<div class="ma-info">📩 Demande de réservation en attente de votre décision</div>' +
          '<div class="ma-buttons">' +
            '<button type="button" class="ma-btn ma-accept" data-act="accept">✓ Accepter</button>' +
            '<button type="button" class="ma-btn ma-refuse" data-act="refuse">✕ Refuser</button>' +
          '</div>' +
        '</div>';
    }
    if (parseInt(reservation.paye)) {
      return '<div class="msg-actionbar msg-actionbar-done"><div class="ma-info">💳 Paiement reçu — merci !</div></div>';
    }
    if (reservation.statut_demande === 'refusee') {
      return '<div class="msg-actionbar msg-actionbar-refused"><div class="ma-info">❌ Demande refusée</div></div>';
    }
    if (reservation.statut_demande === 'acceptee') {
      return '<div class="msg-actionbar"><div class="ma-info">✅ Demande acceptée — en attente du paiement client.</div></div>';
    }
    return '';
  }

  function renderThread(msgs, reservation) {
    var c = byId(activeId), t = $('thread');
    if (!c) {
      t.innerHTML = '<div class="placeholder"><span class="big">💬</span>Sélectionnez une conversation pour afficher les messages.</div>';
      return;
    }
    var name = (c.prenom || '') + ' ' + (c.nom || '');
    var html = '', prevDay = '';
    (msgs || []).forEach(function (m) {
      var dayLabel = fmtDate(m.created_at);
      if (dayLabel !== prevDay) { html += '<div class="day">' + esc(dayLabel) + '</div>'; prevDay = dayLabel; }
      var mine = parseInt(m.author_id) === CURRENT_USER_ID;
      html += '<div class="bubble ' + (mine ? 'me' : 'other') + '">' +
                esc(m.contenu) +
                '<small>' + esc(fmtTime(m.created_at)) + '</small>' +
              '</div>';
    });

    var actionBar = buildActionBar(reservation);

    t.innerHTML =
      '<div class="thread-head">' +
        '<button type="button" class="back-btn" id="backBtn" aria-label="Retour">←</button>' +
        '<span class="av" style="background:' + colorFromName(name) + '">' + esc(initials(c.prenom, c.nom)) + '</span>' +
        '<div class="who2"><h3>' + esc(name) + '</h3><small>' + esc(c.sujet || 'Conversation') + (c.reservation_id ? ' · RES-' + esc(c.reservation_id) : '') + '</small></div>' +
        (c.reservation_id ? '<a class="mini-btn" href="reservations.php?id=' + c.reservation_id + '">📅 <span class="lbl">&nbsp;Voir la réservation</span></a>' : '') +
      '</div>' +
      actionBar +
      '<div class="msgs" id="msgs">' + (html || '<div class="placeholder">Aucun message pour le moment.</div>') + '</div>' +
      '<div class="quick" id="quick">' + QUICK.map(function (q) { return '<button type="button">' + esc(q) + '</button>'; }).join('') + '</div>' +
      '<form class="composer" id="composer">' +
        '<textarea id="txt" rows="1" placeholder="Écrire un message…" aria-label="Votre message"></textarea>' +
        '<button type="submit" class="send" id="sendBtn" aria-label="Envoyer" disabled>➤</button>' +
      '</form>';

    var box = $('msgs'); box.scrollTop = box.scrollHeight;
    var txt = $('txt'), btn = $('sendBtn');

    /* ---- Boutons Accepter / Refuser ---- */
    var bar = $('msgActionbar');
    if (bar) {
      bar.querySelectorAll('.ma-btn').forEach(function (b) {
        b.addEventListener('click', function () {
          var act = b.dataset.act;
          if (act === 'accept') doUpdateStatus('acceptee');
          else if (act === 'refuse') doUpdateStatus('refusee');
        });
      });
    }

    function sync() {
      btn.disabled = !txt.value.trim();
      txt.style.height = 'auto'; txt.style.height = Math.min(txt.scrollHeight, 120) + 'px';
    }
    txt.addEventListener('input', sync);
    txt.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); $('composer').requestSubmit(); }
    });
    $('composer').addEventListener('submit', function (e) {
      e.preventDefault();
      var v = txt.value.trim(); if (!v) return;
      btn.disabled = true;
      var fd = new FormData();
      fd.append('action', 'send');
      fd.append('conversation_id', activeId);
      fd.append('contenu', v);
      fetch(window.location.href, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.success) {
            txt.value = ''; sync();
            loadMessages(activeId, function (msgs, reservation) {
              activeReservation = reservation;
              renderThread(msgs, reservation);
            });
            var c2 = byId(activeId);
            if (c2) { c2.last_msg = v; c2.last_at = new Date().toISOString().slice(0,19).replace('T',' '); }
            renderList();
          } else {
            alert('Erreur : ' + (res.error || 'envoi impossible'));
            btn.disabled = false;
          }
        })
        .catch(function () { alert('Erreur réseau'); btn.disabled = false; });
    });
    $('quick').addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      txt.value = b.textContent; sync(); txt.focus();
    });
    $('backBtn').addEventListener('click', function () {
      $('chat').classList.remove('show-thread');
    });
  }

  /* ============================================================
     Accepter / Refuser (appel serveur)
     ============================================================ */
  function doUpdateStatus(statut) {
    if (!activeId) return;
    var label = (statut === 'acceptee') ? 'accepter' : 'refuser';
    if (!confirm('Voulez-vous ' + label + ' cette demande ?')) return;

    var fd = new FormData();
    fd.append('action', 'update_status');
    fd.append('conversation_id', activeId);
    fd.append('statut', statut);

    fetch(window.location.href, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.success) { alert('Erreur : ' + (res.error || 'impossible')); return; }

        if (statut === 'refusee') {
          // Le prestataire peut garder la conv, mais on l'aide visuellement : on recharge
          loadMessages(activeId, function (msgs, reservation) {
            activeReservation = reservation;
            renderThread(msgs, reservation);
          });
          // Mise à jour de la liste (préview)
          var c2 = byId(activeId);
          if (c2) { c2.last_msg = '❌ Demande refusée'; c2.last_at = new Date().toISOString().slice(0,19).replace('T',' '); }
          renderList();
        } else {
          loadMessages(activeId, function (msgs, reservation) {
            activeReservation = reservation;
            renderThread(msgs, reservation);
          });
          var c3 = byId(activeId);
          if (c3) { c3.last_msg = '✅ Demande acceptée'; c3.last_at = new Date().toISOString().slice(0,19).replace('T',' '); }
          renderList();
        }
      })
      .catch(function () { alert('Erreur réseau'); });
  }

  function openConv(id) {
    activeId = id;
    var c = byId(id);
    if (c) c.non_lus = 0;
    renderList();
    $('thread').innerHTML = '<div class="placeholder">Chargement…</div>';
    loadMessages(id, function (msgs, reservation) {
      activeReservation = reservation;
      renderThread(msgs, reservation);
      if (isMobile()) $('chat').classList.add('show-thread');
    });
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(function () {
      if (activeId === id && document.visibilityState === 'visible') {
        loadMessages(id, function (msgs, reservation) {
          if (activeId !== id) return;
          var box = $('msgs');
          if (!box) return;
          var atBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 60;
          var count = box.querySelectorAll('.bubble').length;
          if (msgs.length !== count || JSON.stringify(reservation) !== JSON.stringify(activeReservation)) {
            activeReservation = reservation;
            renderThread(msgs, reservation);
            if (atBottom) { var b = $('msgs'); b.scrollTop = b.scrollHeight; }
          }
        });
      }
    }, 4000);
  }

  /* ---------- Démarrage ---------- */
  renderList();
  if (initialConvId && byId(initialConvId)) {
    openConv(initialConvId);
  } else if (!isMobile() && conversations.length) {
    var firstUnread = conversations.filter(function (c) { return parseInt(c.non_lus); })[0] || conversations[0];
    if (firstUnread) openConv(firstUnread.id);
  } else {
    renderThread([], null);
  }

  window.addEventListener('resize', function () {
    if (!isMobile()) $('chat').classList.remove('show-thread');
    else if (activeId) $('chat').classList.add('show-thread');
  });
})();
<?php
$page_script = ob_get_clean();
require __DIR__ . '/footer.php';