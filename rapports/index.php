<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('reports');

$du = (string)(isset($_GET['du']) ? $_GET['du'] : ''); $au = (string)(isset($_GET['au']) ? $_GET['au'] : '');
if (!ok_ymd($du)) $du = date('Y-m-01');
if (!ok_ymd($au)) $au = date('Y-m-d');
if ($du > $au) { $t = $du; $du = $au; $au = $t; }
$a = $du . ' 00:00:00'; $b = $au . ' 23:59:59';
$modes = pay_modes();

/* ---- Export CSV des ventes de la période ---- */
if (isset($_GET['csv'])) {
    $rows = db_safe_all("SELECT numero, date_vente, client_nom, sous_total, remise, total, paye, statut, utilisateur_nom FROM vente WHERE date_vente BETWEEN ? AND ? ORDER BY idvente", array($a, $b), array());
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="ventes_' . $du . '_' . $au . '.csv"');
    echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
    fputcsv($o, array('Numéro', 'Date', 'Client', 'Sous-total', 'Remise', 'Total TTC', 'Payé', 'Statut', 'Vendeur'), ';');
    foreach ($rows as $r) fputcsv($o, array($r['numero'], $r['date_vente'], $r['client_nom'], $r['sous_total'], $r['remise'], $r['total'], $r['paye'], $r['statut'], $r['utilisateur_nom']), ';');
    fclose($o); log_activity('export', 'Rapports', 'ventes ' . $du . ' → ' . $au); exit;
}

$k = db_safe_one("SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS ca, COALESCE(SUM(remise),0) AS rem FROM vente WHERE statut <> 'annulee' AND date_vente BETWEEN ? AND ?", array($a, $b), array('n' => 0, 'ca' => 0, 'rem' => 0));
$enc = (float)db_safe_val("SELECT COALESCE(SUM(p.montant),0) FROM paiement p JOIN vente v ON v.idvente = p.idvente WHERE v.statut <> 'annulee' AND p.date_paiement BETWEEN ? AND ?", array($a, $b), 0);
$imp = db_safe_one("SELECT COUNT(*) AS n, COALESCE(SUM(total - paye),0) AS s FROM vente WHERE statut IN ('impayee','partielle')", array(), array('n' => 0, 's' => 0));
$n = (int)$k['n']; $ca = (float)$k['ca']; $panier = $n ? $ca / $n : 0;

/* CA par jour (jours sans vente = 0) */
$byDay = array();
foreach (db_safe_all("SELECT DATE(date_vente) AS d, SUM(total) AS t FROM vente WHERE statut <> 'annulee' AND date_vente BETWEEN ? AND ? GROUP BY DATE(date_vente)", array($a, $b), array()) as $r) $byDay[substr($r['d'], 0, 10)] = (float)$r['t'];
$labels = array(); $vals = array();
$ts = strtotime($du); $te = strtotime($au); $guard = 0;
while ($ts <= $te && $guard++ < 400) { $d = date('Y-m-d', $ts); $labels[] = date('d/m', $ts); $vals[] = isset($byDay[$d]) ? $byDay[$d] : 0; $ts = strtotime('+1 day', $ts); }

$byMode = db_safe_all("SELECT p.mode AS m, SUM(p.montant) AS t FROM paiement p JOIN vente v ON v.idvente = p.idvente WHERE v.statut <> 'annulee' AND p.date_paiement BETWEEN ? AND ? GROUP BY p.mode ORDER BY t DESC", array($a, $b), array());
$top = db_safe_all("SELECT l.designation AS d, SUM(l.quantite) AS q, SUM(l.total_ligne) AS t FROM vente_ligne l JOIN vente v ON v.idvente = l.idvente WHERE v.statut <> 'annulee' AND v.date_vente BETWEEN ? AND ? GROUP BY l.designation ORDER BY t DESC LIMIT 8", array($a, $b), array());
$byUser = db_safe_all("SELECT utilisateur_nom AS u, COUNT(*) AS n, SUM(total) AS t FROM vente WHERE statut <> 'annulee' AND date_vente BETWEEN ? AND ? GROUP BY utilisateur_nom ORDER BY t DESC", array($a, $b), array());
$dues = db_safe_all("SELECT idvente, numero, client_nom, total, paye FROM vente WHERE statut IN ('impayee','partielle') ORDER BY idvente DESC LIMIT 8", array(), array());

page_start('Rapports', 'rapports', array('sub' => 'Chiffre d’affaires, encaissements et produits les plus vendus sur la période choisie.',
    'actions' => '<a class="btn btn-outline-secondary" href="' . e('index.php?du=' . $du . '&au=' . $au . '&csv=1') . '"><i class="bi bi-filetype-csv"></i> Exporter les ventes (CSV)</a>'));
?>
<form method="get" class="toolbar card-ui" autocomplete="off">
    <label class="small text-muted me-1">Du</label><input type="date" name="du" class="form-control form-date" value="<?php echo e($du) ?>">
    <label class="small text-muted me-1">au</label><input type="date" name="au" class="form-control form-date" value="<?php echo e($au) ?>">
    <button class="btn btn-primary btn-search" type="submit"><i class="bi bi-funnel"></i><span>Afficher</span></button>
    <a class="btn btn-light" href="<?php echo e('index.php?du=' . date('Y-m-d') . '&au=' . date('Y-m-d')) ?>">Aujourd’hui</a>
    <a class="btn btn-light" href="index.php">Ce mois</a>
