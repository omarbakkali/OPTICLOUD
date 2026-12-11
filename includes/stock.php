<?php
/**
 * includes/stock.php — Gestion du stock : états, mouvements (entrée / sortie), historique.
 * Règle d'or : un mouvement = UNE transaction (mise à jour du stock + ligne d'historique).
 */

/** type de produit => slug du module (ex. 'monture' => 'montures') */
function stock_types() {
    $o = array();
    foreach (modules() as $slug => $m) if (!empty($m['stock_type'])) $o[$m['stock_type']] = $slug;
    return $o;
}

/** 'rupture' (0) · 'faible' (1 à seuil) · 'ok' */
function stock_state($stock,$type) {
    if ($stock <= 0) return 'rupture';
    $fm = stock_faible_map();
    return $stock <= ((isset($fm[$type]) ? $fm[$type] : 10)) ? 'faible' : 'ok';
}
function stock_state_label($state) { $m = array('rupture' => 'Rupture', 'faible' => 'Stock faible', 'ok' => 'En stock'); return (isset($m[$state]) ? $m[$state] : $state); }

/** Libellé lisible d'un produit (ex. « RB021 — Aviator Classic »). */
function stock_label_of(array $c, array $row) {
    $p = array();
    foreach ($c['title'] as $k) if (isset($row[$k]) && $row[$k] !== '') $p[] = $row[$k];
    return $p ? implode(' — ', $p) : (string)((isset($row[$c['pk']['name']]) ? $row[$c['pk']['name']] : ''));
}

/** Écrit une ligne d'historique (le libellé du produit est mémorisé : l'historique survit à la suppression du produit). */
function stock_log($type, $id,$label,$mv,$qty,$avant,$apres,$motif) {
    $u = auth_user();
    db_run('INSERT INTO mouvement_stock (produit_type, produit_id, produit_label, type_mouvement, quantite, stock_avant, stock_apres, motif, utilisateur_id, utilisateur_nom, date_mouvement)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        array($type, (string)$id, mb_substr($label, 0, 200), $mv, $qty, $avant, $apres, mb_substr($motif, 0, 255),
         $u ? (int)$u['id'] : null, $u ? $u['nom'] : null, date('Y-m-d H:i:s')));
}

/**
 * Applique un mouvement SANS ouvrir de transaction (l'appelant gère begin/commit).
 * Retourne array(true, message) ou array(false, erreur). Utilisé par stock_move() et par les ventes / réceptions.
 */
function stock_apply($type, $id, $mv, $qty, $motif) {
    $types = stock_types();
    if (!isset($types[$type])) return array(false, 'Type de produit invalide.');
    if (!in_array($mv, array('entree', 'sortie'), true)) return array(false, 'Type de mouvement invalide.');
    if ($qty < 1 || $qty > 1000000) return array(false, 'La quantité doit être un entier compris entre 1 et 1 000 000.');

    $c   = modules_at($types[$type]);
    $tbl = $c['table'];
    $pk  = $c['pk']['name'];
    $idv = $c['pk']['cast'] === 'i' ? (int)$id : (string)$id;

    $row = db_one("SELECT * FROM $tbl WHERE $pk = ?", array($idv));
    if (!$row) return array(false, 'Produit introuvable.');
    $label = stock_label_of($c, $row);

    if ($mv === 'sortie') {
        $n = db_exec("UPDATE $tbl SET stock = stock - ? WHERE $pk = ? AND stock >= ?", array($qty, $idv, $qty));
        if ($n !== 1) {
            $dispo = (int)$row['stock'];
            return array(false, "Stock insuffisant pour « $label » : $dispo unité(s) disponible(s), $qty demandée(s).");
        }
    } else {
        db_exec("UPDATE $tbl SET stock = stock + ? WHERE $pk = ?", array($qty, $idv));
    }
    $apres = (int)db_val("SELECT stock FROM $tbl WHERE $pk = ?", array($idv));
    $avant = $mv === 'sortie' ? $apres + $qty : $apres - $qty;
    stock_log($type, $id, $label, $mv, $qty, $avant, $apres, $motif);
    return array(true, ($mv === 'entree' ? 'Entrée' : 'Sortie') . " enregistrée : $label ($avant → $apres).");
}

/** Mouvement de stock autonome (une transaction). Retourne array(true, message) ou array(false, erreur). */
function stock_move($type,$id,$mv,$qty,$motif) {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = stock_apply($type, $id, $mv, $qty, $motif);
        if (!$r[0]) { $pdo->rollBack(); return $r; }
        $pdo->commit();
        log_activity('stock', 'Stock', $r[1], $motif);
        return $r;
    } catch (Exception $e) {
        db_rollback_safe($pdo);
        error_log('OPTICLOUD stock_move : ' . $e->getMessage());
        return array(false, 'Erreur technique : le mouvement n’a pas été enregistré.');
    }
}

/** Compteurs pour la cloche d'alerte et le tableau de bord. */
function stock_alerts() {
    static $r = null;
    if ($r !== null) return $r;
    $r = array('rupture' => 0, 'faible' => 0, 'by' => array());
    foreach (stock_types() as $type => $slug) {
        $t   = modules_at($slug, 'table');
        $fm  = stock_faible_map();
        $lim = $fm[$type];
        $rup = (int)db_safe_val("SELECT COUNT(*) FROM $t WHERE stock <= 0", array(), 0);
        $fai = (int)db_safe_val("SELECT COUNT(*) FROM $t WHERE stock > 0 AND stock <= ?", array($lim), 0);
        $r['rupture'] += $rup;
        $r['faible']  += $fai;
        $r['by'][$slug] = array('rupture' => $rup, 'faible' => $fai);
    }
    return $r;
}
