<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
// Déconnexion uniquement en POST avec jeton CSRF : un simple lien ou une image piégée ne peut pas déconnecter l'utilisateur.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('dashboard/index.php'));
csrf_check();
auth_logout();
start_session();
flash('success', 'Vous êtes déconnecté. À bientôt !');
redirect(url('auth/login.php'));
