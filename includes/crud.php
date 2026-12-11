<?php
/**
 * includes/crud.php — Moteur générique des modules (liste, formulaire, fiche, suppression, PDF, CSV).
 * Chaque page de dossier (ex. montures/index.php) appelle simplement une fonction crud_*('montures').
 */

/* ============================== Aides ============================== */
function crud_can(array $c,$action) { return can((isset($c['perm_all']) ? $c['perm_all'] : $action)); }
function crud_need(array $c,$action) { require_can((isset($c['perm_all']) ? $c['perm_all'] : $action)); }
function crud_from(array $c) { return (isset($c['from']) ? $c['from'] : ($c['table'] . ' t')); }
function crud_select(array $c) { return (isset($c['select']) ? $c['select'] : 't.*'); }
function crud_pk(array $c) { return $c['pk']['name']; }
function crud_pkval(array $c, $id)     { return $c['pk']['cast'] === 'i' ? (int)$id : (string)$id; }
function crud_label(array $c, array $row) { return stock_label_of($c, $row); }

/** « la marque », « le verre », « l’opticien » / « une marque », « un verre » */
function crud_noun(array $c,$kind) {
    $s = $c['sing'];
    if ($kind === 'indef') return ($c['f'] ? 'une ' : 'un ') . $s;
    return !empty($c['v']) ? 'l’' . $s : ($c['f'] ? 'la ' : 'le ') . $s;
}

function crud_find(array $c, $id) {
    if ($id === '' || $id === null) return null;
    return db_one('SELECT ' . crud_select($c) . ' FROM ' . crud_from($c) . ' WHERE t.' . crud_pk($c) . ' = ?', array(crud_pkval($c, $id)));
}

/** [id => libellé] d'une table liée (listes déroulantes) */
function crud_fk_options(array $fk) {
    static $cache = array();
    $k = $fk['table'];
    if (!isset($cache[$k])) {
        $cache[$k] = array();
        foreach (db_safe_all("SELECT {$fk['id']} AS i, {$fk['label']} AS l FROM {$fk['table']} ORDER BY {$fk['label']}", array(), array()) as $r) {
            $cache[$k][$r['i']] = $r['i'] . ' — ' . $r['l'];
        }
    }
    return $cache[$k];
}

