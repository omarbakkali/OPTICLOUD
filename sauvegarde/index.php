<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('backup');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    $tables = array_keys(db_schema_expected());
    @set_time_limit(120);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="opticloud_sauvegarde_' . date('Y-m-d_H-i') . '.sql"');
    echo "-- OPTI CLOUD PRO — sauvegarde du " . date('d/m/Y H:i') . "\n-- Restauration : phpMyAdmin → votre base → Importer → ce fichier.\nSET NAMES utf8;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
    foreach ($tables as $t) {
        $cr = db_safe_one("SHOW CREATE TABLE `$t`", array(), null);
        if ($cr) { $sql = array_values($cr); echo "DROP TABLE IF EXISTS `$t`;\n" . $sql[1] . ";\n\n"; }
        $cols = null;
        foreach (db_safe_all("SELECT * FROM `$t`", array(), array()) as $r) {
            if ($cols === null) $cols = '`' . implode('`,`', array_keys($r)) . '`';
            $vals = array();
            foreach ($r as $v) $vals[] = ($v === null) ? 'NULL' : $pdo->quote((string)$v);
            echo "INSERT INTO `$t` ($cols) VALUES (" . implode(',', $vals) . ");\n";
        }
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS = 1;\n";
    log_activity('sauvegarde', 'Sauvegarde', 'Export SQL complet');
    exit;
}
$nb = 0; foreach (array_keys(db_schema_expected()) as $t) $nb += (int)db_safe_val("SELECT COUNT(*) FROM `$t`", array(), 0);
page_start('Sauvegarde', 'sauvegarde', array('sub' => 'Téléchargez une copie complète de votre base de données.'));
?>
<div class="row g-3"><div class="col-12 col-lg-7"><div class="card-ui"><div class="card-ui-body p-4">
    <div class="d-flex gap-3 align-items-start"><div class="modal-icon" style="margin:0"><i class="bi bi-database-down"></i></div>
    <div><h5 class="mb-1">Sauvegarde complète (.sql)</h5>
    <p class="text-muted">Toutes vos données (<strong><?php echo $nb ?></strong> enregistrements) : produits, clients, ordonnances, ventes, stock… dans un seul fichier.</p>
    <form method="post"><?php echo csrf_field() ?><button class="btn btn-primary" type="submit"><i class="bi bi-download"></i> Télécharger la sauvegarde</button></form></div></div>
</div></div></div>
<div class="col-12 col-lg-5"><div class="card-ui"><div class="card-ui-body"><h6>Restaurer</h6>
    <ol class="small text-muted ps-3 mb-0"><li>Ouvrez phpMyAdmin et cliquez sur votre base.</li><li>Onglet <strong>Importer</strong> → choisissez le fichier .sql.</li><li>Cliquez sur <strong>Exécuter</strong>.</li></ol>
    <hr><p class="small text-muted mb-0"><i class="bi bi-lightbulb"></i> Conseil : faites une sauvegarde chaque semaine et gardez-la sur une clé USB ou dans le cloud.</p></div></div></div></div>
<?php page_end();
