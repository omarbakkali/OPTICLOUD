<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
$u   = auth_user();
$row = db_one('SELECT * FROM utilisateur WHERE id = ?', array($u['id']));
$err = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cur = (string)((isset($_POST['current']) ? $_POST['current'] : ''));
    $new = (string)((isset($_POST['new']) ? $_POST['new'] : ''));
    $cnf = (string)((isset($_POST['confirm']) ? $_POST['confirm'] : ''));
    if (!$row || !pw_verify($cur, $row['motdepasse'])) $err['current'] = 'Mot de passe actuel incorrect.';
    if (mb_strlen($new) < 8)                                  $err['new'] = 'Minimum 8 caractères.';
    elseif ($new === $cur)                                    $err['new'] = 'Le nouveau mot de passe doit être différent de l’actuel.';
    if ($new !== $cnf)                                        $err['confirm'] = 'La confirmation ne correspond pas.';
    if (!$err) {
        db_exec('UPDATE utilisateur SET motdepasse = ? WHERE id = ?', array(pw_hash($new), $u['id']));
        session_regenerate_id(true);
        flash('success', 'Votre mot de passe a été modifié.');
        redirect('profil.php');
    }
}

page_start('Mon profil', 'profil', array('sub' => 'Vos informations et la sécurité de votre compte.'));
function profil_field($name, $label, $icon, $err) {
    return '<div class="mb-3"><label class="form-label" for="' . $name . '">' . $label . '</label><div class="input-group has-validation"><span class="input-group-text"><i class="bi ' . $icon . '"></i></span>'
         . '<input class="form-control' . (isset($err[$name]) ? ' is-invalid' : '') . '" type="password" id="' . $name . '" name="' . $name . '" required minlength="' . ($name === 'current' ? 1 : 8) . '" autocomplete="' . ($name === 'current' ? 'current-password' : 'new-password') . '">'
         . '<div class="invalid-feedback">' . e((isset($err[$name]) ? $err[$name] : 'Champ obligatoire (8 caractères minimum).')) . '</div></div></div>';
}
?>
<div class="row g-3">
    <div class="col-12 col-lg-5"><div class="card-ui"><div class="card-ui-head"><strong>Informations</strong></div><div class="card-ui-body">
        <dl class="detail one">
            <div><dt>Nom</dt><dd><?php echo e($row['nom']) ?></dd></div>
            <div><dt>Identifiant</dt><dd><?php echo e($row['username']) ?></dd></div>
            <div><dt>Email</dt><dd><?php echo e($row['email'] ? $row['email'] : '—') ?></dd></div>
            <div><dt>Rôle</dt><dd><span class="pill pill-blue"><?php echo e(role_label($row['role'])) ?></span></dd></div>
            <div><dt>Dernière connexion</dt><dd><?php echo e(fdate($row['derniere_connexion'], true)) ?></dd></div>
        </dl></div></div></div>
    <div class="col-12 col-lg-7"><div class="card-ui"><div class="card-ui-head"><strong>Changer mon mot de passe</strong></div>
        <form method="post" class="needs-validation" novalidate><div class="card-ui-body">
            <?php echo csrf_field() ?>
            <?php echo profil_field('current', 'Mot de passe actuel', 'bi-lock', $err) ?>
            <?php echo profil_field('new', 'Nouveau mot de passe', 'bi-key', $err) ?>
            <?php echo profil_field('confirm', 'Confirmer le nouveau mot de passe', 'bi-key-fill', $err) ?>
        </div><div class="card-ui-foot"><span></span><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Mettre à jour</button></div></form></div></div>
</div>
<?php page_end();
