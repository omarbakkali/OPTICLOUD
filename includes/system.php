<?php
/** includes/system.php — Contrôles de santé et de sécurité (page « État du système » + alerte mot de passe de démonstration). */

/** Le compte connecté utilise-t-il encore un mot de passe de démonstration ? */
function demo_password_in_use() {
    $u = auth_user();
    if (!$u) return false;
    $demo = array('admin' => 'Admin@2026', 'employe' => 'Employe@2026');
    if (!isset($demo[$u['username']])) return false;
    $h = db_safe_val('SELECT motdepasse FROM utilisateur WHERE id = ?', array((int)$u['id']), '');
    return $h !== '' && pw_verify($demo[$u['username']], $h);
}

/** Liste de contrôles : array(array(statut 'ok'|'warn'|'bad', libellé, conseil)). */
function system_checks() {
    $c = array();
    $c[] = array(version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'warn', 'Version de PHP : ' . PHP_VERSION,
        version_compare(PHP_VERSION, '7.4.0', '>=') ? 'Version récente.' : 'Fonctionne, mais cette version n’est plus maintenue : sur un hébergement, choisissez PHP 8.1 ou plus récent.');
    foreach (array('mbstring' => 'obligatoire pour les accents et les exports', 'json' => 'obligatoire', 'session' => 'obligatoire') as $ext => $why)
        $c[] = array(extension_loaded($ext) ? 'ok' : 'bad', 'Extension ' . $ext, extension_loaded($ext) ? 'Activée.' : 'Manquante : ' . $why . '.');
    $c[] = array((extension_loaded('pdo_mysql') || function_exists('mysql_connect')) ? 'ok' : 'bad', 'Accès MySQL', extension_loaded('pdo_mysql') ? 'pdo_mysql actif (recommandé).' : 'Ancienne extension mysql utilisée : activez pdo_mysql si possible.');

    $ver = db_safe_val('SELECT VERSION()', array(), '');
    $c[] = array($ver !== '' ? 'ok' : 'bad', 'Base de données : ' . ($ver !== '' ? $ver : 'inaccessible'), $ver !== '' ? 'Connexion réussie (base « ' . DB_NAME . ' »).' : 'Vérifiez config/config.php (ou config.local.php).');
    $miss = array();
    foreach (array_keys(db_schema_expected()) as $t) if (db_safe_val("SELECT COUNT(*) FROM `$t`", array(), -1) === -1) $miss[] = $t;
    $c[] = array($miss ? 'bad' : 'ok', 'Tables de l’application', $miss ? 'Tables manquantes : ' . implode(', ', $miss) . ' → importez database/nouveautes_v4.sql ou mise_a_niveau.sql.' : 'Toutes les tables sont présentes.');

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $local = in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', array('127.0.0.1', '::1'), true);
    $c[] = array($https ? 'ok' : ($local ? 'ok' : 'warn'), 'Connexion sécurisée (HTTPS)', $https ? 'Active.' : ($local ? 'Non nécessaire en local.' : 'Non active : sur Internet, activez le certificat SSL gratuit de votre hébergeur (Let’s Encrypt).'));
    $c[] = array(APP_DEBUG ? 'warn' : 'ok', 'Affichage des erreurs', APP_DEBUG ? 'APP_DEBUG est activé : désactivez-le en production (config.php).' : 'Erreurs masquées aux visiteurs (journal : storage/logs).');
    $logdir = ROOT_DIR . '/storage/logs';
    $c[] = array(is_dir($logdir) && is_writable($logdir) ? 'ok' : 'warn', 'Dossier de journaux (storage/logs)', is_writable($logdir) ? 'Accessible en écriture.' : 'Non inscriptible : donnez les droits d’écriture (755/775) à ce dossier.');
    $c[] = array(is_file(ROOT_DIR . '/.htaccess') ? 'ok' : 'warn', 'Protection des dossiers (.htaccess)', is_file(ROOT_DIR . '/.htaccess') ? 'Présent : config, database et includes ne sont pas accessibles depuis Internet.' : 'Fichier .htaccess absent : vos dossiers sensibles pourraient être exposés.');

    $demo = 0;
    foreach (array('admin' => 'Admin@2026', 'employe' => 'Employe@2026') as $u => $pw) {
        $h = db_safe_val('SELECT motdepasse FROM utilisateur WHERE username = ? AND actif = 1', array($u), '');
        if ($h !== '' && pw_verify($pw, $h)) $demo++;
    }
    $c[] = array($demo ? 'bad' : 'ok', 'Mots de passe de démonstration', $demo ? $demo . ' compte(s) utilisent encore le mot de passe fourni avec l’application : changez-les (Utilisateurs → Modifier) ou désactivez ces comptes.' : 'Aucun compte avec un mot de passe par défaut.');

    $last = db_safe_val("SELECT MAX(date_action) FROM journal WHERE action = 'sauvegarde'", array(), null);
    $age = $last ? (time() - strtotime($last)) / 86400 : null;
    $c[] = array($last && $age <= 14 ? 'ok' : 'warn', 'Dernière sauvegarde', $last ? 'Le ' . fdate($last, true) . ($age > 14 ? ' — pensez à en refaire une.' : '.') : 'Aucune sauvegarde faite depuis l’application : Administration → Sauvegarde.');
    return $c;
}
