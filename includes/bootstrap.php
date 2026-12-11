<?php
/**
 * includes/bootstrap.php — Point d'entrée commun à TOUTES les pages.
 * Charge la configuration, démarre la session et protège la page (sauf si PUBLIC_PAGE est défini).
 */
define('ROOT_DIR', dirname(dirname(__FILE__)));
$__dir = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
define('BASE', ($__dir === realpath(ROOT_DIR)) ? '' : '../');   // préfixe relatif vers la racine du projet
unset($__dir);

require ROOT_DIR . '/includes/compat.php';   // compatibilité PHP 5.3
require ROOT_DIR . '/config/config.php';

/* Erreurs PHP : jamais affichées aux visiteurs en production (elles sont écrites dans storage/logs/php-error.log) */
if (APP_DEBUG) { ini_set('display_errors', '1'); error_reporting(-1); }
else {
    ini_set('display_errors', '0'); error_reporting(defined('E_DEPRECATED') ? (E_ALL & ~E_DEPRECATED) : E_ALL); ini_set('log_errors', '1');
    $__log = ROOT_DIR . '/storage/logs';
    if (is_dir($__log) && is_writable($__log)) ini_set('error_log', $__log . '/php-error.log');
    unset($__log);
}
require ROOT_DIR . '/config/database.php';
require ROOT_DIR . '/includes/functions.php';
require ROOT_DIR . '/auth/auth.php';
require ROOT_DIR . '/config/modules.php';
require ROOT_DIR . '/includes/stock.php';
require ROOT_DIR . '/includes/activity.php';
require ROOT_DIR . '/includes/ventes.php';
require ROOT_DIR . '/includes/system.php';
require ROOT_DIR . '/includes/crud.php';

send_security_headers();
start_session();
if (!defined('PUBLIC_PAGE')) {
    auth_require();
}
