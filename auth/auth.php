<?php
/**
 * auth/auth.php — Sessions, connexion, rôles et permissions.
 * Rôles : admin (tout) · employe (consultation + mouvements de stock) — voir role_perms_map() dans config.php
 */
function start_session() {
    if (session_id() !== '') return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('OPTICLOUDSESS');
    session_set_cookie_params(0, '/', '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
    session_start();
}

function auth_user() { return (isset($_SESSION['user']) ? $_SESSION['user'] : null); }

/** Protège la page : utilisateur connecté, toujours actif en base, session non expirée. */
function auth_require() {
    $u = auth_user();
    if (!$u) redirect(url('auth/login.php'));

    if (time() - ((isset($_SESSION['last']) ? $_SESSION['last'] : 0)) > SESSION_IDLE) {
        auth_logout();
        start_session();
        flash('warning', 'Votre session a expiré. Veuillez vous reconnecter.');
        redirect(url('auth/login.php'));
    }
    $_SESSION['last'] = time();

    // On relit le compte à chaque requête : un compte désactivé ou dont le rôle change est pris en compte immédiatement.
    $row = db_safe_one('SELECT id, nom, username, role, actif FROM utilisateur WHERE id = ?', array((int)$u['id']), null);
    if (!$row || (int)$row['actif'] !== 1) {
        auth_logout();
        start_session();
        flash('danger', 'Ce compte n’est plus actif.');
        redirect(url('auth/login.php'));
    }
    $_SESSION['user'] = array('id' => (int)$row['id'], 'nom' => $row['nom'], 'username' => $row['username'], 'role' => $row['role']);
}

function auth_logout() {
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], (isset($p['domain']) ? $p['domain'] : ''), $p['secure'], $p['httponly']);
    }
    if (session_id() !== '') session_destroy();
}

/**
 * Tente une connexion. Retourne null si OK, sinon le message d'erreur à afficher.
 * Protégé contre la force brute (blocage temporaire par session) et contre le chronométrage.
 */
function auth_login($login,$password) {
    if (((isset($_SESSION['lock_until']) ? $_SESSION['lock_until'] : 0)) > time()) {
        return 'Trop de tentatives. Réessayez dans ' . ($_SESSION['lock_until'] - time()) . ' secondes.';
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    // Anti force brute côté serveur (ne dépend pas du cookie de session) : 10 échecs / 15 min par adresse IP
    if ((int)db_safe_val("SELECT COUNT(*) FROM journal WHERE action = 'echec_connexion' AND ip = ? AND date_action >= ?", array($ip, date('Y-m-d H:i:s', time() - 900)), 0) >= 10) {
        return 'Trop de tentatives depuis cette adresse. Réessayez dans quelques minutes.';
    }
    try {
        $u = db_one('SELECT * FROM utilisateur WHERE username = ? OR email = ? LIMIT 1', array($login, $login));
    } catch (Exception $e) {
        error_log('OPTICLOUD login : ' . $e->getMessage());
        return 'La table « utilisateur » est introuvable. Importez d’abord database/mise_a_niveau.sql (base existante) ou database/opticloud_complet.sql (base neuve) dans phpMyAdmin.';
    }
    $hash = (isset($u['motdepasse']) ? $u['motdepasse'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');  // hash factice : même durée de calcul
    $ok = pw_verify($password, $hash) && $u && (int)$u['actif'] === 1;

    if (!$ok) {
        log_activity('echec_connexion', 'Authentification', mb_substr((string)$login, 0, 100));
        $_SESSION['tries'] = ((isset($_SESSION['tries']) ? $_SESSION['tries'] : 0)) + 1;
        if ($_SESSION['tries'] >= LOGIN_MAX_TRIES) {
            $_SESSION['lock_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['tries'] = 0;
        }
        return ($u && (int)$u['actif'] !== 1 && pw_verify($password, $hash))
            ? 'Ce compte est désactivé. Contactez un administrateur.'
            : 'Identifiant ou mot de passe incorrect.';
    }
    if (pw_needs_rehash($hash)) {
        db_exec('UPDATE utilisateur SET motdepasse = ? WHERE id = ?', array(pw_hash($password), (int)$u['id']));
    }
    session_regenerate_id(true);
    $_SESSION['tries'] = 0;
    $_SESSION['user'] = array('id' => (int)$u['id'], 'nom' => $u['nom'], 'username' => $u['username'], 'role' => $u['role']);
    $_SESSION['last'] = time();
    db_safe_exec('UPDATE utilisateur SET derniere_connexion = ? WHERE id = ?', array(date('Y-m-d H:i:s'), (int)$u['id']), null);
    log_activity('connexion', 'Authentification', $u['nom']);
    return null;
}

/* ---------- Permissions ---------- */
function can($perm) {
    $u = auth_user();
    $perms = role_perms_map();
    return $u && in_array($perm, (isset($perms[$u['role']]) ? $perms[$u['role']] : array()), true);
}
function require_can($perm) {
    if (!can($perm)) abort(403, 'Votre rôle ne vous autorise pas à effectuer cette action.');
}
function role_label($r) { $l = role_labels_map(); return (isset($l[$r]) ? $l[$r] : $r); }
function auth_field($key) { $u = auth_user(); return (isset($u[$key]) ? $u[$key] : null); }
