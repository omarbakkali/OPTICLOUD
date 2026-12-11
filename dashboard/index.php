<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
$M     = modules();
$types = stock_types();                       // 'monture' => 'montures', ...

/* ---------- Compteurs (tous calculés depuis MySQL) ---------- */
$counts = array();
foreach (array('montures', 'lentilles', 'verres', 'fournisseurs', 'marques', 'categories', 'opticiens') as $s) {
    $counts[$s] = (int)db_safe_val('SELECT COUNT(*) FROM ' . $M[$s]['table'], array(), 0);
}

/* ---------- Stock : quantité, valeur, états ---------- */
$qty = 0; $value = 0.0; $etat = array('rupture' => 0, 'faible' => 0, 'ok' => 0);
$top = array(); $alerts = array(); $latest = array(); $cat = array();
foreach ($types as $type => $slug) {
    $c = $M[$slug]; $t = $c['table']; $pk = $c['pk']['name']; $fm = stock_faible_map(); $lim = $fm[$type];
    $r = db_safe_one("SELECT COALESCE(SUM(stock),0) AS q, COALESCE(SUM(prix*stock),0) AS v, COUNT(*) AS n,
            COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END),0) AS r,
            COALESCE(SUM(CASE WHEN stock > 0 AND stock <= ? THEN 1 ELSE 0 END),0) AS f FROM $t", array($lim), array('q' => 0, 'v' => 0, 'n' => 0, 'r' => 0, 'f' => 0));
    $cat[$type] = array('n' => (int)$r['n'], 'q' => (int)$r['q'], 'v' => (float)$r['v'], 'r' => (int)$r['r'], 'f' => (int)$r['f']);
    $qty += (int)$r['q']; $value += (float)$r['v'];
    $etat['rupture'] += (int)$r['r']; $etat['faible'] += (int)$r['f']; $etat['ok'] += (int)$r['n'] - (int)$r['r'] - (int)$r['f'];

    foreach (db_safe_all("SELECT * FROM $t ORDER BY stock DESC, $pk ASC LIMIT 8", array(), array()) as $x)
        $top[] = array('label' => stock_label_of($c, $x), 'stock' => (int)$x['stock']);
    foreach (db_safe_all("SELECT * FROM $t WHERE stock <= ? ORDER BY stock ASC, $pk ASC LIMIT 8", array($lim), array()) as $x)
        $alerts[] = array('label' => stock_label_of($c, $x), 'stock' => (int)$x['stock'], 'type' => $type, 'slug' => $slug, 'id' => $x[$pk], 'photo' => product_photo_info($t, $x, $pk));
    $rows = db_safe_all("SELECT * FROM $t ORDER BY date_creation DESC, $pk DESC LIMIT 6", array(), null);
    if (!$rows) $rows = db_safe_all("SELECT * FROM $t ORDER BY $pk DESC LIMIT 6", array(), array());
    foreach ($rows as $x)
        $latest[] = array('photo' => product_photo_info($t, $x, $pk), 'label' => stock_label_of($c, $x), 'type' => $type, 'slug' => $slug, 'id' => $x[$pk], 'date' => (isset($x['date_creation']) ? $x['date_creation'] : null), 'prix' => (isset($x['prix']) ? $x['prix'] : 0), 'stock' => (int)$x['stock']);
}
usort($top,    'cmp_stock_desc');   $top    = array_slice($top, 0, 8);
usort($alerts, 'cmp_stock_asc');   $alerts = array_slice($alerts, 0, 8);
usort($latest, 'cmp_date_desc');  $latest = array_slice($latest, 0, 6);
$moves = db_safe_all('SELECT * FROM mouvement_stock ORDER BY id DESC LIMIT 6', array(), array());

