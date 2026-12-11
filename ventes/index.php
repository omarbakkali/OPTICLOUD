<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('sales');

$q = trim((string)(isset($_GET['q']) ? $_GET['q'] : '')); $st = (string)(isset($_GET['statut']) ? $_GET['statut'] : '');
$du = (string)(isset($_GET['du']) ? $_GET['du'] : ''); $au = (string)(isset($_GET['au']) ? $_GET['au'] : '');
$w = array(); $p = array();
if ($q !== '') { $w[] = '(numero LIKE ? OR client_nom LIKE ? OR utilisateur_nom LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$sts = vente_statuts();
if (isset($sts[$st])) { $w[] = 'statut = ?'; $p[] = $st; }
if (ok_ymd($du)) { $w[] = 'date_vente >= ?'; $p[] = $du . ' 00:00:00'; }
if (ok_ymd($au)) { $w[] = 'date_vente <= ?'; $p[] = $au . ' 23:59:59'; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$per = (int)(isset($_GET['pp']) ? $_GET['pp'] : 0); if (!in_array($per, array(10, 25, 50, 100), true)) $per = 25;
$sum = db_safe_one("SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN statut <> 'annulee' THEN total ELSE 0 END),0) AS ca,
        COALESCE(SUM(CASE WHEN statut <> 'annulee' THEN paye ELSE 0 END),0) AS paye,
        COALESCE(SUM(CASE WHEN statut IN ('impayee','partielle') THEN total - paye ELSE 0 END),0) AS reste FROM vente $where", $p, array('n' => 0, 'ca' => 0, 'paye' => 0, 'reste' => 0));
$total = (int)$sum['n']; $pages = max(1, (int)ceil($total / $per));
$page = min(max(1, (int)(isset($_GET['p']) ? $_GET['p'] : 1)), $pages);
$rows = db_safe_all("SELECT * FROM vente $where ORDER BY idvente DESC LIMIT ? OFFSET ?", array_merge($p, array($per, ($page - 1) * $per)), array());
$filtered = ($w !== array());

page_start('Ventes', 'ventes', array('sub' => 'Toutes les ventes et factures, avec leur état de paiement.',
    'actions' => '<a class="btn btn-primary" href="nouvelle.php"><i class="bi bi-plus-lg"></i> Nouvelle vente</a>'));
?>
<form method="get" class="toolbar card-ui" data-live autocomplete="off">
    <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="N° de facture, client, vendeur…" value="<?php echo e($q) ?>"></div>
    <select name="statut" class="form-select" aria-label="Statut"><option value="">Tous les statuts</option><?php foreach ($sts as $k => $l): ?><option value="<?php echo e($k) ?>"<?php echo $k === $st ? ' selected' : '' ?>><?php echo e($l) ?></option><?php endforeach; ?></select>
    <input type="date" name="du" class="form-control form-date" value="<?php echo e(ok_ymd($du) ? $du : '') ?>" title="Du" aria-label="Du">
    <input type="date" name="au" class="form-control form-date" value="<?php echo e(ok_ymd($au) ? $au : '') ?>" title="Au" aria-label="Au">
    <select name="pp" class="form-select form-select-per" aria-label="Lignes par page"><?php foreach (array(10, 25, 50, 100) as $n): ?><option value="<?php echo $n ?>"<?php echo $n === $per ? ' selected' : '' ?>><?php echo $n ?> / page</option><?php endforeach; ?></select>
    <button class="btn btn-primary btn-search" type="submit"><i class="bi bi-search"></i><span>Filtrer</span></button>
    <?php if ($filtered): ?><a class="btn btn-light" href="index.php"><i class="bi bi-x-lg"></i> Réinitialiser</a><?php endif; ?>
</form>
<div id="list-area">
    <div class="kpi-grid kpi-grid-3 mb-3">
        <div class="kpi kpi-blue"><span class="kpi-icon"><i class="bi bi-receipt"></i></span><span><span class="kpi-val"><?php echo $total ?></span><span class="kpi-label">Ventes</span></span></div>
        <div class="kpi kpi-green"><span class="kpi-icon"><i class="bi bi-cash-stack"></i></span><span><span class="kpi-val"><?php echo e(money($sum['ca'])) ?></span><span class="kpi-label">Chiffre d’affaires (hors annulées)</span></span></div>
        <div class="kpi kpi-amber"><span class="kpi-icon"><i class="bi bi-hourglass-split"></i></span><span><span class="kpi-val"><?php echo e(money($sum['reste'])) ?></span><span class="kpi-label">Reste à encaisser</span></span></div>
    </div>
    <div class="card-ui">
    <?php if (!$rows): ?>
        <div class="empty"><div class="empty-icon"><i class="bi bi-receipt"></i></div><h5>Aucune vente</h5>
            <p class="text-muted mb-3"><?php echo $filtered ? 'Aucune vente ne correspond à ces filtres.' : 'Aucune vente enregistrée pour le moment.' ?></p>
            <?php if (!$filtered): ?><a class="btn btn-primary" href="nouvelle.php"><i class="bi bi-plus-lg"></i> Créer la première vente</a><?php endif; ?></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>N°</th><th>Date</th><th>Client</th><th class="text-end">Total</th><th class="text-end">Payé</th><th class="text-end">Reste</th><th class="text-center">Statut</th><th>Vendeur</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php foreach ($rows as $v): $reste = $v['statut'] === 'annulee' ? 0 : max(0, (float)$v['total'] - (float)$v['paye']); ?>
            <tr>
                <td><a href="voir.php?id=<?php echo (int)$v['idvente'] ?>"><code class="code-chip"><?php echo e($v['numero']) ?></code></a></td>
                <td><?php echo e(fdate($v['date_vente'], true)) ?></td>
                <td><?php echo $v['client_nom'] ? '<strong>' . e($v['client_nom']) . '</strong>' : '<span class="text-muted">Client de passage</span>' ?></td>
                <td class="text-end"><span class="money"><?php echo e(money($v['total'])) ?></span></td>
                <td class="text-end"><?php echo e(money($v['paye'])) ?></td>
                <td class="text-end"><?php echo $reste > 0.004 ? '<strong class="text-danger">' . e(money($reste)) . '</strong>' : '<span class="text-muted">—</span>' ?></td>
                <td class="text-center"><?php echo vente_badge($v['statut']) ?></td>
                <td class="text-muted small"><?php echo e($v['utilisateur_nom']) ?></td>
                <td class="text-end actions"><a class="btn-icon" href="voir.php?id=<?php echo (int)$v['idvente'] ?>" title="Consulter"><i class="bi bi-eye"></i></a><a class="btn-icon" target="_blank" href="facture.php?id=<?php echo (int)$v['idvente'] ?>" title="Facture"><i class="bi bi-printer"></i></a></td>
            </tr>
        <?php endforeach; ?></tbody></table></div>
        <div class="card-ui-foot"><span class="text-muted small">Page <?php echo $page ?> / <?php echo $pages ?></span><?php echo pager($total, $page, $per) ?></div>
    <?php endif; ?>
    </div>
</div>
<?php page_end();
