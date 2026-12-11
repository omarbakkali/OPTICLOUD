<?php
/**
 * config/config.local.example.php — MODÈLE de configuration pour l'hébergement.
 * 1) Copiez ce fichier en « config.local.php »  2) Remplacez les valeurs  3) Ne le partagez jamais.
 * Tout ce qui est défini ici remplace config.php (et survit aux mises à jour).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'monhebergeur_opticloud');   // sur cPanel : préfixe_nombase
define('DB_USER', 'monhebergeur_opticloud');   // sur cPanel : préfixe_utilisateur
define('DB_PASS', 'METTEZ-UN-MOT-DE-PASSE-FORT');

define('SHOP_NAME',    'Optique Vision Plus');
define('SHOP_ADDRESS', '12 Avenue Mohammed V, Casablanca');
define('SHOP_PHONE',   '05 22 00 00 00');
define('SHOP_EMAIL',   'contact@votre-domaine.ma');
define('SHOP_LEGAL',   'ICE : 000000000000000 · RC : 000000 · IF : 00000000');
define('TVA_RATE',     20);

define('APP_DEBUG', false);   // laissez false en production