$jours = array('dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi');
$mois  = array('', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre');
$today = ucf($jours[(int)date('w')]) . ' ' . date('j') . ' ' . $mois[(int)date('n')] . ' ' . date('Y');

/* ---------- Ventes, rendez-vous, rappels ---------- */
$v_jour = $v_mois = $v_reste = 0; $rdv_jour = 0; $rdvs = array(); $rappels = array();
if (can('sales')) {
    $v_jour  = (float)db_safe_val("SELECT COALESCE(SUM(total),0) FROM vente WHERE statut <> 'annulee' AND date_vente >= ?", array(date('Y-m-d') . ' 00:00:00'), 0);
    $v_mois  = (float)db_safe_val("SELECT COALESCE(SUM(total),0) FROM vente WHERE statut <> 'annulee' AND date_vente >= ?", array(date('Y-m-01') . ' 00:00:00'), 0);
    $v_reste = (float)db_safe_val("SELECT COALESCE(SUM(total - paye),0) FROM vente WHERE statut IN ('impayee','partielle')", array(), 0);
    $rdv_jour = (int)db_safe_val("SELECT COUNT(*) FROM rendez_vous WHERE date_rdv = ? AND statut IN ('planifie','confirme')", array(date('Y-m-d')), 0);
    $rdvs = db_safe_all("SELECT r.date_rdv, r.heure, r.motif, c.nom AS client_nom, c.telephone AS client_tel FROM rendez_vous r LEFT JOIN client c ON c.idclient = r.idclient
                         WHERE r.date_rdv >= ? AND r.statut IN ('planifie','confirme') ORDER BY r.date_rdv, r.heure LIMIT 6", array(date('Y-m-d')), array());
    $rappels = db_safe_all("SELECT c.idclient, c.nom, c.telephone, MAX(o.date_ordonnance) AS derniere FROM client c JOIN ordonnance o ON o.idclient = c.idclient
                            GROUP BY c.idclient, c.nom, c.telephone HAVING MAX(o.date_ordonnance) <= ? ORDER BY derniere LIMIT 6", array(date('Y-m-d', strtotime('-1 year'))), array());
}

$actions = '';
if (can('sales'))  $actions .= '<a class="btn btn-primary" href="' . e(url('ventes/nouvelle.php')) . '"><i class="bi bi-bag-plus"></i> Nouvelle vente</a>';
if (can('stock'))  $actions .= '<a class="btn btn-outline-primary" href="' . e(url('stock/mouvement.php')) . '"><i class="bi bi-arrow-left-right"></i> Nouveau mouvement</a>';
if (can('create')) $actions .= '<a class="btn btn-outline-primary" href="' . e(url('montures/ajouter.php')) . '"><i class="bi bi-plus-lg"></i> Ajouter une monture</a>';
page_start('Tableau de bord', 'dashboard', array('sub' => 'Bonjour ' . auth_field('nom') . ' — ' . $today, 'actions' => $actions));

function dash_thumb($photo) {
    if (!$photo) return '';
    return '<img class="product-thumb" src="' . e(url('assets/images/products/' . $photo[0])) . '" alt="' . e($photo[1]) . '" width="54" height="42" loading="lazy">';
}
function dash_kpi($href, $icon, $label, $val, $tone = 'blue') {
    return '<a class="kpi kpi-' . $tone . '" href="' . e($href) . '"><span class="kpi-icon"><i class="bi ' . $icon . '"></i></span><span><span class="kpi-val">' . $val . '</span><span class="kpi-label">' . e($label) . '</span></span></a>';
}
?>
<?php if (demo_password_in_use()): ?>
<div class="alert alert-warning d-flex align-items-center gap-2"><i class="bi bi-shield-exclamation fs-5"></i><div><strong>Sécurité :</strong> vous utilisez encore le mot de passe de démonstration. <a href="<?php echo e(url('auth/profil.php')) ?>" class="alert-link">Changez-le maintenant</a> avant de mettre l’application en ligne.</div></div>
<?php endif; ?>
<div class="catalog-grid">
<?php
$catPhoto = array('monture' => 'frame-gold.jpg', 'lentille' => 'contact-lens.jpg', 'verre' => 'optical-lens.jpg');
$catTone  = array('monture' => 'Montures', 'lentille' => 'Lentilles de contact', 'verre' => 'Verres optiques');
foreach ($types as $type => $slug): $k = isset($cat[$type]) ? $cat[$type] : array('n' => 0, 'q' => 0, 'v' => 0, 'r' => 0, 'f' => 0); ?>
    <a class="catalog-card" href="<?php echo e(url($slug . '/index.php')) ?>">
        <span class="catalog-photo" style="background-image:url('<?php echo e(url('assets/images/products/' . $catPhoto[$type])) ?>')"></span>
        <span class="catalog-body">
            <span class="catalog-title"><?php echo e($catTone[$type]) ?></span>
            <span class="catalog-stats"><span><strong><?php echo $k['n'] ?></strong> références</span><span><strong><?php echo number_format($k['q'], 0, ',', ' ') ?></strong> en stock</span><span><strong><?php echo e(number_format($k['v'], 0, ',', ' ')) ?></strong> <?php echo e(CURRENCY) ?></span></span>
            <?php if ($k['r'] + $k['f'] > 0): ?><span class="catalog-alert"><i class="bi bi-exclamation-triangle"></i> <?php echo $k['r'] ?> rupture(s) · <?php echo $k['f'] ?> stock faible</span><?php else: ?><span class="catalog-ok"><i class="bi bi-check-circle"></i> Stock sain</span><?php endif; ?>
        </span>
    </a>
<?php endforeach; ?>
</div>

<div class="kpi-grid kpi-grid-4 mt-3">
    <?php foreach (array('fournisseurs', 'marques', 'categories', 'opticiens') as $s)
        echo dash_kpi(url($s . '/index.php'), $M[$s]['icon'], $M[$s]['label'], $counts[$s]); ?>
</div>
<div class="kpi-grid kpi-grid-4 mt-3">
    <?php echo dash_kpi(url('stock/index.php'), 'bi-boxes', 'Quantité totale en stock', number_format($qty, 0, ',', ' '), 'blue') ?>
    <?php echo dash_kpi(url('montures/index.php'), 'bi-cash-stack', 'Valeur du stock', e(number_format($value, 0, ',', ' ') . ' ' . CURRENCY), 'sky') ?>
    <?php echo dash_kpi('#alertes', 'bi-x-octagon', 'Produits en rupture', $etat['rupture'], 'rose') ?>
    <?php echo dash_kpi('#alertes', 'bi-exclamation-triangle', 'Produits en stock faible', $etat['faible'], 'amber') ?>
</div>

<?php if (can('sales')): ?>
<div class="kpi-grid kpi-grid-4 mt-3">
    <?php echo dash_kpi(url('ventes/index.php'), 'bi-bag-check', 'Ventes du jour', e(money($v_jour)), 'blue') ?>
    <?php echo dash_kpi(url('ventes/index.php'), 'bi-calendar-month', 'Chiffre d’affaires du mois', e(money($v_mois)), 'sky') ?>
    <?php echo dash_kpi(url('ventes/index.php?statut=impayee'), 'bi-hourglass-split', 'Reste à encaisser', e(money($v_reste)), 'amber') ?>
    <?php echo dash_kpi(url('rendezvous/index.php'), 'bi-calendar-check', 'Rendez-vous aujourd’hui', (int)$rdv_jour, 'green') ?>
</div>
<div class="row g-3 mt-1">
    <div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Rendez-vous à venir</strong><a class="small" href="<?php echo e(url('rendezvous/index.php')) ?>">Agenda</a></div>
        <?php if (!$rdvs): ?><div class="empty py-4"><p class="text-muted mb-0">Aucun rendez-vous prévu.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><tbody>
        <?php foreach ($rdvs as $r): ?><tr><td class="text-nowrap"><strong><?php echo e(fdate($r['date_rdv'])) ?></strong> · <?php echo e($r['heure']) ?></td><td><?php echo e($r['client_nom']) ?><div class="text-muted small"><?php echo e($r['motif']) ?></div></td><td class="text-muted small"><?php echo e($r['client_tel']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
    <div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Clients à rappeler</strong><span class="small text-muted">Dernière ordonnance > 1 an</span></div>
        <?php if (!$rappels): ?><div class="empty py-4"><p class="text-muted mb-0">Aucun client à relancer.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><tbody>
        <?php foreach ($rappels as $r): ?><tr><td><a href="<?php echo e(url('clients/voir.php?id=' . (int)$r['idclient'])) ?>"><strong><?php echo e($r['nom']) ?></strong></a></td><td class="text-muted small"><?php echo e($r['telephone']) ?></td><td class="text-end text-muted small">ordonnance du <?php echo e(fdate($r['derniere'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
</div>
<?php endif; ?>

<div class="row g-3 mt-1">
    <div class="col-12 col-lg-4"><div class="card-ui h-100"><div class="card-ui-head"><strong>Répartition des produits</strong></div><div class="card-ui-body chart-box"><canvas id="chType"></canvas></div></div></div>
    <div class="col-12 col-lg-4"><div class="card-ui h-100"><div class="card-ui-head"><strong>État du stock</strong></div><div class="card-ui-body chart-box"><canvas id="chEtat"></canvas></div></div></div>
    <div class="col-12 col-lg-4"><div class="card-ui h-100"><div class="card-ui-head"><strong>Produits les plus disponibles</strong></div><div class="card-ui-body chart-box"><canvas id="chTop"></canvas></div></div></div>
</div>

<div class="row g-3 mt-1">
    <div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Derniers produits ajoutés</strong></div>
        <?php if (!$latest): ?><div class="empty py-4"><p class="text-muted mb-0">Aucun produit pour le moment.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Produit</th><th>Type</th><th class="text-end">Prix</th><th class="text-center">Stock</th></tr></thead><tbody>
        <?php foreach ($latest as $x): ?>
            <tr><td><div class="prod-cell"><?php echo dash_thumb($x['photo']) ?><a href="<?php echo e(url($x['slug'] . '/voir.php?id=' . urlencode((string)$x['id']))) ?>"><strong><?php echo e($x['label']) ?></strong></a></div></td>
                <td><span class="pill pill-grey"><?php echo e(ucf($x['type'])) ?></span></td>
                <td class="text-end"><span class="money"><?php echo e(money($x['prix'])) ?></span></td>
                <td class="text-center"><span class="stock stock-<?php echo stock_state($x['stock'], $x['type']) ?>"><i class="dot"></i><?php echo $x['stock'] ?></span></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>

    <div class="col-12 col-xl-6" id="alertes"><div class="card-ui h-100"><div class="card-ui-head"><strong>Alertes de stock</strong><span class="small text-muted">Ruptures et stocks faibles</span></div>
        <?php if (!$alerts): ?><div class="empty py-4"><div class="text-success fs-3"><i class="bi bi-check-circle"></i></div><p class="text-muted mb-0">Aucun produit en alerte.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Produit</th><th>Type</th><th class="text-center">Stock</th><th class="text-end"></th></tr></thead><tbody>
        <?php foreach ($alerts as $x): ?>
            <tr><td><div class="prod-cell"><?php echo dash_thumb($x['photo']) ?><strong><?php echo e($x['label']) ?></strong></div></td><td><span class="pill pill-grey"><?php echo e(ucf($x['type'])) ?></span></td>
                <td class="text-center"><span class="stock stock-<?php echo stock_state($x['stock'], $x['type']) ?>"><i class="dot"></i><?php echo $x['stock'] ?></span></td>
                <td class="text-end actions"><?php if (can('stock')): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('stock/mouvement.php?type=' . $x['type'] . '&id=' . urlencode((string)$x['id']) . '&mv=entree')) ?>"><i class="bi bi-box-arrow-in-down"></i> Réapprovisionner</a><?php else: ?><a class="btn-icon" href="<?php echo e(url($x['slug'] . '/voir.php?id=' . urlencode((string)$x['id']))) ?>"><i class="bi bi-eye"></i></a><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>

    <div class="col-12"><div class="card-ui"><div class="card-ui-head"><strong>Derniers mouvements de stock</strong><a class="small" href="<?php echo e(url('stock/index.php')) ?>">Tout l’historique</a></div>
        <?php if (!$moves): ?><div class="empty py-4"><p class="text-muted mb-0">Aucun mouvement enregistré.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Date</th><th>Produit</th><th>Mouvement</th><th class="text-center">Quantité</th><th class="text-center">Stock</th><th>Motif</th><th>Utilisateur</th></tr></thead><tbody>
        <?php foreach ($moves as $m) echo stock_row_html($m, true); ?></tbody></table></div><?php endif; ?></div></div>
</div>
<?php
$data = array(
    'type' => array('labels' => array('Montures', 'Lentilles', 'Verres'), 'data' => array($counts['montures'], $counts['lentilles'], $counts['verres'])),
    'etat' => array('labels' => array('En stock', 'Stock faible', 'Rupture'), 'data' => array($etat['ok'], $etat['faible'], $etat['rupture'])),
    'top'  => array('labels' => array_column($top, 'label'), 'data' => array_column($top, 'stock')),
);
page_end('<script src="' . e(url('assets/vendor/chartjs/chart.umd.js')) . '"></script><script>window.OC_CHARTS=' . json_for_script($data) . ';</script>');
