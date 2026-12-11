<?php
/**
 * includes/compat.php — Compatibilité PHP 5.3
 * Fournit les fonctions modernes (PHP 5.4 → 7) absentes de PHP 5.3. Ne remplace rien si elles existent déjà.
 * Nécessite PHP 5.3.7 minimum (pour les mots de passe bcrypt « $2y$ »).
 */

if (!function_exists('http_response_code')) {
    function http_response_code($code = null) {
        static $current = 200;
        if ($code !== null) {
            $code = (int)$code;
            $current = $code;
            if (!headers_sent()) {
                header('HTTP/1.1 ' . $code, true, $code);
            }
        }
        return $current;
    }
}

if (!function_exists('hash_equals')) {
    /** Comparaison de chaînes à temps constant. */
    function hash_equals($known, $user) {
        $known = (string)$known;
        $user  = (string)$user;
        if (strlen($known) !== strlen($user)) return false;
        $r = 0;
        for ($i = 0, $n = strlen($known); $i < $n; $i++) {
            $r |= ord($known[$i]) ^ ord($user[$i]);
        }
        return $r === 0;
    }
}

if (!function_exists('random_bytes')) {
    /** Octets aléatoires cryptographiquement sûrs (openssl, /dev/urandom, mcrypt, puis repli). */
    function random_bytes($length) {
        $length = (int)$length;
        $bytes = '';
        if (function_exists('openssl_random_pseudo_bytes')) {
            $strong = false;
            $bytes = openssl_random_pseudo_bytes($length, $strong);
            if ($bytes !== false && strlen($bytes) === $length && $strong) return $bytes;
            $bytes = '';
        }
        if (function_exists('mcrypt_create_iv') && DIRECTORY_SEPARATOR === '\\') {
            $b = @mcrypt_create_iv($length, MCRYPT_DEV_URANDOM);
            if ($b !== false && strlen($b) === $length) return $b;
        }
        if (@is_readable('/dev/urandom')) {
            $f = @fopen('/dev/urandom', 'rb');
            if ($f) { $bytes = fread($f, $length); fclose($f); }
            if (strlen($bytes) === $length) return $bytes;
            $bytes = '';
        }
        // Dernier recours (moins sûr) : mélange de sources locales
        while (strlen($bytes) < $length) {
            $bytes .= sha1(uniqid(mt_rand(), true) . microtime() . mt_rand() . (isset($_SERVER['REMOTE_PORT']) ? $_SERVER['REMOTE_PORT'] : ''), true);
        }
        return substr($bytes, 0, $length);
    }
}

if (!function_exists('array_column')) {
    function array_column($input, $columnKey, $indexKey = null) {
        $out = array();
        foreach ((array)$input as $row) {
            if (!is_array($row)) continue;
            if ($columnKey === null) { $val = $row; }
            elseif (array_key_exists($columnKey, $row)) { $val = $row[$columnKey]; }
            else { continue; }
            if ($indexKey !== null && array_key_exists($indexKey, $row)) { $out[$row[$indexKey]] = $val; }
            else { $out[] = $val; }
        }
        return $out;
    }
}

/* ---------- Mots de passe : password_hash() & co ----------
 * - bcrypt (crypt) quand le serveur le permet (PHP >= 5.3, ou Linux),
 * - sinon format interne « $oc1$ » (SHA-1 salé, 10 000 itérations) : PHP 5.2 sous Windows n'a pas bcrypt.
 * password_verify() lit les deux formats ; un mot de passe $oc1$ est automatiquement
 * remplacé par du bcrypt à la prochaine connexion si le serveur le permet.
 */
if (!defined('PASSWORD_DEFAULT')) {
    define('PASSWORD_BCRYPT', 1);
    define('PASSWORD_DEFAULT', 1);
}

function oc_bcrypt_available() {
    return defined('CRYPT_BLOWFISH') && CRYPT_BLOWFISH == 1;
}
function oc_bcrypt_prefix() {
    return version_compare(PHP_VERSION, '5.3.7', '>=') ? '$2y$' : '$2a$';
}
function oc_slow_hash($password, $salt) {
    $h = sha1($salt . $password);
    for ($i = 0; $i < 10000; $i++) {
        $h = sha1($h . $salt . $password);
    }
    return $h;
}

if (!function_exists('password_hash')) {
    function password_hash($password, $algo = 1, $options = array()) {
        $password = (string)$password;
        if (oc_bcrypt_available()) {
            $cost = (isset($options['cost']) ? (int)$options['cost'] : 10);
            if ($cost < 4 || $cost > 31) $cost = 10;
            $alphabet = './ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            $raw = random_bytes(22);
            $salt = '';
            for ($i = 0; $i < 22; $i++) $salt .= $alphabet[ord($raw[$i]) & 63];
            $hash = crypt($password, oc_bcrypt_prefix() . sprintf('%02d', $cost) . '$' . $salt);
            if (is_string($hash) && strlen($hash) === 60) return $hash;
        }
        $salt = substr(bin2hex(random_bytes(8)), 0, 16);
        return '$oc1$' . $salt . '$' . oc_slow_hash($password, $salt);
    }
}

if (!function_exists('password_verify')) {
    function password_verify($password, $hash) {
        $password = (string)$password;
        $hash = (string)$hash;
        if (strpos($hash, '$oc1$') === 0) {
            $parts = explode('$', $hash);              // '', 'oc1', salt, hash
            if (count($parts) !== 4) return false;
            return hash_equals($parts[3], oc_slow_hash($password, $parts[2]));
        }
        if (strlen($hash) !== 60 || !oc_bcrypt_available()) return false;
        if (substr($hash, 0, 4) === '$2y$' && version_compare(PHP_VERSION, '5.3.7', '<')) {
            $hash = '$2a$' . substr($hash, 4);         // même algorithme pour les mots de passe ASCII
        }
        $calc = crypt($password, $hash);
        return is_string($calc) && hash_equals($hash, $calc);
    }
}

if (!function_exists('password_needs_rehash')) {
    function password_needs_rehash($hash, $algo = 1, $options = array()) {
        $hash = (string)$hash;
        if (!oc_bcrypt_available()) return false;       // on garde ce que le serveur sait faire
        $cost = (isset($options['cost']) ? (int)$options['cost'] : 10);
        return !preg_match('/^\$2[ya]\$' . sprintf('%02d', $cost) . '\$/', $hash);
    }
}

/* ---------- Fonctions utilisées par l'application (gèrent bcrypt ET le format interne $oc1$) ---------- */
function pw_hash($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
function pw_verify($password, $hash) {
    $hash = (string)$hash;
    if (strpos($hash, '$oc1$') === 0) {
        $parts = explode('$', $hash);                   // '', 'oc1', salt, hash
        return count($parts) === 4 && hash_equals($parts[3], oc_slow_hash((string)$password, $parts[2]));
    }
    return password_verify($password, $hash);
}
function pw_needs_rehash($hash) {
    $hash = (string)$hash;
    if (strpos($hash, '$oc1$') === 0) return oc_bcrypt_available();   // remplacé par du bcrypt si possible
    return password_needs_rehash($hash, PASSWORD_DEFAULT);
}