/* ============================ Rendu des cellules ============================ */
/** Visuel d'un produit (monture / verre / lentille) : image de présentation selon la catégorie. */
/** Photo de monture selon sa couleur (noir, doré, argent, marron, bleu, rouge, vert, gris). */
function monture_photo_file($couleur, $id) {
    $c = mb_strtolower(trim((string)$couleur), 'UTF-8');
    $c = strtr($c, array('é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'ô' => 'o', 'î' => 'i', 'à' => 'a', 'ç' => 'c'));
    $map = array('noir' => 'black', 'black' => 'black', 'marron' => 'brown', 'brun' => 'brown', 'havane' => 'brown', 'ecaille' => 'brown', 'caramel' => 'brown', 'tortoise' => 'brown',
                 'bleu' => 'blue', 'marine' => 'blue', 'navy' => 'blue', 'rouge' => 'red', 'bordeaux' => 'red', 'rose' => 'red', 'vert' => 'green', 'kaki' => 'green',
                 'gris' => 'grey', 'anthracite' => 'grey', 'graphite' => 'grey', 'dore' => 'gold', 'or' => 'gold', 'gold' => 'gold',
                 'argent' => 'silver', 'argente' => 'silver', 'silver' => 'silver', 'transparent' => 'silver', 'titane' => 'silver');
    $best = null; $pos = 9999;
    foreach ($map as $kw => $file) {
        if (preg_match('/(^|[^a-z])' . $kw . '([^a-z]|$)/', $c, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $pos) { $pos = $m[0][1]; $best = $file; }
    }
    if ($best === null) $best = ((abs((int)crc32((string)$id)) % 2) === 0) ? 'black' : 'gold';
    return 'frame-' . $best . '.jpg';
}

/** URL + texte alternatif de la photo d'un produit (null si ce n'est pas un produit). */
function product_photo_info($table, array $row, $pk = null) {
    $id = ($pk !== null && isset($row[$pk])) ? (string)$row[$pk] : '';
    if ($table === 'monture') return array(monture_photo_file(isset($row['couleur']) ? $row['couleur'] : '', $id), 'Monture de lunettes');
    if ($table === 'verre')   return array('optical-lens.jpg', 'Verre optique');
    if ($table === 'lentille') return array('contact-lens.jpg', 'Lentille de contact');
    return null;
}

function crud_product_photo(array $c, array $row, $class = 'product-thumb') {
    $table = (isset($c['table']) ? $c['table'] : '');
    $info = product_photo_info($table, $row, crud_pk($c));
    if (!$info) return '';
    return '<img class="' . e($class) . '" src="' . e(url('assets/images/products/' . $info[0])) . '" alt="' . e($info[1]) . '" width="54" height="42" loading="lazy">';
}

function crud_cell(array $col, array $row, array $c) {
    $v = (isset($row[$col['key']]) ? $row[$col['key']] : null);
    if ($v === null || $v === '') return '<span class="text-muted">—</span>';
    switch ((isset($col['fmt']) ? $col['fmt'] : 'text')) {
        case 'product_photo': return crud_product_photo($c, $row);
        case 'code':     return '<code class="code-chip">' . e($v) . '</code>';
        case 'money':    return '<span class="money">' . e(money($v)) . '</span>';
        case 'date':     return e(fdate($v));
        case 'datetime': return e(fdate($v, true));
        case 'count':    return '<span class="pill pill-grey">' . (int)$v . '</span>';
        case 'bool':     return (int)$v === 1 ? '<span class="pill pill-green">Actif</span>' : '<span class="pill pill-rose">Désactivé</span>';
        case 'muted':    return '<span class="text-muted small cell-trunc" title="' . e($v) . '">' . e($v) . '</span>';
        case 'mail':     return '<a href="mailto:' . e($v) . '">' . e($v) . '</a>';
        case 'stock':
            $s = (int)$v; $st = stock_state($s, $c['stock_type']);
            return '<span class="stock stock-' . $st . '" title="' . e(stock_state_label($st)) . '"><i class="dot"></i>' . $s . '</span>';
        case 'badge':
            $k = mb_strtolower((string)$v, 'UTF-8');
            $color = (isset($col['badge'][$k]) ? $col['badge'][$k] : 'grey');
            $txt = (isset($col['labels'][$v]) ? $col['labels'][$v] : $v);
            return '<span class="pill pill-' . e($color) . '">' . e(ucf((string)$txt)) . '</span>';
        default:
            return !empty($col['bold']) ? '<strong>' . e($v) . '</strong>' : e($v);
    }
}

/** Valeur texte brute (CSV / PDF) */
function crud_plain(array $col, array $row) {
    $v = (isset($row[$col['key']]) ? $row[$col['key']] : '');
    if ($v === null) return '';
    switch ((isset($col['fmt']) ? $col['fmt'] : 'text')) {
        case 'money':    return number_format((float)$v, 2, ',', ' ');
        case 'date':     return $v ? fdate($v) : '';
        case 'datetime': return $v ? fdate($v, true) : '';
        case 'bool':     return (int)$v === 1 ? 'Actif' : 'Désactivé';
        case 'badge':    return ucf((string)((isset($col['labels'][$v]) ? $col['labels'][$v] : $v)));
        default:         return (string)$v;
    }
}

/* ============================ Requête de liste ============================ */
/** Construit WHERE + paramètres à partir de ?q= ?f_xxx= ?etat= (liste, PDF et CSV partagent la même logique) */
function crud_where(array $c) {
    $w = array(); $p = array();
    $q = trim((string)((isset($_GET['q']) ? $_GET['q'] : '')));
    if ($q !== '') {
        $parts = array();
        foreach ($c['search'] as $expr) { $parts[] = "$expr LIKE ?"; $p[] = '%' . $q . '%'; }
        $w[] = '(' . implode(' OR ', $parts) . ')';
    }
    foreach ((isset($c['filters']) ? $c['filters'] : array())as $f) {
        $v = trim((string)((isset($_GET['f_' . $f['key']]) ? $_GET['f_' . $f['key']] : '')));
        if ($v !== '') { $w[] = $f['sql'] . ' = ?'; $p[] = $v; }
    }
    if (!empty($c['stock_type'])) {
        $fm  = stock_faible_map();
        $lim = $fm[$c['stock_type']];
        switch ((isset($_GET['etat']) ? $_GET['etat'] : '')) {
            case 'rupture': $w[] = 't.stock <= 0'; break;
            case 'faible':  $w[] = '(t.stock > 0 AND t.stock <= ?)'; $p[] = $lim; break;
            case 'ok':      $w[] = 't.stock > ?'; $p[] = $lim; break;
        }
    }
    return array($w ? 'WHERE ' . implode(' AND ', $w) : '', $p);
}

/** Tri : seules les colonnes déclarées sont autorisées (liste blanche, aucune injection possible) */
function crud_order(array $c) {
    $map = array();
    foreach ($c['columns'] as $col) $map[$col['key']] = (isset($col['sql']) ? $col['sql'] : ('t.' . $col['key']));
    $default = (isset($c['sort']) ? $c['sort'] : crud_pk($c));
    $s = (string)((isset($_GET['s']) ? $_GET['s'] : $default));
    if (!isset($map[$s])) $s = isset($map[$default]) ? $default : key($map);
    $dir = (((isset($_GET['d']) ? $_GET['d'] : (isset($c['dir']) ? $c['dir'] : 'asc'))) === 'desc') ? 'DESC' : 'ASC';
    return array($s, $dir, $map[$s] . ' ' . $dir . ', t.' . crud_pk($c) . ' ASC');
}

function crud_filters_active(array $c) {
    if (trim((string)((isset($_GET['q']) ? $_GET['q'] : ''))) !== '' || !empty($_GET['etat'])) return true;
    foreach ((isset($c['filters']) ? $c['filters'] : array())as $f) if (trim((string)((isset($_GET['f_' . $f['key']]) ? $_GET['f_' . $f['key']] : ''))) !== '') return true;
    return false;
}

/* ================================= LISTE ================================= */
function crud_index($slug) {
    $c = mod($slug);
    crud_need($c, 'view');
    list($where, $params) = crud_where($c);
    list($sort, $dir, $order) = crud_order($c);

    $per = (int)((isset($_GET['pp']) ? $_GET['pp'] : 0));
    if (!in_array($per, array(10, 25, 50, 100), true)) $per = PER_PAGE;
    $from  = crud_from($c);
    $total = (int)db_val("SELECT COUNT(*) FROM $from $where", $params);
    $all   = (int)db_val("SELECT COUNT(*) FROM $from");
    $pages = max(1, (int)ceil($total / $per));
    $page  = min(max(1, (int)((isset($_GET['p']) ? $_GET['p'] : 1))), $pages);
    $rows  = db_all('SELECT ' . crud_select($c) . " FROM $from $where ORDER BY $order LIMIT ? OFFSET ?",
                    array_merge($params, array($per, ($page - 1) * $per)));

    $actions = '';
    if (!empty($c['stock_type']) && can('stock')) $actions .= '<a class="btn btn-outline-primary" href="' . e(url('stock/mouvement.php?type=' . $c['stock_type'])) . '"><i class="bi bi-arrow-left-right"></i> Mouvement</a>';
    if (empty($c['no_export']) && can('export')) $actions .= '<a class="btn btn-outline-secondary" href="export.php' . e(qs(array(), array('p'))) . '"><i class="bi bi-filetype-csv"></i> CSV</a>';
    if (empty($c['no_print']) && can('print'))   $actions .= '<a class="btn btn-outline-secondary" target="_blank" href="imprimer.php' . e(qs(array(), array('p'))) . '"><i class="bi bi-printer"></i> PDF</a>';
    if (crud_can($c, 'create')) $actions .= '<a class="btn btn-primary" href="ajouter.php"><i class="bi bi-plus-lg"></i> Ajouter</a>';

    page_start($c['label'], $slug, array('sub' => $c['desc'], 'actions' => $actions));

    /* ---- Barre de recherche / filtres ---- */
    echo '<form method="get" class="toolbar card-ui" data-live autocomplete="off">';
    echo '<div class="search-box"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Rechercher…" value="' . e((isset($_GET['q']) ? $_GET['q'] : '')) . '" aria-label="Rechercher"></div>';
    foreach ((isset($c['filters']) ? $c['filters'] : array())as $f) {
        $opts = isset($f['fk']) ? crud_fk_options($f['fk']) : $f['options'];
        $cur  = (string)((isset($_GET['f_' . $f['key']]) ? $_GET['f_' . $f['key']] : ''));
        echo '<select name="f_' . e($f['key']) . '" class="form-select" aria-label="' . e($f['label']) . '"><option value="">' . e($f['label']) . '</option>';
        foreach ($opts as $k => $lab) echo '<option value="' . e($k) . '"' . ((string)$k === $cur ? ' selected' : '') . '>' . e($lab) . '</option>';
        echo '</select>';
    }
    if (!empty($c['stock_type'])) {
        $cur = (string)((isset($_GET['etat']) ? $_GET['etat'] : ''));
        echo '<select name="etat" class="form-select" aria-label="État du stock"><option value="">Tous les stocks</option>';
        foreach (array('rupture' => 'Rupture (0)', 'faible' => 'Stock faible', 'ok' => 'Stock suffisant') as $k => $lab)
            echo '<option value="' . $k . '"' . ($k === $cur ? ' selected' : '') . '>' . $lab . '</option>';
        echo '</select>';
    }
    echo '<select name="pp" class="form-select form-select-per" aria-label="Lignes par page">';
    foreach (array(10, 25, 50, 100) as $n) echo '<option value="' . $n . '"' . ($n === $per ? ' selected' : '') . '>' . $n . ' / page</option>';
    echo '</select>';
    echo '<input type="hidden" name="s" value="' . e($sort) . '"><input type="hidden" name="d" value="' . e(strtolower($dir)) . '">';
    echo '<button class="btn btn-primary btn-search" type="submit"><i class="bi bi-search"></i><span>Rechercher</span></button>';
    if (crud_filters_active($c)) echo '<a class="btn btn-light" href="index.php"><i class="bi bi-x-lg"></i> Réinitialiser</a>';
    echo '</form>';

    /* ---- Zone mise à jour en direct ---- */
    echo '<div id="list-area">';
    echo '<div class="card-ui">';
    echo '<div class="card-ui-head"><div><strong>' . $total . '</strong> ' . e($total > 1 ? 'résultats' : 'résultat')
       . ($total !== $all ? ' <span class="text-muted">sur ' . $all . '</span>' : '') . '</div></div>';

    if (!$rows) {
        echo '<div class="empty"><div class="empty-icon"><i class="bi ' . e($c['icon']) . '"></i></div><h5>Aucun résultat</h5><p class="text-muted mb-3">'
           . (crud_filters_active($c) ? 'Aucun élément ne correspond à votre recherche.' : 'Aucun élément enregistré pour le moment.') . '</p>';
        if (crud_can($c, 'create') && !crud_filters_active($c)) echo '<a class="btn btn-primary" href="ajouter.php"><i class="bi bi-plus-lg"></i> Ajouter ' . e(crud_noun($c, 'indef')) . '</a>';
        echo '</div>';
    } else {
        echo '<div class="table-wrap"><table class="table table-modern align-middle"><thead><tr>';
        foreach ($c['columns'] as $col) {
            $isS = ($col['key'] === $sort);
            if ((isset($col['fmt']) ? $col['fmt'] : '') === 'product_photo') { echo '<th>' . e($col['label']) . '</th>'; continue; }   // colonne image : pas de tri
            $nd  = ($isS && $dir === 'ASC') ? 'desc' : 'asc';
            $ic  = $isS ? ($dir === 'ASC' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-chevron-expand';
            echo '<th class="text-' . e((isset($col['align']) ? $col['align'] : 'start')) . '"><a data-ajax class="sort' . ($isS ? ' active' : '') . '" href="' . e(qs(array('s' => $col['key'], 'd' => $nd, 'p' => 1))) . '">' . e($col['label']) . ' <i class="bi ' . $ic . '"></i></a></th>';
        }
        echo '<th class="text-end">Actions</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $id = $row[crud_pk($c)];
            echo '<tr>';
            foreach ($c['columns'] as $col) echo '<td class="text-' . e((isset($col['align']) ? $col['align'] : 'start')) . '">' . crud_cell($col, $row, $c) . '</td>';
            echo '<td class="text-end actions">';
            if (empty($c['no_view'])) echo '<a class="btn-icon" href="voir.php?id=' . urlencode((string)$id) . '" title="Consulter"><i class="bi bi-eye"></i></a>';
            if (!empty($c['stock_type']) && can('stock')) echo '<a class="btn-icon" href="' . e(url('stock/mouvement.php?type=' . $c['stock_type'] . '&id=' . urlencode((string)$id))) . '" title="Mouvement de stock"><i class="bi bi-arrow-left-right"></i></a>';
            if (crud_can($c, 'edit'))   echo '<a class="btn-icon" href="modifier.php?id=' . urlencode((string)$id) . '" title="Modifier"><i class="bi bi-pencil-square"></i></a>';
            if (crud_can($c, 'delete')) echo '<button type="button" class="btn-icon danger" data-bs-toggle="modal" data-bs-target="#delModal" data-id="' . e($id) . '" data-label="' . e(crud_label($c, $row)) . '" title="Supprimer"><i class="bi bi-trash"></i></button>';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<div class="card-ui-foot"><span class="text-muted small">Page ' . $page . ' / ' . $pages . '</span>' . pager($total, $page, $per) . '</div>';
    }
    echo '</div></div>';

    if (crud_can($c, 'delete')) {
        echo '<div class="modal fade" id="delModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" action="supprimer.php" id="delForm">'
           . csrf_field()
           . '<div class="modal-body text-center p-4"><div class="modal-icon"><i class="bi bi-trash3"></i></div>'
           . '<h5 class="mb-2">Supprimer ' . e(crud_noun($c, 'def')) . ' ?</h5>'
           . '<p class="mb-0 text-muted">« <strong id="delLabel"></strong> » sera définitivement supprimé' . ($c['f'] ? 'e' : '') . '. Cette action est irréversible.</p></div>'
           . '<div class="modal-footer justify-content-center border-0 pt-0 pb-4"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>'
           . '<button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Oui, supprimer</button></div></form></div></div>';
    }
    page_end();
}

/* ============================== FORMULAIRES ============================== */
/** Valide les données reçues. Retourne [données à enregistrer, valeur de la clé, erreurs par champ]. */
function crud_collect(array $c, $mode, array $in, $row) {
    $err = array(); $data = array(); $pkv = null; $pk = $c['pk'];

    if ($mode === 'add' && !$pk['auto']) {
        $raw = trim((string)((isset($in[$pk['name']]) ? $in[$pk['name']] : '')));
        if (!empty($pk['upper'])) $raw = mb_strtoupper($raw, 'UTF-8');
        if ($raw === '') {
            $err[$pk['name']] = $pk['label'] . ' est obligatoire.';
        } elseif ($pk['cast'] === 'i') {
            if (!ctype_digit($raw) || (int)$raw < 1) $err[$pk['name']] = 'Entier positif attendu.'; else $pkv = (int)$raw;
        } elseif (!preg_match('/^[A-Za-z0-9_\-]+$/', $raw)) {
            $err[$pk['name']] = 'Lettres, chiffres, tiret et souligné uniquement.';
        } elseif (mb_strlen($raw) > ((isset($pk['max']) ? $pk['max'] : 50))) {
            $err[$pk['name']] = 'Maximum ' . ((isset($pk['max']) ? $pk['max'] : 50)) . ' caractères.';
        } else { $pkv = $raw; }
        if (!isset($err[$pk['name']]) && (int)db_val('SELECT COUNT(*) FROM ' . $c['table'] . ' WHERE ' . $pk['name'] . ' = ?', array($pkv)) > 0) {
            $err[$pk['name']] = 'Cet identifiant existe déjà.';
        }
    }

    foreach ($c['fields'] as $name => $f) {
        $type = (isset($f['type']) ? $f['type'] : 'text'); $cast = (isset($f['cast']) ? $f['cast'] : 's'); $label = $f['label'];
        if (!empty($f['stock']) && $mode === 'edit') continue;      // le stock ne se modifie que par mouvement

        if ($type === 'password') {
            $raw = (string)((isset($in[$name]) ? $in[$name] : ''));
            if ($raw === '') {
                if ($mode === 'add' && !empty($f['pwreq_add'])) $err[$name] = 'Le mot de passe est obligatoire.';
                elseif ($mode === 'add') $data[$name] = '';
                continue;
            }
            if (mb_strlen($raw) < ((isset($f['minlen']) ? $f['minlen'] : 6))) { $err[$name] = 'Minimum ' . ((isset($f['minlen']) ? $f['minlen'] : 6)) . ' caractères.'; continue; }
            $data[$name] = pw_hash($raw);
            continue;
        }

        $raw = trim((string)((isset($in[$name]) ? $in[$name] : '')));
        if ($raw === '') {
            if (!empty($f['req'])) { $err[$name] = $label . ' est obligatoire.'; continue; }
            $data[$name] = !empty($f['null']) ? null : ($cast === 's' ? '' : 0);
            continue;
        }
        if (!empty($f['max']) && mb_strlen($raw) > $f['max']) { $err[$name] = 'Maximum ' . $f['max'] . ' caractères.'; continue; }
        if (!empty($f['pattern']) && !preg_match($f['pattern'], $raw)) { $err[$name] = 'Format invalide.'; continue; }
        $val = $raw;

        if ($type === 'email' && !filter_var($raw, FILTER_VALIDATE_EMAIL)) { $err[$name] = 'Adresse email invalide.'; continue; }
        if ($type === 'date') {
            $okd = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $dm) && checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1]);
            if (!$okd) { $err[$name] = 'Date invalide.'; continue; }
        }
        if ($type === 'number') {
            $n = str_replace(',', '.', $raw);
            if (!is_numeric($n)) { $err[$name] = 'Nombre invalide.'; continue; }
            if ($cast === 'i' && (float)$n != floor((float)$n)) { $err[$name] = 'Nombre entier attendu.'; continue; }
            if (isset($f['min']) && (float)$n < $f['min']) { $err[$name] = 'Valeur minimale : ' . $f['min'] . '.'; continue; }
            $val = $n;
        }
        if ($type === 'select') {
            if (isset($f['fk'])) {
                $ok = (int)db_val('SELECT COUNT(*) FROM ' . $f['fk']['table'] . ' WHERE ' . $f['fk']['id'] . ' = ?', array($cast === 'i' ? (int)$raw : $raw)) > 0;
            } else {
                $ok = isset($f['options'][$raw]) || ($row && (string)((isset($row[$name]) ? $row[$name] : '')) === $raw);   // tolère une ancienne valeur déjà en base
            }
            if (!$ok) { $err[$name] = 'Valeur non autorisée.'; continue; }
        }
        if (!empty($f['unique'])) {
            $sql = 'SELECT COUNT(*) FROM ' . $c['table'] . ' WHERE ' . $name . ' = ?'; $p = array($val);
            if ($mode === 'edit' && $row) { $sql .= ' AND ' . crud_pk($c) . ' <> ?'; $p[] = crud_pkval($c, $row[crud_pk($c)]); }
            if ((int)db_val($sql, $p) > 0) { $err[$name] = $label . ' déjà utilisé.'; continue; }
        }
        $data[$name] = ($cast === 'i') ? (int)$val : (($cast === 'd') ? (float)$val : $val);
    }

    if (!$err && !empty($c['guard_save'])) {
        $m = $c['guard_save']($data, $row, $mode);
        if ($m) $err['_global'] = $m;
    }
    return array($data, $pkv, $err);
}

/** INSERT ou UPDATE (+ ligne d'historique « Stock initial » pour un nouveau produit avec stock). */
function crud_save(array $c, $mode, array $data, $pkv, $row)
{
    $tbl = $c['table']; $pk = crud_pk($c); $pdo = db();
    if ($mode === 'add') {
        $cols = array(); $ph = array(); $vals = array();
        if (!$c['pk']['auto']) { $cols[] = "`$pk`"; $ph[] = '?'; $vals[] = $pkv; }
        foreach ($data as $k => $v) { $cols[] = "`$k`"; $ph[] = '?'; $vals[] = $v; }
        $pdo->beginTransaction();
        try {
            db_run("INSERT INTO $tbl (" . implode(',', $cols) . ') VALUES (' . implode(',', $ph) . ')', $vals);
            $id = $c['pk']['auto'] ? $pdo->lastInsertId() : $pkv;
            if (!empty($c['stock_type']) && (int)((isset($data['stock']) ? $data['stock'] : 0)) > 0) {
                stock_log($c['stock_type'], $id, stock_label_of($c, $data), 'entree', (int)$data['stock'], 0, (int)$data['stock'], 'Stock initial');
            }
            $pdo->commit();
            $fr = db_safe_one('SELECT ' . crud_select($c) . ' FROM ' . crud_from($c) . ' WHERE t.' . $pk . ' = ?', array(crud_pkval($c, $id)), null);
            $lbl = $fr ? crud_label($c, $fr) : trim(stock_label_of($c, $data)); if ($lbl === '' || $lbl === '0') $lbl = '#' . $id;
            log_activity('creation', $c['label'], $lbl);
            return $id;
        } catch (Exception $e) { db_rollback_safe($pdo); throw $e; }
    }
    $sets = array(); $vals = array();
    foreach ($data as $k => $v) { $sets[] = "`$k` = ?"; $vals[] = $v; }
    $vals[] = crud_pkval($c, $row[$pk]);
    db_run("UPDATE $tbl SET " . implode(', ', $sets) . " WHERE $pk = ?", $vals);
    log_activity('modification', $c['label'], crud_label($c, $row));
    return $row[$pk];
}

/** Affiche un champ de formulaire. */
function crud_input($name, array $f, $val, $err, array $c, $row, $edit) {
    $type = (isset($f['type']) ? $f['type'] : 'text'); $req = !empty($f['req']); $id = 'f_' . $name;
    echo '<div class="col-12 col-md-' . (int)((isset($f['col']) ? $f['col'] : 6)) . '">';
    echo '<label class="form-label" for="' . $id . '">' . e($f['label']) . ($req ? ' <span class="req">*</span>' : '') . '</label>';
    $icon = (!empty($f['icon']) && $type !== 'textarea') ? '<span class="input-group-text"><i class="bi ' . e($f['icon']) . '"></i></span>' : '';
    $inv  = $err ? ' is-invalid' : '';
    echo '<div class="input-group has-validation">' . $icon;
    $common = ' id="' . $id . '" name="' . e($name) . '"' . ($req ? ' required' : '');

    if (!empty($f['stock']) && $edit) {                                   // stock : lecture seule en modification
        echo '<input type="text" class="form-control" value="' . e($val) . '" disabled>';
    } elseif ($type === 'select') {
        $opts = isset($f['fk']) ? crud_fk_options($f['fk']) : $f['options'];
        if (is_float($val)) $val = (string)$val;
        if ($val !== '' && $val !== null && !isset($opts[$val])) {          // ancienne valeur absente de la liste : on la garde
            $found = false;
            foreach ($opts as $k => $_) if (is_numeric($k) && is_numeric($val) && (float)$k == (float)$val) { $val = $k; $found = true; break; }
            if (!$found) $opts[$val] = $val;
        }
        echo '<select class="form-select' . $inv . '"' . $common . '><option value="">' . ($req ? '— Choisir —' : '— Aucun —') . '</option>';
        foreach ($opts as $k => $lab) echo '<option value="' . e($k) . '"' . ((string)$k === (string)$val ? ' selected' : '') . '>' . e($lab) . '</option>';
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo '<textarea class="form-control' . $inv . '"' . $common . ' rows="3" placeholder="' . e((isset($f['ph']) ? $f['ph'] : '')) . '">' . e($val) . '</textarea>';
    } else {
        $attr = '';
        if (!empty($f['max'])) $attr .= ' maxlength="' . (int)$f['max'] . '"';
        if ($type === 'number') {
            $attr .= ' step="' . e((isset($f['step']) ? $f['step'] : 'any')) . '"';
            if (isset($f['min'])) $attr .= ' min="' . e($f['min']) . '"';
        }
        if ($type === 'password') $attr .= ' autocomplete="new-password" minlength="' . (int)((isset($f['minlen']) ? $f['minlen'] : 6)) . '"' . ((!empty($f['pwreq_add']) && !$edit) ? ' required' : '');
        if (!empty($f['upper'])) $attr .= ' data-upper';
        $show = ($type === 'password') ? '' : $val;
        echo '<input type="' . e($type) . '" class="form-control' . $inv . '"' . $common . $attr . ' value="' . e($show) . '" placeholder="' . e((isset($f['ph']) ? $f['ph'] : '')) . '">';
    }
    echo '<div class="invalid-feedback">' . e($err ? $err : 'Champ obligatoire ou invalide.') . '</div></div>';
    if (!empty($f['stock']) && $edit) {
        echo '<div class="form-text">Le stock se modifie par un mouvement (traçabilité).'
           . (can('stock') && $row ? ' <a href="' . e(url('stock/mouvement.php?type=' . $c['stock_type'] . '&id=' . urlencode((string)$row[crud_pk($c)]))) . '">Ajuster le stock</a>' : '') . '</div>';
    } elseif (!empty($f['hint'])) {
        echo '<div class="form-text">' . e($f['hint']) . '</div>';
    }
    echo '</div>';
}

/** Page « Ajouter » ($mode = 'add') ou « Modifier » ($mode = 'edit'). Traite aussi l'envoi du formulaire. */
function crud_form($slug,$mode) {
    $c = mod($slug);
    $edit = ($mode === 'edit');
    crud_need($c, $edit ? 'edit' : 'create');

    $row = null;
    if ($edit) {
        $row = crud_find($c, (string)((isset($_GET['id']) ? $_GET['id'] : '')));
        if (!$row) { flash('warning', ucf($c['sing']) . ' introuvable.'); redirect('index.php'); }
    }
    $vals = array();
    foreach ($c['fields'] as $name => $f) {
        $d = (isset($f['default']) ? $f['default'] : '');
        if ($d === 'today') $d = date('Y-m-d');
        $vals[$name] = $edit ? ((isset($row[$name]) ? $row[$name] : '')) : $d;
    }
    $pkval = $edit ? $row[crud_pk($c)] : '';
    if (!$edit && !$c['pk']['auto'] && $c['pk']['cast'] === 'i') {
        $pkval = 1 + (int)db_safe_val('SELECT MAX(' . crud_pk($c) . ') FROM ' . $c['table'], array(), 0);
    }

    $errors = array();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        foreach ($c['fields'] as $name => $f) {
            if (((isset($f['type']) ? $f['type'] : '')) === 'password' || (!empty($f['stock']) && $edit)) continue;
            $vals[$name] = trim((string)((isset($_POST[$name]) ? $_POST[$name] : '')));
        }
        if (!$edit && !$c['pk']['auto']) $pkval = trim((string)((isset($_POST[crud_pk($c)]) ? $_POST[crud_pk($c)] : '')));
        list($data, $pkv, $errors) = crud_collect($c, $mode, $_POST, $row);
        if (!$errors) {
            try {
                crud_save($c, $mode, $data, $pkv, $row);
                flash('success', ucf($c['sing']) . ' ' . ($edit ? 'modifié' : 'ajouté') . ($c['f'] ? 'e' : '') . ' avec succès.');
                redirect('index.php');
            } catch (Exception $ex) {
                error_log('OPTICLOUD crud_save : ' . $ex->getMessage());
                $errors['_global'] = 'Erreur technique : l’enregistrement a échoué. Vérifiez que la base est à jour (database/opticloud_complet.sql).';
            }
        }
    }

    $title = ($edit ? 'Modifier ' . crud_noun($c, 'def') : 'Ajouter ' . crud_noun($c, 'indef'));
    page_start(ucf($title), $c['slug'], array('sub' => $edit ? crud_label($c, $row) : $c['desc'],
        'actions' => '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Retour à la liste</a>'));

    if (!empty($errors['_global'])) echo '<div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i>' . e($errors['_global']) . '</div>';
    elseif ($errors) echo '<div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i>Le formulaire contient des erreurs : corrigez les champs en rouge.</div>';

    echo '<form method="post" class="needs-validation" novalidate>' . csrf_field() . '<div class="card-ui form-card"><div class="card-ui-body"><div class="row g-3">';
    $first = true;
    $fieldNames = array_keys($c['fields']);
    $firstSection = (isset($c['fields'][$fieldNames[0]]['section']) ? $c['fields'][$fieldNames[0]]['section'] : null);
    if ($firstSection) echo '<div class="col-12"><div class="form-section">' . e($firstSection) . '</div></div>';
    if (!$c['pk']['auto']) {
        $pk = $c['pk'];
        $f = array('label' => $pk['label'], 'req' => true, 'max' => (isset($pk['max']) ? $pk['max'] : null), 'icon' => (isset($pk['icon']) ? $pk['icon'] : 'bi-hash'), 'col' => 4,
              'ph' => (isset($pk['ph']) ? $pk['ph'] : ''), 'hint' => (isset($pk['hint']) ? $pk['hint'] : ''), 'upper' => !empty($pk['upper']), 'type' => $pk['cast'] === 'i' ? 'number' : 'text',
              'step' => '1', 'min' => 1);
        if ($edit) {
            echo '<div class="col-12 col-md-4"><label class="form-label">' . e($pk['label']) . '</label><div class="input-group"><span class="input-group-text"><i class="bi bi-hash"></i></span><input class="form-control" value="' . e($pkval) . '" disabled></div><div class="form-text">L’identifiant ne peut pas être modifié.</div></div>';
        } else {
            crud_input($pk['name'], $f, $pkval, (isset($errors[$pk['name']]) ? $errors[$pk['name']] : null), $c, $row, false);
        }
    }
    foreach ($c['fields'] as $name => $f) {
        if (!empty($f['section']) && !($first && $firstSection)) echo '<div class="col-12"><div class="form-section">' . e($f['section']) . '</div></div>';
        $first = false;
        crud_input($name, $f, (isset($vals[$name]) ? $vals[$name] : ''), (isset($errors[$name]) ? $errors[$name] : null), $c, $row, $edit);
    }
    echo '</div></div><div class="card-ui-foot"><a class="btn btn-light" href="index.php">Annuler</a>'
       . '<button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> ' . ($edit ? 'Enregistrer les modifications' : 'Enregistrer') . '</button></div></div></form>';
    page_end();
}

