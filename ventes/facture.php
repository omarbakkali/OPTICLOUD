<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('sales');
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$v = db_one('SELECT * FROM vente WHERE idvente = ?', array($id));
if (!$v) abort(404, 'Facture introuvable.');
$lines = db_all('SELECT * FROM vente_ligne WHERE idvente = ? ORDER BY idligne', array($id));
$pays  = db_all('SELECT * FROM paiement WHERE idvente = ? ORDER BY idpaiement', array($id));
$cl = $v['idclient'] ? db_one('SELECT * FROM client WHERE idclient = ?', array((int)$v['idclient'])) : null;
list($ht, $tva) = tva_split((float)$v['total']);
$reste = $v['statut'] === 'annulee' ? 0 : max(0, round((float)$v['total'] - (float)$v['paye'], 2));
$modes = pay_modes();
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Facture <?php echo e($v['numero']) ?></title>
<?php echo favicon_tags() ?>
<link rel="stylesheet" href="<?php echo e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?php echo e(url('assets/css/app.css?v=' . APP_VERSION)) ?>">
</head><body class="invoice-body">
<div class="invoice-bar no-print"><button class="btn btn-primary" onclick="window.print()">Imprimer / Enregistrer en PDF</button> <a class="btn btn-light" href="voir.php?id=<?php echo $id ?>">Retour</a></div>
<div class="invoice">
    <div class="inv-head">
        <div><div class="inv-shop"><?php echo e(SHOP_NAME) ?></div><div class="inv-muted"><?php echo e(SHOP_ADDRESS) ?><br>Tél : <?php echo e(SHOP_PHONE) ?> · <?php echo e(SHOP_EMAIL) ?></div></div>
        <div class="text-end"><div class="inv-title">FACTURE</div><div class="inv-num"><?php echo e($v['numero']) ?></div><div class="inv-muted">Date : <?php echo e(fdate($v['date_vente'])) ?></div>
            <?php if ($v['statut'] === 'annulee'): ?><div class="inv-stamp">ANNULÉE</div><?php elseif ($reste <= 0.004): ?><div class="inv-stamp ok">PAYÉE</div><?php endif; ?></div>
    </div>
    <div class="inv-client"><div class="inv-muted">Facturé à</div>
        <strong><?php echo $v['client_nom'] ? e($v['client_nom']) : 'Client de passage' ?></strong>
        <?php if ($cl): ?><div class="inv-muted"><?php echo e(trim($cl['adresse'] . ' ' . $cl['ville'])) ?><?php echo $cl['telephone'] ? '<br>Tél : ' . e($cl['telephone']) : '' ?></div><?php endif; ?></div>
    <table class="inv-table"><thead><tr><th>Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire TTC</th><th class="r">Total TTC</th></tr></thead><tbody>
        <?php foreach ($lines as $l): ?><tr><td><?php echo e($l['designation']) ?></td><td class="r"><?php echo (int)$l['quantite'] ?></td><td class="r"><?php echo e(money($l['prix_unitaire'])) ?></td><td class="r"><?php echo e(money($l['total_ligne'])) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <div class="inv-totals">
        <div><span>Sous-total</span><span><?php echo e(money($v['sous_total'])) ?></span></div>
        <?php if ((float)$v['remise'] > 0): ?><div><span>Remise</span><span>− <?php echo e(money($v['remise'])) ?></span></div><?php endif; ?>
        <div class="muted"><span>Total HT</span><span><?php echo e(money($ht)) ?></span></div>
        <div class="muted"><span>TVA <?php echo (int)TVA_RATE ?> %</span><span><?php echo e(money($tva)) ?></span></div>
        <div class="grand"><span>Total TTC</span><span><?php echo e(money($v['total'])) ?></span></div>
        <div><span>Déjà réglé</span><span><?php echo e(money($v['paye'])) ?></span></div>
        <?php if ($reste > 0.004): ?><div class="due"><span>Reste à payer</span><span><?php echo e(money($reste)) ?></span></div><?php endif; ?>
    </div>
    <?php if ($pays): ?><div class="inv-muted mt-3">Règlements : <?php $t = array(); foreach ($pays as $p) $t[] = e(fdate($p['date_paiement'])) . ' — ' . e(money($p['montant'])) . ' (' . e(isset($modes[$p['mode']]) ? $modes[$p['mode']] : $p['mode']) . ')'; echo implode(' · ', $t); ?></div><?php endif; ?>
    <div class="inv-foot"><?php echo e(SHOP_FOOTER) ?><br><small><?php echo e(SHOP_LEGAL) ?></small></div>
</div>
</body></html>
