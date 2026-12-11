<?php
require dirname(__FILE__) . '/../includes/bootstrap.php';
require_can('users');

$nbClients = (int)db_safe_val('SELECT COUNT(*) FROM client', array(), 0);
$nbVentes  = (int)db_safe_val('SELECT COUNT(*) FROM vente', array(), 0);
$vide = ($nbClients === 0 && $nbVentes === 0);

function ex_d($jours) { return date('Y-m-d', strtotime(($jours >= 0 ? '+' : '') . $jours . ' day')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$vide) { flash('warning', 'Des clients ou des ventes existent déjà : les exemples ne sont chargés que sur une base vide de clients et de ventes.'); redirect('index.php'); }
    $pdo = db(); $pdo->beginTransaction();
    try {
        /* ---- Clients ---- */
        $cl = array(
            array('Ahmed Alaoui', '0661123456', 'ahmed.alaoui@exemple.ma', '1985-03-12', 'Casablanca', '15 Rue Ibn Sina, Maarif', 'CNSS', 'Porte des lunettes depuis 10 ans.'),
            array('Fatima Zahra Bennani', '0662234567', 'fz.bennani@exemple.ma', '1992-07-25', 'Rabat', '8 Avenue Hassan II, Agdal', 'CNOPS', 'Préfère les montures fines.'),
            array('Youssef El Idrissi', '0663345678', '', '1978-11-02', 'Casablanca', '27 Boulevard Zerktouni', 'AXA Assurance', ''),
            array('Khadija Tazi', '0664456789', 'khadija.tazi@exemple.ma', '2001-01-30', 'Marrakech', '3 Rue de la Liberté, Guéliz', '', 'Étudiante : demander la remise.'),
            array('Omar Berrada', '0665567890', '', '1966-05-18', 'Fès', '41 Avenue des FAR', 'CNSS', 'Verres progressifs.'),
            array('Salma Chraibi', '0666678901', 'salma.chraibi@exemple.ma', '1989-09-09', 'Tanger', '12 Rue de Fès', 'Saham Assurance', ''),
            array('Mehdi Lahlou', '0667789012', '', '2012-04-21', 'Casablanca', '5 Rue Al Massira', '', 'Enfant : suivi de la myopie.'),
            array('Nadia Fassi', '0668890123', 'nadia.fassi@exemple.ma', '1974-12-14', 'Agadir', '19 Avenue du Général Kettani', 'CNOPS', ''),
        );
        $ids = array();
        foreach ($cl as $c) {
            db_run('INSERT INTO client (nom, telephone, email, date_naissance, ville, adresse, mutuelle, notes, date_creation) VALUES (?,?,?,?,?,?,?,?,?)',
                array($c[0], $c[1], $c[2] === '' ? null : $c[2], $c[3], $c[4], $c[5], $c[6] === '' ? null : $c[6], $c[7] === '' ? null : $c[7], date('Y-m-d H:i:s')));
            $ids[] = (int)$pdo->lastInsertId();
        }
        /* ---- Ordonnances : client, jours, médecin, OD sph/cyl/axe, OG sph/cyl/axe, addition, EP ---- */
        $or = array(
            array(0, -430, 'Dr Bennis', -2.50, -0.75, 90, -2.25, -0.50, 80, null, 63),
            array(1, -20, 'Dr Alami', -1.00, null, null, -1.25, -0.25, 100, null, 61),
            array(2, -45, 'Dr Kettani', 0.50, null, null, 0.75, null, null, null, 64),
            array(3, -10, 'Dr Alami', -3.75, -1.00, 170, -4.00, -0.75, 10, null, 60),
            array(4, -60, 'Dr Bennis', 1.00, -0.50, 85, 1.25, -0.50, 95, 2.25, 66),
            array(5, -200, 'Dr Kettani', -0.75, null, null, -0.50, null, null, null, 62),
            array(6, -5, 'Dr Sebti', -1.50, -0.25, 15, -1.75, null, null, null, 55),
        );
        foreach ($or as $o) {
            db_run('INSERT INTO ordonnance (idclient, date_ordonnance, medecin, od_sph, od_cyl, od_axe, og_sph, og_cyl, og_axe, addition, ecart_pupillaire, notes, date_creation) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                array($ids[$o[0]], ex_d($o[1]), $o[2], $o[3], $o[4], $o[5], $o[6], $o[7], $o[8], $o[9], $o[10], null, date('Y-m-d H:i:s')));
        }
        /* ---- Rendez-vous : client, jours, heure, motif, statut ---- */
        $rv = array(
            array(0, 0, '10:00', 'Examen de vue', 'confirme'), array(1, 0, '15:30', 'Essayage', 'planifie'),
            array(3, 1, '11:00', 'Retrait de commande', 'confirme'), array(7, 2, '16:00', 'Lentilles de contact', 'planifie'),
            array(4, 5, '09:30', 'Examen de vue', 'planifie'), array(2, -3, '14:00', 'Réglage / réparation', 'termine'),
            array(5, -7, '10:30', 'Essayage', 'annule'),
        );
        foreach ($rv as $r) db_run('INSERT INTO rendez_vous (idclient, date_rdv, heure, motif, statut, notes) VALUES (?,?,?,?,?,?)', array($ids[$r[0]], ex_d($r[1]), $r[2], $r[3], $r[4], null));

        /* ---- Ventes : uniquement avec les produits qui existent dans VOTRE base (stock disponible) ---- */
        $prod = array(); foreach (produits_liste() as $p) if ($p['stock'] >= 4 && $p['prix'] > 0) $prod[] = $p;
        $nv = 0; $nc = 0;
        if (count($prod) >= 2) {
            // client, jours en arrière, produits (indices), quantités, remise, % payé (0..100), mode, vendeur
            $plan = array(
                array(0, 28, array(0, 1), array(1, 1), 0, 100, 'carte'), array(1, 21, array(1), array(1), 50, 100, 'especes'),
                array(2, 14, array(0), array(1), 0, 50, 'cheque'), array(4, 9, array(1, 0), array(1, 2), 100, 100, 'virement'),
                array(3, 4, array(0), array(2), 0, 0, 'especes'), array(5, 1, array(1), array(1), 0, 40, 'carte'),
            );
            $u = auth_user(); $left = array(); foreach ($prod as $p) $left[$p['k']] = $p['stock'];
            foreach ($plan as $s) {
                $need = array(); foreach ($s[2] as $k => $ix) { $kk = $prod[$ix % count($prod)]['k']; $need[$kk] = (isset($need[$kk]) ? $need[$kk] : 0) + $s[3][$k]; }
                $enough = true; foreach ($need as $kk => $q) if ($q > $left[$kk]) $enough = false;
                if (!$enough) continue;
                foreach ($need as $kk => $q) $left[$kk] -= $q;
                $lines = array(); $sub = 0;
                foreach ($s[2] as $k => $ix) { $p = $prod[$ix % count($prod)]; $q = $s[3][$k]; $t = round($q * $p['prix'], 2);
                    $pp = explode('|', $p['k'], 2); $lines[] = array($pp[0], $pp[1], $p['label'], $q, $p['prix'], $t); $sub += $t; }
                $rem = min((float)$s[4], $sub); $total = round($sub - $rem, 2);
                $dv = date('Y-m-d H:i:s', strtotime('-' . $s[1] . ' day 11:' . sprintf('%02d', 10 + $nv * 7) . ':00'));
                $num = next_numero('vente', 'F');
                db_run('INSERT INTO vente (numero, idclient, client_nom, date_vente, sous_total, remise, total, paye, statut, utilisateur_id, utilisateur_nom, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                    array($num, $ids[$s[0]], $cl[$s[0]][0], $dv, round($sub, 2), $rem, $total, 0, 'impayee', (int)$u['id'], $u['nom'], null));
                $idv = (int)$pdo->lastInsertId(); $ok = true;
                foreach ($lines as $l) {
                    $r = stock_apply($l[0], $l[1], 'sortie', $l[3], 'Vente ' . $num);
                    if (!$r[0]) { $ok = false; break; }
                    db_run('INSERT INTO vente_ligne (idvente, produit_type, produit_id, designation, quantite, prix_unitaire, total_ligne) VALUES (?,?,?,?,?,?,?)', array($idv, $l[0], $l[1], mb_substr($l[2], 0, 255), $l[3], $l[4], $l[5]));
                }
                if (!$ok) { db_exec('DELETE FROM vente WHERE idvente = ?', array($idv)); db_exec('DELETE FROM vente_ligne WHERE idvente = ?', array($idv)); continue; }
                $pay = round($total * $s[5] / 100, 2);
                if ($pay > 0) db_run('INSERT INTO paiement (idvente, date_paiement, montant, mode, reference, utilisateur_nom) VALUES (?,?,?,?,?,?)', array($idv, $dv, $pay, $s[6], null, $u['nom']));
                db_exec('UPDATE vente SET paye = ?, statut = ? WHERE idvente = ?', array($pay, vente_statut_calc($total, $pay), $idv));
                $nv++;
            }
            /* ---- Commandes fournisseurs : une reçue, une en attente ---- */
            $fo = db_safe_all('SELECT idfournisseur, nom FROM fournisseur ORDER BY idfournisseur LIMIT 2', array(), array());
            foreach ($fo as $i => $f) {
                $num = next_numero('commande_fournisseur', 'BC'); $recue = ($i === 0);
                $p1 = $prod[$i % count($prod)]; $p2 = $prod[($i + 1) % count($prod)];
                $q1 = 10; $q2 = 5; $a1 = round($p1['prix'] * 0.55, 2); $a2 = round($p2['prix'] * 0.55, 2); $tot = round($q1 * $a1 + $q2 * $a2, 2);
                db_run('INSERT INTO commande_fournisseur (numero, idfournisseur, fournisseur_nom, date_commande, statut, total, notes, date_reception, utilisateur_nom) VALUES (?,?,?,?,?,?,?,?,?)',
                    array($num, (int)$f['idfournisseur'], $f['nom'], ex_d($recue ? -12 : -2), $recue ? 'recue' : 'commandee', $tot, null, $recue ? date('Y-m-d H:i:s', strtotime('-9 day')) : null, auth_field('nom')));
                $idc = (int)$pdo->lastInsertId();
                foreach (array(array($p1, $q1, $a1), array($p2, $q2, $a2)) as $x) {
                    $pp = explode('|', $x[0]['k'], 2);
                    db_run('INSERT INTO commande_ligne (idcommande, produit_type, produit_id, designation, quantite, prix_achat, total_ligne) VALUES (?,?,?,?,?,?,?)', array($idc, $pp[0], $pp[1], mb_substr($x[0]['label'], 0, 255), $x[1], $x[2], round($x[1] * $x[2], 2)));
                    if ($recue) stock_apply($pp[0], $pp[1], 'entree', $x[1], 'Réception ' . $num);
                }
                $nc++;
            }
        }
        $pdo->commit();
        log_activity('creation', 'Exemples', 'Données d’exemple chargées', count($ids) . ' clients, ' . $nv . ' ventes, ' . $nc . ' commandes');
        flash('success', 'Exemples chargés : ' . count($ids) . ' clients, ordonnances, rendez-vous, ' . $nv . ' ventes et ' . $nc . ' commandes fournisseurs.' . ($nv === 0 ? ' (Pas assez de produits en stock pour créer des ventes d’exemple.)' : ''));
        redirect('../clients/index.php');
    } catch (Exception $e) {
        db_rollback_safe($pdo); error_log('OPTICLOUD exemples : ' . $e->getMessage());
        flash('danger', 'Erreur technique : les exemples n’ont pas été chargés (' . $e->getMessage() . ').'); redirect('index.php');
    }
}
page_start('Données d’exemple', 'exemples', array('sub' => 'Remplissez l’application avec des clients, ordonnances, rendez-vous, ventes et commandes pour la découvrir.'));
?>
<div class="row g-3"><div class="col-12 col-lg-8"><div class="card-ui"><div class="card-ui-body p-4">
    <h5>Charger les exemples</h5>
    <p class="text-muted">Ajoute <strong>8 clients</strong>, 7 ordonnances, 7 rendez-vous, <strong>6 ventes</strong> (payées, partielles, impayées) avec leurs paiements, et 2 commandes fournisseurs.
       Les ventes utilisent <strong>vos produits</strong> : le stock est mis à jour comme pour de vraies ventes. Vos produits et vos données existantes ne sont pas modifiés ni supprimés.</p>
    <?php if ($vide): ?>
        <form method="post"><?php echo csrf_field() ?><button class="btn btn-primary" type="submit"><i class="bi bi-magic"></i> Charger les exemples</button></form>
    <?php else: ?>
        <div class="alert alert-info mb-0"><i class="bi bi-info-circle me-2"></i>Disponible seulement quand il n’y a encore aucun client ni aucune vente (actuellement : <?php echo $nbClients ?> client(s), <?php echo $nbVentes ?> vente(s)).</div>
    <?php endif; ?>
</div></div></div></div>
<?php page_end();
