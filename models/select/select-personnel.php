<?php
/**
 * ============================================
 * REQUÊTES DE SÉLECTION - PERSONNEL
 * Vivacité Grill - models/select/select-personnel.php
 * ============================================
 * 
 * Ce fichier définit des fonctions de sélection pour le module Personnel.
 * Chaque fonction retourne les données correspondant à la section demandée.
 */

/**
 * Récupère la liste des employés avec pagination et recherche
 */
function getEmployes($pdo, $search = '', $page = 1, $perPage = 10) {
    $offset = ($page - 1) * $perPage;
    
    // Conditions de recherche
    $where = "WHERE e.`delete` = 0";
    $params = [];
    
    if (!empty($search)) {
        $where .= " AND (e.nom LIKE :s1 OR e.prenom LIKE :s2 OR e.email LIKE :s3 OR e.telephone LIKE :s4)";
        $params['s1'] = "%$search%";
        $params['s2'] = "%$search%";
        $params['s3'] = "%$search%";
        $params['s4'] = "%$search%";
    }
    
    // Compter le total
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employes e $where");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    
    // Récupérer les données
    $stmt = $pdo->prepare("
        SELECT e.* 
        FROM employes e 
        $where 
        ORDER BY e.nom ASC, e.prenom ASC 
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    return ['data' => $data, 'total' => $total];
}

/**
 * Récupère la liste des contrats avec pagination et recherche
 */
function getContrats($pdo, $search = '', $page = 1, $perPage = 10) {
    $offset = ($page - 1) * $perPage;
    
    $where = "WHERE c.`delete` = 0";
    $params = [];
    
    if (!empty($search)) {
        $where .= " AND (e.nom LIKE :s1 OR e.prenom LIKE :s2 OR c.type_contrat LIKE :s3)";
        $params['s1'] = "%$search%";
        $params['s2'] = "%$search%";
        $params['s3'] = "%$search%";
    }
    
    // Compter le total
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM contrats c 
        LEFT JOIN employes e ON c.employe_id = e.id 
        $where
    ");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    
    // Récupérer les données
    $stmt = $pdo->prepare("
        SELECT c.*, e.nom, e.prenom, e.email as employe_email
        FROM contrats c 
        LEFT JOIN employes e ON c.employe_id = e.id 
        $where 
        ORDER BY c.date_debut DESC 
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    return ['data' => $data, 'total' => $total];
}

/**
 * Récupère la liste des postes avec pagination et recherche
 */
function getPostes($pdo, $search = '', $page = 1, $perPage = 10) {
    $offset = ($page - 1) * $perPage;
    
    $where = "WHERE `delete` = 0";
    $params = [];
    
    if (!empty($search)) {
        $where .= " AND (nom_poste LIKE :s1 OR description LIKE :s2)";
        $params['s1'] = "%$search%";
        $params['s2'] = "%$search%";
    }
    
    // Compter le total
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM postes $where");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    
    // Récupérer les données
    $stmt = $pdo->prepare("
        SELECT * FROM postes 
        $where 
        ORDER BY nom_poste ASC 
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    return ['data' => $data, 'total' => $total];
}

/**
 * Récupère la liste des paies avec pagination et recherche
 */
function getPaies($pdo, $search = '', $page = 1, $perPage = 10) {
    $offset = ($page - 1) * $perPage;
    
    $where = "WHERE p.employe_id IS NOT NULL";
    $params = [];
    
    if (!empty($search)) {
        $where .= " AND (e.nom LIKE :s1 OR e.prenom LIKE :s2)";
        $params['s1'] = "%$search%";
        $params['s2'] = "%$search%";
    }
    
    // Compter le total
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM paies p 
        LEFT JOIN employes e ON p.employe_id = e.id 
        $where
    ");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    
    // Récupérer les données
    $stmt = $pdo->prepare("
        SELECT p.*, e.nom, e.prenom 
        FROM paies p 
        LEFT JOIN employes e ON p.employe_id = e.id 
        $where 
        ORDER BY p.annee DESC, p.mois DESC 
        LIMIT " . (int)$perPage . " OFFSET " . (int)$offset
    );
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    return ['data' => $data, 'total' => $total];
}

/**
 * Récupère un employé par son ID
 */
function getEmployeById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM employes WHERE id = :id AND `delete` = 0");
    $stmt->execute(['id' => $id]);
    return $stmt->fetch();
}

/**
 * Récupère tous les postes actifs (pour les listes déroulantes)
 */
function getAllPostesActifs($pdo) {
    $stmt = $pdo->prepare("SELECT id, nom_poste FROM postes WHERE `delete` = 0 ORDER BY nom_poste ASC");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupère tous les employés actifs (pour les listes déroulantes)
 */
function getAllEmployesActifs($pdo) {
    $stmt = $pdo->prepare("
        SELECT id, nom, prenom 
        FROM employes 
        WHERE `delete` = 0 AND statut = 'actif' 
        ORDER BY nom ASC, prenom ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}