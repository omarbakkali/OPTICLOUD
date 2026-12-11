<?php
/**
 * includes/ventes.php — Ventes, factures, paiements et commandes fournisseurs (fonctions communes).
 * Les prix saisis dans l'application sont TTC ; la facture détaille HT / TVA / TTC.
 */

function pay_modes() { return array('especes' => 'Espèces', 'carte' => 'Carte bancaire', 'cheque' => 'Chèque', 'virement' => 'Virement'); }
function vente_statuts() { return array('impayee' => 'Impayée', 'partielle' => 'Partielle', 'payee' => 'Payée', 'annulee' => 'Annulée'); }
function vente_badge_color($s) { $m = array('impayee' => 'rose', 'partielle' => 'amber', 'payee' => 'green', 'annulee' => 'grey'); return isset($m[$s]) ? $m[$s] : 'grey'; }
function vente_badge($s) { $l = vente_statuts(); return '<span class="pill pill-' . vente_badge_color($s) . '">' . e(isset($l[$s]) ? $l[$s] : $s) . '</span>'; }
function cmd_statuts() { return array('commandee' => 'Commandée', 'recue' => 'Reçue', 'annulee' => 'Annulée'); }
function cmd_badge($s) { $c = array('commandee' => 'sky', 'recue' => 'green', 'annulee' => 'grey'); $l = cmd_statuts();
    return '<span class="pill pill-' . (isset($c[$s]) ? $c[$s] : 'grey') . '">' . e(isset($l[$s]) ? $l[$s] : $s) . '</span>'; }

/** Date valide AAAA-MM-JJ ? */
function ok_ymd($d) { return (bool)preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }

/** Nombre saisi (virgule ou point) → float, ou null si invalide. */
function num_in($v) { $v = str_replace(array(' ', ','), array('', '.'), trim((string)$v)); return ($v !== '' && is_numeric($v)) ? (float)$v : null; }

/** Tous les produits vendables / commandables : [k => 'type|id', label, prix, stock]. */
function produits_liste() {
    $out = array(); $M = modules();
    foreach (stock_types() as $type => $slug) {
        $c = $M[$slug]; $pk = $c['pk']['name'];
        foreach (db_safe_all('SELECT * FROM ' . $c['table'] . ' ORDER BY ' . $pk, array(), array()) as $r) {
            $out[] = array('k' => $type . '|' . $r[$pk], 'label' => ucf($c['sing']) . ' · ' . stock_label_of($c, $r),
                           'prix' => round((float)$r['prix'], 2), 'stock' => (int)$r['stock']);
        }
    }
    return $out;
}

/** Un produit (ligne de la table) à partir de « type|id », ou null. */
function produit_find($key) {
    $parts = explode('|', (string)$key, 2);
    if (count($parts) !== 2) return null;
    $types = stock_types();
    if (!isset($types[$parts[0]])) return null;
    $c = modules_at($types[$parts[0]]);
    $idv = $c['pk']['cast'] === 'i' ? (int)$parts[1] : (string)$parts[1];
    $r = db_one('SELECT * FROM ' . $c['table'] . ' WHERE ' . $c['pk']['name'] . ' = ?', array($idv));
    if (!$r) return null;
    return array('type' => $parts[0], 'id' => (string)$r[$c['pk']['name']], 'label' => ucf($c['sing']) . ' · ' . stock_label_of($c, $r),
                 'prix' => round((float)$r['prix'], 2), 'stock' => (int)$r['stock']);
}

/**
 * Lit les lignes envoyées par le formulaire (l_produit[], l_qte[], l_prix[]).
 * $withPrice = true : le prix est lu dans le formulaire (commande fournisseur) ; sinon c'est le prix du produit en base (vente).
 * Retourne array(lignes, erreur|null) ; chaque ligne = produit + quantite + pu + total.
 */