/* ============================== CONSULTATION ============================== */
/** Libellé d'une option (compare aussi numériquement : 1.6 retrouve « 1.60 »). */
function crud_opt_label(array $opts, $v) {
    if (!is_float($v) && isset($opts[$v])) return (string)$opts[$v];
    foreach ($opts as $k => $lab) if (is_numeric($k) && is_numeric($v) && (float)$k == (float)$v) return (string)$lab;
    return (string)$v;
}

function crud_show(array $c,$name, array $f, array $row) {
    $dash = '<span class="text-muted">—</span>';
    if (!empty($f['show'])) {
        if ($f['show'] === 'money') return '<strong>' . e(money((isset($row[$name]) ? $row[$name] : 0))) . '</strong>';
        $v = (isset($row[$f['show']]) ? $row[$f['show']] : null);
        return ($v !== null && $v !== '') ? e($v) : $dash;
    }
    $v = (isset($row[$name]) ? $row[$name] : null);
    if ($v === null || $v === '') return $dash;
    $type = (isset($f['type']) ? $f['type'] : 'text');
    if ($type === 'select' && isset($f['options'])) return e(crud_opt_label($f['options'], $v));
    if ($type === 'date') return e(fdate($v));
    if ($type === 'textarea') return nl2br(e($v));
    if ($type === 'email') return '<a href="mailto:' . e($v) . '">' . e($v) . '</a>';
    return e($v);
}

