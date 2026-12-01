<?php
/* ============================================================
   admin/parametres.php — Paramètres de la plateforme (admin)
   DYNAMIQUE — utilise uniquement les tables existantes :
   admin, utilisateurs, prestataire, prestation, reservation,
   paiements, messages, conversations, categorie
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['admin_id'])) {
    header('Location: connexion.php');
    exit;
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!function_exists('e')) {
    function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

$page_title = 'Paramètres';
$load_chart = false;

require __DIR__ . '/header.php';

if (!isset($inscrit) || !($inscrit instanceof PDO)) {
    echo '<div class="card"><div class="card-body"><p><strong>Erreur :</strong> connexion BDD ($inscrit) indisponible.</p></div></div>';
    require __DIR__ . '/footer.php';
    exit;
}

/* ============================================================
   Helpers
   ============================================================ */
function human_diff_param(?string $dt): string {
    if (!$dt) return 'Jamais';
    $diff = time() - strtotime($dt);
    if ($diff < 60)     return "À l'instant";
    if ($diff < 3600)   return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400)  return 'Il y a ' . floor($diff / 3600) . ' h';
    if ($diff < 172800) return 'Hier';
    if ($diff < 604800) return 'Il y a ' . floor($diff / 86400) . ' jours';
    if ($diff < 2592000) return 'Il y a ' . floor($diff / 604800) . ' sem.';
    return 'Il y a ' . floor($diff / 2592000) . ' mois';
}

/* ============================================================
   0) MISE À JOUR ÉVENTUELLE (POST) — admin uniquement
   ============================================================ */
$flash = null;

/* Modification du profil admin */
if (($_POST['action'] ?? '') === 'update_admin') {
    $nom    = trim($_POST['nom']    ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email']  ?? '');
    $pwd    = $_POST['password']    ?? '';

    if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $flash = ['type'=>'bad', 'msg'=>'Champs invalides.'];
    } else {
        try {
            if ($pwd !== '') {
                if (strlen($pwd) < 8) {
                    $flash = ['type'=>'bad', 'msg'=>'Mot de passe trop court (8 car. min).'];
                } else {
                    $hash = password_hash($pwd, PASSWORD_DEFAULT);
                    $stmt = $inscrit->prepare("UPDATE admin SET nom=?, prenom=?, email=?, password_hash=? WHERE id=?");
                    $stmt->execute([$nom, $prenom, $email, $hash, (int)$_SESSION['admin_id']]);
                    $flash = ['type'=>'ok', 'msg'=>'Profil et mot de passe mis à jour.'];
                }
            } else {
                $stmt = $inscrit->prepare("UPDATE admin SET nom=?, prenom=?, email=? WHERE id=?");
                $stmt->execute([$nom, $prenom, $email, (int)$_SESSION['admin_id']]);
                $flash = ['type'=>'ok', 'msg'=>'Profil mis à jour.'];
            }
        } catch (PDOException $ex) {
            $flash = ['type'=>'bad', 'msg'=>'Erreur : email peut-être déjà utilisé.'];
        }
    }
}

/* Changement de la devise d'affichage (stockée dans la session admin) */
if (($_POST['action'] ?? '') === 'update_devise') {
    $dev = $_POST['devise'] ?? 'XOF';
    if (in_array($dev, ['XOF','EUR','USD'], true)) {
        $_SESSION['devise'] = $dev;
        $flash = ['type'=>'ok', 'msg'=>'Devise mise à jour.'];
    }
}

$devise = $_SESSION['devise'] ?? 'XOF';
$devise_symbole = ['XOF'=>'FCFA', 'EUR'=>'€', 'USD'=>'$'][$devise] ?? 'FCFA';

/* ============================================================
   1) Profil admin connecté
   ============================================================ */