function lignes_post($withPrice) {
    $P = (isset($_POST['l_produit']) && is_array($_POST['l_produit'])) ? $_POST['l_produit'] : array();
    $Q = (isset($_POST['l_qte']) && is_array($_POST['l_qte'])) ? $_POST['l_qte'] : array();
    $R = (isset($_POST['l_prix']) && is_array($_POST['l_prix'])) ? $_POST['l_prix'] : array();
    $lines = array(); $n = 0;
    foreach ($P as $i => $k) {
        $k = trim((string)$k); $q = trim((string)(isset($Q[$i]) ? $Q[$i] : ''));
        if ($k === '' && $q === '') continue;
        $n++;
        $p = produit_find($k);
        if (!$p) return array(array(), "Ligne $n : choisissez un produit dans la liste.");
        if (!ctype_digit($q) || (int)$q < 1 || (int)$q > 100000) return array(array(), "Ligne $n : la quantité doit être un entier ≥ 1.");
        if ($withPrice) {
            $pu = num_in(isset($R[$i]) ? $R[$i] : '');
            if ($pu === null || $pu < 0) return array(array(), "Ligne $n : prix d’achat invalide.");
            $p['prix'] = round($pu, 2);
        }
        if (isset($lines[$k])) { $lines[$k]['quantite'] += (int)$q; if ($withPrice) $lines[$k]['pu'] = $p['prix']; continue; }
        $lines[$k] = array('type' => $p['type'], 'id' => $p['id'], 'label' => $p['label'], 'stock' => $p['stock'], 'quantite' => (int)$q, 'pu' => $p['prix'], 'total' => 0);
    }
    foreach ($lines as $k => $l) $lines[$k]['total'] = round($l['quantite'] * $l['pu'], 2);
    if (!$lines) return array(array(), 'Ajoutez au moins une ligne (produit + quantité).');
    return array(array_values($lines), null);
}

/** Numéro unique : F-2026-0001 (type = 'F' facture) ou BC-2026-0001 (bon de commande). */
function next_numero($table, $prefix) {
    $y = date('Y'); $like = $prefix . '-' . $y . '-%';
    $n = (int)db_val("SELECT COUNT(*) FROM $table WHERE numero LIKE ?", array($like)) + 1;
    do { $num = sprintf('%s-%s-%04d', $prefix, $y, $n); $n++; } while ((int)db_val("SELECT COUNT(*) FROM $table WHERE numero = ?", array($num)) > 0);
    return $num;
}

function vente_statut_calc($total, $paye) {
    if ($paye >= $total - 0.004) return 'payee';
    return $paye > 0.004 ? 'partielle' : 'impayee';
}

/** Recalcule « paye » et le statut d'une vente d'après ses paiements (sans toucher une vente annulée). */
function vente_recalc($idvente) {
    $v = db_one('SELECT total, statut FROM vente WHERE idvente = ?', array((int)$idvente));
    if (!$v || $v['statut'] === 'annulee') return;
    $paye = round((float)db_val('SELECT COALESCE(SUM(montant),0) FROM paiement WHERE idvente = ?', array((int)$idvente)), 2);
    db_exec('UPDATE vente SET paye = ?, statut = ? WHERE idvente = ?', array($paye, vente_statut_calc((float)$v['total'], $paye), (int)$idvente));
}

/** Enregistre un paiement. Retourne null si OK, sinon un message d'erreur. */
function vente_add_paiement($v, $montant, $mode, $ref) {
    if ($v['statut'] === 'annulee') return 'Cette vente est annulée : aucun paiement possible.';
    if ($montant === null || $montant <= 0) return 'Montant invalide.';
    $reste = round((float)$v['total'] - (float)$v['paye'], 2);
    if ($montant > $reste + 0.004) return 'Le montant dépasse le reste à payer (' . money($reste) . ').';
    $modes = pay_modes();
    if (!isset($modes[$mode])) return 'Choisissez un mode de paiement.';
    db_exec('INSERT INTO paiement (idvente, date_paiement, montant, mode, reference, utilisateur_nom) VALUES (?,?,?,?,?,?)',
        array((int)$v['idvente'], date('Y-m-d H:i:s'), round($montant, 2), $mode, mb_substr(trim((string)$ref), 0, 100), auth_field('nom')));
    vente_recalc($v['idvente']);
    log_activity('paiement', 'Ventes', $v['numero'], money($montant) . ' · ' . $modes[$mode]);
    return null;
}

/** Annule une vente : remet les produits en stock. Retourne null si OK, sinon un message d'erreur. */
function vente_annuler($idvente) {
    $v = db_one('SELECT * FROM vente WHERE idvente = ?', array((int)$idvente));
    if (!$v) return 'Vente introuvable.';
    if ($v['statut'] === 'annulee') return 'Cette vente est déjà annulée.';
    $pdo = db(); $pdo->beginTransaction();
    try {
        foreach (db_all('SELECT * FROM vente_ligne WHERE idvente = ?', array((int)$idvente)) as $l) {
            $r = stock_apply($l['produit_type'], $l['produit_id'], 'entree', (int)$l['quantite'], 'Annulation vente ' . $v['numero']);
            // un produit supprimé depuis la vente ne bloque pas l'annulation
        }
        db_exec("UPDATE vente SET statut = 'annulee' WHERE idvente = ?", array((int)$idvente));
        $pdo->commit();
    } catch (Exception $e) {
        db_rollback_safe($pdo); error_log('OPTICLOUD annulation : ' . $e->getMessage());
        return 'Erreur technique : la vente n’a pas été annulée.';
    }
    log_activity('annulation', 'Ventes', $v['numero'], 'stock remis');
    return null;
}

