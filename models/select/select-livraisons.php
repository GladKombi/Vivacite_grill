<?php
/**
 * ============================================
 * REQUÊTES SELECT POUR LES LIVRAISONS
 * ============================================
 */

function getLivraisonsData($search = '', $page = 1, $perPage = 15, $statutFilter = '', $dateFrom = '', $dateTo = '') {
    global $pdo;
    
    $where = "WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $where .= " AND (c.numero_commande LIKE :search OR cl.nom_complet LIKE :search OR l.adresse_livraison LIKE :search OR cl.telephone LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($statutFilter) && in_array($statutFilter, ['en_attente', 'assignee', 'recuperee', 'en_cours', 'livree', 'annulee'])) {
        $where .= " AND l.statut = :statut";
        $params[':statut'] = $statutFilter;
    }
    
    if (!empty($dateFrom)) {
        $where .= " AND DATE(l.created_at) >= :date_from";
        $params[':date_from'] = $dateFrom;
    }
    
    if (!empty($dateTo)) {
        $where .= " AND DATE(l.created_at) <= :date_to";
        $params[':date_to'] = $dateTo;
    }
    
    $offset = ($page - 1) * $perPage;
    
    // Comptage
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) FROM livraisons l
        JOIN commandes c ON l.commande_id = c.id AND c.`delete` = 0
        LEFT JOIN clients cl ON c.client_id = cl.id
        $where
    ");
    foreach ($params as $key => $value) $countStmt->bindValue($key, $value);
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    
    // Données - Jointure simplifiée pour le livreur
    $stmt = $pdo->prepare("
        SELECT l.*, 
               c.numero_commande, c.montant_total, c.statut as commande_statut,
               cl.nom_complet as client_nom, cl.telephone as client_tel,
               e.prenom as livreur_prenom,
               e.nom as livreur_nom,
               e.telephone as livreur_tel
        FROM livraisons l
        JOIN commandes c ON l.commande_id = c.id AND c.`delete` = 0
        LEFT JOIN clients cl ON c.client_id = cl.id
        LEFT JOIN postes po ON l.poste_id = po.id AND po.`delete` = 0
        LEFT JOIN employes e ON po.id = e.id AND e.`delete` = 0
        $where
        ORDER BY l.created_at DESC
        LIMIT $offset, $perPage
    ");
    foreach ($params as $key => $value) $stmt->bindValue($key, $value);
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // DEBUG : Vérifier les données
    error_log("Livraisons trouvées: " . count($items));
    foreach ($items as $item) {
        error_log("Livraison #{$item['id']} - statut: {$item['statut']} - livreur_nom: '" . ($item['livreur_nom'] ?? 'NULL') . "'");
    }
    
    return [
        'success' => true,
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => ceil($total / $perPage)
    ];
}

function getLivraisonById($id) {
    global $pdo;
    
    if (!$id) return ['success' => false, 'message' => 'ID requis'];
    
    try {
        $stmt = $pdo->prepare("
            SELECT l.*, 
                   c.numero_commande, c.montant_total, c.statut as commande_statut, c.date_commande,
                   cl.nom_complet as client_nom, cl.telephone as client_tel, cl.email as client_email,
                   e.prenom as livreur_prenom, e.nom as livreur_nom,
                   e.telephone as livreur_tel
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id
            LEFT JOIN clients cl ON c.client_id = cl.id
            LEFT JOIN postes po ON l.poste_id = po.id
            LEFT JOIN employes e ON po.id = e.id
            WHERE l.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $livraison = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$livraison) return ['success' => false, 'message' => 'Livraison non trouvée'];
        
        // Articles de la commande
        $stmt = $pdo->prepare("
            SELECT dc.*, p.nom as plat_nom
            FROM details_commandes dc
            JOIN plats p ON dc.plat_id = p.id
            WHERE dc.commande_id = :cid AND dc.`delete` = 0
        ");
        $stmt->execute([':cid' => $livraison['commande_id']]);
        $livraison['articles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'livraison' => $livraison];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getStatsLivraisons() {
    global $pdo;
    
    try {
        $stats = [
            'en_attente' => 0,
            'assignees' => 0,
            'en_cours' => 0,
            'livrees_jour' => 0,
            'total_jour' => 0,
            'total_mois' => 0,
            'livreurs_disponibles' => 0
        ];
        
        // En attente (non assignée)
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'en_attente'");
        $stats['en_attente'] = (int)$stmt->fetchColumn();
        
        // Assignées (assignee + recuperee)
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut IN ('assignee', 'recuperee')");
        $stats['assignees'] = (int)$stmt->fetchColumn();
        
        // En cours
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'en_cours'");
        $stats['en_cours'] = (int)$stmt->fetchColumn();
        
        // Livrées aujourd'hui
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'livree' AND DATE(date_fin_livraison) = CURDATE()");
        $stats['livrees_jour'] = (int)$stmt->fetchColumn();
        
        // Total aujourd'hui
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE DATE(created_at) = CURDATE()");
        $stats['total_jour'] = (int)$stmt->fetchColumn();
        
        // Total ce mois
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $stats['total_mois'] = (int)$stmt->fetchColumn();
        
        // Livreurs disponibles
        $stmt = $pdo->query("
            SELECT COUNT(*) FROM employes e
            JOIN contrats ct ON e.id = ct.employe_id AND ct.statut = 'actif'
            JOIN postes p ON ct.poste_id = p.id
            WHERE p.nom_poste LIKE '%livreur%' AND e.statut = 'actif' AND e.`delete` = 0
        ");
        $stats['livreurs_disponibles'] = (int)$stmt->fetchColumn();
        
        return ['success' => true, 'stats' => $stats];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getLivreursDisponibles() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("
            SELECT e.id, e.nom, e.prenom, e.telephone
            FROM employes e
            JOIN contrats ct ON e.id = ct.employe_id AND ct.statut = 'actif'
            JOIN postes p ON ct.poste_id = p.id
            WHERE p.nom_poste LIKE '%livreur%' AND e.statut = 'actif' AND e.`delete` = 0
            ORDER BY e.nom
        ");
        $livreurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'livreurs' => $livreurs];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}