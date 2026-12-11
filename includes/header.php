<?php
/** includes/header.php — <head>, barre latérale et en-tête de page (inclus par page_start()) */
$P      = $GLOBALS['PAGE'];
$user   = auth_user();
$alerts = stock_alerts();
$flash  = flash_take();
$issues = can('users') ? db_check() : array();
$assets = 'assets/';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($P['title']) ?> · <?php echo e(APP_NAME) ?></title>
<?php echo favicon_tags() ?>
<link rel="stylesheet" href="<?php echo e(url($assets . 'vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?php echo e(url($assets . 'vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?php echo e(url($assets . 'css/app.css?v=' . APP_VERSION)) ?>">
</head>
<body>
<?php include dirname(__FILE__) . '/sidebar.php'; ?>
<div class="app-main">
<header class="topbar">
    <button class="btn-icon d-lg-none" type="button" id="menuBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
    <nav class="crumbs d-none d-sm-block" aria-label="Fil d’Ariane">
        <a href="<?php echo e(url('dashboard/index.php')) ?>">Accueil</a><i class="bi bi-chevron-right"></i><span><?php echo e($P['title']) ?></span>
    </nav>
    <div class="topbar-right">
        <div class="dropdown">
            <button class="btn-icon position-relative" data-bs-toggle="dropdown" aria-label="Alertes de stock" title="Alertes de stock">
                <i class="bi bi-bell"></i>
                <?php if ($alerts['rupture'] + $alerts['faible'] > 0): ?><span class="bell-dot"><?php echo $alerts['rupture'] + $alerts['faible'] ?></span><?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg p-0 alert-menu">
                <div class="dropdown-header fw-semibold">Alertes de stock</div>
                <?php if ($alerts['rupture'] + $alerts['faible'] === 0): ?>
                    <div class="px-3 py-3 text-muted small"><i class="bi bi-check-circle text-success me-1"></i> Aucun produit en alerte.</div>
                <?php else: foreach ($alerts['by'] as $slug => $n): if ($n['rupture'] + $n['faible'] === 0) continue; ?>
                    <div class="px-3 py-2 border-top">
                        <div class="fw-semibold small"><i class="bi <?php echo e(modules_at($slug, 'icon')) ?> me-1"></i><?php echo e(modules_at($slug, 'label')) ?></div>
                        <?php if ($n['rupture']): ?><a class="pill pill-rose me-1" href="<?php echo e(url($slug . '/index.php?etat=rupture')) ?>"><?php echo $n['rupture'] ?> en rupture</a><?php endif; ?>
                        <?php if ($n['faible']): ?><a class="pill pill-amber" href="<?php echo e(url($slug . '/index.php?etat=faible')) ?>"><?php echo $n['faible'] ?> stock faible</a><?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
        <div class="dropdown">
            <button class="profile-btn" data-bs-toggle="dropdown" aria-label="Profil">
                <span class="avatar"><?php echo e(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                <span class="d-none d-md-block text-start lh-sm"><strong><?php echo e($user['nom']) ?></strong><small><?php echo e(role_label($user['role'])) ?></small></span>
                <i class="bi bi-chevron-down d-none d-md-block small"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg">
                <li class="dropdown-header"><?php echo e($user['username']) ?> · <?php echo e(role_label($user['role'])) ?></li>
                <li><a class="dropdown-item" href="<?php echo e(url('auth/profil.php')) ?>"><i class="bi bi-person-gear me-2"></i>Mon profil</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><form method="post" action="<?php echo e(url('auth/logout.php')) ?>"><?php echo csrf_field() ?><button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</button></form></li>
            </ul>
        </div>
    </div>
</header>
<main class="app-content">
    <div class="page-head">
        <div>
            <h1><?php echo e($P['title']) ?></h1>
            <?php if (!empty($P['sub'])): ?><p><?php echo e($P['sub']) ?></p><?php endif; ?>
        </div>
        <?php if (!empty($P['actions'])): ?><div class="page-actions"><?php echo $P['actions'] ?></div><?php endif; ?>
    </div>
    <?php if ($issues): ?>
        <div class="alert alert-warning"><strong><i class="bi bi-database-exclamation me-2"></i>Base de données à mettre à jour.</strong>
            Importez <code>database/nouveautes_v4.sql</code> (si vous aviez déjà la version précédente), <code>database/mise_a_niveau.sql</code> (ou <code>opticloud_complet.sql</code> pour une base neuve) dans phpMyAdmin (vos données sont conservées).
            <details class="mt-2"><summary>Détails (<?php echo count($issues) ?>)</summary><ul class="mb-0 small"><?php foreach ($issues as $i): ?><li><?php echo e($i) ?></li><?php endforeach; ?></ul></details></div>
    <?php endif; ?>
    <?php foreach ($flash as $f): $icons = array('success' => 'check-circle', 'danger' => 'exclamation-octagon', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'); ?>
        <div class="alert alert-<?php echo e($f['t']) ?> alert-dismissible fade show flash" role="alert"><i class="bi bi-<?php echo (isset($icons[$f['t']]) ? $icons[$f['t']] : 'info-circle')?> me-2"></i><?php echo e($f['m']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button></div>
    <?php endforeach; ?>
