<?php
/**
 * config/config.php — Paramètres généraux · OPTI CLOUD PRO
 * C'est le SEUL fichier à modifier pour adapter l'application à votre serveur.
 */
/* Hébergement : copiez config.local.example.php en config.local.php et mettez-y VOS réglages (base de données, magasin…).
   Ce fichier est prioritaire et n'est jamais écrasé quand vous mettez à jour l'application. */
if (is_file(dirname(__FILE__) . '/config.local.php')) require dirname(__FILE__) . '/config.local.php';
if (!defined('APP_DEBUG')) define('APP_DEBUG', false);   // true = afficher les erreurs PHP (développement uniquement)

if (!defined('APP_NAME')) define('APP_NAME', 'OPTI CLOUD');
if (!defined('APP_SUB')) define('APP_SUB', 'Gestion de cabinet d’opticien');
if (!defined('APP_VERSION')) define("APP_VERSION", "4.2");

/* ---- Base de données (WAMP par défaut : utilisateur root, sans mot de passe) ---- */
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'opticloud');   // nom EXACT de votre base dans phpMyAdmin
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8');
/* DSN complet. La variable d'environnement OPTICLOUD_DSN sert uniquement aux tests automatisés. */
$__dsn = getenv('OPTICLOUD_DSN');
if (!defined('DB_DSN')) define('DB_DSN', $__dsn ? $__dsn : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET);
unset($__dsn);

date_default_timezone_set('Africa/Casablanca');

/* ---- Votre magasin (affiché sur les factures) ---- */
if (!defined('SHOP_NAME')) define('SHOP_NAME', 'Optique Vision Plus');
if (!defined('SHOP_ADDRESS')) define('SHOP_ADDRESS', '12 Avenue Mohammed V, Casablanca');
if (!defined('SHOP_PHONE')) define('SHOP_PHONE', '05 22 00 00 00');
if (!defined('SHOP_EMAIL')) define('SHOP_EMAIL', 'contact@opticloud.ma');
if (!defined('SHOP_LEGAL')) define('SHOP_LEGAL', 'ICE : 000000000000000 · RC : 000000 · IF : 00000000');
if (!defined('SHOP_FOOTER')) define('SHOP_FOOTER', 'Merci de votre confiance. Garantie 1 an sur les montures, 2 ans sur les verres (hors casse).');

/* ---- Affichage ---- */
if (!defined('CURRENCY')) define('CURRENCY', 'MAD');
if (!defined('TVA_RATE')) define('TVA_RATE', 20);                // TVA en % (les prix saisis sont TTC)
if (!defined('PER_PAGE')) define('PER_PAGE', 10);               // lignes par page dans les tableaux

/* ---- Sécurité ---- */
if (!defined('SESSION_IDLE')) define('SESSION_IDLE', 3600);         // déconnexion automatique après 1 h d'inactivité
if (!defined('LOGIN_MAX_TRIES')) define('LOGIN_MAX_TRIES', 5);         // tentatives de connexion avant blocage temporaire
if (!defined('LOGIN_LOCK_SECONDS')) define('LOGIN_LOCK_SECONDS', 120);    // durée du blocage

/* ---- Stock : un produit est « faible » entre 1 et ce seuil (0 = rupture) ---- */
function stock_faible_map() { return array('monture' => 10, 'lentille' => 20, 'verre' => 10); }

/* ---- Permissions par rôle (un seul endroit pour tout modifier) ---- */
function role_perms_map() {
    return array(
    'admin'   => array('view', 'create', 'edit', 'delete', 'print', 'export', 'stock', 'users', 'clients', 'sales', 'reports', 'purchases', 'journal', 'backup'),
    'employe' => array('view', 'print', 'export', 'stock', 'clients', 'sales'),
    );
}
function role_labels_map() { return array('admin' => 'Administrateur', 'employe' => 'Employé'); }
