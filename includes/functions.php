<?php
/** includes/functions.php — Fonctions utilitaires communes */

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url($path = '') { return BASE . $path; }
function redirect($to) { header('Location: ' . $to); exit; }
function ucf($s) { return mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($s, 1, null, 'UTF-8'); }

function send_security_headers() {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') header('Strict-Transport-Security: max-age=31536000');
}

/* ---------- Messages flash (confirmation / erreur après une action) ---------- */
function flash($type,$msg) { $_SESSION['flash'][] = array('t' => $type, 'm' => $msg); }
function flash_take() { $f = (isset($_SESSION['flash']) ? $_SESSION['flash'] : array()); unset($_SESSION['flash']); return $f; }

/* ---------- Protection CSRF (tous les formulaires POST) ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    $ok = isset($_POST['_csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['_csrf']);
    if (!$ok) abort(400, 'Jeton de sécurité invalide ou expiré. Retournez à la page précédente, actualisez-la puis recommencez.');
}

/* ---------- Formats ---------- */
function money($v) { return number_format((float)$v, 2, ',', ' ') . ' ' . CURRENCY; }
function fdate($v,$withTime = false) {
    if (!$v) return '—';
    $t = strtotime((string)$v);
    return $t ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $t) : e($v);
}

/** Reconstruit la query-string courante en modifiant/supprimant des paramètres. */
function qs(array $set = array(), array $remove = array()) {
    $q = $_GET;
    foreach ($remove as $k) unset($q[$k]);
    foreach ($set as $k => $v) $q[$k] = $v;
    $s = http_build_query($q);
    return $s === '' ? '' : '?' . $s;
}

/** Page d'erreur (403, 404, 400…) : utilise la mise en page si l'utilisateur est connecté. */
function abort($code,$msg) {
    http_response_code($code);
    if (function_exists('auth_user') && auth_user()) {
        page_start($code === 403 ? 'Accès refusé' : 'Erreur', '');
        echo '<div class="card-ui text-center p-5"><div class="empty-icon"><i class="bi bi-shield-exclamation"></i></div>'
           . '<h3>' . ($code === 403 ? 'Accès refusé' : 'Une erreur est survenue') . '</h3>'
           . '<p class="text-muted mb-4">' . e($msg) . '</p>'
           . '<a class="btn btn-primary" href="' . e(url('dashboard/index.php')) . '"><i class="bi bi-speedometer2"></i> Retour au tableau de bord</a></div>';
        page_end();
    } else {
        echo '<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;padding:40px"><h2>Erreur ' . $code . '</h2><p>' . e($msg) . '</p>'
           . '<p><a href="' . e(url('auth/login.php')) . '">Retour à la connexion</a></p></body>';
    }
    exit;
}

/* ---------- Pagination ---------- */
function pager_link($p, $label, $active = false, $disabled = false) {
    $cls = 'page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '');
    return '<li class="' . $cls . '"><a class="page-link" data-ajax href="' . e($disabled ? '#' : qs(array('p' => $p))) . '">' . $label . '</a></li>';
}

function pager($total,$page,$per) {
    $pages = max(1, (int)ceil($total / $per));
    if ($pages <= 1) return '';
    $h = '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">';
    $h .= pager_link($page - 1, '<i class="bi bi-chevron-left"></i>', false, $page <= 1);
    $show = array();
    foreach (array(1, $page - 1, $page, $page + 1, $pages) as $n) { if ($n >= 1 && $n <= $pages && !in_array($n, $show)) $show[] = $n; }
    sort($show);
    $prev = 0;
    foreach ($show as $n) {
        if ($n - $prev > 1) $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $h .= pager_link($n, $n, $n === $page);
        $prev = $n;
    }
    $h .= pager_link($page + 1, '<i class="bi bi-chevron-right"></i>', false, $page >= $pages);
    return $h . '</ul></nav>';
}

/** Mise en page : header.php + sidebar.php avant le contenu, footer.php après. */
function page_start($title,$active = '', array $opts = array()) {
    $GLOBALS['PAGE'] = array('title' => $title, 'active' => $active) + $opts;
    include ROOT_DIR . '/includes/header.php';
}
function page_end($extraJs = '') {
    $GLOBALS['PAGE']['extra_js'] = $extraJs;
    include ROOT_DIR . '/includes/footer.php';
}

/* ---------- JSON pour <script> (JSON_HEX_* n'existent pas avant PHP 5.3) ---------- */
function json_for_script($data) {
    return str_replace(array('<', '>', '&'), array('\\u003C', '\\u003E', '\\u0026'), json_encode($data));
}

/* ---------- Comparateurs pour usort() (pas de closures en PHP 5.2) ---------- */
function cmp_stock_desc($a, $b) { return (int)$b['stock'] - (int)$a['stock']; }
function cmp_stock_asc($a, $b)  { return (int)$a['stock'] - (int)$b['stock']; }
function cmp_date_desc($a, $b)  { return strcmp((string)$b['date'], (string)$a['date']); }
function cmp_label_ci($a, $b)   { return strcasecmp($a['label'], $b['label']); }

/** Balises <link> du favicon (SVG + ICO + icône tactile) — à placer dans <head> */
function favicon_tags() {
    $h  = '<link rel="icon" type="image/svg+xml" href="' . e(url('assets/images/icons/favicon.svg')) . '">' . "\n";
    $h .= '<link rel="icon" type="image/x-icon" href="' . e(url('favicon.ico')) . '">' . "\n";
    $h .= '<link rel="apple-touch-icon" href="' . e(url('assets/images/icons/apple-touch-icon.png')) . '">' . "\n";
    $h .= '<meta name="theme-color" content="#0b1b3a">' . "\n";
    return $h;
}