$stmt = $inscrit->prepare("SELECT id, nom, prenom, email, created_at FROM admin WHERE id = ?");
$stmt->execute([(int)$_SESSION['admin_id']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['id'=>0,'nom'=>'—','prenom'=>'—','email'=>'—','created_at'=>null];

/* ============================================================
   2) Statistiques système (dérivées de la BDD)
   ============================================================ */
$nb_clients      = (int)$inscrit->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$nb_prestataires = (int)$inscrit->query("SELECT COUNT(*) FROM prestataire")->fetchColumn();
$nb_prestations  = (int)$inscrit->query("SELECT COUNT(*) FROM prestation")->fetchColumn();
$nb_reservations = (int)$inscrit->query("SELECT COUNT(*) FROM reservation")->fetchColumn();
$nb_paiements    = (int)$inscrit->query("SELECT COUNT(*) FROM paiements")->fetchColumn();
$nb_messages     = (int)$inscrit->query("SELECT COUNT(*) FROM messages")->fetchColumn();

/* Dernière activité globale = MAX(created_at) de plusieurs tables */
$last_reservation = $inscrit->query("SELECT MAX(COALESCE(paye_le, date_evenement)) FROM reservation")->fetchColumn();
$last_prestataire = $inscrit->query("SELECT MAX(created_at) FROM prestataire")->fetchColumn();
$last_message     = $inscrit->query("SELECT MAX(created_at) FROM messages")->fetchColumn();
$last_activity_ts = max(
    $last_reservation ? strtotime($last_reservation) : 0,
    $last_prestataire ? strtotime($last_prestataire) : 0,
    $last_message     ? strtotime($last_message)     : 0
);
$last_activity = $last_activity_ts > 0 ? date('Y-m-d H:i:s', $last_activity_ts) : null;

/* Espace disque */
$espace_libre  = @disk_free_space(__DIR__);
$espace_total  = @disk_total_space(__DIR__);
$espace_utilise_go = ($espace_total && $espace_libre !== false)
    ? round(($espace_total - $espace_libre) / 1073741824, 1) : 0;
$espace_total_go   = $espace_total ? round($espace_total / 1073741824, 1) : 0;

$stats = [
  ['label' => 'Comptes admin',       'valeur' => (string)(int)$inscrit->query("SELECT COUNT(*) FROM admin")->fetchColumn(),
   'tendance' => 'accès restreint', 'icone' => '🛡️'],
  ['label' => 'Dernière activité',   'valeur' => human_diff_param($last_activity),
   'tendance' => 'toutes tables', 'icone' => '⏱️'],
  ['label' => 'Base de données',     'valeur' => $nb_clients + $nb_prestataires + $nb_reservations . ' enreg.',
   'tendance' => $nb_paiements . ' paiements', 'icone' => '🗄️'],
  ['label' => 'Espace disque',       'valeur' => $espace_utilise_go . ' Go',
   'tendance' => 'sur ' . $espace_total_go . ' Go', 'icone' => '💽'],
];

/* ============================================================
   3) Section COMMISSIONS — calculs réels depuis paiements
   ============================================================ */
// Taux de commission effectif observé (paramétrable côté code)
$TAUX_COMMISSION_DEFAUT = 10; // %
$TAUX_COMMISSION_VIP    = 7;  // %

$total_paiements_montant = (float)$inscrit->query(
    "SELECT COALESCE(SUM(montant),0) FROM paiements WHERE statut='paye'"
)->fetchColumn();
$commission_estimee = round($total_paiements_montant * $TAUX_COMMISSION_DEFAUT / 100, 0);

$paiements_par_statut = $inscrit->query(
    "SELECT statut, COUNT(*) n, COALESCE(SUM(montant),0) s
     FROM paiements GROUP BY statut"
)->fetchAll(PDO::FETCH_ASSOC);

$paiements_par_methode = $inscrit->query(
    "SELECT COALESCE(methode,'inconnu') methode, COUNT(*) n
     FROM paiements GROUP BY methode ORDER BY n DESC"
)->fetchAll(PDO::FETCH_ASSOC);

/* ============================================================
   4) Section MODÉRATION — files d'attente réelles
   ============================================================ */
$mod_attente_prestataires = (int)$inscrit->query(
    "SELECT COUNT(*) FROM prestataire WHERE statut IN ('en_attente','incomplet')"
)->fetchColumn();

$mod_attente_prestations = (int)$inscrit->query(
    "SELECT COUNT(*) FROM prestation WHERE statut='en_attente'"
)->fetchColumn();

$mod_attente_reservations = (int)$inscrit->query(
    "SELECT COUNT(*) FROM reservation WHERE statut_demande='en_attente'"
)->fetchColumn();

$mod_attente_paiements = (int)$inscrit->query(
    "SELECT COUNT(*) FROM paiements WHERE statut='en_attente'"
)->fetchColumn();

$moderation = [
  ['titre' => 'Prestataires à valider',         'nb' => $mod_attente_prestataires, 'lien' => 'prestataires.php', 'icone' => '🎧'],
  ['titre' => 'Prestations en attente',         'nb' => $mod_attente_prestations,  'lien' => 'prestations.php',  'icone' => '📦'],
  ['titre' => 'Réservations sans réponse',      'nb' => $mod_attente_reservations, 'lien' => 'reservations.php', 'icone' => '📅'],
  ['titre' => 'Paiements en attente',           'nb' => $mod_attente_paiements,    'lien' => 'paiements.php',    'icone' => '💳'],
];

/* ============================================================
   5) Section "SÉCURITÉ" — infos du compte admin
   ============================================================ */
$securite = [
  'email'         => $admin['email'],
  'cree_le'       => $admin['created_at'] ? date('d/m/Y', strtotime($admin['created_at'])) : '—',
  'derniere_co'   => $_SESSION['last_login'] ?? null, // si vous le stockez en session au login
  'session_id'    => session_id(),
  'ip'            => $_SERVER['REMOTE_ADDR'] ?? '—',
  'user_agent'    => $_SERVER['HTTP_USER_AGENT'] ?? '—',
];

/* ============================================================
   6) Journal d'activité reconstitué depuis la BDD
      (pas de table dédiée → on agrège les événements récents)
   ============================================================ */
$activite = [];

/* Nouvelles réservations */
$r = $inscrit->query(
    "SELECT r.id, r.date_evenement, r.statut, r.prix_base,
            u.prenom AS u_prenom, u.nom AS u_nom,
            p.nom_public, p.prenom AS p_prenom, p.nom AS p_nom
     FROM reservation r
     LEFT JOIN utilisateurs u ON u.id = r.utilisateur_id
     LEFT JOIN prestataire p ON p.id = r.prestataire_id
     ORDER BY r.id DESC LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($r as $row) {
    $client = trim(($row['u_prenom'] ?? '') . ' ' . ($row['u_nom'] ?? '')) ?: 'Client';
    $presta = trim(($row['nom_public'] ?? '') ?: (($row['p_prenom'] ?? '') . ' ' . ($row['p_nom'] ?? ''))) ?: 'Prestataire';
    $activite[] = [
        'ts'      => strtotime($row['date_evenement']),
        'user'    => $client,
        'action'  => 'Réservation #' . $row['id'] . ' — ' . $presta . ' (' . number_format((float)$row['prix_base'], 0, ',', ' ') . ' ' . $devise_symbole . ')',
        'type'    => $row['statut'] === 'annulee' ? 'bad' : ($row['statut'] === 'confirmee' ? 'ok' : 'warn'),
        'quand'   => $row['date_evenement'],
    ];
}

/* Nouveaux prestataires */
$r = $inscrit->query(
    "SELECT id, COALESCE(NULLIF(nom_public,''), CONCAT(COALESCE(prenom,''),' ',COALESCE(nom,''))) AS nom,
            statut, created_at
     FROM prestataire ORDER BY created_at DESC LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($r as $row) {
    $activite[] = [
        'ts'      => strtotime($row['created_at']),
        'user'    => trim($row['nom']) ?: ('Prestataire #' . $row['id']),
        'action'  => 'Inscription prestataire — statut : ' . $row['statut'],
        'type'    => $row['statut'] === 'valide' ? 'ok' : ($row['statut'] === 'refuse' ? 'bad' : 'warn'),
        'quand'   => $row['created_at'],
    ];
}

/* Paiements récents */
$r = $inscrit->query(
    "SELECT id, montant, statut, txid, created_at FROM paiements ORDER BY created_at DESC LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($r as $row) {
    $activite[] = [
        'ts'      => strtotime($row['created_at']),
        'user'    => 'Système',
        'action'  => 'Paiement #' . $row['id'] . ' — ' . number_format((float)$row['montant'], 0, ',', ' ') . ' ' . $devise_symbole . ' [' . $row['statut'] . ']',
        'type'    => $row['statut'] === 'paye' ? 'ok' : ($row['statut'] === 'echoue' ? 'bad' : 'warn'),
        'quand'   => $row['created_at'],
    ];
}

/* Messages récents (uniquement le 1er de chaque conversation pour éviter le bruit) */
$r = $inscrit->query(
    "SELECT m.id, m.contenu, m.created_at, c.sujet
     FROM messages m
     LEFT JOIN conversations c ON c.id = m.conversation_id
     ORDER BY m.id DESC LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($r as $row) {
    $extrait = mb_substr(trim((string)$row['contenu']), 0, 60);
    if (mb_strlen($row['contenu']) > 60) $extrait .= '…';
    $activite[] = [
        'ts'      => strtotime($row['created_at']),
        'user'    => 'Messagerie',
        'action'  => 'Message dans « ' . ($row['sujet'] ?: 'conversation') . ' » : ' . $extrait,
        'type'    => 'ok',
        'quand'   => $row['created_at'],
    ];
}

/* Tri par date décroissante */
usort($activite, fn($a, $b) => $b['ts'] <=> $a['ts']);
$logs = array_slice($activite, 0, 15);

/* ============================================================
   7) Alertes
   ============================================================ */
$alertes = [];
$total_attente = $mod_attente_prestataires + $mod_attente_prestations + $mod_attente_reservations + $mod_attente_paiements;
if ($total_attente > 0) {
    $alertes[] = ['icone'=>'⏳','titre'=>$total_attente . ' élément(s) à modérer',
                  'desc'=>'Consultez la section Modération pour agir.',
                  'lien'=>'#moderation','ton'=>'warn'];
} else {
    $alertes[] = ['icone'=>'✅','titre'=>'Aucune file d’attente',
                  'desc'=>'Toutes les demandes sont traitées.',
                  'lien'=>'#','ton'=>'ok'];
}
if (empty($securite['email'])) {
    $alertes[] = ['icone'=>'🔒','titre'=>'Email admin manquant',
                  'desc'=>'Renseignez-le pour recevoir les alertes.',
                  'lien'=>'#general','ton'=>'bad'];
}
if ($espace_total > 0 && ($espace_libre / $espace_total) < 0.10) {
    $alertes[] = ['icone'=>'💽','titre'=>'Espace disque faible',
                  'desc'=>'Moins de 10 % disponibles.',
                  'lien'=>'#','ton'=>'bad'];
}
?>

    <div class="page-title">
      <h1>Paramètres</h1>
      <div class="crumbs">Administration › <b>Paramètres</b></div>
    </div>

    <?php if ($flash): ?>
      <div class="alert <?= e($flash['type']) ?>" style="margin-bottom:14px;">
        <span class="a-ico"><?= $flash['type'] === 'ok' ? '✅' : '⚠️' ?></span>
        <span><strong><?= e($flash['msg']) ?></strong></span>
        <span class="go"></span>
      </div>
    <?php endif; ?>

    <!-- Statistiques -->
    <section class="stats">
      <?php foreach ($stats as $s): ?>
      <div class="card stat">
        <div><strong><?= e($s['valeur']) ?></strong><span><?= e($s['label']) ?></span><em>▲ <?= e($s['tendance']) ?></em></div>
        <div class="s-ico"><?= $s['icone'] ?></div>
      </div>
      <?php endforeach; ?>
    </section>

    <!-- Onglets + Contenu -->
    <section class="settings-layout">
      <div class="card tabs-card">
        <div class="card-head"><h3>⚙️ Sections</h3></div>
        <div class="card-body">
          <ul class="settings-nav" id="settingsNav">
            <li><button type="button" class="is-active" data-tab="general">       <span class="ico">🏢</span> Général</button></li>
            <li><button type="button" data-tab="commissions">                     <span class="ico">💶</span> Commissions</button></li>
            <li><button type="button" data-tab="moderation">                      <span class="ico">🛡️</span> Modération</button></li>
            <li><button type="button" data-tab="systeme">                         <span class="ico">📊</span> État du système</button></li>
            <li><button type="button" data-tab="securite">                        <span class="ico">🔒</span> Sécurité</button></li>
            <li class="sep" aria-hidden="true"></li>
            <li><button type="button" data-tab="logs">                            <span class="ico">📜</span> Activité récente</button></li>
          </ul>
        </div>
      </div>

      <div class="settings-content">

        <!-- ============ GÉNÉRAL ============ -->
        <div class="card settings-panel is-active" data-panel="general">
          <div class="card-head"><h3>🏢 Compte administrateur</h3></div>
          <div class="card-body">
            <form class="settings-form" method="post">
              <input type="hidden" name="action" value="update_admin">
              <div class="field-2">
                <div class="field">
                  <label for="a-prenom">Prénom</label>
                  <input type="text" id="a-prenom" name="prenom" value="<?= e($admin['prenom']) ?>" required>
                </div>
                <div class="field">
                  <label for="a-nom">Nom</label>
                  <input type="text" id="a-nom" name="nom" value="<?= e($admin['nom']) ?>" required>
                </div>
              </div>
              <div class="field-2">
                <div class="field">
                  <label for="a-email">E-mail</label>
                  <input type="email" id="a-email" name="email" value="<?= e($admin['email']) ?>" required>
                </div>
                <div class="field">
                  <label for="a-pwd">Nouveau mot de passe <span class="muted" style="text-transform:none;font-weight:400;">(laisser vide pour conserver)</span></label>
                  <input type="password" id="a-pwd" name="password" minlength="8" placeholder="••••••••">
                </div>
              </div>
              <div class="info-box">
                💡 Vous êtes connecté en tant que <strong><?= e($admin['prenom'] . ' ' . $admin['nom']) ?></strong>
                (<?= e($admin['email']) ?>).
                Compte créé le <strong><?= e($securite['cree_le']) ?></strong>.
              </div>
              <div class="form-actions">
                <button type="reset" class="btn-ghost">Annuler</button>
                <button type="submit" class="btn-gold">💾 Enregistrer</button>
              </div>
            </form>

            <hr style="margin:22px 0;border:none;border-top:1px solid var(--border);">

            <form class="settings-form" method="post">
              <input type="hidden" name="action" value="update_devise">
              <div class="field-2">
                <div class="field">
                  <label for="devise">Devise d'affichage</label>
                  <select id="devise" name="devise">
                    <option value="XOF" <?= $devise === 'XOF' ? 'selected' : '' ?>>XOF (FCFA)</option>
                    <option value="EUR" <?= $devise === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                    <option value="USD" <?= $devise === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                  </select>
                </div>
                <div class="field" style="align-self:end;">
                  <button type="submit" class="btn-gold" style="width:100%;">Appliquer la devise</button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- ============ COMMISSIONS ============ -->
        <div class="card settings-panel" data-panel="commissions">
          <div class="card-head"><h3>💶 Commissions &amp; paiements</h3></div>
          <div class="card-body">
            <div class="info-box" style="margin-bottom:16px;">
              💡 Les taux de commission sont définis dans le code (<code>$TAUX_COMMISSION_DEFAUT</code> = <strong><?= $TAUX_COMMISSION_DEFAUT ?> %</strong>).
              Cette page calcule les <strong>montants réels</strong> observés à partir de la table <code>paiements</code>.
            </div>

            <div class="field-3">
              <div class="field">
                <label>Taux par défaut</label>
                <div class="readonly-val"><?= $TAUX_COMMISSION_DEFAUT ?> %</div>
              </div>
              <div class="field">
                <label>Taux VIP</label>
                <div class="readonly-val"><?= $TAUX_COMMISSION_VIP ?> %</div>
              </div>
              <div class="field">
                <label>Commission estimée</label>
                <div class="readonly-val" style="color:var(--gold-deep);font-weight:800;">
                  <?= number_format($commission_estimee, 0, ',', ' ') ?> <?= e($devise_symbole) ?>
                </div>
              </div>
            </div>

            <div class="field-2" style="margin-top:14px;">
              <div class="field">
                <label>Total encaissé (paiements payés)</label>
                <div class="readonly-val"><?= number_format($total_paiements_montant, 0, ',', ' ') ?> <?= e($devise_symbole) ?></div>
              </div>
              <div class="field">
                <label>Net prestataires</label>
                <div class="readonly-val"><?= number_format($total_paiements_montant - $commission_estimee, 0, ',', ' ') ?> <?= e($devise_symbole) ?></div>
              </div>
            </div>

            <h4 class="sub-title" style="margin-top:18px;">Répartition par statut</h4>
            <table class="mini-table">
              <thead><tr><th>Statut</th><th>Nombre</th><th>Montant</th></tr></thead>
              <tbody>
                <?php foreach ($paiements_par_statut as $p): ?>
                <tr>
                  <td><span class="badge log-<?= $p['statut']==='paye' ? 'ok' : ($p['statut']==='echoue' ? 'bad' : 'warn') ?>"><?= e($p['statut']) ?></span></td>
                  <td><?= (int)$p['n'] ?></td>
                  <td><strong><?= number_format((float)$p['s'], 0, ',', ' ') ?> <?= e($devise_symbole) ?></strong></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($paiements_par_statut)): ?>
                <tr><td colspan="3" class="muted" style="text-align:center;padding:14px;">Aucun paiement enregistré.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>

            <h4 class="sub-title" style="margin-top:18px;">Méthodes utilisées</h4>
            <table class="mini-table">
              <thead><tr><th>Méthode</th><th>Nombre</th></tr></thead>
              <tbody>
                <?php foreach ($paiements_par_methode as $p): ?>
                <tr><td><strong><?= e($p['methode']) ?></strong></td><td><?= (int)$p['n'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($paiements_par_methode)): ?>
                <tr><td colspan="2" class="muted" style="text-align:center;padding:14px;">Aucune donnée.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- ============ MODÉRATION ============ -->
        <div class="card settings-panel" data-panel="moderation" id="moderation">
          <div class="card-head"><h3>🛡️ Modération — files d'attente</h3></div>
          <div class="card-body">
            <p class="muted" style="margin:0 0 14px;">Ces compteurs sont calculés en temps réel à partir de vos tables.</p>
            <div class="mod-grid">
              <?php foreach ($moderation as $m): ?>
              <a class="mod-card <?= $m['nb'] > 0 ? 'has-items' : '' ?>" href="<?= e($m['lien']) ?>">
                <span class="mod-ico"><?= $m['icone'] ?></span>
                <div>
                  <strong><?= (int)$m['nb'] ?></strong>
                  <small><?= e($m['titre']) ?></small>
                </div>
                <span class="go">→</span>
              </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- ============ ÉTAT DU SYSTÈME ============ -->
        <div class="card settings-panel" data-panel="systeme">
          <div class="card-head"><h3>📊 État du système</h3></div>
          <div class="card-body">
            <h4 class="sub-title">Volumétrie des tables</h4>
            <table class="mini-table">
              <thead><tr><th>Table</th><th>Enregistrements</th><th>Dernière activité</th></tr></thead>
              <tbody>
                <tr><td><strong>admin</strong></td><td><?= (int)$inscrit->query("SELECT COUNT(*) FROM admin")->fetchColumn() ?></td><td class="muted">—</td></tr>
                <tr><td><strong>utilisateurs</strong></td><td><?= $nb_clients ?></td><td class="muted"><?= e(human_diff_param($inscrit->query("SELECT MAX(date_inscription) FROM utilisateurs")->fetchColumn())) ?></td></tr>
                <tr><td><strong>prestataire</strong></td><td><?= $nb_prestataires ?></td><td class="muted"><?= e(human_diff_param($last_prestataire)) ?></td></tr>
                <tr><td><strong>prestation</strong></td><td><?= $nb_prestations ?></td><td class="muted"><?= e(human_diff_param($inscrit->query("SELECT MAX(updated_at) FROM prestation")->fetchColumn())) ?></td></tr>
                <tr><td><strong>reservation</strong></td><td><?= $nb_reservations ?></td><td class="muted"><?= e(human_diff_param($last_reservation)) ?></td></tr>
                <tr><td><strong>paiements</strong></td><td><?= $nb_paiements ?></td><td class="muted"><?= e(human_diff_param($inscrit->query("SELECT MAX(created_at) FROM paiements")->fetchColumn())) ?></td></tr>
                <tr><td><strong>messages</strong></td><td><?= $nb_messages ?></td><td class="muted"><?= e(human_diff_param($last_message)) ?></td></tr>
                <tr><td><strong>conversations</strong></td><td><?= (int)$inscrit->query("SELECT COUNT(*) FROM conversations")->fetchColumn() ?></td><td class="muted"><?= e(human_diff_param($inscrit->query("SELECT MAX(updated_at) FROM conversations")->fetchColumn())) ?></td></tr>
                <tr><td><strong>categorie</strong></td><td><?= (int)$inscrit->query("SELECT COUNT(*) FROM categorie")->fetchColumn() ?></td><td class="muted"><?= e(human_diff_param($inscrit->query("SELECT MAX(created_at) FROM categorie")->fetchColumn())) ?></td></tr>
                <tr><td><strong>prestation_image</strong></td><td><?= (int)$inscrit->query("SELECT COUNT(*) FROM prestation_image")->fetchColumn() ?></td><td class="muted">—</td></tr>
              </tbody>
            </table>

            <h4 class="sub-title" style="margin-top:18px;">Serveur</h4>
            <table class="mini-table">
              <tbody>
                <tr><td>Version PHP</td><td><strong><?= e(PHP_VERSION) ?></strong></td></tr>
                <tr><td>Version MySQL</td><td><strong><?= e($inscrit->getAttribute(PDO::ATTR_SERVER_VERSION)) ?></strong></td></tr>
                <tr><td>Espace disque</td><td><strong><?= $espace_utilise_go ?> Go</strong> utilisés sur <?= $espace_total_go ?> Go</td></tr>
                <tr><td>Fuseau PHP</td><td><strong><?= e(date_default_timezone_get()) ?></strong></td></tr>
                <tr><td>Heure serveur</td><td><strong><?= date('d/m/Y H:i:s') ?></strong></td></tr>
                <tr><td>Session ID</td><td><code><?= e(substr($securite['session_id'], 0, 16)) ?>…</code></td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- ============ SÉCURITÉ ============ -->
        <div class="card settings-panel" data-panel="securite" id="securite">
          <div class="card-head"><h3>🔒 Sécurité du compte</h3></div>
          <div class="card-body">
            <table class="mini-table">
              <tbody>
                <tr><td>Email de connexion</td><td><strong><?= e($securite['email']) ?></strong></td></tr>
                <tr><td>Compte créé le</td><td><strong><?= e($securite['cree_le']) ?></strong></td></tr>
                <tr><td>Adresse IP actuelle</td><td><code><?= e($securite['ip']) ?></code></td></tr>
                <tr><td>Navigateur</td><td class="muted" style="font-size:.78rem;"><?= e(mb_substr($securite['user_agent'], 0, 90)) ?><?= mb_strlen($securite['user_agent']) > 90 ? '…' : '' ?></td></tr>
                <tr><td>ID de session</td><td><code><?= e(substr($securite['session_id'], 0, 20)) ?>…</code></td></tr>
              </tbody>
            </table>

            <div class="info-box" style="margin-top:16px;">
              ⚠️ Pour modifier votre mot de passe, rendez-vous dans l'onglet <strong>Général</strong>.
              Les options 2FA, captcha et vérifications e-mail ne sont pas implémentées (aucune table dédiée) —
              ajoutez une table <code>parametres</code> si vous souhaitez les persister.
            </div>

            <div class="form-actions" style="margin-top:20px;">
              <form method="post" action="deconnexion.php" style="margin-left:auto;">
                <button type="submit" class="btn-ghost" style="border-color:#DC2626;color:#DC2626;">🚪 Se déconnecter</button>
              </form>
            </div>
          </div>
        </div>

        <!-- ============ ACTIVITÉ RÉCENTE ============ -->
        <div class="card settings-panel" data-panel="logs">
          <div class="card-head">
            <h3>📜 Activité récente</h3>
            <span class="muted" style="font-size:.78rem;">(agrégée depuis reservation, prestataire, paiements, messages)</span>
          </div>
          <div class="card-body tbl-scroll">
            <table>
              <thead>
                <tr>
                  <th>Quand</th>
                  <th>Source</th>
                  <th>Événement</th>
                  <th>Type</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($logs as $l): ?>
                <tr>
                  <td class="muted"><?= e(human_diff_param($l['quand'])) ?></td>
                  <td><strong><?= e($l['user']) ?></strong></td>
                  <td><?= e($l['action']) ?></td>
                  <td>
                    <span class="badge log-<?= e($l['type']) ?>">
                      <?php
                        echo match($l['type']) {
                          'ok'    => '✅ Succès',
                          'warn'  => '⚠️ Alerte',
                          'bad'   => '🚫 Critique',
                          default => $l['type'],
                        };
                      ?>
                    </span>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="4" class="muted" style="text-align:center;padding:20px;">Aucune activité enregistrée.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </section>

    <!-- À surveiller -->
    <section class="card">
      <div class="card-head"><h3>⚡ À surveiller</h3></div>
      <div class="card-body">
        <div class="alerts">
          <?php foreach ($alertes as $a): ?>
          <a class="alert <?= e($a['ton']) ?>" href="<?= e($a['lien']) ?>">
            <span class="a-ico"><?= $a['icone'] ?></span>
            <span><strong><?= e($a['titre']) ?></strong><small><?= e($a['desc']) ?></small></span>
            <span class="go">→</span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<style>
  .settings-layout { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 16px; align-items: start; }
  .tabs-card { position: sticky; top: calc(var(--top-h) + 22px); }
  .settings-nav { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
  .settings-nav button { width: 100%; display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 10px; border: none; background: transparent; font-family: inherit; font-size: .9rem; font-weight: 600; color: var(--gray); cursor: pointer; text-align: left; transition: all .2s ease; }
  .settings-nav button .ico { width: 20px; text-align: center; }
  .settings-nav button:hover { background: var(--champagne); color: var(--gold-deep); }
  .settings-nav button.is-active { background: var(--gold); color: var(--dark); box-shadow: var(--gold-shadow); }
  .settings-nav .sep { height: 1px; background: var(--border); margin: 8px 6px; }
  .settings-content { display: grid; gap: 16px; min-width: 0; }
  .settings-panel { display: none; }
  .settings-panel.is-active { display: block; animation: fadeInPanel .35s ease; }
  @keyframes fadeInPanel { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
  .settings-form { display: grid; gap: 16px; }
  .field { display: grid; gap: 6px; }
  .field-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
  .field-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
  .field label { font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--gray); }
  .field input[type="text"], .field input[type="email"], .field input[type="password"], .field input[type="tel"], .field input[type="number"], .field select {
    height: 42px; padding: 0 12px; border-radius: 10px; border: 1px solid var(--border);
    background: var(--light); font-family: inherit; font-size: .9rem; color: var(--dark);
    transition: all .2s ease; width: 100%;
  }
  .field input:focus, .field select:focus { outline: none; background: #fff; border-color: var(--gold); box-shadow: 0 0 0 4px rgba(201,162,39,.15); }
  .readonly-val {
    height: 42px; display: flex; align-items: center; padding: 0 12px;
    border-radius: 10px; background: var(--champagne); color: var(--dark);
    font-weight: 800; font-size: .95rem; border: 1px dashed var(--gold);
  }
  .sub-title { font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: var(--gold-deep); margin: 6px 0 8px; }
  .info-box { padding: 12px 16px; border-radius: 10px; background: linear-gradient(135deg, rgba(201,162,39,.08), rgba(232,212,139,.12)); border-left: 3px solid var(--gold); font-size: .86rem; color: var(--gray); line-height: 1.5; }
  .info-box strong { color: var(--dark); }
  .info-box code { background: rgba(42,27,61,.08); padding: 1px 5px; border-radius: 4px; font-size: .82rem; }
  .form-actions { display: flex; gap: 10px; justify-content: flex-end; padding-top: 16px; border-top: 1px solid var(--border); margin-top: 6px; }
  .btn-ghost { height: 40px; padding: 0 18px; border-radius: 10px; background: transparent; color: var(--gray); border: 1px solid var(--border); font-family: inherit; font-weight: 700; font-size: .88rem; cursor: pointer; transition: all .2s ease; }
  .btn-ghost:hover { background: var(--light); color: var(--dark); }
  .mini-table { width: 100%; border-collapse: collapse; font-size: .86rem; }
  .mini-table th { text-align: left; padding: 8px 10px; background: var(--light); font-size: .74rem; text-transform: uppercase; letter-spacing: .5px; color: var(--gray); border-bottom: 1px solid var(--border); }
  .mini-table td { padding: 9px 10px; border-bottom: 1px solid var(--border); }
  .mini-table tr:last-child td { border-bottom: none; }
  .mod-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
  .mod-card { display: grid; grid-template-columns: 44px 1fr auto; gap: 12px; align-items: center; padding: 14px 16px; border-radius: 12px; border: 1px solid var(--border); background: var(--light); transition: all .2s ease; }
  .mod-card:hover { transform: translateY(-2px); box-shadow: var(--shadow); }
  .mod-card .mod-ico { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; background: var(--champagne); }
  .mod-card.has-items { border-color: var(--gold); background: rgba(201,162,39,.06); }
  .mod-card strong { font-size: 1.3rem; display: block; line-height: 1; }
  .mod-card small { font-size: .76rem; color: var(--gray); }
  .mod-card .go { font-weight: 800; color: var(--gold-deep); }
  .badge.log-ok   { background: rgba(16,185,129,.14); color: #047857; }
  .badge.log-warn { background: rgba(201,162,39,.2);  color: var(--gold-deep); }
  .badge.log-bad  { background: rgba(220,38,38,.12);  color: #B91C1C; }
  .alerts { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
  .alert { display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 14px 16px; border-radius: 12px; border: 1px solid var(--border); background: var(--light); transition: all .2s ease; }
  .alert:hover { transform: translateY(-2px); box-shadow: var(--shadow); }
  .alert .a-ico { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; background: var(--champagne); }
  .alert.ok   { border-color: #A7F3D0; background: #F0FDF4; }
  .alert.ok .a-ico { background: #D1FAE5; }
  .alert.bad  { border-color: #FCA5A5; background: #FEF2F2; }
  .alert.bad .a-ico { background: #FEE2E2; }
  .alert strong { display: block; font-size: .9rem; }
  .alert small { display: block; font-size: .76rem; color: var(--gray); margin-top: 2px; }
  .alert .go { font-weight: 800; color: var(--gold-deep); }
  @media (max-width: 1024px) {
    .settings-layout { grid-template-columns: 1fr; }
    .tabs-card { position: static; }
    .settings-nav { display: flex; flex-wrap: wrap; gap: 6px; }
    .settings-nav button { width: auto; padding: 9px 14px; }
    .settings-nav .sep { display: none; }
    .field-3 { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 620px) {
    .field-2, .field-3 { grid-template-columns: 1fr; }
  }
</style>

<?php
ob_start(); ?>
(function () {
  var navBtns = document.querySelectorAll('#settingsNav button');
  var panels  = document.querySelectorAll('.settings-panel');

  function activate(tab) {
    navBtns.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-tab') === tab); });
    panels.forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-panel') === tab); });
  }

  navBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activate(btn.getAttribute('data-tab'));
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });

  /* Support des ancres (#moderation, #securite, #general) au chargement */
  if (location.hash) {
    var tab = location.hash.replace('#','');
    if (document.querySelector('[data-panel="'+tab+'"]')) {
      activate(tab);
    }
  }

  /* Support des liens "lien":"#moderation" dans les alertes */
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var tab = a.getAttribute('href').replace('#','');
      if (document.querySelector('[data-panel="'+tab+'"]')) {
        e.preventDefault();
        activate(tab);
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });
})();
<?php
$page_script = ob_get_clean();

require __DIR__ . '/footer.php';