<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('sales');

$clients = db_safe_all('SELECT idclient, nom, telephone FROM client ORDER BY nom', array(), array());
$modes = pay_modes();
$idclient = (string)(isset($_POST['idclient']) ? $_POST['idclient'] : (isset($_GET['client']) ? $_GET['client'] : ''));
$remise = (string)(isset($_POST['remise']) ? $_POST['remise'] : '0');
$paiement = (string)(isset($_POST['paiement']) ? $_POST['paiement'] : '');
$mode = (string)(isset($_POST['mode']) ? $_POST['mode'] : 'especes');
$ref = trim((string)(isset($_POST['reference']) ? $_POST['reference'] : ''));
$notes = trim((string)(isset($_POST['notes']) ? $_POST['notes'] : ''));
$error = null; $rows = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ((isset($_POST['l_produit']) && is_array($_POST['l_produit']) ? $_POST['l_produit'] : array()) as $i => $k) {
        if ($k === '') continue;
        $rows[] = array('k' => (string)$k, 'q' => (int)(isset($_POST['l_qte'][$i]) ? $_POST['l_qte'][$i] : 1), 'p' => 0);
    }
    list($lines, $error) = lignes_post(false);
    $cl = null;
    if (!$error && $idclient !== '') {
        $cl = db_one('SELECT idclient, nom FROM client WHERE idclient = ?', array((int)$idclient));
        if (!$cl) $error = 'Client introuvable.';
    }
    $sub = 0; foreach ($lines as $l) $sub += $l['total']; $sub = round($sub, 2);
    $rem = num_in($remise === '' ? '0' : $remise);
    if (!$error && ($rem === null || $rem < 0 || $rem > $sub + 0.004)) $error = 'La remise doit être comprise entre 0 et le sous-total (' . money($sub) . ').';
    $total = $error ? 0 : round($sub - $rem, 2);
    $pay = $paiement === '' ? 0.0 : num_in($paiement);
    if (!$error && ($pay === null || $pay < 0 || $pay > $total + 0.004)) $error = 'Le paiement doit être compris entre 0 et le total (' . money($total) . ').';
    if (!$error && $pay > 0 && !isset($modes[$mode])) $error = 'Choisissez un mode de paiement.';

    if (!$error) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $num = next_numero('vente', 'F');
            $u = auth_user();
            db_run('INSERT INTO vente (numero, idclient, client_nom, date_vente, sous_total, remise, total, paye, statut, utilisateur_id, utilisateur_nom, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                array($num, $cl ? (int)$cl['idclient'] : null, $cl ? $cl['nom'] : null, date('Y-m-d H:i:s'), $sub, round($rem, 2), $total, 0, 'impayee', (int)$u['id'], $u['nom'], mb_substr($notes, 0, 255)));
            $idv = (int)$pdo->lastInsertId();
            foreach ($lines as $l) {
                $r = stock_apply($l['type'], $l['id'], 'sortie', $l['quantite'], 'Vente ' . $num);
                if (!$r[0]) { $error = $r[1]; break; }
                db_run('INSERT INTO vente_ligne (idvente, produit_type, produit_id, designation, quantite, prix_unitaire, total_ligne) VALUES (?,?,?,?,?,?,?)',
                    array($idv, $l['type'], $l['id'], mb_substr($l['label'], 0, 255), $l['quantite'], $l['pu'], $l['total']));
            }
            if ($error) { $pdo->rollBack(); }
            else {
                $pdo->commit();
                $v = db_one('SELECT * FROM vente WHERE idvente = ?', array($idv));
                if ($pay > 0) vente_add_paiement($v, $pay, $mode, $ref); else vente_recalc($idv);
                log_activity('vente', 'Ventes', $num, money($total));
                flash('success', 'Vente ' . $num . ' enregistrée (' . money($total) . '). Le stock a été mis à jour.');
                redirect('voir.php?id=' . $idv);
            }
        } catch (Exception $e) {
            db_rollback_safe($pdo); error_log('OPTICLOUD vente : ' . $e->getMessage());
            $error = 'Erreur technique : la vente n’a pas été enregistrée.';
        }
    }
}

