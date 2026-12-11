<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('sales');

$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$v = db_one('SELECT * FROM vente WHERE idvente = ?', array($id));
if (!$v) { flash('warning', 'Vente introuvable.'); redirect('index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)(isset($_POST['action']) ? $_POST['action'] : '');
    if ($act === 'pay') {
        $err = vente_add_paiement($v, num_in(isset($_POST['montant']) ? $_POST['montant'] : ''), (string)(isset($_POST['mode']) ? $_POST['mode'] : ''), (string)(isset($_POST['reference']) ? $_POST['reference'] : ''));
        flash($err ? 'danger' : 'success', $err ? $err : 'Paiement enregistré.');
    } elseif ($act === 'cancel') {
        require_can('delete');
        $err = vente_annuler($id);
        flash($err ? 'danger' : 'success', $err ? $err : 'Vente annulée : les produits ont été remis en stock.');
    }
    redirect('voir.php?id=' . $id);
}

$lines = db_all('SELECT * FROM vente_ligne WHERE idvente = ? ORDER BY idligne', array($id));
$pays  = db_all('SELECT * FROM paiement WHERE idvente = ? ORDER BY idpaiement', array($id));
$reste = $v['statut'] === 'annulee' ? 0 : max(0, round((float)$v['total'] - (float)$v['paye'], 2));
list($ht, $tva) = tva_split((float)$v['total']);
$modes = pay_modes();

page_start('Vente ' . $v['numero'], 'ventes', array('sub' => 'Le ' . fdate($v['date_vente'], true) . ' · vendeur : ' . $v['utilisateur_nom'],
    'actions' => '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Ventes</a><a class="btn btn-primary" target="_blank" href="facture.php?id=' . $id . '"><i class="bi bi-printer"></i> Facture</a>'));
?>
<div class="row g-3">
  <div class="col-12 col-xl-8">
    <div class="card-ui"><div class="card-ui-head"><div><strong><?php echo e($v['numero']) ?></strong> <?php echo vente_badge($v['statut']) ?></div>
        <div class="text-muted small"><?php echo $v['client_nom'] ? '<i class="bi bi-person"></i> ' . e($v['client_nom']) : 'Client de passage' ?></div></div>
        <div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Désignation</th><th class="text-center">Qté</th><th class="text-end">Prix unitaire</th><th class="text-end">Total</th></tr></thead><tbody>
        <?php foreach ($lines as $l): ?><tr><td><?php echo e($l['designation']) ?></td><td class="text-center"><?php echo (int)$l['quantite'] ?></td><td class="text-end"><?php echo e(money($l['prix_unitaire'])) ?></td><td class="text-end"><strong><?php echo e(money($l['total_ligne'])) ?></strong></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <div class="card-ui-body"><div class="sum-box">
            <div class="sum-line"><span>Sous-total</span><span><?php echo e(money($v['sous_total'])) ?></span></div>
            <?php if ((float)$v['remise'] > 0): ?><div class="sum-line"><span>Remise</span><span>− <?php echo e(money($v['remise'])) ?></span></div><?php endif; ?>
            <div class="sum-line sum-total"><span>Total TTC</span><strong><?php echo e(money($v['total'])) ?></strong></div>
            <div class="sum-line text-muted small"><span>dont HT / TVA <?php echo (int)TVA_RATE ?> %</span><span><?php echo e(money($ht)) ?> / <?php echo e(money($tva)) ?></span></div>
        </div><?php if ($v['notes']): ?><p class="text-muted small mt-3 mb-0"><i class="bi bi-chat-left-text"></i> <?php echo e($v['notes']) ?></p><?php endif; ?></div>
    </div>
  </div>
  <div class="col-12 col-xl-4">
    <div class="card-ui mb-3"><div class="card-ui-head"><strong>Paiements</strong><span class="pill pill-<?php echo $reste > 0.004 ? 'amber' : 'green' ?>"><?php echo $reste > 0.004 ? 'Reste ' . e(money($reste)) : 'Soldé' ?></span></div>
        <div class="card-ui-body">
        <?php if (!$pays): ?><p class="text-muted small mb-0">Aucun paiement enregistré.</p>
        <?php else: foreach ($pays as $p): ?>
            <div class="pay-row"><div><strong><?php echo e(money($p['montant'])) ?></strong><div class="text-muted small"><?php echo e(isset($modes[$p['mode']]) ? $modes[$p['mode']] : $p['mode']) ?><?php echo $p['reference'] ? ' · ' . e($p['reference']) : '' ?></div></div>
            <div class="text-muted small text-end"><?php echo e(fdate($p['date_paiement'], true)) ?><br><?php echo e($p['utilisateur_nom']) ?></div></div>
        <?php endforeach; endif; ?>
        </div>
        <?php if ($reste > 0.004): ?>
        <form method="post" class="card-ui-body border-top"><?php echo csrf_field() ?><input type="hidden" name="action" value="pay">
            <div class="form-section mb-2">Ajouter un paiement</div>
            <div class="mb-2"><input class="form-control" type="number" step="0.01" min="0.01" max="<?php echo e($reste) ?>" name="montant" value="<?php echo e($reste) ?>" required aria-label="Montant"></div>
            <div class="row g-2 mb-2"><div class="col-6"><select class="form-select" name="mode" aria-label="Mode"><?php foreach ($modes as $k => $l): ?><option value="<?php echo e($k) ?>"><?php echo e($l) ?></option><?php endforeach; ?></select></div>
                <div class="col-6"><input class="form-control" name="reference" maxlength="100" placeholder="Référence" aria-label="Référence"></div></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-cash-coin"></i> Encaisser</button>
        </form>
        <?php endif; ?>
    </div>
    <?php if ($v['statut'] !== 'annulee' && can('delete')): ?>
    <form method="post" onsubmit="return confirm('Annuler cette vente ? Les produits seront remis en stock.');"><?php echo csrf_field() ?><input type="hidden" name="action" value="cancel">
        <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-x-octagon"></i> Annuler la vente</button>
        <div class="form-text">Remet les produits en stock. Remboursez le client séparément si besoin.</div></form>
    <?php endif; ?>
  </div>
</div>
<?php page_end();
