<?php

/**
 * ============================================
 * REQUÊTES SELECT POUR LA COMPTABILITÉ
 * ============================================
 */

// ============================================
// RÉCUPÉRATION DES TRANSACTIONS DE CAISSE
// ============================================
function getTransactionsCaisse($search = '', $page = 1, $perPage = 20, $typeFilter = '', $dateFrom = '', $dateTo = '') {
    global $pdo;
    
    $where = "WHERE ct.`delete` = 0";
    $params = [];
    
    if (!empty($search)) {
        $where .= " AND (ct.libelle LIKE :search OR ct.categorie LIKE :search OR ct.fournisseur LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($typeFilter) && in_array($typeFilter, ['recette', 'depense'])) {
        $where .= " AND ct.type = :type";
        $params[':type'] = $typeFilter;
    }
    
    if (!empty($dateFrom)) {
        $where .= " AND DATE(ct.date_transaction) >= :date_from";
        $params[':date_from'] = $dateFrom;
    }
    
    if (!empty($dateTo)) {
        $where .= " AND DATE(ct.date_transaction) <= :date_to";
        $params[':date_to'] = $dateTo;
    }
    
    // Comptage total
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM caisses_transactions ct $where");
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    
    $offset = ($page - 1) * $perPage;
    $totalPages = $total > 0 ? ceil($total / $perPage) : 0;
    
    // Récupération des données - AJOUTER LEFT JOIN pour employes
    $stmt = $pdo->prepare("
        SELECT ct.*, 
               COALESCE(e.nom, '') as employe_nom, 
               COALESCE(e.prenom, '') as employe_prenom
        FROM caisses_transactions ct
        LEFT JOIN employes e ON ct.employe_id = e.id AND e.`delete` = 0
        $where
        ORDER BY ct.date_transaction DESC, ct.id DESC
        LIMIT $offset, $perPage
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug - à retirer en production
    if (empty($items)) {
        // Vérifier s'il y a des transactions sans le filtre
        $checkStmt = $pdo->query("SELECT COUNT(*) FROM caisses_transactions WHERE `delete` = 0");
        $totalAll = $checkStmt->fetchColumn();
        error_log("Total transactions dans la base: " . $totalAll);
        error_log("Filtre appliqué: type=$typeFilter, search=$search, dateFrom=$dateFrom, dateTo=$dateTo");
    }
    
    return [
        'success' => true,
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages
    ];
}
// ============================================
// RÉCUPÉRATION DES PAIEMENTS
// ============================================
function getPaiements($search = '', $page = 1, $perPage = 20, $dateFrom = '', $dateTo = '')
{
    global $pdo;

    $where = "WHERE pc.`delete` = 0";
    $params = [];

    if (!empty($search)) {
        $where .= " AND (c.numero_commande LIKE :search OR cl.nom_complet LIKE :search)";
        $params[':search'] = "%$search%";
    }

    if (!empty($dateFrom)) {
        $where .= " AND DATE(pc.date_paiement) >= :date_from";
        $params[':date_from'] = $dateFrom;
    }

    if (!empty($dateTo)) {
        $where .= " AND DATE(pc.date_paiement) <= :date_to";
        $params[':date_to'] = $dateTo;
    }

    $offset = ($page - 1) * $perPage;

    $countStmt = $pdo->prepare("
        SELECT COUNT(*) FROM paiements_commandes pc
        JOIN commandes c ON pc.commande_id = c.id
        LEFT JOIN clients cl ON c.client_id = cl.id
        $where
    ");
    foreach ($params as $key => $value) $countStmt->bindValue($key, $value);
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT pc.*, c.numero_commande, c.montant_total as commande_total,
               cl.nom_complet as client_nom
        FROM paiements_commandes pc
        JOIN commandes c ON pc.commande_id = c.id
        LEFT JOIN clients cl ON c.client_id = cl.id
        $where
        ORDER BY pc.date_paiement DESC
        LIMIT $offset, $perPage
    ");
    foreach ($params as $key => $value) $stmt->bindValue($key, $value);
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'success' => true,
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => ceil($total / $perPage)
    ];
}

// ============================================
// STATISTIQUES FINANCIÈRES
// ============================================
function getStatsFinancieres()
{
    global $pdo;

    try {
        $stats = [
            'solde_caisse' => 0,
            'recettes_jour' => 0,
            'depenses_jour' => 0,
            'recettes_mois' => 0,
            'depenses_mois' => 0,
            'recettes_annee' => 0,
            'depenses_annee' => 0,
            'chiffre_affaires_jour' => 0,
            'chiffre_affaires_mois' => 0,
            'chiffre_affaires_annee' => 0,
            'nb_transactions_jour' => 0,
            'panier_moyen_jour' => 0,
            'commandes_payees_jour' => 0,
            'commandes_payees_mois' => 0,
            'top_ventes' => []
        ];

        // Solde caisse (recettes - dépenses)
        $stmt = $pdo->query("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as solde
            FROM caisses_transactions WHERE `delete` = 0
        ");
        $stats['solde_caisse'] = (float)$stmt->fetchColumn();

        // Jour
        $stmt = $pdo->query("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses,
                COUNT(*) as nb
            FROM caisses_transactions 
            WHERE `delete` = 0 AND DATE(date_transaction) = CURDATE()
        ");
        $row = $stmt->fetch();
        $stats['recettes_jour'] = (float)$row['recettes'];
        $stats['depenses_jour'] = (float)$row['depenses'];
        $stats['nb_transactions_jour'] = (int)$row['nb'];

        // Mois
        $stmt = $pdo->query("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses
            FROM caisses_transactions 
            WHERE `delete` = 0 AND MONTH(date_transaction) = MONTH(CURDATE()) AND YEAR(date_transaction) = YEAR(CURDATE())
        ");
        $row = $stmt->fetch();
        $stats['recettes_mois'] = (float)$row['recettes'];
        $stats['depenses_mois'] = (float)$row['depenses'];

        // Année
        $stmt = $pdo->query("
            SELECT 
                COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses
            FROM caisses_transactions 
            WHERE `delete` = 0 AND YEAR(date_transaction) = YEAR(CURDATE())
        ");
        $row = $stmt->fetch();
        $stats['recettes_annee'] = (float)$row['recettes'];
        $stats['depenses_annee'] = (float)$row['depenses'];

        // Chiffre d'affaires (commandes payées)
        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee' AND DATE(date_commande) = CURDATE()");
        $stats['chiffre_affaires_jour'] = (float)$stmt->fetchColumn();

        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee' AND MONTH(date_commande) = MONTH(CURDATE()) AND YEAR(date_commande) = YEAR(CURDATE())");
        $stats['chiffre_affaires_mois'] = (float)$stmt->fetchColumn();

        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee' AND YEAR(date_commande) = YEAR(CURDATE())");
        $stats['chiffre_affaires_annee'] = (float)$stmt->fetchColumn();

        // Panier moyen du jour
        $stmt = $pdo->query("SELECT ROUND(AVG(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee' AND DATE(date_commande) = CURDATE()");
        $stats['panier_moyen_jour'] = (float)($stmt->fetchColumn() ?: 0);

        // Commandes payées
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND statut = 'payee' AND DATE(date_commande) = CURDATE()");
        $stats['commandes_payees_jour'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND statut = 'payee' AND MONTH(date_commande) = MONTH(CURDATE())");
        $stats['commandes_payees_mois'] = (int)$stmt->fetchColumn();

        // Top ventes du mois
        $stmt = $pdo->query("
            SELECT p.nom, SUM(dc.quantite) as total_vendus, SUM(dc.quantite * dc.prix_unitaire) as total_montant
            FROM details_commandes dc
            JOIN commandes c ON dc.commande_id = c.id
            JOIN plats p ON dc.plat_id = p.id
            WHERE c.`delete` = 0 AND c.statut = 'payee'
            AND MONTH(c.date_commande) = MONTH(CURDATE()) AND YEAR(c.date_commande) = YEAR(CURDATE())
            AND dc.`delete` = 0
            GROUP BY p.id
            ORDER BY total_vendus DESC
            LIMIT 10
        ");
        $stats['top_ventes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'stats' => $stats];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉCUPÉRATION DES RECETTES PAR JOUR (GRAPHIQUE)
// ============================================
function getRecettesChart($period = 'week')
{
    global $pdo;

    try {
        switch ($period) {
            case 'week':
                $query = "
                    SELECT DATE(date_transaction) as jour,
                           COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                           COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses,
                           COUNT(*) as nb_transactions
                    FROM caisses_transactions
                    WHERE `delete` = 0 AND date_transaction >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    GROUP BY DATE(date_transaction)
                    ORDER BY jour ASC
                ";
                break;
            case 'month':
                $query = "
                    SELECT DATE(date_transaction) as jour,
                           COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                           COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses
                    FROM caisses_transactions
                    WHERE `delete` = 0 AND MONTH(date_transaction) = MONTH(CURDATE()) AND YEAR(date_transaction) = YEAR(CURDATE())
                    GROUP BY DATE(date_transaction)
                    ORDER BY jour ASC
                ";
                break;
            case 'year':
                $query = "
                    SELECT MONTH(date_transaction) as mois, YEAR(date_transaction) as annee,
                           COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                           COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses
                    FROM caisses_transactions
                    WHERE `delete` = 0 AND YEAR(date_transaction) = YEAR(CURDATE())
                    GROUP BY MONTH(date_transaction), YEAR(date_transaction)
                    ORDER BY annee ASC, mois ASC
                ";
                break;
            default:
                $query = "
                    SELECT DATE(date_transaction) as jour,
                           COALESCE(SUM(CASE WHEN type = 'recette' THEN montant ELSE 0 END), 0) as recettes,
                           COALESCE(SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END), 0) as depenses
                    FROM caisses_transactions
                    WHERE `delete` = 0 AND date_transaction >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    GROUP BY DATE(date_transaction)
                    ORDER BY jour ASC
                ";
        }

        $stmt = $pdo->query($query);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'data' => $data, 'period' => $period];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
