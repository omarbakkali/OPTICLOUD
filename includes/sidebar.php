<?php
/** includes/sidebar.php — Menu latéral (les entrées s'adaptent au rôle de l'utilisateur) */
$active = (isset($GLOBALS['PAGE']['active']) ? $GLOBALS['PAGE']['active'] : '');
if (!function_exists('sidebar_link')) {
    function sidebar_link($href, $icon, $label, $key) {
        $active = (isset($GLOBALS['PAGE']['active']) ? $GLOBALS['PAGE']['active'] : '');
        return '<a class="nav-link-oc' . ($active === $key ? ' active' : '') . '" href="' . e(url($href)) . '"><i class="bi ' . e($icon) . '"></i><span>' . e($label) . '</span></a>';
    }
}
$M = modules();
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?php echo e(url('dashboard/index.php')) ?>">
        <span class="brand-mark"><i class="bi bi-eyeglasses"></i></span>
        <span class="brand-text"><?php echo e(APP_NAME) ?><small>PRO · Gestion opticien</small></span>
    </a>
    <nav class="sidebar-nav">
        <div class="nav-label">Pilotage</div>
        <?php echo sidebar_link('dashboard/index.php', 'bi-speedometer2', 'Tableau de bord', 'dashboard') ?>

        <?php if (can('sales')): ?>
            <div class="nav-label">Ventes</div>
            <?php echo sidebar_link('ventes/nouvelle.php', 'bi-bag-plus', 'Nouvelle vente', 'vente_new') ?>
            <?php echo sidebar_link('ventes/index.php', 'bi-receipt', 'Ventes & factures', 'ventes') ?>
        <?php endif; ?>

        <?php if (can('clients')): ?>
            <div class="nav-label">Clients</div>
            <?php foreach (array('clients', 'ordonnances', 'rendezvous') as $s) echo sidebar_link($s . '/index.php', $M[$s]['icon'], $M[$s]['label'], $s); ?>
        <?php endif; ?>

        <div class="nav-label">Produits</div>
        <?php foreach (array('montures', 'lentilles', 'verres') as $s) echo sidebar_link($s . '/index.php', $M[$s]['icon'], $M[$s]['label'], $s); ?>

        <div class="nav-label">Stock & achats</div>
        <?php echo sidebar_link('stock/index.php', 'bi-clock-history', 'Historique des mouvements', 'stock') ?>
        <?php if (can('stock')) echo sidebar_link('stock/mouvement.php', 'bi-arrow-left-right', 'Nouveau mouvement', 'mouvement'); ?>
        <?php if (can('purchases')) echo sidebar_link('commandes/index.php', 'bi-truck', 'Commandes fournisseurs', 'commandes'); ?>

        <div class="nav-label">Référentiels</div>
        <?php foreach (array('fournisseurs', 'marques', 'categories', 'opticiens') as $s) echo sidebar_link($s . '/index.php', $M[$s]['icon'], $M[$s]['label'], $s); ?>

        <?php if (can('users')): ?>
            <div class="nav-label">Administration</div>
            <?php echo sidebar_link('rapports/index.php', 'bi-graph-up-arrow', 'Rapports', 'rapports') ?>
            <?php echo sidebar_link('utilisateurs/index.php', $M['utilisateurs']['icon'], 'Utilisateurs', 'utilisateurs') ?>
            <?php echo sidebar_link('journal/index.php', 'bi-journal-text', 'Journal d’activité', 'journal') ?>
            <?php echo sidebar_link('sauvegarde/index.php', 'bi-database-down', 'Sauvegarde', 'sauvegarde') ?>
            <?php echo sidebar_link('systeme/index.php', 'bi-shield-check', 'État du système', 'systeme') ?>
            <?php echo sidebar_link('exemples/index.php', 'bi-magic', 'Données d’exemple', 'exemples') ?>
        <?php endif; ?>
    </nav>
    <div class="sidebar-foot"><i class="bi bi-shield-check"></i> Session sécurisée<br><small>v<?php echo e(APP_VERSION) ?></small></div>
</aside>
<div class="sidebar-backdrop" id="backdrop"></div>
