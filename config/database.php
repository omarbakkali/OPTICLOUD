<?php
/**
 * config/database.php — Connexion PDO (ou extension mysql en secours) + petites fonctions d'accès aux données.
 * TOUTES les requêtes de l'application passent par db_run() : requêtes préparées uniquement.
 */
function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $isMysql = (strpos(DB_DSN, 'mysql:') === 0);
            // PDO MySQL si disponible, sinon connexion de secours avec l'extension « mysql » (PHP 5.2 / WAMP sans php_pdo_mysql)
            $pdoOk = class_exists('PDO') && (!$isMysql || in_array('mysql', PDO::getAvailableDrivers()));
            if (getenv('OPTICLOUD_LEGACY')) $pdoOk = false;
            if ($pdoOk) {
                $opts = array(
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => true,   // plus fiable avec les anciens pilotes MySQL
                );
                $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, $opts);
                if ($isMysql) {
                    // Les vieux PHP ignorent « charset= » dans le DSN : on force l'encodage de la connexion
                    $pdo->exec('SET NAMES ' . DB_CHARSET);
                }
            } elseif (function_exists('mysql_connect')) {
                require_once dirname(__FILE__) . '/db_legacy.php';
                $pdo = new OcMysql(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_CHARSET);
            } else {
                throw new Exception('Aucune extension MySQL disponible : activez php_pdo_mysql (ou php_mysql) dans PHP.');
            }
        } catch (Exception $e) {
            error_log('OPTICLOUD connexion BD : ' . $e->getMessage());
            http_response_code(500);
            exit('<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;padding:40px">'
               . '<h2>Connexion à la base de données impossible</h2>'
               . '<p>Vérifiez que MySQL est démarré dans WAMP, que la base <b>' . htmlspecialchars(DB_NAME)
               . '</b> existe et que les identifiants de <code>config/config.php</code> sont corrects.</p>'
               . '<p style="color:#666">Détail : ' . htmlspecialchars($e->getMessage()) . '</p></body>');
        }
    }
    return $pdo;
}

/** Exécute une requête préparée. $params : tableau positionnel (?) — les entiers sont liés en INT. */
function db_run($sql, array $params = array()) {
    $pdo = db();
    $st  = $pdo->prepare($sql);
    if (!($pdo instanceof PDO)) {                 // connexion de secours (extension mysql)
        $st->execute(array_values($params));
        return $st;
    }
    $i  = 1;
    foreach ($params as $v) {
        if ($v === null)        { $st->bindValue($i, null, PDO::PARAM_NULL); }
        elseif (is_int($v))     { $st->bindValue($i, $v, PDO::PARAM_INT); }
        elseif (is_bool($v))    { $st->bindValue($i, $v ? 1 : 0, PDO::PARAM_INT); }
        else                    { $st->bindValue($i, (string)$v, PDO::PARAM_STR); }
        $i++;
    }
    $st->execute();
    return $st;
}
function db_all($sql, array $p = array()) { return db_run($sql, $p)->fetchAll(); }
function db_one($sql, array $p = array())          { $r = db_run($sql, $p)->fetch(); return $r === false ? null : $r; }
function db_val($sql, array $p = array(), $default = 0)
{
    $r = db_run($sql, $p)->fetch();              // première colonne de la première ligne
    if ($r === false || $r === null || !count($r)) return $default;
    $v = reset($r);
    return $v === null ? $default : $v;
}
function db_exec($sql, array $p = array()) { return db_run($sql, $p)->rowCount(); }

/** Versions « sans exception » pour les statistiques : retournent la valeur par défaut en cas d'erreur. */
function db_safe_val($sql, $p = array(), $default = 0)      { try { return db_val($sql, $p, $default); } catch (Exception $e) { error_log('OPTICLOUD : ' . $e->getMessage()); return $default; } }
function db_safe_all($sql, $p = array(), $default = array()) { try { return db_all($sql, $p); }          catch (Exception $e) { error_log('OPTICLOUD : ' . $e->getMessage()); return $default; } }
function db_safe_one($sql, $p = array(), $default = null)    { try { return db_one($sql, $p); }          catch (Exception $e) { error_log('OPTICLOUD : ' . $e->getMessage()); return $default; } }
function db_safe_exec($sql, $p = array(), $default = 0)      { try { return db_exec($sql, $p); }         catch (Exception $e) { error_log('OPTICLOUD : ' . $e->getMessage()); return $default; } }

/** Annule la transaction en cours sans erreur si aucune n'est active (PDO::inTransaction() n'existe pas avant PHP 5.3.3). */
function db_rollback_safe($pdo) { try { $pdo->rollBack(); } catch (Exception $e) { /* rien à annuler */ } }

/**
 * Compare la base réelle à ce que l'application attend (tables + colonnes).
 * Retourne la liste des problèmes (vide = tout est bon). Uniquement pour MySQL.
 */
function db_check() {
    static $res = null;
    if ($res !== null) return $res;
    $res = array();
    try {
        $pdoDb = db();
        if (($pdoDb instanceof PDO) && $pdoDb->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') return $res;
        $need = db_schema_expected();
        $names = "'" . implode("','", array_keys($need)) . "'";
        $have = array();
        foreach (db_all("SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($names)") as $r) {
            $have[strtolower($r['t'])][strtolower($r['c'])] = true;
        }
        foreach ($need as $table => $cols) {
            if (empty($have[$table])) { $res[] = "Table manquante : $table"; continue; }
            foreach ($cols as $col) {
                if (empty($have[$table][strtolower($col)])) $res[] = "Colonne manquante : $table.$col";
            }
        }
    } catch (Exception $e) { /* base inaccessible : géré ailleurs */ }
    return $res;
}
