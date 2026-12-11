<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('view');

$q = trim((string)((isset($_GET['q']) ? $_GET['q'] : ''))); $type = (string)((isset($_GET['type']) ? $_GET['type'] : '')); $mv = (string)((isset($_GET['mv']) ? $_GET['mv'] : ''));
$du = (string)((isset($_GET['du']) ? $_GET['du'] : '')); $au = (string)((isset($_GET['au']) ? $_GET['au'] : ''));
function ok_date($d) { return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4)); }

$w = array(); $p = array();
if ($q !== '') { $w[] = '(produit_label LIKE ? OR produit_id LIKE ? OR motif LIKE ? OR utilisateur_nom LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
$stTypes = stock_types();
if (isset($stTypes[$type])) { $w[] = 'produit_type = ?'; $p[] = $type; }
if (in_array($mv, array('entree', 'sortie'), true)) { $w[] = 'type_mouvement = ?'; $p[] = $mv; }
if (ok_date($du)) { $w[] = 'date_mouvement >= ?'; $p[] = $du . ' 00:00:00'; }
if (ok_date($au)) { $w[] = 'date_mouvement <= ?'; $p[] = $au . ' 23:59:59'; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

$per = (int)((isset($_GET['pp']) ? $_GET['pp'] : 0)); if (!in_array($per, array(10, 25, 50, 100), true)) $per = 25;
$sum = db_safe_one("SELECT COUNT(*) AS n,
        COALESCE(SUM(CASE WHEN type_mouvement = 'entree' THEN quantite ELSE 0 END),0) AS e,
        COALESCE(SUM(CASE WHEN type_mouvement = 'sortie' THEN quantite ELSE 0 END),0) AS s FROM mouvement_stock $where", $p, array('n' => 0, 'e' => 0, 's' => 0));
$total = (int)$sum['n'];
$pages = max(1, (int)ceil($total / $per));
$page  = min(max(1, (int)((isset($_GET['p']) ? $_GET['p'] : 1))), $pages);
$rows  = db_safe_all("SELECT * FROM mouvement_stock $where ORDER BY id DESC LIMIT ? OFFSET ?", array_merge($p, array($per, ($page - 1) * $per)), array());
$filtered = ($w !== array());

page_start('Historique des mouvements', 'stock', array('sub' => 'Toutes les entrées et sorties de stock, avec date et utilisateur responsable.',
    'actions' => can('stock') ? '<a class="btn btn-primary" href="mouvement.php"><i class="bi bi-plus-lg"></i> Nouveau mouvement</a>' : ''));
?>
<form method="get" class="toolbar card-ui" data-live autocomplete="off">
    <div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Produit, motif, utilisateur…" value="<?php echo e($q) ?>"></div>
    <select name="type" class="form-select" aria-label="Type de produit"><option value="">Tous les produits</option>
        <?php foreach (stock_types() as $t => $slug): ?><option value="<?php echo e($t) ?>"<?php echo $t === $type ? ' selected' : '' ?>><?php echo e(modules_at($slug, 'label')) ?></option><?php endforeach; ?></select>
    <select name="mv" class="form-select" aria-label="Mouvement"><option value="">Entrées et sorties</option>
        <option value="entree"<?php echo $mv === 'entree' ? ' selected' : '' ?>>Entrées</option><option value="sortie"<?php echo $mv === 'sortie' ? ' selected' : '' ?>>Sorties</option></select>
    <input type="date" name="du" class="form-control form-date" value="<?php echo e(ok_date($du) ? $du : '') ?>" aria-label="Du" title="Du">
    <input type="date" name="au" class="form-control form-date" value="<?php echo e(ok_date($au) ? $au : '') ?>" aria-label="Au" title="Au">
    <select name="pp" class="form-select form-select-per" aria-label="Lignes par page"><?php foreach (array(10, 25, 50, 100) as $n): ?><option value="<?php echo $n ?>"<?php echo $n === $per ? ' selected' : '' ?>><?php echo $n ?> / page</option><?php endforeach; ?></select>
    <button class="btn btn-primary btn-search" type="submit"><i class="bi bi-search"></i><span>Filtrer</span></button>
    <?php if ($filtered): ?><a class="btn btn-light" href="index.php"><i class="bi bi-x-lg"></i> Réinitialiser</a><?php endif; ?>
</form>
<div id="list-area">
    <div class="kpi-grid kpi-grid-3 mb-3">
        <div class="kpi kpi-blue"><span class="kpi-icon"><i class="bi bi-list-ul"></i></span><span><span class="kpi-val"><?php echo $total ?></span><span class="kpi-label">Mouvements</span></span></div>
        <div class="kpi kpi-green"><span class="kpi-icon"><i class="bi bi-box-arrow-in-down"></i></span><span><span class="kpi-val"><?php echo (int)$sum['e'] ?></span><span class="kpi-label">Unités entrées</span></span></div>
        <div class="kpi kpi-rose"><span class="kpi-icon"><i class="bi bi-box-arrow-up"></i></span><span><span class="kpi-val"><?php echo (int)$sum['s'] ?></span><span class="kpi-label">Unités sorties</span></span></div>
    </div>
    <div class="card-ui">
    <?php if (!$rows): ?>
        <div class="empty"><div class="empty-icon"><i class="bi bi-clock-history"></i></div><h5>Aucun mouvement</h5>
            <p class="text-muted mb-3"><?php echo $filtered ? 'Aucun mouvement ne correspond à ces filtres.' : 'Aucun mouvement enregistré pour le moment.' ?></p>
            <?php if (can('stock') && !$filtered): ?><a class="btn btn-primary" href="mouvement.php"><i class="bi bi-plus-lg"></i> Enregistrer un mouvement</a><?php endif; ?></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Date</th><th>Produit</th><th>Mouvement</th><th class="text-center">Quantité</th><th class="text-center">Stock</th><th>Motif</th><th>Utilisateur</th></tr></thead><tbody>
        <?php foreach ($rows as $m) echo stock_row_html($m, true); ?></tbody></table></div>
        <div class="card-ui-foot"><span class="text-muted small">Page <?php echo $page ?> / <?php echo $pages ?></span><?php echo pager($total, $page, $per) ?></div>
    <?php endif; ?>
    </div>
</div>
<?php page_end();
