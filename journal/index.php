<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('journal');

$q = trim((string)(isset($_GET['q']) ? $_GET['q'] : '')); $ac = (string)(isset($_GET['action']) ? $_GET['action'] : '');
$du = (string)(isset($_GET['du']) ? $_GET['du'] : ''); $au = (string)(isset($_GET['au']) ? $_GET['au'] : '');
$w = array(); $p = array();
if ($q !== '') { $w[] = '(utilisateur_nom LIKE ? OR module LIKE ? OR cible LIKE ? OR detail LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
$actions = array('connexion' => 'Connexion', 'echec_connexion' => 'Échec de connexion', 'creation' => 'Création', 'modification' => 'Modification', 'suppression' => 'Suppression', 'vente' => 'Vente', 'paiement' => 'Paiement', 'annulation' => 'Annulation', 'stock' => 'Stock', 'commande' => 'Commande', 'reception' => 'Réception', 'export' => 'Export', 'sauvegarde' => 'Sauvegarde');
if (isset($actions[$ac])) { $w[] = 'action = ?'; $p[] = $ac; }
if (ok_ymd($du)) { $w[] = 'date_action >= ?'; $p[] = $du . ' 00:00:00'; }
if (ok_ymd($au)) { $w[] = 'date_action <= ?'; $p[] = $au . ' 23:59:59'; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$per = (int)(isset($_GET['pp']) ? $_GET['pp'] : 0); if (!in_array($per, array(10, 25, 50, 100), true)) $per = 50;
$total = (int)db_safe_val("SELECT COUNT(*) FROM journal $where", $p, 0);
$pages = max(1, (int)ceil($total / $per)); $page = min(max(1, (int)(isset($_GET['p']) ? $_GET['p'] : 1)), $pages);
$rows = db_safe_all("SELECT * FROM journal $where ORDER BY id DESC LIMIT ? OFFSET ?", array_merge($p, array($per, ($page - 1) * $per)), array());
$filtered = ($w !== array());
$colors = array('connexion' => 'grey', 'echec_connexion' => 'rose', 'creation' => 'green', 'modification' => 'blue', 'suppression' => 'rose', 'vente' => 'green', 'paiement' => 'green', 'annulation' => 'rose', 'stock' => 'sky', 'commande' => 'sky', 'reception' => 'blue', 'export' => 'grey', 'sauvegarde' => 'amber');
page_start('Journal d’activité', 'journal', array('sub' => 'Qui a fait quoi, et quand : connexions, créations, modifications, suppressions, ventes…'));
?>
<form method="get" class="toolbar card-ui" data-live autocomplete="off">
    <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Utilisateur, module, élément…" value="<?php echo e($q) ?>"></div>
    <select name="action" class="form-select" aria-label="Action"><option value="">Toutes les actions</option><?php foreach ($actions as $k => $l): ?><option value="<?php echo e($k) ?>"<?php echo $k === $ac ? ' selected' : '' ?>><?php echo e($l) ?></option><?php endforeach; ?></select>
    <input type="date" name="du" class="form-control form-date" value="<?php echo e(ok_ymd($du) ? $du : '') ?>" title="Du" aria-label="Du">
    <input type="date" name="au" class="form-control form-date" value="<?php echo e(ok_ymd($au) ? $au : '') ?>" title="Au" aria-label="Au">
    <select name="pp" class="form-select form-select-per" aria-label="Lignes par page"><?php foreach (array(10, 25, 50, 100) as $n): ?><option value="<?php echo $n ?>"<?php echo $n === $per ? ' selected' : '' ?>><?php echo $n ?> / page</option><?php endforeach; ?></select>
    <button class="btn btn-primary btn-search" type="submit"><i class="bi bi-search"></i><span>Filtrer</span></button>
    <?php if ($filtered): ?><a class="btn btn-light" href="index.php"><i class="bi bi-x-lg"></i> Réinitialiser</a><?php endif; ?>
</form>
<div id="list-area"><div class="card-ui">
<?php if (!$rows): ?><div class="empty"><div class="empty-icon"><i class="bi bi-journal-text"></i></div><h5>Aucune activité</h5><p class="text-muted mb-0">Rien à afficher pour le moment.</p></div>
<?php else: ?>
    <div class="card-ui-head"><div><strong><?php echo $total ?></strong> événement<?php echo $total > 1 ? 's' : '' ?></div></div>
    <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Module</th><th>Élément</th><th>Détail</th><th>IP</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td class="text-nowrap"><?php echo e(fdate($r['date_action'], true)) ?></td><td><strong><?php echo e($r['utilisateur_nom']) ?></strong></td>
        <td><span class="pill pill-<?php echo e(isset($colors[$r['action']]) ? $colors[$r['action']] : 'grey') ?>"><?php echo e(isset($actions[$r['action']]) ? $actions[$r['action']] : $r['action']) ?></span></td>
        <td><?php echo e($r['module']) ?></td><td><?php echo e($r['cible']) ?></td><td class="text-muted small"><?php echo e($r['detail']) ?></td><td class="text-muted small"><?php echo e($r['ip']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <div class="card-ui-foot"><span class="text-muted small">Page <?php echo $page ?> / <?php echo $pages ?></span><?php echo pager($total, $page, $per) ?></div>
<?php endif; ?></div></div>
<?php page_end();
