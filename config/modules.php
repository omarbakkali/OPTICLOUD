<?php
/**
 * config/modules.php — Description de chaque module (table, champs, colonnes, filtres, règles).
 * Les pages de chaque dossier (montures/, verres/, …) sont de simples « contrôleurs » de 2 lignes
 * qui appellent le moteur includes/crud.php avec le nom du module défini ici.
 *
 * Clés d'un champ : label, type (text|email|number|date|select|textarea|password), req, max, icon, col (largeur 1-12),
 * cast (s|i|d), null (NULL si vide), options, fk, step, min, ph, hint, section, upper, default, unique, stock, show.
 */
function modules() {
    static $M = null;
    if ($M !== null) return $M;

    $GENRES  = array('homme' => 'Homme', 'femme' => 'Femme', 'enfant' => 'Enfant', 'mixte' => 'Mixte');
    $MATMONT = array('Acétate' => 'Acétate', 'Métal' => 'Métal', 'Titane' => 'Titane', 'Plastique' => 'Plastique', 'TR90' => 'TR90');
    $LTYPES  = array('journalière' => 'Journalière', 'hebdomadaire' => 'Hebdomadaire', 'mensuelle' => 'Mensuelle', 'annuelle' => 'Annuelle');
    $LCORR   = array('sphérique' => 'Sphérique', 'torique' => 'Torique', 'multifocale' => 'Multifocale');
    $LMAT    = array('Silicone-hydrogel' => 'Silicone-hydrogel', 'Hydrogel' => 'Hydrogel', 'PMMA' => 'PMMA', 'Rigide' => 'Rigide perméable aux gaz');
    $VTYPES  = array('Simple' => 'Simple', 'Progressif' => 'Progressif', 'Bifocal' => 'Bifocal');
    $INDICES = array('1.50' => '1.50', '1.60' => '1.60', '1.67' => '1.67', '1.74' => '1.74');
    $STATUTS = array('actif' => 'Actif', 'inactif' => 'Inactif', 'suspendu' => 'Suspendu');

    $FK_MARQUE = array('table' => 'marque',      'id' => 'idmarque',      'label' => 'nom');
    $FK_FOURN  = array('table' => 'fournisseur', 'id' => 'idfournisseur', 'label' => 'nom');
    $FK_CAT    = array('table' => 'categorie',   'id' => 'idcategorie',   'label' => 'nomcategorie');
    $FK_CLIENT = array('table' => 'client',      'id' => 'idclient',      'label' => 'nom');
    $HEURES = array(); for ($h = 9; $h <= 19; $h++) { $HEURES[sprintf('%02d:00', $h)] = sprintf('%02d:00', $h); $HEURES[sprintf('%02d:30', $h)] = sprintf('%02d:30', $h); }
    $RDV_STATUTS = array('planifie' => 'Planifié', 'confirme' => 'Confirmé', 'termine' => 'Terminé', 'annule' => 'Annulé');
    $RDV_MOTIFS  = array('Examen de vue' => 'Examen de vue', 'Essayage' => 'Essayage', 'Retrait de commande' => 'Retrait de commande', 'Réglage / réparation' => 'Réglage / réparation', 'Lentilles de contact' => 'Lentilles de contact', 'Autre' => 'Autre');
    $B_RDV = array('planifie' => 'sky', 'confirme' => 'blue', 'termine' => 'green', 'annule' => 'rose');

    $B_GENRE  = array('homme' => 'blue', 'femme' => 'rose', 'enfant' => 'green', 'mixte' => 'grey');
    $B_LTYPE  = array('journalière' => 'green', 'journaliere' => 'green', 'hebdomadaire' => 'sky', 'mensuelle' => 'blue', 'annuelle' => 'amber');
    $B_STATUT = array('actif' => 'green', 'inactif' => 'rose', 'suspendu' => 'amber');
    $B_VTYPE  = array('simple' => 'sky', 'progressif' => 'blue', 'bifocal' => 'amber');

    $M = array(

    /* =============================== PRODUITS =============================== */
    'montures' => array(
        'group' => 'Produits', 'label' => 'Montures', 'sing' => 'monture', 'f' => true, 'v' => false, 'icon' => 'bi-eyeglasses',
        'desc'  => 'Stock de montures : modèles, matériaux, couleurs et prix.',
        'table' => 'monture', 'stock_type' => 'monture',
        'pk'    => array('name' => 'idmonture', 'cast' => 'i', 'auto' => true, 'label' => 'ID'),
        'title' => array('reference', 'modele'),
        'from'  => 'monture t LEFT JOIN marque ma ON ma.idmarque = t.idmarque LEFT JOIN fournisseur f ON f.idfournisseur = t.idfournisseur LEFT JOIN categorie c ON c.idcategorie = t.idcategorie',
        'select' => 't.*, ma.nom AS marque_nom, f.nom AS fournisseur_nom, c.nomcategorie',
        'search' => array('t.reference', 't.modele', 't.couleur', 't.materiau', 'ma.nom', 'f.nom', 'c.nomcategorie'),
        'filters' => array(
            array('key' => 'genre',     'label' => 'Tous les genres',      'sql' => 't.genre',         'options' => $GENRES),
            array('key' => 'marque',    'label' => 'Toutes les marques',   'sql' => 't.idmarque',      'fk' => $FK_MARQUE),
            array('key' => 'categorie', 'label' => 'Toutes les catégories', 'sql' => 't.idcategorie',  'fk' => $FK_CAT),
        ),
        'sort' => 'idmonture',
        'columns' => array(
            array('key' => 'idmonture', 'label' => 'ID', 'fmt' => 'code', 'w' => 10),
            array('key' => 'idmonture', 'label' => 'Visuel', 'fmt' => 'product_photo', 'w' => 0),
            array('key' => 'reference', 'label' => 'Référence', 'w' => 24, 'bold' => true),
            array('key' => 'modele', 'label' => 'Modèle', 'w' => 32),
            array('key' => 'genre', 'label' => 'Genre', 'fmt' => 'badge', 'badge' => $B_GENRE, 'w' => 16),
            array('key' => 'couleur', 'label' => 'Couleur', 'w' => 20),
            array('key' => 'materiau', 'label' => 'Matériau', 'w' => 20),
            array('key' => 'prix', 'label' => 'Prix', 'fmt' => 'money', 'align' => 'end', 'w' => 24),
            array('key' => 'stock', 'label' => 'Stock', 'fmt' => 'stock', 'align' => 'center', 'w' => 14),
            array('key' => 'marque_nom', 'label' => 'Marque', 'sql' => 'ma.nom', 'w' => 24),
            array('key' => 'fournisseur_nom', 'label' => 'Fournisseur', 'sql' => 'f.nom', 'w' => 28),
            array('key' => 'nomcategorie', 'label' => 'Catégorie', 'sql' => 'c.nomcategorie', 'w' => 26),
        ),
        'fields' => array(
            'reference' => array('label' => 'Référence', 'req' => true, 'max' => 50, 'icon' => 'bi-upc-scan', 'col' => 4, 'ph' => 'Ex : RB021', 'section' => 'Identification'),
            'modele'    => array('label' => 'Modèle', 'max' => 150, 'icon' => 'bi-eyeglasses', 'col' => 8, 'ph' => 'Ex : Aviator Classic'),
            'genre'     => array('label' => 'Genre', 'type' => 'select', 'options' => $GENRES, 'null' => true, 'col' => 4, 'section' => 'Caractéristiques'),
            'couleur'   => array('label' => 'Couleur', 'max' => 50, 'icon' => 'bi-palette', 'col' => 4, 'ph' => 'Ex : Noir, Doré…'),
            'materiau'  => array('label' => 'Matériau', 'type' => 'select', 'options' => $MATMONT, 'col' => 4),
            'prix'      => array('label' => 'Prix de vente (' . CURRENCY . ')', 'type' => 'number', 'cast' => 'd', 'req' => true, 'min' => 0, 'step' => '0.01', 'icon' => 'bi-cash-coin', 'col' => 4, 'section' => 'Tarification & stock', 'show' => 'money'),
            'stock'     => array('label' => 'Stock', 'type' => 'number', 'cast' => 'i', 'min' => 0, 'step' => '1', 'default' => 0, 'icon' => 'bi-boxes', 'col' => 4, 'stock' => true),
            'idmarque'      => array('label' => 'Marque', 'type' => 'select', 'fk' => $FK_MARQUE, 'null' => true, 'col' => 4, 'section' => 'Rattachements', 'show' => 'marque_nom'),
            'idfournisseur' => array('label' => 'Fournisseur', 'type' => 'select', 'fk' => $FK_FOURN, 'cast' => 'i', 'null' => true, 'col' => 4, 'show' => 'fournisseur_nom'),
            'idcategorie'   => array('label' => 'Catégorie', 'type' => 'select', 'fk' => $FK_CAT, 'null' => true, 'col' => 4, 'show' => 'nomcategorie'),
            'description'   => array('label' => 'Description', 'type' => 'textarea', 'col' => 12, 'ph' => 'Description de la monture…'),
        ),
    ),

    'lentilles' => array(
        'group' => 'Produits', 'label' => 'Lentilles', 'sing' => 'lentille', 'f' => true, 'v' => false, 'icon' => 'bi-bullseye',
        'desc'  => 'Lentilles de contact : type, correction, matériau, puissance et stock.',
        'table' => 'lentille', 'stock_type' => 'lentille',
        'pk'    => array('name' => 'idlentille', 'cast' => 's', 'auto' => false, 'label' => 'ID Lentille', 'max' => 10, 'ph' => 'Ex : LT006', 'icon' => 'bi-hash'),
        'title' => array('nom'),
        'from'  => 'lentille t LEFT JOIN marque ma ON ma.idmarque = t.idmarque LEFT JOIN fournisseur f ON f.idfournisseur = t.idfournisseur',
        'select' => 't.*, ma.nom AS marque_nom, f.nom AS fournisseur_nom',
        'search' => array('t.idlentille', 't.nom', 't.type', 't.correction', 't.materiau', 't.couleur', 'ma.nom', 'f.nom'),
        'filters' => array(
            array('key' => 'type',   'label' => 'Tous les types',      'sql' => 't.type',     'options' => $LTYPES),
            array('key' => 'marque', 'label' => 'Toutes les marques',  'sql' => 't.idmarque', 'fk' => $FK_MARQUE),
        ),
        'sort' => 'idlentille',
        'columns' => array(
            array('key' => 'idlentille', 'label' => 'ID', 'fmt' => 'code', 'w' => 16),
            array('key' => 'idlentille', 'label' => 'Visuel', 'fmt' => 'product_photo', 'w' => 0),
            array('key' => 'nom', 'label' => 'Nom', 'w' => 38, 'bold' => true),
            array('key' => 'type', 'label' => 'Type', 'fmt' => 'badge', 'badge' => $B_LTYPE, 'w' => 24),
            array('key' => 'correction', 'label' => 'Correction', 'w' => 24),
            array('key' => 'materiau', 'label' => 'Matériau', 'w' => 30),
            array('key' => 'couleur', 'label' => 'Couleur', 'w' => 20),
            array('key' => 'prix', 'label' => 'Prix', 'fmt' => 'money', 'align' => 'end', 'w' => 24),
            array('key' => 'stock', 'label' => 'Stock', 'fmt' => 'stock', 'align' => 'center', 'w' => 14),
            array('key' => 'marque_nom', 'label' => 'Marque', 'sql' => 'ma.nom', 'w' => 24),
            array('key' => 'fournisseur_nom', 'label' => 'Fournisseur', 'sql' => 'f.nom', 'w' => 28),
        ),
        'fields' => array(
            'nom'        => array('label' => 'Nom', 'req' => true, 'max' => 150, 'icon' => 'bi-tag', 'col' => 8, 'ph' => 'Ex : Acuvue Moist'),
            'type'       => array('label' => 'Type', 'type' => 'select', 'options' => $LTYPES, 'null' => true, 'col' => 4, 'section' => 'Caractéristiques'),
            'correction' => array('label' => 'Correction', 'type' => 'select', 'options' => $LCORR, 'null' => true, 'col' => 4),
            'materiau'   => array('label' => 'Matériau', 'type' => 'select', 'options' => $LMAT, 'col' => 4),
            'couleur'    => array('label' => 'Couleur', 'max' => 50, 'icon' => 'bi-palette', 'col' => 4, 'ph' => 'Ex : transparent, bleu'),
            'diametre'       => array('label' => 'Diamètre (mm)', 'type' => 'number', 'cast' => 'd', 'null' => true, 'min' => 0, 'step' => '0.1', 'col' => 3, 'ph' => '14.0'),
            'rayon_courbure' => array('label' => 'Rayon de courbure (mm)', 'type' => 'number', 'cast' => 'd', 'null' => true, 'min' => 0, 'step' => '0.01', 'col' => 3, 'ph' => '8.40'),
            'puissance_min'  => array('label' => 'Puissance min', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.01', 'col' => 3, 'ph' => '-6.00'),
            'puissance_max'  => array('label' => 'Puissance max', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.01', 'col' => 3, 'ph' => '4.00'),
            'prix'  => array('label' => 'Prix (' . CURRENCY . ')', 'type' => 'number', 'cast' => 'd', 'req' => true, 'min' => 0, 'step' => '0.01', 'icon' => 'bi-cash-coin', 'col' => 4, 'section' => 'Tarification & stock', 'show' => 'money'),
            'stock' => array('label' => 'Stock', 'type' => 'number', 'cast' => 'i', 'min' => 0, 'step' => '1', 'default' => 0, 'icon' => 'bi-boxes', 'col' => 4, 'stock' => true),
            'idmarque'      => array('label' => 'Marque', 'type' => 'select', 'fk' => $FK_MARQUE, 'null' => true, 'col' => 6, 'section' => 'Rattachements', 'show' => 'marque_nom'),
            'idfournisseur' => array('label' => 'Fournisseur', 'type' => 'select', 'fk' => $FK_FOURN, 'cast' => 'i', 'null' => true, 'col' => 6, 'show' => 'fournisseur_nom'),
            'description'   => array('label' => 'Description', 'type' => 'textarea', 'col' => 12, 'ph' => 'Description de la lentille…'),
        ),
    ),

    'verres' => array(
        'group' => 'Produits', 'label' => 'Verres', 'sing' => 'verre', 'f' => false, 'v' => false, 'icon' => 'bi-circle-half',
        'desc'  => 'Verres optiques : type, indice, traitement, prix et stock.',
        'table' => 'verre', 'stock_type' => 'verre',
        'pk'    => array('name' => 'idverre', 'cast' => 's', 'auto' => false, 'label' => 'ID Verre', 'max' => 10, 'ph' => 'Ex : ZE20', 'icon' => 'bi-hash'),
        'title' => array('nom'),
        'from'  => 'verre t LEFT JOIN marque ma ON ma.idmarque = t.idmarque',
        'select' => 't.*, ma.nom AS marque_nom',
        'search' => array('t.idverre', 't.nom', 't.type', 't.traitement', 'ma.nom'),
        'filters' => array(
            array('key' => 'type',   'label' => 'Tous les types',     'sql' => 't.type',     'options' => $VTYPES),
            array('key' => 'marque', 'label' => 'Toutes les marques', 'sql' => 't.idmarque', 'fk' => $FK_MARQUE),
        ),
        'sort' => 'idverre',
        'columns' => array(
            array('key' => 'idverre', 'label' => 'ID', 'fmt' => 'code', 'w' => 16),
            array('key' => 'idverre', 'label' => 'Visuel', 'fmt' => 'product_photo', 'w' => 0),
            array('key' => 'nom', 'label' => 'Nom', 'w' => 50, 'bold' => true),
            array('key' => 'type', 'label' => 'Type', 'fmt' => 'badge', 'badge' => $B_VTYPE, 'w' => 24),
            array('key' => 'indice', 'label' => 'Indice', 'align' => 'center', 'w' => 16),
            array('key' => 'traitement', 'label' => 'Traitement', 'w' => 42),
            array('key' => 'prix', 'label' => 'Prix', 'fmt' => 'money', 'align' => 'end', 'w' => 26),
            array('key' => 'stock', 'label' => 'Stock', 'fmt' => 'stock', 'align' => 'center', 'w' => 16),
            array('key' => 'marque_nom', 'label' => 'Marque', 'sql' => 'ma.nom', 'w' => 28),
        ),
        'fields' => array(
            'nom'        => array('label' => 'Nom', 'req' => true, 'max' => 150, 'icon' => 'bi-tag', 'col' => 8, 'ph' => 'Ex : Zeiss Individual 2'),
            'type'       => array('label' => 'Type', 'type' => 'select', 'options' => $VTYPES, 'req' => true, 'col' => 4, 'section' => 'Caractéristiques'),
            'indice'     => array('label' => 'Indice de réfraction', 'type' => 'select', 'options' => $INDICES, 'cast' => 'd', 'null' => true, 'col' => 4),
            'traitement' => array('label' => 'Traitement', 'max' => 150, 'icon' => 'bi-shield-check', 'col' => 8, 'ph' => 'Ex : Antireflet, Photochromique'),
            'prix'  => array('label' => 'Prix (' . CURRENCY . ')', 'type' => 'number', 'cast' => 'd', 'req' => true, 'min' => 0, 'step' => '0.01', 'icon' => 'bi-cash-coin', 'col' => 4, 'section' => 'Tarification & stock', 'show' => 'money'),
            'stock' => array('label' => 'Stock', 'type' => 'number', 'cast' => 'i', 'min' => 0, 'step' => '1', 'default' => 0, 'icon' => 'bi-boxes', 'col' => 4, 'stock' => true),
            'idmarque'    => array('label' => 'Marque', 'type' => 'select', 'fk' => $FK_MARQUE, 'null' => true, 'col' => 4, 'section' => 'Rattachement', 'show' => 'marque_nom'),
            'description' => array('label' => 'Description', 'type' => 'textarea', 'col' => 12, 'ph' => 'Description du verre…'),
        ),
    ),

    /* ============================== RÉFÉRENTIELS ============================= */
    'fournisseurs' => array(
        'group' => 'Référentiels', 'label' => 'Fournisseurs', 'sing' => 'fournisseur', 'f' => false, 'v' => false, 'icon' => 'bi-truck',
        'desc'  => 'Fournisseurs : responsables, coordonnées et villes.',
        'table' => 'fournisseur',
        'pk'    => array('name' => 'idfournisseur', 'cast' => 'i', 'auto' => true, 'label' => 'ID'),
        'title' => array('nom'),
        'select' => 't.*, (SELECT COUNT(*) FROM monture x WHERE x.idfournisseur = t.idfournisseur) + (SELECT COUNT(*) FROM lentille y WHERE y.idfournisseur = t.idfournisseur) AS nb_articles',
        'search' => array('t.nom', 't.responsable', 't.ville', 't.telephone', 't.email', 't.adresse'),
        'filters' => array(),
        'sort' => 'idfournisseur',
        'deps' => array(array('monture', 'idfournisseur', 'monture(s)'), array('lentille', 'idfournisseur', 'lentille(s)')),
        'columns' => array(
            array('key' => 'idfournisseur', 'label' => 'ID', 'fmt' => 'code', 'w' => 10),
            array('key' => 'nom', 'label' => 'Nom', 'w' => 42, 'bold' => true),
            array('key' => 'responsable', 'label' => 'Responsable', 'w' => 36),
            array('key' => 'adresse', 'label' => 'Adresse', 'fmt' => 'muted', 'w' => 50),
            array('key' => 'ville', 'label' => 'Ville', 'w' => 26),
            array('key' => 'telephone', 'label' => 'Téléphone', 'w' => 30),
            array('key' => 'email', 'label' => 'Email', 'fmt' => 'mail', 'w' => 52),
            array('key' => 'nb_articles', 'label' => 'Articles', 'fmt' => 'count', 'align' => 'center', 'sql' => 'nb_articles', 'w' => 0),
        ),
        'fields' => array(
            'nom'         => array('label' => 'Nom', 'req' => true, 'max' => 150, 'icon' => 'bi-building', 'col' => 6, 'ph' => 'Nom du fournisseur'),
            'responsable' => array('label' => 'Responsable', 'req' => true, 'max' => 100, 'icon' => 'bi-person', 'col' => 6, 'ph' => 'Nom du responsable'),
            'adresse'     => array('label' => 'Adresse', 'max' => 255, 'icon' => 'bi-geo-alt', 'col' => 8, 'ph' => 'Adresse complète'),
            'ville'       => array('label' => 'Ville', 'max' => 100, 'icon' => 'bi-pin-map', 'col' => 4),
            'telephone'   => array('label' => 'Téléphone', 'max' => 30, 'icon' => 'bi-telephone', 'col' => 6, 'ph' => '0522 00 00 00'),
            'email'       => array('label' => 'Email', 'type' => 'email', 'max' => 150, 'icon' => 'bi-envelope', 'col' => 6, 'ph' => 'contact@exemple.ma'),
        ),
    ),

    'marques' => array(
        'group' => 'Référentiels', 'label' => 'Marques', 'sing' => 'marque', 'f' => true, 'v' => false, 'icon' => 'bi-award',
        'desc'  => 'Marques : Ray-Ban, Essilor, Zeiss, Hoya…',
        'table' => 'marque',
        'pk'    => array('name' => 'idmarque', 'cast' => 's', 'auto' => false, 'label' => 'ID Marque', 'max' => 5, 'upper' => true, 'ph' => 'Ex : RB', 'icon' => 'bi-hash', 'hint' => 'Code court unique (2 à 5 caractères), ex : RB pour Ray-Ban.'),
        'title' => array('nom'),
        'select' => 't.*, (SELECT COUNT(*) FROM monture x WHERE x.idmarque = t.idmarque) + (SELECT COUNT(*) FROM verre y WHERE y.idmarque = t.idmarque) + (SELECT COUNT(*) FROM lentille z WHERE z.idmarque = t.idmarque) AS nb_articles',
        'search' => array('t.idmarque', 't.nom', 't.pays', 't.description'),
        'filters' => array(),
        'sort' => 'nom',
        'deps' => array(array('monture', 'idmarque', 'monture(s)'), array('lentille', 'idmarque', 'lentille(s)'), array('verre', 'idmarque', 'verre(s)')),
        'columns' => array(
            array('key' => 'idmarque', 'label' => 'ID', 'fmt' => 'code', 'w' => 16),
            array('key' => 'nom', 'label' => 'Nom', 'w' => 50, 'bold' => true),
            array('key' => 'pays', 'label' => 'Pays', 'w' => 40),
            array('key' => 'description', 'label' => 'Description', 'fmt' => 'muted', 'w' => 84),
            array('key' => 'nb_articles', 'label' => 'Articles', 'fmt' => 'count', 'align' => 'center', 'sql' => 'nb_articles', 'w' => 0),
        ),
        'fields' => array(
            'nom'         => array('label' => 'Nom', 'req' => true, 'max' => 100, 'icon' => 'bi-award', 'col' => 8, 'ph' => 'Ex : Ray-Ban'),
            'pays'        => array('label' => 'Pays', 'max' => 100, 'icon' => 'bi-globe', 'col' => 4, 'ph' => 'Ex : Italie'),
            'description' => array('label' => 'Description', 'type' => 'textarea', 'col' => 12, 'ph' => 'Description de la marque…'),
        ),
    ),

    'categories' => array(
        'group' => 'Référentiels', 'label' => 'Catégories', 'sing' => 'catégorie', 'f' => true, 'v' => false, 'icon' => 'bi-grid-3x3-gap',
        'desc'  => 'Catégories de produits : lunettes de vue, solaires, accessoires…',
        'table' => 'categorie',
        'pk'    => array('name' => 'idcategorie', 'cast' => 's', 'auto' => false, 'label' => 'ID Catégorie', 'max' => 10, 'upper' => true, 'ph' => 'Ex : CAT09', 'icon' => 'bi-hash', 'hint' => 'Maximum 10 caractères (ex : CAT09).'),
        'title' => array('nomcategorie'),
        'select' => 't.*, (SELECT COUNT(*) FROM monture x WHERE x.idcategorie = t.idcategorie) AS nb_montures',
        'search' => array('t.idcategorie', 't.nomcategorie'),
        'filters' => array(),
        'sort' => 'idcategorie',
        'deps' => array(array('monture', 'idcategorie', 'monture(s)')),
        'columns' => array(
            array('key' => 'idcategorie', 'label' => 'ID', 'fmt' => 'code', 'w' => 40),
            array('key' => 'nomcategorie', 'label' => 'Nom de la catégorie', 'w' => 110, 'bold' => true),
            array('key' => 'nb_montures', 'label' => 'Montures', 'fmt' => 'count', 'align' => 'center', 'sql' => 'nb_montures', 'w' => 40),
        ),
        'fields' => array(
            'nomcategorie' => array('label' => 'Nom de la catégorie', 'req' => true, 'max' => 100, 'icon' => 'bi-tag', 'col' => 12, 'ph' => 'Ex : Lunettes de vue'),
        ),
    ),

    'opticiens' => array(
        'group' => 'Référentiels', 'label' => 'Opticiens', 'sing' => 'opticien', 'f' => false, 'v' => true, 'icon' => 'bi-shop',
        'desc'  => 'Opticiens partenaires : magasins, licences et statuts.',
        'table' => 'opticien',
        'pk'    => array('name' => 'idopticien', 'cast' => 'i', 'auto' => false, 'label' => 'ID Opticien', 'ph' => 'Ex : 11', 'icon' => 'bi-hash', 'hint' => 'Identifiant numérique unique (proposé automatiquement).'),
        'title' => array('nommagasin'),
        'search' => array('t.nommagasin', 't.responsable', 't.ville', 't.telephone', 't.email', 't.license'),
        'filters' => array(array('key' => 'statut', 'label' => 'Tous les statuts', 'sql' => 't.statut', 'options' => $STATUTS)),
        'sort' => 'idopticien',
        'columns' => array(
            array('key' => 'idopticien', 'label' => 'ID', 'fmt' => 'code', 'w' => 10),
            array('key' => 'nommagasin', 'label' => 'Magasin', 'w' => 48, 'bold' => true),
            array('key' => 'responsable', 'label' => 'Responsable', 'w' => 38),
            array('key' => 'ville', 'label' => 'Ville', 'w' => 26),
            array('key' => 'telephone', 'label' => 'Téléphone', 'w' => 28),
            array('key' => 'email', 'label' => 'Email', 'fmt' => 'mail', 'w' => 48),
            array('key' => 'license', 'label' => 'Licence', 'fmt' => 'code', 'w' => 28),
            array('key' => 'dateinscription', 'label' => 'Inscription', 'fmt' => 'date', 'align' => 'center', 'w' => 24),
            array('key' => 'statut', 'label' => 'Statut', 'fmt' => 'badge', 'badge' => $B_STATUT, 'align' => 'center', 'w' => 20),
        ),
        'fields' => array(
            'nommagasin'  => array('label' => 'Nom du magasin', 'req' => true, 'max' => 150, 'icon' => 'bi-shop', 'col' => 8, 'ph' => 'Ex : Optique Vision Plus', 'section' => 'Identification'),
            'responsable' => array('label' => 'Responsable', 'req' => true, 'max' => 100, 'icon' => 'bi-person', 'col' => 6, 'ph' => 'Nom complet'),
            'license'     => array('label' => 'Licence', 'req' => true, 'max' => 50, 'icon' => 'bi-card-text', 'col' => 6, 'ph' => 'Ex : LIC-OPT-1011'),
            'telephone'   => array('label' => 'Téléphone', 'max' => 30, 'icon' => 'bi-telephone', 'col' => 6, 'section' => 'Coordonnées', 'ph' => '0612345678'),
            'email'       => array('label' => 'Email', 'type' => 'email', 'max' => 150, 'icon' => 'bi-envelope', 'col' => 6, 'ph' => 'contact@exemple.ma'),
            'adresse'     => array('label' => 'Adresse', 'max' => 255, 'icon' => 'bi-geo-alt', 'col' => 6, 'ph' => 'Rue, numéro…'),
            'ville'       => array('label' => 'Ville', 'max' => 100, 'col' => 3, 'ph' => 'Ex : Casablanca'),
            'pays'        => array('label' => 'Pays', 'max' => 100, 'col' => 3, 'default' => 'Maroc'),
            'dateinscription' => array('label' => 'Date d’inscription', 'type' => 'date', 'null' => true, 'default' => 'today', 'col' => 4, 'section' => 'Statut & accès'),
            'statut'      => array('label' => 'Statut', 'type' => 'select', 'options' => $STATUTS, 'req' => true, 'default' => 'actif', 'col' => 4),
            'motdepasse'  => array('label' => 'Mot de passe', 'type' => 'password', 'minlen' => 6, 'icon' => 'bi-lock', 'col' => 4, 'hint' => 'Facultatif. En modification : laisser vide pour conserver l’actuel.'),
        ),
    ),


    /* ================================ CLIENTS ================================ */
    'clients' => array(
        'group' => 'Clients', 'label' => 'Clients', 'sing' => 'client', 'f' => false, 'v' => false, 'icon' => 'bi-person-lines-fill',
        'desc'  => 'Fichier clients : coordonnées, mutuelle, historique d’ordonnances et d’achats.',
        'table' => 'client', 'perm_all' => 'clients',
        'pk'    => array('name' => 'idclient', 'cast' => 'i', 'auto' => true, 'label' => 'ID'),
        'title' => array('nom'),
        'select' => 't.*, (SELECT COUNT(*) FROM ordonnance x WHERE x.idclient = t.idclient) AS nb_ordonnances, (SELECT COUNT(*) FROM vente v WHERE v.idclient = t.idclient AND v.statut <> \'annulee\') AS nb_ventes',
        'search' => array('t.nom', 't.telephone', 't.email', 't.ville', 't.mutuelle'),
        'filters' => array(),
        'sort' => 'nom',
        'deps' => array(array('ordonnance', 'idclient', 'ordonnance(s)'), array('vente', 'idclient', 'vente(s)'), array('rendez_vous', 'idclient', 'rendez-vous')),
        'columns' => array(
            array('key' => 'idclient', 'label' => 'ID', 'fmt' => 'code', 'w' => 10),
            array('key' => 'nom', 'label' => 'Nom complet', 'w' => 44, 'bold' => true),
            array('key' => 'telephone', 'label' => 'Téléphone', 'w' => 28),
            array('key' => 'email', 'label' => 'Email', 'fmt' => 'mail', 'w' => 44),
            array('key' => 'ville', 'label' => 'Ville', 'w' => 24),
            array('key' => 'mutuelle', 'label' => 'Mutuelle', 'w' => 28),
            array('key' => 'nb_ordonnances', 'label' => 'Ordonnances', 'fmt' => 'count', 'align' => 'center', 'sql' => 'nb_ordonnances', 'w' => 0),
            array('key' => 'nb_ventes', 'label' => 'Achats', 'fmt' => 'count', 'align' => 'center', 'sql' => 'nb_ventes', 'w' => 0),
        ),
        'fields' => array(
            'nom'            => array('label' => 'Nom complet', 'req' => true, 'max' => 150, 'icon' => 'bi-person', 'col' => 8, 'ph' => 'Ex : Ahmed Alaoui', 'section' => 'Identité'),
            'date_naissance' => array('label' => 'Date de naissance', 'type' => 'date', 'null' => true, 'col' => 4),
            'telephone'      => array('label' => 'Téléphone', 'max' => 30, 'icon' => 'bi-telephone', 'col' => 4, 'ph' => '0612345678', 'section' => 'Coordonnées'),
            'email'          => array('label' => 'Email', 'type' => 'email', 'max' => 150, 'null' => true, 'icon' => 'bi-envelope', 'col' => 4, 'ph' => 'client@exemple.ma'),
            'ville'          => array('label' => 'Ville', 'max' => 100, 'icon' => 'bi-geo-alt', 'col' => 4, 'ph' => 'Ex : Casablanca'),
            'adresse'        => array('label' => 'Adresse', 'max' => 255, 'icon' => 'bi-house', 'col' => 8),
            'mutuelle'       => array('label' => 'Mutuelle / assurance', 'max' => 100, 'icon' => 'bi-shield-plus', 'col' => 4, 'ph' => 'Ex : CNSS, CNOPS, AXA…'),
            'notes'          => array('label' => 'Notes', 'type' => 'textarea', 'col' => 12, 'ph' => 'Préférences, remarques…'),
        ),
    ),

    'ordonnances' => array(
        'group' => 'Clients', 'label' => 'Ordonnances', 'sing' => 'ordonnance', 'f' => true, 'v' => true, 'icon' => 'bi-file-earmark-medical',
        'desc'  => 'Corrections visuelles des clients : sphère, cylindre, axe, addition et écart pupillaire.',
        'table' => 'ordonnance', 'perm_all' => 'clients',
        'pk'    => array('name' => 'idordonnance', 'cast' => 'i', 'auto' => true, 'label' => 'ID'),
        'title' => array('client_nom', 'date_ordonnance'),
        'from'  => 'ordonnance t LEFT JOIN client cl ON cl.idclient = t.idclient',
        'select' => 't.*, cl.nom AS client_nom',
        'search' => array('cl.nom', 't.medecin', 't.notes'),
        'filters' => array(array('key' => 'client', 'label' => 'Tous les clients', 'sql' => 't.idclient', 'fk' => $FK_CLIENT)),
        'sort' => 'date_ordonnance', 'dir' => 'desc',
        'columns' => array(
            array('key' => 'idordonnance', 'label' => 'ID', 'fmt' => 'code', 'w' => 10),
            array('key' => 'client_nom', 'label' => 'Client', 'sql' => 'cl.nom', 'w' => 44, 'bold' => true),
            array('key' => 'date_ordonnance', 'label' => 'Date', 'fmt' => 'date', 'align' => 'center', 'w' => 24),
            array('key' => 'medecin', 'label' => 'Médecin', 'w' => 34),
            array('key' => 'od_sph', 'label' => 'OD sph', 'align' => 'center', 'w' => 16),
            array('key' => 'od_cyl', 'label' => 'OD cyl', 'align' => 'center', 'w' => 16),
            array('key' => 'og_sph', 'label' => 'OG sph', 'align' => 'center', 'w' => 16),
            array('key' => 'og_cyl', 'label' => 'OG cyl', 'align' => 'center', 'w' => 16),
        ),
        'fields' => array(
            'idclient'        => array('label' => 'Client', 'type' => 'select', 'fk' => $FK_CLIENT, 'cast' => 'i', 'req' => true, 'col' => 6, 'section' => 'Ordonnance', 'show' => 'client_nom'),
            'date_ordonnance' => array('label' => 'Date de l’ordonnance', 'type' => 'date', 'req' => true, 'default' => 'today', 'col' => 3),
            'medecin'         => array('label' => 'Médecin / ophtalmologue', 'max' => 150, 'icon' => 'bi-person-badge', 'col' => 3, 'ph' => 'Dr …'),
            'od_sph' => array('label' => 'OD · Sphère', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.25', 'col' => 4, 'ph' => '-2.50', 'section' => 'Œil droit (OD)'),
            'od_cyl' => array('label' => 'OD · Cylindre', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.25', 'col' => 4, 'ph' => '-0.75'),
            'od_axe' => array('label' => 'OD · Axe (°)', 'type' => 'number', 'cast' => 'i', 'null' => true, 'min' => 0, 'step' => '1', 'col' => 4, 'ph' => '90'),
            'og_sph' => array('label' => 'OG · Sphère', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.25', 'col' => 4, 'ph' => '-2.25', 'section' => 'Œil gauche (OG)'),
            'og_cyl' => array('label' => 'OG · Cylindre', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.25', 'col' => 4, 'ph' => '-0.50'),
            'og_axe' => array('label' => 'OG · Axe (°)', 'type' => 'number', 'cast' => 'i', 'null' => true, 'min' => 0, 'step' => '1', 'col' => 4, 'ph' => '80'),
            'addition'         => array('label' => 'Addition (près)', 'type' => 'number', 'cast' => 'd', 'null' => true, 'step' => '0.25', 'col' => 4, 'ph' => '+2.00', 'section' => 'Autres mesures'),
            'ecart_pupillaire' => array('label' => 'Écart pupillaire (mm)', 'type' => 'number', 'cast' => 'd', 'null' => true, 'min' => 0, 'step' => '0.5', 'col' => 4, 'ph' => '63'),
            'notes'            => array('label' => 'Remarques', 'type' => 'textarea', 'col' => 12, 'ph' => 'Prismes, observations…'),
        ),
    ),

    'rendezvous' => array(
        'group' => 'Clients', 'label' => 'Rendez-vous', 'sing' => 'rendez-vous', 'f' => false, 'v' => false, 'icon' => 'bi-calendar-check',
        'desc'  => 'Agenda : examens de vue, essayages et retraits de commandes.',
        'table' => 'rendez_vous', 'perm_all' => 'clients',
        'pk'    => array('name' => 'idrdv', 'cast' => 'i', 'auto' => true, 'label' => 'ID'),
        'title' => array('client_nom', 'date_rdv'),
        'from'  => 'rendez_vous t LEFT JOIN client cl ON cl.idclient = t.idclient',
        'select' => 't.*, cl.nom AS client_nom, cl.telephone AS client_tel',
        'search' => array('cl.nom', 'cl.telephone', 't.motif', 't.notes'),
        'filters' => array(array('key' => 'statut', 'label' => 'Tous les statuts', 'sql' => 't.statut', 'options' => $RDV_STATUTS)),
        'sort' => 'date_rdv', 'dir' => 'desc',
        'columns' => array(
            array('key' => 'date_rdv', 'label' => 'Date', 'fmt' => 'date', 'w' => 24, 'bold' => true),
            array('key' => 'heure', 'label' => 'Heure', 'align' => 'center', 'w' => 16),
            array('key' => 'client_nom', 'label' => 'Client', 'sql' => 'cl.nom', 'w' => 44),
            array('key' => 'client_tel', 'label' => 'Téléphone', 'sql' => 'cl.telephone', 'w' => 28),
            array('key' => 'motif', 'label' => 'Motif', 'w' => 34),
            array('key' => 'statut', 'label' => 'Statut', 'fmt' => 'badge', 'badge' => $B_RDV, 'labels' => $RDV_STATUTS, 'align' => 'center', 'w' => 22),
        ),
        'fields' => array(
            'idclient' => array('label' => 'Client', 'type' => 'select', 'fk' => $FK_CLIENT, 'cast' => 'i', 'req' => true, 'col' => 6, 'section' => 'Rendez-vous', 'show' => 'client_nom'),
            'date_rdv' => array('label' => 'Date', 'type' => 'date', 'req' => true, 'default' => 'today', 'col' => 3),
            'heure'    => array('label' => 'Heure', 'type' => 'select', 'options' => $HEURES, 'req' => true, 'default' => '10:00', 'col' => 3),
            'motif'    => array('label' => 'Motif', 'type' => 'select', 'options' => $RDV_MOTIFS, 'null' => true, 'col' => 6),
            'statut'   => array('label' => 'Statut', 'type' => 'select', 'options' => $RDV_STATUTS, 'req' => true, 'default' => 'planifie', 'col' => 6),
            'notes'    => array('label' => 'Notes', 'max' => 255, 'col' => 12, 'ph' => 'Précisions…'),
        ),
    ),

    /* ============================== ADMINISTRATION =========================== */
    'utilisateurs' => array(
        'group' => 'Administration', 'label' => 'Utilisateurs', 'sing' => 'utilisateur', 'f' => false, 'v' => false, 'icon' => 'bi-people',
        'desc'  => 'Comptes de l’application : administrateurs et employés.',
        'table' => 'utilisateur', 'perm_all' => 'users', 'no_print' => true, 'no_export' => true, 'no_view' => true,
        'pk'    => array('name' => 'id', 'cast' => 'i', 'auto' => true, 'label' => 'ID'),
        'title' => array('nom'),
        'search' => array('t.nom', 't.username', 't.email'),
        'filters' => array(array('key' => 'role', 'label' => 'Tous les rôles', 'sql' => 't.role', 'options' => role_labels_map())),
        'sort' => 'id',
        'columns' => array(
            array('key' => 'id', 'label' => 'ID', 'fmt' => 'code'),
            array('key' => 'nom', 'label' => 'Nom', 'bold' => true),
            array('key' => 'username', 'label' => 'Identifiant'),
            array('key' => 'email', 'label' => 'Email', 'fmt' => 'mail'),
            array('key' => 'role', 'label' => 'Rôle', 'fmt' => 'badge', 'badge' => array('admin' => 'blue', 'employe' => 'sky'), 'labels' => role_labels_map()),
            array('key' => 'actif', 'label' => 'État', 'fmt' => 'bool', 'align' => 'center'),
            array('key' => 'derniere_connexion', 'label' => 'Dernière connexion', 'fmt' => 'datetime'),
        ),
        'fields' => array(
            'nom'      => array('label' => 'Nom complet', 'req' => true, 'max' => 100, 'icon' => 'bi-person', 'col' => 6, 'section' => 'Identité'),
            'username' => array('label' => 'Identifiant de connexion', 'req' => true, 'max' => 50, 'unique' => true, 'pattern' => '/^[A-Za-z0-9._-]{3,50}$/', 'icon' => 'bi-at', 'col' => 6, 'hint' => '3 à 50 caractères : lettres, chiffres, point, tiret.'),
            'email'    => array('label' => 'Email', 'type' => 'email', 'max' => 150, 'unique' => true, 'null' => true, 'icon' => 'bi-envelope', 'col' => 6),
            'role'     => array('label' => 'Rôle', 'type' => 'select', 'options' => role_labels_map(), 'req' => true, 'default' => 'employe', 'col' => 3, 'section' => 'Accès'),
            'actif'    => array('label' => 'Compte', 'type' => 'select', 'options' => array('1' => 'Actif', '0' => 'Désactivé'), 'cast' => 'i', 'req' => true, 'default' => '1', 'col' => 3),
            'motdepasse' => array('label' => 'Mot de passe', 'type' => 'password', 'pwreq_add' => true, 'minlen' => 8, 'icon' => 'bi-lock', 'col' => 6, 'hint' => 'Minimum 8 caractères. En modification : laisser vide pour ne pas le changer.'),
        ),
        'guard_delete' => 'guard_utilisateur_delete',
        'guard_save'   => 'guard_utilisateur_save',
    ),

    );
    return $M;
}

/** Nombre d'administrateurs actifs (protection du dernier administrateur). */
function count_active_admins() { return (int)db_val("SELECT COUNT(*) FROM utilisateur WHERE role = 'admin' AND actif = 1"); }

function guard_utilisateur_delete(array $row) {
if ((int)$row['id'] === (int)auth_field('id')) return 'Vous ne pouvez pas supprimer votre propre compte.';
        if ($row['role'] === 'admin' && count_active_admins() <= 1) return 'Impossible de supprimer le dernier administrateur.';
        return null;
    
}

function guard_utilisateur_save(array $data, $row, $mode) {
if ($mode !== 'edit' || !$row) return null;
        $demote = ($data['role'] !== 'admin' || (int)$data['actif'] !== 1);
        if ((int)$row['id'] === (int)auth_field('id') && $demote) return 'Vous ne pouvez pas retirer vos propres droits d’administrateur ni désactiver votre propre compte.';
        if ($row['role'] === 'admin' && (int)$row['actif'] === 1 && $demote && count_active_admins() <= 1) return 'Il doit rester au moins un administrateur actif.';
        return null;
    
}

/** Raccourci : modules_at('montures') ou modules_at('montures', 'label') (PHP 5.3 : pas de modules()[x]). */
function modules_at($slug, $key = null) {
    $M = modules();
    $c = isset($M[$slug]) ? $M[$slug] : array();
    if ($key === null) return $c;
    return isset($c[$key]) ? $c[$key] : null;
}

/** Retourne la configuration d'un module ou affiche une erreur 404. */
function mod($slug) {
    $M = modules();
    if (!isset($M[$slug])) abort(404, 'Module introuvable.');
    return $M[$slug] + array('slug' => $slug);
}

/** Colonnes attendues dans la base réelle (utilisé par db_check() pour détecter un schéma incomplet). */
function db_schema_expected() {
    $need = array();
    foreach (modules() as $m) {
        $cols = array($m['pk']['name']);
        foreach (array_keys($m['fields']) as $f) $cols[] = $f;
        $need[$m['table']] = $cols;
    }
    foreach (array('monture', 'lentille', 'verre') as $t) $need[$t][] = 'date_creation';
    $need['utilisateur'][] = 'derniere_connexion';
    $need['vente'] = array('idvente', 'numero', 'idclient', 'client_nom', 'date_vente', 'sous_total', 'remise', 'total', 'paye', 'statut', 'utilisateur_nom');
    $need['vente_ligne'] = array('idligne', 'idvente', 'produit_type', 'produit_id', 'designation', 'quantite', 'prix_unitaire', 'total_ligne');
    $need['paiement'] = array('idpaiement', 'idvente', 'date_paiement', 'montant', 'mode');
    $need['commande_fournisseur'] = array('idcommande', 'numero', 'idfournisseur', 'date_commande', 'statut', 'total');
    $need['commande_ligne'] = array('idligne', 'idcommande', 'produit_type', 'produit_id', 'designation', 'quantite', 'prix_achat');
    $need['journal'] = array('id', 'date_action', 'action', 'module');
    $need['mouvement_stock'] = array('id', 'produit_type', 'produit_id', 'produit_label', 'type_mouvement', 'quantite',
                                'stock_avant', 'stock_apres', 'motif', 'utilisateur_id', 'utilisateur_nom', 'date_mouvement');
    return $need;
}
