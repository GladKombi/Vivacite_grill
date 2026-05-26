<?php
/**
 * ============================================
 * REQUÊTES SELECT POUR LES ANALYTICS
 * ============================================
 */

// ============================================
// TABLEAU DE BORD GÉNÉRAL
// ============================================
function getDashboardStats() {
    global $pdo;
    
    try {
        $stats = [
            // Ventes
            'ca_jour' => 0, 'ca_mois' => 0, 'ca_annee' => 0,
            'nb_commandes_jour' => 0, 'nb_commandes_mois' => 0,
            'panier_moyen' => 0,
            
            // Clients
            'total_clients' => 0, 'nouveaux_mois' => 0,
            
            // Produits
            'total_plats' => 0, 'plats_populaires' => 0,
            
            // Performance
            'taux_conversion' => 0, 'taux_annulation' => 0,
            'delai_moyen_service' => 0,
            
            // Avis
            'note_moyenne' => 0, 'nb_avis' => 0,
        ];
        
        // CA du jour
        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND DATE(date_commande) = CURDATE()");
        $stats['ca_jour'] = (float)$stmt->fetchColumn();
        
        // CA du mois
        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND MONTH(date_commande) = MONTH(CURDATE()) AND YEAR(date_commande) = YEAR(CURDATE())");
        $stats['ca_mois'] = (float)$stmt->fetchColumn();
        
        // CA annuel
        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND YEAR(date_commande) = YEAR(CURDATE())");
        $stats['ca_annee'] = (float)$stmt->fetchColumn();
        
        // Commandes jour
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND DATE(date_commande) = CURDATE()");
        $stats['nb_commandes_jour'] = (int)$stmt->fetchColumn();
        
        // Commandes mois
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND MONTH(date_commande) = MONTH(CURDATE()) AND YEAR(date_commande) = YEAR(CURDATE())");
        $stats['nb_commandes_mois'] = (int)$stmt->fetchColumn();
        
        // Panier moyen
        $stmt = $pdo->query("SELECT ROUND(AVG(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND MONTH(date_commande) = MONTH(CURDATE())");
        $stats['panier_moyen'] = (float)($stmt->fetchColumn() ?: 0);
        
        // Clients
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0");
        $stats['total_clients'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $stats['nouveaux_mois'] = (int)$stmt->fetchColumn();
        
        // Plats
        $stmt = $pdo->query("SELECT COUNT(*) FROM plats WHERE `delete` = 0");
        $stats['total_plats'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM plats WHERE `delete` = 0 AND populaire = 1");
        $stats['plats_populaires'] = (int)$stmt->fetchColumn();
        
        // Taux annulation
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND MONTH(date_commande) = MONTH(CURDATE())");
        $total = (int)$stmt->fetchColumn();
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND statut = 'annulee' AND MONTH(date_commande) = MONTH(CURDATE())");
        $annulees = (int)$stmt->fetchColumn();
        $stats['taux_annulation'] = $total > 0 ? round(($annulees/$total)*100, 1) : 0;
        
        // Notes
        $stmt = $pdo->query("SELECT ROUND(AVG(note),1), COUNT(*) FROM avis_clients WHERE `delete` = 0 AND statut = 'approuve'");
        $row = $stmt->fetch();
        $stats['note_moyenne'] = (float)($row[0] ?: 0);
        $stats['nb_avis'] = (int)$row[1];
        
        return ['success' => true, 'stats' => $stats];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// CA PAR JOUR (GRAPHIQUE)
// ============================================
function getCAParJour($period = 'week') {
    global $pdo;
    
    try {
        switch ($period) {
            case 'week':
                $query = "SELECT DATE(date_commande) as jour, COALESCE(SUM(montant_total),0) as ca, COUNT(*) as nb FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND date_commande >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(date_commande) ORDER BY jour ASC";
                break;
            case 'month':
                $query = "SELECT DATE(date_commande) as jour, COALESCE(SUM(montant_total),0) as ca, COUNT(*) as nb FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND date_commande >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY DATE(date_commande) ORDER BY jour ASC";
                break;
            case 'year':
                $query = "SELECT MONTH(date_commande) as mois, COALESCE(SUM(montant_total),0) as ca, COUNT(*) as nb FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND YEAR(date_commande) = YEAR(CURDATE()) GROUP BY MONTH(date_commande) ORDER BY mois ASC";
                break;
            default:
                $query = "SELECT DATE(date_commande) as jour, COALESCE(SUM(montant_total),0) as ca, COUNT(*) as nb FROM commandes WHERE `delete` = 0 AND statut IN ('payee','livree') AND date_commande >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(date_commande) ORDER BY jour ASC";
        }
        
        $stmt = $pdo->query($query);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data, 'period' => $period];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// TOP VENTES
// ============================================
function getTopVentes($limit = 10, $period = 'month') {
    global $pdo;
    
    try {
        $dateCondition = "AND MONTH(c.date_commande) = MONTH(CURDATE()) AND YEAR(c.date_commande) = YEAR(CURDATE())";
        if ($period === 'week') $dateCondition = "AND c.date_commande >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        if ($period === 'year') $dateCondition = "AND YEAR(c.date_commande) = YEAR(CURDATE())";
        
        $stmt = $pdo->query("
            SELECT p.nom, cat.nom as categorie, 
                   SUM(dc.quantite) as qte_vendue,
                   SUM(dc.quantite * dc.prix_unitaire) as ca_genere
            FROM details_commandes dc
            JOIN commandes c ON dc.commande_id = c.id
            JOIN plats p ON dc.plat_id = p.id
            LEFT JOIN categories_plats cat ON p.categorie_id = cat.id
            WHERE c.`delete` = 0 AND c.statut IN ('payee','livree') AND dc.`delete` = 0
            $dateCondition
            GROUP BY p.id, p.nom, cat.nom
            ORDER BY qte_vendue DESC
            LIMIT $limit
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// VENTES PAR CATÉGORIE
// ============================================
function getVentesByCategorie() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT cat.nom, 
                   SUM(dc.quantite) as total_vendus,
                   SUM(dc.quantite * dc.prix_unitaire) as ca_genere
            FROM details_commandes dc
            JOIN commandes c ON dc.commande_id = c.id
            JOIN plats p ON dc.plat_id = p.id
            JOIN categories_plats cat ON p.categorie_id = cat.id
            WHERE c.`delete` = 0 AND c.statut IN ('payee','livree') AND dc.`delete` = 0
            AND MONTH(c.date_commande) = MONTH(CURDATE())
            GROUP BY cat.id, cat.nom
            ORDER BY ca_genere DESC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// COMMANDES PAR HEURE
// ============================================
function getCommandesByHeure() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT HOUR(date_commande) as heure, COUNT(*) as nb_commandes, 
                   COALESCE(SUM(montant_total),0) as ca
            FROM commandes
            WHERE `delete` = 0 AND statut IN ('payee','livree')
            AND MONTH(date_commande) = MONTH(CURDATE())
            GROUP BY HOUR(date_commande)
            ORDER BY heure ASC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉPARTITION COMMANDES PAR TYPE
// ============================================
function getCommandesByType() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT 
                SUM(CASE WHEN cree_par = 'serveur' THEN 1 ELSE 0 END) as sur_place,
                SUM(CASE WHEN cree_par = 'client' AND id NOT IN (SELECT commande_id FROM livraisons) THEN 1 ELSE 0 END) as a_emporter,
                SUM(CASE WHEN id IN (SELECT commande_id FROM livraisons) THEN 1 ELSE 0 END) as livraison
            FROM commandes
            WHERE `delete` = 0 AND MONTH(date_commande) = MONTH(CURDATE())
        ");
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// TOP CLIENTS
// ============================================
function getTopClients($limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT cl.nom_complet, cl.telephone, cl.statut,
                   COUNT(c.id) as nb_commandes,
                   COALESCE(SUM(c.montant_total),0) as total_depense,
                   MAX(c.date_commande) as derniere_commande
            FROM clients cl
            LEFT JOIN commandes c ON cl.id = c.client_id AND c.`delete` = 0 AND c.statut IN ('payee','livree')
            WHERE cl.`delete` = 0
            GROUP BY cl.id
            ORDER BY total_depense DESC
            LIMIT $limit
        ");
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// ÉVOLUTION MENSUELLE (12 derniers mois)
// ============================================
function getEvolutionMensuelle() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT DATE_FORMAT(date_commande, '%Y-%m') as mois,
                   COUNT(*) as nb_commandes,
                   COALESCE(SUM(montant_total),0) as ca
            FROM commandes
            WHERE `delete` = 0 AND statut IN ('payee','livree')
            AND date_commande >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(date_commande, '%Y-%m')
            ORDER BY mois ASC
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'data' => $data];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}