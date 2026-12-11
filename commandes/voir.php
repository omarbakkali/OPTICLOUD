<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('purchases');
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$c = db_one('SELECT * FROM commande_fournisseur WHERE idcommande = ?', array($id));
if (!$c) { flash('warning', 'Commande introuvable.'); redirect('index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)(isset($_POST['action']) ? $_POST['action'] : '');
    if ($c['statut'] !== 'commandee') { flash('warning', 'Cette commande n’est plus modifiable.'); redirect('voir.php?id=' . $id); }
    if ($act === 'receive') {
        $pdo = db(); $pdo->beginTransaction(); $err = null;
        try {
            foreach (db_all('SELECT * FROM commande_ligne WHERE idcommande = ?', array($id)) as $l) {
                $r = stock_apply($l['produit_type'], $l['produit_id'], 'entree', (int)$l['quantite'], 'Réception ' . $c['numero']);
                if (!$r[0]) { $err = $r[1]; break; }
            }
            if ($err) $pdo->rollBack();
            else {
                db_exec("UPDATE commande_fournisseur SET statut = 'recue', date_reception = ? WHERE idcommande = ?", array(date('Y-m-d H:i:s'), $id));
                $pdo->commit();
                log_activity('reception', 'Commandes', $c['numero'], 'stock mis à jour');
            }
        } catch (Exception $e) { db_rollback_safe($pdo); error_log('OPTICLOUD reception : ' . $e->getMessage()); $err = 'Erreur technique : la réception n’a pas été enregistrée.'; }
        flash($err ? 'danger' : 'success', $err ? $err : 'Commande réceptionnée : le stock a été mis à jour.');
    } elseif ($act === 'cancel') {
        db_exec("UPDATE commande_fournisseur SET statut = 'annulee' WHERE idcommande = ?", array($id));
        log_activity('annulation', 'Commandes', $c['numero']);
        flash('success', 'Commande annulée.');
    }
    redirect('voir.php?id=' . $id);
}
$lines = db_all('SELECT * FROM commande_ligne WHERE idcommande = ? ORDER BY idligne', array($id));
page_start('Commande ' . $c['numero'], 'commandes', array('sub' => $c['fournisseur_nom'] . ' · ' . fdate($c['date_commande']),
    'actions' => '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Commandes</a>'));
?>
<div class="card-ui"><div class="card-ui-head"><div><strong><?php echo e($c['numero']) ?></strong> <?php echo cmd_badge($c['statut']) ?></div>
    <div class="text-muted small">Saisie par <?php echo e($c['utilisateur_nom']) ?><?php echo $c['date_reception'] ? ' · reçue le ' . e(fdate($c['date_reception'], true)) : '' ?></div></div>
    <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Désignation</th><th class="text-center">Qté</th><th class="text-end">Prix d’achat</th><th class="text-end">Total</th></tr></thead><tbody>
    <?php foreach ($lines as $l): ?><tr><td><?php echo e($l['designation']) ?></td><td class="text-center"><?php echo (int)$l['quantite'] ?></td><td class="text-end"><?php echo e(money($l['prix_achat'])) ?></td><td class="text-end"><strong><?php echo e(money($l['total_ligne'])) ?></strong></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="card-ui-foot"><div class="text-muted"><?php echo $c['notes'] ? '<i class="bi bi-chat-left-text"></i> ' . e($c['notes']) : '' ?></div><div>Total : <strong><?php echo e(money($c['total'])) ?></strong></div></div>
</div>
<?php if ($c['statut'] === 'commandee'): ?>
<div class="d-flex gap-2 mt-3 flex-wrap">
    <form method="post" onsubmit="return confirm('Confirmer la réception ? Le stock sera augmenté de toutes les quantités commandées.');"><?php echo csrf_field() ?><input type="hidden" name="action" value="receive"><button class="btn btn-primary" type="submit"><i class="bi bi-box-arrow-in-down"></i> Réceptionner (ajouter au stock)</button></form>
    <form method="post" onsubmit="return confirm('Annuler cette commande ?');"><?php echo csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-octagon"></i> Annuler</button></form>
</div>
<?php endif; ?>
<?php page_end();
