<?php
/* ============================================================
   message1.php — Messagerie client / prestataire
   - Client  : Accepter → modal paiement FedaPay | Refuser → disparaît
   - Prestataire : Accepter → valide la résa       | Refuser → disparaît côté client
   ============================================================ */
session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/messages_error.log');

require_once __DIR__ . '/include/connect.php';
$inscrit = $inscrit ?? $bdd ?? null;
if (!($inscrit instanceof PDO)) die('Connexion base de données introuvable.');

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
        } catch (Throwable $e) { error_log('[message1 migrate] ' . $e->getMessage()); }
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

/* ---------- Utilisateur connecté ---------- */
$currentUserId = 0;
$isPrestataire = false;
if (!empty($_SESSION['user_client'])) {
    $currentUserId = (int)$_SESSION['user_client'];
    $isPrestataire = false;
} elseif (!empty($_SESSION['user_id'])) {
    $currentUserId = (int)$_SESSION['user_id'];
    $isPrestataire = true;
} else {
    header('Location: login.php'); exit;
}

/* ---------- ?reservation=<id> : création auto de conversation ---------- */
if (!empty($_GET['reservation']) && empty($_GET['conv'])) {
    $rid = (int)$_GET['reservation'];
    $st = $inscrit->prepare('SELECT * FROM reservation WHERE id = ? LIMIT 1');
    $st->execute([$rid]);
    $resa = $st->fetch();

    if ($resa && $resa['statut'] === 'confirmee') {
        $isProOfThisResa = ((int)$resa['prestataire_id'] === $currentUserId);
        $clientId = 0; $client = null;

        if ($isProOfThisResa) {
            $stC = $inscrit->prepare('SELECT id, prenom, nom FROM utilisateurs WHERE email = ? LIMIT 1');
            $stC->execute([$resa['email'] ?? '']);
            $client = $stC->fetch();
            if ($client) $clientId = (int)$client['id'];
        } else {
            $stE = $inscrit->prepare('SELECT id, prenom, nom, email FROM utilisateurs WHERE id = ? LIMIT 1');
            $stE->execute([$currentUserId]);
            $client = $stE->fetch();
            if ($client && strcasecmp($client['email'] ?? '', (string)($resa['email'] ?? '')) === 0) {
                $clientId = (int)$client['id'];
            }
        }

        if ($clientId > 0) {
            $stConv = $inscrit->prepare('SELECT id FROM conversations WHERE reservation_id = ? LIMIT 1');
            $stConv->execute([$rid]);
            $convId = (int)$stConv->fetchColumn();

            if (!$convId) {
                $sujet = trim(($resa['type_evenement'] ?? 'Réservation') . ' — ' . ($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? ''));
                $insC = $inscrit->prepare("INSERT INTO conversations (reservation_id, $CLIENT_COL, $PRO_COL, sujet) VALUES (?,?,?,?)");
                $insC->execute([$rid, $clientId, (int)$resa['prestataire_id'], $sujet]);
                $convId = (int)$inscrit->lastInsertId();

                if ($isProOfThisResa) {
                    $texte = "Bonjour " . ($client['prenom'] ?? '') . ",\n\n"
                           . "Votre réservation est bien confirmée. Je vous remercie pour votre confiance "
                           . "et reste à votre disposition pour préparer votre événement.\n\n"
                           . "N'hésitez pas à me répondre ici pour toute question.\n\n"
                           . "Bien à vous.";
                    $insM = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu" . ($LU_COL ? ", $LU_COL" : "") . ") VALUES (?,?,?,?" . ($LU_COL ? ",0" : "") . ")");
                    $insM->execute([$convId, (int)$resa['prestataire_id'], (int)$resa['prestataire_id'], $texte]);
                }
            }
            if ($convId) {
                while (ob_get_level()) { ob_end_clean(); }
                header('Location: message1.php?conv=' . $convId); exit;
            }
        }
    }
    while (ob_get_level()) { ob_end_clean(); }
    header('Location: message1.php'); exit;
}

/* ---------- Liste des conversations ---------- */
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
             WHERE m.conversation_id = c.id $nonLusSql) AS non_lus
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
$rows = $stmt->fetchAll();

if (!function_exists('getProInfo')) {
    function getProInfo(PDO $pdo, int $proId): array {
        static $cache = [];
        if (isset($cache[$proId])) return $cache[$proId];
        try {
            $s = $pdo->prepare('SELECT nom_public, localisation FROM prestataire WHERE id = ? LIMIT 1');
            $s->execute([$proId]);
            $pro = $s->fetch() ?: [];
            $s2 = $pdo->prepare('SELECT nom FROM categorie WHERE prestataire_id = ? ORDER BY id LIMIT 1');
            $s2->execute([$proId]);
            $cat = $s2->fetchColumn() ?: 'Prestataire';
            return $cache[$proId] = [
                'nom'   => $pro['nom_public'] ?? 'Prestataire',
                'ville' => $pro['localisation'] ?? '',
                'cat'   => $cat,
            ];
        } catch (Throwable $e) {
            return $cache[$proId] = ['nom' => 'Prestataire', 'ville' => '', 'cat' => 'Prestataire'];
        }
    }
}

$conversations = [];
foreach ($rows as $r) {
    $stP = $inscrit->prepare("SELECT $PRO_COL FROM conversations WHERE id = ? LIMIT 1");
    $stP->execute([$r['id']]);
    $realProId = (int)$stP->fetchColumn();
    $proInfo = getProInfo($inscrit, $realProId);

    $displayName = $isPrestataire
        ? trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? ''))
        : ($proInfo['nom'] ?: trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')));
    $displayRole = $isPrestataire
        ? 'Client' . ($r['email'] ? ' · ' . $r['email'] : '')
        : ($proInfo['cat'] . ($proInfo['ville'] ? ' · ' . $proInfo['ville'] : ''));
    $inits = mb_strtoupper(mb_substr($displayName ?: '?', 0, 1));

    $conversations[] = [
        'id'             => (int)$r['id'],
        'reservation_id' => (int)($r['reservation_id'] ?? 0),
        'other_id'       => (int)$r['other_id'],
        'name'           => $displayName ?: 'Contact',
        'role'           => $displayRole,
        'avatar'         => $inits,
        'last_msg'       => $r['last_msg'] ?: '',
        'last_at'        => $r['last_at'] ?: '',
        'non_lus'        => (int)$r['non_lus'],
    ];
}