/** Détail HT / TVA / TTC à partir du total TTC. */
function tva_split($ttc) {
    $ht = round($ttc / (1 + TVA_RATE / 100), 2);
    return array($ht, round($ttc - $ht, 2));
}

/** Ligne de saisie de produits (ventes + commandes) : le HTML est construit côté navigateur par assets/js/lignes.js */
function lignes_widget($mode, array $rows) {
    $data = array('mode' => $mode, 'products' => produits_liste(), 'rows' => $rows, 'currency' => CURRENCY, 'tva' => TVA_RATE);
    return '<div id="lines" data-config="' . e(json_encode($data)) . '"></div>';
}

/** Fiche client : actions rapides + historique (ordonnances, achats, rendez-vous). Appelée à l'intérieur de la grille de crud_view(). */
function crud_view_client(array $row) {
    $id = (int)$row['idclient'];
    echo '<div class="col-12"><div class="card-ui"><div class="card-ui-body d-flex flex-wrap gap-2">'
       . (can('sales') ? '<a class="btn btn-primary" href="' . e(url('ventes/nouvelle.php?client=' . $id)) . '"><i class="bi bi-bag-plus"></i> Nouvelle vente</a>' : '')
       . '<a class="btn btn-outline-primary" href="' . e(url('ordonnances/ajouter.php')) . '"><i class="bi bi-file-earmark-medical"></i> Nouvelle ordonnance</a>'
       . '<a class="btn btn-outline-primary" href="' . e(url('rendezvous/ajouter.php')) . '"><i class="bi bi-calendar-plus"></i> Nouveau rendez-vous</a>'
       . ($row['telephone'] ? '<a class="btn btn-outline-secondary" href="tel:' . e($row['telephone']) . '"><i class="bi bi-telephone"></i> ' . e($row['telephone']) . '</a>' : '')
       . '</div></div></div>';

    $ord = db_safe_all('SELECT * FROM ordonnance WHERE idclient = ? ORDER BY date_ordonnance DESC, idordonnance DESC LIMIT 10', array($id), array());
    echo '<div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Ordonnances</strong></div>';
    if (!$ord) echo '<div class="card-ui-body text-muted">Aucune ordonnance enregistrée.</div>';
    else {
        echo '<div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Date</th><th class="text-center">OD</th><th class="text-center">OG</th><th>Médecin</th><th></th></tr></thead><tbody>';
        foreach ($ord as $o) {
            $od = trim(($o['od_sph'] !== null ? $o['od_sph'] : '–') . ' (' . ($o['od_cyl'] !== null ? $o['od_cyl'] : '–') . ') ' . ($o['od_axe'] !== null ? $o['od_axe'] . '°' : ''));
            $og = trim(($o['og_sph'] !== null ? $o['og_sph'] : '–') . ' (' . ($o['og_cyl'] !== null ? $o['og_cyl'] : '–') . ') ' . ($o['og_axe'] !== null ? $o['og_axe'] . '°' : ''));
            echo '<tr><td>' . e(fdate($o['date_ordonnance'])) . '</td><td class="text-center">' . e($od) . '</td><td class="text-center">' . e($og) . '</td><td class="text-muted small">' . e($o['medecin']) . '</td>'
               . '<td class="text-end"><a class="btn-icon" href="' . e(url('ordonnances/voir.php?id=' . (int)$o['idordonnance'])) . '"><i class="bi bi-eye"></i></a></td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div></div>';

    $v = db_safe_all('SELECT * FROM vente WHERE idclient = ? ORDER BY idvente DESC LIMIT 10', array($id), array());
    echo '<div class="col-12 col-xl-6"><div class="card-ui h-100"><div class="card-ui-head"><strong>Achats</strong></div>';
    if (!$v) echo '<div class="card-ui-body text-muted">Aucun achat enregistré.</div>';
    else {
        echo '<div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>N°</th><th>Date</th><th class="text-end">Total</th><th class="text-center">Statut</th></tr></thead><tbody>';
        foreach ($v as $x) echo '<tr><td><a href="' . e(url('ventes/voir.php?id=' . (int)$x['idvente'])) . '"><code class="code-chip">' . e($x['numero']) . '</code></a></td><td>' . e(fdate($x['date_vente'])) . '</td><td class="text-end">' . e(money($x['total'])) . '</td><td class="text-center">' . vente_badge($x['statut']) . '</td></tr>';
        echo '</tbody></table></div>';
    }
    echo '</div></div>';
}