page_start('Nouvelle vente', 'vente_new', array('sub' => 'Choisissez le client et les produits : le stock est mis à jour et la facture est générée automatiquement.',
    'actions' => '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-receipt"></i> Toutes les ventes</a>'));
if ($error) echo '<div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i>' . e($error) . '</div>';
?>
<form method="post" class="needs-validation" novalidate><?php echo csrf_field() ?>
<div class="row g-3">
  <div class="col-12 col-xl-8">
    <div class="card-ui form-card"><div class="card-ui-body"><div class="row g-3">
        <div class="col-12"><div class="form-section">Client</div></div>
        <div class="col-12 col-md-7">
            <label class="form-label" for="idclient">Client</label>
            <select class="form-select" id="idclient" name="idclient">
                <option value="">— Client de passage (sans fiche) —</option>
                <?php foreach ($clients as $c): ?><option value="<?php echo (int)$c['idclient'] ?>"<?php echo (string)$c['idclient'] === $idclient ? ' selected' : '' ?>><?php echo e($c['nom'] . ($c['telephone'] ? ' · ' . $c['telephone'] : '')) ?></option><?php endforeach; ?>
            </select>
            <div class="form-text"><a href="../clients/ajouter.php">Nouveau client</a> (créez-le d’abord, puis revenez ici).</div>
        </div>
        <div class="col-12 col-md-5"><label class="form-label" for="notes">Note interne</label><input class="form-control" id="notes" name="notes" maxlength="255" value="<?php echo e($notes) ?>" placeholder="Facultatif"></div>
        <div class="col-12"><div class="form-section">Produits</div></div>
        <div class="col-12"><?php echo lignes_widget('vente', $rows) ?></div>
    </div></div></div>
  </div>
  <div class="col-12 col-xl-4">
    <div class="card-ui form-card sum-card"><div class="card-ui-body">
        <div class="form-section mb-3">Récapitulatif</div>
        <div class="sum-line"><span>Sous-total</span><strong id="sumSub">0,00 <?php echo CURRENCY ?></strong></div>
        <div class="sum-line"><span>Remise (<?php echo CURRENCY ?>)</span><input class="form-control form-control-sm sum-input" type="number" min="0" step="0.01" id="remise" name="remise" value="<?php echo e($remise) ?>"></div>
        <div class="sum-line sum-total"><span>Total TTC</span><strong id="sumTotal">0,00 <?php echo CURRENCY ?></strong></div>
        <div class="sum-line text-muted small"><span>dont HT</span><span id="sumHT">—</span></div>
        <div class="sum-line text-muted small"><span>dont TVA <?php echo (int)TVA_RATE ?> %</span><span id="sumTVA">—</span></div>
        <hr>
        <div class="form-section mb-3">Paiement reçu maintenant</div>
        <div class="mb-2"><label class="form-label small" for="paiement">Montant (<?php echo CURRENCY ?>)</label><input class="form-control" type="number" min="0" step="0.01" id="paiement" name="paiement" value="<?php echo e($paiement) ?>" placeholder="0,00 (laisser vide si rien)"></div>
        <div class="row g-2">
            <div class="col-6"><label class="form-label small" for="mode">Mode</label><select class="form-select" id="mode" name="mode"><?php foreach ($modes as $k => $l): ?><option value="<?php echo e($k) ?>"<?php echo $k === $mode ? ' selected' : '' ?>><?php echo e($l) ?></option><?php endforeach; ?></select></div>
            <div class="col-6"><label class="form-label small" for="reference">Référence</label><input class="form-control" id="reference" name="reference" maxlength="100" value="<?php echo e($ref) ?>" placeholder="N° chèque…"></div>
        </div>
        <div class="sum-line mt-3"><span>Reste à payer</span><strong id="sumReste">0,00 <?php echo CURRENCY ?></strong></div>
        <button class="btn btn-primary w-100 mt-3" type="submit"><i class="bi bi-check2-circle"></i> Enregistrer la vente</button>
    </div></div>
  </div>
</div>
</form>
<?php page_end('<script src="' . e(url('assets/js/lignes.js?v=' . APP_VERSION)) . '"></script>');