/* ============================================================
   AJAX
   ============================================================ */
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
            if (!$row) throw new Exception('Conversation introuvable ou accès refusé');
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
            if (!$conv) throw new Exception('Conversation introuvable ou accès refusé');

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
                'success'        => true,
                'messages'       => $msgs,
                'reservation'    => $statut,
                'is_prestataire' => $isPrestataire,
            ]);
        }

        /* ============================================================
           ACCEPTER / REFUSER
           - Client  : acceptee = "ouvre modal" (aucun update BDD),
                       refusee  = masque la conv côté client
           - Presta  : acceptee = statut_demande='acceptee',
                       refusee  = masque la conv côté client
           ============================================================ */
        elseif ($action === 'update_status') {
            $convId    = (int)($_POST['conversation_id'] ?? 0);
            $newStatut = $_POST['statut'] ?? '';
            if (!$convId || !in_array($newStatut, ['acceptee','refusee'], true)) {
                throw new Exception('Paramètres invalides');
            }

            $v = $inscrit->prepare("SELECT c.reservation_id FROM conversations c
                                    WHERE c.id = ? AND (c.$CLIENT_COL = ? OR c.$PRO_COL = ?) LIMIT 1");
            $v->execute([$convId, $currentUserId, $currentUserId]);
            $conv = $v->fetch();
            if (!$conv || empty($conv['reservation_id'])) throw new Exception('Conversation introuvable ou sans réservation');

            $rid = (int)$conv['reservation_id'];

            /* ----- CAS CLIENT ----- */
            if (!$isPrestataire) {
                if ($newStatut === 'refusee') {
                    // Le client refuse → masque la conv côté client
                    $inscrit->prepare("UPDATE reservation SET statut_demande = 'refusee' WHERE id = ?")->execute([$rid]);
                    if ($MASK_CLIENT_COL) {
                        $inscrit->prepare("UPDATE conversations SET $MASK_CLIENT_COL = 1 WHERE id = ?")->execute([$convId]);
                    }
                    $proStmt = $inscrit->prepare("SELECT $PRO_COL AS pro FROM conversations WHERE id = ? LIMIT 1");
                    $proStmt->execute([$convId]);
                    $proprio = (int)$proStmt->fetchColumn();

                    $txt = "❌ Le client a annulé sa demande. La conversation est clôturée de son côté.";
                    $ins = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu) VALUES (?,?,?,?)");
                    $ins->execute([$convId, $proprio, $currentUserId, $txt]);
                    $inscrit->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);

                    echo json_encode(['success' => true, 'statut' => 'refusee', 'role' => 'client']);
                    exit;
                }

                // Le client clique Accepter → on ne change rien en BDD, on demande au JS d'ouvrir le modal
                echo json_encode(['success' => true, 'statut' => 'acceptee', 'role' => 'client', 'action' => 'open_payment_modal']);
                exit;
            }

            /* ----- CAS PRESTATAIRE ----- */
            $inscrit->prepare("UPDATE reservation SET statut_demande = ? WHERE id = ?")->execute([$newStatut, $rid]);

            if ($newStatut === 'refusee' && $MASK_CLIENT_COL) {
                $inscrit->prepare("UPDATE conversations SET $MASK_CLIENT_COL = 1 WHERE id = ?")->execute([$convId]);
            }

            $proStmt = $inscrit->prepare("SELECT $PRO_COL AS pro FROM conversations WHERE id = ? LIMIT 1");
            $proStmt->execute([$convId]);
            $proprio = (int)$proStmt->fetchColumn();

            $txt = $newStatut === 'acceptee'
                 ? "✅ Demande acceptée. Le client peut maintenant procéder au paiement."
                 : "❌ Demande refusée. La conversation est clôturée.";
            $ins = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu) VALUES (?,?,?,?)");
            $ins->execute([$convId, $proprio, $currentUserId, $txt]);
            $inscrit->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);

            echo json_encode(['success' => true, 'statut' => $newStatut, 'role' => 'prestataire']);
        }

        /* -------- Paiement FedaPay fictif (client uniquement) -------- */
        elseif ($action === 'init_payment') {
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if (!$convId) throw new Exception('Conversation manquante');
            if ($isPrestataire) throw new Exception('Le prestataire ne paie pas');

            $v = $inscrit->prepare("SELECT c.reservation_id FROM conversations c
                                    WHERE c.id = ? AND c.$CLIENT_COL = ? LIMIT 1");
            $v->execute([$convId, $currentUserId]);
            $conv = $v->fetch();
            if (!$conv || empty($conv['reservation_id'])) throw new Exception('Conversation sans réservation');

            $rs = $inscrit->prepare("SELECT id, statut_demande, paye, montant FROM reservation WHERE id = ? LIMIT 1");
            $rs->execute([(int)$conv['reservation_id']]);
            $resa = $rs->fetch();
            if (!$resa) throw new Exception('Réservation introuvable');
            if ((int)$resa['paye'] === 1) throw new Exception('Déjà payé');

            $txId = 'FEDA-SIM-' . strtoupper(bin2hex(random_bytes(8)));

            $inscrit->prepare("UPDATE reservation
                               SET paye = 1, paye_le = NOW(), fedapay_txid = ?,
                                   statut_demande = 'acceptee'
                               WHERE id = ?")
                    ->execute([$txId, (int)$resa['id']]);

            $montant = isset($resa['montant']) ? (float)$resa['montant'] : 0;
            $txt = "💳 Paiement confirmé par le client (simulation FedaPay)\n"
                 . "Montant : " . number_format($montant, 0, ',', ' ') . " €\n"
                 . "Transaction : " . $txId;

            $proStmt = $inscrit->prepare("SELECT $PRO_COL AS pro FROM conversations WHERE id = ? LIMIT 1");
            $proStmt->execute([$convId]);
            $proprio = (int)$proStmt->fetchColumn();
            $ins = $inscrit->prepare("INSERT INTO messages (conversation_id, prestataire_id, $AUTHOR_COL, contenu) VALUES (?,?,?,?)");
            $ins->execute([$convId, $proprio, $currentUserId, $txt]);
            $inscrit->prepare("UPDATE conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);

            echo json_encode(['success' => true, 'txid' => $txId, 'montant' => $montant, 'mode' => 'simulation']);
        }

        else throw new Exception('Action inconnue');
    } catch (Exception $e) {
        error_log('[message1 AJAX] ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } catch (Throwable $e) {
        error_log('[message1 FATAL] ' . $e->getMessage() . ' line ' . $e->getLine());
        echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    }
    exit;
}

/* ---------- Variables vue ---------- */
$totalNonLus = array_sum(array_column($conversations, 'non_lus'));
$totalConvs  = count($conversations);
$activeConv  = isset($_GET['conv']) ? (int)$_GET['conv'] : ($conversations[0]['id'] ?? 0);

require __DIR__ . '/header.php';
?>

<style>
  .msg-wrapper *, .msg-wrapper *::before, .msg-wrapper *::after { box-sizing: border-box; }
  .msg-wrapper {
    --gold: #C9A227; --gold-dark: #A8873A; --gold-deep: #8A6F26;
    --gold-light: #E8D48B; --champagne: #F5EDD8;
    --dark: #2A1B3D; --dark-2: #3E2A5A;
    --gray: #6B7280; --light: #FBF8F1; --border: #E8E1D0;
    --shadow-lg: 0 16px 40px rgba(42,27,61,0.12);
    --gold-shadow: 0 6px 20px rgba(201,162,39,0.35);
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    color: var(--dark); line-height: 1.6;
  }
  .msg-wrapper a { color: inherit; text-decoration: none; }
  .msg-wrapper .container { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

  @keyframes gradientShift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
  @keyframes msgIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }

  .msg-wrapper .msg-hero {
    position: relative; padding: 40px 0 36px;
    background: linear-gradient(135deg, rgba(42,27,61,0.92), rgba(42,27,61,0.62) 45%, rgba(201,162,39,0.5)),
      url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    color: #fff; overflow: hidden; margin-bottom: 24px;
  }
  .msg-wrapper .msg-hero::after { content:""; position:absolute; left:0; right:0; bottom:0; height:4px;
    background: linear-gradient(90deg, var(--gold), var(--gold-light), var(--gold));
    background-size: 200% 100%; animation: gradientShift 5s ease infinite; }
  .msg-wrapper .msg-hero-inner { display: flex; align-items: center; justify-content: space-between; gap: 24px;
    flex-wrap: wrap; position: relative; z-index: 2; }
  .msg-wrapper .msg-hero h1 { font-size: clamp(1.4rem, 2.8vw, 1.9rem); font-weight: 800; margin-bottom: 4px; }
  .msg-wrapper .msg-hero h1 em { font-style: normal; color: var(--gold-light); }
  .msg-wrapper .msg-hero p { opacity: 0.95; font-size: 0.95rem; max-width: 520px; }
  .msg-wrapper .msg-hero-stats { display: flex; gap: 22px; }
  .msg-wrapper .msg-hero-stats div { display: flex; flex-direction: column; }
  .msg-wrapper .msg-hero-stats strong { font-size: 1.25rem; font-weight: 800; color: var(--gold-light); }
  .msg-wrapper .msg-hero-stats span { font-size: 0.72rem; opacity: 0.85; text-transform: uppercase; letter-spacing: 0.6px; }

  .msg-wrapper .messaging {
    display: grid;
    grid-template-columns: 340px minmax(0, 1fr);
    height: calc(100vh - 260px);
    min-height: 480px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 22px;
    overflow: hidden;
    box-shadow: var(--shadow-lg);
    margin-bottom: 40px;
  }

  .msg-wrapper .conv-sidebar {
    background: var(--light);
    border-right: 1px solid var(--border);
    display: flex; flex-direction: column;
    min-width: 0; min-height: 0; height: 100%;
  }
  .msg-wrapper .conv-head { padding: 18px 18px 12px; border-bottom: 1px solid var(--border); background: #fff; flex-shrink: 0; }
  .msg-wrapper .conv-head h2 { font-size: 1rem; font-weight: 800; color: var(--dark); margin-bottom: 10px;
    display: flex; align-items: center; justify-content: space-between; }
  .msg-wrapper .conv-head h2 span { font-size: 0.7rem; font-weight: 800;
    background: var(--gold); color: var(--dark); padding: 3px 10px; border-radius: 999px; }
  .msg-wrapper .conv-search { position: relative; }
  .msg-wrapper .conv-search input { width: 100%; padding: 9px 12px 9px 36px; border-radius: 10px;
    border: 1px solid var(--border); background: var(--light);
    font-family: inherit; font-size: 0.86rem; outline: none; transition: all .25s ease; }
  .msg-wrapper .conv-search input:focus { border-color: var(--gold); background: #fff;
    box-shadow: 0 0 0 3px rgba(201,162,39,0.15); }
  .msg-wrapper .conv-search .ico { position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
    color: var(--gold-dark); font-size: 0.9rem; pointer-events: none; }

  .msg-wrapper .conv-filters { display: flex; gap: 6px; padding: 10px 14px; border-bottom: 1px solid var(--border);
    background: #fff; flex-shrink: 0; overflow-x: auto; scrollbar-width: none; }
  .msg-wrapper .conv-filters::-webkit-scrollbar { display: none; }
  .msg-wrapper .conv-filter { padding: 5px 11px; border-radius: 999px; font-size: 0.76rem; font-weight: 700;
    border: 1px solid var(--border); background: #fff; color: var(--gray);
    cursor: pointer; white-space: nowrap; font-family: inherit; transition: all .25s ease; }
  .msg-wrapper .conv-filter.is-current { background: var(--gold); border-color: var(--gold); color: var(--dark);
    box-shadow: var(--gold-shadow); }

  .msg-wrapper .conv-list { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 8px; }
  .msg-wrapper .conv-list::-webkit-scrollbar { width: 6px; }
  .msg-wrapper .conv-list::-webkit-scrollbar-thumb { background: var(--border); border-radius: 99px; }

  .msg-wrapper .conv-item { display: flex; gap: 12px; padding: 11px; border-radius: 12px;
    cursor: pointer; transition: all .25s ease; position: relative; border: 1px solid transparent; }
  .msg-wrapper .conv-item:hover { background: #fff; border-color: var(--border); }
  .msg-wrapper .conv-item.is-active { background: #fff; border-color: var(--gold);
    box-shadow: 0 6px 16px rgba(201,162,39,0.15); }
  .msg-wrapper .conv-item.is-active::before { content: ""; position: absolute; left: 0; top: 12px; bottom: 12px;
    width: 3px; border-radius: 3px; background: linear-gradient(180deg, var(--gold), var(--gold-light)); }
  .msg-wrapper .conv-avatar { width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); display: grid; place-items: center;
    font-weight: 800; font-size: 0.95rem; }
  .msg-wrapper .conv-body { flex: 1; min-width: 0; }
  .msg-wrapper .conv-top { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
  .msg-wrapper .conv-name { font-size: 0.9rem; font-weight: 800; color: var(--dark);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .msg-wrapper .conv-time { font-size: 0.7rem; color: var(--gray); flex-shrink: 0; }
  .msg-wrapper .conv-role { font-size: 0.72rem; color: var(--gold-deep); font-weight: 600; margin-top: 1px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .msg-wrapper .conv-preview { font-size: 0.8rem; color: var(--gray); margin-top: 3px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .msg-wrapper .conv-item.unread .conv-preview { color: var(--dark); font-weight: 600; }
  .msg-wrapper .conv-badge { position: absolute; right: 10px; bottom: 10px;
    background: var(--gold); color: var(--dark); font-size: 0.68rem; font-weight: 800;
    min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px;
    display: grid; place-items: center; box-shadow: var(--gold-shadow); }
  .msg-wrapper .empty-conv { padding: 40px 16px; text-align: center; color: var(--gray); font-size: 0.88rem; }

  .msg-wrapper .chat-panel {
    display: flex; flex-direction: column;
    min-width: 0; min-height: 0; height: 100%;
    background: linear-gradient(180deg, #fff 0%, #FFFDF7 100%);
  }
  .msg-wrapper .chat-head {
    flex-shrink: 0; padding: 14px 20px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 12px;
    background: #fff; z-index: 2;
  }
  .msg-wrapper .chat-avatar { width: 42px; height: 42px; border-radius: 50%; flex-shrink: 0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); display: grid; place-items: center;
    font-weight: 800; font-size: 0.95rem; }
  .msg-wrapper .chat-ident { flex: 1; min-width: 0; }
  .msg-wrapper .chat-ident h3 { font-size: 0.98rem; font-weight: 800; color: var(--dark);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .msg-wrapper .chat-ident p { font-size: 0.76rem; color: var(--gray);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .msg-wrapper .chat-actions { display: flex; gap: 6px; flex-shrink: 0; }
  .msg-wrapper .icon-btn { width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--border);
    background: #fff; color: var(--gray); cursor: pointer;
    display: grid; place-items: center; font-size: 0.95rem;
    transition: all .25s ease; font-family: inherit; text-decoration: none; }
  .msg-wrapper .icon-btn:hover { border-color: var(--gold); color: var(--gold-deep); background: var(--champagne); }

  .msg-wrapper .chat-messages {
    flex: 1 1 auto; min-height: 0; overflow-y: auto;
    padding: 20px 22px; display: flex; flex-direction: column; gap: 12px;
    scroll-behavior: smooth;
  }
  .msg-wrapper .chat-messages::-webkit-scrollbar { width: 6px; }
  .msg-wrapper .chat-messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 99px; }

  .msg-wrapper .day-separator { align-self: center; font-size: 0.7rem; font-weight: 700;
    color: var(--gray); background: var(--light); padding: 4px 12px; border-radius: 999px;
    letter-spacing: 0.3px; text-transform: uppercase; }
  .msg-wrapper .msg-row { display: flex; gap: 8px; max-width: 78%; animation: msgIn .3s ease both; }
  .msg-wrapper .msg-row.incoming { align-self: flex-start; }
  .msg-wrapper .msg-row.outgoing { align-self: flex-end; flex-direction: row-reverse; }
  .msg-wrapper .msg-bubble { padding: 10px 14px; border-radius: 14px; font-size: 0.9rem;
    line-height: 1.45; word-wrap: break-word; position: relative;
    box-shadow: 0 2px 8px rgba(42,27,61,0.05); white-space: pre-wrap; }
  .msg-wrapper .msg-row.incoming .msg-bubble { background: #fff; color: var(--dark);
    border: 1px solid var(--border); border-top-left-radius: 4px; }
  .msg-wrapper .msg-row.outgoing .msg-bubble { background: linear-gradient(135deg, var(--gold), var(--gold-dark));
    color: var(--dark); border-top-right-radius: 4px; }
  .msg-wrapper .msg-meta { font-size: 0.66rem; margin-top: 4px; opacity: 0.7;
    display: flex; align-items: center; gap: 6px; }
  .msg-wrapper .msg-row.outgoing .msg-meta { color: var(--dark); justify-content: flex-end; }
  .msg-wrapper .msg-avatar { width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0;
    background: linear-gradient(135deg, var(--gold), var(--gold-deep));
    color: var(--dark); display: grid; place-items: center;
    font-weight: 800; font-size: 0.7rem; align-self: flex-end; }

  .msg-wrapper .msg-actionbar {
    display: flex; align-items: center; justify-content: space-between;
    gap: 12px; flex-wrap: wrap;
    background: linear-gradient(135deg, var(--champagne), #FFFDF7);
    border: 1px solid var(--gold);
    border-radius: 14px; padding: 12px 16px; margin-bottom: 10px;
    box-shadow: 0 4px 14px rgba(201,162,39,0.15);
    animation: msgIn .3s ease both;
  }
  .msg-wrapper .msg-actionbar .ma-info { font-size: 0.86rem; font-weight: 600; color: var(--dark); flex: 1; min-width: 180px; }
  .msg-wrapper .msg-actionbar .ma-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
  .msg-wrapper .ma-btn {
    border: none; padding: 9px 18px; border-radius: 10px; cursor: pointer;
    font-size: 0.82rem; font-weight: 800; font-family: inherit;
    transition: all .2s ease;
  }
  .msg-wrapper .ma-accept { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .msg-wrapper .ma-accept:hover { background: var(--dark); color: var(--gold-light); transform: translateY(-1px); }
  .msg-wrapper .ma-refuse { background: #fff; color: #B91C1C; border: 1px solid #FECACA; }
  .msg-wrapper .ma-refuse:hover { background: #FEF2F2; }
  .msg-wrapper .msg-actionbar-done { background: #ECFDF5; border-color: #A7F3D0; }
  .msg-wrapper .msg-actionbar-refused { background: #FEF2F2; border-color: #FECACA; }

  .msg-wrapper .chat-input {
    flex-shrink: 0; border-top: 1px solid var(--border);
    padding: 12px 16px; background: #fff; z-index: 2;
  }
  .msg-wrapper .chat-input-inner { display: flex; align-items: flex-end; gap: 8px;
    background: var(--light); border: 1px solid var(--border);
    border-radius: 14px; padding: 6px; transition: all .25s ease; }
  .msg-wrapper .chat-input-inner:focus-within { border-color: var(--gold); background: #fff;
    box-shadow: 0 0 0 3px rgba(201,162,39,0.15); }
  .msg-wrapper .chat-input textarea { flex: 1; border: none; outline: none; background: transparent;
    font-family: inherit; font-size: 0.9rem; color: var(--dark);
    resize: none; max-height: 100px; padding: 8px 6px; line-height: 1.4; }
  .msg-wrapper .input-action { width: 36px; height: 36px; border-radius: 10px; border: none;
    background: transparent; color: var(--gray); cursor: pointer;
    display: grid; place-items: center; font-size: 1rem;
    transition: all .25s ease; flex-shrink: 0; }
  .msg-wrapper .input-action:hover { background: var(--champagne); color: var(--gold-deep); }
  .msg-wrapper .send-btn { width: 40px; height: 40px; border-radius: 12px; border: none;
    background: var(--gold); color: var(--dark); cursor: pointer;
    display: grid; place-items: center; font-size: 1rem;
    box-shadow: var(--gold-shadow); flex-shrink: 0; }
  .msg-wrapper .send-btn:hover:not(:disabled) { background: var(--dark); color: var(--gold); }
  .msg-wrapper .send-btn:disabled { opacity: 0.4; cursor: not-allowed; box-shadow: none; }

  .msg-wrapper .empty-chat { flex: 1; display: flex; flex-direction: column; align-items: center;
    justify-content: center; padding: 40px; text-align: center; }
  .msg-wrapper .empty-chat .empty-ico { font-size: 2.6rem; margin-bottom: 14px; opacity: 0.5; }
  .msg-wrapper .empty-chat h3 { font-size: 1.05rem; font-weight: 800; color: var(--dark); margin-bottom: 6px; }
  .msg-wrapper .empty-chat p { color: var(--gray); font-size: 0.88rem; max-width: 340px; }

  .msg-wrapper .msg-modal {
    position: fixed; inset: 0; z-index: 9999;
    display: none; align-items: center; justify-content: center;
    padding: 16px;
  }
  .msg-wrapper .msg-modal.show { display: flex; animation: msgIn .25s ease; }
  .msg-wrapper .msg-modal-backdrop {
    position: absolute; inset: 0; background: rgba(42,27,61,0.55);
    backdrop-filter: blur(3px);
  }
  .msg-wrapper .msg-modal-card {
    position: relative; z-index: 1;
    background: #fff; border-radius: 20px; width: 100%; max-width: 440px;
    box-shadow: 0 24px 60px rgba(42,27,61,0.3);
    overflow: hidden;
  }
  .msg-wrapper .mm-close {
    position: absolute; top: 12px; right: 12px;
    width: 32px; height: 32px; border-radius: 50%; border: none;
    background: var(--light); color: var(--gray); font-size: 1.2rem;
    cursor: pointer; display: grid; place-items: center; z-index: 2;
  }
  .msg-wrapper .mm-close:hover { background: var(--champagne); color: var(--dark); }
  .msg-wrapper .mm-head {
    background: linear-gradient(135deg, var(--dark), var(--dark-2));
    color: #fff; padding: 26px 24px 22px; text-align: center;
  }
  .msg-wrapper .mm-logo { font-size: 2rem; margin-bottom: 8px; }
  .msg-wrapper .mm-head h3 { font-size: 1.1rem; font-weight: 800; margin-bottom: 4px; }
  .msg-wrapper .mm-head p { font-size: 0.78rem; opacity: 0.85; }
  .msg-wrapper .mm-head b { color: var(--gold-light); }
  .msg-wrapper .mm-body { padding: 22px 24px 24px; display: grid; gap: 12px; }
  .msg-wrapper .mm-amount { text-align: center; padding: 14px; border-radius: 12px;
    background: var(--champagne); border: 1px dashed var(--gold); }
  .msg-wrapper .mm-amount small { display: block; font-size: 0.72rem; color: var(--gold-deep); font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
  .msg-wrapper .mm-amount strong { font-size: 1.4rem; color: var(--dark); font-weight: 800; }
  .msg-wrapper .mm-label { font-size: 0.78rem; font-weight: 700; color: var(--dark); }
  .msg-wrapper .mm-input {
    width: 100%; height: 42px; padding: 0 12px; border-radius: 10px;
    border: 1px solid var(--border); background: var(--light);
    font-family: inherit; font-size: 0.9rem; color: var(--dark);
  }
  .msg-wrapper .mm-input:focus { outline: none; border-color: var(--gold); background: #fff; box-shadow: 0 0 0 3px rgba(201,162,39,0.15); }
  .msg-wrapper .mm-secure { font-size: 0.74rem; color: var(--gray); text-align: center; margin-top: 4px; }
  .msg-wrapper .mm-actions { display: grid; grid-template-columns: 1fr 1.4fr; gap: 10px; margin-top: 8px; }
  .msg-wrapper .mm-btn-cancel, .msg-wrapper .mm-btn-pay {
    height: 44px; border-radius: 12px; border: none; cursor: pointer;
    font-family: inherit; font-size: 0.9rem; font-weight: 800;
    transition: all .2s ease;
  }
  .msg-wrapper .mm-btn-cancel { background: var(--light); color: var(--gray); }
  .msg-wrapper .mm-btn-cancel:hover { background: var(--border); }
  .msg-wrapper .mm-btn-pay { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .msg-wrapper .mm-btn-pay:hover:not(:disabled) { background: var(--dark); color: var(--gold-light); }
  .msg-wrapper .mm-btn-pay:disabled { opacity: 0.6; cursor: wait; }

  .msg-wrapper .toast { position: fixed; bottom: 24px; right: 24px; z-index: 999;
    background: var(--dark); color: #fff; padding: 12px 18px;
    border-radius: 12px; display: flex; align-items: center; gap: 10px;
    font-size: 0.88rem; font-weight: 600;
    transform: translateY(140%); opacity: 0;
    transition: transform .4s ease, opacity .4s ease;
    border-left: 4px solid var(--gold); max-width: 340px; }
  .msg-wrapper .toast.show { transform: translateY(0); opacity: 1; }
  .msg-wrapper .toast .toast-ico { width: 26px; height: 26px; border-radius: 50%;
    background: var(--gold); color: var(--dark);
    display: grid; place-items: center; font-size: 0.8rem; font-weight: 800; }

  @media (max-width: 980px) {
    .msg-wrapper .messaging {
      grid-template-columns: 1fr;
      height: calc(100vh - 160px);
      min-height: 500px;
    }
    .msg-wrapper .conv-sidebar {
      max-height: 200px;
      border-right: none;
      border-bottom: 1px solid var(--border);
    }
    .msg-wrapper .conv-list { max-height: 140px; }
  }
  @media (max-width: 700px) {
    .msg-wrapper .msg-hero { padding: 30px 0 26px; }
    .msg-wrapper .chat-messages { padding: 14px 12px; }
    .msg-wrapper .msg-row { max-width: 88%; }
    .msg-wrapper .chat-head { padding: 12px 14px; }
    .msg-wrapper .chat-input { padding: 10px 12px; }
  }
</style>

<div class="msg-wrapper">

<section class="msg-hero">
  <div class="container">
    <div class="msg-hero-inner">
      <div>
        <h1>Votre <em>messagerie</em></h1>
        <p>Échangez directement avec <?= $isPrestataire ? 'vos clients' : 'les prestataires' ?> pour affiner votre projet.</p>
      </div>
      <div class="msg-hero-stats">
        <div><strong><?= $totalConvs ?></strong><span>Conversations</span></div>
        <div><strong><?= $totalNonLus ?></strong><span>Non lus</span></div>
      </div>
    </div>
  </div>
</section>

<div class="container">
  <div class="messaging">

    <aside class="conv-sidebar">
      <div class="conv-head">
        <h2>Conversations <span><?= $totalConvs ?></span></h2>
        <div class="conv-search">
          <span class="ico">🔍</span>
          <input type="search" id="convSearch" placeholder="Rechercher un contact…">
        </div>
      </div>
      <div class="conv-filters">
        <button class="conv-filter is-current" type="button" data-filter="all">Toutes</button>
        <button class="conv-filter" type="button" data-filter="unread">Non lues</button>
      </div>
      <div class="conv-list" id="convList">
        <?php if (!$conversations): ?>
          <div class="empty-conv">
            Aucune conversation pour le moment.<br>
            <?php if ($isPrestataire): ?>Acceptez une réservation pour démarrer un échange.
            <?php else: ?>Réservez un prestataire et attendez sa confirmation.
            <?php endif; ?>
          </div>
        <?php else: ?>
          <?php foreach ($conversations as $c): ?>
            <div class="conv-item <?= ($c['id'] === $activeConv ? 'is-active' : '') ?> <?= ($c['non_lus'] > 0 ? 'unread' : '') ?>"
                 data-id="<?= $c['id'] ?>"
                 data-name="<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>"
                 data-role="<?= htmlspecialchars($c['role'], ENT_QUOTES) ?>"
                 data-avatar="<?= htmlspecialchars($c['avatar'], ENT_QUOTES) ?>">
              <div class="conv-avatar"><?= htmlspecialchars($c['avatar']) ?></div>
              <div class="conv-body">
                <div class="conv-top">
                  <span class="conv-name"><?= htmlspecialchars($c['name']) ?></span>
                  <span class="conv-time"><?= htmlspecialchars($c['last_at'] ? date('H:i', strtotime($c['last_at'])) : '') ?></span>
                </div>
                <div class="conv-role"><?= htmlspecialchars($c['role']) ?></div>
                <div class="conv-preview"><?= htmlspecialchars(mb_substr($c['last_msg'] ?: 'Aucun message', 0, 60)) ?></div>
              </div>
              <?php if ($c['non_lus'] > 0): ?>
                <span class="conv-badge"><?= $c['non_lus'] ?></span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>

    <div class="chat-panel" id="chatPanel">
      <div class="chat-head">
        <div class="chat-avatar" id="chatAvatar">—</div>
        <div class="chat-ident">
          <h3 id="chatName">Sélectionnez une conversation</h3>
          <p id="chatStatus">Vos échanges apparaîtront ici.</p>
        </div>
        <div class="chat-actions">
          <a class="icon-btn" href="reservations.php" title="Réservations">📅</a>
        </div>
      </div>
      <div class="chat-messages" id="chatMessages">
        <div class="empty-chat">
          <div class="empty-ico">💬</div>
          <h3>Aucune conversation ouverte</h3>
          <p>Sélectionnez une conversation dans la liste.</p>
        </div>
      </div>
      <div class="chat-input">
        <div class="chat-input-inner">
          <button class="input-action" type="button" id="btnAttach" title="Pièce jointe">📎</button>
          <textarea id="msgInput" rows="1" placeholder="Écrivez votre message…"></textarea>
          <button class="input-action" type="button" id="btnEmoji" title="Emoji">😊</button>
          <button class="send-btn" type="button" id="btnSend" title="Envoyer" disabled>➤</button>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- ================= MODAL PAIEMENT ================= -->
<div class="msg-modal" id="paymentModal" aria-hidden="true">
  <div class="msg-modal-backdrop" data-close="1"></div>
  <div class="msg-modal-card" role="dialog" aria-modal="true" aria-labelledby="payTitle">
    <button type="button" class="mm-close" data-close="1" aria-label="Fermer">×</button>
    <div class="mm-head">
      <div class="mm-logo">💳</div>
      <h3 id="payTitle">Paiement sécurisé</h3>
      <p>Transaction traitée via <b>FedaPay</b> (mode démonstration)</p>
    </div>
    <form id="paymentForm" class="mm-body">
      <div class="mm-amount">
        <small>Montant à payer</small>
        <strong id="payAmount">— €</strong>
      </div>

      <label class="mm-label">Moyen de paiement</label>
      <select id="payMethod" class="mm-input">
        <option value="mobile_money">📱 Mobile Money (MTN / Moov)</option>
        <option value="card">💳 Carte bancaire</option>
        <option value="fedapay">🌍 FedaPay Checkout</option>
      </select>

      <label class="mm-label">Numéro de téléphone</label>
      <input id="payPhone" type="tel" class="mm-input" placeholder="+229 XX XX XX XX" autocomplete="tel">

      <div class="mm-secure">🔒 Paiement chiffré — vous serez débité du montant indiqué.</div>

      <div class="mm-actions">
        <button type="button" class="mm-btn-cancel" data-close="1">Annuler</button>
        <button type="submit" class="mm-btn-pay" id="paySubmitBtn">Payer maintenant</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite">
  <span class="toast-ico">✓</span>
  <span id="toastMsg">Prêt.</span>
</div>

</div><!-- /.msg-wrapper -->

<script>
(function () {
  'use strict';

  var CURRENT_USER_ID = <?= (int)$currentUserId ?>;
  var CURRENT_ROLE    = '<?= $isPrestataire ? "prestataire" : "client" ?>';
  var BASE_URL = window.location.href.split('?')[0];

  var $ = function (id) { return document.getElementById(id); };
  function fmtTime(d) { if (!d) return ''; d = new Date(d.replace(' ', 'T')); return ('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2); }
  function fmtDay(d) {
    if (!d) return '';
    d = new Date(d.replace(' ', 'T'));
    var now = new Date();
    if (d.toDateString() === now.toDateString()) return "Aujourd'hui";
    var y = new Date(now); y.setDate(now.getDate()-1);
    if (d.toDateString() === y.toDateString()) return 'Hier';
    return d.toLocaleDateString('fr-FR', { day:'2-digit', month:'short', year:'numeric' });
  }

  var toastTimer = null;
  function toast(msg) {
    var t = $('toast'); if (!t) return;
    $('toastMsg').textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('show'); }, 2800);
  }

  function postFetch(params, onJson, onErr) {
    var fd = new FormData();
    Object.keys(params).forEach(function (k) { fd.append(k, params[k]); });
    fetch(BASE_URL, { method:'POST', body:fd, credentials:'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (txt) {
        var data;
        try { data = JSON.parse(txt); }
        catch (e) { console.error('[fetch] non-JSON :', txt); if (onErr) onErr('Réponse non-JSON'); return; }
        onJson(data);
      })
      .catch(function (err) { console.error('[fetch] erreur :', err); if (onErr) onErr('Erreur réseau'); });
  }

  function loadMessages(convId, cb) {
    postFetch({ action:'fetch', conversation_id:convId }, function (d) {
      if (d.success) cb(d.messages, d.reservation);
      else { console.error('[fetch]', d.error); cb([], null); }
    }, function (msg) { toast(msg); cb([], null); });
  }

  /* ============================================================
     Rendu fil + barre d'actions
     ============================================================ */
  function renderMessages(msgs, item, reservation) {
    var box = $('chatMessages');
    box.innerHTML = '';

    var actionsHtml = '';
    if (reservation) {

      /* PRESTATAIRE */
      if (CURRENT_ROLE === 'prestataire') {
        if (reservation.statut_demande === 'en_attente') {
          actionsHtml =
            '<div class="msg-actionbar" id="msgActionbar">' +
              '<div class="ma-info">📩 Demande de réservation en attente de votre décision</div>' +
              '<div class="ma-buttons">' +
                '<button type="button" class="ma-btn ma-accept" data-act="accept">✓ Accepter</button>' +
                '<button type="button" class="ma-btn ma-refuse" data-act="refuse">✕ Refuser</button>' +
              '</div>' +
            '</div>';
        } else if (parseInt(reservation.paye)) {
          actionsHtml = '<div class="msg-actionbar msg-actionbar-done"><div class="ma-info">💳 Paiement reçu — merci !</div></div>';
        } else if (reservation.statut_demande === 'refusee') {
          actionsHtml = '<div class="msg-actionbar msg-actionbar-refused"><div class="ma-info">❌ Demande refusée</div></div>';
        }
      }

      /* CLIENT */
      else {
        if (reservation.statut_demande === 'en_attente') {
          actionsHtml =
            '<div class="msg-actionbar" id="msgActionbar">' +
              '<div class="ma-info">📩 Demande envoyée. Acceptez pour régler maintenant, ou annulez.</div>' +
              '<div class="ma-buttons">' +
                '<button type="button" class="ma-btn ma-accept" data-act="accept">✓ Accepter</button>' +
                '<button type="button" class="ma-btn ma-refuse" data-act="refuse">✕ Refuser</button>' +
              '</div>' +
            '</div>';
        } else if (reservation.statut_demande === 'acceptee' && !parseInt(reservation.paye)) {
          actionsHtml =
            '<div class="msg-actionbar" id="msgActionbar">' +
              '<div class="ma-info">✅ Le prestataire a accepté. Vous pouvez régler maintenant.</div>' +
              '<div class="ma-buttons">' +
                '<button type="button" class="ma-btn ma-accept" data-act="accept">💳 Payer maintenant</button>' +
              '</div>' +
            '</div>';
        } else if (parseInt(reservation.paye)) {
          actionsHtml = '<div class="msg-actionbar msg-actionbar-done"><div class="ma-info">💳 Paiement confirmé — merci !</div></div>';
        } else if (reservation.statut_demande === 'refusee') {
          actionsHtml = '<div class="msg-actionbar msg-actionbar-refused"><div class="ma-info">❌ Demande refusée</div></div>';
        }
      }
    }
    if (actionsHtml) box.insertAdjacentHTML('beforeend', actionsHtml);

    if (!msgs.length && !actionsHtml) {
      box.innerHTML = '<div class="empty-chat"><div class="empty-ico">💬</div><h3>Aucun message</h3><p>Envoyez le premier message.</p></div>';
      return;
    }

    var prevDay = '';
    msgs.forEach(function (m) {
      var day = fmtDay(m.created_at);
      if (day !== prevDay) {
        var sep = document.createElement('div'); sep.className = 'day-separator'; sep.textContent = day;
        box.appendChild(sep); prevDay = day;
      }
      var mine = parseInt(m.author_id) === CURRENT_USER_ID;
      var row = document.createElement('div');
      row.className = 'msg-row ' + (mine ? 'outgoing' : 'incoming');
      var av = document.createElement('div');
      av.className = 'msg-avatar'; av.textContent = mine ? 'Moi' : (item ? item.dataset.avatar : '?');
      var wrap = document.createElement('div');
      var bubble = document.createElement('div');
      bubble.className = 'msg-bubble'; bubble.textContent = m.contenu;
      var meta = document.createElement('div');
      meta.className = 'msg-meta';
      var t = document.createElement('span'); t.textContent = fmtTime(m.created_at);
      meta.appendChild(t); bubble.appendChild(meta);
      wrap.appendChild(bubble); row.appendChild(av); row.appendChild(wrap);
      box.appendChild(row);
    });

    var bar = $('msgActionbar');
    if (bar) {
      bar.querySelectorAll('.ma-btn').forEach(function (b) {
        b.addEventListener('click', function () {
          var act = b.dataset.act;
          if (act === 'accept') doAccept();
          else if (act === 'refuse') doRefuse();
        });
      });
    }

    box.scrollTop = box.scrollHeight;
  }

  /* ============================================================
     ACCEPTER
     - Client  → ouvre le modal de paiement directement
     - Presta  → update BDD (acceptee)
     ============================================================ */
  function doAccept() {
    if (!activeConvId) return;
    var isClient = (CURRENT_ROLE === 'client');

    if (isClient) {
      // Ouvre le modal directement (on recharge pour avoir le montant à jour)
      var item = document.querySelector('.conv-item.is-active');
      loadMessages(activeConvId, function (msgs, reservation) {
        renderMessages(msgs, item, reservation);
        if (reservation) openPaymentModal(reservation);
        else toast('Impossible de charger la réservation');
      });
      return;
    }

    if (!confirm('Accepter cette demande de réservation ?')) return;
    postFetch({ action:'update_status', conversation_id:activeConvId, statut:'acceptee' }, function (d) {
      if (d.success) {
        toast('✅ Demande acceptée');
        var item = document.querySelector('.conv-item.is-active');
        loadMessages(activeConvId, function (msgs, reservation) { renderMessages(msgs, item, reservation); });
      } else {
        toast('Erreur : ' + (d.error || 'impossible'));
      }
    });
  }

  /* ============================================================
     REFUSER
     - Client  → masque la conv côté client (masquee_client=1)
     - Presta  → masque la conv côté client
     ============================================================ */
  function doRefuse() {
    if (!activeConvId) return;
    var isClient = (CURRENT_ROLE === 'client');
    var msg = isClient
      ? 'Refuser cette demande ? La conversation sera clôturée de votre côté.'
      : 'Refuser cette demande ? La conversation disparaîtra de la liste côté client.';
    if (!confirm(msg)) return;

    postFetch({ action:'update_status', conversation_id:activeConvId, statut:'refusee' }, function (d) {
      if (d.success) {
        toast(isClient ? '❌ Demande annulée' : '❌ Demande refusée');
        var item = document.querySelector('.conv-item.is-active');
        if (item) item.remove();
        activeConvId = null;
        $('chatMessages').innerHTML = '<div class="empty-chat"><div class="empty-ico">💬</div><h3>Conversation clôturée</h3><p>La demande a été refusée.</p></div>';
        $('chatName').textContent = 'Sélectionnez une conversation';
        $('chatStatus').textContent = 'Vos échanges apparaîtront ici.';
        $('chatAvatar').textContent = '—';
      } else {
        toast('Erreur : ' + (d.error || 'impossible'));
      }
    });
  }

  /* ============================================================
     Modal paiement
     ============================================================ */
  function openPaymentModal(reservation) {
    var modal = $('paymentModal'); if (!modal) return;
    var montant = (reservation && reservation.montant) ? parseFloat(reservation.montant) : 0;
    $('payAmount').textContent = montant > 0
      ? montant.toLocaleString('fr-FR', { minimumFractionDigits: 0 }) + ' €'
      : 'Montant à définir';
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    $('payMethod').value = 'mobile_money';
    $('payPhone').value = '';
  }
  function closePaymentModal() {
    var modal = $('paymentModal'); if (!modal) return;
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('[data-close="1"]').forEach(function (el) {
    el.addEventListener('click', closePaymentModal);
  });

  var paymentForm = $('paymentForm');
  if (paymentForm) {
    paymentForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = $('paySubmitBtn');
      var method = $('payMethod').value;
      var phone = $('payPhone').value.trim();

      if (method === 'mobile_money' && phone.length < 8) { toast('Numéro de téléphone invalide'); return; }

      btn.disabled = true;
      btn.textContent = 'Traitement en cours…';

      setTimeout(function () {
        postFetch({ action:'init_payment', conversation_id:activeConvId }, function (d) {
          btn.disabled = false;
          btn.textContent = 'Payer maintenant';
          if (d.success) {
            closePaymentModal();
            toast('Paiement confirmé — ' + d.txid);
            var item = document.querySelector('.conv-item.is-active');
            loadMessages(activeConvId, function (msgs, reservation) { renderMessages(msgs, item, reservation); });
          } else {
            toast('Erreur : ' + (d.error || 'paiement impossible'));
          }
        }, function (msg) {
          btn.disabled = false; btn.textContent = 'Payer maintenant'; toast(msg);
        });
      }, 900);
    });
  }

  /* ============================================================
     Ouverture / liste / envoi
     ============================================================ */
  var activeConvId = null;
  var pollTimer = null;

  function openConv(convId, item) {
    activeConvId = convId;
    document.querySelectorAll('.conv-item').forEach(function (i) { i.classList.remove('is-active'); });
    if (item) item.classList.add('is-active');
    if (item) {
      $('chatName').textContent = item.dataset.name;
      $('chatAvatar').textContent = item.dataset.avatar;
      $('chatStatus').textContent = item.dataset.role;
      var b = item.querySelector('.conv-badge'); if (b) b.remove();
      item.classList.remove('unread');
    }
    $('chatMessages').innerHTML = '<div class="empty-chat"><div class="empty-ico">⏳</div><h3>Chargement…</h3></div>';
    loadMessages(convId, function (msgs, reservation) { renderMessages(msgs, item, reservation); });

    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(function () {
      if (activeConvId === convId && document.visibilityState === 'visible') {
        loadMessages(convId, function (msgs, reservation) {
          var box = $('chatMessages'); if (!box) return;
          var count = box.querySelectorAll('.msg-row').length;
          if (msgs.length !== count) renderMessages(msgs, item, reservation);
        });
      }
    }, 5000);

    if (history.replaceState) history.replaceState(null, '', '?conv=' + convId);
    updateSendState();
  }

  document.querySelectorAll('.conv-item').forEach(function (item) {
    item.addEventListener('click', function () {
      openConv(parseInt(item.dataset.id, 10), item);
    });
  });

  var convSearch = $('convSearch');
  if (convSearch) convSearch.addEventListener('input', function () {
    var q = convSearch.value.trim().toLowerCase();
    document.querySelectorAll('.conv-item').forEach(function (it) {
      var text = (it.dataset.name + ' ' + it.dataset.role).toLowerCase();
      it.style.display = text.indexOf(q) > -1 ? '' : 'none';
    });
  });
  document.querySelectorAll('.conv-filter').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.conv-filter').forEach(function (b) { b.classList.remove('is-current'); });
      btn.classList.add('is-current');
      var f = btn.dataset.filter;
      document.querySelectorAll('.conv-item').forEach(function (it) {
        if (f === 'unread') it.style.display = it.classList.contains('unread') ? '' : 'none';
        else it.style.display = '';
      });
    });
  });

  var msgInput = $('msgInput'), btnSend = $('btnSend');
  function updateSendState() {
    if (!msgInput || !btnSend) return;
    btnSend.disabled = msgInput.value.trim().length === 0 || !activeConvId;
  }
  if (msgInput) {
    msgInput.addEventListener('input', function () {
      updateSendState();
      msgInput.style.height = 'auto';
      msgInput.style.height = Math.min(msgInput.scrollHeight, 100) + 'px';
    });
    msgInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });
  }

  function sendMessage() {
    if (!activeConvId) { toast('Sélectionnez une conversation'); return; }
    var text = msgInput.value.trim(); if (!text) return;
    btnSend.disabled = true;
    postFetch({ action:'send', conversation_id:activeConvId, contenu:text }, function (d) {
      if (d.success) {
        msgInput.value = ''; msgInput.style.height = 'auto';
        var item = document.querySelector('.conv-item.is-active');
        loadMessages(activeConvId, function (msgs, reservation) { renderMessages(msgs, item, reservation); });
      } else {
        toast('Erreur : ' + (d.error || 'envoi impossible'));
      }
      updateSendState();
    }, function (msg) { toast(msg); updateSendState(); });
  }
  if (btnSend) btnSend.addEventListener('click', sendMessage);

  var btnAttach = $('btnAttach');
  if (btnAttach) btnAttach.addEventListener('click', function () { toast('Pièce jointe bientôt disponible'); });
  var EMOJIS = ['😊','🙏','✨','🎉','❤️','👍','🥂','📅','📍','💬'];
  var btnEmoji = $('btnEmoji');
  if (btnEmoji) btnEmoji.addEventListener('click', function () {
    if (!msgInput) return;
    msgInput.value += EMOJIS[Math.floor(Math.random() * EMOJIS.length)];
    msgInput.focus(); updateSendState();
  });

  /* ---------- Démarrage ---------- */
  var urlConv = parseInt((new URLSearchParams(window.location.search)).get('conv') || '0', 10);
  var allItems = document.querySelectorAll('.conv-item');
  if (urlConv) {
    var t = document.querySelector('.conv-item[data-id="' + urlConv + '"]');
    if (t) openConv(urlConv, t);
  } else if (allItems.length) {
    openConv(parseInt(allItems[0].dataset.id, 10), allItems[0]);
  }
})();
</script>

<?php require __DIR__ . '/footer.php'; ?>