<?php
define('PUBLIC_PAGE', true);
require dirname(__FILE__) . '/../includes/bootstrap.php';
if (auth_user()) redirect(url('dashboard/index.php'));

$error = null;
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string)((isset($_POST['login']) ? $_POST['login'] : '')));
    $error = auth_login($login, (string)((isset($_POST['password']) ? $_POST['password'] : '')));
    if ($error === null) redirect(url('dashboard/index.php'));
}
$flash  = flash_take();
$issues = db_check();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion · <?php echo e(APP_NAME) ?></title>
<?php echo favicon_tags() ?>
<link rel="stylesheet" href="<?php echo e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?php echo e(url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?php echo e(url('assets/css/app.css?v=' . APP_VERSION)) ?>">
</head>
<body class="login-body">
<div class="login-wrap">
    <section class="login-brand">
        <div class="brand"><span class="brand-mark"><i class="bi bi-eyeglasses"></i></span><span class="brand-text"><?php echo e(APP_NAME) ?><small>PRO</small></span></div>
        <h1>Pilotez votre cabinet d’optique, du rendez-vous à la facture.</h1>
        <p>Ventes, clients, ordonnances, stock et rapports : tout votre cabinet réuni dans une interface unique, sécurisée et à jour en temps réel.</p>
        <ul>
            <li><i class="bi bi-check2-circle"></i> Ventes, factures et encaissements</li>
            <li><i class="bi bi-check2-circle"></i> Clients, ordonnances et rendez-vous</li>
            <li><i class="bi bi-check2-circle"></i> Stock temps réel et alertes automatiques</li>
            <li><i class="bi bi-check2-circle"></i> Accès sécurisé par rôles</li>
        </ul>
    </section>
    <section class="login-card">
        <h2>Connexion</h2>
        <p class="text-muted mb-4">Entrez vos identifiants pour accéder à l’application.</p>
        <?php foreach ($flash as $f): ?><div class="alert alert-<?php echo e($f['t']) ?>"><?php echo e($f['m']) ?></div><?php endforeach; ?>
        <?php if ($error): ?><div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i><?php echo e($error) ?></div><?php endif; ?>
        <?php if ($issues): ?><div class="alert alert-warning small"><strong>Base à mettre à jour.</strong> Importez <code>database/mise_a_niveau.sql</code> (ou <code>opticloud_complet.sql</code> pour une base neuve) dans phpMyAdmin.</div><?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?php echo csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="login">Identifiant ou email</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input class="form-control" id="login" name="login" value="<?php echo e($login) ?>" required autofocus autocomplete="username">
                    <div class="invalid-feedback">Saisissez votre identifiant.</div></div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Mot de passe</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
                    <button class="btn btn-light border" type="button" data-toggle-pw="#password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                    <div class="invalid-feedback">Saisissez votre mot de passe.</div></div>
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit"><i class="bi bi-box-arrow-in-right"></i> Se connecter</button>
        </form>
    </section>
</div>
<script src="<?php echo e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?php echo e(url('assets/js/app.js?v=' . APP_VERSION)) ?>"></script>
</body>
</html>
