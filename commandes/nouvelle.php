<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('purchases');

$fourn = db_safe_all('SELECT idfournisseur, nom FROM fournisseur ORDER BY nom', array(), array());
$idf = (string)(isset($_POST['idfournisseur']) ? $_POST['idfournisseur'] : '');
$date = (string)(isset($_POST['date_commande']) ? $_POST['date_commande'] : date('Y-m-d'));
$notes = trim((string)(isset($_POST['notes']) ? $_POST['notes'] : ''));
$error = null; $rows = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ((isset($_POST['l_produit']) && is_array($_POST['l_produit']) ? $_POST['l_produit'] : array()) as $i => $k) {
        if ($k === '') continue;
        $rows[] = array('k' => (string)$k, 'q' => (int)(isset($_POST['l_qte'][$i]) ? $_POST['l_qte'][$i] : 1), 'p' => (string)(isset($_POST['l_prix'][$i]) ? $_POST['l_prix'][$i] : 0));
    }
    $f = ($idf !== '') ? db_one('SELECT idfournisseur, nom FROM fournisseur WHERE idfournisseur = ?', array((int)$idf)) : null;
    if (!$f) $error = 'Choisissez un fournisseur.';
    elseif (!ok_ymd($date)) $error = 'Date invalide.';
    else list($lines, $error) = lignes_post(true);

    if (!$error) {
        $total = 0; foreach ($lines as $l) $total += $l['total']; $total = round($total, 2);
        $pdo = db(); $pdo->beginTransaction();
        try {
            $num = next_numero('commande_fournisseur', 'BC');
            db_run('INSERT INTO commande_fournisseur (numero, idfournisseur, fournisseur_nom, date_commande, statut, total, notes, utilisateur_nom) VALUES (?,?,?,?,?,?,?,?)',
                array($num, (int)$f['idfournisseur'], $f['nom'], $date, 'commandee', $total, mb_substr($notes, 0, 255), auth_field('nom')));
            $idc = (int)$pdo->lastInsertId();
            foreach ($lines as $l) {
                db_run('INSERT INTO commande_ligne (idcommande, produit_type, produit_id, designation, quantite, prix_achat, total_ligne) VALUES (?,?,?,?,?,?,?)',
                    array($idc, $l['type'], $l['id'], mb_substr($l['label'], 0, 255), $l['quantite'], $l['pu'], $l['total']));
            }
            $pdo->commit();
            log_activity('commande', 'Commandes', $num, $f['nom'] . ' · ' . money($total));
            flash('success', 'Commande ' . $num . ' enregistrée. Quand la marchandise arrive, ouvrez-la et cliquez sur « Réceptionner ».');
            redirect('voir.php?id=' . $idc);
        } catch (Exception $e) {
            db_rollback_safe($pdo); error_log('OPTICLOUD commande : ' . $e->getMessage());
            $error = 'Erreur technique : la commande n’a pas été enregistrée.';
        }
    }
}
page_start('Nouvelle commande', 'cmd_new', array('sub' => 'Commandez des produits à un fournisseur ; le stock sera mis à jour à la réception.',
    'actions' => '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-truck"></i> Toutes les commandes</a>'));
if ($error) echo '<div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i>' . e($error) . '</div>';
?>
<form method="post" class="needs-validation" novalidate><?php echo csrf_field() ?>
<div class="card-ui form-card"><div class="card-ui-body"><div class="row g-3">
    <div class="col-12"><div class="form-section">Commande</div></div>
    <div class="col-12 col-md-5"><label class="form-label" for="idfournisseur">Fournisseur <span class="req">*</span></label>
        <select class="form-select" id="idfournisseur" name="idfournisseur" required><option value="">— Choisir —</option>
        <?php foreach ($fourn as $f): ?><option value="<?php echo (int)$f['idfournisseur'] ?>"<?php echo (string)$f['idfournisseur'] === $idf ? ' selected' : '' ?>><?php echo e($f['nom']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-3"><label class="form-label" for="date_commande">Date</label><input class="form-control" type="date" id="date_commande" name="date_commande" value="<?php echo e($date) ?>" required></div>
    <div class="col-12 col-md-4"><label class="form-label" for="notes">Note</label><input class="form-control" id="notes" name="notes" maxlength="255" value="<?php echo e($notes) ?>"></div>
    <div class="col-12"><div class="form-section">Produits commandés</div></div>
    <div class="col-12"><?php echo lignes_widget('commande', $rows) ?></div>
    <div class="col-12 text-end"><span class="text-muted">Total de la commande : </span><strong id="sumSub">0,00 <?php echo CURRENCY ?></strong></div>
</div></div>
<div class="card-ui-foot"><a class="btn btn-light" href="index.php">Annuler</a><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Enregistrer la commande</button></div></div>
</form>
<?php page_end('<script src="' . e(url('assets/js/lignes.js?v=' . APP_VERSION)) . '"></script>');