</form>
<div class="kpi-grid kpi-grid-4 mb-3">
    <div class="kpi kpi-blue"><span class="kpi-icon"><i class="bi bi-cash-stack"></i></span><span><span class="kpi-val"><?php echo e(money($ca)) ?></span><span class="kpi-label">Chiffre d’affaires TTC</span></span></div>
    <div class="kpi kpi-sky"><span class="kpi-icon"><i class="bi bi-receipt"></i></span><span><span class="kpi-val"><?php echo $n ?></span><span class="kpi-label">Ventes · panier moyen <?php echo e(money($panier)) ?></span></span></div>
    <div class="kpi kpi-green"><span class="kpi-icon"><i class="bi bi-wallet2"></i></span><span><span class="kpi-val"><?php echo e(money($enc)) ?></span><span class="kpi-label">Encaissé sur la période</span></span></div>
    <div class="kpi kpi-rose"><span class="kpi-icon"><i class="bi bi-hourglass-split"></i></span><span><span class="kpi-val"><?php echo e(money($imp['s'])) ?></span><span class="kpi-label"><?php echo (int)$imp['n'] ?> facture(s) à encaisser (toutes dates)</span></span></div>
</div>
<div class="row g-3">
    <div class="col-12 col-xl-8"><div class="card-ui h-100"><div class="card-ui-head"><strong>Chiffre d’affaires par jour</strong></div><div class="card-ui-body chart-box"><canvas id="chDay"></canvas></div></div></div>
    <div class="col-12 col-xl-4"><div class="card-ui h-100"><div class="card-ui-head"><strong>Encaissements par mode</strong></div>
        <div class="card-ui-body"><?php if (!$byMode): ?><p class="text-muted mb-0">Aucun encaissement sur la période.</p><?php else: foreach ($byMode as $r): $pc = $enc > 0 ? round($r['t'] / $enc * 100) : 0; ?>
            <div class="mb-3"><div class="d-flex justify-content-between small"><span><?php echo e(isset($modes[$r['m']]) ? $modes[$r['m']] : $r['m']) ?></span><strong><?php echo e(money($r['t'])) ?></strong></div><div class="bar"><i style="width:<?php echo (int)$pc ?>%"></i></div></div>
        <?php endforeach; endif; ?></div></div></div>
    <div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Produits les plus vendus</strong></div>
        <?php if (!$top): ?><div class="card-ui-body text-muted">Aucune vente sur la période.</div><?php else: ?><div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Produit</th><th class="text-center">Qté</th><th class="text-end">CA</th></tr></thead><tbody>
        <?php foreach ($top as $r): ?><tr><td><?php echo e($r['d']) ?></td><td class="text-center"><?php echo (int)$r['q'] ?></td><td class="text-end"><strong><?php echo e(money($r['t'])) ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
    <div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Ventes par vendeur</strong></div>
        <?php if (!$byUser): ?><div class="card-ui-body text-muted">Aucune vente sur la période.</div><?php else: ?><div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Vendeur</th><th class="text-center">Ventes</th><th class="text-end">CA</th></tr></thead><tbody>
        <?php foreach ($byUser as $r): ?><tr><td><?php echo e($r['u']) ?></td><td class="text-center"><?php echo (int)$r['n'] ?></td><td class="text-end"><strong><?php echo e(money($r['t'])) ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
    <div class="col-12"><div class="card-ui"><div class="card-ui-head"><strong>Factures à encaisser</strong><a class="small" href="<?php echo e(url('ventes/index.php?statut=impayee')) ?>">Voir les ventes</a></div>
        <?php if (!$dues): ?><div class="card-ui-body text-muted"><i class="bi bi-check-circle text-success"></i> Aucune facture en attente de paiement.</div><?php else: ?><div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>N°</th><th>Client</th><th class="text-end">Total</th><th class="text-end">Reste</th></tr></thead><tbody>
        <?php foreach ($dues as $r): ?><tr><td><a href="<?php echo e(url('ventes/voir.php?id=' . (int)$r['idvente'])) ?>"><code class="code-chip"><?php echo e($r['numero']) ?></code></a></td><td><?php echo e($r['client_nom'] ? $r['client_nom'] : 'Client de passage') ?></td><td class="text-end"><?php echo e(money($r['total'])) ?></td><td class="text-end"><strong class="text-danger"><?php echo e(money($r['total'] - $r['paye'])) ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
</div>
<?php
$js = '<script src="' . e(url('assets/vendor/chartjs/chart.umd.js')) . '"></script><script>(function(){var L=' . json_for_script($labels) . ',V=' . json_for_script($vals) . ';'
    . 'Chart.defaults.font.family=\'Inter,"Segoe UI",system-ui,sans-serif\';Chart.defaults.color="#5b6d85";'
    . 'new Chart(document.getElementById("chDay"),{type:"bar",data:{labels:L,datasets:[{data:V,backgroundColor:"#0e7490",borderRadius:4,maxBarThickness:28}]},'
    . 'options:{maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:"#e6ecf3"}},x:{grid:{display:false}}}}});})();</script>';
page_end($js);
