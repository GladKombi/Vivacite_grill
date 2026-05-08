<?php

/**
 * Sélection des données pour le tableau de bord.
 * Ce fichier est inclus depuis views/dashboard.php.
 */

try {
    if (!isset($pdo) || $pdo === null) {
        throw new Exception('Connexion à la base de données non disponible');
    }

    // --- KPI : Chiffre d'affaires du jour ---
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(pc.montant), 0) FROM paiements_commandes pc JOIN commandes c ON pc.commande_id = c.id WHERE DATE(pc.date_paiement) = CURDATE() AND c.`delete` = 0 AND pc.`delete` = 0");
    $stmt->execute();
    $caJour = (float)$stmt->fetchColumn();

    // --- KPI : Nombre de commandes du jour ---
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE() AND `delete` = 0");
    $stmt->execute();
    $nbCommandesJour = (int)$stmt->fetchColumn();

    // --- KPI : Nombre de clients servis aujourd'hui ---
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT client_id) FROM commandes WHERE DATE(date_commande) = CURDATE() AND client_id IS NOT NULL AND `delete` = 0");
    $stmt->execute();
    $clientsServis = (int)$stmt->fetchColumn();

    // --- KPI : Temps moyen de préparation (en minutes) ---
    $stmt = $pdo->prepare("SELECT COALESCE(AVG(TIMESTAMPDIFF(MINUTE, date_commande, date_modification)), 15) FROM commandes WHERE DATE(date_commande) = CURDATE() AND statut IN ('servie', 'payee') AND `delete` = 0");
    $stmt->execute();
    $tempsMoyen = round((float)$stmt->fetchColumn());

    // --- KPI : Nombre de livraisons en cours ---
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE statut IN ('en_attente', 'assignee', 'recuperee', 'en_cours')");
    $stmt->execute();
    $livraisonsActives = (int)$stmt->fetchColumn();

    // --- Évolution du CA (7 derniers jours) ---
    $stmt = $pdo->prepare("SELECT DATE(pc.date_paiement) as jour, COALESCE(SUM(pc.montant), 0) as total FROM paiements_commandes pc JOIN commandes c ON pc.commande_id = c.id WHERE pc.date_paiement >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND c.`delete` = 0 AND pc.`delete` = 0 GROUP BY DATE(pc.date_paiement) ORDER BY jour ASC");
    $stmt->execute();
    $revenusHebdo = $stmt->fetchAll();

    $joursLabels = [];
    $revenusDataTemp = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $joursMap = ['Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mer', 'Thu' => 'Jeu', 'Fri' => 'Ven', 'Sat' => 'Sam', 'Sun' => 'Dim'];
        $dayEn = date('D', strtotime($date));
        $joursLabels[] = $joursMap[$dayEn] ?? $dayEn;
        $revenusDataTemp[$date] = 0;
    }
    foreach ($revenusHebdo as $row) {
        if (isset($revenusDataTemp[$row['jour']])) {
            $revenusDataTemp[$row['jour']] = (float)$row['total'];
        }
    }
    $revenusData = array_values($revenusDataTemp);

    // --- Ventes par catégorie (aujourd'hui) ---
    $stmt = $pdo->prepare("SELECT cp.nom as categorie, COUNT(dc.id) as nb_ventes FROM details_commandes dc JOIN plats p ON dc.plat_id = p.id JOIN categories_plats cp ON p.categorie_id = cp.id JOIN commandes c ON dc.commande_id = c.id WHERE DATE(c.date_commande) = CURDATE() AND c.`delete` = 0 AND dc.`delete` = 0 GROUP BY cp.id, cp.nom ORDER BY nb_ventes DESC LIMIT 5");
    $stmt->execute();
    $ventesCategories = $stmt->fetchAll();

    if (!empty($ventesCategories)) {
        $categoriesLabels = [];
        $categoriesData = [];
        foreach ($ventesCategories as $cat) {
            $categoriesLabels[] = $cat['categorie'];
            $categoriesData[] = (int)$cat['nb_ventes'];
        }
    }

    // --- Commandes par heure (aujourd'hui) ---
    $stmt = $pdo->prepare("SELECT HOUR(date_commande) as heure, COUNT(*) as nb_commandes FROM commandes WHERE DATE(date_commande) = CURDATE() AND `delete` = 0 GROUP BY HOUR(date_commande) ORDER BY heure ASC");
    $stmt->execute();
    $commandesHoraires = $stmt->fetchAll();

    $heuresLabels = [];
    $heuresData = [];
    $heuresMap = [];
    foreach ($commandesHoraires as $row) {
        $heuresMap[(int)$row['heure']] = (int)$row['nb_commandes'];
    }
    for ($h = 10; $h <= 23; $h++) {
        $heuresLabels[] = $h . 'h';
        $heuresData[] = $heuresMap[$h] ?? 0;
    }

    // --- Satisfaction client (moyenne des notes du mois) ---
    $stmt = $pdo->prepare("SELECT COALESCE(ROUND(AVG(note), 1), 0) as moyenne FROM avis_clients WHERE MONTH(date_avis) = MONTH(CURDATE()) AND YEAR(date_avis) = YEAR(CURDATE()) AND `delete` = 0 AND statut = 'approuve'");
    $stmt->execute();
    $noteGlobale = (float)$stmt->fetchColumn();

    // --- Commandes en cours ---
    $stmt = $pdo->prepare("SELECT c.id, c.numero_commande, c.montant_total, c.statut, COALESCE(t.numero, cl.nom_complet, 'Client') as client_nom, c.cree_par FROM commandes c LEFT JOIN tables t ON c.table_id = t.id LEFT JOIN clients cl ON c.client_id = cl.id WHERE c.statut IN ('en_attente', 'confirmee', 'prete', 'en_livraison') AND c.`delete` = 0 ORDER BY c.date_commande DESC LIMIT 10");
    $stmt->execute();
    $commandesEnCours = $stmt->fetchAll();

    // --- Livraisons en cours ---
    $stmt = $pdo->prepare("SELECT l.id, l.statut, l.distance_estimee, l.temps_estime, e.prenom as livreur_prenom, e.nom as livreur_nom FROM livraisons l LEFT JOIN postes p ON l.poste_id = p.id LEFT JOIN contrats ct ON ct.poste_id = p.id AND ct.statut = 'actif' LEFT JOIN employes e ON ct.employe_id = e.id WHERE l.statut IN ('en_attente', 'assignee', 'recuperee', 'en_cours') ORDER BY l.created_at DESC LIMIT 10");
    $stmt->execute();
    $livraisonsEnCours = $stmt->fetchAll();

    // --- Top produits du mois ---
    $stmt = $pdo->prepare("SELECT p.nom as produit_nom, COUNT(dc.id) as nb_ventes, COALESCE(SUM(dc.prix_unitaire * dc.quantite), 0) as ca_total FROM details_commandes dc JOIN plats p ON dc.plat_id = p.id JOIN commandes c ON dc.commande_id = c.id WHERE MONTH(c.date_commande) = MONTH(CURDATE()) AND YEAR(c.date_commande) = YEAR(CURDATE()) AND c.`delete` = 0 AND dc.`delete` = 0 GROUP BY p.id, p.nom ORDER BY nb_ventes DESC LIMIT 5");
    $stmt->execute();
    $topProduits = $stmt->fetchAll();

    // --- Plan de salle (tables) ---
    $stmt = $pdo->prepare("SELECT id, numero, capacite, statut FROM tables WHERE `delete` = 0 ORDER BY id ASC LIMIT 12");
    $stmt->execute();
    $tablesSalle = $stmt->fetchAll();

    $tablesLibres = 0;
    $tablesOccupees = 0;
    $tablesReservees = 0;
    foreach ($tablesSalle as $table) {
        switch ($table['statut']) {
            case 'libre':
                $tablesLibres++;
                break;
            case 'occupee':
                $tablesOccupees++;
                break;
            case 'reservee':
                $tablesReservees++;
                break;
        }
    }

    // --- Aperçu financier mensuel (recettes + dépenses + marges) ---
    $stmt = $pdo->prepare("SELECT WEEK(date_paiement, 1) as semaine, COALESCE(SUM(montant), 0) as total FROM paiements_commandes WHERE MONTH(date_paiement) = MONTH(CURDATE()) AND YEAR(date_paiement) = YEAR(CURDATE()) AND `delete` = 0 GROUP BY WEEK(date_paiement, 1) ORDER BY semaine ASC");
    $stmt->execute();
    $financesMensuelles = $stmt->fetchAll();

    foreach ($financesMensuelles as $row) {
        $index = ((int)$row['semaine']) - 1;
        if ($index >= 0 && $index < 4) {
            $recettesData[$index] = (float)$row['total'];
        }
    }

    $stmt = $pdo->prepare("SELECT WEEK(date_transaction, 1) as semaine, COALESCE(SUM(montant), 0) as total FROM caisses_transactions WHERE type = 'depense' AND MONTH(date_transaction) = MONTH(CURDATE()) AND YEAR(date_transaction) = YEAR(CURDATE()) AND `delete` = 0 GROUP BY WEEK(date_transaction, 1) ORDER BY semaine ASC");
    $stmt->execute();
    $depensesMensuelles = $stmt->fetchAll();

    foreach ($depensesMensuelles as $row) {
        $index = ((int)$row['semaine']) - 1;
        if ($index >= 0 && $index < 4) {
            $depensesData[$index] = (float)$row['total'];
        }
    }

    for ($i = 0; $i < 4; $i++) {
        $margesData[$i] = $recettesData[$i] - $depensesData[$i];
    }
} catch (Exception $e) {
    error_log("Erreur dashboard : " . $e->getMessage());
    toastError("Erreur lors du chargement des données. Veuillez rafraîchir la page.");
}
