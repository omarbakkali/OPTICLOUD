<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('users');
$checks = system_checks();
$n = array('ok' => 0, 'warn' => 0, 'bad' => 0); foreach ($checks as $c) $n[$c[0]]++;
$icon = array('ok' => 'bi-check-circle-fill text-success', 'warn' => 'bi-exclamation-triangle-fill text-warning', 'bad' => 'bi-x-octagon-fill text-danger');
page_start('État du système', 'systeme', array('sub' => 'Vérifiez en un coup d’œil que l’application est prête pour la production.'));
?>
<div class="kpi-grid kpi-grid-3 mb-3">
    <div class="kpi kpi-green"><span class="kpi-icon"><i class="bi bi-check-circle"></i></span><span><span class="kpi-val"><?php echo $n['ok'] ?></span><span class="kpi-label">Contrôles réussis</span></span></div>
    <div class="kpi kpi-amber"><span class="kpi-icon"><i class="bi bi-exclamation-triangle"></i></span><span><span class="kpi-val"><?php echo $n['warn'] ?></span><span class="kpi-label">Recommandations</span></span></div>
    <div class="kpi kpi-rose"><span class="kpi-icon"><i class="bi bi-x-octagon"></i></span><span><span class="kpi-val"><?php echo $n['bad'] ?></span><span class="kpi-label">À corriger</span></span></div>
</div>
<div class="card-ui"><div class="table-wrap"><table class="table table-modern align-middle"><tbody>
<?php foreach ($checks as $c): ?>
    <tr><td style="width:44px" class="text-center fs-5"><i class="bi <?php echo $icon[$c[0]] ?>"></i></td><td><strong><?php echo e($c[1]) ?></strong><div class="text-muted small"><?php echo e($c[2]) ?></div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="card-ui-foot"><span class="text-muted small">Application v<?php echo e(APP_VERSION) ?> · PHP <?php echo e(PHP_VERSION) ?> · <?php echo e(PHP_OS) ?></span></div></div>
<?php page_end();