function crud_view($slug) {
    $c = mod($slug);
    crud_need($c, 'view');
    if (!empty($c['no_view'])) abort(404, 'Page introuvable.');
    $row = crud_find($c, (string)((isset($_GET['id']) ? $_GET['id'] : '')));
    if (!$row) { flash('warning', ucf($c['sing']) . ' introuvable.'); redirect('index.php'); }
    $id = $row[crud_pk($c)];

    $act = '<a class="btn btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Liste</a>';
    if (crud_can($c, 'edit'))   $act .= '<a class="btn btn-outline-primary" href="modifier.php?id=' . urlencode((string)$id) . '"><i class="bi bi-pencil-square"></i> Modifier</a>';
    if (crud_can($c, 'delete')) $act .= '<a class="btn btn-outline-danger" href="supprimer.php?id=' . urlencode((string)$id) . '"><i class="bi bi-trash"></i> Supprimer</a>';
    page_start(crud_label($c, $row), $slug, array('sub' => ucf($c['sing']) . ' · ' . $c['pk']['label'] . ' ' . $id, 'actions' => $act));

    if (in_array((isset($c['table']) ? $c['table'] : ''), array('monture', 'verre', 'lentille'))) {
        $kinds = array('monture' => 'Collection montures', 'verre' => 'Optique de précision', 'lentille' => 'Lentilles de contact');
        echo '<div class="detail-product-visual">' . crud_product_photo($c, $row, 'detail-product-photo') . '<div><span class="eyebrow">' . e($kinds[$c['table']]) . '</span><strong>' . e(crud_label($c, $row)) . '</strong><span class="small text-muted">Fiche produit · ' . e(APP_NAME) . '</span></div></div>';
    }
    $hasStock = !empty($c['stock_type']);
    echo '<div class="row g-3"><div class="col-12 ' . ($hasStock ? 'col-xl-8' : '') . '"><div class="card-ui"><div class="card-ui-head"><strong>Informations</strong></div><div class="card-ui-body"><dl class="detail">';
    echo '<div><dt>' . e($c['pk']['label']) . '</dt><dd><code class="code-chip">' . e($id) . '</code></dd></div>';
    foreach ($c['fields'] as $name => $f) {
        if (((isset($f['type']) ? $f['type'] : '')) === 'password' || !empty($f['stock'])) continue;
        $wide = (((isset($f['type']) ? $f['type'] : '')) === 'textarea') ? ' class="wide"' : '';
        echo '<div' . $wide . '><dt>' . e($f['label']) . '</dt><dd>' . crud_show($c, $name, $f, $row) . '</dd></div>';
    }
    echo '</dl></div></div></div>';

    if ($hasStock) {
        $s = (int)$row['stock']; $st = stock_state($s, $c['stock_type']);
        $pillCls = array('rupture' => 'rose', 'faible' => 'amber', 'ok' => 'green');
        echo '<div class="col-12 col-xl-4"><div class="card-ui"><div class="card-ui-body text-center">'
           . '<div class="text-muted small text-uppercase fw-semibold">Stock disponible</div>'
           . '<div class="big-number stock-' . $st . '">' . $s . '</div>'
           . '<span class="pill pill-' . $pillCls[$st] . '">' . e(stock_state_label($st)) . '</span>';
        if (can('stock')) echo '<div class="d-grid gap-2 mt-4"><a class="btn btn-primary" href="' . e(url('stock/mouvement.php?type=' . $c['stock_type'] . '&id=' . urlencode((string)$id) . '&mv=entree')) . '"><i class="bi bi-box-arrow-in-down"></i> Entrée de stock</a>'
                                . '<a class="btn btn-outline-primary' . ($s < 1 ? ' disabled' : '') . '" href="' . e(url('stock/mouvement.php?type=' . $c['stock_type'] . '&id=' . urlencode((string)$id) . '&mv=sortie')) . '"><i class="bi bi-box-arrow-up"></i> Sortie de stock</a></div>';
        echo '</div></div></div>';

        $mv = db_safe_all('SELECT * FROM mouvement_stock WHERE produit_type = ? AND produit_id = ? ORDER BY id DESC LIMIT 8', array($c['stock_type'], (string)$id), array());
        echo '<div class="col-12"><div class="card-ui"><div class="card-ui-head"><strong>Derniers mouvements</strong><a class="small" href="' . e(url('stock/index.php?q=' . urlencode(crud_label($c, $row)))) . '">Voir tout l’historique</a></div>';
        if (!$mv) echo '<div class="empty py-4"><p class="text-muted mb-0">Aucun mouvement enregistré pour ce produit.</p></div>';
        else {
            echo '<div class="table-wrap"><table class="table table-modern align-middle"><thead><tr><th>Date</th><th>Mouvement</th><th class="text-center">Quantité</th><th class="text-center">Stock</th><th>Motif</th><th>Utilisateur</th></tr></thead><tbody>';
            foreach ($mv as $m) echo stock_row_html($m, false);
            echo '</tbody></table></div>';
        }
        echo '</div></div>';
    }
    if ($slug === 'clients') crud_view_client($row);
    echo '</div>';
    page_end();
}

