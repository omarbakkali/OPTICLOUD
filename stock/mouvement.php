<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('stock');

$M = modules(); $types = stock_types();
$MOTIFS = array(
    'entree' => array('Réception fournisseur', 'Retour client', 'Correction d’inventaire', 'Autre'),
    'sortie' => array('Vente', 'Casse / perte', 'Retour fournisseur', 'Correction d’inventaire', 'Autre'),
);

/* Liste des produits, regroupés par type (valeur de l'option = « type|identifiant ») */
$products = array();
foreach ($types as $type => $slug) {
    $c = $M[$slug];
    foreach (db_safe_all('SELECT * FROM ' . $c['table'] . ' ORDER BY ' . $c['pk']['name'], array(), array()) as $r) {
        $products[$type][] = array('id' => (string)$r[$c['pk']['name']], 'label' => stock_label_of($c, $r), 'stock' => (int)$r['stock']);
    }
    if (!empty($products[$type])) usort($products[$type], 'cmp_label_ci');
}

$selType = (string)((isset($_GET['type']) ? $_GET['type'] : '')); $selId = (string)((isset($_GET['id']) ? $_GET['id'] : ''));
$mv = in_array((isset($_GET['mv']) ? $_GET['mv'] : ''), array('entree', 'sortie'), true) ? $_GET['mv'] : 'entree';
$qty = ''; $motif = ''; $comment = ''; $error = null; $selected = ($selType !== '' && $selId !== '') ? $selType . '|' . $selId : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $selected = (string)((isset($_POST['produit']) ? $_POST['produit'] : ''));
    $mv       = (string)((isset($_POST['mv']) ? $_POST['mv'] : 'entree'));
    $qty      = trim((string)((isset($_POST['quantite']) ? $_POST['quantite'] : '')));
    $motif    = (string)((isset($_POST['motif']) ? $_POST['motif'] : ''));
    $comment  = trim((string)((isset($_POST['commentaire']) ? $_POST['commentaire'] : '')));
    list($ptype, $pid) = array_pad(explode('|', $selected, 2), 2, '');

    if (!isset($types[$ptype]) || $pid === '')                          $error = 'Choisissez un produit.';
    elseif (!in_array($mv, array('entree', 'sortie'), true))                 $error = 'Choisissez le type de mouvement.';
    elseif (!ctype_digit($qty) || (int)$qty < 1)                        $error = 'La quantité doit être un entier supérieur ou égal à 1.';
    elseif (!in_array($motif, $MOTIFS[$mv], true))                      $error = 'Choisissez un motif.';
    elseif ($motif === 'Autre' && $comment === '')                      $error = 'Précisez le motif dans le commentaire.';
    else {
        $texte = ($motif === 'Autre' ? '' : $motif) . ($comment !== '' ? ($motif === 'Autre' ? '' : ' — ') . $comment : '');
        list($ok, $msg) = stock_move($ptype, $pid, $mv, (int)$qty, $texte);
        if ($ok) { flash('success', $msg); redirect('index.php'); }
        $error = $msg;
    }
    $selType = (isset($ptype) ? $ptype : '');
}
$onlyType = (isset($types[$selType]) && $selId === '' && $_SERVER['REQUEST_METHOD'] !== 'POST') ? $selType : '';

page_start('Nouveau mouvement de stock', 'mouvement', array('sub' => 'Enregistrez une entrée ou une sortie : le stock est mis à jour automatiquement.',
    'actions' => '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-clock-history"></i> Historique</a>'));
if ($error) echo '<div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i>' . e($error) . '</div>';
?>
<form method="post" class="needs-validation" novalidate id="mvForm"><?php echo csrf_field() ?>
<div class="card-ui form-card"><div class="card-ui-body"><div class="row g-3">
    <div class="col-12"><div class="form-section">Mouvement</div></div>
    <div class="col-12">
        <div class="seg" role="radiogroup" aria-label="Type de mouvement">
            <input type="radio" class="btn-check" name="mv" id="mvIn" value="entree" <?php echo $mv === 'entree' ? 'checked' : '' ?>><label for="mvIn" class="seg-in"><i class="bi bi-box-arrow-in-down"></i> Entrée de stock</label>
            <input type="radio" class="btn-check" name="mv" id="mvOut" value="sortie" <?php echo $mv === 'sortie' ? 'checked' : '' ?>><label for="mvOut" class="seg-out"><i class="bi bi-box-arrow-up"></i> Sortie de stock</label>
        </div>
    </div>
    <div class="col-12 col-md-8">
        <label class="form-label" for="produit">Produit <span class="req">*</span></label>
        <select class="form-select" id="produit" name="produit" required>
            <option value="">— Choisir un produit —</option>
            <?php foreach ($types as $type => $slug): if ($onlyType && $onlyType !== $type) continue; if (empty($products[$type])) continue; ?>
                <optgroup label="<?php echo e($M[$slug]['label']) ?>">
                <?php foreach ($products[$type] as $x): $val = $type . '|' . $x['id']; ?>
                    <option value="<?php echo e($val) ?>" data-stock="<?php echo $x['stock'] ?>"<?php echo $val === $selected ? ' selected' : '' ?>><?php echo e($x['label']) ?> — stock : <?php echo $x['stock'] ?></option>
                <?php endforeach; ?></optgroup>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Choisissez un produit.</div>
        <?php if ($onlyType): ?><div class="form-text">Seuls les produits de type « <?php echo e($M[$types[$onlyType]]['label']) ?> » sont listés. <a href="mouvement.php">Afficher tous les produits</a></div><?php endif; ?>
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label" for="quantite">Quantité <span class="req">*</span></label>
        <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-123"></i></span>
            <input class="form-control" type="number" min="1" step="1" id="quantite" name="quantite" required value="<?php echo e($qty) ?>">
            <div class="invalid-feedback" id="qtyFeedback">Quantité entière ≥ 1.</div></div>
    </div>
    <div class="col-12"><div class="stock-info" id="stockInfo" hidden></div></div>
    <div class="col-12 col-md-5">
        <label class="form-label" for="motif">Motif <span class="req">*</span></label>
        <select class="form-select" id="motif" name="motif" required data-motifs='<?php echo e(json_encode($MOTIFS)) ?>' data-current="<?php echo e($motif) ?>"></select>
        <div class="invalid-feedback">Choisissez un motif.</div>
    </div>
    <div class="col-12 col-md-7">
        <label class="form-label" for="commentaire">Commentaire</label>
        <input class="form-control" id="commentaire" name="commentaire" maxlength="200" placeholder="N° de bon, précision… (obligatoire si motif « Autre »)" value="<?php echo e($comment) ?>">
    </div>
</div></div>
<div class="card-ui-foot"><a class="btn btn-light" href="index.php">Annuler</a><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Valider le mouvement</button></div></div>
</form>
<?php page_end();
