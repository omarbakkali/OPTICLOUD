<?php
/** includes/activity.php — Journal d'activité : qui a fait quoi, et quand. N'interrompt jamais l'application en cas de problème. */
function log_activity($action, $module = '', $cible = '', $detail = '') {
    $u = auth_user();
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    db_safe_exec('INSERT INTO journal (date_action, utilisateur_id, utilisateur_nom, action, module, cible, detail, ip) VALUES (?,?,?,?,?,?,?,?)',
        array(date('Y-m-d H:i:s'), $u ? (int)$u['id'] : null, $u ? $u['nom'] : null, mb_substr((string)$action, 0, 30), mb_substr((string)$module, 0, 40),
              mb_substr((string)$cible, 0, 200), mb_substr((string)$detail, 0, 255), mb_substr($ip, 0, 45)));
    if (mt_rand(1, 200) === 1) db_safe_exec('DELETE FROM journal WHERE date_action < ?', array(date('Y-m-d H:i:s', time() - 400 * 86400)));
}