/** Ligne d'historique (utilisée par la fiche produit et la page stock). */
function stock_row_html(array $m,$withProduct) {
    $in = $m['type_mouvement'] === 'entree';
    $h = '<tr><td class="text-nowrap">' . e(fdate($m['date_mouvement'], true)) . '</td>';
    if ($withProduct) $h .= '<td><strong>' . e($m['produit_label']) . '</strong><div class="small text-muted">' . e(ucf($m['produit_type'])) . ' · ' . e($m['produit_id']) . '</div></td>';
    $h .= '<td><span class="pill pill-' . ($in ? 'green' : 'rose') . '"><i class="bi ' . ($in ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up') . '"></i> ' . ($in ? 'Entrée' : 'Sortie') . '</span></td>'
        . '<td class="text-center fw-semibold">' . ($in ? '+' : '−') . (int)$m['quantite'] . '</td>'
        . '<td class="text-center text-muted">' . (int)$m['stock_avant'] . ' → <strong class="text-body">' . (int)$m['stock_apres'] . '</strong></td>'
        . '<td>' . e($m['motif'] ? $m['motif'] : '—') . '</td><td>' . e($m['utilisateur_nom'] ? $m['utilisateur_nom'] : '—') . '</td></tr>';
    return $h;
}

/* ============================== SUPPRESSION ============================== */
/** Message bloquant si l'élément est encore utilisé ailleurs (protection côté application, en plus des clés étrangères). */
function crud_deps(array $c, array $row) {
    $id = crud_pkval($c, $row[crud_pk($c)]); $parts = array();
    foreach ((isset($c['deps']) ? $c['deps'] : array()) as $dep) {
        list($t, $col, $lab) = $dep;
        $n = (int)db_safe_val("SELECT COUNT(*) FROM $t WHERE $col = ?", array($id), 0);
        if ($n > 0) $parts[] = "$n $lab";
    }
    return $parts ? 'Suppression impossible : ' . crud_noun($c, 'def') . ' est utilisé' . ($c['f'] ? 'e' : '') . ' par ' . implode(', ', $parts) . '. Modifiez ou supprimez d’abord ces éléments.' : null;
}

/** GET : page de confirmation (sans JavaScript) · POST : suppression effective (jeton CSRF obligatoire). */
function crud_delete($slug) {
    $c = mod($slug);
    crud_need($c, 'delete');
    $isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
    $id  = (string)((isset($_GET['id']) ? $_GET['id'] : ''));
    $row = crud_find($c, $id);
    if (!$row) { flash('warning', ucf($c['sing']) . ' introuvable ou déjà supprimé' . ($c['f'] ? 'e' : '') . '.'); redirect('index.php'); }

    $block = !empty($c['guard_delete']) ? $c['guard_delete']($row) : null;
    $block = $block ? $block : crud_deps($c, $row);

    if ($isPost) {
        csrf_check();
        if ($block) { flash('danger', $block); redirect('index.php'); }
        try {
            db_exec('DELETE FROM ' . $c['table'] . ' WHERE ' . crud_pk($c) . ' = ?', array(crud_pkval($c, $id)));
            log_activity('suppression', $c['label'], crud_label($c, $row));
            flash('success', ucf($c['sing']) . ' « ' . crud_label($c, $row) . ' » supprimé' . ($c['f'] ? 'e' : '') . '.');
        } catch (Exception $e) {
            error_log('OPTICLOUD delete : ' . $e->getMessage());
            flash('danger', 'Suppression impossible : cet élément est encore lié à d’autres données.');
        }
        redirect('index.php');
    }

    page_start('Supprimer ' . crud_noun($c, 'def'), $slug, array('sub' => crud_label($c, $row)));
    echo '<div class="card-ui confirm-card"><div class="card-ui-body text-center p-4 p-md-5"><div class="modal-icon"><i class="bi bi-trash3"></i></div>'
       . '<h4>Supprimer « ' . e(crud_label($c, $row)) . ' » ?</h4>';
    if ($block) {
        echo '<div class="alert alert-warning text-start mt-3">' . e($block) . '</div><a class="btn btn-primary" href="index.php">Retour à la liste</a>';
    } else {
        echo '<p class="text-muted">Cette action est définitive.</p>'
           . '<form method="post" action="supprimer.php?id=' . urlencode($id) . '" class="d-flex gap-2 justify-content-center">' . csrf_field()
           . '<a class="btn btn-light" href="index.php">Annuler</a><button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Oui, supprimer</button></form>';
    }
    echo '</div></div>';
    page_end();
}

/* ============================ EXPORT PDF / CSV ============================ */
/** PDF de la liste (respecte la recherche et les filtres actifs). */
function crud_print($slug) {
    $c = mod($slug);
    crud_need($c, 'print');
    if (!empty($c['no_print'])) abort(404, 'Page introuvable.');
    list($where, $params) = crud_where($c);
    list(, , $order) = crud_order($c);
    $rows = db_all('SELECT ' . crud_select($c) . ' FROM ' . crud_from($c) . " $where ORDER BY $order", $params);

    require_once ROOT_DIR . '/includes/pdf.php';
    $cols   = crud_pdf_columns($c);
    $orient = count($cols) > 5 ? 'L' : 'P';
    $avail  = ($orient === 'L' ? 297 : 210) - 20;
    $sum    = array_sum(array_column($cols, 'w'));
    $widths = array();
    foreach ($cols as $x) $widths[] = $x['w'] * $avail / $sum;

    $pdf = new OptiPDF($orient, 'mm', 'A4');
    $pdf->title_text = 'Liste des ' . mb_strtolower($c['label'], 'UTF-8');
    $pdf->sub_text   = 'Édité le ' . date('d/m/Y à H:i') . ' par ' . auth_field('nom');
    $pdf->cols = $cols; $pdf->widths = $widths;
    $pdf->AliasNbPages();
    $pdf->SetMargins(10, 28, 10);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $fill = false; $qty = 0; $val = 0.0;
    foreach ($rows as $r) {
        $pdf->SetFillColor(243, 247, 252);
        foreach ($cols as $i => $col) {
            $alm = array('end' => 'R', 'center' => 'C'); $ak = (isset($col['align']) ? $col['align'] : ''); $al = (isset($alm[$ak]) ? $alm[$ak] : 'L');
            $pdf->Cell($widths[$i], 7, $pdf->fit(crud_plain($col, $r), $widths[$i]), 'B', 0, $al, $fill);
        }
        $pdf->Ln();
        $fill = !$fill;
        if (isset($r['stock'], $r['prix'])) { $qty += (int)$r['stock']; $val += (float)$r['prix'] * (int)$r['stock']; }
    }
    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetTextColor(12, 32, 56);
    $pdf->Cell(0, 6, $pdf->t('Total : ' . count($rows) . ' ' . mb_strtolower($c['label'], 'UTF-8')
        . (!empty($c['stock_type']) ? ' · Quantité en stock : ' . $qty . ' · Valeur du stock : ' . number_format($val, 2, ',', ' ') . ' ' . CURRENCY : '')), 0, 1, 'L');
    $pdf->Output('I', 'liste_' . $slug . '_' . date('Ymd') . '.pdf');
    exit;
}

/** CSV de la liste (séparateur « ; » et BOM UTF-8 : s'ouvre directement dans Excel). */
function crud_export($slug) {
    $c = mod($slug);
    crud_need($c, 'export');
    if (!empty($c['no_export'])) abort(404, 'Page introuvable.');
    list($where, $params) = crud_where($c);
    list(, , $order) = crud_order($c);
    $rows = db_all('SELECT ' . crud_select($c) . ' FROM ' . crud_from($c) . " $where ORDER BY $order", $params);
    $cols = crud_pdf_columns($c);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $slug . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_column($cols, 'label'), ';');
    foreach ($rows as $r) {
        $line = array();
        foreach ($cols as $col) {
            $v = crud_plain($col, $r);
            if ($v !== '' && !is_numeric(str_replace(array(',', ' '), array('.', ''), $v)) && strpos('=+-@', $v[0]) !== false) $v = "'" . $v;   // anti injection de formules Excel
            $line[] = $v;
        }
        fputcsv($out, $line, ';');
    }
    fclose($out);
    exit;
}


/** Colonnes imprimables (largeur > 0) pour les exports PDF / CSV. */
function crud_pdf_columns(array $c) {
    $out = array();
    foreach ($c['columns'] as $x) { if ((isset($x['w']) ? $x['w'] : 0) > 0) $out[] = $x; }
    return $out;
}
