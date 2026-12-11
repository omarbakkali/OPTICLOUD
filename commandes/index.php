<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('purchases');

$q = trim((string)(isset($_GET['q']) ? $_GET['q'] : '')); $st = (string)(isset($_GET['statut']) ? $_GET['statut'] : '');
$w = array(); $p = array();
if ($q !== '') { $w[] = '(numero LIKE ? OR fournisseur_nom LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
$sts = cmd_statuts(); if (isset($sts[$st])) { $w[] = 'statut = ?'; $p[] = $st; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$per = (int)(isset($_GET['pp']) ? $_GET['pp'] : 0); if (!in_array($per, array(10, 25, 50, 100), true)) $per = 25;
$total = (int)db_safe_val("SELECT COUNT(*) FROM commande_fournisseur $where", $p, 0);
$pages = max(1, (int)ceil($total / $per)); $page = min(max(1, (int)(isset($_GET['p']) ? $_GET['p'] : 1)), $pages);
$rows = db_safe_all("SELECT * FROM commande_fournisseur $where ORDER BY idcommande DESC LIMIT ? OFFSET ?", array_merge($p, array($per, ($page - 1) * $per)), array());
$filtered = ($w !== array());
page_start('Commandes fournisseurs', 'commandes', array('sub' => 'Bons de commande : réceptionnez-les pour mettre à jour le stock automatiquement.',
    'actions' => '<a class="btn btn-primary" href="nouvelle.php"><i class="bi bi-plus-lg"></i> Nouvelle commande</a>'));
?>
<form method="get" class="toolbar card-ui" data-live autocomplete="off">
    <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="N° de commande, fournisseur…" value="<?php echo e($q) ?>"></div>
    <select name="statut" class="form-select" aria-label="Statut"><option value="">Tous les statuts</option><?php foreach ($sts as $k => $l): ?><option value="<?php echo e($k) ?>"<?php echo $k === $st ? ' selected' : '' ?>><?php echo e($l) ?></option><?php endforeach; ?></select>
    <select name="pp" class="form-select form-select-per" aria-label="Lignes par page"><?php foreach (array(10, 25, 50, 100) as $n): ?><option value="<?php echo $n ?>"<?php echo $n === $per ? ' selected' : '' ?>><?php echo $n ?> / page</option><?php endforeach; ?></select>
    <button class="btn btn-primary btn-search" type="submit"><i class="bi bi-search"></i><span>Filtrer</span></button>
    <?php if ($filtered): ?><a class="btn btn-light" href="index.php"><i class="bi bi-x-lg"></i> Réinitialiser</a><?php endif; ?>
</form>
<div id="list-area"><div class="card-ui">
<?php if (!$rows): ?>
    <div class="empty"><div class="empty-icon"><i class="bi bi-truck"></i></div><h5>Aucune commande</h5><p class="text-muted mb-3"><?php echo $filtered ? 'Aucune commande ne correspond.' : 'Aucune commande fournisseur pour le moment.' ?></p>
    <?php if (!$filtered): ?><a class="btn btn-primary" href="nouvelle.php"><i class="bi bi-plus-lg"></i> Créer une commande</a><?php endif; ?></div>
<?php else: ?>
    <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>N°</th><th>Date</th><th>Fournisseur</th><th class="text-end">Total</th><th class="text-center">Statut</th><th>Réception</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $c): ?><tr>
        <td><a href="voir.php?id=<?php echo (int)$c['idcommande'] ?>"><code class="code-chip"><?php echo e($c['numero']) ?></code></a></td>
        <td><?php echo e(fdate($c['date_commande'])) ?></td><td><strong><?php echo e($c['fournisseur_nom']) ?></strong></td>
        <td class="text-end"><span class="money"><?php echo e(money($c['total'])) ?></span></td><td class="text-center"><?php echo cmd_badge($c['statut']) ?></td>
        <td class="text-muted small"><?php echo $c['date_reception'] ? e(fdate($c['date_reception'], true)) : '—' ?></td>
        <td class="text-end actions"><a class="btn-icon" href="voir.php?id=<?php echo (int)$c['idcommande'] ?>" title="Consulter"><i class="bi bi-eye"></i></a></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <div class="card-ui-foot"><span class="text-muted small">Page <?php echo $page ?> / <?php echo $pages ?></span><?php echo pager($total, $page, $per) ?></div>
<?php endif; ?></div></div>
<?php page_end();
